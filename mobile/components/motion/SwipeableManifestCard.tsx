import type { ReactNode } from 'react';
import { ActivityIndicator, Pressable, StyleSheet, Text, View } from 'react-native';
import ReanimatedSwipeable, {
  type SwipeableMethods,
} from 'react-native-gesture-handler/ReanimatedSwipeable';
import Animated, {
  Extrapolation,
  interpolate,
  type SharedValue,
  useAnimatedStyle,
} from 'react-native-reanimated';
import {
  Anchor,
  ArrowUpRight,
  ChevronRight,
  ClipboardCopy,
  Container,
  Download,
  Navigation,
  Route,
  Ship,
  ShieldCheck,
  Users,
  type LucideIcon,
} from 'lucide-react-native';

import { AnimatedRouteProgress } from '@/components/motion/AnimatedRouteProgress';
import { cn } from '@/lib/cn';
import { formatDateTimeShort, formatNumber, formatTonnage } from '@/lib/format';
import { hapticLight } from '@/lib/motion';
import {
  formatBerthMinutes,
  MARITIME,
  resolveVoyageProgress,
  voyagePhaseMeta,
} from '@/lib/vtsVisuals';
import type { VesselMovement } from '@/types/maritime';

interface SwipeableManifestCardProps {
  movement: VesselMovement;
  onPress: () => void;
  onQuickStatus?: (movement: VesselMovement) => void;
  onCopyIdentity?: (movement: VesselMovement) => void;
  onExport?: (movement: VesselMovement) => void;
  quickStatusLoading?: boolean;
  exporting?: boolean;
  compact?: boolean;
  className?: string;
}

const QUICK_ICONS: Record<string, LucideIcon> = {
  'shield-check': ShieldCheck,
  anchor: Anchor,
  ship: Ship,
  navigation: Navigation,
};

function ActionButton({
  label,
  caption,
  icon,
  loading = false,
  tone,
  onPress,
}: {
  label: string;
  caption?: string;
  icon: ReactNode;
  loading?: boolean;
  tone: 'radar' | 'spb' | 'harbor' | 'alert';
  onPress: () => void;
}) {
  const color = MARITIME[tone];
  const surface =
    tone === 'alert'
      ? 'rgba(255, 59, 92, 0.16)'
      : tone === 'spb'
        ? 'rgba(16, 185, 129, 0.16)'
        : tone === 'harbor'
          ? 'rgba(255, 176, 32, 0.14)'
          : 'rgba(0, 229, 255, 0.14)';

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={label}
      onPress={onPress}
      style={({ pressed }) => ({
        width: 78,
        backgroundColor: surface,
        borderColor: `${color}55`,
        opacity: pressed ? 0.8 : 1,
      })}
      className="mx-1 h-full items-center justify-center gap-1 rounded-2xl border px-2"
    >
      {loading ? <ActivityIndicator size="small" color={color} /> : icon}
      <Text
        className="text-center text-[9px] font-bold uppercase tracking-wide"
        style={{ color }}
        numberOfLines={1}
      >
        {label}
      </Text>
      {caption ? (
        <Text className="text-center text-[7px] text-mist" numberOfLines={1}>
          {caption}
        </Text>
      ) : null}
    </Pressable>
  );
}

function RightActions({
  movement,
  progress,
  onCopy,
  onExport,
  exporting,
}: {
  movement: VesselMovement;
  progress: SharedValue<number>;
  onCopy?: () => void;
  onExport?: () => void;
  exporting: boolean;
}) {
  const style = useAnimatedStyle(() => ({
    opacity: interpolate(progress.value, [0, 0.4, 1], [0, 0.7, 1], Extrapolation.CLAMP),
    transform: [
      {
        translateX: interpolate(progress.value, [0, 1], [26, 0], Extrapolation.CLAMP),
      },
    ],
  }));

  return (
    <Animated.View style={[style, styles.actionsRow]} className="flex-row items-center justify-end pr-2">
      <ActionButton
        label="Salin"
        caption={movement.spb_number ? 'Nomor SPB' : 'Nomor PKK'}
        tone="radar"
        icon={<ClipboardCopy size={16} color={MARITIME.radar} />}
        onPress={() => onCopy?.()}
      />
      <ActionButton
        label="Manifest"
        caption="Excel"
        tone="spb"
        loading={exporting}
        icon={<Download size={16} color={MARITIME.spb} />}
        onPress={() => onExport?.()}
      />
    </Animated.View>
  );
}

function LeftActions({
  movement,
  progress,
  onQuickStatus,
  loading,
}: {
  movement: VesselMovement;
  progress: SharedValue<number>;
  onQuickStatus?: () => void;
  loading: boolean;
}) {
  const action = movement.quick_action;
  const style = useAnimatedStyle(() => ({
    opacity: interpolate(progress.value, [0, 0.4, 1], [0, 0.7, 1], Extrapolation.CLAMP),
    transform: [
      {
        translateX: interpolate(progress.value, [0, 1], [-26, 0], Extrapolation.CLAMP),
      },
    ],
  }));

  if (!action) {
    return null;
  }

  const Icon = QUICK_ICONS[action.icon] ?? ArrowUpRight;
  const color = MARITIME[action.tone] ?? MARITIME.radar;

  return (
    <Animated.View style={[style, styles.actionsRow]} className="flex-row items-center pl-2">
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={action.label}
        onPress={onQuickStatus}
        style={({ pressed }) => ({
          width: 132,
          backgroundColor: 'rgba(7, 16, 31, 0.96)',
          borderColor: `${color}66`,
          opacity: pressed ? 0.85 : 1,
        })}
        className="mx-1 h-full items-center justify-center gap-1 rounded-2xl border px-2"
      >
        {loading ? <ActivityIndicator size="small" color={color} /> : <Icon size={18} color={color} />}
        <Text className="text-center text-[9px] font-bold uppercase tracking-wide" style={{ color }}>
          {action.label}
        </Text>
        <Text className="text-center text-[7px] leading-3 text-mist" numberOfLines={2}>
          {action.description}
        </Text>
      </Pressable>
    </Animated.View>
  );
}

/**
 * Kartu manifest bergaya boarding pass dengan sobekan tiket, notches, dan
 * rute kapal yang bergerak. Geser kiri untuk salin/manifest, geser kanan
 * untuk aksi cepat (hanya bila `movement.quick_action` tersedia).
 */
export function SwipeableManifestCard({
  movement,
  onPress,
  onQuickStatus,
  onCopyIdentity,
  onExport,
  quickStatusLoading = false,
  exporting = false,
  compact = false,
  className,
}: SwipeableManifestCardProps) {
  const phase = voyagePhaseMeta(movement.voyage_phase);
  const progress = resolveVoyageProgress(movement);
  const originCode = movement.origin_port?.code ?? movement.port?.code ?? 'ASAL';
  const destinationCode =
    movement.destination_port?.code ??
    (movement.movement_type === 'departure' ? movement.port?.code : undefined) ??
    'TUJUAN';
  const canSwipeLeft = Boolean(onCopyIdentity || onExport);
  const canSwipeRight = Boolean(movement.quick_action && onQuickStatus);

  return (
    <View className={cn('mb-3 overflow-hidden rounded-3xl', className)}>
      <ReanimatedSwipeable
        friction={1.8}
        rightThreshold={44}
        leftThreshold={52}
        overshootLeft={false}
        overshootRight={false}
        enabled={canSwipeLeft || canSwipeRight}
        onSwipeableOpenStartDrag={() => hapticLight()}
        renderLeftActions={
          canSwipeRight
            ? (dragProgress: SharedValue<number>, _drag: SharedValue<number>, swipeable: SwipeableMethods) => (
                <LeftActions
                  movement={movement}
                  progress={dragProgress}
                  loading={quickStatusLoading}
                  onQuickStatus={() => {
                    swipeable.close();
                    onQuickStatus?.(movement);
                  }}
                />
              )
            : undefined
        }
        renderRightActions={
          canSwipeLeft
            ? (dragProgress: SharedValue<number>, _drag: SharedValue<number>, swipeable: SwipeableMethods) => (
                <RightActions
                  movement={movement}
                  progress={dragProgress}
                  exporting={exporting}
                  onCopy={() => {
                    swipeable.close();
                    onCopyIdentity?.(movement);
                  }}
                  onExport={() => {
                    swipeable.close();
                    onExport?.(movement);
                  }}
                />
              )
            : undefined
        }
      >
        <Pressable
          accessibilityRole="button"
          accessibilityLabel={`${movement.vessel?.name ?? 'Kapal'}, ${phase.label}, ${movement.route_label}`}
          accessibilityHint="Geser kiri untuk salin atau unduh manifest. Geser kanan untuk aksi status cepat."
          onPress={onPress}
          style={({ pressed }) => ({
            backgroundColor: pressed ? 'rgba(16, 36, 59, 0.98)' : 'rgba(11, 20, 38, 0.97)',
            borderColor: pressed ? 'rgba(0, 229, 255, 0.35)' : 'rgba(56, 189, 248, 0.16)',
          })}
          className="overflow-hidden rounded-3xl border"
        >
          <View style={{ height: 3, backgroundColor: phase.color }} />

          <View className={cn('px-4', compact ? 'pb-3 pt-3' : 'pb-3.5 pt-3.5')}>
            <View className="flex-row items-center justify-between gap-2">
              <View className="flex-row items-center gap-1.5">
                <View
                  className="rounded-full px-2 py-0.5"
                  style={{ backgroundColor: `${phase.color}1F`, borderWidth: 1, borderColor: `${phase.color}55` }}
                >
                  <Text className="text-[8px] font-bold uppercase tracking-widest" style={{ color: phase.color }}>
                    {phase.label}
                  </Text>
                </View>
                <Text className="text-[9px] uppercase tracking-widest text-steel">
                  {movement.movement_type_label}
                </Text>
              </View>

              <View className="flex-row items-center gap-1">
                <Text className="text-[9px] uppercase tracking-widest text-steel">
                  {movement.spb_number ? 'SPB' : 'PKK'}
                </Text>
                <Text className="text-[10px] font-bold text-slate-200" style={{ fontVariant: ['tabular-nums'] }}>
                  {movement.spb_number ?? movement.reference_number ?? `#${movement.id}`}
                </Text>
              </View>
            </View>

            <View className="mt-2.5 flex-row items-start gap-2.5">
              <View
                className="mt-0.5 h-9 w-9 items-center justify-center rounded-xl border"
                style={{ borderColor: `${phase.color}44`, backgroundColor: `${phase.color}14` }}
              >
                <Ship size={17} color={phase.color} />
              </View>

              <View className="flex-1">
                <Text className="text-[15px] font-semibold text-white" numberOfLines={1}>
                  {movement.vessel?.name ?? 'Kapal tanpa nama'}
                </Text>
                <Text className="mt-0.5 text-[9px] text-mist" numberOfLines={1} style={{ fontVariant: ['tabular-nums'] }}>
                  IMO {movement.vessel?.imo_number ?? '—'} · {movement.vessel?.call_sign ?? '—'}
                  {movement.vessel?.flag ? ` · ${movement.vessel.flag}` : ''}
                </Text>
              </View>

              <View className="items-end">
                <Text className="text-[8px] uppercase tracking-wider text-steel">GT</Text>
                <Text className="text-[10px] font-semibold text-slate-300" style={{ fontVariant: ['tabular-nums'] }}>
                  {movement.vessel?.gross_tonnage ? formatNumber(movement.vessel.gross_tonnage) : '—'}
                </Text>
              </View>
            </View>

            <View className="mt-2.5">
              <AnimatedRouteProgress
                originCode={originCode}
                originName={movement.origin_port?.name ?? movement.port?.name}
                destinationCode={destinationCode}
                destinationName={movement.destination_port?.name ?? movement.port?.name}
                progress={progress}
                tone={movement.voyage_phase_tone ?? phase.tone}
                compact={compact}
                caption={movement.route_label}
              />
            </View>
          </View>

          <View className="flex-row items-center px-4">
            <View className="h-3.5 w-3.5 rounded-full bg-abyss" style={{ marginLeft: -22 }} />
            <View className="mx-1.5 flex-1 border-t border-dashed border-white/[0.12]" />
            <View className="h-3.5 w-3.5 rounded-full bg-abyss" style={{ marginRight: -22 }} />
          </View>

          <View className={cn('flex-row items-center justify-between gap-2 px-4 pb-3.5 pt-2.5', compact && 'pb-3 pt-2')}>
            <View className="flex-1">
              <View className="flex-row items-center gap-1">
                <Route size={10} color="#4C6584" />
                <Text className="text-[8px] uppercase tracking-wider text-steel">
                  {movement.movement_type === 'arrival' ? 'ETA' : 'ETD'}
                </Text>
              </View>
              <Text className="mt-0.5 text-[10px] font-medium text-slate-300" style={{ fontVariant: ['tabular-nums'] }}>
                {formatDateTimeShort(
                  movement.movement_type === 'arrival' ? movement.arrival_at : movement.departure_at,
                )}
              </Text>
            </View>

            <View className="flex-1">
              <View className="flex-row items-center gap-1">
                <Anchor size={10} color="#4C6584" />
                <Text className="text-[8px] uppercase tracking-wider text-steel">Dermaga</Text>
              </View>
              <Text className="mt-0.5 text-[10px] font-medium text-slate-300" numberOfLines={1}>
                {movement.berth?.code ?? movement.berth?.name ?? 'Belum ditentukan'}
              </Text>
            </View>

            <View className="flex-row items-center gap-2.5">
              {movement.crew_count > 0 ? (
                <View className="items-end">
                  <Text className="text-[8px] uppercase tracking-wider text-steel">ABK</Text>
                  <View className="flex-row items-center gap-1">
                    <Users size={9} color="#4C6584" />
                    <Text className="text-[10px] font-medium text-slate-300" style={{ fontVariant: ['tabular-nums'] }}>
                      {movement.crew_count}
                    </Text>
                  </View>
                </View>
              ) : null}

              {movement.cargo_tonnage ? (
                <View className="items-end">
                  <Text className="text-[8px] uppercase tracking-wider text-steel">Muatan</Text>
                  <View className="flex-row items-center gap-1">
                    <Container size={9} color={MARITIME.harbor} />
                    <Text className="text-[10px] font-semibold text-harbor-soft" style={{ fontVariant: ['tabular-nums'] }}>
                      {formatTonnage(movement.cargo_tonnage)}
                    </Text>
                  </View>
                </View>
              ) : null}

              {movement.berthed_at && movement.movement_type === 'arrival' ? (
                <View className="items-end">
                  <Text className="text-[8px] uppercase tracking-wider text-steel">Sandar</Text>
                  <Text className="text-[10px] font-medium text-slate-300" style={{ fontVariant: ['tabular-nums'] }}>
                    {formatBerthMinutes(movement.duration_at_berth ? movement.duration_at_berth * 60 : null)}
                  </Text>
                </View>
              ) : null}

              <ChevronRight size={14} color="#4C6584" />
            </View>
          </View>
        </Pressable>
      </ReanimatedSwipeable>
    </View>
  );
}

const styles = StyleSheet.create({
  actionsRow: {
    flex: 1,
    height: '100%',
  },
});
