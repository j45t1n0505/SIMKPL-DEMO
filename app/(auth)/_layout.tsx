import { Redirect, Stack } from 'expo-router';

import { ScreenLoader } from '@/components/ui/StateViews';
import { useAuth } from '@/context/AuthContext';

export default function AuthLayout() {
  const { status } = useAuth();

  if (status === 'loading') {
    return <ScreenLoader label="Memeriksa sesi..." />;
  }

  if (status === 'authenticated') {
    return <Redirect href="/(tabs)" />;
  }

  return <Stack screenOptions={{ headerShown: false, animation: 'fade' }} />;
}
