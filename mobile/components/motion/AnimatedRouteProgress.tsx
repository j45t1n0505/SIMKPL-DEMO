import { useEffect, useState } from 'react';
import { Text, View } from 'react-native';
import { Ship } from 'lucide-react-native';
import Svg, { Circle, Line } from 'react-native-svg';
import Animated, {
  useAnimatedStyle,
  useSharedValue,
  withSpring,
} from 'react-native-reanimated';

import { cn } from '@/lib/cn';
import { MARITIME, clampPercent } from '@/lib/vtsVisuals';
import { MOTION } from '@/lib/motionKit';
import type { VoyageTone } from '@/types/maritime';

interface AnimatedRouteProgressProps {
  originCode: string | null | undefined;
  originName?: string | null;
  destinationCode: string | null | undefined;
  destinationName?: string | null;
  progress: number;
  tone?: VoyageTone;
  compact?: boolean;
  caption?: string | null;
  className?: string;
}

const TONE_COLOR: Record<VoyageTone, string> = {
  radar: MARITIME.radar,
  harbor: MARITIME.harbor,
  spb: MARITIME.spb,
  alert: MARITIME.alert,
  steel: MARITIME.faint,
};

const MARKER_SIZE = 26;

/**
 * Garis rute putus-putus dengan ikon kapal yang bergerak sesuai fase
 * pelayaran (scheduled 10% → departed 100%).
 */
export function AnimatedRouteProgress({
  originCode,
  originName,
  destinationCode,
  destinationName,
  progress,
  tone = 'radar',
  compact = false,
  caption,
  className,
}: AnimatedRouteProgressProps) {
  const [trackWidth, setTrackWidth] = useState(0);
  const safeProgress = clampPercent(progress);
  const color = TONE_COLOR[tone] ?? MARITIME.radar;

  const animated = useSharedValue(safeProgress / 100);

  useEffect(() => {
    animated.value = withSpring(safeProgress / 100, MOTION.spring.gentle);
  }, [animated, safeProgress]);

  const markerStyle = useAnimatedStyle(() => ({
    transform: [
      { translateX: animated.value * Math.max(0, trackWidth - MARKER_SIZE) },
    ],
  }));

  return (
    <View className={cn('w-full', className)}>
      <View className="flex-row items-baseline justify-between">
        <Text
          className="text-[11px] font-bold uppercase tracking-wider text-slate-200"
          style={{ fontVariant: ['tabular-nums'] }}
          numberOfLines={1}
        >
          {originCode || '—'}
        </Text>
        <Text
          className="text-[10px] font-semibold text-radar-soft"
          style={{ fontVariant: ['tabular-nums'] }}
        >
          {safeProgress}%
        </Text>
        <Text
          className="text-right text-[11px] font-bold uppercase tracking-wider text-slate-200"
          style={{ fontVariant: ['tabular-nums'] }}
          numberOfLines={1}
        >
          {destinationCode || '—'}
        </Text>
      </View>

      <View
        className={cn('mt-1.5 justify-center', compact ? 'h-6' : 'h-7')}
        onLayout={(event) => setTrackWidth(event.nativeEvent.layout.width)}
      >
        {trackWidth > 0 ? (
          <Svg width={trackWidth} height={2}>
            <Line
              x1={3}
              y1={1}
              x2={trackWidth - 3}
              y2={1}
              stroke="rgba(148, 163, 184, 0.28)"
              strokeWidth={1.5}
              strokeDasharray="4 6"
              strokeLinecap="round"
            />
            <Circle cx={3} cy={1} r={2.6} fill={color} opacity={0.9} />
            <Circle
              cx={trackWidth - 3}
              cy={1}
              r={2.6}
              fill={MARITIME.faint}
              opacity={0.9}
            />
          </Svg>
        ) : null}

        <Animated.View
          style={[
            {
              position: 'absolute',
              left: 0,
              top: compact ? 0 : 1,
              width: MARKER_SIZE,
              height: MARKER_SIZE,
              borderRadius: MARKER_SIZE / 2,
              alignItems: 'center',
              justifyContent: 'center',
              backgroundColor: MARITIME.abyss,
              borderWidth: 1,
              borderColor: color,
              shadowColor: color,
              shadowOpacity: 0.55,
              shadowRadius: 7,
              shadowOffset: { width: 0, height: 0 },
            },
            markerStyle,
          ]}
        >
          <Ship size={compact ? 12 : 14} color={color} strokeWidth={2.2} />
        </Animated.View>
      </View>

      <View className="mt-0.5 flex-row items-start justify-between gap-4">
        <Text
          className="flex-1 text-[10px] text-slate-500"
          numberOfLines={1}
        >
          {originName || 'Pelabuhan asal'}
        </Text>
        <Text
          className="flex-1 text-right text-[10px] text-slate-500"
          numberOfLines={1}
        >
          {destinationName || 'Pelabuhan tujuan'}
        </Text>
      </View>

      {caption ? (
        <Text className="mt-1 text-[10px] text-slate-500" numberOfLines={1}>
          {caption}
        </Text>
      ) : null}
    </View>
  );
}
