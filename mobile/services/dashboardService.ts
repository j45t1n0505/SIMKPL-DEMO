import type {
  ApiEnvelope,
  DashboardData,
  DashboardOverviewV2,
} from '@/types/maritime';

import { api } from '@/services/api';

export const dashboardService = {
  async getStats(): Promise<DashboardData> {
    const response = await api.get<ApiEnvelope<DashboardData>>('/dashboard/stats');

    return response.data.data;
  },

  async getV2Overview(portId?: number | null): Promise<DashboardOverviewV2> {
    const response = await api.get<ApiEnvelope<DashboardOverviewV2>>(
      '/dashboard/v2-overview',
      {
        params: portId ? { port_id: portId } : undefined,
      },
    );

    return response.data.data;
  },
};
