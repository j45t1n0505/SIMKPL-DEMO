import { useEffect, useMemo, useState } from 'react';
import { Pressable, ScrollView, Text, View } from 'react-native';
import { RotateCcw, SlidersHorizontal } from 'lucide-react-native';

import { GlassBottomSheet } from '@/components/motion/GlassBottomSheet';
import { Button } from '@/components/ui/Button';
import { DateTimeField } from '@/components/ui/DateTimeField';
import {
  SelectField,
  type SelectOptionItem,
} from '@/components/ui/SelectField';
import { cn } from '@/lib/cn';
import { STATUS_META } from '@/lib/constants';
import {
  EMPTY_FILTER_DRAFT,
  countActiveFilters,
  fromFilterDraft,
  toFilterDraft,
  type MovementFilterDraft,
} from '@/lib/movementFilters';
import type {
  MasterData,
  MovementListParams,
  MovementStatus,
  MovementType,
} from '@/types/maritime';

const STATUS_ORDER: MovementStatus[] = [
  'draft',
  'pending',
  'approved',
  'rejected',
  'completed',
  'cancelled',
];

interface FilterSheetProps {
  visible: boolean;
  onClose: () => void;
  initialFilters: MovementListParams;
  masterData?: MasterData;
  onApply: (filters: MovementListParams) => void;
}

export function FilterSheet({
  visible,
  onClose,
  initialFilters,
  masterData,
  onApply,
}: FilterSheetProps) {
  const [draft, setDraft] = useState<MovementFilterDraft>({
    ...EMPTY_FILTER_DRAFT,
    statuses: [],
  });

  useEffect(() => {
    if (visible) {
      setDraft(toFilterDraft(initialFilters));
    }
    // Reset hanya saat panel dibuka agar input tidak terhapus saat master data dimuat.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [visible]);

  function update<K extends keyof MovementFilterDraft>(
    key: K,
    value: MovementFilterDraft[K],
  ) {
    setDraft((previous) => ({ ...previous, [key]: value }));
  }

  const portOptions = useMemo<SelectOptionItem[]>(
    () =>
      (masterData?.ports ?? []).map((port) => ({
        value: port.id,
        label: port.name,
        description: `${port.city} • ${port.code}`,
      })),
    [masterData],
  );

  const berthOptions = useMemo<SelectOptionItem[]>(() => {
    const berths = masterData?.berths ?? [];
    const ports = masterData?.ports ?? [];

    return berths
      .filter((berth) => !draft.portId || berth.port_id === draft.portId)
      .map((berth) => ({
        value: berth.id,
        label: berth.name,
        description:
          ports.find((port) => port.id === berth.port_id)?.name ??
          berth.port?.name ??
          'Dermaga',
      }));
  }, [draft.portId, masterData]);

  const vesselTypeOptions = useMemo<SelectOptionItem[]>(
    () =>
      (masterData?.options.vessel_types ?? []).map((option) => ({
        value: option.value,
        label: option.label,
      })),
    [masterData],
  );

  const rangeError =
    draft.etaFrom && draft.etaTo && draft.etaFrom > draft.etaTo
      ? 'Batas akhir ETA tidak boleh lebih awal dari batas awal.'
      : draft.etdFrom && draft.etdTo && draft.etdFrom > draft.etdTo
        ? 'Batas akhir ETD tidak boleh lebih awal dari batas awal.'
        : null;

  const activeCount = countActiveFilters(fromFilterDraft(draft));

  const apply = () => {
    if (rangeError) {
      return;
    }

    onApply(fromFilterDraft(draft));
    onClose();
  };

  const reset = () => {
    setDraft({ ...EMPTY_FILTER_DRAFT, statuses: [] });
  };

  return (
    <GlassBottomSheet
      visible={visible}
      onClose={onClose}
      title="Filter Pergerakan"
      subtitle="Susun kombinasi filter untuk mempersempit daftar kapal."
      maxHeightRatio={0.92}
      footer={
        <View className="flex-row items-center gap-2 border-t border-white/[0.06] px-5 pt-4">
          <Button
            title="Reset"
            variant="secondary"
            icon={<RotateCcw size={15} color="#E2E8F0" />}
            onPress={reset}
            className="flex-1"
          />
          <Button
            title={activeCount > 0 ? `Terapkan (${activeCount})` : 'Terapkan'}
            icon={<SlidersHorizontal size={15} color="#06101F" />}
            onPress={apply}
            disabled={Boolean(rangeError)}
            className="flex-[2]"
          />
        </View>
      }
    >
      <ScrollView
        style={{ maxHeight: 540 }}
        contentContainerStyle={{ paddingHorizontal: 20, paddingBottom: 16, gap: 18 }}
        showsVerticalScrollIndicator={false}
        keyboardShouldPersistTaps="handled"
      >
        <View className="gap-2">
          <Text className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Status SPB
          </Text>
          <View className="flex-row flex-wrap gap-2">
            {STATUS_ORDER.map((status) => {
              const meta = STATUS_META[status];
              const selected = draft.statuses.includes(status);

              return (
                <Pressable
                  key={status}
                  onPress={() =>
                    update(
                      'statuses',
                      selected
                        ? draft.statuses.filter((item) => item !== status)
                        : [...draft.statuses, status],
                    )
                  }
                  className={cn(
                    'flex-row items-center gap-1.5 rounded-full border px-3 py-2',
                    selected
                      ? meta.containerClass
                      : 'border-white/[0.08] bg-white/[0.03]',
                  )}
                >
                  <View
                    className={cn(
                      'h-1.5 w-1.5 rounded-full',
                      selected ? meta.dotClass : 'bg-slate-600',
                    )}
                  />
                  <Text
                    className={cn(
                      'text-[11px] font-semibold',
                      selected ? meta.textClass : 'text-slate-400',
                    )}
                  >
                    {meta.label}
                  </Text>
                </Pressable>
              );
            })}
          </View>
        </View>

        <View className="gap-2">
          <Text className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Jenis Pergerakan
          </Text>
          <View className="flex-row gap-2">
            {[
              { value: null, label: 'Semua' },
              { value: 'arrival' as MovementType, label: 'Kedatangan' },
              { value: 'departure' as MovementType, label: 'Keberangkatan' },
            ].map((option) => {
              const selected = draft.movementType === option.value;

              return (
                <Pressable
                  key={option.label}
                  onPress={() => update('movementType', option.value)}
                  className={cn(
                    'flex-1 items-center rounded-2xl border py-3',
                    selected
                      ? 'border-cyan-400/45 bg-cyan-400/15'
                      : 'border-white/[0.08] bg-white/[0.03]',
                  )}
                >
                  <Text
                    className={cn(
                      'text-xs font-semibold',
                      selected ? 'text-cyan-200' : 'text-slate-400',
                    )}
                  >
                    {option.label}
                  </Text>
                </Pressable>
              );
            })}
          </View>
        </View>

        <View className="flex-row gap-3">
          <View className="flex-1">
            <SelectField
              label="Pelabuhan"
              value={draft.portId}
              options={portOptions}
              onChange={(value) => {
                update('portId', typeof value === 'number' ? value : null);
                update('berthId', null);
              }}
              placeholder="Semua pelabuhan"
            />
          </View>
          <View className="flex-1">
            <SelectField
              label="Dermaga"
              value={draft.berthId}
              options={berthOptions}
              onChange={(value) => update('berthId', typeof value === 'number' ? value : null)}
              placeholder="Semua dermaga"
            />
          </View>
        </View>

        <SelectField
          label="Tipe Kapal"
          value={draft.vesselType}
          options={vesselTypeOptions}
          onChange={(value) => update('vesselType', typeof value === 'string' ? value : null)}
          placeholder="Semua tipe kapal"
        />

        <View className="gap-3">
          <Text className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Rentang ETA
          </Text>
          <View className="flex-row gap-3">
            <View className="flex-1">
              <DateTimeField
                label="Dari"
                mode="date"
                value={draft.etaFrom || null}
                onChange={(value) => update('etaFrom', value ?? '')}
                placeholder="Mulai"
              />
            </View>
            <View className="flex-1">
              <DateTimeField
                label="Sampai"
                mode="date"
                value={draft.etaTo || null}
                onChange={(value) => update('etaTo', value ?? '')}
                placeholder="Akhir"
              />
            </View>
          </View>
        </View>

        <View className="gap-3">
          <Text className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Rentang ETD
          </Text>
          <View className="flex-row gap-3">
            <View className="flex-1">
              <DateTimeField
                label="Dari"
                mode="date"
                value={draft.etdFrom || null}
                onChange={(value) => update('etdFrom', value ?? '')}
                placeholder="Mulai"
              />
            </View>
            <View className="flex-1">
              <DateTimeField
                label="Sampai"
                mode="date"
                value={draft.etdTo || null}
                onChange={(value) => update('etdTo', value ?? '')}
                placeholder="Akhir"
              />
            </View>
          </View>
        </View>

        {rangeError ? (
          <Text className="rounded-2xl border border-rose-400/25 bg-rose-500/10 px-3 py-2.5 text-xs text-rose-200">
            {rangeError}
          </Text>
        ) : null}
      </ScrollView>
    </GlassBottomSheet>
  );
}
