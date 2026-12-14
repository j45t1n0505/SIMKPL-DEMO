import { useMemo, useState } from 'react';
import {
  FlatList,
  Pressable,
  RefreshControl,
  ScrollView,
  Text,
  TextInput,
  View,
} from 'react-native';
import {
  Anchor,
  Building2,
  ChevronDown,
  ChevronUp,
  Globe2,
  MapPin,
  Phone,
  RefreshCw,
  Sailboat,
  Search,
  Ship,
  Waves,
  X,
} from 'lucide-react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { EmptyState, ErrorState } from '@/components/ui/StateViews';
import { useMasterDataQuery } from '@/hooks/useMaritimeQueries';
import { cn } from '@/lib/cn';
import { BERTH_AVAILABILITY_META } from '@/lib/constants';
import { formatDateTime, formatNumber } from '@/lib/format';
import type {
  Berth,
  Port,
  ShippingAgency,
  Vessel,
} from '@/types/maritime';

type DataTab = 'vessels' | 'berths' | 'ports' | 'agencies';

type DataRow =
  | { kind: 'vessel'; item: Vessel }
  | { kind: 'berth'; item: Berth }
  | { kind: 'port'; item: Port }
  | { kind: 'agency'; item: ShippingAgency };

const TABS: Array<{ key: DataTab; label: string; icon: typeof Ship }> = [
  { key: 'vessels', label: 'Kapal', icon: Ship },
  { key: 'berths', label: 'Dermaga', icon: Anchor },
  { key: 'ports', label: 'Pelabuhan', icon: MapPin },
  { key: 'agencies', label: 'Agen', icon: Building2 },
];

function SkeletonCard() {
  return (
    <View className="mb-3 h-28 rounded-3xl border border-white/[0.04] bg-white/[0.035]" />
  );
}

function InfoLine({ label, value }: { label: string; value: string }) {
  return (
    <View className="flex-row items-start justify-between gap-3">
      <Text className="text-[11px] text-slate-500">{label}</Text>
      <Text className="flex-1 text-right text-[11px] font-medium text-slate-300">
        {value}
      </Text>
    </View>
  );
}

export default function VesselsScreen() {
  const masterData = useMasterDataQuery();
  const [tab, setTab] = useState<DataTab>('vessels');
  const [search, setSearch] = useState('');
  const [expandedVessel, setExpandedVessel] = useState<number | null>(null);

  const term = search.trim().toLowerCase();

  const vessels = useMemo(
    () =>
      (masterData.data?.vessels ?? []).filter((vessel) =>
        [
          vessel.name,
          vessel.imo_number,
          vessel.call_sign,
          vessel.mmsi,
          vessel.type_label,
          vessel.shipping_agency?.name,
        ]
          .filter(Boolean)
          .join(' ')
          .toLowerCase()
          .includes(term),
      ),
    [masterData.data?.vessels, term],
  );

  const berths = useMemo(
    () =>
      (masterData.data?.berths ?? []).filter((berth) =>
        [berth.name, berth.code, berth.port?.name, berth.type_label]
          .filter(Boolean)
          .join(' ')
          .toLowerCase()
          .includes(term),
      ),
    [masterData.data?.berths, term],
  );

  const ports = useMemo(
    () =>
      (masterData.data?.ports ?? []).filter((port) =>
        [port.name, port.code, port.city, port.province, port.type_label]
          .filter(Boolean)
          .join(' ')
          .toLowerCase()
          .includes(term),
      ),
    [masterData.data?.ports, term],
  );

  const agencies = useMemo(
    () =>
      (masterData.data?.shipping_agencies ?? []).filter((agency) =>
        [agency.name, agency.code, agency.city, agency.contact_person]
          .filter(Boolean)
          .join(' ')
          .toLowerCase()
          .includes(term),
      ),
    [masterData.data?.shipping_agencies, term],
  );

  const counts = masterData.data?.counts;

  const rows = useMemo<DataRow[]>(() => {
    switch (tab) {
      case 'berths':
        return berths.map((item) => ({ kind: 'berth', item }));
      case 'ports':
        return ports.map((item) => ({ kind: 'port', item }));
      case 'agencies':
        return agencies.map((item) => ({ kind: 'agency', item }));
      case 'vessels':
      default:
        return vessels.map((item) => ({ kind: 'vessel', item }));
    }
  }, [tab, vessels, berths, ports, agencies]);

  const tabCount = (key: DataTab): number => {
    switch (key) {
      case 'berths':
        return counts?.berths ?? 0;
      case 'ports':
        return counts?.ports ?? 0;
      case 'agencies':
        return counts?.shipping_agencies ?? 0;
      default:
        return counts?.vessels ?? 0;
    }
  };

  const placeholder =
    tab === 'vessels'
      ? 'Cari kapal, IMO, call sign, agen...'
      : tab === 'berths'
        ? 'Cari dermaga, kode, pelabuhan...'
        : tab === 'ports'
          ? 'Cari pelabuhan, kota, kode...'
          : 'Cari agen, kota, kontak...';

  const emptyTitle =
    tab === 'vessels'
      ? 'Tidak ada kapal'
      : tab === 'berths'
        ? 'Tidak ada dermaga'
        : tab === 'ports'
          ? 'Tidak ada pelabuhan'
          : 'Tidak ada agen pelayaran';

  const renderVessel = (vessel: Vessel) => {
    const expanded = expandedVessel === vessel.id;

    return (
      <Pressable
        key={`vessel-${vessel.id}`}
        onPress={() => setExpandedVessel(expanded ? null : vessel.id)}
        className="mb-3 rounded-3xl border border-white/[0.07] bg-navy-850/90 p-4"
        style={({ pressed }) => ({ opacity: pressed ? 0.9 : 1 })}
      >
        <View className="flex-row items-start gap-3">
          <View className="h-11 w-11 items-center justify-center rounded-2xl border border-cyan-400/20 bg-cyan-500/10">
            <Ship size={20} color="#22D3EE" />
          </View>

          <View className="flex-1">
            <Text numberOfLines={1} className="text-base font-semibold text-white">
              {vessel.name}
            </Text>
            <Text numberOfLines={1} className="mt-0.5 text-[11px] text-slate-500">
              {vessel.imo_number ? `IMO ${vessel.imo_number}` : 'IMO belum terdaftar'}
              {vessel.call_sign ? ` • ${vessel.call_sign}` : ''}
              {vessel.gross_tonnage ? ` • GT ${formatNumber(vessel.gross_tonnage)}` : ''}
            </Text>
          </View>

          {expanded ? (
            <ChevronUp size={17} color="#64748B" />
          ) : (
            <ChevronDown size={17} color="#64748B" />
          )}
        </View>

        <View className="mt-3 flex-row flex-wrap gap-2">
          <View className="rounded-full border border-cyan-400/20 bg-cyan-500/10 px-2.5 py-1">
            <Text className="text-[9px] font-semibold uppercase tracking-wide text-cyan-300">
              {vessel.type_label}
            </Text>
          </View>
          <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
            <Text className="text-[9px] font-medium text-slate-400">
              {vessel.flag}
            </Text>
          </View>
          {vessel.shipping_agency ? (
            <View className="rounded-full border border-violet-400/20 bg-violet-500/10 px-2.5 py-1">
              <Text className="text-[9px] font-medium text-violet-300" numberOfLines={1}>
                {vessel.shipping_agency.name}
              </Text>
            </View>
          ) : null}
          <View
            className={cn(
              'rounded-full border px-2.5 py-1',
              vessel.is_active
                ? 'border-emerald-400/20 bg-emerald-500/10'
                : 'border-slate-500/20 bg-slate-500/10',
            )}
          >
            <Text
              className={cn(
                'text-[9px] font-semibold uppercase tracking-wide',
                vessel.is_active ? 'text-emerald-300' : 'text-slate-400',
              )}
            >
              {vessel.is_active ? 'Aktif' : 'Nonaktif'}
            </Text>
          </View>
        </View>

        {expanded ? (
          <View className="mt-4 gap-2.5 border-t border-white/[0.06] pt-3">
            <InfoLine label="Nomor registrasi" value={vessel.registration_number ?? '—'} />
            <InfoLine label="MMSI" value={vessel.mmsi ?? '—'} />
            <InfoLine label="GT / NT" value={`${vessel.gross_tonnage ?? '—'} / ${vessel.net_tonnage ?? '—'}`} />
            <InfoLine
              label="Dimensi (LOA × B × D)"
              value={`${vessel.length_overall ?? '—'} × ${vessel.breadth ?? '—'} × ${vessel.depth ?? '—'} m`}
            />
            <InfoLine label="Tahun dibangun" value={vessel.year_built ? String(vessel.year_built) : '—'} />
            <InfoLine label="Pemilik" value={vessel.owner_name ?? '—'} />
            <InfoLine label="Nakhoda" value={vessel.master_name ?? '—'} />
            <InfoLine label="Pergerakan" value={`${formatNumber(vessel.movements_count)} tercatat`} />
            <InfoLine label="Dokumen" value={`${formatNumber(vessel.documents_count)} dokumen`} />
          </View>
        ) : null}
      </Pressable>
    );
  };

  const renderBerth = (berth: Berth) => {
    const availability =
      BERTH_AVAILABILITY_META[berth.availability_status] ??
      BERTH_AVAILABILITY_META.maintenance;

    return (
      <View
        key={`berth-${berth.id}`}
        className="mb-3 rounded-3xl border border-white/[0.07] bg-navy-850/90 p-4"
      >
        <View className="flex-row items-start gap-3">
          <View className="h-11 w-11 items-center justify-center rounded-2xl border border-emerald-400/20 bg-emerald-500/10">
            <Anchor size={20} color="#34D399" />
          </View>

          <View className="flex-1">
            <Text numberOfLines={1} className="text-base font-semibold text-white">
              {berth.name}
            </Text>
            <Text numberOfLines={1} className="mt-0.5 text-[11px] text-slate-500">
              {berth.port?.name ?? 'Pelabuhan'} • {berth.code}
            </Text>
          </View>

          <View className={cn('rounded-full border px-2.5 py-1', availability.containerClass)}>
            <Text className={cn('text-[9px] font-bold uppercase tracking-wide', availability.textClass)}>
              {availability.label}
            </Text>
          </View>
        </View>

        <View className="mt-3 flex-row flex-wrap gap-2">
          <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
            <Text className="text-[9px] font-medium text-slate-400">{berth.type_label}</Text>
          </View>
          {berth.length_m ? (
            <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
              <Text className="text-[9px] font-medium text-slate-400">
                {formatNumber(berth.length_m, 0)} m
              </Text>
            </View>
          ) : null}
          {berth.depth_m ? (
            <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
              <Text className="text-[9px] font-medium text-slate-400">
                Draft {formatNumber(berth.depth_m, 1)} m
              </Text>
            </View>
          ) : null}
        </View>

        {berth.current_movement ? (
          <View className="mt-3 rounded-2xl border border-cyan-400/15 bg-cyan-500/[0.06] px-3 py-2.5">
            <Text className="text-[10px] uppercase tracking-wide text-cyan-300/80">
              Kapal sandar saat ini
            </Text>
            <Text className="mt-0.5 text-xs font-semibold text-slate-200">
              {berth.current_movement.vessel_name ?? 'Kapal'}
            </Text>
            <Text className="text-[10px] text-slate-500">
              {berth.current_movement.reference_number ?? 'PKK'} • tambat{' '}
              {formatDateTime(berth.current_movement.berthed_at)}
            </Text>
          </View>
        ) : null}
      </View>
    );
  };

  const renderPort = (port: Port) => (
    <View
      key={`port-${port.id}`}
      className="mb-3 rounded-3xl border border-white/[0.07] bg-navy-850/90 p-4"
    >
      <View className="flex-row items-start gap-3">
        <View className="h-11 w-11 items-center justify-center rounded-2xl border border-violet-400/20 bg-violet-500/10">
          <Globe2 size={20} color="#C4B5FD" />
        </View>

        <View className="flex-1">
          <Text numberOfLines={1} className="text-base font-semibold text-white">
            {port.name}
          </Text>
          <Text numberOfLines={1} className="mt-0.5 text-[11px] text-slate-500">
            {port.city}, {port.province} • {port.code}
          </Text>
        </View>

        <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
          <Text className="text-[9px] font-medium text-slate-400">{port.type_label}</Text>
        </View>
      </View>

      <View className="mt-3 flex-row flex-wrap gap-2">
        <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
          <Text className="text-[9px] font-medium text-slate-400">
            {formatNumber(port.berths_count)} dermaga
          </Text>
        </View>
        {port.coordinates ? (
          <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
            <Text className="text-[9px] font-medium text-slate-400">{port.coordinates}</Text>
          </View>
        ) : null}
      </View>

      {port.address ? (
        <View className="mt-3 flex-row items-start gap-2">
          <MapPin size={12} color="#475569" />
          <Text className="flex-1 text-[10px] leading-4 text-slate-500">{port.address}</Text>
        </View>
      ) : null}
    </View>
  );

  const renderAgency = (agency: ShippingAgency) => (
    <View
      key={`agency-${agency.id}`}
      className="mb-3 rounded-3xl border border-white/[0.07] bg-navy-850/90 p-4"
    >
      <View className="flex-row items-start gap-3">
        <View className="h-11 w-11 items-center justify-center rounded-2xl border border-amber-400/20 bg-amber-500/10">
          <Building2 size={20} color="#FCD34D" />
        </View>

        <View className="flex-1">
          <Text numberOfLines={1} className="text-base font-semibold text-white">
            {agency.name}
          </Text>
          <Text numberOfLines={1} className="mt-0.5 text-[11px] text-slate-500">
            {agency.city}, {agency.province} • {agency.code}
          </Text>
        </View>

        <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
          <Text className="text-[9px] font-medium text-slate-400">
            {formatNumber(agency.vessels_count)} kapal
          </Text>
        </View>
      </View>

      <View className="mt-3 gap-2 border-t border-white/[0.06] pt-3">
        <InfoLine label="Kontak" value={agency.contact_person ?? '—'} />
        <View className="flex-row items-center gap-3">
          {agency.phone ? (
            <View className="flex-row items-center gap-1.5">
              <Phone size={10} color="#475569" />
              <Text className="text-[10px] text-slate-500">{agency.phone}</Text>
            </View>
          ) : null}
          {agency.email ? (
            <View className="flex-row items-center gap-1.5">
              <Globe2 size={10} color="#475569" />
              <Text className="text-[10px] text-slate-500">{agency.email}</Text>
            </View>
          ) : null}
        </View>
      </View>
    </View>
  );

  return (
    <SafeAreaView className="flex-1 bg-navy-950" edges={['top']}>
      <View className="px-5 pt-4">
        <View className="flex-row items-start justify-between gap-3">
          <View className="flex-1">
            <Text className="text-[10px] font-semibold uppercase tracking-widest text-cyan-300/80">
              Master Data Maritim
            </Text>
            <Text className="mt-1 text-2xl font-bold text-white">Data Maritim</Text>
            <Text className="mt-0.5 text-xs text-slate-500">
              Kapal, dermaga, pelabuhan, dan agen pelayaran
            </Text>
          </View>

          <Pressable
            onPress={() => {
              void masterData.refetch();
            }}
            className="h-11 w-11 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
          >
            <RefreshCw
              size={17}
              color="#CBD5E1"
              style={{ opacity: masterData.isRefetching ? 0.4 : 1 }}
            />
          </Pressable>
        </View>

        <View className="mt-4 flex-row gap-2">
          {[
            { label: 'Pelabuhan', value: counts?.ports ?? 0, icon: MapPin, color: '#C4B5FD' },
            { label: 'Dermaga', value: counts?.active_berths ?? 0, icon: Anchor, color: '#34D399' },
            { label: 'Kapal', value: counts?.vessels ?? 0, icon: Sailboat, color: '#22D3EE' },
            { label: 'Agen', value: counts?.shipping_agencies ?? 0, icon: Building2, color: '#FCD34D' },
          ].map((item) => {
            const Icon = item.icon;

            return (
              <View
                key={item.label}
                className="flex-1 items-center gap-1 rounded-2xl border border-white/[0.06] bg-white/[0.03] py-2.5"
              >
                <Icon size={14} color={item.color} />
                <Text className="text-sm font-bold text-slate-100">{formatNumber(item.value)}</Text>
                <Text className="text-[8px] uppercase tracking-wider text-slate-500">{item.label}</Text>
              </View>
            );
          })}
        </View>

        <View className="mt-4 flex-row items-center gap-2.5 rounded-2xl border border-white/10 bg-navy-900/80 px-3.5">
          <Search size={17} color="#64748B" />
          <TextInput
            value={search}
            onChangeText={setSearch}
            placeholder={placeholder}
            placeholderTextColor="#64748B"
            selectionColor="#22D3EE"
            autoCapitalize="none"
            autoCorrect={false}
            className="flex-1 py-3 text-sm text-slate-100"
          />
          {search.length > 0 ? (
            <Pressable onPress={() => setSearch('')} hitSlop={8} accessibilityLabel="Hapus pencarian">
              <X size={16} color="#94A3B8" />
            </Pressable>
          ) : null}
        </View>

        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={{ gap: 8, paddingTop: 12 }}
        >
          {TABS.map((item) => {
            const Icon = item.icon;
            const selected = tab === item.key;

            return (
              <Pressable
                key={item.key}
                onPress={() => setTab(item.key)}
                className={cn(
                  'flex-row items-center gap-2 rounded-full border px-3 py-2',
                  selected
                    ? 'border-cyan-400/40 bg-cyan-400/15'
                    : 'border-white/[0.08] bg-white/[0.03]',
                )}
              >
                <Icon size={13} color={selected ? '#67E8F9' : '#64748B'} />
                <Text
                  className={cn(
                    'text-[11px] font-semibold',
                    selected ? 'text-cyan-200' : 'text-slate-400',
                  )}
                >
                  {item.label}
                </Text>
                <View
                  className={cn(
                    'rounded-full px-1.5 py-0.5',
                    selected ? 'bg-cyan-400/20' : 'bg-white/[0.06]',
                  )}
                >
                  <Text
                    className={cn(
                      'text-[9px] font-bold',
                      selected ? 'text-cyan-200' : 'text-slate-500',
                    )}
                  >
                    {tabCount(item.key)}
                  </Text>
                </View>
              </Pressable>
            );
          })}
        </ScrollView>
      </View>

      <FlatList
        data={rows}
        keyExtractor={(row) => `${row.kind}-${row.item.id}`}
        renderItem={({ item }) => {
          switch (item.kind) {
            case 'berth':
              return renderBerth(item.item);
            case 'port':
              return renderPort(item.item);
            case 'agency':
              return renderAgency(item.item);
            case 'vessel':
            default:
              return renderVessel(item.item);
          }
        }}
        contentContainerStyle={{ paddingHorizontal: 20, paddingTop: 14, paddingBottom: 40 }}
        showsVerticalScrollIndicator={false}
        keyboardShouldPersistTaps="handled"
        refreshControl={
          <RefreshControl
            refreshing={masterData.isRefetching && !masterData.isLoading}
            onRefresh={() => {
              void masterData.refetch();
            }}
            tintColor="#22D3EE"
            colors={['#22D3EE']}
            progressBackgroundColor="#0E1728"
          />
        }
        ListEmptyComponent={
          masterData.isLoading ? (
            <View className="gap-3">
              <SkeletonCard />
              <SkeletonCard />
              <SkeletonCard />
            </View>
          ) : masterData.isError ? (
            <ErrorState
              compact
              message="Master data maritim gagal dimuat. Periksa koneksi ke server SIMKPL."
              onRetry={() => {
                void masterData.refetch();
              }}
            />
          ) : (
            <EmptyState
              compact
              icon={<Waves size={24} color="#64748B" />}
              title={emptyTitle}
              message={
                search.trim()
                  ? 'Tidak ada data yang cocok dengan pencarian. Coba kata kunci lain.'
                  : 'Data belum tersedia pada server SIMKPL.'
              }
              actionLabel={search.trim() ? 'Hapus Pencarian' : undefined}
              onAction={search.trim() ? () => setSearch('') : undefined}
            />
          )
        }
        ListFooterComponent={
          rows.length > 0 ? (
            <Text className="pb-2 pt-2 text-center text-[10px] uppercase tracking-widest text-slate-700">
              {rows.length} data ditampilkan
            </Text>
          ) : null
        }
      />
    </SafeAreaView>
  );
}
