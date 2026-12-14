import { Pressable, Text, View } from 'react-native';
import { Anchor, ChevronRight, Clock3, Ship } from 'lucide-react-native';

import { useNow } from '@/hooks/useNow';
import { formatDurationFrom } from '@/lib/format';
import type { VesselMovement } from '@/types/maritime';

interface LiveTrafficCardProps {
  movement: VesselMovement;
  onPress: () => void;
}

export function LiveTrafficCard({ movement, onPress }: LiveTrafficCardProps) {
  const now = useNow(30_000);
  const berthedSince = movement.berthed_at ?? movement.actual_arrival_at;
  const liveDuration = formatDurationFrom(berthedSince, now);

  return (
    <Pressable
      accessibilityRole="button"
      onPress={onPress}
      className="mb-2.5 flex-row items-center gap-3 rounded-2xl border border-white/[0.06] bg-navy-950/50 px-3.5 py-3"
      style={({ pressed }) => ({ opacity: pressed ? 0.85 : 1 })}
    >
      <View className="h-9 w-9 items-center justify-center rounded-xl border border-emerald-400/20 bg-emerald-500/10">
        <Ship size={17} color="#34D399" />
      </View>

      <View className="flex-1">
        <Text numberOfLines={1} className="text-sm font-semibold text-slate-100">
          {movement.vessel?.name ?? 'Kapal'}
        </Text>
        <View className="mt-0.5 flex-row items-center gap-1.5">
          <Anchor size={10} color="#475569" />
          <Text numberOfLines={1} className="text-[10px] text-slate-500">
            {movement.berth?.name ?? 'Dermaga'} · {movement.port?.name ?? 'Pelabuhan'}
          </Text>
        </View>
      </View>

      <View className="items-end gap-1">
        <View className="flex-row items-center gap-1">
          <Clock3 size={10} color="#34D399" />
          <Text className="text-[11px] font-semibold text-emerald-300">
            {liveDuration}
          </Text>
        </View>
        <Text className="text-[9px] uppercase tracking-wide text-slate-600">
          {movement.reference_number ?? 'PKK'}
        </Text>
      </View>

      <ChevronRight size={14} color="#334155" />
    </Pressable>
  );
}
