<?php

namespace App\Http\Controllers;

use App\Models\Demand;
use App\Models\Project;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Paginated JSON search endpoints powering remote Tom Select dropdowns
 * for large datasets (projects, sites, demands).
 */
class SelectOptionsController extends Controller
{
    private const PER_PAGE = 20;

    /**
     * Search select options for the given entity type.
     */
    public function index(Request $request, string $type): JsonResponse
    {
        abort_unless(in_array($type, ['sites', 'demands', 'projects'], true), 404);

        $query = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));

        $paginator = match ($type) {
            'sites' => $this->sitesQuery($request->user(), $query)->paginate(self::PER_PAGE, ['*'], 'page', $page),
            'demands' => $this->demandsQuery($request->user(), $query)->paginate(self::PER_PAGE, ['*'], 'page', $page),
            'projects' => $this->projectsQuery($request->user(), $query)->paginate(self::PER_PAGE, ['*'], 'page', $page),
        };

        return response()->json([
            'results' => collect($paginator->items())->map(fn ($item) => $this->option($type, $item))->all(),
            'pagination' => ['more' => $paginator->hasMorePages()],
        ]);
    }

    /**
     * @return Builder<Site>
     */
    private function sitesQuery(User $user, string $query): Builder
    {
        $builder = Site::query()->with('project')->orderBy('name');

        if (! $user->seesAllSites()) {
            $builder->whereIn('sites.id', $user->visibleSites()->modelKeys());
        }

        if ($query !== '') {
            $like = '%'.$query.'%';
            $builder->where(fn (Builder $q) => $q
                ->where('sites.name', 'like', $like)
                ->orWhere('sites.code', 'like', $like)
                ->orWhere('sites.location', 'like', $like)
                ->orWhere('sites.city', 'like', $like));
        }

        return $builder;
    }

    /**
     * @return Builder<Demand>
     */
    private function demandsQuery(User $user, string $query): Builder
    {
        $builder = Demand::query()
            ->with('site.project', 'project')
            ->whereIn('status', ['approved', 'closed'])
            ->orderByDesc('date')
            ->orderByDesc('id');

        if (! $user->seesAllSites()) {
            $builder->whereIn('site_id', $user->visibleSites()->modelKeys());
        }

        if ($query !== '') {
            $like = '%'.$query.'%';
            $builder->where(fn (Builder $q) => $q
                ->where('demands.code', 'like', $like)
                ->orWhere('demands.description', 'like', $like)
                ->orWhereHas('site', fn (Builder $s) => $s->where('sites.name', 'like', $like)));
        }

        return $builder;
    }

    /**
     * @return Builder<Project>
     */
    private function projectsQuery(User $user, string $query): Builder
    {
        $builder = Project::query()->orderBy('name');

        if (! $user->seesAllSites()) {
            $builder->whereIn('projects.id', $user->visibleProjectIds() ?: [0]);
        }

        if ($query !== '') {
            $like = '%'.$query.'%';
            $builder->where(fn (Builder $q) => $q
                ->where('projects.name', 'like', $like)
                ->orWhere('projects.code', 'like', $like)
                ->orWhere('projects.client', 'like', $like));
        }

        return $builder;
    }

    /**
     * @return array{value: int, text: string}
     */
    private function option(string $type, Site|Demand|Project $item): array
    {
        return match ($type) {
            'sites' => [
                'id' => $item->id,
                'text' => trim($item->code.' — '.$item->name.($item->city ? ' ('.$item->city.')' : '')),
            ],
            'demands' => [
                'id' => $item->id,
                'text' => trim($item->code.' — '.($item->site_name ?? '—').' ('.($item->project_name ?? '—').') ['.ucfirst($item->status).']'),
            ],
            'projects' => [
                'id' => $item->id,
                'text' => trim($item->code.' — '.$item->name.($item->client ? ' — '.$item->client : '')),
            ],
        };
    }
}
