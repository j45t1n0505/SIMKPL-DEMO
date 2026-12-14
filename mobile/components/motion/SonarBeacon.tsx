import { useEffect } from 'react';
import { View } from 'react-native';
import Animated, {
  Easing,
  useAnimatedStyle,
  useSharedValue,
  withRepeat,
  withTiming,
} from 'react-native-reanimated';

import { cn } from '@/lib/cn';
import { MARITIME } from '@/lib/vtsVisuals';
import { MOTION } from '@/lib/motionKit';

interface SonarBeaconProps {
  size?: number;
  color?: string;
  active?: boolean;
  className?: string;
}

/**
 * Titik sonar kecil dengan denyut melingkar — penanda "live" pada
 * header, badge status, dan kartu kapal aktif.
 */
export function SonarBeacon({
  size = 10,
  color = MARITIME.radar,
  active = true,
  className,
}: SonarBeaconProps) {
  const pulse = useSharedValue(0);

  useEffect(() => {
    if (!active) {
      pulse.value = 0;
      return;
    }

    pulse.value = withRepeat(
      withTiming(1, { duration: 1800, easing: Easing.out(Easing.quad) }),
      -1,
      false,
    );
  }, [active, pulse]);

  const firstRing = useAnimatedStyle(() => ({
    opacity: active ? 0.55 * (1 - pulse.value) : 0,
    transform: [{ scale: 0.5 + pulse.value * 1.5 }],
  }));

  const secondRing = useAnimatedStyle(() => {
    const shifted = (pulse.value + 0.5) % 1;
    return {
      opacity: active ? 0.4 * (1 - shifted) : 0,
      transform: [{ scale: 0.5 + shifted * 1.5 }],
    };
  });

  const ringSize = size * 1.9;

  return (
    <View
      className={cn('items-center justify-center', className)}
      style={{ width: size * 2.6, height: size * 2.6 }}
      pointerEvents="none"
    >
      <Animated.View
        style={[
          {
            position: 'absolute',
            width: ringSize,
            height: ringSize,
            borderRadius: ringSize / 2,
            borderWidth: 1,
            borderColor: color,
          },
          firstRing,
        ]}
      />
      <Animated.View
        style={[
          {
            position: 'absolute',
            width: ringSize,
            height: ringSize,
            borderRadius: ringSize / 2,
            borderWidth: 1,
            borderColor: color,
          },
          secondRing,
        ]}
      />
      <View
        style={{
          width: size,
          height: size,
          borderRadius: size / 2,
          backgroundColor: color,
          shadowColor: color,
          shadowOpacity: 0.9,
          shadowRadius: 8,
          shadowOffset: { width: 0, height: 0 },
        }}
      />
    </View>
  );
}
