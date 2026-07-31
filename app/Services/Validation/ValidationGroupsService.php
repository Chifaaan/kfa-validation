<?php

namespace App\Services\Validation;

use App\Models\Validation;

class ValidationGroupsService
{
    public function __construct(
        protected ValidationDataTransformerService $transformer
    ) {}

    public function getAllInvalidGroups(int $id): array
    {
        $validation = Validation::with('invalidGroups')->find($id);

        if (!$validation) {
            throw new \Exception('Validation data not found');
        }

        if ($validation->invalidGroups()->exists()) {
            return $validation->invalidGroups->map(function ($group) {
                return [
                    'key' => $group->key_value,
                    'discrepancy_category' => $group->discrepancy_category,
                    'error' => $group->error,
                    'uploaded_total' => (float) $group->uploaded_total,
                    'source_total' => (float) $group->source_total,
                    'discrepancy_value' => (float) $group->discrepancy_value,
                    'sourceLabel' => $this->transformer->getSourceLabel([
                        'uploaded_total' => $group->uploaded_total,
                        'source_total' => $group->source_total,
                        'discrepancy_value' => $group->discrepancy_value,
                        'discrepancy_category' => $group->discrepancy_category,
                    ]),
                ];
            })->toArray();
        }

        $invalidGroups = $validation->validation_details['invalid_groups'] ?? [];
        $allItems = [];
        foreach ($invalidGroups as $key => $group) {
            $allItems[] = array_merge(['key' => $key], $group, [
                'sourceLabel' => $this->transformer->getSourceLabel($group),
            ]);
        }

        return $allItems;
    }

    public function getAllMatchedGroups(int $id): array
    {
        $validation = Validation::with(['matchedRows', 'matchedGroups'])->find($id);

        if (!$validation) {
            throw new \Exception('Validation data not found');
        }

        if ($validation->matchedRows()->exists()) {
            $matchedGroupsKeyed = $validation->matchedGroups->keyBy('key_value');

            $groupCounts = $validation->matchedRows->groupBy('key_value')->map->count();
            $hasMultipleRowsPerGroup = $groupCounts->filter(fn($count) => $count > 1)->isNotEmpty();

            if (!$hasMultipleRowsPerGroup) {
                return $validation->matchedRows->map(function ($row) use ($matchedGroupsKeyed) {
                    $groupInfo = $matchedGroupsKeyed->get($row->key_value);

                    return [
                        'key' => $row->key_value,
                        'uploaded_total' => (float) $row->uploaded_total,
                        'source_total' => (float) $row->validation_source_total,
                        'difference' => (float) $row->uploaded_total - (float) ($row->validation_source_total ?? 0),
                        'note' => $groupInfo?->note ?? 'Sum Matched',
                        'is_individual_row' => true,
                    ];
                })->toArray();
            }

            return $validation->matchedGroups->map(function ($group) {
                return [
                    'key' => $group->key_value,
                    'uploaded_total' => (float) $group->uploaded_total,
                    'source_total' => (float) $group->source_total,
                    'difference' => (float) $group->uploaded_total - (float) ($group->source_total ?? 0),
                    'note' => $group->note ?? 'Sum Matched',
                    'is_individual_row' => false,
                ];
            })->toArray();
        }

        $matchedRows = $validation->validation_details['matched_rows'] ?? [];
        $matchedGroups = $validation->validation_details['matched_groups'] ?? [];

        $groupCounts = [];
        foreach ($matchedRows as $row) {
            $key = $row['key_value'];
            $groupCounts[$key] = ($groupCounts[$key] ?? 0) + 1;
        }
        $hasMultipleRowsPerGroup = !empty(array_filter($groupCounts, fn($count) => $count > 1));

        if (!$hasMultipleRowsPerGroup) {
            $allItems = [];
            foreach ($matchedRows as $row) {
                $groupInfo = $matchedGroups[$row['key_value']] ?? [];
                $allItems[] = [
                    'key' => $row['key_value'],
                    'uploaded_total' => $row['uploaded_total'],
                    'source_total' => $row['validation_source_total'],
                    'difference' => $row['uploaded_total'] - ($row['validation_source_total'] ?? 0),
                    'note' => $groupInfo['note'] ?? 'Sum Matched',
                    'is_individual_row' => true,
                ];
            }
            return $allItems;
        }

        $allItems = [];
        foreach ($matchedGroups as $key => $group) {
            $allItems[] = [
                'key' => $key,
                'uploaded_total' => $group['uploaded_total'],
                'source_total' => $group['source_total'],
                'difference' => $group['uploaded_total'] - ($group['source_total'] ?? 0),
                'note' => $group['note'] ?? 'Sum Matched',
                'is_individual_row' => false,
            ];
        }

        return $allItems;
    }

    public function getInvalidGroupsPaginated(int $id, array $filters): array
    {
        $validation = Validation::find($id);

        if (!$validation) {
            throw new \Exception('Validation data not found');
        }

        if ($validation->invalidGroups()->exists()) {
            $query = $validation->invalidGroups();

            if (!empty($filters['search'])) {
                $query->where('key_value', 'LIKE', '%' . $filters['search'] . '%');
            }

            if (!empty($filters['category'])) {
                $query->where('discrepancy_category', $filters['category']);
            }

            $uniqueCategories = $validation->invalidGroups()
                ->distinct()
                ->pluck('discrepancy_category')
                ->toArray();

            $uniqueSources = $validation->invalidGroups()
                ->selectRaw("DISTINCT
                    CASE
                        WHEN discrepancy_category = 'im_invalid' THEN 'Tidak Ditemukan di Sumber'
                        WHEN uploaded_total > source_total AND discrepancy_value > 0 THEN 'File Sumber'
                        WHEN source_total > uploaded_total AND discrepancy_value < 0 THEN 'File Diupload'
                        ELSE 'Tidak Diketahui'
                    END as source_label
                ")
                ->get()
                ->pluck('source_label')
                ->toArray();

            if (!empty($filters['source'])) {
                $allFilteredGroups = $query->get()->filter(function ($group) use ($filters) {
                    $sourceLabel = $this->transformer->getSourceLabel([
                        'uploaded_total' => $group->uploaded_total,
                        'source_total' => $group->source_total,
                        'discrepancy_value' => $group->discrepancy_value,
                        'discrepancy_category' => $group->discrepancy_category,
                    ]);
                    return $sourceLabel === $filters['source'];
                });

                $sortKey = $filters['sort_key'] ?? 'key_value';
                $sortDirection = $filters['sort_direction'] ?? 'asc';
                
                $sortedGroups = $allFilteredGroups->sortBy(
                    match($sortKey) {
                        'key' => 'key_value',
                        default => $sortKey
                    },
                    SORT_REGULAR,
                    $sortDirection === 'desc'
                )->values();

                $perPage = $filters['per_page'] ?? 10;
                $page = $filters['page'] ?? 1;
                $total = $sortedGroups->count();
                $totalPages = ceil($total / $perPage);
                $offset = ($page - 1) * $perPage;
                
                $paginatedGroups = $sortedGroups->slice($offset, $perPage);

                $formattedData = $paginatedGroups->map(function ($group) {
                    return [
                        'key' => $group->key_value,
                        'discrepancy_category' => $group->discrepancy_category,
                        'error' => $group->error,
                        'uploaded_total' => (float) $group->uploaded_total,
                        'source_total' => (float) $group->source_total,
                        'discrepancy_value' => (float) $group->discrepancy_value,
                        'sourceLabel' => $this->transformer->getSourceLabel([
                            'uploaded_total' => $group->uploaded_total,
                            'source_total' => $group->source_total,
                            'discrepancy_value' => $group->discrepancy_value,
                            'discrepancy_category' => $group->discrepancy_category,
                        ]),
                    ];
                })->values()->toArray();

                return [
                    'data' => $formattedData,
                    'pagination' => [
                        'current_page' => (int) $page,
                        'per_page' => (int) $perPage,
                        'total' => $total,
                        'total_pages' => $totalPages,
                    ],
                    'filters' => [
                        'search' => $filters['search'] ?? '',
                        'category' => $filters['category'] ?? '',
                        'source' => $filters['source'] ?? '',
                    ],
                    'sort' => [
                        'key' => $sortKey,
                        'direction' => $sortDirection,
                    ],
                    'uniqueFilters' => [
                        'categories' => $uniqueCategories,
                        'sources' => $uniqueSources,
                    ],
                ];
            }

            $sortKey = $filters['sort_key'] ?? 'key_value';
            $sortDirection = $filters['sort_direction'] ?? 'asc';

            $dbSortKey = match ($sortKey) {
                'key' => 'key_value',
                default => $sortKey
            };

            $query->orderBy($dbSortKey, $sortDirection);

            $perPage = $filters['per_page'] ?? 10;
            $page = $filters['page'] ?? 1;
            $results = $query->paginate($perPage, ['*'], 'page', $page);

            $formattedData = $results->items();
            $formattedData = array_map(function ($group) {
                return [
                    'key' => $group->key_value,
                    'discrepancy_category' => $group->discrepancy_category,
                    'error' => $group->error,
                    'uploaded_total' => (float) $group->uploaded_total,
                    'source_total' => (float) $group->source_total,
                    'discrepancy_value' => (float) $group->discrepancy_value,
                    'sourceLabel' => $this->transformer->getSourceLabel([
                        'uploaded_total' => $group->uploaded_total,
                        'source_total' => $group->source_total,
                        'discrepancy_value' => $group->discrepancy_value,
                        'discrepancy_category' => $group->discrepancy_category,
                    ]),
                ];
            }, $formattedData);

            return [
                'data' => $formattedData,
                'pagination' => [
                    'current_page' => $results->currentPage(),
                    'per_page' => $results->perPage(),
                    'total' => $results->total(),
                    'total_pages' => $results->lastPage(),
                ],
                'filters' => [
                    'search' => $filters['search'] ?? '',
                    'category' => $filters['category'] ?? '',
                    'source' => $filters['source'] ?? '',
                ],
                'sort' => [
                    'key' => $sortKey,
                    'direction' => $sortDirection,
                ],
                'uniqueFilters' => [
                    'categories' => $uniqueCategories,
                    'sources' => $uniqueSources,
                ],
            ];
        }

        return $this->getInvalidGroupsPaginatedFromJSON($validation, $filters);
    }

    private function getInvalidGroupsPaginatedFromJSON(Validation $validation, array $filters): array
    {
        $invalidGroups = $validation->validation_details['invalid_groups'] ?? [];

        $allItems = [];
        foreach ($invalidGroups as $key => $group) {
            $allItems[] = array_merge(['key' => $key], $group, [
                'sourceLabel' => $this->transformer->getSourceLabel($group),
            ]);
        }

        $uniqueCategories = array_values(array_unique(array_column($allItems, 'discrepancy_category')));
        $uniqueSources = array_values(array_unique(array_column($allItems, 'sourceLabel')));

        $filteredItems = $this->applyFilters($allItems, $filters);
        $filteredItems = $this->applySorting($filteredItems, $filters['sort_key'] ?? 'key', $filters['sort_direction'] ?? 'asc');

        $pagination = $this->paginateResults($filteredItems, $filters['page'] ?? 1, $filters['per_page'] ?? 10);

        return [
            'data' => $pagination['data'],
            'pagination' => $pagination['meta'],
            'filters' => [
                'search' => $filters['search'] ?? '',
                'category' => $filters['category'] ?? '',
                'source' => $filters['source'] ?? '',
            ],
            'sort' => [
                'key' => $filters['sort_key'] ?? 'key',
                'direction' => $filters['sort_direction'] ?? 'asc',
            ],
            'uniqueFilters' => [
                'categories' => $uniqueCategories,
                'sources' => $uniqueSources,
            ],
        ];
    }

    private function applyFilters(array $items, array $filters): array
    {
        return array_filter($items, function ($item) use ($filters) {
            if (!empty($filters['search'])) {
                $search = strtolower($filters['search']);
                $key = strtolower($item['key'] ?? '');
                if (strpos($key, $search) === false) {
                    return false;
                }
            }

            if (!empty($filters['category'])) {
                if (($item['discrepancy_category'] ?? '') !== $filters['category']) {
                    return false;
                }
            }

            if (!empty($filters['source'])) {
                if (($item['sourceLabel'] ?? '') !== $filters['source']) {
                    return false;
                }
            }

            return true;
        });
    }

    private function applySorting(array $items, string $sortKey, string $sortDirection): array
    {
        usort($items, function ($a, $b) use ($sortKey, $sortDirection) {
            $valA = $a[$sortKey] ?? '';
            $valB = $b[$sortKey] ?? '';

            if ($sortDirection === 'asc') {
                return $valA <=> $valB;
            } else {
                return $valB <=> $valA;
            }
        });

        return $items;
    }

    private function paginateResults(array $items, int $page, int $perPage): array
    {
        $total = count($items);
        $totalPages = ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;
        $data = array_slice($items, $offset, $perPage);

        return [
            'data' => array_values($data),
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
        ];
    }
}
