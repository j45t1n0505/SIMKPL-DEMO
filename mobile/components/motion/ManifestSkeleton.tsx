import { useEffect } from 'react';
import { StyleSheet, View, useWindowDimensions } from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import Animated, {
  Easing,
  useAnimatedStyle,
  useSharedValue,
  withRepeat,
  withTiming,
} from 'react-native-reanimated';

import { cn } from '@/lib/cn';
import { MOTION } from '@/lib/motionKit';

interface ManifestSkeletonProps {
  count?: number;
  compact?: boolean;
  className?: string;
}

function SkeletonLine({ className }: { className?: string }) {
  return <View className={cn('rounded-full bg-white/[0.07]', className)} />;
}

/**
 * Skeleton berbentuk tiket manifest dengan kilauan diagonal.
 * Dipakai saat query API berjalan — bukan spinner polos di tengah layar.
 */
export function ManifestSkeleton({
  count = 3,
  compact = false,
  className,
}: ManifestSkeletonProps) {
  const { width } = useWindowDimensions();
  const travel = Math.max(width, 320) * 0.9;

  const shimmer = useSharedValue(0);

  useEffect(() => {
    shimmer.value = withRepeat(
      withTiming(1, { duration: MOTION.timing.shimmer, easing: Easing.inOut(Easing.quad) }),
      -1,
      false,
    );
  }, [shimmer]);

  const shimmerStyle = useAnimatedStyle(() => ({
    transform: [{ translateX: (shimmer.value - 0.35) * travel * 1.5 }],
  }));

  return (
    <View className={cn('gap-3', className)} pointerEvents="none">
      {Array.from({ length: count }).map((_, index) => (
        <View
          key={index}
          className="overflow-hidden rounded-3xl border border-white/[0.06] bg-hull/95"
        >
          <View className={cn('p-4', compact && 'p-3.5')}>
            <View className="flex-row items-center justify-between">
              <View className="h-5 w-20 rounded-full bg-white/[0.08]" />
              <SkeletonLine className="h-3 w-12" />
            </View>

            <View className="mt-4 flex-row items-center gap-3">
              <View className="h-10 w-10 rounded-2xl bg-white/[0.06]" />
              <View className="flex-1 gap-2">
                <SkeletonLine className="h-3.5 w-2/3" />
                <SkeletonLine className="h-2.5 w-1/3" />
              </View>
            </View>

            <View className="mt-4 flex-row items-center gap-2 rounded-2xl border border-white/[0.05] bg-abyss/60 px-3 py-3">
              <View className="h-7 w-7 rounded-full bg-white/[0.06]" />
              <View className="flex-1 flex-row items-center gap-1.5">
                {Array.from({ length: 7 }).map((__, dash) => (
                  <View
                    key={dash}
                    className="h-[2px] flex-1 rounded-full bg-white/[0.07]"
                  />
                ))}
              </View>
              <View className="h-7 w-7 rounded-full bg-white/[0.06]" />
            </View>

            {!compact ? (
              <View className="mt-4 flex-row items-center justify-between">
                <SkeletonLine className="h-2.5 w-24" />
                <SkeletonLine className="h-2.5 w-16" />
              </View>
            ) : null}
          </View>

          <View className="absolute -left-2.5 top-[52%] h-5 w-5 rounded-full bg-abyss" />
          <View className="absolute -right-2.5 top-[52%] h-5 w-5 rounded-full bg-abyss" />

          <Animated.View
            pointerEvents="none"
            style={[StyleSheet.absoluteFillObject, shimmerStyle]}
          >
            <LinearGradient
              colors={[
                'rgba(0, 229, 255, 0)',
                'rgba(0, 229, 255, 0.10)',
                'rgba(56, 189, 248, 0.03)',
                'rgba(0, 229, 255, 0)',
              ]}
              locations={[0, 0.45, 0.62, 1]}
              start={{ x: 0, y: 0 }}
              end={{ x: 1, y: 1 }}
              style={StyleSheet.absoluteFill}
            />
          </Animated.View>
        </View>
      ))}
    </View>
  );
}
