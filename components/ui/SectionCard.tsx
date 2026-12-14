import type { ReactNode } from 'react';
import { Text, View } from 'react-native';

import { cn } from '@/lib/cn';

interface SectionCardProps {
  title?: string;
  subtitle?: string;
  icon?: ReactNode;
  action?: ReactNode;
  children: ReactNode;
  className?: string;
  contentClassName?: string;
}

export function SectionCard({
  title,
  subtitle,
  icon,
  action,
  children,
  className,
  contentClassName,
}: SectionCardProps) {
  return (
    <View
      className={cn(
        'rounded-3xl border border-white/[0.07] bg-navy-850/90 p-5',
        className,
      )}
    >
      {title || action ? (
        <View className="mb-4 flex-row items-start justify-between gap-3">
          <View className="flex-1 flex-row items-start gap-3">
            {icon ? (
              <View className="mt-0.5 h-9 w-9 items-center justify-center rounded-xl border border-cyan-400/20 bg-cyan-500/10">
                {icon}
              </View>
            ) : null}

            <View className="flex-1 gap-0.5">
              {title ? (
                <Text className="text-base font-semibold text-white">{title}</Text>
              ) : null}
              {subtitle ? (
                <Text className="text-xs leading-5 text-slate-500">{subtitle}</Text>
              ) : null}
            </View>
          </View>

          {action}
        </View>
      ) : null}

      <View className={contentClassName}>{children}</View>
    </View>
  );
}
