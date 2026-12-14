import * as Haptics from 'expo-haptics';
import { Platform } from 'react-native';
import type { WithSpringConfig } from 'react-native-reanimated';

/**
 * Shared spring presets keep the command-center motion language consistent.
 */
export const SPRING = {
  snappy: { damping: 18, stiffness: 240, mass: 0.7 },
  soft: { damping: 22, stiffness: 150, mass: 0.9 },
  pill: { damping: 20, stiffness: 190, mass: 0.8 },
  sheet: { damping: 26, stiffness: 210, mass: 0.9 },
} satisfies Record<string, WithSpringConfig>;

const canVibrate = Platform.OS === 'ios' || Platform.OS === 'android';

function run(trigger: () => Promise<void>): void {
  if (!canVibrate) {
    return;
  }

  void trigger().catch(() => undefined);
}

export function hapticSelection(): void {
  run(() => Haptics.selectionAsync());
}

export function hapticLight(): void {
  run(() => Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light));
}

export function hapticMedium(): void {
  run(() => Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Medium));
}

export function hapticHeavy(): void {
  run(() => Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Heavy));
}

export function hapticSuccess(): void {
  run(() => Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success));
}

export function hapticWarning(): void {
  run(() => Haptics.notificationAsync(Haptics.NotificationFeedbackType.Warning));
}

export function hapticError(): void {
  run(() => Haptics.notificationAsync(Haptics.NotificationFeedbackType.Error));
}
