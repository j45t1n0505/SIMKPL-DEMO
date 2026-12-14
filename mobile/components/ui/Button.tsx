import type { ReactNode } from 'react';
import {
  ActivityIndicator,
  Pressable,
  Text,
  type StyleProp,
  type ViewStyle,
} from 'react-native';

import { cn } from '@/lib/cn';

type ButtonVariant = 'primary' | 'secondary' | 'ghost' | 'danger' | 'success' | 'warning';
type ButtonSize = 'sm' | 'md' | 'lg';

interface ButtonProps {
  title?: string;
  onPress?: () => void;
  variant?: ButtonVariant;
  size?: ButtonSize;
  icon?: ReactNode;
  loading?: boolean;
  disabled?: boolean;
  fullWidth?: boolean;
  className?: string;
  textClassName?: string;
  style?: StyleProp<ViewStyle>;
  accessibilityLabel?: string;
}

const VARIANTS: Record<
  ButtonVariant,
  { container: string; text: string; spinner: string }
> = {
  primary: {
    container: 'border-cyan-300/40 bg-cyan-400',
    text: 'text-navy-950',
    spinner: '#06101F',
  },
  secondary: {
    container: 'border-white/10 bg-white/[0.06]',
    text: 'text-slate-100',
    spinner: '#E2E8F0',
  },
  ghost: {
    container: 'border-transparent bg-transparent',
    text: 'text-cyan-300',
    spinner: '#22D3EE',
  },
  danger: {
    container: 'border-rose-400/30 bg-rose-500/15',
    text: 'text-rose-200',
    spinner: '#FDA4AF',
  },
  success: {
    container: 'border-emerald-400/30 bg-emerald-500/15',
    text: 'text-emerald-200',
    spinner: '#6EE7B7',
  },
  warning: {
    container: 'border-amber-400/30 bg-amber-500/15',
    text: 'text-amber-200',
    spinner: '#FCD34D',
  },
};

const SIZES: Record<ButtonSize, { container: string; text: string }> = {
  sm: {
    container: 'px-3 py-2 rounded-xl gap-1.5',
    text: 'text-xs',
  },
  md: {
    container: 'px-4 py-3 rounded-2xl gap-2',
    text: 'text-sm',
  },
  lg: {
    container: 'px-5 py-4 rounded-2xl gap-2.5',
    text: 'text-base',
  },
};

export function Button({
  title,
  onPress,
  variant = 'primary',
  size = 'md',
  icon,
  loading = false,
  disabled = false,
  fullWidth = false,
  className,
  textClassName,
  style,
  accessibilityLabel,
}: ButtonProps) {
  const colors = VARIANTS[variant];
  const sizing = SIZES[size];
  const inactive = disabled || loading;

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel ?? title}
      disabled={inactive}
      onPress={onPress}
      className={cn(
        'flex-row items-center justify-center border',
        colors.container,
        sizing.container,
        fullWidth && 'w-full',
        className,
      )}
      style={({ pressed }) => [
        {
          opacity: inactive ? 0.55 : pressed ? 0.82 : 1,
          transform: [{ scale: pressed && !inactive ? 0.985 : 1 }],
        },
        style,
      ]}
    >
      {loading ? (
        <ActivityIndicator size="small" color={colors.spinner} />
      ) : (
        icon
      )}
      {title ? (
        <Text className={cn('font-semibold tracking-wide', colors.text, sizing.text, textClassName)}>
          {title}
        </Text>
      ) : null}
    </Pressable>
  );
}
