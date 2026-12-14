import { Text, View } from 'react-native';
import { Ship, TriangleAlert } from 'lucide-react-native';

import { SonarBeacon } from '@/components/motion/SonarBeacon';
import { Button } from '@/components/ui/Button';

export function ScreenLoader({ label = 'Memuat data...' }: { label?: string }) {
  return (
    <View className="flex-1 items-center justify-center gap-4 bg-abyss px-8">
      <View className="h-16 w-16 items-center justify-center rounded-3xl border border-radar/25 bg-radar/10">
        <Ship size={28} color="#00E5FF" />
      </View>
      <SonarBeacon size={7} color="#00E5FF" />
      <Text className="text-sm text-mist">{label}</Text>
    </View>
  );
}

export function InlineLoader({ label = 'Memuat...' }: { label?: string }) {
  return (
    <View className="flex-row items-center justify-center gap-3 py-8">
      <SonarBeacon size={6} color="#00E5FF" />
      <Text className="text-sm text-mist">{label}</Text>
    </View>
  );
}

interface ErrorStateProps {
  message?: string;
  onRetry?: () => void;
  compact?: boolean;
}

export function ErrorState({
  message = 'Terjadi kesalahan saat memuat data.',
  onRetry,
  compact = false,
}: ErrorStateProps) {
  return (
    <View
      className={
        compact
          ? 'items-center gap-3 rounded-3xl border border-rose-400/20 bg-rose-500/[0.06] px-5 py-6'
          : 'flex-1 items-center justify-center gap-4 bg-navy-950 px-8'
      }
    >
      <View className="h-14 w-14 items-center justify-center rounded-2xl border border-rose-400/25 bg-rose-500/10">
        <TriangleAlert size={24} color="#FB7185" />
      </View>
      <Text className="max-w-[320px] text-center text-sm leading-6 text-slate-400">
        {message}
      </Text>
      {onRetry ? (
        <Button title="Coba Lagi" variant="secondary" size="sm" onPress={onRetry} />
      ) : null}
    </View>
  );
}

interface EmptyStateProps {
  icon?: React.ReactNode;
  title: string;
  message?: string;
  actionLabel?: string;
  onAction?: () => void;
  compact?: boolean;
}

export function EmptyState({
  icon,
  title,
  message,
  actionLabel,
  onAction,
  compact = false,
}: EmptyStateProps) {
  return (
    <View
      className={
        compact
          ? 'items-center gap-3 rounded-3xl border border-white/[0.06] bg-white/[0.02] px-5 py-8'
          : 'flex-1 items-center justify-center gap-4 bg-navy-950 px-8'
      }
    >
      <View className="h-14 w-14 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]">
        {icon ?? <Ship size={24} color="#64748B" />}
      </View>
      <Text className="text-center text-base font-semibold text-slate-200">
        {title}
      </Text>
      {message ? (
        <Text className="max-w-[320px] text-center text-sm leading-6 text-slate-500">
          {message}
        </Text>
      ) : null}
      {actionLabel && onAction ? (
        <Button
          title={actionLabel}
          variant="secondary"
          size="sm"
          onPress={onAction}
        />
      ) : null}
    </View>
  );
}
