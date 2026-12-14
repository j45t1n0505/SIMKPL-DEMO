import type { ApiEnvelope, DashboardData } from '@/types/maritime';

import { api } from '@/services/api';

export const dashboardService = {
  async getStats(): Promise<DashboardData> {
    const response = await api.get<ApiEnvelope<DashboardData>>('/dashboard/stats');

    return response.data.data;
  },
};
