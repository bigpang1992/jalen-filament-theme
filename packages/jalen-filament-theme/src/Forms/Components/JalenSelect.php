<?php

namespace Jalen\FilamentTheme\Forms\Components;

use Closure;
use Filament\Forms\Components\Select;
use Filament\Support\Components\Attributes\Exposed;
use function Filament\Support\get_query_orders;
use Filament\Support\Services\RelationshipJoiner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use Livewire\Attributes\Renderless;

/**
 * 后台下拉：关系/动态搜索与超一页的静态选项可筛选；短枚举保持普通下拉。
 */
class JalenSelect extends Select
{
    public const PAGE_SIZE = 20;

    protected function setUp(): void
    {
        parent::setUp();

        $this->native(false);
        $this->optionsLimit(self::PAGE_SIZE);
        $this->searchDebounce(300);
        $this->preload(fn (): bool => $this->hasRelationship());
    }

    public function isSearchable(): bool
    {
        if ($this->hasRelationship() || $this->getSearchResultsUsingFilled()) {
            return true;
        }

        return $this->countOptionLeaves($this->getOptions()) > self::PAGE_SIZE;
    }

    /**
     * @return array{options: array<int, array<string, mixed>>, page: int, perPage: int, total: int, lastPage: int}
     */
    #[Exposed]
    #[Renderless]
    public function getPagedSearchResultsForJs(string $search = '', int $page = 1): array
    {
        $page = max(1, $page);
        $perPage = max(1, $this->getOptionsLimit() ?: self::PAGE_SIZE);
        $search = trim($search);

        if ($this->hasRelationship()) {
            [$options, $total] = $this->relationshipPage($search, $page, $perPage);
        } else {
            $source = $this->getOptions();

            if ($search !== '' && $this->getSearchResultsUsingFilled()) {
                $searched = $this->getSearchResults($search);
                if ($searched !== []) {
                    $source = $searched;
                } else {
                    $source = $this->filterOptionMap($source, $search);
                }
            } elseif ($search !== '') {
                $source = $this->filterOptionMap($source, $search);
            }

            [$options, $total] = $this->paginateOptionMap($source, $page, $perPage);
        }

        $lastPage = max(1, (int) ceil($total / $perPage));

        if ($page > $lastPage) {
            return $this->getPagedSearchResultsForJs($search, $lastPage);
        }

        return [
            'options' => $this->transformOptionsForJs($options),
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'lastPage' => $lastPage,
        ];
    }

    protected function getSearchResultsUsingFilled(): bool
    {
        return $this->getSearchResultsUsing instanceof Closure;
    }

    /**
     * @param  array<string|int, mixed>  $options
     */
    protected function countOptionLeaves(array $options): int
    {
        $count = 0;

        foreach ($options as $label) {
            if (is_array($label)) {
                $count += $this->countOptionLeaves($label);

                continue;
            }

            $count++;
        }

        return $count;
    }

    /**
     * @return array{0: array<string|int, string>, 1: int}
     */
    protected function relationshipPage(string $search, int $page, int $perPage): array
    {
        $relationship = app(RelationshipJoiner::class)->getRelationshipWithoutConstraints(fn () => $this->getRelationship());

        if ($relationship === null) {
            return [[], 0];
        }

        $relationshipQuery = app(RelationshipJoiner::class)->prepareQueryForNoConstraints($relationship);

        if ($this->shouldIgnoreRelationshipRecord && ($record = $this->getRecord())) {
            $relationshipQuery->where($record->getQualifiedKeyName(), '!=', $record->getKey());
        }

        if ($this->modifyRelationshipQueryUsing instanceof Closure) {
            $relationshipQuery = $this->evaluate($this->modifyRelationshipQueryUsing, [
                'query' => $relationshipQuery,
                'search' => $search,
            ]) ?? $relationshipQuery;
        }

        if ($search !== '') {
            $this->applySearchConstraint($relationshipQuery, $search);
        }

        $qualifiedRelatedKeyName = $this->getQualifiedRelatedKeyNameForRelationship($relationship);
        $existingLimit = $relationshipQuery->getQuery()->limit;

        $totalQuery = clone $relationshipQuery;
        $total = (int) $totalQuery->reorder()->distinct()->count($qualifiedRelatedKeyName);

        if (is_numeric($existingLimit)) {
            $total = min($total, (int) $existingLimit);
        }

        $this->applyRelationshipOrder($relationshipQuery);

        if (is_numeric($existingLimit)) {
            $offset = ($page - 1) * $perPage;
            $take = max(0, min($perPage, (int) $existingLimit - $offset));
            $relationshipQuery->offset($offset)->limit($take);
        } else {
            $relationshipQuery->forPage($page, $perPage);
        }

        return [$this->mapRelationshipOptions($relationshipQuery, $qualifiedRelatedKeyName), $total];
    }

    protected function applyRelationshipOrder(Builder $relationshipQuery): void
    {
        if (filled(get_query_orders($relationshipQuery))) {
            return;
        }

        $relationshipTitleAttribute = $this->getRelationshipTitleAttribute();

        if (blank($relationshipTitleAttribute)) {
            return;
        }

        $relationshipOrderByAttribute = $relationshipTitleAttribute;

        if (str_contains($relationshipOrderByAttribute, ' as ')) {
            $relationshipOrderByAttribute = (string) str($relationshipOrderByAttribute)->before(' as ');
        }

        $relationshipQuery->orderBy($relationshipQuery->qualifyColumn($relationshipOrderByAttribute));
    }

    /**
     * @return array<string|int, string>
     */
    protected function mapRelationshipOptions(Builder $relationshipQuery, string $qualifiedRelatedKeyName): array
    {
        if ($this->hasOptionLabelFromRecordUsingCallback()) {
            return $relationshipQuery
                ->get()
                ->mapWithKeys(fn (Model $record): array => [
                    $record->{Str::afterLast($qualifiedRelatedKeyName, '.')} => $this->getOptionLabelFromRecord($record),
                ])
                ->toArray();
        }

        $relationshipTitleAttribute = $this->getRelationshipTitleAttribute();

        if (blank($relationshipTitleAttribute)) {
            return [];
        }

        if (str_contains($relationshipTitleAttribute, '->')) {
            if (! str_contains($relationshipTitleAttribute, ' as ')) {
                $relationshipTitleAttribute .= " as {$relationshipTitleAttribute}";
            }
        } else {
            $relationshipTitleAttribute = $relationshipQuery->qualifyColumn($relationshipTitleAttribute);
        }

        return $relationshipQuery
            ->pluck($relationshipTitleAttribute, $qualifiedRelatedKeyName)
            ->toArray();
    }

    /**
     * @param  array<string|int, mixed>  $options
     * @return array<string|int, mixed>
     */
    protected function filterOptionMap(array $options, string $search): array
    {
        $needle = mb_strtolower($search);
        $filtered = [];

        foreach ($options as $value => $label) {
            if (is_array($label)) {
                $group = $this->filterOptionMap($label, $search);
                if ($group !== []) {
                    $filtered[$value] = $group;
                }

                continue;
            }

            $haystack = mb_strtolower((string) $label.' '.(string) $value);
            if (str_contains($haystack, $needle)) {
                $filtered[$value] = $label;
            }
        }

        return $filtered;
    }

    /**
     * @param  array<string|int, mixed>  $options
     * @return array{0: array<string|int, mixed>, 1: int}
     */
    protected function paginateOptionMap(array $options, int $page, int $perPage): array
    {
        $leaves = [];

        foreach ($options as $value => $label) {
            if (is_array($label)) {
                foreach ($label as $groupValue => $groupLabel) {
                    $leaves[] = [(string) $value, $groupValue, $groupLabel];
                }

                continue;
            }

            $leaves[] = [null, $value, $label];
        }

        $total = count($leaves);
        $slice = array_slice($leaves, ($page - 1) * $perPage, $perPage);
        $paged = [];

        foreach ($slice as [$group, $value, $label]) {
            if ($group === null) {
                $paged[$value] = $label;
            } else {
                $paged[$group][$value] = $label;
            }
        }

        return [$paged, $total];
    }
}
