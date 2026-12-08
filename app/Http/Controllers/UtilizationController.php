<?php

namespace App\Http\Controllers;

use App\Models\Demand;
use App\Models\Utilization;
use App\Models\UtilizationItem;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UtilizationController extends Controller
{
    /**
     * Render utilizations listing.
     */
    public function index(): View
    {
        return view('utilizations.index', [
            'utilizations' => Utilization::with('demand', 'site.project', 'project', 'user', 'approver', 'items')->latest('date')->latest('id')->get(),
        ]);
    }

    /**
     * Render new utilization form.
     */
    public function create(): View
    {
        return view('utilizations.form', [
            'utilization' => null,
            'items' => collect(),
            'demands' => $this->demandOptions(),
        ]);
    }

    /**
     * Store a new utilization with line items.
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            $utilization = DB::transaction(function () use ($validated, $request): Utilization {
                $demand = Demand::findOrFail($validated['demand_id']);

                $utilization = Utilization::create([
                    'code' => 'TMP-'.uniqid(),
                    'demand_id' => $demand->id,
                    'project_id' => $demand->project_id,
                    'site_id' => $demand->site_id,
                    'user_id' => $request->user()->id,
                    'total_amount' => $this->itemsTotal($validated) ?? (float) $validated['total_amount'],
                    'date' => $validated['date'],
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'] ?? 'pending',
                    ...$this->approvalAttributes($validated, $request),
                ]);

                $utilization->assignGeneratedCode();
                $this->syncItems($utilization, $validated['items'] ?? []);

                return $utilization;
            });

            return redirect()
                ->route('utilizations.show', $utilization->id)
                ->with('success', "Utilization {$utilization->code} created successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Render single utilization breakdown.
     */
    public function show(int $id): View
    {
        $utilization = Utilization::with('demand', 'site.project', 'project', 'user', 'approver', 'items')->findOrFail($id);

        return view('utilizations.show', [
            'utilization' => $utilization,
            'items' => $utilization->items,
        ]);
    }

    /**
     * Render utilization edit form.
     */
    public function edit(int $id): View
    {
        $utilization = Utilization::with('items')->findOrFail($id);

        return view('utilizations.form', [
            'utilization' => $utilization,
            'items' => $utilization->items,
            'demands' => $this->demandOptions($utilization->demand_id),
        ]);
    }

    /**
     * Update a utilization and sync its line items.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $utilization = Utilization::findOrFail($id);

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            DB::transaction(function () use ($utilization, $validated, $request): void {
                $demand = Demand::findOrFail($validated['demand_id']);

                $utilization->update([
                    'demand_id' => $demand->id,
                    'project_id' => $demand->project_id,
                    'site_id' => $demand->site_id,
                    'total_amount' => $this->itemsTotal($validated) ?? (float) $validated['total_amount'],
                    'date' => $validated['date'],
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'] ?? $utilization->status,
                    ...$this->approvalAttributes($validated, $request, $utilization),
                ]);

                $this->syncItems($utilization, $validated['items'] ?? []);
            });

            return redirect()
                ->route('utilizations.show', $utilization->id)
                ->with('success', "Utilization {$utilization->code} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a utilization and its line items.
     */
    public function destroy(int $id): RedirectResponse
    {
        $utilization = Utilization::findOrFail($id);

        try {
            DB::transaction(function () use ($utilization): void {
                $utilization->items()->delete();
                $utilization->delete();
            });

            return redirect()
                ->route('utilizations.index')
                ->with('success', "Utilization {$utilization->code} has been deleted.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Approved/closed demands eligible for utilization, with utilized totals.
     *
     * @return Collection<int, Demand>
     */
    private function demandOptions(?int $includeId = null)
    {
        return Demand::with('site.project', 'items')
            ->withSum(['utilizations as utilized_sum' => fn ($q) => $q->where('status', 'approved')], 'total_amount')
            ->where(fn ($q) => $q->whereIn('status', ['approved', 'closed'])
                ->when($includeId, fn ($q2) => $q2->orWhere('demands.id', $includeId)))
            ->latest('date')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'demand_id' => ['required', 'integer', 'exists:demands,id'],
            'date' => ['required', 'date'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'string', 'in:pending,approved,rejected,closed'],
            'items' => ['nullable', 'array'],
            'items.*.head' => ['required', 'string', 'max:190'],
            'items.*.vendor' => ['nullable', 'string', 'max:190'],
            'items.*.date' => ['nullable', 'date'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Sum validated line-item amounts (rate × quantity).
     *
     * @param  array<string, mixed>  $validated
     */
    private function itemsTotal(array $validated): ?float
    {
        $items = $validated['items'] ?? [];

        if ($items === []) {
            return null;
        }

        return round(collect($items)->sum(
            fn (array $item): float => (float) $item['rate'] * (float) $item['quantity']
        ), 2);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function approvalAttributes(array $validated, Request $request, ?Utilization $utilization = null): array
    {
        if (($validated['status'] ?? 'pending') !== 'approved') {
            return [];
        }

        if ($utilization?->approved_by_user_id !== null) {
            return [];
        }

        return [
            'approved_by_user_id' => $request->user()->id,
            'approved_at' => now(),
        ];
    }

    /**
     * Replace the utilization's line items with the submitted set.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(Utilization $utilization, array $items): void
    {
        $utilization->items()->delete();

        foreach ($items as $item) {
            UtilizationItem::create([
                'utilization_id' => $utilization->id,
                'head' => $item['head'],
                'vendor' => $item['vendor'] ?? null,
                'date' => $item['date'] ?? null,
                'rate' => $item['rate'],
                'quantity' => $item['quantity'],
                'amount' => round(((float) $item['rate']) * ((float) $item['quantity']), 2),
                'description' => $item['description'] ?? null,
            ]);
        }
    }
}
