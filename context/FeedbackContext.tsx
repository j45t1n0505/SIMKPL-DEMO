import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
  type ReactNode,
} from 'react';
import { Text, View } from 'react-native';
import Animated, { FadeInDown, FadeOutUp } from 'react-native-reanimated';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { CheckCircle2, Info, TriangleAlert, XCircle } from 'lucide-react-native';

import { cn } from '@/lib/cn';

type ToastTone = 'success' | 'error' | 'warning' | 'info';

interface ToastMessage {
  id: number;
  message: string;
  tone: ToastTone;
}

interface FeedbackContextValue {
  showToast: (message: string, tone?: ToastTone) => void;
  hideToast: () => void;
}

const FeedbackContext = createContext<FeedbackContextValue | null>(null);

const TONE_META: Record<
  ToastTone,
  {
    container: string;
    text: string;
    icon: typeof CheckCircle2;
    iconColor: string;
  }
> = {
  success: {
    container: 'bg-emerald-500/12 border-emerald-400/35',
    text: 'text-emerald-100',
    icon: CheckCircle2,
    iconColor: '#34D399',
  },
  error: {
    container: 'bg-rose-500/12 border-rose-400/35',
    text: 'text-rose-100',
    icon: XCircle,
    iconColor: '#FB7185',
  },
  warning: {
    container: 'bg-amber-500/12 border-amber-400/35',
    text: 'text-amber-100',
    icon: TriangleAlert,
    iconColor: '#FBBF24',
  },
  info: {
    container: 'bg-cyan-500/12 border-cyan-400/35',
    text: 'text-cyan-100',
    icon: Info,
    iconColor: '#22D3EE',
  },
};

function ToastHost({ toast }: { toast: ToastMessage | null }) {
  const insets = useSafeAreaInsets();

  if (!toast) {
    return null;
  }

  const meta = TONE_META[toast.tone];
  const Icon = meta.icon;

  return (
    <View
      pointerEvents="none"
      className="absolute left-4 right-4 z-50 items-center"
      style={{ top: insets.top + 8 }}
    >
      <Animated.View
        key={toast.id}
        entering={FadeInDown.duration(220)}
        exiting={FadeOutUp.duration(180)}
        className={cn(
          'w-full flex-row items-center gap-3 rounded-2xl border px-4 py-3.5 shadow-xl',
          meta.container,
        )}
      >
        <Icon size={20} color={meta.iconColor} />
        <Text className={cn('flex-1 text-sm font-medium leading-5', meta.text)}>
          {toast.message}
        </Text>
      </Animated.View>
    </View>
  );
}

export function FeedbackProvider({ children }: { children: ReactNode }) {
  const [toast, setToast] = useState<ToastMessage | null>(null);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

  const hideToast = useCallback(() => {
    if (timer.current) {
      clearTimeout(timer.current);
      timer.current = null;
    }

    setToast(null);
  }, []);

  const showToast = useCallback(
    (message: string, tone: ToastTone = 'info') => {
      if (timer.current) {
        clearTimeout(timer.current);
      }

      setToast({ id: Date.now(), message, tone });
      timer.current = setTimeout(() => {
        setToast(null);
        timer.current = null;
      }, 3800);
    },
    [],
  );

  useEffect(() => () => {
    if (timer.current) {
      clearTimeout(timer.current);
    }
  }, []);

  const value = useMemo(
    () => ({ showToast, hideToast }),
    [showToast, hideToast],
  );

  return (
    <FeedbackContext.Provider value={value}>
      {children}
      <ToastHost toast={toast} />
    </FeedbackContext.Provider>
  );
}

export function useFeedback(): FeedbackContextValue {
  const context = useContext(FeedbackContext);

  if (!context) {
    throw new Error('useFeedback harus dipakai di dalam FeedbackProvider.');
  }

  return context;
}
