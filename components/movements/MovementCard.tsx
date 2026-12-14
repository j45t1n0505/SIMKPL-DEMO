import { Pressable, Text, View } from 'react-native';
import {
  Anchor,
  ChevronRight,
  Clock3,
  MapPin,
  Route,
  Ship,
  Users,
} from 'lucide-react-native';

import { StatusBadge } from '@/components/ui/StatusBadge';
import { formatDateTimeShort, formatTonnage } from '@/lib/format';
import type { VesselMovement } from '@/types/maritime';

interface MovementCardProps {
  movement: VesselMovement;
  onPress: () => void;
}

export function MovementCard({ movement, onPress }: MovementCardProps) {
  const isArrival = movement.movement_type === 'arrival';

  return (
    <Pressable
      accessibilityRole="button"
      onPress={onPress}
      className="mb-3 rounded-3xl border border-white/[0.07] bg-navy-850/90 p-4"
      style={({ pressed }) => ({ opacity: pressed ? 0.88 : 1 })}
    >
      <View className="flex-row items-center justify-between gap-2">
        <StatusBadge
          status={movement.status}
          label={movement.status_label}
        />

        <View className="flex-row items-center gap-1.5">
          <View
            className={
              isArrival
                ? 'rounded-full border border-cyan-400/20 bg-cyan-500/10 px-2 py-0.5'
                : 'rounded-full border border-violet-400/20 bg-violet-500/10 px-2 py-0.5'
            }
          >
            <Text
              className={
                isArrival
                  ? 'text-[9px] font-bold uppercase tracking-wider text-cyan-300'
                  : 'text-[9px] font-bold uppercase tracking-wider text-violet-300'
              }
            >
              {movement.movement_type_label || (isArrival ? 'Kedatangan' : 'Keberangkatan')}
            </Text>
          </View>
          <ChevronRight size={16} color="#475569" />
        </View>
      </View>

      <View className="mt-3 flex-row items-start gap-3">
        <View className="mt-0.5 h-10 w-10 items-center justify-center rounded-2xl border border-white/[0.08] bg-white/[0.04]">
          <Ship size={19} color="#22D3EE" />
        </View>

        <View className="flex-1">
          <Text numberOfLines={1} className="text-base font-semibold text-white">
            {movement.vessel?.name ?? 'Kapal tanpa nama'}
          </Text>
          <Text numberOfLines={1} className="mt-0.5 text-[11px] text-slate-500">
            {movement.reference_number ?? 'PKK belum tersedia'}
            {movement.vessel?.imo_number ? `  •  IMO ${movement.vessel.imo_number}` : ''}
          </Text>
        </View>
      </View>

      <View className="mt-3 flex-row items-start gap-2 rounded-2xl border border-white/[0.05] bg-navy-950/50 px-3 py-2.5">
        <Route size={14} color="#64748B" />
        <View className="flex-1">
          <Text numberOfLines={1} className="text-xs font-medium text-slate-300">
            {movement.route_label}
          </Text>
          <View className="mt-1 flex-row flex-wrap items-center gap-x-3 gap-y-1">
            <View className="flex-row items-center gap-1">
              <MapPin size={10} color="#475569" />
              <Text className="text-[10px] text-slate-500">
                {movement.port?.name ?? 'Pelabuhan singgah'}
              </Text>
            </View>
            {movement.berth?.name ? (
              <View className="flex-row items-center gap-1">
                <Anchor size={10} color="#475569" />
                <Text className="text-[10px] text-slate-500">{movement.berth.name}</Text>
              </View>
            ) : null}
          </View>
        </View>
      </View>

      <View className="mt-3 flex-row items-center justify-between gap-2">
        <View className="flex-row items-center gap-1.5">
          <Clock3 size={12} color="#64748B" />
          <Text className="text-[10px] text-slate-400">
            ETA {formatDateTimeShort(movement.arrival_at)}
          </Text>
          <Text className="text-[10px] text-slate-600">·</Text>
          <Text className="text-[10px] text-slate-400">
            ETD {formatDateTimeShort(movement.departure_at)}
          </Text>
        </View>

        <View className="flex-row items-center gap-2">
          {movement.crew_count > 0 ? (
            <View className="flex-row items-center gap-1">
              <Users size={10} color="#64748B" />
              <Text className="text-[10px] text-slate-500">{movement.crew_count}</Text>
            </View>
          ) : null}
          {movement.cargo_tonnage !== null && movement.cargo_tonnage > 0 ? (
            <Text className="text-[10px] font-medium text-amber-300/90">
              {formatTonnage(movement.cargo_tonnage)}
            </Text>
          ) : null}
        </View>
      </View>
    </Pressable>
  );
}
