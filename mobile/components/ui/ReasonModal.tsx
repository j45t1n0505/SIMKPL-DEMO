import { useEffect, useState } from 'react';
import { Text, View } from 'react-native';

import { BottomSheet } from '@/components/ui/BottomSheet';
import { Button } from '@/components/ui/Button';
import { TextField } from '@/components/ui/TextField';

interface ReasonModalProps {
  visible: boolean;
  title: string;
  description?: string;
  placeholder?: string;
  confirmLabel?: string;
  destructive?: boolean;
  required?: boolean;
  loading?: boolean;
  onClose: () => void;
  onSubmit: (reason: string) => void;
}

export function ReasonModal({
  visible,
  title,
  description,
  placeholder = 'Tuliskan alasan di sini...',
  confirmLabel = 'Kirim',
  destructive = false,
  required = true,
  loading = false,
  onClose,
  onSubmit,
}: ReasonModalProps) {
  const [reason, setReason] = useState('');

  useEffect(() => {
    if (visible) {
      setReason('');
    }
  }, [visible]);

  const disabled = loading || (required && reason.trim().length === 0);

  return (
    <BottomSheet
      visible={visible}
      onClose={onClose}
      title={title}
      subtitle={description}
      avoidKeyboard
      footer={
        <View className="flex-row gap-2 px-5 pt-3">
          <Button
            title="Batal"
            variant="secondary"
            onPress={onClose}
            className="flex-1"
          />
          <Button
            title={confirmLabel}
            variant={destructive ? 'danger' : 'primary'}
            loading={loading}
            disabled={disabled}
            onPress={() => onSubmit(reason.trim())}
            className="flex-1"
          />
        </View>
      }
    >
      <View className="px-5 pb-1 pt-1">
        <TextField
          label={required ? 'Alasan (wajib)' : 'Catatan (opsional)'}
          value={reason}
          onChangeText={setReason}
          placeholder={placeholder}
          multiline
          autoFocus
          maxLength={1000}
          hint={`${reason.length}/1000 karakter`}
        />
      </View>
    </BottomSheet>
  );
}
