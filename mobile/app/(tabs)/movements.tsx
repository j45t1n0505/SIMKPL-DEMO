import { useMemo, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Pressable,
  RefreshControl,
  Text,
  TextInput,
  View,
} from 'react-native';
import { router } from 'expo-router';
import { LinearGradient } from 'expo-linear-gradient';
import {
  ArrowDownWideNarrow,
  Download,
  Filter,
  Plus,
  RotateCcw,
  Search,
  Ship,
  SlidersHorizontal,
  X,
} from 'lucide-react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import {
  ManifestSkeleton,
  SlidingFilterPill,
  SonarBeacon,
  SwipeableManifestCard,
} from '@/components/motion';
import { FilterSheet } from '@/components/movements/FilterSheet';
import { EmptyState, ErrorState } from '@/components/ui/StateViews';
import { useAuth } from '@/context/AuthContext';
import { useFeedback } from '@/context/FeedbackContext';
import { useDebouncedValue } from '@/hooks/useDebouncedValue';
import { useManifestActions } from '@/hooks/useManifestActions';
import {
  useMasterDataQuery,
  useMovementsQuery,
} from '@/hooks/useMaritimeQueries';
import { useQuickStatusAction } from '@/hooks/useQuickStatusAction';
import { cn } from '@/lib/cn';
import { TRAFFIC_CHIPS } from '@/lib/constants';
import { countActiveFilters } from '@/lib/movementFilters';
import {
  firstValidationError,
  normalizeApiError,
} from '@/services/api';
import { exportMovementsExcel } from '@/services/downloadService';
import type {
  MovementListParams,
  TrafficState,
  VesselMovement,
} from '@/types/maritime';

const PILL_ITEMS = TRAFFIC_CHIPS.map((chip) => ({
  key: chip.key,
  label: chip.label,
}));

export default function MovementsScreen() {
  const { capabilities } = useAuth();
  const { showToast } = useFeedback();
  const masterData = useMasterDataQuery();
  const quickStatus = useQuickStatusAction();
  const { copyIdentity, exportManifest, exportingId } = useManifestActions();

  const [searchInput, setSearchInput] = useState('');
  const search = useDebouncedValue(searchInput, 400);
  const [traffic, setTraffic] = useState<TrafficState>('all');
  const [filters, setFilters] = useState<MovementListParams>({});
  const [sortDir, setSortDir] = useState<'desc' | 'asc'>('desc');
  const [filterOpen, setFilterOpen] = useState(false);
  const [exporting, setExporting] = useState(false);

  const effectiveFilters = useMemo<MovementListParams>(
    () => ({
      ...filters,
      search: search.trim() || undefined,
      traffic: traffic === 'all' ? undefined : traffic,
      sort_by: 'created_at',
      sort_dir: sortDir,
      per_page: 15,
    }),
    [filters, search, traffic, sortDir],
  );

  const movements = useMovementsQuery(effectiveFilters);

  const items = useMemo(
    () => movements.data?.pages.flatMap((page) => page.items) ?? [],
    [movements.data],
  );

  const total = movements.data?.pages[0]?.meta.total ?? 0;
  const activeFilterCount = countActiveFilters(filters);
  const hasActiveState =
    activeFilterCount > 0 || traffic !== 'all' || searchInput.trim().length > 0;

  const resetAll = () => {
    setSearchInput('');
    setTraffic('all');
    setFilters({});
    setSortDir('desc');
  };

  const loadMore = () => {
    if (movements.hasNextPage && !movements.isFetchingNextPage) {
      void movements.fetchNextPage();
    }
  };

  const handleQuickStatus = (movement: VesselMovement) => {
    if (quickStatus.isPending || !movement.quick_action) {
      return;
    }

    quickStatus.mutate({ movement });
  };

  const handleExport = async () => {
    if (!capabilities.can_export || exporting) {
      return;
    }

    setExporting(true);

    try {
      await exportMovementsExcel(effectiveFilters);
      showToast(
        'Laporan Excel berhasil dibuat. Pilih aplikasi untuk menyimpan atau membagikannya.',
        'success',
      );
    } catch (caught) {
      const apiError = normalizeApiError(caught);
      showToast(firstValidationError(apiError) ?? apiError.message, 'error');
    } finally {
      setExporting(false);
    }
  };

  const errorMessage = movements.error
    ? normalizeApiError(movements.error).message
    : 'Daftar pergerakan gagal dimuat.';

  return (
    <SafeAreaView className="flex-1 bg-abyss" edges={['top']}>
      <View
        pointerEvents="none"
        style={{
          position: 'absolute',
          top: -70,
          right: -42,
          width: 200,
          height: 200,
          borderRadius: 100,
          backgroundColor: 'rgba(0, 229, 255, 0.04)',
        }}
      />

      <View className="px-5 pt-4">
        <View className="flex-row items-start justify-between gap-3">
          <View className="flex-1">
            <View className="flex-row items-center gap-2">
              <SonarBeacon size={5} color="#00E5FF" />
              <Text className="text-[9px] font-bold uppercase tracking-[2.5px] text-radar-soft/80">
                Manifest & Voyage
              </Text>
            </View>
            <Text className="mt-1 text-2xl font-bold text-white">
              Pergerakan Kapal
            </Text>
            <Text
              className="mt-0.5 text-[11px] text-mist"
              style={{ fontVariant: ['tabular-nums'] }}
            >
              {total > 0
                ? `${total} manifest ditemukan · geser kartu untuk aksi cepat`
                : 'Kelola PKK dan pengajuan SPB'}
            </Text>
          </View>

          <View className="flex-row items-center gap-2">
            {capabilities.can_export ? (
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Export Excel"
                disabled={exporting}
                onPress={() => {
                  void handleExport();
                }}
                className="h-11 w-11 items-center justify-center rounded-2xl border border-spb/25 bg-spb/10"
                style={{ opacity: exporting ? 0.6 : 1 }}
              >
                {exporting ? (
                  <ActivityIndicator size="small" color="#6EE7B7" />
                ) : (
                  <Download size={18} color="#6EE7B7" />
                )}
              </Pressable>
            ) : null}

            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Buka filter"
              onPress={() => setFilterOpen(true)}
              className="relative h-11 w-11 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
            >
              <SlidersHorizontal size={18} color="#CBD5E1" />
              {activeFilterCount > 0 ? (
                <View className="absolute -right-1 -top-1 h-5 min-w-[20px] items-center justify-center rounded-full border border-abyss bg-radar px-1">
                  <Text
                    className="text-[9px] font-bold text-abyss"
                    style={{ fontVariant: ['tabular-nums'] }}
                  >
                    {activeFilterCount}
                  </Text>
                </View>
              ) : null}
            </Pressable>
          </View>
        </View>

        <View className="mt-4 flex-row items-center gap-2.5 rounded-2xl border border-white/10 bg-hull/80 px-3.5">
          <Search size={17} color="#4C6584" />
          <TextInput
            value={searchInput}
            onChangeText={setSearchInput}
            placeholder="Cari PKK, SPB, kapal, IMO, kapten..."
            placeholderTextColor="#4C6584"
            selectionColor="#00E5FF"
            autoCapitalize="none"
            autoCorrect={false}
            returnKeyType="search"
            className="flex-1 py-3.5 text-sm text-slate-100"
          />
          {searchInput.length > 0 ? (
            <Pressable
              onPress={() => setSearchInput('')}
              hitSlop={8}
              accessibilityLabel="Hapus pencarian"
            >
              <X size={16} color="#8BA6C9" />
            </Pressable>
          ) : null}
        </View>

        <View className="mt-3">
          <SlidingFilterPill
            items={PILL_ITEMS}
            active={traffic}
            onChange={setTraffic}
          />
        </View>

        <View className="mt-3 flex-row items-center justify-between">
          <Pressable
            onPress={() => setFilterOpen(true)}
            className={cn(
              'flex-row items-center gap-2 rounded-full border px-3 py-2',
              activeFilterCount > 0
                ? 'border-radar/40 bg-radar/10'
                : 'border-white/[0.08] bg-white/[0.03]',
            )}
          >
            <Filter
              size={13}
              color={activeFilterCount > 0 ? '#67F0FF' : '#4C6584'}
            />
            <Text
              className={cn(
                'text-[11px] font-semibold',
                activeFilterCount > 0 ? 'text-radar-soft' : 'text-mist',
              )}
            >
              {activeFilterCount > 0
                ? `Filter aktif (${activeFilterCount})`
                : 'Filter lanjutan'}
            </Text>
          </Pressable>

          <View className="flex-row items-center gap-2">
            {hasActiveState ? (
              <Pressable
                onPress={resetAll}
                className="flex-row items-center gap-1 rounded-full border border-white/[0.08] bg-white/[0.03] px-2.5 py-2"
              >
                <RotateCcw size={11} color="#8BA6C9" />
                <Text className="text-[10px] font-medium text-mist">Reset</Text>
              </Pressable>
            ) : null}

            <Pressable
              onPress={() =>
                setSortDir((previous) => (previous === 'desc' ? 'asc' : 'desc'))
              }
              className="flex-row items-center gap-1.5 rounded-full border border-white/[0.08] bg-white/[0.03] px-2.5 py-2"
            >
              <ArrowDownWideNarrow size={12} color="#8BA6C9" />
              <Text className="text-[10px] font-medium text-mist">
                {sortDir === 'desc' ? 'Terbaru' : 'Terlama'}
              </Text>
            </Pressable>
          </View>
        </View>
      </View>

      <FlatList
        data={items}
        keyExtractor={(item) => String(item.id)}
        renderItem={({ item }) => (
          <SwipeableManifestCard
            movement={item}
            onPress={() => router.push(`/movement/${item.id}`)}
            onQuickStatus={handleQuickStatus}
            onCopyIdentity={copyIdentity}
            onExport={exportManifest}
            quickStatusLoading={
              quickStatus.isPending && quickStatus.variables?.movement.id === item.id
            }
            exporting={exportingId === item.id}
          />
        )}
        contentContainerStyle={{
          paddingHorizontal: 20,
          paddingTop: 14,
          paddingBottom: capabilities.can_create_movements ? 132 : 40,
        }}
        showsVerticalScrollIndicator={false}
        keyboardShouldPersistTaps="handled"
        onEndReached={loadMore}
        onEndReachedThreshold={0.4}
        refreshControl={
          <RefreshControl
            refreshing={movements.isRefetching && !movements.isFetchingNextPage}
            onRefresh={() => {
              void movements.refetch();
            }}
            tintColor="#00E5FF"
            colors={['#00E5FF']}
            progressBackgroundColor="#07101F"
          />
        }
        ListEmptyComponent={
          movements.isLoading ? (
            <ManifestSkeleton count={4} />
          ) : movements.isError ? (
            <ErrorState
              compact
              message={errorMessage}
              onRetry={() => {
                void movements.refetch();
              }}
            />
          ) : (
            <EmptyState
              compact
              icon={<Ship size={24} color="#4C6584" />}
              title="Tidak ada pergerakan"
              message={
                hasActiveState
                  ? 'Tidak ada data yang cocok dengan pencarian atau filter aktif. Coba longgarkan filter.'
                  : 'Belum ada pergerakan kapal yang tercatat. Mulai dengan membuat PKK baru.'
              }
              actionLabel={hasActiveState ? 'Reset Filter' : undefined}
              onAction={hasActiveState ? resetAll : undefined}
            />
          )
        }
        ListFooterComponent={
          movements.isFetchingNextPage ? (
            <View className="flex-row items-center justify-center gap-2 py-5">
              <SonarBeacon size={5} color="#00E5FF" />
              <Text className="text-[10px] uppercase tracking-widest text-steel">
                Memuat manifest berikutnya...
              </Text>
            </View>
          ) : items.length > 0 ? (
            <View className="items-center py-4">
              <Text className="text-[10px] uppercase tracking-widest text-steel/70">
                {movements.hasNextPage
                  ? 'Gulir untuk memuat lebih banyak'
                  : 'Semua manifest telah dimuat'}
              </Text>
            </View>
          ) : null
        }
      />

      {capabilities.can_create_movements ? (
        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Buat PKK baru"
          onPress={() => router.push('/movement/form')}
          className="absolute bottom-6 right-5"
          style={({ pressed }) => ({ opacity: pressed ? 0.85 : 1 })}
        >
          <LinearGradient
            colors={['#00E5FF', '#10B981']}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={{
              flexDirection: 'row',
              alignItems: 'center',
              gap: 8,
              borderRadius: 999,
              paddingHorizontal: 18,
              paddingVertical: 13,
              shadowColor: '#00E5FF',
              shadowOpacity: 0.35,
              shadowRadius: 14,
              shadowOffset: { width: 0, height: 4 },
            }}
          >
            <Plus size={18} color="#040914" strokeWidth={2.8} />
            <Text className="text-sm font-bold text-abyss">Tambah PKK</Text>
          </LinearGradient>
        </Pressable>
      ) : null}

      <FilterSheet
        visible={filterOpen}
        onClose={() => setFilterOpen(false)}
        initialFilters={filters}
        masterData={masterData.data}
        onApply={setFilters}
      />
    </SafeAreaView>
  );
}
