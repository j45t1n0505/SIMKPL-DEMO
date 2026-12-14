import type { ReactNode } from 'react';
import { useEffect, useRef } from 'react';
import {
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { BlurView } from 'expo-blur';
import { Gesture, GestureDetector } from 'react-native-gesture-handler';
import Animated, {
  runOnJS,
  useAnimatedStyle,
  useSharedValue,
  withSpring,
  withTiming,
} from 'react-native-reanimated';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { X } from 'lucide-react-native';

import { MOTION } from '@/lib/motionKit';
import { hapticLight } from '@/lib/motion';

interface GlassBottomSheetProps {
  visible: boolean;
  onClose: () => void;
  title?: string;
  subtitle?: string;
  children: ReactNode;
  footer?: ReactNode;
  maxHeightRatio?: number;
  avoidKeyboard?: boolean;
}

/**
 * Bottom sheet kaca yang dapat ditarik ke bawah. Blur asli dipakai pada
 * Android melalui `dimezisBlurView`, dengan lapisan hull gelap agar teks
 * tetap terbaca di atas peta dan grafik radar.
 */
export function GlassBottomSheet({
  visible,
  onClose,
  title,
  subtitle,
  children,
  footer,
  maxHeightRatio = 0.9,
  avoidKeyboard = false,
}: GlassBottomSheetProps) {
  const insets = useSafeAreaInsets();
  const translateY = useSharedValue(640);
  const backdrop = useSharedValue(0);
  const dragging = useSharedValue(0);
  const closing = useRef(false);

  useEffect(() => {
    if (visible) {
      closing.current = false;
      translateY.value = 640;
      translateY.value = withSpring(0, MOTION.spring.sheet);
      backdrop.value = withTiming(1, { duration: MOTION.timing.fast });
    } else {
      backdrop.value = withTiming(0, { duration: 120 });
    }
  }, [backdrop, translateY, visible]);

  const requestClose = () => {
    if (closing.current) {
      return;
    }

    closing.current = true;
    hapticLight();
    backdrop.value = withTiming(0, { duration: 180 });
    translateY.value = withTiming(640, { duration: 240 }, (finished) => {
      if (finished) {
        runOnJS(onClose)();
      }
    });
  };

  const pan = Gesture.Pan()
    .activeOffsetY(4)
    .onBegin(() => {
      dragging.value = 0;
    })
    .onUpdate((event) => {
      if (event.translationY > 0) {
        translateY.value = event.translationY;
        backdrop.value = 1 - Math.min(0.55, event.translationY / 620);
      }
    })
    .onEnd((event) => {
      if (event.translationY > 130 || event.velocityY > 900) {
        closing.current = true;
        translateY.value = withTiming(640, { duration: 220 }, (finished) => {
          if (finished) {
            runOnJS(onClose)();
          }
        });
        backdrop.value = withTiming(0, { duration: 180 });
        return;
      }

      translateY.value = withSpring(0, MOTION.spring.sheet);
      backdrop.value = withTiming(1, { duration: MOTION.timing.fast });
    });

  const backdropStyle = useAnimatedStyle(() => ({
    opacity: backdrop.value,
  }));

  const sheetStyle = useAnimatedStyle(() => ({
    transform: [{ translateY: translateY.value }],
  }));

  const sheet = (
    <Animated.View
      style={[
        sheetStyle,
        {
          maxHeight: `${Math.round(maxHeightRatio * 100)}%`,
          paddingBottom: Math.max(insets.bottom, 14),
        },
      ]}
      className="overflow-hidden rounded-t-[32px] border-t border-radar/25"
    >
      <BlurView
        tint="dark"
        intensity={45}
        experimentalBlurMethod="dimezisBlurView"
        style={StyleSheet.absoluteFill}
      />
      <View style={StyleSheet.absoluteFill} className="bg-hull/90" />
      <View
        pointerEvents="none"
        style={[StyleSheet.absoluteFill, { backgroundColor: 'rgba(0, 229, 255, 0.025)' }]}
      />

      <GestureDetector gesture={pan}>
        <View>
          <View className="items-center pb-1 pt-3">
            <View className="h-1 w-11 rounded-full bg-radar/40" />
          </View>

          {title || subtitle ? (
            <View className="flex-row items-start justify-between gap-4 px-5 pb-3 pt-3">
              <View className="flex-1 gap-1">
                {title ? (
                  <Text className="text-lg font-semibold text-white">{title}</Text>
                ) : null}
                {subtitle ? (
                  <Text className="text-xs leading-5 text-mist">{subtitle}</Text>
                ) : null}
              </View>

              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Tutup panel"
                onPress={requestClose}
                className="h-9 w-9 items-center justify-center rounded-full border border-white/10 bg-white/[0.05]"
              >
                <X size={18} color="#8BA6C9" />
              </Pressable>
            </View>
          ) : (
            <View className="h-3" />
          )}
        </View>
      </GestureDetector>

      <View>{children}</View>
      {footer}
    </Animated.View>
  );

  return (
    <Modal
      visible={visible}
      transparent
      animationType="none"
      statusBarTranslucent
      onRequestClose={requestClose}
    >
      <View className="flex-1 justify-end">
        <Animated.View
          style={[StyleSheet.absoluteFill, backdropStyle]}
          className="bg-black/70"
        >
          <Pressable
            className="flex-1"
            accessibilityLabel="Tutup panel filter"
            onPress={requestClose}
          />
        </Animated.View>

        {avoidKeyboard ? (
          <KeyboardAvoidingView
            behavior={Platform.OS === 'ios' ? 'padding' : undefined}
          >
            {sheet}
          </KeyboardAvoidingView>
        ) : (
          sheet
        )}
      </View>
    </Modal>
  );
}
