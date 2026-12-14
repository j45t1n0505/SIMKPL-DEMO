import { useMemo, useState } from 'react';
import {
  FlatList,
  Pressable,
  Text,
  TextInput,
  View,
} from 'react-native';
import { Check, ChevronDown, Search, X } from 'lucide-react-native';

import { BottomSheet } from '@/components/ui/BottomSheet';
import { cn } from '@/lib/cn';

export interface SelectOptionItem {
  value: string | number;
  label: string;
  description?: string;
  badge?: string;
}

interface SelectFieldProps {
  label?: string;
  value: string | number | null | undefined;
  options: SelectOptionItem[];
  onChange: (value: string | number | null) => void;
  placeholder?: string;
  error?: string | null;
  hint?: string;
  required?: boolean;
  disabled?: boolean;
  allowClear?: boolean;
  searchable?: boolean;
  sheetTitle?: string;
}

export function SelectField({
  label,
  value,
  options,
  onChange,
  placeholder = 'Pilih salah satu',
  error,
  hint,
  required = false,
  disabled = false,
  allowClear = true,
  searchable = true,
  sheetTitle,
}: SelectFieldProps) {
  const [visible, setVisible] = useState(false);
  const [query, setQuery] = useState('');

  const selected = useMemo(
    () => options.find((option) => String(option.value) === String(value)),
    [options, value],
  );

  const filtered = useMemo(() => {
    const term = query.trim().toLowerCase();

    if (!term) {
      return options;
    }

    return options.filter((option) =>
      `${option.label} ${option.description ?? ''}`.toLowerCase().includes(term),
    );
  }, [options, query]);

  const close = () => {
    setVisible(false);
    setQuery('');
  };

  const select = (next: string | number | null) => {
    onChange(next);
    close();
  };

  return (
    <View className="gap-2">
      {label ? (
        <View className="flex-row items-center gap-1">
          <Text className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            {label}
          </Text>
          {required ? <Text className="text-xs text-cyan-300">*</Text> : null}
        </View>
      ) : null}

      <Pressable
        accessibilityRole="button"
        disabled={disabled}
        onPress={() => setVisible(true)}
        className={cn(
          'flex-row items-center gap-3 rounded-2xl border bg-navy-900/80 px-4 py-3.5',
          error ? 'border-rose-400/60' : 'border-white/10',
          disabled && 'opacity-50',
        )}
      >
        <View className="flex-1">
          <Text
            numberOfLines={1}
            className={cn(
              'text-base',
              selected ? 'text-slate-100' : 'text-slate-500',
            )}
          >
            {selected?.label ?? placeholder}
          </Text>
          {selected?.description ? (
            <Text numberOfLines={1} className="mt-0.5 text-xs text-slate-500">
              {selected.description}
            </Text>
          ) : null}
        </View>

        {allowClear && selected && !disabled ? (
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Kosongkan pilihan"
            onPress={() => onChange(null)}
            hitSlop={8}
            className="h-7 w-7 items-center justify-center rounded-full bg-white/[0.06]"
          >
            <X size={14} color="#94A3B8" />
          </Pressable>
        ) : null}

        <ChevronDown size={18} color="#64748B" />
      </Pressable>

      {error ? (
        <Text className="text-xs font-medium text-rose-300">{error}</Text>
      ) : hint ? (
        <Text className="text-xs leading-5 text-slate-500">{hint}</Text>
      ) : null}

      <BottomSheet
        visible={visible}
        onClose={close}
        title={sheetTitle ?? label ?? 'Pilih Data'}
        subtitle={filtered.length > 0 ? `${filtered.length} pilihan tersedia` : undefined}
        avoidKeyboard
      >
        {searchable ? (
          <View className="mx-5 mb-3 flex-row items-center gap-2 rounded-2xl border border-white/10 bg-navy-950/70 px-3.5">
            <Search size={16} color="#64748B" />
            <TextInput
              value={query}
              onChangeText={setQuery}
              placeholder="Cari pilihan..."
              placeholderTextColor="#64748B"
              selectionColor="#22D3EE"
              autoCapitalize="none"
              className="flex-1 py-3 text-sm text-slate-100"
            />
            {query.length > 0 ? (
              <Pressable onPress={() => setQuery('')} hitSlop={8}>
                <X size={15} color="#94A3B8" />
              </Pressable>
            ) : null}
          </View>
        ) : null}

        <FlatList
          data={filtered}
          keyExtractor={(item) => String(item.value)}
          keyboardShouldPersistTaps="handled"
          style={{ maxHeight: 380 }}
          contentContainerStyle={{ paddingHorizontal: 20, paddingBottom: 8 }}
          ListEmptyComponent={
            <View className="items-center gap-2 py-10">
              <Search size={22} color="#475569" />
              <Text className="text-sm text-slate-400">Tidak ada pilihan yang cocok.</Text>
            </View>
          }
          renderItem={({ item }) => {
            const active = String(item.value) === String(value);

            return (
              <Pressable
                onPress={() => select(item.value)}
                className={cn(
                  'mb-2 flex-row items-center gap-3 rounded-2xl border px-4 py-3.5',
                  active
                    ? 'border-cyan-400/40 bg-cyan-500/10'
                    : 'border-white/[0.06] bg-white/[0.025]',
                )}
              >
                <View className="flex-1">
                  <Text
                    className={cn(
                      'text-sm font-medium',
                      active ? 'text-cyan-200' : 'text-slate-100',
                    )}
                  >
                    {item.label}
                  </Text>
                  {item.description ? (
                    <Text className="mt-0.5 text-xs leading-5 text-slate-500">
                      {item.description}
                    </Text>
                  ) : null}
                </View>

                {item.badge ? (
                  <View className="rounded-full border border-white/10 bg-white/[0.05] px-2 py-1">
                    <Text className="text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                      {item.badge}
                    </Text>
                  </View>
                ) : null}

                {active ? <Check size={18} color="#22D3EE" /> : null}
              </Pressable>
            );
          }}
        />

        {allowClear && selected ? (
          <View className="px-5 pt-1">
            <Pressable
              onPress={() => select(null)}
              className="items-center rounded-2xl border border-white/10 bg-white/[0.03] py-3"
            >
              <Text className="text-xs font-semibold uppercase tracking-wider text-slate-400">
                Kosongkan pilihan
              </Text>
            </Pressable>
          </View>
        ) : null}
      </BottomSheet>
    </View>
  );
}
