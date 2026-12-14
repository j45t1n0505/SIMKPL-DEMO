import { useInfiniteQuery, useQuery, type QueryClient } from '@tanstack/react-query';

import { dashboardService } from '@/services/dashboardService';
import { masterDataService } from '@/services/masterDataService';
import { movementService } from '@/services/movementService';
import type { MovementListParams } from '@/types/maritime';

export const queryKeys = {
  dashboard: ['dashboard', 'stats'] as const,
  dashboardV2: ['dashboard', 'v2-overview'] as const,
  masterData: ['master-data'] as const,
  movements: ['movements'] as const,
  movement: ['movement'] as const,
};

export function useDashboardQuery() {
  return useQuery({
    queryKey: queryKeys.dashboard,
    queryFn: () => dashboardService.getStats(),
  });
}

export function useV2OverviewQuery(portId?: number | null) {
  return useQuery({
    queryKey: [...queryKeys.dashboardV2, portId ?? null],
    queryFn: () => dashboardService.getV2Overview(portId),
    staleTime: 20_000,
    refetchInterval: 60_000,
    refetchIntervalInBackground: false,
  });
}

export function useMasterDataQuery() {
  return useQuery({
    queryKey: queryKeys.masterData,
    queryFn: () => masterDataService.get(),
    staleTime: 5 * 60_000,
  });
}

export function useMovementsQuery(filters: MovementListParams) {
  return useInfiniteQuery({
    queryKey: [...queryKeys.movements, filters],
    queryFn: ({ pageParam }) =>
      movementService.list({
        ...filters,
        page: pageParam,
        per_page: filters.per_page ?? 15,
      }),
    initialPageParam: 1,
    getNextPageParam: (lastPage) =>
      lastPage.meta.has_more_pages ? lastPage.meta.current_page + 1 : undefined,
  });
}

export function useMovementQuery(id: number | null) {
  return useQuery({
    queryKey: [...queryKeys.movement, id],
    queryFn: () => movementService.detail(id as number),
    enabled: id !== null && Number.isFinite(id) && id > 0,
    staleTime: 10_000,
  });
}

export async function invalidateMovementData(client: QueryClient): Promise<void> {
  await Promise.all([
    client.invalidateQueries({ queryKey: queryKeys.movements }),
    client.invalidateQueries({ queryKey: queryKeys.movement }),
    client.invalidateQueries({ queryKey: queryKeys.dashboard }),
    client.invalidateQueries({ queryKey: queryKeys.dashboardV2 }),
    client.invalidateQueries({ queryKey: queryKeys.masterData }),
  ]);
}
