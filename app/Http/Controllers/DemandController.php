<?php

namespace App\Http\Controllers;

use App\Models\Demand;
use App\Models\DemandItem;
use App\Models\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DemandController extends Controller
{
    /**
     * Render demands listing.
     */
    public function index(): View
    {
        return view('demands.index', [
            'demands' => Demand::with('site.project', 'creator', 'approver', 'items', 'utilizations')->latest('date')->latest('id')->get(),
        ]);
    }

    /**
     * Render new demand form.
     */
    public function create(): View
    {
        return view('demands.form', [
            'demand' => null,
            'items' => collect(),
            'sites' => Site::with('project')->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a new demand with line items.
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            $demand = DB::transaction(function () use ($validated, $request): Demand {
                $site = Site::findOrFail($validated['site_id']);

                $demand = Demand::create([
                    'code' => 'TMP-'.uniqid(),
                    'project_id' => $site->project_id,
                    'site_id' => $site->id,
                    'date' => $validated['date'],
                    'amount' => $this->itemsTotal($validated) ?? (float) $validated['amount'],
                    'approved_amount' => $validated['approved_amount'] ?? null,
                    'wallet_amount' => $validated['wallet_amount'] ?? 0,
                    'payment_mode' => $validated['payment_mode'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'] ?? 'pending',
                    'created_by_user_id' => $request->user()->id,
                    ...$this->approvalAttributes($validated, $request),
                ]);

                $demand->assignGeneratedCode();
                $this->syncItems($demand, $validated['items'] ?? []);

                return $demand;
            });

            return redirect()
                ->route('demands.show', $demand->id)
                ->with('success', "Demand {$demand->code} created successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Render single demand breakdown.
     */
    public function show(int $id): View
    {
        $demand = Demand::with('site.project', 'creator', 'approver', 'items', 'utilizations')->findOrFail($id);

        return view('demands.show', [
            'demand' => $demand,
            'items' => $demand->items,
        ]);
    }

    /**
     * Render demand edit form.
     */
    public function edit(int $id): View
    {
        $demand = Demand::with('items')->findOrFail($id);

        return view('demands.form', [
            'demand' => $demand,
            'items' => $demand->items,
            'sites' => Site::with('project')->orderBy('name')->get(),
        ]);
    }

    /**
     * Update a demand and sync its line items.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $demand = Demand::findOrFail($id);

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            DB::transaction(function () use ($demand, $validated, $request): void {
                $site = Site::findOrFail($validated['site_id']);

                $demand->update([
                    'project_id' => $site->project_id,
                    'site_id' => $site->id,
                    'date' => $validated['date'],
                    'amount' => $this->itemsTotal($validated) ?? (float) $validated['amount'],
                    'approved_amount' => $validated['approved_amount'] ?? null,
                    'wallet_amount' => $validated['wallet_amount'] ?? 0,
                    'payment_mode' => $validated['payment_mode'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'] ?? $demand->status,
                    ...$this->approvalAttributes($validated, $request, $demand),
                ]);

                $this->syncItems($demand, $validated['items'] ?? []);
            });

            return redirect()
                ->route('demands.show', $demand->id)
                ->with('success', "Demand {$demand->code} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a demand and its line items.
     */
    public function destroy(int $id): RedirectResponse
    {
        $demand = Demand::with('utilizations')->findOrFail($id);

        if ($demand->utilizations->isNotEmpty()) {
            return back()->with('error', "Demand {$demand->code} cannot be deleted because utilizations are linked to it.");
        }

        try {
            DB::transaction(function () use ($demand): void {
                $demand->items()->delete();
                $demand->delete();
            });

            return redirect()
                ->route('demands.index')
                ->with('success', "Demand {$demand->code} has been deleted.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
            'wallet_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'string', 'in:pending,approved,rejected,closed'],
            'items' => ['nullable', 'array'],
            'items.*.head' => ['required', 'string', 'max:190'],
            'items.*.vendor' => ['nullable', 'string', 'max:190'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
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
    private function approvalAttributes(array $validated, Request $request, ?Demand $demand = null): array
    {
        if (($validated['status'] ?? 'pending') !== 'approved') {
            return [];
        }

        if ($demand?->approved_by_user_id !== null) {
            return [];
        }

        return [
            'approved_by_user_id' => $request->user()->id,
            'approved_at' => now(),
        ];
    }

    /**
     * Replace the demand's line items with the submitted set.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(Demand $demand, array $items): void
    {
        $demand->items()->delete();

        foreach ($items as $item) {
            DemandItem::create([
                'demand_id' => $demand->id,
                'head' => $item['head'],
                'vendor' => $item['vendor'] ?? null,
                'rate' => $item['rate'],
                'quantity' => $item['quantity'],
                'amount' => round(((float) $item['rate']) * ((float) $item['quantity']), 2),
            ]);
        }
    }
}
