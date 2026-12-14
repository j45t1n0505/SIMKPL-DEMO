import { Text, View } from 'react-native';
import { Eye, Radio, ShieldCheck } from 'lucide-react-native';

import { cn } from '@/lib/cn';
import { getRoleBadge } from '@/lib/constants';
import type { Capabilities } from '@/types/maritime';

interface RoleBadgeProps {
  capabilities: Capabilities;
  compact?: boolean;
  className?: string;
}

export function RoleBadge({ capabilities, compact = false, className }: RoleBadgeProps) {
  const meta = getRoleBadge(capabilities);
  const Icon = meta.icon === 'shield' ? ShieldCheck : meta.icon === 'radio' ? Radio : Eye;

  return (
    <View
      className={cn(
        'flex-row items-center gap-2 rounded-full border',
        meta.containerClass,
        compact ? 'px-2.5 py-1' : 'px-3 py-1.5',
        className,
      )}
    >
      <Icon size={compact ? 12 : 14} color={meta.textClass === 'text-cyan-300' ? '#67E8F9' : meta.textClass === 'text-amber-300' ? '#FCD34D' : '#CBD5E1'} />
      <View className="flex-row items-center gap-1.5">
        <Text
          className={cn(
            'font-bold uppercase tracking-wider',
            meta.textClass,
            compact ? 'text-[9px]' : 'text-[10px]',
          )}
        >
          {meta.title}
        </Text>
        {!compact ? (
          <Text className={cn('text-[9px] font-medium uppercase tracking-wider opacity-70', meta.textClass)}>
            · {meta.subtitle}
          </Text>
        ) : null}
      </View>
    </View>
  );
}
