import type {
  ApiEnvelope,
  MovementListParams,
  MovementListResult,
  MovementMutationPayload,
  PaginationMeta,
  QuickActionName,
  QuickStatusResult,
  StatusAction,
  VesselMovement,
} from '@/types/maritime';

import { buildQueryParams } from '@/lib/movementFilters';
import { api } from '@/services/api';

function fallbackMeta(items: VesselMovement[]): PaginationMeta {
  return {
    current_page: 1,
    last_page: 1,
    per_page: items.length > 0 ? items.length : 15,
    total: items.length,
    from: items.length > 0 ? 1 : null,
    to: items.length > 0 ? items.length : null,
    has_more_pages: false,
  };
}

export const movementService = {
  async list(params: MovementListParams): Promise<MovementListResult> {
    const response = await api.get<ApiEnvelope<VesselMovement[]>>('/vessel-movements', {
      params: buildQueryParams(params),
    });

    return {
      items: response.data.data ?? [],
      meta:
        (response.data.meta as PaginationMeta | undefined) ??
        fallbackMeta(response.data.data ?? []),
    };
  },

  async detail(id: number): Promise<VesselMovement> {
    const response = await api.get<ApiEnvelope<{ movement: VesselMovement }>>(
      `/vessel-movements/${id}`,
    );

    return response.data.data.movement;
  },

  async create(payload: MovementMutationPayload): Promise<VesselMovement> {
    const response = await api.post<ApiEnvelope<{ movement: VesselMovement }>>(
      '/vessel-movements',
      payload,
    );

    return response.data.data.movement;
  },

  async update(id: number, payload: Partial<MovementMutationPayload>): Promise<VesselMovement> {
    const response = await api.put<ApiEnvelope<{ movement: VesselMovement }>>(
      `/vessel-movements/${id}`,
      payload,
    );

    return response.data.data.movement;
  },

  async remove(id: number): Promise<void> {
    await api.delete<ApiEnvelope<null>>(`/vessel-movements/${id}`);
  },

  async updateStatus(id: number, action: StatusAction, reason?: string): Promise<VesselMovement> {
    const response = await api.patch<ApiEnvelope<{ movement: VesselMovement }>>(
      `/vessel-movements/${id}/status`,
      {
        action,
        reason: reason?.trim() ? reason.trim() : undefined,
      },
    );

    return response.data.data.movement;
  },

  async quickStatus(
    id: number,
    action: QuickActionName | 'auto' = 'auto',
  ): Promise<QuickStatusResult> {
    const response = await api.patch<
      ApiEnvelope<{ movement: VesselMovement; applied_action: QuickActionName }>
    >(`/vessel-movements/${id}/quick-status`, { action });

    return {
      movement: response.data.data.movement,
      applied_action: response.data.data.applied_action,
      message: response.data.message,
    };
  },
};
