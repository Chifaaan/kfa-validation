import { useState, useCallback } from 'react';

export interface PaginationState {
    currentPage: number;
    perPage: number;
    total: number;
    totalPages: number;
}

export interface FilterState {
    search: string;
    category: string;
    source: string;
}

export interface SortState {
    key: string;
    direction: 'asc' | 'desc';
}

export function useValidationFilters(initialFilters: Partial<FilterState> = {}) {
    const [filters, setFilters] = useState<FilterState>({
        search: '',
        category: '',
        source: '',
        ...initialFilters,
    });

    const [sort, setSort] = useState<SortState>({
        key: 'key',
        direction: 'asc',
    });

    const updateFilter = useCallback((field: keyof FilterState, value: string) => {
        setFilters((prev) => ({ ...prev, [field]: value }));
    }, []);

    const resetFilters = useCallback(() => {
        setFilters({ search: '', category: '', source: '' });
    }, []);

    const toggleSort = useCallback((key: string) => {
        setSort((prev) => ({
            key,
            direction: prev.key === key && prev.direction === 'asc' ? 'desc' : 'asc',
        }));
    }, []);

    return {
        filters,
        sort,
        updateFilter,
        resetFilters,
        toggleSort,
        setFilters,
        setSort,
    };
}
