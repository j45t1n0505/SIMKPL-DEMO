import type { ReactNode } from 'react';
import { Text, View } from 'react-native';
import Animated, { FadeInDown } from 'react-native-reanimated';

import { cn } from '@/lib/cn';

type StatTone = 'cyan' | 'violet' | 'amber' | 'rose';

interface StatCardProps {
  label: string;
  value: string;
  hint?: string;
  icon: ReactNode;
  tone?: StatTone;
  delay?: number;
}

const TONES: Record<
  StatTone,
  { container: string; icon: string; value: string; label: string }
> = {
  cyan: {
    container: 'border-cyan-400/15 bg-cyan-500/[0.055]',
    icon: 'border-cyan-400/20 bg-cyan-500/10',
    value: 'text-cyan-200',
    label: 'text-cyan-300/80',
  },
  violet: {
    container: 'border-violet-400/15 bg-violet-500/[0.055]',
    icon: 'border-violet-400/20 bg-violet-500/10',
    value: 'text-violet-200',
    label: 'text-violet-300/80',
  },
  amber: {
    container: 'border-amber-400/15 bg-amber-500/[0.055]',
    icon: 'border-amber-400/20 bg-amber-500/10',
    value: 'text-amber-200',
    label: 'text-amber-300/80',
  },
  rose: {
    container: 'border-rose-400/15 bg-rose-500/[0.055]',
    icon: 'border-rose-400/20 bg-rose-500/10',
    value: 'text-rose-200',
    label: 'text-rose-300/80',
  },
};

export function StatCard({
  label,
  value,
  hint,
  icon,
  tone = 'cyan',
  delay = 0,
}: StatCardProps) {
  const meta = TONES[tone];

  return (
    <Animated.View
      entering={FadeInDown.duration(380).delay(delay)}
      className={cn('flex-1 rounded-3xl border p-4', meta.container)}
    >
      <View className="flex-row items-center justify-between gap-2">
        <Text
          className={cn(
            'flex-1 text-[10px] font-semibold uppercase tracking-wider',
            meta.label,
          )}
          numberOfLines={2}
        >
          {label}
        </Text>
        <View
          className={cn(
            'h-8 w-8 items-center justify-center rounded-xl border',
            meta.icon,
          )}
        >
          {icon}
        </View>
      </View>

      <Text className={cn('mt-3 text-2xl font-bold', meta.value)} numberOfLines={1}>
        {value}
      </Text>

      {hint ? (
        <Text className="mt-1 text-[10px] leading-4 text-slate-500" numberOfLines={2}>
          {hint}
        </Text>
      ) : null}
    </Animated.View>
  );
}
