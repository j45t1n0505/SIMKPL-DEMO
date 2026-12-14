import * as SecureStore from 'expo-secure-store';
import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
  type ReactNode,
} from 'react';

import { useFeedback } from '@/context/FeedbackContext';
import { STORAGE_KEYS } from '@/lib/constants';
import { queryClient } from '@/lib/queryClient';
import {
  getApiBaseUrl,
  hydrateServerUrl,
  normalizeApiBaseUrl,
  persistServerUrl,
} from '@/lib/serverConfig';
import { authService } from '@/services/authService';
import {
  normalizeApiError,
  registerUnauthorizedHandler,
  setApiToken,
  syncApiBaseUrlFromRuntime,
} from '@/services/api';
import type {
  AuthUser,
  CachedUser,
  Capabilities,
  LoginData,
  LoginInput,
  MeData,
} from '@/types/maritime';

export type AuthStatus = 'loading' | 'authenticated' | 'unauthenticated';

const ANONYMOUS_CAPABILITIES: Capabilities = {
  is_admin: false,
  is_officer: false,
  is_read_only: true,
  can_create_movements: false,
  can_update_movements: false,
  can_delete_movements: false,
  can_approve_movements: false,
  can_reject_movements: false,
  can_export: false,
  can_download_documents: false,
};

interface AuthContextValue {
  status: AuthStatus;
  user: CachedUser | null;
  permissions: string[];
  capabilities: Capabilities;
  token: string | null;
  apiBaseUrl: string;
  expiresAt: string | null;
  syncError: string | null;
  login: (input: LoginInput) => Promise<CachedUser>;
  logout: () => Promise<void>;
  refreshSession: () => Promise<void>;
  configureServer: (url: string) => Promise<{ changed: boolean }>;
  clearSyncError: () => void;
}

const AuthContext = createContext<AuthContextValue | null>(null);

function toCachedUser(user: AuthUser): CachedUser {
  const { permissions: _permissions, ...cached } = user;

  return cached;
}

function applySession(
  data: LoginData | MeData,
  setters: {
    setUser: (user: CachedUser) => void;
    setPermissions: (permissions: string[]) => void;
    setExpiresAt?: (expiresAt: string | null) => void;
  },
): CachedUser {
  const cached = toCachedUser(data.user);

  setters.setUser(cached);
  setters.setPermissions(
    data.permissions.length > 0 ? data.permissions : data.user.permissions,
  );

  if (setters.setExpiresAt && 'expires_at' in data) {
    setters.setExpiresAt(data.expires_at);
  }

  return cached;
}

async function persistCachedUser(user: CachedUser): Promise<void> {
  await SecureStore.setItemAsync(STORAGE_KEYS.user, JSON.stringify(user));
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const { showToast } = useFeedback();
  const [status, setStatus] = useState<AuthStatus>('loading');
  const [user, setUser] = useState<CachedUser | null>(null);
  const [permissions, setPermissions] = useState<string[]>([]);
  const [token, setToken] = useState<string | null>(null);
  const [apiBaseUrl, setApiBaseUrl] = useState<string>(() => getApiBaseUrl());
  const [expiresAt, setExpiresAt] = useState<string | null>(null);
  const [syncError, setSyncError] = useState<string | null>(null);

  const statusRef = useRef<AuthStatus>('loading');
  const clearingRef = useRef(false);

  useEffect(() => {
    statusRef.current = status;
  }, [status]);

  const clearSession = useCallback(
    async (notify: boolean) => {
      if (clearingRef.current) {
        return;
      }

      clearingRef.current = true;

      try {
        setApiToken(null);
        setToken(null);
        setUser(null);
        setPermissions([]);
        setExpiresAt(null);
        setSyncError(null);
        setStatus('unauthenticated');
        queryClient.clear();

        await Promise.allSettled([
          SecureStore.deleteItemAsync(STORAGE_KEYS.token),
          SecureStore.deleteItemAsync(STORAGE_KEYS.user),
          SecureStore.deleteItemAsync(STORAGE_KEYS.expiresAt),
        ]);
      } finally {
        clearingRef.current = false;
      }

      if (notify) {
        showToast('Sesi Anda berakhir. Silakan login kembali.', 'warning');
      }
    },
    [showToast],
  );

  useEffect(() => {
    let active = true;

    const bootstrap = async () => {
      try {
        const baseUrl = await hydrateServerUrl();
        syncApiBaseUrlFromRuntime();

        if (!active) {
          return;
        }

        setApiBaseUrl(baseUrl);

        const [storedToken, storedUser, storedExpiry] = await Promise.all([
          SecureStore.getItemAsync(STORAGE_KEYS.token),
          SecureStore.getItemAsync(STORAGE_KEYS.user),
          SecureStore.getItemAsync(STORAGE_KEYS.expiresAt),
        ]);

        if (!active) {
          return;
        }

        if (!storedToken || !storedUser) {
          setApiToken(null);
          setStatus('unauthenticated');
          return;
        }

        let parsed: CachedUser;

        try {
          parsed = JSON.parse(storedUser) as CachedUser;
        } catch {
          await clearSession(false);
          return;
        }

        setApiToken(storedToken);
        setToken(storedToken);
        setUser(parsed);
        setExpiresAt(storedExpiry);
        setStatus('authenticated');

        try {
          const me = await authService.me();

          if (!active) {
            return;
          }

          const cached = applySession(me, {
            setUser,
            setPermissions,
            setExpiresAt,
          });

          setSyncError(null);
          await persistCachedUser(cached);
        } catch (error) {
          if (!active) {
            return;
          }

          const apiError = normalizeApiError(error);

          if (apiError.status === 401) {
            await clearSession(false);
          } else {
            setSyncError(apiError.message);
          }
        }
      } catch (error) {
        if (active) {
          setSyncError(normalizeApiError(error).message);
          setStatus('unauthenticated');
        }
      }
    };

    void bootstrap();

    return () => {
      active = false;
    };
  }, [clearSession]);

  useEffect(() => {
    registerUnauthorizedHandler(() => {
      if (statusRef.current !== 'authenticated') {
        return;
      }

      void clearSession(true);
    });

    return () => {
      registerUnauthorizedHandler(null);
    };
  }, [clearSession]);

  const login = useCallback(async (input: LoginInput): Promise<CachedUser> => {
    const data = await authService.login(input);
    const cached = toCachedUser(data.user);

    setApiToken(data.token);
    setToken(data.token);
    setUser(cached);
    setPermissions(
      data.permissions.length > 0 ? data.permissions : data.user.permissions,
    );
    setExpiresAt(data.expires_at);
    setSyncError(null);
    setStatus('authenticated');
    queryClient.clear();

    await Promise.allSettled([
      SecureStore.setItemAsync(STORAGE_KEYS.token, data.token),
      persistCachedUser(cached),
      SecureStore.setItemAsync(STORAGE_KEYS.expiresAt, data.expires_at),
    ]);

    return cached;
  }, []);

  const logout = useCallback(async (): Promise<void> => {
    try {
      await authService.logout();
    } catch {
      // Local session is cleared even when the network is unavailable.
    }

    await clearSession(false);
  }, [clearSession]);

  const refreshSession = useCallback(async (): Promise<void> => {
    const me = await authService.me();
    const cached = applySession(me, {
      setUser,
      setPermissions,
      setExpiresAt,
    });

    setSyncError(null);
    await persistCachedUser(cached);
  }, []);

  const configureServer = useCallback(
    async (url: string): Promise<{ changed: boolean }> => {
      const normalized = normalizeApiBaseUrl(url);
      const changed = normalized !== apiBaseUrl;

      if (!changed) {
        return { changed: false };
      }

      await persistServerUrl(normalized);
      syncApiBaseUrlFromRuntime();
      setApiBaseUrl(normalized);

      if (statusRef.current === 'authenticated') {
        await clearSession(false);
        showToast('Alamat server berubah. Silakan login kembali.', 'info');
      }

      return { changed: true };
    },
    [apiBaseUrl, clearSession, showToast],
  );

  const clearSyncError = useCallback(() => setSyncError(null), []);

  const capabilities = user?.capabilities ?? ANONYMOUS_CAPABILITIES;

  const value = useMemo<AuthContextValue>(
    () => ({
      status,
      user,
      permissions,
      capabilities,
      token,
      apiBaseUrl,
      expiresAt,
      syncError,
      login,
      logout,
      refreshSession,
      configureServer,
      clearSyncError,
    }),
    [
      status,
      user,
      permissions,
      capabilities,
      token,
      apiBaseUrl,
      expiresAt,
      syncError,
      login,
      logout,
      refreshSession,
      configureServer,
      clearSyncError,
    ],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const context = useContext(AuthContext);

  if (!context) {
    throw new Error('useAuth harus dipakai di dalam AuthProvider.');
  }

  return context;
}
