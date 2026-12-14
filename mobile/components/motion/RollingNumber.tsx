import { useEffect, useState } from 'react';
import type { StyleProp, TextProps, TextStyle } from 'react-native';
import { Text } from 'react-native';
import {
  Easing,
  runOnJS,
  useAnimatedReaction,
  useSharedValue,
  withTiming,
} from 'react-native-reanimated';

import { MOTION } from '@/lib/motionKit';

interface RollingNumberProps extends Omit<TextProps, 'style'> {
  value: number;
  precision?: number;
  duration?: number;
  prefix?: string;
  suffix?: string;
  locale?: string;
  format?: (value: number) => string;
  style?: StyleProp<TextStyle>;
}

function defaultFormat(value: number, precision: number, locale: string): string {
  if (!Number.isFinite(value)) {
    return '0';
  }

  return new Intl.NumberFormat(locale, {
    minimumFractionDigits: precision,
    maximumFractionDigits: precision,
  }).format(value);
}

/**
 * Angka maritim yang bergulir halus saat data pertama dimuat atau di-refresh.
 * Semua digit memakai tabular-nums agar lebar tidak bergetar.
 */
export function RollingNumber({
  value,
  precision = 0,
  duration = MOTION.timing.slow,
  prefix = '',
  suffix = '',
  locale = 'id-ID',
  format,
  style,
  ...rest
}: RollingNumberProps) {
  const safeValue = Number.isFinite(value) ? value : 0;
  const [display, setDisplay] = useState(safeValue);
  const animated = useSharedValue(0);
  const factor = 10 ** precision;

  useEffect(() => {
    animated.value = withTiming(safeValue, {
      duration,
      easing: Easing.out(Easing.cubic),
    });
  }, [animated, duration, safeValue]);

  useAnimatedReaction(
    () => Math.round(animated.value * factor) / factor,
    (current, previous) => {
      if (previous === null || current !== previous) {
        runOnJS(setDisplay)(current);
      }
    },
    [factor],
  );

  const label = format
    ? format(display)
    : defaultFormat(display, precision, locale);

  return (
    <Text
      accessibilityLabel={`${prefix}${format ? format(safeValue) : defaultFormat(safeValue, precision, locale)}${suffix}`}
      style={[{ fontVariant: ['tabular-nums'] }, style]}
      {...rest}
    >
      {prefix}
      {label}
      {suffix}
    </Text>
  );
}
