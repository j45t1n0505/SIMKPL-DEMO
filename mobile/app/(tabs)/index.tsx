import { useCallback, type ReactNode } from 'react';
import {
  Pressable,
  RefreshControl,
  ScrollView,
  Text,
  View,
} from 'react-native';
import { router } from 'expo-router';
import { LinearGradient } from 'expo-linear-gradient';
import {
  Anchor,
  ArrowRight,
  CalendarClock,
  ChevronRight,
  Container,
  FileText,
  Navigation,
  Radio,
  Ship,
  Users,
  Waves,
} from 'lucide-react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import {
  InteractiveBerthRadar,
  ManifestSkeleton,
  RollingNumber,
  SonarBeacon,
  SwipeableManifestCard,
} from '@/components/motion';
import { TrafficChart } from '@/components/dashboard/TrafficChart';
import { EmptyState, ErrorState } from '@/components/ui/StateViews';
import { useAuth } from '@/context/AuthContext';
import { useManifestActions } from '@/hooks/useManifestActions';
import { useV2OverviewQuery } from '@/hooks/useMaritimeQueries';
import { useQuickStatusAction } from '@/hooks/useQuickStatusAction';
import { useNow } from '@/hooks/useNow';
import {
  formatDateLong,
  formatDateTime,
  formatNumber,
  getGreeting,
} from '@/lib/format';
import { MARITIME, voyagePhaseMeta } from '@/lib/vtsVisuals';
import type { VesselMovement } from '@/types/maritime';

interface TelemetryTileProps {
  label: string;
  value: number;
  suffix?: string;
  precision?: number;
  hint: string;
  color: string;
  icon: ReactNode;
}

function TelemetryTile({
  label,
  value,
  suffix,
  precision = 0,
  hint,
  color,
  icon,
}: TelemetryTileProps) {
  return (
    <View
      className="flex-1 overflow-hidden rounded-2xl border border-white/[0.07] p-3.5"
      style={{ backgroundColor: 'rgba(11, 20, 38, 0.92)' }}
    >
      <View
        pointerEvents="none"
        style={{
          position: 'absolute',
          top: -26,
          right: -22,
          width: 66,
          height: 66,
          borderRadius: 33,
          backgroundColor: `${color}12`,
        }}
      />
      <View className="flex-row items-center justify-between">
        <Text className="text-[9px] font-semibold uppercase tracking-wider text-steel">
          {label}
        </Text>
        {icon}
      </View>
      <RollingNumber
        value={value}
        precision={precision}
        suffix={suffix}
        style={{
          color,
          fontSize: 24,
          fontWeight: '700',
          lineHeight: 30,
          marginTop: 5,
        }}
      />
      <Text className="mt-0.5 text-[9px] leading-3 text-mist" numberOfLines={2}>
        {hint}
      </Text>
    </View>
  );
}

function RadarSkeleton() {
  return (
    <View className="mt-4 gap-3">
      <View
        style={{ height: 330 }}
        className="items-center justify-center rounded-3xl border border-radar/10 bg-hull/70"
      >
        <SonarBeacon size={8} color={MARITIME.radar} />
        <Text className="mt-3 text-[10px] uppercase tracking-widest text-steel">
          Memindai dermaga...
        </Text>
      </View>
      <View className="flex-row gap-3">
        <ManifestSkeleton count={1} compact />
        <ManifestSkeleton count={1} compact />
      </View>
    </View>
  );
}

function RecentRow({ movement }: { movement: VesselMovement }) {
  const phase = voyagePhaseMeta(movement.voyage_phase);

  return (
    <Pressable
      accessibilityRole="button"
      onPress={() => router.push(`/movement/${movement.id}`)}
      className="flex-row items-center gap-3 border-b border-white/[0.05] py-2.5 last:border-b-0"
      style={({ pressed }) => ({ opacity: pressed ? 0.75 : 1 })}
    >
      <View
        className="h-8 w-8 items-center justify-center rounded-xl border"
        style={{ borderColor: `${phase.color}44`, backgroundColor: `${phase.color}14` }}
      >
        <Ship size={14} color={phase.color} />
      </View>
      <View className="flex-1">
        <Text className="text-[11px] font-semibold text-slate-200" numberOfLines={1}>
          {movement.vessel?.name ?? 'Kapal tanpa nama'}
        </Text>
        <Text className="text-[9px] text-steel" numberOfLines={1} style={{ fontVariant: ['tabular-nums'] }}>
          {movement.reference_number ?? `PKK #${movement.id}`} · {movement.route_label}
        </Text>
      </View>
      <View className="items-end">
        <Text className="text-[9px] font-semibold" style={{ color: phase.color }}>
          {phase.label}
        </Text>
        <Text className="text-[8px] text-steel" style={{ fontVariant: ['tabular-nums'] }}>
          {formatDateTime(movement.updated_at)}
        </Text>
      </View>
      <ChevronRight size={13} color="#4C6584" />
    </Pressable>
  );
}

export default function DashboardScreen() {
  const { user, capabilities } = useAuth();
  const now = useNow(60_000);
  const overview = useV2OverviewQuery();
  const quickStatus = useQuickStatusAction();
  const { copyIdentity, exportManifest, exportingId } = useManifestActions();

  const data = overview.data;
  const stats = data?.stats;
  const activeVessels = data?.active_vessels ?? [];
  const recent = data?.recent_movements ?? [];
  const roleLabel = capabilities.is_admin
    ? 'SUPER ADMIN'
    : capabilities.is_officer
      ? 'PORT OFFICER'
      : 'READ ONLY';

  const runQuickStatus = useCallback(
    (movement: VesselMovement) => {
      if (quickStatus.isPending || !movement.quick_action) {
        return;
      }

      quickStatus.mutate({ movement });
    },
    [quickStatus],
  );

  return (
    <SafeAreaView className="flex-1 bg-abyss" edges={['top']}>
      <View
        pointerEvents="none"
        style={{
          position: 'absolute',
          top: -80,
          right: -60,
          width: 230,
          height: 230,
          borderRadius: 115,
          backgroundColor: 'rgba(0, 229, 255, 0.045)',
        }}
      />

      <ScrollView
        className="flex-1"
        contentContainerStyle={{
          paddingHorizontal: 20,
          paddingTop: 14,
          paddingBottom: 40,
        }}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={overview.isRefetching && !overview.isLoading}
            onRefresh={() => {
              void overview.refetch();
            }}
            tintColor={MARITIME.radar}
            colors={[MARITIME.radar]}
            progressBackgroundColor="#07101F"
          />
        }
      >
        <View className="flex-row items-start justify-between gap-3">
          <View className="flex-1">
            <View className="flex-row items-center gap-2">
              <SonarBeacon size={5} color={MARITIME.spb} />
              <Text className="text-[9px] font-bold uppercase tracking-[2.5px] text-radar-soft/80">
                VTS Control · v2.0.0
              </Text>
            </View>
            <Text className="mt-1 text-2xl font-bold text-white" numberOfLines={1}>
              {user?.name ?? 'Petugas SIMKPL'}
            </Text>
            <Text className="mt-0.5 text-[11px] text-mist" numberOfLines={1}>
              {getGreeting(now)} · {formatDateLong(now.toISOString())}
            </Text>
          </View>

          <Pressable
            onPress={() => router.push('/profile')}
            accessibilityLabel="Buka profil"
            className="h-12 w-12 items-center justify-center rounded-2xl border border-radar/25 bg-radar/10"
          >
            <Text
              className="text-sm font-bold tracking-wide text-radar-soft"
              style={{ fontVariant: ['tabular-nums'] }}
            >
              {user?.initials ?? 'SK'}
            </Text>
          </Pressable>
        </View>

        <View className="mt-3 flex-row items-center justify-between">
          <View className="flex-row items-center gap-2 rounded-full border border-white/10 bg-white/[0.03] px-2.5 py-1">
            <View className="h-1.5 w-1.5 rounded-full bg-radar" />
            <Text className="text-[8px] font-bold uppercase tracking-widest text-slate-300">
              {roleLabel}
            </Text>
          </View>

          <View className="flex-row items-center gap-1.5">
            <Radio size={11} color={MARITIME.spb} />
            <Text className="text-[8px] uppercase tracking-widest text-steel">
              {data?.port?.name ?? 'Semua Pelabuhan'} · live
            </Text>
          </View>
        </View>

        {overview.isLoading ? (
          <RadarSkeleton />
        ) : overview.isError ? (
          <View className="mt-6">
            <ErrorState
              compact
              message="Overview VTS gagal dimuat. Periksa koneksi ke server SIMKPL."
              onRetry={() => {
                void overview.refetch();
              }}
            />
          </View>
        ) : stats ? (
          <>
            <LinearGradient
              colors={['#071A2C', '#0A1424', '#07101F']}
              start={{ x: 0, y: 0 }}
              end={{ x: 1, y: 1 }}
              style={{
                marginTop: 16,
                borderRadius: 28,
                borderWidth: 1,
                borderColor: 'rgba(0, 229, 255, 0.18)',
                padding: 16,
              }}
            >
              <InteractiveBerthRadar
                berths={data?.berths ?? []}
                occupancyRate={stats.occupancy_rate}
                onOpenMovement={(id) => router.push(`/movement/${id}`)}
              />

              <View className="mt-3 flex-row flex-wrap gap-2">
                <View className="rounded-full border border-radar/20 bg-radar/[0.07] px-2.5 py-1">
                  <Text className="text-[9px] font-medium text-radar-soft">
                    {stats.total_berths} dermaga · {stats.active_berths} aktif
                  </Text>
                </View>
                <View className="rounded-full border border-spb/20 bg-spb/[0.07] px-2.5 py-1">
                  <Text className="text-[9px] font-medium text-spb-soft">
                    {stats.ready_departure} siap berangkat
                  </Text>
                </View>
                <View className="rounded-full border border-harbor/20 bg-harbor/[0.07] px-2.5 py-1">
                  <Text className="text-[9px] font-medium text-harbor-soft">
                    {stats.pending_spb} SPB menunggu
                  </Text>
                </View>
              </View>
            </LinearGradient>

            <View className="mt-3 flex-row gap-3">
              <TelemetryTile
                label="Sandar"
                value={stats.total_ships_berthed}
                hint={`${formatNumber(stats.occupancy_rate, 1)}% okupansi dermaga`}
                color={MARITIME.radar}
                icon={<Anchor size={14} color={MARITIME.radar} />}
              />
              <TelemetryTile
                label="ETA Hari Ini"
                value={stats.eta_today}
                hint="Kedatangan terjadwal"
                color={MARITIME.harbor}
                icon={<CalendarClock size={14} color={MARITIME.harbor} />}
              />
            </View>

            <View className="mt-3 flex-row gap-3">
              <TelemetryTile
                label="ETD Hari Ini"
                value={stats.etd_today}
                hint="Keberangkatan terjadwal"
                color={MARITIME.spb}
                icon={<Navigation size={14} color={MARITIME.spb} />}
              />
              <TelemetryTile
                label="Tonase Bulan Ini"
                value={stats.total_tonnage_month}
                hint="Akumulasi muatan kargo"
                color={MARITIME.harbor}
                icon={<Container size={14} color={MARITIME.harbor} />}
              />
            </View>

            <View className="mt-3 flex-row gap-3">
              <View className="flex-1 flex-row items-center gap-2.5 rounded-2xl border border-white/[0.06] bg-hull/80 px-3 py-3">
                <View className="h-8 w-8 items-center justify-center rounded-xl border border-spb/20 bg-spb/10">
                  <FileText size={14} color={MARITIME.spb} />
                </View>
                <View className="flex-1">
                  <Text className="text-[9px] uppercase tracking-wider text-steel">
                    Dokumen 30 hari
                  </Text>
                  <Text className="text-sm font-bold text-slate-100" style={{ fontVariant: ['tabular-nums'] }}>
                    {formatNumber(stats.documents_expiring_30_days)} segera berakhir
                  </Text>
                </View>
              </View>

              <View className="flex-1 flex-row items-center gap-2.5 rounded-2xl border border-white/[0.06] bg-hull/80 px-3 py-3">
                <View className="h-8 w-8 items-center justify-center rounded-xl border border-radar/20 bg-radar/10">
                  <Users size={14} color={MARITIME.radar} />
                </View>
                <View className="flex-1">
                  <Text className="text-[9px] uppercase tracking-wider text-steel">
                    Armada aktif
                  </Text>
                  <Text className="text-sm font-bold text-slate-100" style={{ fontVariant: ['tabular-nums'] }}>
                    {formatNumber(stats.total_vessels)} kapal
                  </Text>
                </View>
              </View>
            </View>

            <View className="mt-3 rounded-3xl border border-white/[0.07] bg-hull/80 p-4">
              <View className="mb-1 flex-row items-center justify-between">
                <View className="flex-row items-center gap-2">
                  <Waves size={15} color={MARITIME.radar} />
                  <Text className="text-sm font-semibold text-white">Tren 7 Hari</Text>
                </View>
                <Text className="text-[9px] uppercase tracking-widest text-steel">
                  Kedatangan / keberangkatan
                </Text>
              </View>
              <TrafficChart days={data?.traffic_chart ?? []} />
            </View>

            <View className="mt-4 flex-row items-center justify-between">
              <View>
                <Text className="text-[10px] font-bold uppercase tracking-[2px] text-radar-soft/80">
                  Armada di Pelabuhan
                </Text>
                <Text className="mt-0.5 text-[10px] text-steel">
                  {activeVessels.length} pergerakan aktif · geser untuk aksi cepat
                </Text>
              </View>
              <Pressable
                onPress={() => router.push('/movements')}
                className="flex-row items-center gap-1"
                accessibilityRole="button"
              >
                <Text className="text-[10px] font-semibold uppercase tracking-wide text-radar">
                  Semua
                </Text>
                <ArrowRight size={12} color={MARITIME.radar} />
              </Pressable>
            </View>

            <View className="mt-2.5">
              {activeVessels.length === 0 ? (
                <EmptyState
                  compact
                  icon={<Anchor size={22} color="#4C6584" />}
                  title="Tidak ada kapal aktif"
                  message="Belum ada pergerakan berstatus disetujui yang berada di pelabuhan."
                />
              ) : (
                activeVessels.slice(0, 6).map((movement) => (
                  <SwipeableManifestCard
                    key={movement.id}
                    movement={movement}
                    compact
                    onPress={() => router.push(`/movement/${movement.id}`)}
                    onQuickStatus={runQuickStatus}
                    onCopyIdentity={copyIdentity}
                    onExport={exportManifest}
                    quickStatusLoading={
                      quickStatus.isPending && quickStatus.variables?.movement.id === movement.id
                    }
                    exporting={exportingId === movement.id}
                  />
                ))
              )}
            </View>

            {recent.length > 0 ? (
              <View className="mt-2 rounded-3xl border border-white/[0.07] bg-hull/80 p-4">
                <View className="mb-1 flex-row items-center justify-between">
                  <Text className="text-sm font-semibold text-white">Aktivitas Terakhir</Text>
                  <View className="flex-row items-center gap-1">
                    <SonarBeacon size={4} color={MARITIME.spb} />
                    <Text className="text-[8px] uppercase tracking-widest text-steel">
                      real-time
                    </Text>
                  </View>
                </View>
                {recent.map((movement) => (
                  <RecentRow key={movement.id} movement={movement} />
                ))}
              </View>
            ) : null}

            <View className="mt-4 items-center gap-1">
              <Text className="text-[9px] text-steel" style={{ fontVariant: ['tabular-nums'] }}>
                Diperbarui {formatDateTime(stats.generated_at)}
              </Text>
              <Text className="text-[8px] uppercase tracking-[2px] text-steel/60">
                SIMKPL Maritime v2.0.0 · VTS Control
              </Text>
            </View>
          </>
        ) : (
          <EmptyState
            compact
            title="Data VTS belum tersedia"
            message="Server tidak mengembalikan statistik overview."
          />
        )}
      </ScrollView>
    </SafeAreaView>
  );
}
