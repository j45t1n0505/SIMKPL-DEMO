import type { ApiEnvelope, MasterData } from '@/types/maritime';

import { api } from '@/services/api';

export const masterDataService = {
  async get(): Promise<MasterData> {
    const response = await api.get<ApiEnvelope<MasterData>>('/master-data');

    return response.data.data;
  },
};
