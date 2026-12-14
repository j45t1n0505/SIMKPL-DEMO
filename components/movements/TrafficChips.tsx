import { Pressable, ScrollView, Text, View } from 'react-native';
import {
  Anchor,
  CalendarClock,
  ListFilter,
  Navigation,
  Ship,
} from 'lucide-react-native';

import { cn } from '@/lib/cn';
import { TRAFFIC_CHIPS } from '@/lib/constants';
import type { TrafficState } from '@/types/maritime';

interface TrafficChipsProps {
  active: TrafficState;
  onChange: (traffic: TrafficState) => void;
}

const ICONS = {
  all: ListFilter,
  inbound: CalendarClock,
  anchor: Anchor,
  departure: Navigation,
  outbound: Ship,
} as const;

export function TrafficChips({ active, onChange }: TrafficChipsProps) {
  return (
    <ScrollView
      horizontal
      showsHorizontalScrollIndicator={false}
      contentContainerStyle={{ gap: 8, paddingRight: 4 }}
    >
      {TRAFFIC_CHIPS.map((chip) => {
        const selected = active === chip.key;
        const Icon = ICONS[chip.icon];

        return (
          <Pressable
            key={chip.key}
            accessibilityRole="button"
            accessibilityState={{ selected }}
            onPress={() => onChange(chip.key)}
            className={cn(
              'flex-row items-center gap-1.5 rounded-full border px-3 py-2',
              selected
                ? 'border-cyan-400/45 bg-cyan-400/15'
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
              {chip.label}
            </Text>
          </Pressable>
        );
      })}

      <View className="w-2" />
    </ScrollView>
  );
}
