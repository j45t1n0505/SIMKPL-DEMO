import { router } from 'expo-router';
import { Compass } from 'lucide-react-native';
import { Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { Button } from '@/components/ui/Button';

export default function NotFoundScreen() {
  return (
    <SafeAreaView className="flex-1 bg-navy-950">
      <View className="flex-1 items-center justify-center gap-5 px-8">
        <View className="h-20 w-20 items-center justify-center rounded-3xl border border-cyan-400/20 bg-cyan-500/10">
          <Compass size={34} color="#22D3EE" />
        </View>
        <View className="items-center gap-2">
          <Text className="text-2xl font-bold text-white">Halaman Tidak Ditemukan</Text>
          <Text className="max-w-[300px] text-center text-sm leading-6 text-slate-400">
            Jalur yang Anda tuju tidak tersedia di SIMKPL Maritime. Kembali ke dashboard untuk melanjutkan.
          </Text>
        </View>
        <Button title="Kembali ke Dashboard" onPress={() => router.replace('/(tabs)')} />
      </View>
    </SafeAreaView>
  );
}
