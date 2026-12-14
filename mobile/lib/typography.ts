import type { TextStyle } from 'react-native';

/**
 * Every maritime number (IMO, call sign, PKK, GT/DWT, berth duration) is rendered
 * with tabular figures so digits keep a fixed width while telemetry updates.
 */
export const TABULAR_NUMS: TextStyle = {
  fontVariant: ['tabular-nums'],
};

export const TABULAR_NUMS_TIGHT: TextStyle = {
  fontVariant: ['tabular-nums'],
  letterSpacing: -0.4,
};

export const MARITIME_EYEBROW: TextStyle = {
  textTransform: 'uppercase',
  letterSpacing: 2.2,
};
