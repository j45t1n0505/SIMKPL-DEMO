import { useEffect, useMemo, useState } from 'react';
import {
  Alert,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  RefreshControl,
  ScrollView,
  Text,
  View,
} from 'react-native';
import { router } from 'expo-router';
import Constants from 'expo-constants';
import {
  AtSign,
  Building2,
  Check,
  ChevronDown,
  ChevronUp,
  CircleUserRound,
  Clock3,
  Download,
  Edit3,
  Eye,
  FileDown,
  Fingerprint,
  Info,
  KeyRound,
  LogOut,
  Mail,
  Phone,
  RefreshCw,
  Server,
  ShieldCheck,
  Smartphone,
  Trash2,
  UserRound,
  Wifi,
  WifiOff,
  X,
  type LucideIcon,
} from 'lucide-react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { Button } from '@/components/ui/Button';
import { RoleBadge } from '@/components/ui/RoleBadge';
import { SectionCard } from '@/components/ui/SectionCard';
import { TextField } from '@/components/ui/TextField';
import { useAuth } from '@/context/AuthContext';
import { useFeedback } from '@/context/FeedbackContext';
import { cn } from '@/lib/cn';
import {
  formatDateTime,
  formatDateLong,
  shortApiHost,
} from '@/lib/format';
import {
  firstValidationError,
  normalizeApiError,
  testApiConnection,
} from '@/services/api';
import type { Capabilities } from '@/types/maritime';

interface CapabilityRow {
  label: string;
  description: string;
  enabled: boolean;
  icon: typeof Check;
}

function buildCapabilities(capabilities: Capabilities): CapabilityRow[] {
  return [
    {
      label: 'Buat PKK baru',
      description: 'Mendaftarkan pergerakan kapal ke sistem',
      enabled: capabilities.can_create_movements,
      icon: Edit3,
    },
    {
      label: 'Ubah data pergerakan',
      description: 'Memperbarui jadwal, muatan, dan dokumen',
      enabled: capabilities.can_update_movements,
      icon: FileDown,
    },
    {
      label: 'Hapus pergerakan',
      description: 'Menghapus PKK dari basis data',
      enabled: capabilities.is_admin,
      icon: Trash2,
    },
    {
      label: 'Setujui SPB',
      description: 'Menerbitkan surat persetujuan berlayar',
      enabled: capabilities.can_approve_movements,
      icon: ShieldCheck,
    },
    {
      label: 'Tolak pengajuan',
      description: 'Menolak SPB dengan alasan tertulis',
      enabled: capabilities.can_reject_movements,
      icon: X,
    },
    {
      label: 'Export laporan Excel',
      description: 'Mengunduh rekap pergerakan kapal',
      enabled: capabilities.can_export,
      icon: Download,
    },
    {
      label: 'Unduh dokumen kapal',
      description: 'Mengambil berkas dokumen dari server',
      enabled: capabilities.can_download_documents,
      icon: FileDown,
    },
    {
      label: 'Akses baca-saja',
      description: 'Melengkapi seluruh data tanpa mutasi',
      enabled: capabilities.is_read_only,
      icon: Eye,
    },
  ];
}

function InfoRow({
  icon,
  label,
  value,
}: {
  icon: LucideIcon;
  label: string;
  value: string;
}) {
  const Icon = icon;

  return (
    <View className="flex-row items-start gap-3 border-b border-white/[0.05] py-3 last:border-b-0">
      <View className="mt-0.5 h-8 w-8 items-center justify-center rounded-xl border border-white/[0.06] bg-white/[0.03]">
        <Icon size={14} color="#64748B" />
      </View>
      <View className="flex-1">
        <Text className="text-[10px] uppercase tracking-wider text-slate-500">{label}</Text>
        <Text className="mt-0.5 text-sm font-medium text-slate-200">{value}</Text>
      </View>
    </View>
  );
}

export default function ProfileScreen() {
  const {
    user,
    permissions,
    capabilities,
    apiBaseUrl,
    expiresAt,
    syncError,
    configureServer,
    refreshSession,
    logout,
    clearSyncError,
  } = useAuth();
  const { showToast } = useFeedback();

  const [serverOpen, setServerOpen] = useState(false);
  const [serverUrl, setServerUrl] = useState(apiBaseUrl);
  const [testing, setTesting] = useState(false);
  const [savingServer, setSavingServer] = useState(false);
  const [refreshingSession, setRefreshingSession] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const [capabilitiesOpen, setCapabilitiesOpen] = useState(false);
  const [permissionsOpen, setPermissionsOpen] = useState(false);
  const [testResult, setTestResult] = useState<{ ok: boolean; message: string } | null>(null);

  useEffect(() => {
    setServerUrl(apiBaseUrl);
  }, [apiBaseUrl]);

  const capabilityRows = useMemo(
    () => buildCapabilities(capabilities),
    [capabilities],
  );

  const roleNames = useMemo(
    () => (user?.roles ?? []).map((role) => role.label || role.name).join(' · '),
    [user?.roles],
  );

  const version = Constants.expoConfig?.version ?? '2.0.0';
  const buildNumber =
    Platform.OS === 'ios'
      ? Constants.expoConfig?.ios?.buildNumber
      : Constants.expoConfig?.android?.versionCode;

  const runConnectionTest = async () => {
    setTesting(true);
    setTestResult(null);

    try {
      const result = await testApiConnection(serverUrl);
      setTestResult({
        ok: true,
        message: `Terhubung ke ${result.message}. Waktu server ${formatDateTime(result.serverTime)}.`,
      });
    } catch (caught) {
      setTestResult({
        ok: false,
        message: normalizeApiError(caught).message,
      });
    } finally {
      setTesting(false);
    }
  };

  const persistServer = async () => {
    setSavingServer(true);

    try {
      const result = await configureServer(serverUrl);

      if (!result.changed) {
        showToast('Alamat server tidak berubah.', 'info');
        return;
      }

      showToast('Alamat server baru disimpan. Silakan login kembali.', 'success');
      router.replace('/(auth)/login');
    } catch (caught) {
      const apiError = normalizeApiError(caught);
      showToast(firstValidationError(apiError) ?? apiError.message, 'error');
    } finally {
      setSavingServer(false);
    }
  };

  const applyServer = () => {
    if (serverUrl.trim() === apiBaseUrl.trim()) {
      void persistServer();
      return;
    }

    Alert.alert(
      'Ganti alamat server?',
      'Perubahan alamat API akan mengakhiri sesi Anda saat ini. Anda perlu login kembali pada server baru.',
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ganti Server',
          style: 'destructive',
          onPress: () => {
            void persistServer();
          },
        },
      ],
    );
  };

  const syncSession = async () => {
    setRefreshingSession(true);

    try {
      await refreshSession();
      showToast('Sesi dan hak akses berhasil disegarkan.', 'success');
    } catch (caught) {
      const apiError = normalizeApiError(caught);
      showToast(firstValidationError(apiError) ?? apiError.message, 'error');
    } finally {
      setRefreshingSession(false);
    }
  };

  const performLogout = async () => {
    setLoggingOut(true);

    try {
      await logout();
      showToast('Anda telah keluar dari SIMKPL Maritime.', 'info');
      router.replace('/(auth)/login');
    } finally {
      setLoggingOut(false);
    }
  };

  const confirmLogout = () => {
    Alert.alert(
      'Keluar dari SIMKPL?',
      'Token sesi pada perangkat ini akan dihapus. Anda perlu login kembali untuk mengakses data.',
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Keluar',
          style: 'destructive',
          onPress: () => {
            void performLogout();
          },
        },
      ],
    );
  };

  return (
    <SafeAreaView className="flex-1 bg-navy-950" edges={['top']}>
      <KeyboardAvoidingView
        className="flex-1"
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          className="flex-1"
          contentContainerStyle={{
            paddingHorizontal: 20,
            paddingTop: 16,
            paddingBottom: 40,
          }}
          showsVerticalScrollIndicator={false}
          keyboardShouldPersistTaps="handled"
          refreshControl={
            <RefreshControl
              refreshing={refreshingSession}
              onRefresh={() => {
                void syncSession();
              }}
              tintColor="#22D3EE"
              colors={['#22D3EE']}
              progressBackgroundColor="#0E1728"
            />
          }
        >
          <Text className="text-[10px] font-semibold uppercase tracking-widest text-cyan-300/80">
            Akun & Keamanan
          </Text>
          <Text className="mt-1 text-2xl font-bold text-white">Profil Pengguna</Text>
          <Text className="mt-0.5 text-xs text-slate-500">
            Identitas, hak akses, dan konfigurasi koneksi perangkat.
          </Text>

          <View className="mt-5 rounded-[28px] border border-white/[0.08] bg-navy-900/90 p-5">
            <View className="flex-row items-start gap-4">
              <View className="h-16 w-16 items-center justify-center rounded-3xl border border-cyan-400/30 bg-cyan-500/10">
                <Text className="text-xl font-bold tracking-wider text-cyan-200">
                  {user?.initials ?? 'SK'}
                </Text>
              </View>

              <View className="flex-1">
                <Text className="text-lg font-bold text-white" numberOfLines={1}>
                  {user?.name ?? 'Pengguna SIMKPL'}
                </Text>
                <Text className="mt-0.5 text-xs text-slate-500" numberOfLines={1}>
                  {user?.job_title ?? 'Maritime Control Tower'}
                </Text>
                <View className="mt-2 flex-row flex-wrap items-center gap-1.5">
                  <View className="flex-row items-center gap-1 rounded-full border border-white/10 bg-white/[0.04] px-2 py-0.5">
                    <Fingerprint size={10} color="#64748B" />
                    <Text className="text-[9px] font-medium uppercase tracking-wide text-slate-400">
                      ID {user?.id ?? '—'}
                    </Text>
                  </View>
                  <View
                    className={cn(
                      'rounded-full border px-2 py-0.5',
                      user?.is_active
                        ? 'border-emerald-400/25 bg-emerald-500/10'
                        : 'border-rose-400/25 bg-rose-500/10',
                    )}
                  >
                    <Text
                      className={cn(
                        'text-[9px] font-semibold uppercase tracking-wide',
                        user?.is_active ? 'text-emerald-300' : 'text-rose-300',
                      )}
                    >
                      {user?.is_active ? 'Akun aktif' : 'Akun nonaktif'}
                    </Text>
                  </View>
                </View>
              </View>
            </View>

            <View className="mt-4 flex-row items-center justify-between gap-2 border-t border-white/[0.06] pt-4">
              <RoleBadge capabilities={capabilities} compact />
              <Text className="flex-1 text-right text-[10px] text-slate-500" numberOfLines={1}>
                {roleNames || 'Tanpa peran'}
              </Text>
            </View>
          </View>

          {syncError ? (
            <Pressable
              onPress={() => {
                clearSyncError();
                void syncSession();
              }}
              className="mt-3 flex-row items-start gap-2 rounded-2xl border border-amber-400/25 bg-amber-500/10 p-3.5"
            >
              <Info size={16} color="#FBBF24" />
              <View className="flex-1">
                <Text className="text-[11px] leading-5 text-amber-100">{syncError}</Text>
                <Text className="mt-0.5 text-[10px] font-semibold text-amber-300">
                  Ketuk untuk menyegarkan sesi
                </Text>
              </View>
            </Pressable>
          ) : null}

          <View className="mt-3">
            <SectionCard
              title="Informasi Akun"
              subtitle="Data profil yang tersinkron dengan server"
              icon={<CircleUserRound size={17} color="#22D3EE" />}
            >
              <InfoRow icon={Mail} label="Email" value={user?.email ?? '—'} />
              <InfoRow icon={AtSign} label="Username" value={user?.username ?? '—'} />
              <InfoRow icon={Phone} label="Telepon" value={user?.phone ?? '—'} />
              <InfoRow icon={Building2} label="Unit kerja" value={user?.job_title ?? '—'} />
              <InfoRow
                icon={Clock3}
                label="Login terakhir"
                value={formatDateTime(user?.last_login_at)}
              />
            </SectionCard>
          </View>

          <View className="mt-3">
            <SectionCard
              title="Hak Akses"
              subtitle="Kapabilitas akun pada API SIMKPL"
              icon={<ShieldCheck size={17} color="#34D399" />}
              action={
                <Pressable
                  onPress={() => setCapabilitiesOpen((previous) => !previous)}
                  className="h-8 w-8 items-center justify-center rounded-xl border border-white/10 bg-white/[0.04]"
                >
                  {capabilitiesOpen ? (
                    <ChevronUp size={15} color="#94A3B8" />
                  ) : (
                    <ChevronDown size={15} color="#94A3B8" />
                  )}
                </Pressable>
              }
            >
              <View className="flex-row flex-wrap gap-2">
                {capabilityRows.slice(0, 4).map((row) => (
                  <View
                    key={row.label}
                    className={cn(
                      'min-w-[47%] flex-1 rounded-2xl border px-3 py-2.5',
                      row.enabled
                        ? 'border-emerald-400/20 bg-emerald-500/[0.07]'
                        : 'border-white/[0.06] bg-white/[0.025]',
                    )}
                  >
                    <View className="flex-row items-center gap-1.5">
                      <View
                        className={cn(
                          'h-4 w-4 items-center justify-center rounded-full',
                          row.enabled ? 'bg-emerald-500/20' : 'bg-slate-500/15',
                        )}
                      >
                        {row.enabled ? (
                          <Check size={10} color="#6EE7B7" />
                        ) : (
                          <X size={10} color="#64748B" />
                        )}
                      </View>
                      <Text
                        className={cn(
                          'flex-1 text-[10px] font-semibold',
                          row.enabled ? 'text-emerald-200' : 'text-slate-500',
                        )}
                        numberOfLines={1}
                      >
                        {row.label}
                      </Text>
                    </View>
                  </View>
                ))}
              </View>

              {capabilitiesOpen ? (
                <View className="mt-3 gap-2 border-t border-white/[0.06] pt-3">
                  {capabilityRows.map((row) => {
                    const Icon = row.icon;

                    return (
                      <View
                        key={row.label}
                        className="flex-row items-center gap-3 rounded-2xl border border-white/[0.05] bg-navy-950/40 px-3 py-2.5"
                      >
                        <View
                          className={cn(
                            'h-8 w-8 items-center justify-center rounded-xl border',
                            row.enabled
                              ? 'border-emerald-400/20 bg-emerald-500/10'
                              : 'border-white/[0.06] bg-white/[0.03]',
                          )}
                        >
                          <Icon
                            size={14}
                            color={row.enabled ? '#6EE7B7' : '#475569'}
                          />
                        </View>
                        <View className="flex-1">
                          <Text
                            className={cn(
                              'text-xs font-semibold',
                              row.enabled ? 'text-slate-200' : 'text-slate-500',
                            )}
                          >
                            {row.label}
                          </Text>
                          <Text className="mt-0.5 text-[10px] leading-4 text-slate-500">
                            {row.description}
                          </Text>
                        </View>
                        <Text
                          className={cn(
                            'text-[9px] font-bold uppercase tracking-wider',
                            row.enabled ? 'text-emerald-300' : 'text-slate-600',
                          )}
                        >
                          {row.enabled ? 'Aktif' : 'Tidak'}
                        </Text>
                      </View>
                    );
                  })}

                  {permissions.length > 0 ? (
                    <Pressable
                      onPress={() => setPermissionsOpen((previous) => !previous)}
                      className="mt-1 flex-row items-center justify-between rounded-2xl border border-white/[0.06] bg-white/[0.025] px-3 py-2.5"
                    >
                      <View className="flex-row items-center gap-2">
                        <KeyRound size={13} color="#67E8F9" />
                        <Text className="text-[11px] font-semibold text-slate-300">
                          {permissions.length} permission terdaftar
                        </Text>
                      </View>
                      {permissionsOpen ? (
                        <ChevronUp size={14} color="#64748B" />
                      ) : (
                        <ChevronDown size={14} color="#64748B" />
                      )}
                    </Pressable>
                  ) : null}

                  {permissionsOpen ? (
                    <View className="flex-row flex-wrap gap-1.5">
                      {permissions.map((permission) => (
                        <View
                          key={permission}
                          className="rounded-full border border-white/[0.07] bg-white/[0.03] px-2 py-1"
                        >
                          <Text className="text-[9px] text-slate-400">{permission}</Text>
                        </View>
                      ))}
                    </View>
                  ) : null}
                </View>
              ) : null}
            </SectionCard>
          </View>

          <View className="mt-3">
            <SectionCard
              title="Koneksi Server"
              subtitle={shortApiHost(apiBaseUrl)}
              icon={<Server size={17} color="#C4B5FD" />}
              action={
                <Pressable
                  onPress={() => setServerOpen((previous) => !previous)}
                  className="h-8 w-8 items-center justify-center rounded-xl border border-white/10 bg-white/[0.04]"
                >
                  {serverOpen ? (
                    <ChevronUp size={15} color="#94A3B8" />
                  ) : (
                    <ChevronDown size={15} color="#64748B" />
                  )}
                </Pressable>
              }
            >
              <View className="rounded-2xl border border-white/[0.05] bg-navy-950/50 px-3.5 py-3">
                <Text className="text-[10px] uppercase tracking-wider text-slate-500">
                  Endpoint aktif
                </Text>
                <Text className="mt-1 text-xs font-medium text-slate-300" numberOfLines={2}>
                  {apiBaseUrl}
                </Text>
              </View>

              {serverOpen ? (
                <View className="mt-3 gap-3">
                  <TextField
                    label="URL API"
                    value={serverUrl}
                    onChangeText={(value) => {
                      setServerUrl(value);
                      setTestResult(null);
                    }}
                    placeholder="http://192.168.1.10:8000/api/v1"
                    autoCapitalize="none"
                    autoCorrect={false}
                    keyboardType="url"
                    icon={<Server size={18} color="#64748B" />}
                    hint="Gunakan IP LAN komputer untuk perangkat fisik, 10.0.2.2 untuk emulator Android."
                  />

                  <View className="flex-row gap-2">
                    <Button
                      title="Uji Koneksi"
                      variant="secondary"
                      size="sm"
                      loading={testing}
                      onPress={() => {
                        void runConnectionTest();
                      }}
                      icon={<Wifi size={14} color="#E2E8F0" />}
                      className="flex-1"
                    />
                    <Button
                      title="Simpan"
                      size="sm"
                      loading={savingServer}
                      onPress={applyServer}
                      className="flex-1"
                    />
                  </View>

                  {testResult ? (
                    <View
                      className={cn(
                        'flex-row items-start gap-2 rounded-2xl border p-3',
                        testResult.ok
                          ? 'border-emerald-400/25 bg-emerald-500/10'
                          : 'border-rose-400/25 bg-rose-500/10',
                      )}
                    >
                      {testResult.ok ? (
                        <Wifi size={15} color="#34D399" />
                      ) : (
                        <WifiOff size={15} color="#FB7185" />
                      )}
                      <Text
                        className={cn(
                          'flex-1 text-[11px] leading-5',
                          testResult.ok ? 'text-emerald-200' : 'text-rose-200',
                        )}
                      >
                        {testResult.message}
                      </Text>
                    </View>
                  ) : null}
                </View>
              ) : null}
            </SectionCard>
          </View>

          <View className="mt-3">
            <SectionCard
              title="Sesi Perangkat"
              subtitle="Token Sanctum tersimpan aman di SecureStore"
              icon={<Smartphone size={17} color="#FCD34D" />}
            >
              <View className="gap-3">
                <View className="flex-row items-center gap-3 rounded-2xl border border-white/[0.05] bg-navy-950/50 px-3.5 py-3">
                  <KeyRound size={15} color="#FBBF24" />
                  <View className="flex-1">
                    <Text className="text-[10px] uppercase tracking-wider text-slate-500">
                      Sesi berlaku hingga
                    </Text>
                    <Text className="mt-0.5 text-xs font-medium text-slate-300">
                      {expiresAt ? formatDateTime(expiresAt) : 'Tidak tercatat'}
                    </Text>
                  </View>
                  <View className="h-2 w-2 rounded-full bg-emerald-400" />
                </View>

                <Button
                  title="Segarkan Sesi & Hak Akses"
                  variant="secondary"
                  size="sm"
                  loading={refreshingSession}
                  onPress={() => {
                    void syncSession();
                  }}
                  icon={<RefreshCw size={14} color="#E2E8F0" />}
                  fullWidth
                />
              </View>
            </SectionCard>
          </View>

          <View className="mt-3">
            <SectionCard
              title="Tentang Aplikasi"
              subtitle="SIMKPL Maritime v2 · VTS Control"
              icon={<UserRound size={17} color="#67E8F9" />}
            >
              <View className="gap-2.5">
                <View className="flex-row items-center justify-between">
                  <Text className="text-[11px] text-slate-500">Versi aplikasi</Text>
                  <Text className="text-[11px] font-medium text-slate-300">
                    v{version} VTS Control
                  </Text>
                </View>
                <View className="flex-row items-center justify-between">
                  <Text className="text-[11px] text-slate-500">Build</Text>
                  <Text className="text-[11px] font-medium text-slate-300">
                    {buildNumber ? String(buildNumber) : '—'}
                  </Text>
                </View>
                <View className="flex-row items-center justify-between">
                  <Text className="text-[11px] text-slate-500">Platform</Text>
                  <Text className="text-[11px] font-medium text-slate-300">
                    {Platform.OS === 'ios' ? 'iOS' : 'Android'}
                  </Text>
                </View>
                <View className="flex-row items-center justify-between">
                  <Text className="text-[11px] text-slate-500">Tanggal sesi</Text>
                  <Text className="text-[11px] font-medium text-slate-300">
                    {formatDateLong(user?.last_login_at ?? new Date().toISOString())}
                  </Text>
                </View>
                <View className="mt-1 rounded-2xl border border-white/[0.05] bg-navy-950/40 px-3 py-2.5">
                  <Text className="text-[10px] leading-4 text-slate-500">
                    SIMKPL Maritime membantu pemantauan lalu lintas kapal, penerbitan SPB, dan
                    pengelolaan dokumen kapal di lingkungan pelabuhan Indonesia.
                  </Text>
                </View>
              </View>
            </SectionCard>
          </View>

          <View className="mt-4">
            <Button
              title="Keluar dari Akun"
              variant="danger"
              size="lg"
              loading={loggingOut}
              onPress={confirmLogout}
              icon={<LogOut size={18} color="#FDA4AF" />}
              fullWidth
            />
            <Text className="mt-2 text-center text-[10px] text-slate-600">
              Semua data sensitif akan dihapus dari perangkat ini.
            </Text>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
