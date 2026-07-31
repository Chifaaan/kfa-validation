<?php

namespace App\Services\Validation;

class ValidationDataTransformerService
{
    public function getSourceLabel(array $group): string
    {
        $category = $group['discrepancy_category'] ?? '';

        if ($category === 'im_invalid') {
            return 'Tidak Ditemukan di Sumber';
        }

        $uploadedTotal = (float) ($group['uploaded_total'] ?? 0);
        $sourceTotal = (float) ($group['source_total'] ?? 0);
        $discrepancyValue = (float) ($group['discrepancy_value'] ?? 0);

        if ($uploadedTotal > $sourceTotal && $discrepancyValue > 0) {
            return 'File Sumber';
        }

        if ($sourceTotal > $uploadedTotal && $discrepancyValue < 0) {
            return 'File Diupload';
        }

        return 'Tidak Diketahui';
    }
}
