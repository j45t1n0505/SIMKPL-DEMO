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
        tabBarActiveTintColor: '#22D3EE',
        tabBarInactiveTintColor: '#64748B',
        tabBarStyle: {
          backgroundColor: '#0B1120',
          borderTopColor: 'rgba(255,255,255,0.06)',
          borderTopWidth: 1,
          paddingTop: 6,
        },
        tabBarLabelStyle: {
          fontSize: 10,
          fontWeight: '600',
          letterSpacing: 0.2,
        },
        tabBarItemStyle: {
          paddingBottom: 4,
        },
        tabBarHideOnKeyboard: true,
      }}
    >
      <Tabs.Screen
        name="index"
        options={{
          title: 'Dashboard',
          tabBarIcon: ({ color }) => (
            <LayoutDashboard size={21} color={color} />
          ),
        }}
      />
      <Tabs.Screen
        name="movements"
        options={{
          title: 'Pergerakan',
          tabBarIcon: ({ color }) => <Ship size={21} color={color} />,
        }}
      />
      <Tabs.Screen
        name="vessels"
        options={{
          title: 'Data Maritim',
          tabBarLabel: 'Data',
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
