import { useState, type ReactNode } from 'react';
import {
  Text,
  TextInput,
  View,
  type TextInputProps,
} from 'react-native';

import { cn } from '@/lib/cn';

interface TextFieldProps extends TextInputProps {
  label?: string;
  error?: string | null;
  hint?: string;
  icon?: ReactNode;
  rightAccessory?: ReactNode;
  containerClassName?: string;
}

export function TextField({
  label,
  error,
  hint,
  icon,
  rightAccessory,
  containerClassName,
  className,
  multiline,
  onFocus,
  onBlur,
  ...props
}: TextFieldProps) {
  const [focused, setFocused] = useState(false);

  return (
    <View className={cn('gap-2', containerClassName)}>
      {label ? (
        <Text className="text-xs font-semibold uppercase tracking-wider text-slate-400">
          {label}
        </Text>
      ) : null}

      <View
        className={cn(
          'flex-row items-center gap-3 rounded-2xl border bg-navy-900/80 px-4',
          focused ? 'border-cyan-400/60' : 'border-white/10',
          error ? 'border-rose-400/60' : '',
          multiline ? 'items-start py-1' : '',
        )}
      >
        {icon ? <View className="pt-0.5">{icon}</View> : null}

        <TextInput
          {...props}
          multiline={multiline}
          onFocus={(event) => {
            setFocused(true);
            onFocus?.(event);
          }}
          onBlur={(event) => {
            setFocused(false);
            onBlur?.(event);
          }}
          placeholderTextColor="#64748B"
          selectionColor="#22D3EE"
          className={cn(
            'flex-1 py-3.5 text-base text-slate-100',
            multiline && 'min-h-[96px] py-3',
            className,
          )}
          style={multiline ? { textAlignVertical: 'top' } : undefined}
        />

        {rightAccessory}
      </View>

      {error ? (
        <Text className="text-xs font-medium text-rose-300">{error}</Text>
      ) : hint ? (
        <Text className="text-xs leading-5 text-slate-500">{hint}</Text>
      ) : null}
    </View>
  );
}
