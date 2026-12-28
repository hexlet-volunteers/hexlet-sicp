<?php

namespace App\QueryFilters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Spatie\QueryBuilder\Filters\FiltersExact;

class FiltersInteger extends FiltersExact
{
    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        foreach (Arr::wrap($value) as $id) {
            abort_if(!is_string($id) || filter_var($id, FILTER_VALIDATE_INT) === false, 400);
        }

        parent::__invoke($query, $value, $property);
    }
}
