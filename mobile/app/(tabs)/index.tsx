import {
  Anchor,
  ArrowRight,
  CalendarClock,
  ChevronRight,
  Container,
  FileText,
  Navigation,
  Ship,
  Users,
  Waves,
} from 'lucide-react-native';
import { router } from 'expo-router';
import { LinearGradient } from 'expo-linear-gradient';
import {
  Pressable,
  RefreshControl,
  ScrollView,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { LiveTrafficCard } from '@/components/dashboard/LiveTrafficCard';
import { StatCard } from '@/components/dashboard/StatCard';
import { TrafficChart } from '@/components/dashboard/TrafficChart';
import { Button } from '@/components/ui/Button';
import { RoleBadge } from '@/components/ui/RoleBadge';
import { EmptyState, ErrorState, InlineLoader } from '@/components/ui/StateViews';
import { SectionCard } from '@/components/ui/SectionCard';
import { useAuth } from '@/context/AuthContext';
import { useDashboardQuery } from '@/hooks/useMaritimeQueries';
import { useNow } from '@/hooks/useNow';
import {
  formatDateLong,
  formatDateTime,
  formatNumber,
  formatTonnage,
  getGreeting,
} from '@/lib/format';

function SkeletonBlock({ height }: { height: number }) {
  return (
    <View
      className="rounded-3xl border border-white/[0.04] bg-white/[0.035]"
      style={{ height }}
    />
  );
}

function DashboardSkeleton() {
  return (
    <View className="mt-5 gap-3">
      <SkeletonBlock height={168} />
      <View className="flex-row gap-3">
        <View className="flex-1">
          <SkeletonBlock height={118} />
        </View>
        <View className="flex-1">
          <SkeletonBlock height={118} />
        </View>
      </View>
      <View className="flex-row gap-3">
        <View className="flex-1">
          <SkeletonBlock height={118} />
        </View>
        <View className="flex-1">
          <SkeletonBlock height={118} />
        </View>
      </View>
      <SkeletonBlock height={210} />
      <SkeletonBlock height={180} />
    </View>
  );
}

export default function DashboardScreen() {
  const { user, capabilities } = useAuth();
  const now = useNow(60_000);
  const dashboard = useDashboardQuery();

  const data = dashboard.data;
  const stats = data?.stats;
  const liveTraffic = data?.live_traffic ?? [];

  return (
    <SafeAreaView className="flex-1 bg-navy-950" edges={['top']}>
      <ScrollView
        className="flex-1"
        contentContainerStyle={{ paddingHorizontal: 20, paddingTop: 16, paddingBottom: 36 }}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={dashboard.isRefetching && !dashboard.isLoading}
            onRefresh={() => {
              void dashboard.refetch();
            }}
            tintColor="#22D3EE"
            colors={['#22D3EE']}
            progressBackgroundColor="#0E1728"
          />
        }
      >
        <View className="flex-row items-start justify-between gap-3">
          <View className="flex-1">
            <Text className="text-[10px] font-semibold uppercase tracking-widest text-cyan-300/80">
              {getGreeting(now)} · {formatDateLong(now.toISOString())}
            </Text>
            <Text className="mt-1 text-2xl font-bold text-white" numberOfLines={1}>
              {user?.name ?? 'Petugas SIMKPL'}
            </Text>
            <Text className="mt-0.5 text-xs text-slate-500" numberOfLines={1}>
              {user?.job_title ?? 'Maritime Control Tower'}
            </Text>
          </View>

          <Pressable
            onPress={() => router.push('/profile')}
            className="h-12 w-12 items-center justify-center rounded-2xl border border-cyan-400/25 bg-cyan-500/10"
          >
            <Text className="text-sm font-bold tracking-wide text-cyan-200">
              {user?.initials ?? 'SK'}
            </Text>
          </Pressable>
        </View>

        <View className="mt-3 flex-row items-center justify-between">
          <RoleBadge capabilities={capabilities} />
          <View className="flex-row items-center gap-1.5">
            <View className="h-1.5 w-1.5 rounded-full bg-emerald-400" />
            <Text className="text-[9px] font-medium uppercase tracking-wider text-slate-500">
              API Connected
            </Text>
          </View>
        </View>

        {dashboard.isLoading ? (
          <DashboardSkeleton />
        ) : dashboard.isError ? (
          <View className="mt-6">
            <ErrorState
              compact
              message="Statistik dashboard gagal dimuat. Periksa koneksi ke server SIMKPL."
              onRetry={() => {
                void dashboard.refetch();
              }}
            />
          </View>
        ) : stats ? (
          <>
            <LinearGradient
              colors={['#0E7490', '#155E75', '#1B3A5C']}
              start={{ x: 0, y: 0 }}
              end={{ x: 1, y: 1 }}
              style={{ borderRadius: 28, marginTop: 20, padding: 20 }}
            >
              <View className="flex-row items-start justify-between">
                <View className="flex-1">
                  <Text className="text-[10px] font-bold uppercase tracking-[3px] text-cyan-100/80">
                    Live Traffic
                  </Text>
                  <Text className="mt-1 text-4xl font-bold text-white">
                    {formatNumber(stats.total_ships_berthed)}
                  </Text>
                  <Text className="mt-0.5 text-xs text-cyan-50/70">
                    kapal sedang sandar di dermaga
                  </Text>
                </View>

                <View className="h-14 w-14 items-center justify-center rounded-2xl border border-white/20 bg-white/10">
                  <Anchor size={26} color="#FFFFFF" />
                </View>
              </View>

              <View className="mt-4 flex-row flex-wrap gap-2">
                <View className="rounded-full border border-white/15 bg-white/10 px-2.5 py-1">
                  <Text className="text-[9px] font-medium text-white/85">
                    {formatNumber(stats.active_berths)} dermaga aktif
                  </Text>
                </View>
                <View className="rounded-full border border-white/15 bg-white/10 px-2.5 py-1">
                  <Text className="text-[9px] font-medium text-white/85">
                    {formatNumber(stats.total_vessels)} kapal terdaftar
                  </Text>
                </View>
                <View className="rounded-full border border-amber-200/25 bg-amber-300/15 px-2.5 py-1">
                  <Text className="text-[9px] font-medium text-amber-50">
                    {formatNumber(stats.pending_spb)} SPB menunggu
                  </Text>
                </View>
              </View>
            </LinearGradient>

            <View className="mt-3 flex-row gap-3">
              <StatCard
                label="ETA Hari Ini"
                value={formatNumber(stats.eta_today)}
                hint="Kedatangan terjadwal"
                tone="cyan"
                delay={40}
                icon={<CalendarClock size={16} color="#67E8F9" />}
              />
              <StatCard
                label="ETD Hari Ini"
                value={formatNumber(stats.etd_today)}
                hint="Keberangkatan terjadwal"
                tone="violet"
                delay={80}
                icon={<Navigation size={16} color="#C4B5FD" />}
              />
            </View>

            <View className="mt-3 flex-row gap-3">
              <StatCard
                label="Tonase Bulan Ini"
                value={formatTonnage(stats.total_tonnage_month)}
                hint="Akumulasi muatan kargo"
                tone="amber"
                delay={120}
                icon={<Container size={16} color="#FCD34D" />}
              />
              <StatCard
                label="Menunggu SPB"
                value={formatNumber(stats.pending_spb)}
                hint={`${formatNumber(stats.documents_expiring_30_days)} dokumen segera berakhir`}
                tone="rose"
                delay={160}
                icon={<FileText size={16} color="#FDA4AF" />}
              />
            </View>

            <View className="mt-3">
              <SectionCard
                title="Tren 7 Hari"
                subtitle="Kedatangan dan keberangkatan kapal"
                icon={<Waves size={17} color="#22D3EE" />}
              >
                <TrafficChart days={data?.traffic_chart ?? []} />
              </SectionCard>
            </View>

            <View className="mt-3 flex-row gap-3">
              <Pressable
                onPress={() => router.push('/movements')}
                className="flex-1 flex-row items-center gap-3 rounded-3xl border border-white/[0.07] bg-navy-850/90 p-4"
                style={({ pressed }) => ({ opacity: pressed ? 0.85 : 1 })}
              >
                <View className="h-10 w-10 items-center justify-center rounded-2xl border border-cyan-400/20 bg-cyan-500/10">
                  <Ship size={19} color="#22D3EE" />
                </View>
                <View className="flex-1">
                  <Text className="text-sm font-semibold text-slate-100">Pergerakan</Text>
                  <Text className="text-[10px] text-slate-500">Cari, filter, export</Text>
                </View>
                <ChevronRight size={16} color="#475569" />
              </Pressable>

              <Pressable
                onPress={() => router.push('/vessels')}
                className="flex-1 flex-row items-center gap-3 rounded-3xl border border-white/[0.07] bg-navy-850/90 p-4"
                style={({ pressed }) => ({ opacity: pressed ? 0.85 : 1 })}
              >
                <View className="h-10 w-10 items-center justify-center rounded-2xl border border-violet-400/20 bg-violet-500/10">
                  <Users size={19} color="#C4B5FD" />
                </View>
                <View className="flex-1">
                  <Text className="text-sm font-semibold text-slate-100">Data Maritim</Text>
                  <Text className="text-[10px] text-slate-500">Kapal & pelabuhan</Text>
                </View>
                <ChevronRight size={16} color="#475569" />
              </Pressable>
            </View>

            <View className="mt-3">
              <SectionCard
                title="Live Traffic Board"
                subtitle={`${liveTraffic.length} kapal tercatat sedang sandar`}
                icon={<Anchor size={17} color="#34D399" />}
                action={
                  <Pressable
                    onPress={() => router.push('/movements')}
                    className="flex-row items-center gap-1"
                  >
                    <Text className="text-[10px] font-semibold uppercase tracking-wide text-cyan-300">
                      Semua
                    </Text>
                    <ArrowRight size={12} color="#22D3EE" />
                  </Pressable>
                }
              >
                {liveTraffic.length === 0 ? (
                  <EmptyState
                    compact
                    icon={<Anchor size={22} color="#64748B" />}
                    title="Tidak ada kapal sandar"
                    message="Belum ada pergerakan berstatus disetujui yang sedang berada di dermaga."
                  />
                ) : (
                  <>
                    {liveTraffic.slice(0, 6).map((movement) => (
                      <LiveTrafficCard
                        key={movement.id}
                        movement={movement}
                        onPress={() => router.push(`/movement/${movement.id}`)}
                      />
                    ))}

                    {liveTraffic.length > 6 ? (
                      <Button
                        title={`Lihat ${liveTraffic.length - 6} kapal lainnya`}
                        variant="ghost"
                        size="sm"
                        onPress={() => router.push('/movements')}
                      />
                    ) : null}
                  </>
                )}
              </SectionCard>
            </View>

            <View className="mt-4 items-center gap-1">
              <Text className="text-[10px] text-slate-600">
                Terakhir diperbarui {formatDateTime(stats.generated_at)}
              </Text>
              <Text className="text-[9px] uppercase tracking-widest text-slate-700">
                Tarik ke bawah untuk menyegarkan data
              </Text>
            </View>
          </>
        ) : (
          <InlineLoader />
        )}
      </ScrollView>
    </SafeAreaView>
  );
}
