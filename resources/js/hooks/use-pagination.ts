import { useState, useCallback } from 'react';

export interface UsePaginationOptions {
    initialPage?: number;
    initialPerPage?: number;
}

export function usePagination(options: UsePaginationOptions = {}) {
    const [page, setPage] = useState<number>(options.initialPage ?? 1);
    const [perPage, setPerPage] = useState<number>(options.initialPerPage ?? 10);

    const nextPage = useCallback(() => setPage((p) => p + 1), []);
    const prevPage = useCallback(() => setPage((p) => Math.max(1, p - 1)), []);
    const goToPage = useCallback((p: number) => setPage(Math.max(1, p)), []);
    const changePerPage = useCallback((newPerPage: number) => {
        setPerPage(newPerPage);
        setPage(1);
    }, []);

    return {
        page,
        perPage,
        setPage,
        setPerPage,
        nextPage,
        prevPage,
        goToPage,
        changePerPage,
    };
}
