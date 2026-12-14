import Constants from 'expo-constants';
import { Platform } from 'react-native';
import * as SecureStore from 'expo-secure-store';

import { STORAGE_KEYS } from '@/lib/constants';

let currentApiBaseUrl = readDefaultApiUrl();

function inferDevelopmentApiUrl(): string | null {
  if (Platform.OS === 'web' && typeof window !== 'undefined' && window.location?.hostname) {
    const protocol = window.location.protocol === 'https:' ? 'https:' : 'http:';

    return `${protocol}//${window.location.hostname}:8000/api/v1`;
  }

  const hostUri = Constants.expoConfig?.hostUri;

  if (!hostUri) {
    return null;
  }

  const host = hostUri.split(':')[0]?.trim();

  if (!host) {
    return null;
  }

  const resolvedHost =
    Platform.OS === 'android' && (host === 'localhost' || host === '127.0.0.1')
      ? '10.0.2.2'
      : host;

  return `http://${resolvedHost}:8000/api/v1`;
}

export function readDefaultApiUrl(): string {
  const configured = process.env.EXPO_PUBLIC_API_URL
    ?? inferDevelopmentApiUrl()
    ?? (Constants.expoConfig?.extra?.apiUrl as string | undefined)
    ?? 'http://10.0.2.2:8000/api/v1';

  try {
    return normalizeApiBaseUrl(configured);
  } catch {
    return 'http://10.0.2.2:8000/api/v1';
  }
}

export function normalizeApiBaseUrl(input: string): string {
  let value = input.trim();

  if (value.length === 0) {
    throw new Error('URL server API wajib diisi.');
  }

  if (!/^https?:\/\//i.test(value)) {
    value = `http://${value}`;
  }

  value = value.replace(/\/+$/, '');

  if (/\/api\/v1$/i.test(value)) {
    return value;
  }

  if (/\/api$/i.test(value)) {
    return `${value}/v1`;
  }

  return `${value}/api/v1`;
}

export function getApiBaseUrl(): string {
  return currentApiBaseUrl;
}

export function getApiOrigin(): string {
  return currentApiBaseUrl.replace(/\/api\/v1\/?$/i, '');
}

export function resolveApiAssetUrl(path: string): string {
  if (/^https?:\/\//i.test(path)) {
    return path;
  }

  if (path.startsWith('/api/')) {
    return `${getApiOrigin()}${path}`;
  }

  if (path.startsWith('/')) {
    return `${currentApiBaseUrl}${path}`;
  }

  return `${currentApiBaseUrl}/${path}`;
}

export function setRuntimeApiBaseUrl(url: string): string {
  currentApiBaseUrl = normalizeApiBaseUrl(url);

  return currentApiBaseUrl;
}

export async function hydrateServerUrl(): Promise<string> {
  const stored = await SecureStore.getItemAsync(STORAGE_KEYS.apiBaseUrl);

  if (stored) {
    try {
      currentApiBaseUrl = normalizeApiBaseUrl(stored);
    } catch {
      currentApiBaseUrl = readDefaultApiUrl();
    }
  }

  return currentApiBaseUrl;
}

export async function persistServerUrl(url: string): Promise<string> {
  const normalized = setRuntimeApiBaseUrl(url);
  await SecureStore.setItemAsync(STORAGE_KEYS.apiBaseUrl, normalized);

  return normalized;
}
