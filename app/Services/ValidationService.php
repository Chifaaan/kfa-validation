<?php

namespace App\Services;

use App\Services\Validation\ValidationPipeline;
use App\Services\Validation\ValidationContext;
use App\Services\Validation\Steps\LoadConfigStep;
use App\Services\Validation\Steps\LoadValidationDataStep;
use App\Services\Validation\Steps\BuildValidationMapStep;
use App\Services\Validation\Steps\LoadUploadedDataStep;
use App\Services\Validation\Steps\BuildUploadedMapStep;
use App\Services\Validation\Steps\CompareDataStep;
use App\Services\Validation\Steps\CategorizeRowsStep;
use App\Services\Validation\Steps\SaveResultsStep;

class ValidationService
{
    private ValidationPipeline $pipeline;

    public function __construct(
        ValidationPipeline $pipeline,
        private LoadConfigStep $loadConfigStep,
        private LoadValidationDataStep $loadValidationDataStep,
        private BuildValidationMapStep $buildValidationMapStep,
        private LoadUploadedDataStep $loadUploadedDataStep,
        private BuildUploadedMapStep $buildUploadedMapStep,
        private CompareDataStep $compareDataStep,
        private CategorizeRowsStep $categorizeRowsStep,
        private SaveResultsStep $saveResultsStep,
    ) {
        $this->pipeline = $pipeline;
        $this->setupPipeline();
    }

    /**
     * Setup validation pipeline with step sequence
     */
    private function setupPipeline(): void
    {
        $this->pipeline
            ->addStep($this->loadConfigStep)
            ->addStep($this->loadValidationDataStep)
            ->addStep($this->buildValidationMapStep)
            ->addStep($this->loadUploadedDataStep)
            ->addStep($this->buildUploadedMapStep)
            ->addStep($this->compareDataStep)
            ->addStep($this->categorizeRowsStep)
            ->addStep($this->saveResultsStep);
    }

    /**
     * Validate document using pipeline pattern
     */
    public function validateDocument(
        string $filename,
        string $documentType,
        string $documentCategory,
        int $headerRow = 1,
        ?int $userId = null,
        ?int $existingValidationId = null
    ): array {
        $context = new ValidationContext(
            filename: $filename,
            documentType: $documentType,
            documentCategory: $documentCategory,
            headerRow: $headerRow,
            userId: $userId,
            existingValidationId: $existingValidationId
        );

        $context = $this->pipeline->execute($context);

        return $context->toArray();
    }
}
