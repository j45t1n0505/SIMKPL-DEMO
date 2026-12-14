import { useEffect, useMemo, useState } from 'react';
import { Pressable, Text, useWindowDimensions, View } from 'react-native';
import Svg, {
  Circle,
  Defs,
  Line,
  LinearGradient as SvgLinearGradient,
  Polygon,
  Stop,
  Text as SvgText,
} from 'react-native-svg';
import Animated, {
  Easing,
  useAnimatedStyle,
  useSharedValue,
  withRepeat,
  withSpring,
  withTiming,
} from 'react-native-reanimated';
import {
  Anchor,
  ArrowUpRight,
  MapPin,
  Radio,
  Ruler,
  Ship,
} from 'lucide-react-native';

import { RollingNumber } from '@/components/motion/RollingNumber';
import { SonarBeacon } from '@/components/motion/SonarBeacon';
import { cn } from '@/lib/cn';
import { formatNumber } from '@/lib/format';
import { MOTION } from '@/lib/motionKit';
import { hapticSelection } from '@/lib/motion';
import { formatBerthMinutes, MARITIME, occupancyTone } from '@/lib/vtsVisuals';
import type { BerthRadar } from '@/types/maritime';

interface InteractiveBerthRadarProps {
  berths: BerthRadar[];
  occupancyRate: number;
  className?: string;
  onOpenMovement?: (movementId: number) => void;
}

function slotColor(berth: BerthRadar): string {
  if (berth.availability_status === 'occupied') {
    return MARITIME.harbor;
  }

  if (berth.availability_status === 'maintenance') {
    return MARITIME.faint;
  }

  return MARITIME.spb;
}

function BerthDetailCard({
  berth,
  onOpenMovement,
}: {
  berth: BerthRadar;
  onOpenMovement?: (movementId: number) => void;
}) {
  const appear = useSharedValue(0);

  useEffect(() => {
    appear.value = 0;
    appear.value = withSpring(1, MOTION.spring.soft);
  }, [appear, berth.id]);

  const style = useAnimatedStyle(() => ({
    opacity: appear.value,
    transform: [
      { translateY: (1 - appear.value) * 16 },
      { scale: 0.97 + appear.value * 0.03 },
    ],
  }));

  const movement = berth.movement;
  const vessel = berth.vessel;
  const occupancy = berth.occupancy_percent ?? 0;
  const tone = occupancyTone(occupancy);
  const toneColor =
    tone === 'alert' ? MARITIME.alert : tone === 'harbor' ? MARITIME.harbor : MARITIME.spb;

  return (
    <Animated.View
      style={[style, { backgroundColor: 'rgba(7, 16, 31, 0.94)' }]}
      className="mt-3 overflow-hidden rounded-3xl border border-radar/20 p-4"
    >
      <View className="flex-row items-start justify-between gap-3">
        <View className="flex-1">
          <View className="flex-row items-center gap-2">
            <View
              className="rounded-full px-2 py-0.5"
              style={{ backgroundColor: `${toneColor}1F`, borderWidth: 1, borderColor: `${toneColor}55` }}
            >
              <Text className="text-[8px] font-bold uppercase tracking-widest" style={{ color: toneColor }}>
                {berth.availability_label}
              </Text>
            </View>
            <Text className="text-[10px] uppercase tracking-widest text-steel" style={{ fontVariant: ['tabular-nums'] }}>
              {berth.code}
            </Text>
          </View>

          <Text className="mt-1.5 text-sm font-semibold text-white" numberOfLines={1}>
            {berth.display_name}
          </Text>
          <View className="mt-0.5 flex-row items-center gap-1">
            <MapPin size={10} color="#4C6584" />
            <Text className="text-[10px] text-mist" numberOfLines={1}>
              {berth.port?.name ?? 'Pelabuhan'} · {berth.type_label}
            </Text>
          </View>
        </View>

        {movement ? (
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={`Buka detail ${vessel?.name ?? 'kapal'}`}
            onPress={() => onOpenMovement?.(movement.id)}
            className="h-9 w-9 items-center justify-center rounded-xl border border-radar/30 bg-radar/10"
          >
            <ArrowUpRight size={16} color={MARITIME.radar} />
          </Pressable>
        ) : (
          <View className="h-9 w-9 items-center justify-center rounded-xl border border-spb/25 bg-spb/10">
            <Anchor size={15} color={MARITIME.spb} />
          </View>
        )}
      </View>

      {movement && vessel ? (
        <>
          <View className="mt-3 flex-row items-center gap-2 rounded-2xl border border-white/[0.05] bg-white/[0.025] px-3 py-2.5">
            <Ship size={15} color={MARITIME.radar} />
            <View className="flex-1">
              <Text className="text-xs font-semibold text-slate-100" numberOfLines={1}>
                {vessel.name}
              </Text>
              <Text className="text-[9px] text-steel" style={{ fontVariant: ['tabular-nums'] }}>
                IMO {vessel.imo_number ?? '—'} · {vessel.call_sign ?? '—'} · {vessel.flag}
              </Text>
            </View>
            <View className="items-end">
              <Text className="text-[9px] uppercase tracking-wider text-steel">Fase</Text>
              <Text className="text-[10px] font-semibold" style={{ color: MARITIME.harbor }}>
                {movement.voyage_phase_label}
              </Text>
            </View>
          </View>

          <View className="mt-3">
            <View className="flex-row items-center justify-between">
              <View className="flex-row items-center gap-1.5">
                <Ruler size={11} color="#4C6584" />
                <Text className="text-[9px] uppercase tracking-wider text-steel">
                  LOA vs dermaga
                </Text>
              </View>
              <Text className="text-[10px] font-semibold text-slate-200" style={{ fontVariant: ['tabular-nums'] }}>
                {vessel.length_overall !== null ? `${formatNumber(vessel.length_overall)} m` : '—'} / {berth.length_m !== null ? `${formatNumber(berth.length_m)} m` : '—'}
              </Text>
            </View>

            <View className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-white/[0.06]">
              <View
                className="h-full rounded-full"
                style={{ width: `${Math.min(100, occupancy)}%`, backgroundColor: toneColor }}
              />
            </View>
            <View className="mt-1 flex-row items-center justify-between">
              <Text className="text-[9px] text-steel">
                {berth.is_over_capacity ? 'Melebihi panjang dermaga' : 'Dalam kapasitas dermaga'}
              </Text>
              <Text className="text-[9px] font-semibold" style={{ color: toneColor, fontVariant: ['tabular-nums'] }}>
                {formatNumber(occupancy, 1)}%
              </Text>
            </View>
          </View>

          <View className="mt-3 flex-row gap-2">
            <View className="flex-1 rounded-xl border border-white/[0.05] bg-white/[0.02] px-2 py-1.5">
              <Text className="text-[8px] uppercase tracking-wider text-steel">Rute</Text>
              <Text className="mt-0.5 text-[10px] font-medium text-slate-200" numberOfLines={1}>
                {movement.route_label}
              </Text>
            </View>
            <View className="rounded-xl border border-white/[0.05] bg-white/[0.02] px-2 py-1.5">
              <Text className="text-[8px] uppercase tracking-wider text-steel">Sandar</Text>
              <Text className="mt-0.5 text-[10px] font-medium text-slate-200" style={{ fontVariant: ['tabular-nums'] }}>
                {formatBerthMinutes(movement.berth_minutes)}
              </Text>
            </View>
            <View className="rounded-xl border border-white/[0.05] bg-white/[0.02] px-2 py-1.5">
              <Text className="text-[8px] uppercase tracking-wider text-steel">ABK</Text>
              <Text className="mt-0.5 text-[10px] font-medium text-slate-200" style={{ fontVariant: ['tabular-nums'] }}>
                {movement.crew_count}
              </Text>
            </View>
          </View>
        </>
      ) : (
        <View className="mt-3 flex-row items-center gap-2 rounded-2xl border border-dashed border-spb/20 bg-spb/[0.04] px-3 py-3">
          <SonarBeacon size={7} color={MARITIME.spb} />
          <View className="flex-1">
            <Text className="text-[11px] font-medium text-spb-soft">
              Dermaga siap menerima kapal
            </Text>
            <Text className="text-[9px] text-steel">
              Panjang {berth.length_m !== null ? `${formatNumber(berth.length_m)} m` : '—'} · Kedalaman {berth.depth_m !== null ? `${formatNumber(berth.depth_m, 1)} m` : '—'}
            </Text>
          </View>
        </View>
      )}
    </Animated.View>
  );
}

/**
 * Radar pelabuhan interaktif: sapuan berputar, cincin jangkauan, slot dermaga
 * yang bisa diketuk, dan kartu detail pegas. Data berasal langsung dari
 * endpoint `/dashboard/v2-overview`.
 */
export function InteractiveBerthRadar({
  berths,
  occupancyRate,
  className,
  onOpenMovement,
}: InteractiveBerthRadarProps) {
  const { width } = useWindowDimensions();
  const [selectedId, setSelectedId] = useState<number | null>(null);

  const size = Math.min(width - 88, 330);
  const center = size / 2;
  const radius = size * 0.36;
  const slotSize = berths.length > 14 ? 38 : berths.length > 9 ? 44 : 50;

  const selected = useMemo(
    () => berths.find((berth) => berth.id === selectedId) ?? null,
    [berths, selectedId],
  );

  const sweep = useSharedValue(0);

  useEffect(() => {
    sweep.value = withRepeat(
      withTiming(360, {
        duration: MOTION.timing.radar * 1.35,
        easing: Easing.linear,
      }),
      -1,
      false,
    );
  }, [sweep]);

  const sweepStyle = useAnimatedStyle(() => ({
    transform: [{ rotate: `${sweep.value}deg` }],
  }));

  const counts = useMemo(
    () => ({
      occupied: berths.filter((berth) => berth.availability_status === 'occupied').length,
      available: berths.filter((berth) => berth.availability_status === 'available').length,
      maintenance: berths.filter((berth) => berth.availability_status === 'maintenance').length,
    }),
    [berths],
  );

  return (
    <View className={cn('w-full', className)}>
      <View className="flex-row items-baseline justify-between">
        <View className="flex-row items-center gap-2">
          <Radio size={14} color={MARITIME.radar} />
          <Text className="text-[10px] font-bold uppercase tracking-[2.5px] text-radar-soft">
            Port Radar
          </Text>
        </View>
        <View className="flex-row items-center gap-1.5">
          <SonarBeacon size={5} color={MARITIME.spb} />
          <Text className="text-[8px] uppercase tracking-widest text-steel">Live</Text>
        </View>
      </View>

      <View className="mt-2 items-center" style={{ height: size }}>
        <View
          className="overflow-hidden rounded-full border border-radar/15"
          style={{
            width: size,
            height: size,
            backgroundColor: 'rgba(0, 229, 255, 0.025)',
          }}
        >
          <Svg width={size} height={size}>
            {[0.3, 0.58, 0.86].map((ratio) => (
              <Circle
                key={ratio}
                cx={center}
                cy={center}
                r={radius * (ratio / 0.86)}
                stroke="rgba(56, 189, 248, 0.16)"
                strokeWidth={1}
                fill="none"
              />
            ))}

            <Line x1={center} y1={center - radius} x2={center} y2={center + radius} stroke="rgba(56,189,248,0.1)" strokeWidth={1} />
            <Line x1={center - radius} y1={center} x2={center + radius} y2={center} stroke="rgba(56,189,248,0.1)" strokeWidth={1} />
            <Line x1={center - radius * 0.7} y1={center - radius * 0.7} x2={center + radius * 0.7} y2={center + radius * 0.7} stroke="rgba(56,189,248,0.06)" strokeWidth={1} />
            <Line x1={center - radius * 0.7} y1={center + radius * 0.7} x2={center + radius * 0.7} y2={center - radius * 0.7} stroke="rgba(56,189,248,0.06)" strokeWidth={1} />

            {[0, 90, 180, 270].map((angle) => {
              const rad = (angle * Math.PI) / 180;
              return (
                <SvgText
                  key={angle}
                  x={center + Math.cos(rad) * (radius + 7)}
                  y={center + Math.sin(rad) * (radius + 7) + 3}
                  fill="#4C6584"
                  fontSize={7}
                  textAnchor="middle"
                >
                  {angle}
                </SvgText>
              );
            })}

            <Circle cx={center} cy={center} r={radius + 4} stroke="rgba(0,229,255,0.22)" strokeWidth={1} fill="none" strokeDasharray="2 7" />
          </Svg>

          <Animated.View
            pointerEvents="none"
            style={[
              {
                position: 'absolute',
                left: 0,
                top: 0,
                width: size,
                height: size,
              },
              sweepStyle,
            ]}
          >
            <Svg width={size} height={size}>
              <Defs>
                <SvgLinearGradient id="sweepFill" x1="0" y1="0" x2="1" y2="0">
                  <Stop offset="0" stopColor={MARITIME.radar} stopOpacity={0} />
                  <Stop offset="1" stopColor={MARITIME.radar} stopOpacity={0.42} />
                </SvgLinearGradient>
              </Defs>
              <Polygon
                points={`${center},${center} ${center + radius},${center - 18} ${center + radius},${center + 18}`}
                fill="url(#sweepFill)"
              />
              <Line
                x1={center}
                y1={center}
                x2={center + radius}
                y2={center}
                stroke={MARITIME.radar}
                strokeWidth={1.4}
                opacity={0.75}
              />
            </Svg>
          </Animated.View>

          <View
            pointerEvents="none"
            className="absolute items-center justify-center rounded-full border border-radar/20 bg-abyss/90"
            style={{
              width: size * 0.31,
              height: size * 0.31,
              left: center - (size * 0.31) / 2,
              top: center - (size * 0.31) / 2,
            }}
          >
            <Text className="text-[8px] font-semibold uppercase tracking-[2px] text-steel">
              Occupancy
            </Text>
            <RollingNumber
              value={occupancyRate}
              precision={1}
              suffix="%"
              style={{
                color: MARITIME.radar,
                fontSize: 25,
                fontWeight: '700',
                lineHeight: 30,
              }}
            />
            <Text className="text-[8px] text-mist" style={{ fontVariant: ['tabular-nums'] }}>
              {counts.occupied} / {berths.length} terisi
            </Text>
          </View>

          {berths.map((berth, index) => {
            const angle = (-90 + (index * 360) / Math.max(1, berths.length)) * (Math.PI / 180);
            const x = center + Math.cos(angle) * radius - slotSize / 2;
            const y = center + Math.sin(angle) * radius - slotSize / 2;
            const color = slotColor(berth);
            const active = berth.id === selectedId;

            return (
              <Pressable
                key={berth.id}
                accessibilityRole="button"
                accessibilityLabel={`${berth.name}, ${berth.availability_label}`}
                accessibilityState={{ selected: active }}
                onPress={() => {
                  hapticSelection();
                  setSelectedId(active ? null : berth.id);
                }}
                style={({ pressed }) => ({
                  position: 'absolute',
                  left: x,
                  top: y,
                  width: slotSize,
                  height: slotSize,
                  borderRadius: 14,
                  transform: [{ scale: pressed ? 0.92 : active ? 1.08 : 1 }],
                })}
                className={cn(
                  'items-center justify-center border',
                  active
                    ? 'border-radar bg-radar/20'
                    : 'border-white/10 bg-abyss/95',
                )}
              >
                <View
                  className="absolute h-1.5 w-1.5 rounded-full"
                  style={{ backgroundColor: color, top: 4, right: 4 }}
                />
                {berth.movement ? (
                  <Ship size={slotSize > 44 ? 13 : 11} color={color} />
                ) : (
                  <Anchor size={slotSize > 44 ? 13 : 11} color={color} />
                )}
                <Text
                  className="mt-0.5 text-[7px] font-bold text-slate-200"
                  style={{ fontVariant: ['tabular-nums'] }}
                  numberOfLines={1}
                >
                  {berth.code}
                </Text>
              </Pressable>
            );
          })}
        </View>
      </View>

      <View className="mt-2 flex-row items-center justify-center gap-3">
        {[
          { label: 'Terisi', value: counts.occupied, color: MARITIME.harbor },
          { label: 'Tersedia', value: counts.available, color: MARITIME.spb },
          { label: 'Perawatan', value: counts.maintenance, color: MARITIME.faint },
        ].map((item) => (
          <View key={item.label} className="flex-row items-center gap-1.5">
            <View className="h-1.5 w-1.5 rounded-full" style={{ backgroundColor: item.color }} />
            <Text className="text-[9px] text-steel">
              {item.label}{' '}
              <Text className="font-semibold text-slate-300" style={{ fontVariant: ['tabular-nums'] }}>
                {item.value}
              </Text>
            </Text>
          </View>
        ))}
      </View>

      {selected ? (
        <BerthDetailCard berth={selected} onOpenMovement={onOpenMovement} />
      ) : (
        <View className="mt-3 flex-row items-center justify-center gap-2 rounded-2xl border border-dashed border-white/[0.07] bg-white/[0.015] px-3 py-3">
          <Anchor size={13} color="#4C6584" />
          <Text className="text-[10px] text-steel">
            Ketuk salah satu slot dermaga untuk melihat detail kapal.
          </Text>
        </View>
      )}
    </View>
  );
}
