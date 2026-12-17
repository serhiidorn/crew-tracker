import { useQuery } from '@tanstack/react-query';
import { api } from './api';

const REFRESH_MS = 30 * 60 * 1000;

/** Also renews the live updates cookie, which lives for an hour. */
export function useMe() {
    return useQuery({ queryKey: ['me'], queryFn: api.me, refetchInterval: REFRESH_MS, staleTime: REFRESH_MS });
}

export function useIsOwner(): boolean {
    return useMe().data?.role === 'owner';
}
