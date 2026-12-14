import { useEffect } from 'react';
import { Text, View } from 'react-native';
import Animated, {
  useAnimatedStyle,
  useSharedValue,
  withDelay,
  withTiming,
} from 'react-native-reanimated';
import { Check, Clock3 } from 'lucide-react-native';

import { SonarBeacon } from '@/components/motion/SonarBeacon';
import { cn } from '@/lib/cn';
import { formatDateTime } from '@/lib/format';
import { MOTION } from '@/lib/motionKit';
import type { TimelineStep } from '@/types/maritime';

interface VoyageTimelineProps {
  steps: TimelineStep[];
  dense?: boolean;
  className?: string;
}

function TimelineNode({
  step,
  index,
  isLast,
  isCurrent,
}: {
  step: TimelineStep;
  index: number;
  isLast: boolean;
  isCurrent: boolean;
}) {
  const reveal = useSharedValue(0);
  const line = useSharedValue(0);
  const actual = step.kind === 'actual';
  const recorded = step.is_recorded;
  const color = !recorded
    ? '#4C6584'
    : actual
      ? '#10B981'
      : '#00E5FF';

  useEffect(() => {
    reveal.value = withDelay(
      index * MOTION.stagger.base,
      withTiming(1, { duration: MOTION.timing.base }),
    );
    line.value = withDelay(
      index * MOTION.stagger.base + 120,
      withTiming(recorded ? 1 : 0.18, { duration: MOTION.timing.draw }),
    );
  }, [index, line, recorded, reveal]);

  const nodeStyle = useAnimatedStyle(() => ({
    opacity: reveal.value,
    transform: [{ scale: 0.7 + reveal.value * 0.3 }],
  }));

  const lineStyle = useAnimatedStyle(() => ({
    height: line.value * 34,
  }));

  return (
    <View className="flex-row gap-3">
      <View className="items-center" style={{ width: 34 }}>
        <Animated.View
          style={nodeStyle}
          className={cn(
            'h-8 w-8 items-center justify-center rounded-full border',
            recorded
              ? actual
                ? 'border-spb/45 bg-spb/15'
                : 'border-radar/45 bg-radar/[0.12]'
              : 'border-dashed border-steel/40 bg-white/[0.02]',
          )}
        >
          {recorded ? (
            <Check size={14} color={color} strokeWidth={2.6} />
          ) : isCurrent ? (
            <SonarBeacon size={7} color="#FFB020" />
          ) : (
            <Clock3 size={12} color="#4C6584" />
          )}
        </Animated.View>

        {!isLast ? (
          <View
            className="relative my-1 w-px overflow-hidden bg-white/[0.07]"
            style={{ height: 34 }}
          >
            <Animated.View
              style={[
                { position: 'absolute', left: 0, top: 0, width: 1 },
                lineStyle,
                { backgroundColor: color },
              ]}
            />
          </View>
        ) : null}
      </View>

      <View className={cn('flex-1', isLast ? 'pb-0' : 'pb-5')}>
        <Animated.View style={nodeStyle}>
          <View className="flex-row items-center gap-2">
            <Text
              className={cn(
                'text-xs font-bold tracking-wide',
                recorded ? 'text-slate-100' : 'text-steel',
              )}
              style={{ fontVariant: ['tabular-nums'] }}
            >
              {step.label}
            </Text>

            <View
              className={cn(
                'rounded-full border px-1.5 py-0.5',
                actual
                  ? 'border-spb/25 bg-spb/10'
                  : 'border-radar/20 bg-radar/[0.07]',
              )}
            >
              <Text
                className={cn(
                  'text-[8px] font-semibold uppercase tracking-wider',
                  actual ? 'text-spb-soft' : 'text-radar-soft/80',
                )}
              >
                {actual ? 'Aktual' : 'Rencana'}
              </Text>
            </View>

            {isCurrent && !recorded ? (
              <View className="flex-row items-center gap-1">
                <View className="h-1 w-1 rounded-full bg-harbor" />
                <Text className="text-[8px] font-semibold uppercase tracking-wider text-harbor">
                  Berikutnya
                </Text>
              </View>
            ) : null}
          </View>

          <Text className="mt-0.5 text-[10px] text-steel">{step.caption}</Text>
          <Text
            className={cn(
              'mt-1 text-[11px] font-medium',
              recorded ? 'text-slate-300' : 'text-steel/70',
            )}
            style={{ fontVariant: ['tabular-nums'] }}
          >
            {recorded ? formatDateTime(step.time) : 'Belum dicatat'}
          </Text>
        </Animated.View>
      </View>
    </View>
  );
}

/**
 * Timeline vertikal yang menggambar dirinya sendiri saat layar dibuka.
 * Garis dan node muncul berurutan mengikuti urutan ETA → ATA → ATB → ETD → ATD.
 */
export function VoyageTimeline({ steps, className }: VoyageTimelineProps) {
  const currentIndex = steps.findIndex((step) => !step.is_recorded);

  return (
    <View className={className}>
      {steps.map((step, index) => (
        <TimelineNode
          key={step.key}
          step={step}
          index={index}
          isLast={index === steps.length - 1}
          isCurrent={index === (currentIndex === -1 ? steps.length - 1 : currentIndex)}
        />
      ))}
    </View>
  );
}
