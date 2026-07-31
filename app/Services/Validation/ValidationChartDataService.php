<?php

namespace App\Services\Validation;

use App\Models\Validation;

class ValidationChartDataService
{
    public function __construct(
        protected ValidationDataTransformerService $transformer
    ) {}

    public function getInvalidGroupsChartData(int $id): array
    {
        $validation = Validation::find($id);

        if (!$validation) {
            throw new \Exception('Validation data not found');
        }

        if ($validation->invalidGroups()->exists()) {
            $categoryCounts = $validation->invalidGroups()
                ->selectRaw('discrepancy_category, COUNT(*) as count')
                ->groupBy('discrepancy_category')
                ->get()
                ->mapWithKeys(fn($item) => [$item->discrepancy_category => $item->count])
                ->toArray();

            $sourceCounts = $validation->invalidGroups()
                ->selectRaw("
                    CASE
                        WHEN discrepancy_category = 'im_invalid' THEN 'Tidak Ditemukan di Sumber'
                        WHEN uploaded_total > source_total AND discrepancy_value > 0 THEN 'File Sumber'
                        WHEN source_total > uploaded_total AND discrepancy_value < 0 THEN 'File Diupload'
                        ELSE 'Tidak Diketahui'
                    END as source_label,
                    COUNT(*) as count
                ")
                ->groupByRaw("
                    CASE
                        WHEN discrepancy_category = 'im_invalid' THEN 'Tidak Ditemukan di Sumber'
                        WHEN uploaded_total > source_total AND discrepancy_value > 0 THEN 'File Sumber'
                        WHEN source_total > uploaded_total AND discrepancy_value < 0 THEN 'File Diupload'
                        ELSE 'Tidak Diketahui'
                    END
                ")
                ->get()
                ->mapWithKeys(fn($item) => [$item->source_label => $item->count])
                ->toArray();

            $topDiscrepancies = $validation->invalidGroups()
                ->selectRaw('key_value as key, discrepancy_value')
                ->orderByRaw('ABS(discrepancy_value) DESC')
                ->limit(5)
                ->get()
                ->map(fn($item) => [
                    'key' => $item->key,
                    'discrepancy_value' => (float) $item->discrepancy_value
                ])
                ->toArray();

            return [
                'categories' => $categoryCounts,
                'sources' => $sourceCounts,
                'topDiscrepancies' => $topDiscrepancies,
            ];
        }

        return $this->getInvalidGroupsChartDataFromJSON($validation);
    }

    private function getInvalidGroupsChartDataFromJSON(Validation $validation): array
    {
        $invalidGroups = $validation->validation_details['invalid_groups'] ?? [];

        $categoryCounts = [];
        $sourceCounts = [];
        $discrepancies = [];

        foreach ($invalidGroups as $key => $group) {
            $category = $group['discrepancy_category'];
            $categoryCounts[$category] = ($categoryCounts[$category] ?? 0) + 1;

            $sourceLabel = $this->transformer->getSourceLabel($group);
            $sourceCounts[$sourceLabel] = ($sourceCounts[$sourceLabel] ?? 0) + 1;

            $discrepancies[] = [
                'key' => $key,
                'discrepancy_value' => $group['discrepancy_value']
            ];
        }

        usort($discrepancies, fn($a, $b) => abs($b['discrepancy_value']) <=> abs($a['discrepancy_value']));
        $topDiscrepancies = array_slice($discrepancies, 0, 5);

        return [
            'categories' => $categoryCounts,
            'sources' => $sourceCounts,
            'topDiscrepancies' => $topDiscrepancies,
        ];
    }

    public function getMatchedGroupsChartData(int $id): array
    {
        $validation = Validation::find($id);

        if (!$validation) {
            throw new \Exception('Validation data not found');
        }

        if ($validation->matchedGroups()->exists()) {
            $noteCounts = $validation->matchedGroups()
                ->selectRaw('note, COUNT(*) as count')
                ->groupBy('note')
                ->get()
                ->mapWithKeys(fn($item) => [$item->note ?? 'Sum Matched' => $item->count])
                ->toArray();

            return [
                'notes' => $noteCounts,
            ];
        }

        return $this->getMatchedGroupsChartDataFromJSON($validation);
    }

    private function getMatchedGroupsChartDataFromJSON(Validation $validation): array
    {
        $matchedGroups = $validation->validation_details['matched_groups'] ?? [];
        $noteCounts = [];

        foreach ($matchedGroups as $group) {
            $note = $group['note'] ?? 'Sum Matched';
            $noteCounts[$note] = ($noteCounts[$note] ?? 0) + 1;
        }

        return [
            'notes' => $noteCounts,
        ];
    }
}
