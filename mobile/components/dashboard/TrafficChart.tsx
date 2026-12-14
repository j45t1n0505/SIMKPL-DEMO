import { useState } from 'react';
import { Text, View } from 'react-native';
import Animated, { FadeIn } from 'react-native-reanimated';
import Svg, { G, Line, Rect, Text as SvgText } from 'react-native-svg';

import type { TrafficDay } from '@/types/maritime';

interface TrafficChartProps {
  days: TrafficDay[];
}

const ARRIVAL_COLOR = '#22D3EE';
const DEPARTURE_COLOR = '#A78BFA';
const GRID_COLOR = 'rgba(148, 163, 184, 0.14)';
const LABEL_COLOR = '#64748B';

export function TrafficChart({ days }: TrafficChartProps) {
  const [width, setWidth] = useState(0);

  const peak = Math.max(
    1,
    ...days.map((day) => Math.max(day.arrivals, day.departures)),
  );
  const step = Math.max(1, Math.ceil(peak / 4));
  const maxValue = step * 4;

  const chartHeight = 132;
  const bottomPadding = 22;
  const topPadding = 8;
  const leftPadding = 22;
  const rightPadding = 4;
  const plotHeight = chartHeight - bottomPadding - topPadding;
  const groupWidth =
    width > 0
      ? (width - leftPadding - rightPadding) / Math.max(days.length, 1)
      : 0;
  const barWidth = Math.max(5, Math.min(11, groupWidth * 0.27));
  const barGap = 4;

  const totalArrivals = days.reduce((sum, day) => sum + day.arrivals, 0);
  const totalDepartures = days.reduce((sum, day) => sum + day.departures, 0);

  const yFor = (value: number) =>
    topPadding + plotHeight - (value / maxValue) * plotHeight;

  return (
    <Animated.View entering={FadeIn.duration(420)}>
      <View className="mb-3 flex-row items-center justify-between">
        <View className="flex-row items-center gap-4">
          <View className="flex-row items-center gap-1.5">
            <View className="h-2 w-2 rounded-full bg-cyan-400" />
            <Text className="text-[10px] text-slate-400">Kedatangan</Text>
          </View>
          <View className="flex-row items-center gap-1.5">
            <View className="h-2 w-2 rounded-full bg-violet-400" />
            <Text className="text-[10px] text-slate-400">Keberangkatan</Text>
          </View>
        </View>

        <Text className="text-[10px] font-medium text-slate-500">
          {totalArrivals + totalDepartures} pergerakan
        </Text>
      </View>

      <View
        style={{ height: chartHeight }}
        onLayout={(event) => setWidth(event.nativeEvent.layout.width)}
      >
        {width > 0 ? (
          <Svg width={width} height={chartHeight}>
            {[0, 1, 2, 3, 4].map((tick) => {
              const y = topPadding + (plotHeight / 4) * tick;
              const value = Math.round(maxValue - (maxValue / 4) * tick);

              return (
                <G key={`grid-${tick}`}>
                  <Line
                    x1={leftPadding}
                    y1={y}
                    x2={width - rightPadding}
                    y2={y}
                    stroke={GRID_COLOR}
                    strokeWidth={1}
                  />
                  <SvgText
                    x={leftPadding - 6}
                    y={y + 3}
                    fill={LABEL_COLOR}
                    fontSize={8}
                    textAnchor="end"
                  >
                    {value}
                  </SvgText>
                </G>
              );
            })}

            {days.map((day, index) => {
              const groupStart = leftPadding + groupWidth * index;
              const groupCenter = groupStart + groupWidth / 2;
              const arrivalHeight = (day.arrivals / maxValue) * plotHeight;
              const departureHeight = (day.departures / maxValue) * plotHeight;
              const arrivalX = groupCenter - barWidth - barGap / 2;
              const departureX = groupCenter + barGap / 2;

              return (
                <G key={day.date}>
                  {day.arrivals > 0 ? (
                    <Rect
                      x={arrivalX}
                      y={topPadding + plotHeight - arrivalHeight}
                      width={barWidth}
                      height={Math.max(arrivalHeight, 2)}
                      rx={barWidth / 2}
                      fill={ARRIVAL_COLOR}
                    />
                  ) : null}

                  {day.departures > 0 ? (
                    <Rect
                      x={departureX}
                      y={topPadding + plotHeight - departureHeight}
                      width={barWidth}
                      height={Math.max(departureHeight, 2)}
                      rx={barWidth / 2}
                      fill={DEPARTURE_COLOR}
                    />
                  ) : null}

                  <SvgText
                    x={groupCenter}
                    y={chartHeight - 8}
                    fill={LABEL_COLOR}
                    fontSize={9}
                    textAnchor="middle"
                  >
                    {day.day}
                  </SvgText>

                  <SvgText
                    x={groupCenter}
                    y={chartHeight - 0.5}
                    fill="rgba(100, 116, 139, 0.7)"
                    fontSize={7}
                    textAnchor="middle"
                  >
                    {day.label}
                  </SvgText>
                </G>
              );
            })}
          </Svg>
        ) : null}
      </View>
    </Animated.View>
  );
}
