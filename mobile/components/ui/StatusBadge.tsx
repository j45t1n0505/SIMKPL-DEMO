import { Text, View } from 'react-native';

import { cn } from '@/lib/cn';
import { STATUS_META } from '@/lib/constants';
import type { MovementStatus } from '@/types/maritime';

interface StatusBadgeProps {
  status: MovementStatus | string;
  label?: string | null;
  size?: 'sm' | 'md';
  className?: string;
}

export function StatusBadge({
  status,
  label,
  size = 'sm',
  className,
}: StatusBadgeProps) {
  const meta = STATUS_META[status as MovementStatus];

  if (!meta) {
    return (
      <View className={cn('rounded-full border border-white/10 bg-white/5 px-2.5 py-1', className)}>
        <Text className="text-[10px] font-semibold uppercase tracking-wide text-slate-300">
          {label ?? status}
        </Text>
      </View>
    );
  }

  return (
    <View
      className={cn(
        'flex-row items-center rounded-full border',
        meta.containerClass,
        size === 'sm' ? 'gap-1.5 px-2.5 py-1' : 'gap-2 px-3 py-1.5',
        className,
      )}
    >
      <View
        className={cn(
          'rounded-full',
          meta.dotClass,
          size === 'sm' ? 'h-1.5 w-1.5' : 'h-2 w-2',
        )}
      />
      <Text
        className={cn(
          'font-semibold uppercase tracking-wide',
          meta.textClass,
          size === 'sm' ? 'text-[10px]' : 'text-xs',
        )}
      >
        {label ?? meta.label}
      </Text>
    </View>
  );
}
