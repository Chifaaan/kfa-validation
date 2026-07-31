<?php

namespace App\Services\Validation;

use App\Models\Validation;
use App\Models\ValidationSetting;

class ValidationDataRetrievalService
{
    public function getValidationSummary(int $id): ?array
    {
        $validation = Validation::find($id);

        if (!$validation) {
            return null;
        }

        $invalidGroupsCount = $validation->invalidGroups()->count();
        $matchedGroupsCount = $validation->matchedGroups()->count();

        if ($invalidGroupsCount === 0 && isset($validation->validation_details['invalid_groups'])) {
            $invalidGroupsCount = count($validation->validation_details['invalid_groups']);
        }
        if ($matchedGroupsCount === 0 && isset($validation->validation_details['matched_groups'])) {
            $matchedGroupsCount = count($validation->validation_details['matched_groups']);
        }

        return [
            'fileName' => $validation->file_name,
            'role' => $validation->role,
            'category' => $validation->document_category,
            'score' => $validation->score,
            'matched' => $validation->matched_records,
            'total' => $validation->total_records,
            'mismatched' => $validation->mismatched_records,
            'invalidGroups' => $invalidGroupsCount,
            'matchedGroups' => $matchedGroupsCount,
            'isValid' => $validation->mismatched_records === 0,
            'roundingValue' => $this->getRoundingValue(),
        ];
    }

    public function getRoundingValue(): float
    {
        return ValidationSetting::get('rounding_tolerance', 1000.01);
    }
}
