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

import { FilterSheet } from '@/components/movements/FilterSheet';
import { MovementCard } from '@/components/movements/MovementCard';
import { TrafficChips } from '@/components/movements/TrafficChips';
import { EmptyState, ErrorState } from '@/components/ui/StateViews';
import { useAuth } from '@/context/AuthContext';
import { useFeedback } from '@/context/FeedbackContext';
import { useDebouncedValue } from '@/hooks/useDebouncedValue';
import {
  useMasterDataQuery,
  useMovementsQuery,
} from '@/hooks/useMaritimeQueries';
import { cn } from '@/lib/cn';
import { countActiveFilters } from '@/lib/movementFilters';
import {
  firstValidationError,
  normalizeApiError,
} from '@/services/api';
import { exportMovementsExcel } from '@/services/downloadService';
import type {
  MovementListParams,
  TrafficState,
} from '@/types/maritime';

function MovementSkeleton() {
  return (
    <View className="mb-3 h-40 rounded-3xl border border-white/[0.04] bg-white/[0.035]" />
  );
}

export default function MovementsScreen() {
  const { capabilities } = useAuth();
  const { showToast } = useFeedback();
  const masterData = useMasterDataQuery();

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
    <SafeAreaView className="flex-1 bg-navy-950" edges={['top']}>
      <View className="px-5 pt-4">
        <View className="flex-row items-start justify-between gap-3">
          <View className="flex-1">
            <Text className="text-[10px] font-semibold uppercase tracking-widest text-cyan-300/80">
              Armada & Lalu Lintas
            </Text>
            <Text className="mt-1 text-2xl font-bold text-white">
              Pergerakan Kapal
            </Text>
            <Text className="mt-0.5 text-xs text-slate-500">
              {total > 0 ? `${total} pergerakan ditemukan` : 'Kelola PKK dan pengajuan SPB'}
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
                className="h-11 w-11 items-center justify-center rounded-2xl border border-emerald-400/25 bg-emerald-500/10"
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
                <View className="absolute -right-1 -top-1 h-5 min-w-[20px] items-center justify-center rounded-full border border-navy-950 bg-cyan-400 px-1">
                  <Text className="text-[9px] font-bold text-navy-950">
                    {activeFilterCount}
                  </Text>
                </View>
              ) : null}
            </Pressable>
          </View>
        </View>

        <View className="mt-4 flex-row items-center gap-2.5 rounded-2xl border border-white/10 bg-navy-900/80 px-3.5">
          <Search size={17} color="#64748B" />
          <TextInput
            value={searchInput}
            onChangeText={setSearchInput}
            placeholder="Cari PKK, SPB, kapal, IMO, kapten..."
            placeholderTextColor="#64748B"
            selectionColor="#22D3EE"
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
              <X size={16} color="#94A3B8" />
            </Pressable>
          ) : null}
        </View>

        <View className="mt-3">
          <TrafficChips active={traffic} onChange={setTraffic} />
        </View>

        <View className="mt-3 flex-row items-center justify-between">
          <Pressable
            onPress={() => setFilterOpen(true)}
            className={cn(
              'flex-row items-center gap-2 rounded-full border px-3 py-2',
              activeFilterCount > 0
                ? 'border-cyan-400/35 bg-cyan-500/10'
                : 'border-white/[0.08] bg-white/[0.03]',
            )}
          >
            <Filter size={13} color={activeFilterCount > 0 ? '#67E8F9' : '#64748B'} />
            <Text
              className={cn(
                'text-[11px] font-semibold',
                activeFilterCount > 0 ? 'text-cyan-200' : 'text-slate-400',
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
                <RotateCcw size={11} color="#94A3B8" />
                <Text className="text-[10px] font-medium text-slate-400">Reset</Text>
              </Pressable>
            ) : null}

            <Pressable
              onPress={() => setSortDir((previous) => (previous === 'desc' ? 'asc' : 'desc'))}
              className="flex-row items-center gap-1.5 rounded-full border border-white/[0.08] bg-white/[0.03] px-2.5 py-2"
            >
              <ArrowDownWideNarrow size={12} color="#94A3B8" />
              <Text className="text-[10px] font-medium text-slate-400">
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
          <MovementCard
            movement={item}
            onPress={() => router.push(`/movement/${item.id}`)}
          />
        )}
        contentContainerStyle={{
          paddingHorizontal: 20,
          paddingTop: 14,
          paddingBottom: capabilities.can_create_movements ? 130 : 40,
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
            tintColor="#22D3EE"
            colors={['#22D3EE']}
            progressBackgroundColor="#0E1728"
          />
        }
        ListEmptyComponent={
          movements.isLoading ? (
            <View className="gap-3">
              <MovementSkeleton />
              <MovementSkeleton />
              <MovementSkeleton />
            </View>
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
              icon={<Ship size={24} color="#64748B" />}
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
              <ActivityIndicator size="small" color="#22D3EE" />
              <Text className="text-xs text-slate-500">Memuat data berikutnya...</Text>
            </View>
          ) : items.length > 0 ? (
            <View className="items-center py-4">
              <Text className="text-[10px] uppercase tracking-widest text-slate-700">
                {movements.hasNextPage
                  ? 'Gulir untuk memuat lebih banyak'
                  : 'Semua data telah dimuat'}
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
            colors={['#22D3EE', '#0EA5E9']}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={{
              flexDirection: 'row',
              alignItems: 'center',
              gap: 8,
              borderRadius: 999,
              paddingHorizontal: 18,
              paddingVertical: 13,
            }}
          >
            <Plus size={18} color="#06101F" />
            <Text className="text-sm font-bold text-navy-950">PKK Baru</Text>
          </LinearGradient>
        </Pressable>
      ) : null}

      <FilterSheet
        visible={filterOpen}
        onClose={() => setFilterOpen(false)}
        initialFilters={filters}
        masterData={masterData.data}
        onApply={(next) => setFilters(next)}
      />
    </SafeAreaView>
  );
}
