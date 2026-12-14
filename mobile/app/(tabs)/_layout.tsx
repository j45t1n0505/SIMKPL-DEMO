import { Redirect, Tabs } from 'expo-router';
import { LayoutDashboard, Ship, User, Waves } from 'lucide-react-native';

import { ScreenLoader } from '@/components/ui/StateViews';
import { useAuth } from '@/context/AuthContext';

export default function TabsLayout() {
  const { status } = useAuth();

  if (status === 'loading') {
    return <ScreenLoader label="Menyiapkan dashboard..." />;
  }

  if (status === 'unauthenticated') {
    return <Redirect href="/(auth)/login" />;
  }

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: '#00E5FF',
        tabBarInactiveTintColor: '#4C6584',
        tabBarStyle: {
          backgroundColor: '#07101F',
          borderTopColor: 'rgba(56, 189, 248, 0.16)',
          borderTopWidth: 1,
          paddingTop: 6,
          height: 64,
        },
        tabBarLabelStyle: {
          fontSize: 9,
          fontWeight: '700',
          letterSpacing: 0.4,
        },
        tabBarItemStyle: {
          paddingBottom: 6,
        },
        tabBarHideOnKeyboard: true,
      }}
    >
      <Tabs.Screen
        name="index"
        options={{
          title: 'Radar',
          tabBarIcon: ({ color }) => (
            <LayoutDashboard size={21} color={color} />
          ),
        }}
      />
      <Tabs.Screen
        name="movements"
        options={{
          title: 'Manifest',
          tabBarIcon: ({ color }) => <Ship size={21} color={color} />,
        }}
      />
      <Tabs.Screen
        name="vessels"
        options={{
          title: 'Data',
          tabBarIcon: ({ color }) => <Waves size={21} color={color} />,
        }}
      />
      <Tabs.Screen
        name="profile"
        options={{
          title: 'Profil',
          tabBarIcon: ({ color }) => <User size={21} color={color} />,
        }}
      />
    </Tabs>
  );
}
