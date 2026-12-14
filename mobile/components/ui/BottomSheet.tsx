import type { ReactNode } from 'react';
import {
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  Text,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { X } from 'lucide-react-native';

interface BottomSheetProps {
  visible: boolean;
  onClose: () => void;
  title?: string;
  subtitle?: string;
  children: ReactNode;
  footer?: ReactNode;
  avoidKeyboard?: boolean;
}

export function BottomSheet({
  visible,
  onClose,
  title,
  subtitle,
  children,
  footer,
  avoidKeyboard = false,
}: BottomSheetProps) {
  const insets = useSafeAreaInsets();

  const sheet = (
    <View
      className="max-h-[92%] rounded-t-[28px] border-t border-white/10 bg-navy-900"
      style={{ paddingBottom: Math.max(insets.bottom, 14) }}
    >
      <View className="items-center pb-1 pt-3">
        <View className="h-1 w-10 rounded-full bg-white/15" />
      </View>

      {title || subtitle ? (
        <View className="flex-row items-start justify-between gap-4 px-5 pb-4 pt-3">
          <View className="flex-1 gap-1">
            {title ? (
              <Text className="text-lg font-semibold text-white">{title}</Text>
            ) : null}
            {subtitle ? (
              <Text className="text-xs leading-5 text-slate-400">{subtitle}</Text>
            ) : null}
          </View>

          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Tutup"
            onPress={onClose}
            className="h-9 w-9 items-center justify-center rounded-full border border-white/10 bg-white/[0.04]"
          >
            <X size={18} color="#94A3B8" />
          </Pressable>
        </View>
      ) : null}

      {children}
      {footer}
    </View>
  );

  return (
    <Modal
      visible={visible}
      transparent
      animationType="slide"
      statusBarTranslucent
      onRequestClose={onClose}
    >
      <View className="flex-1 justify-end bg-black/70">
        <Pressable
          className="flex-1"
          accessibilityLabel="Tutup panel"
          onPress={onClose}
        />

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
