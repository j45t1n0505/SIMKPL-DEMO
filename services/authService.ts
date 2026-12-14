import type { ApiEnvelope, HealthData, LoginData, LoginInput, MeData } from '@/types/maritime';

import { api } from '@/services/api';

export const authService = {
  async login(input: LoginInput): Promise<LoginData> {
    const response = await api.post<ApiEnvelope<LoginData>>('/login', input);

    return response.data.data;
  },

  async me(): Promise<MeData> {
    const response = await api.get<ApiEnvelope<MeData>>('/me');

    return response.data.data;
  },

  async logout(): Promise<void> {
    await api.post<ApiEnvelope<null>>('/logout');
  },

  async health(): Promise<HealthData> {
    const response = await api.get<ApiEnvelope<HealthData>>('/health');

    return response.data.data;
  },
};
