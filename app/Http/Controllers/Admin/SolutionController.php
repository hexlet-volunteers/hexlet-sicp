<?php

namespace App\Http\Controllers\Admin;

use App\DTO\Admin\SolutionListItemData;
use App\DTO\Admin\SolutionListPageData;
use App\DTO\Admin\UserFilterData;
use App\DTO\PaginationData;
use App\Models\Solution;
use App\Support\Navigation\NavigationBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Response;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class SolutionController extends AdminController
{
    public function index(Request $request, NavigationBuilder $navigation): Response
    {
        if ($request->filled('filter.user_id')) {
            $filter = (array) $request->input('filter', []);
            $userIdsString = Arr::get($filter, 'user_id');
            if (!is_string($userIdsString)) {
                abort(400);
            }
            $userIds = explode(',', $userIdsString);

            foreach ($userIds as $userId) {
                if (!ctype_digit($userId) || bccomp($userId, '9223372036854775807') > 0) {
                    abort(400);
                }
            }
        }

        $solutions = QueryBuilder::for(Solution::class)
            ->allowedFilters(
                AllowedFilter::exact('user_id'),
                AllowedFilter::partial('name', 'user.name'),
                AllowedFilter::partial('email', 'user.email'),
            )
            ->with(['user', 'exercise'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $page = new SolutionListPageData(
            items: array_map(SolutionListItemData::fromModel(...), $solutions->items()),
            pagination: PaginationData::fromPaginator($solutions),
            filter: UserFilterData::fromQuery($request),
            filterUrl: route('admin.solutions.index'),
            menu: $navigation->admin($request->only('filter')),
        );

        return $this->inertia($page->toArray())
            ->withViewData(['robots' => 'noindex, nofollow']);
    }
}
