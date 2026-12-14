import { useState } from 'react';
import {
  Platform,
  Pressable,
  Text,
  View,
} from 'react-native';
import DateTimePicker, {
  type DateTimePickerEvent,
} from '@react-native-community/datetimepicker';
import { CalendarDays, Clock3, X } from 'lucide-react-native';

import { BottomSheet } from '@/components/ui/BottomSheet';
import { Button } from '@/components/ui/Button';
import { cn } from '@/lib/cn';
import { formatDate, formatDateTime } from '@/lib/format';

interface DateTimeFieldProps {
  label?: string;
  value: string | null | undefined;
  onChange: (value: string | null) => void;
  mode?: 'datetime' | 'date';
  placeholder?: string;
  error?: string | null;
  hint?: string;
  minimumDate?: Date;
  maximumDate?: Date;
  disabled?: boolean;
  allowClear?: boolean;
}

function pad(value: number): string {
  return String(value).padStart(2, '0');
}

function parseValue(value: string | null | undefined): Date {
  if (!value) {
    return new Date();
  }

  if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    const [year, month, day] = value.split('-').map(Number);

    return new Date(year, month - 1, day, 0, 0, 0, 0);
  }

  const parsed = new Date(value);

  return Number.isNaN(parsed.getTime()) ? new Date() : parsed;
}

function formatDateOnly(date: Date): string {
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

export function DateTimeField({
  label,
  value,
  onChange,
  mode = 'datetime',
  placeholder = 'Pilih tanggal & waktu',
  error,
  hint,
  minimumDate,
  maximumDate,
  disabled = false,
  allowClear = true,
}: DateTimeFieldProps) {
  const [open, setOpen] = useState(false);
  const [androidOpen, setAndroidOpen] = useState(false);
  const [androidPhase, setAndroidPhase] = useState<'date' | 'time'>('date');
  const [draft, setDraft] = useState<Date>(() => parseValue(value));

  const openPicker = () => {
    if (disabled) {
      return;
    }

    setDraft(parseValue(value));

    if (Platform.OS === 'android') {
      setAndroidPhase('date');
      setAndroidOpen(true);
      return;
    }

    setOpen(true);
  };

  const close = () => setOpen(false);

  const emitDateOnly = (date: Date) => {
    onChange(formatDateOnly(date));
    close();
  };

  const emitDateTime = (date: Date) => {
    onChange(date.toISOString());
    close();
  };

  const handleAndroidChange = (
    event: DateTimePickerEvent,
    selected?: Date,
  ) => {
    setAndroidOpen(false);

    if (event.type === 'dismissed' || !selected) {
      return;
    }

    if (mode === 'date') {
      onChange(formatDateOnly(selected));
      return;
    }

    if (androidPhase === 'date') {
      const next = new Date(draft);
      next.setFullYear(
        selected.getFullYear(),
        selected.getMonth(),
        selected.getDate(),
      );
      setDraft(next);
      setTimeout(() => {
        setAndroidPhase('time');
        setAndroidOpen(true);
      }, 160);
      return;
    }

    const next = new Date(draft);
    next.setHours(selected.getHours(), selected.getMinutes(), 0, 0);
    onChange(next.toISOString());
  };

  const displayValue = value
    ? mode === 'date'
      ? formatDate(value)
      : formatDateTime(value)
    : null;

  const Icon = mode === 'date' ? CalendarDays : Clock3;

  return (
    <View className="gap-2">
      {label ? (
        <Text className="text-xs font-semibold uppercase tracking-wider text-slate-400">
          {label}
        </Text>
      ) : null}

      <Pressable
        accessibilityRole="button"
        disabled={disabled}
        onPress={openPicker}
        className={cn(
          'flex-row items-center gap-3 rounded-2xl border bg-navy-900/80 px-4 py-3.5',
          error ? 'border-rose-400/60' : 'border-white/10',
          disabled && 'opacity-50',
        )}
      >
        <Icon size={18} color="#64748B" />

        <Text
          className={cn(
            'flex-1 text-base',
            displayValue ? 'text-slate-100' : 'text-slate-500',
          )}
        >
          {displayValue ?? placeholder}
        </Text>

        {allowClear && value && !disabled ? (
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Kosongkan tanggal"
            onPress={() => onChange(null)}
            hitSlop={8}
            className="h-7 w-7 items-center justify-center rounded-full bg-white/[0.06]"
          >
            <X size={14} color="#94A3B8" />
          </Pressable>
        ) : null}
      </Pressable>

      {error ? (
        <Text className="text-xs font-medium text-rose-300">{error}</Text>
      ) : hint ? (
        <Text className="text-xs leading-5 text-slate-500">{hint}</Text>
      ) : null}

      {androidOpen ? (
        <DateTimePicker
          value={draft}
          mode={androidPhase}
          display="default"
          is24Hour
          onChange={handleAndroidChange}
          {...(androidPhase === 'date'
            ? { minimumDate, maximumDate }
            : {})}
        />
      ) : null}

      <BottomSheet
        visible={open}
        onClose={close}
        title={label ?? (mode === 'date' ? 'Pilih Tanggal' : 'Pilih Tanggal & Waktu')}
        subtitle="Waktu Indonesia Barat (WIB)"
        footer={
          <View className="flex-row items-center gap-2 px-5 pt-2">
            <Button
              title="Batal"
              variant="secondary"
              size="sm"
              onPress={close}
              className="flex-1"
            />
            {allowClear && value ? (
              <Button
                title="Kosongkan"
                variant="ghost"
                size="sm"
                onPress={() => {
                  onChange(null);
                  close();
                }}
              />
            ) : null}
            <Button
              title="Simpan"
              size="sm"
              onPress={() => {
                if (mode === 'date') {
                  emitDateOnly(draft);
                } else {
                  emitDateTime(draft);
                }
              }}
              className="flex-1"
            />
          </View>
        }
      >
        <View className="items-center px-3 py-2">
          <DateTimePicker
            value={draft}
            mode={mode === 'date' ? 'date' : 'datetime'}
            display="spinner"
            themeVariant="dark"
            minimumDate={minimumDate}
            maximumDate={maximumDate}
            onChange={(_event, selected) => {
              if (selected) {
                setDraft(selected);
              }
            }}
          />
        </View>
      </BottomSheet>
    </View>
  );
}
