import { useEffect, useRef, useState } from 'react';
import { Pressable, ScrollView, Text, View } from 'react-native';
import Animated, {
  useAnimatedStyle,
  useSharedValue,
  withSpring,
} from 'react-native-reanimated';
import {
  Anchor,
  CalendarClock,
  ListFilter,
  Navigation,
  Ship,
  type LucideIcon,
} from 'lucide-react-native';

import { cn } from '@/lib/cn';
import { MOTION } from '@/lib/motionKit';
import { hapticSelection } from '@/lib/motion';
import type { TrafficState } from '@/types/maritime';

export interface FilterPillItem {
  key: TrafficState;
  label: string;
}

interface SlidingFilterPillProps {
  items: FilterPillItem[];
  active: TrafficState;
  onChange: (key: TrafficState) => void;
  className?: string;
}

const ICONS: Record<TrafficState, LucideIcon> = {
  all: ListFilter,
  scheduled: CalendarClock,
  berthed: Anchor,
  ready_departure: Navigation,
  departed: Ship,
};

/**
 * Pil filter dengan sorotan yang meluncur memakai pegas, bukan fade biasa.
 * Lebar dan posisi setiap item diukur agar sorotan menempel presisi.
 */
export function SlidingFilterPill({
  items,
  active,
  onChange,
  className,
}: SlidingFilterPillProps) {
  const scrollRef = useRef<ScrollView>(null);
  const [layouts, setLayouts] = useState<
    Record<string, { x: number; width: number }>
  >({});
  const offset = useSharedValue(0);
  const width = useSharedValue(0);

  useEffect(() => {
    const layout = layouts[active];

    if (!layout) {
      return;
    }

    offset.value = withSpring(layout.x, MOTION.spring.pill);
    width.value = withSpring(layout.width, MOTION.spring.pill);
    scrollRef.current?.scrollTo({
      x: Math.max(0, layout.x - 72),
      animated: true,
    });
  }, [active, layouts, offset, width]);

  const highlightStyle = useAnimatedStyle(() => ({
    opacity: width.value > 0 ? 1 : 0,
    transform: [{ translateX: offset.value }],
    width: width.value,
  }));

  return (
    <View className={cn('overflow-hidden', className)}>
      <ScrollView
        ref={scrollRef}
        horizontal
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={{ paddingHorizontal: 2, position: 'relative' }}
      >
        <Animated.View
          pointerEvents="none"
          style={[
            highlightStyle,
            {
              position: 'absolute',
              top: 0,
              bottom: 0,
              borderRadius: 999,
              backgroundColor: 'rgba(0, 229, 255, 0.14)',
              borderWidth: 1,
              borderColor: 'rgba(0, 229, 255, 0.42)',
            },
          ]}
        />

        {items.map((item) => {
          const Icon = ICONS[item.key] ?? ListFilter;
          const selected = item.key === active;

          return (
            <Pressable
              key={item.key}
              accessibilityRole="button"
              accessibilityState={{ selected }}
              onPress={() => {
                if (!selected) {
                  hapticSelection();
                  onChange(item.key);
                }
              }}
              onLayout={(event) => {
                const { x, width: itemWidth } = event.nativeEvent.layout;

                setLayouts((previous) => {
                  const current = previous[item.key];

                  if (
                    current &&
                    Math.abs(current.x - x) < 0.5 &&
                    Math.abs(current.width - itemWidth) < 0.5
                  ) {
                    return previous;
                  }

                  return {
                    ...previous,
                    [item.key]: { x, width: itemWidth },
                  };
                });
              }}
              className="mx-1 flex-row items-center gap-1.5 rounded-full px-3.5 py-2.5"
            >
              <Icon size={13} color={selected ? '#00E5FF' : '#4C6584'} />
              <Text
                className={cn(
                  'text-[11px] font-semibold',
                  selected ? 'text-radar-soft' : 'text-steel',
                )}
              >
                {item.label}
              </Text>
            </Pressable>
          );
        })}
      </ScrollView>
    </View>
  );
}
