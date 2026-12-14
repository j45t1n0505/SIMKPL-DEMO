import axios, { AxiosError, AxiosInstance } from 'axios';

import { getApiBaseUrl, normalizeApiBaseUrl, setRuntimeApiBaseUrl } from '@/lib/serverConfig';

export class ApiError extends Error {
  status?: number;
  errors?: Record<string, string[]>;
  isNetworkError: boolean;

  constructor(
    message: string,
    options: {
      status?: number;
      errors?: Record<string, string[]>;
      isNetworkError?: boolean;
    } = {},
  ) {
    super(message);
    this.name = 'ApiError';
    this.status = options.status;
    this.errors = options.errors;
    this.isNetworkError = options.isNetworkError ?? false;
  }
}

let authToken: string | null = null;
let unauthorizedHandler: (() => void) | null = null;

export const api: AxiosInstance = axios.create({
  baseURL: getApiBaseUrl(),
  timeout: 20_000,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

export function setApiToken(token: string | null): void {
  authToken = token;
}

export function getApiToken(): string | null {
  return authToken;
}

export function registerUnauthorizedHandler(handler: (() => void) | null): void {
  unauthorizedHandler = handler;
}

export function triggerUnauthorized(): void {
  unauthorizedHandler?.();
}

export function setApiBaseUrl(baseUrl: string): string {
  const normalized = setRuntimeApiBaseUrl(baseUrl);
  api.defaults.baseURL = normalized;

  return normalized;
}

export function syncApiBaseUrlFromRuntime(): void {
  api.defaults.baseURL = getApiBaseUrl();
}

api.interceptors.request.use((config) => {
  if (authToken) {
    config.headers = config.headers ?? {};
    config.headers.Authorization = `Bearer ${authToken}`;
  }

  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    if (error.response?.status === 401 && unauthorizedHandler) {
      unauthorizedHandler();
    }

    return Promise.reject(error);
  },
);

export function normalizeApiError(error: unknown): ApiError {
  if (error instanceof ApiError) {
    return error;
  }

  if (axios.isAxiosError(error)) {
    const status = error.response?.status;
    const responseData = error.response?.data as
      | { message?: string; errors?: Record<string, string[]> }
      | undefined;

    if (!error.response) {
      const message = error.code === 'ECONNABORTED'
        ? 'Koneksi ke server SIMKPL melewati batas waktu. Periksa jaringan dan URL server.'
        : `Tidak dapat terhubung ke server SIMKPL di ${getApiBaseUrl()}. Periksa jaringan, alamat server, dan status API.`;

      return new ApiError(message, { isNetworkError: true });
    }

    const fallback = status === 401
      ? 'Sesi Anda berakhir. Silakan login kembali.'
      : status === 403
        ? 'Anda tidak memiliki hak akses untuk tindakan ini.'
        : status === 404
          ? 'Data yang diminta tidak ditemukan.'
          : status === 422
            ? 'Data yang dikirim belum valid.'
            : status === 429
              ? 'Terlalu banyak percobaan. Tunggu beberapa saat lalu coba lagi.'
              : 'Terjadi kesalahan pada server SIMKPL.';

    return new ApiError(responseData?.message || fallback, {
      status,
      errors: responseData?.errors,
    });
  }

  if (error instanceof Error) {
    return new ApiError(error.message);
  }

  return new ApiError('Terjadi kesalahan yang tidak terduga.');
}

export function firstValidationError(error: ApiError): string | null {
  if (!error.errors) {
    return null;
  }

  const first = Object.values(error.errors).flat()[0];

  return first ?? null;
}

export async function testApiConnection(baseUrl: string): Promise<{
  url: string;
  message: string;
  serverTime: string;
}> {
  const normalized = normalizeApiBaseUrl(baseUrl);

  try {
    const response = await axios.get(`${normalized}/health`, {
      timeout: 12_000,
      headers: { Accept: 'application/json' },
    });

    if (response.data?.success !== true) {
      throw new ApiError('Server merespons, tetapi bukan endpoint SIMKPL API yang valid.', {
        status: response.status,
      });
    }

    return {
      url: normalized,
      message: response.data?.data?.app_name ?? 'SIMKPL API',
      serverTime: response.data?.data?.server_time ?? new Date().toISOString(),
    };
  } catch (error) {
    if (error instanceof ApiError) {
      throw error;
    }

    throw normalizeApiError(error);
  }
}
