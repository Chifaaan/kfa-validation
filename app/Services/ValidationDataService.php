<?php

namespace App\Services;

use App\Services\Validation\ValidationDataRetrievalService;
use App\Services\Validation\ValidationGroupsService;
use App\Services\Validation\ValidationChartDataService;
use App\Services\Validation\ValidationDataTransformerService;

class ValidationDataService
{
    public function __construct(
        protected ValidationDataRetrievalService $retrievalService,
        protected ValidationGroupsService $groupsService,
        protected ValidationChartDataService $chartDataService,
        protected ValidationDataTransformerService $transformerService
    ) {}

    public function getValidationSummary(int $id): ?array
    {
        return $this->retrievalService->getValidationSummary($id);
    }

    public function getRoundingValue(): float
    {
        return $this->retrievalService->getRoundingValue();
    }

    public function getInvalidGroupsChartData(int $id): array
    {
        return $this->chartDataService->getInvalidGroupsChartData($id);
    }

    public function getMatchedGroupsChartData(int $id): array
    {
        return $this->chartDataService->getMatchedGroupsChartData($id);
    }

    public function getAllInvalidGroups(int $id): array
    {
        return $this->groupsService->getAllInvalidGroups($id);
    }

    public function getAllMatchedGroups(int $id): array
    {
        return $this->groupsService->getAllMatchedGroups($id);
    }

    public function getInvalidGroupsPaginated(int $id, array $filters): array
    {
        return $this->groupsService->getInvalidGroupsPaginated($id, $filters);
    }

    public function getSourceLabel(array $group): string
    {
        return $this->transformerService->getSourceLabel($group);
    }
}
