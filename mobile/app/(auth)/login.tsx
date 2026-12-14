import { useEffect, useState } from 'react';
import {
  Image,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  Text,
  View,
} from 'react-native';
import { router } from 'expo-router';
import Constants from 'expo-constants';
import { LinearGradient } from 'expo-linear-gradient';
import {
  ChevronDown,
  ChevronUp,
  Eye,
  EyeOff,
  KeyRound,
  LockKeyhole,
  LogIn,
  Mail,
  Radio,
  Server,
  TriangleAlert,
  Users,
  Wifi,
  WifiOff,
} from 'lucide-react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { SonarBeacon } from '@/components/motion';
import { Button } from '@/components/ui/Button';
import { TextField } from '@/components/ui/TextField';
import { useAuth } from '@/context/AuthContext';
import { useFeedback } from '@/context/FeedbackContext';
import { cn } from '@/lib/cn';
import { formatDateTime, shortApiHost } from '@/lib/format';
import {
  firstValidationError,
  normalizeApiError,
  testApiConnection,
} from '@/services/api';

const DEMO_PASSWORD = 'Simkpl#2026';

const DEMO_ACCOUNTS = [
  {
    role: 'Super Admin',
    email: 'admin@simkpl.test',
    description: 'CRUD penuh, approval SPB, hapus data',
  },
  {
    role: 'Port Officer',
    email: 'officer@simkpl.test',
    description: 'Operasional kapal & approval SPB',
  },
  {
    role: 'User',
    email: 'user@simkpl.test',
    description: 'Baca-saja, unduh dokumen & export',
  },
];

export default function LoginScreen() {
  const { login: signIn, apiBaseUrl, configureServer } = useAuth();
  const { showToast } = useFeedback();

  const [identifier, setIdentifier] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const [demoOpen, setDemoOpen] = useState(false);
  const [serverOpen, setServerOpen] = useState(false);
  const [serverUrl, setServerUrl] = useState(apiBaseUrl);
  const [testing, setTesting] = useState(false);
  const [testResult, setTestResult] = useState<{ ok: boolean; message: string } | null>(null);

  useEffect(() => {
    setServerUrl(apiBaseUrl);
  }, [apiBaseUrl]);

  const submit = async () => {
    if (!identifier.trim() || !password) {
      setError('Email/username dan kata sandi wajib diisi.');
      return;
    }

    setSubmitting(true);
    setError(null);

    try {
      await signIn({
        login: identifier.trim(),
        password,
        device_name: `${Platform.OS === 'ios' ? 'iOS' : 'Android'} · SIMKPL Maritime`,
      });

      router.replace('/(tabs)');
    } catch (caught) {
      const apiError = normalizeApiError(caught);
      setError(firstValidationError(apiError) ?? apiError.message);
    } finally {
      setSubmitting(false);
    }
  };

  const testServer = async () => {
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

  const saveServer = async () => {
    try {
      const result = await configureServer(serverUrl);
      setTestResult(null);
      showToast(
        result.changed
          ? 'Alamat server berhasil diperbarui.'
          : 'Alamat server tidak berubah.',
        'success',
      );
    } catch (caught) {
      showToast(normalizeApiError(caught).message, 'error');
    }
  };

  const version = Constants.expoConfig?.version ?? '2.0.0';

  return (
    <View className="flex-1 bg-abyss">
      <LinearGradient
        colors={['#071A2C', '#0B1426', '#040914']}
        locations={[0, 0.55, 1]}
        style={{ position: 'absolute', left: 0, right: 0, top: 0, bottom: 0 }}
      />

      <View className="absolute -right-24 -top-28 h-72 w-72 rounded-full border border-radar/10" />
      <View className="absolute -right-10 -top-14 h-44 w-44 rounded-full border border-radar/[0.07]" />
      <View className="absolute -left-28 top-44 h-56 w-56 rounded-full border border-spb/10" />
      <View className="absolute -bottom-20 right-4 h-48 w-48 rounded-full bg-radar/[0.03]" />

      <SafeAreaView className="flex-1" edges={['top', 'bottom']}>
        <KeyboardAvoidingView
          className="flex-1"
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <ScrollView
            className="flex-1"
            contentContainerStyle={{
              flexGrow: 1,
              paddingHorizontal: 24,
              paddingTop: 20,
              paddingBottom: 32,
            }}
            keyboardShouldPersistTaps="handled"
            showsVerticalScrollIndicator={false}
          >
            <View className="items-center gap-3">
              <View className="rounded-[28px] border border-radar/25 bg-hull/70 p-1.5">
                <Image
                  source={require('../../assets/icon.png')}
                  style={{ width: 78, height: 78, borderRadius: 22 }}
                  resizeMode="cover"
                />
              </View>

              <Text className="text-3xl font-bold text-white" style={{ letterSpacing: 8 }}>
                SIMKPL
              </Text>

              <View className="flex-row items-center gap-2 rounded-full border border-radar/30 bg-radar/10 px-3 py-1.5">
                <SonarBeacon size={5} color="#00E5FF" />
                <Text className="text-[10px] font-bold uppercase tracking-widest text-radar-soft">
                  Maritime Control Tower
                </Text>
              </View>

              <View className="flex-row items-center gap-1.5 rounded-full border border-spb/25 bg-spb/[0.07] px-2.5 py-1">
                <Radio size={10} color="#6EE7B7" />
                <Text
                  className="text-[9px] font-semibold uppercase tracking-[2px] text-spb-soft"
                  style={{ fontVariant: ['tabular-nums'] }}
                >
                  v{version} VTS Control
                </Text>
              </View>

              <Text className="max-w-[300px] text-center text-xs leading-5 text-mist">
                Command center lalu lintas kapal, penerbitan SPB, dan pemantauan dermaga dalam satu genggaman.
              </Text>
            </View>

            <View className="mt-7 rounded-[28px] border border-white/10 bg-hull/90 p-5">
              <View className="mb-5 gap-1">
                <Text className="text-lg font-semibold text-white">Masuk ke Command Center</Text>
                <Text className="text-xs leading-5 text-slate-500">
                  Gunakan akun SIMKPL yang terdaftar untuk melanjutkan.
                </Text>
              </View>

              <View className="gap-4">
                <TextField
                  label="Email atau Username"
                  value={identifier}
                  onChangeText={(value) => {
                    setIdentifier(value);
                    setError(null);
                  }}
                  placeholder="nama@instansi.go.id"
                  autoCapitalize="none"
                  autoCorrect={false}
                  keyboardType="email-address"
                  autoComplete="username"
                  textContentType="username"
                  icon={<Mail size={18} color="#64748B" />}
                  returnKeyType="next"
                />

                <TextField
                  label="Kata Sandi"
                  value={password}
                  onChangeText={(value) => {
                    setPassword(value);
                    setError(null);
                  }}
                  placeholder="Masukkan kata sandi"
                  secureTextEntry={!showPassword}
                  autoCapitalize="none"
                  autoCorrect={false}
                  autoComplete="current-password"
                  textContentType="password"
                  icon={<LockKeyhole size={18} color="#64748B" />}
                  returnKeyType="go"
                  onSubmitEditing={() => {
                    void submit();
                  }}
                  rightAccessory={
                    <Pressable
                      accessibilityRole="button"
                      accessibilityLabel={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                      onPress={() => setShowPassword((previous) => !previous)}
                      hitSlop={8}
                    >
                      {showPassword ? (
                        <EyeOff size={18} color="#94A3B8" />
                      ) : (
                        <Eye size={18} color="#94A3B8" />
                      )}
                    </Pressable>
                  }
                />

                {error ? (
                  <View className="flex-row items-start gap-2 rounded-2xl border border-rose-400/25 bg-rose-500/10 p-3">
                    <TriangleAlert size={16} color="#FB7185" />
                    <Text className="flex-1 text-xs leading-5 text-rose-200">{error}</Text>
                  </View>
                ) : null}

                <Button
                  title="Masuk ke SIMKPL"
                  icon={<LogIn size={18} color="#06101F" />}
                  loading={submitting}
                  onPress={() => {
                    void submit();
                  }}
                  fullWidth
                  size="lg"
                />
              </View>

              <View className="mt-4 flex-row items-center justify-center gap-1.5">
                <KeyRound size={12} color="#475569" />
                <Text className="text-[10px] text-slate-500">
                  Sesi aman dengan token Sanctum • berlaku 30 hari
                </Text>
              </View>
            </View>

            <View className="mt-4 overflow-hidden rounded-3xl border border-white/[0.08] bg-white/[0.025]">
              <Pressable
                onPress={() => setDemoOpen((previous) => !previous)}
                className="flex-row items-center gap-3 px-4 py-3.5"
              >
                <Users size={16} color="#67E8F9" />
                <View className="flex-1">
                  <Text className="text-sm font-semibold text-slate-200">Akun demo</Text>
                  <Text className="text-[10px] text-slate-500">
                    Tiga peran siap pakai untuk pengujian lokal
                  </Text>
                </View>
                {demoOpen ? (
                  <ChevronUp size={16} color="#64748B" />
                ) : (
                  <ChevronDown size={16} color="#64748B" />
                )}
              </Pressable>

              {demoOpen ? (
                <View className="gap-2 border-t border-white/[0.06] px-3 pb-3 pt-3">
                  {DEMO_ACCOUNTS.map((account) => (
                    <Pressable
                      key={account.email}
                      onPress={() => {
                        setIdentifier(account.email);
                        setPassword(DEMO_PASSWORD);
                        setError(null);
                        showToast(`Akun ${account.role} siap digunakan.`, 'info');
                      }}
                      className="flex-row items-center gap-3 rounded-2xl border border-white/[0.06] bg-navy-950/50 px-3 py-2.5"
                    >
                      <View className="flex-1">
                        <Text className="text-xs font-semibold text-slate-200">
                          {account.role}
                        </Text>
                        <Text className="text-[10px] text-slate-500">{account.email}</Text>
                        <Text className="mt-0.5 text-[9px] text-slate-600">
                          {account.description}
                        </Text>
                      </View>
                      <Text className="text-[10px] font-semibold uppercase tracking-wide text-cyan-300">
                        Gunakan
                      </Text>
                    </Pressable>
                  ))}

                  <Text className="px-1 pt-1 text-[10px] text-slate-500">
                    Kata sandi semua akun demo: <Text className="font-semibold text-slate-300">{DEMO_PASSWORD}</Text>
                  </Text>
                </View>
              ) : null}
            </View>

            <View className="mt-4 overflow-hidden rounded-3xl border border-white/[0.08] bg-white/[0.025]">
              <Pressable
                onPress={() => setServerOpen((previous) => !previous)}
                className="flex-row items-center gap-3 px-4 py-3.5"
              >
                <Server size={16} color="#67E8F9" />
                <View className="flex-1">
                  <Text className="text-sm font-semibold text-slate-200">Server API</Text>
                  <Text className="text-[10px] text-slate-500">{shortApiHost(apiBaseUrl)}</Text>
                </View>
                {serverOpen ? (
                  <ChevronUp size={16} color="#64748B" />
                ) : (
                  <ChevronDown size={16} color="#64748B" />
                )}
              </Pressable>

              {serverOpen ? (
                <View className="gap-3 border-t border-white/[0.06] p-4">
                  <TextField
                    label="URL API"
                    value={serverUrl}
                    onChangeText={setServerUrl}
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
                        void testServer();
                      }}
                      icon={<Wifi size={14} color="#E2E8F0" />}
                      className="flex-1"
                    />
                    <Button
                      title="Simpan"
                      size="sm"
                      onPress={() => {
                        void saveServer();
                      }}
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
            </View>

            <View className="mt-6 items-center gap-1">
              <Text className="text-[10px] font-semibold uppercase tracking-widest text-steel">
                SIMKPL Maritime v{version} VTS Control
              </Text>
              <Text className="text-[10px] text-steel/60">
                Direktorat Jenderal Perhubungan Laut · Republik Indonesia
              </Text>
            </View>
          </ScrollView>
        </KeyboardAvoidingView>
      </SafeAreaView>
    </View>
  );
}
