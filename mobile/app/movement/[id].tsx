import { useCallback, useMemo, useState, type ReactNode } from 'react';
import {
  Pressable,
  RefreshControl,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { router, useLocalSearchParams } from 'expo-router';
import { BlurView } from 'expo-blur';
import * as Clipboard from 'expo-clipboard';
import { LinearGradient } from 'expo-linear-gradient';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import {
  Anchor,
  ArrowLeft,
  ArrowRight,
  Building2,
  CalendarClock,
  CalendarDays,
  CheckCircle2,
  ChevronRight,
  ClipboardCopy,
  Clock3,
  Compass,
  Container,
  Download,
  FileText,
  Flag,
  Globe2,
  Hash,
  MapPin,
  Navigation,
  Pencil,
  Radio,
  RotateCcw,
  Route,
  Ruler,
  Send,
  Ship,
  ShieldCheck,
  Trash2,
  TriangleAlert,
  UserRound,
  Users,
  Waves,
  XCircle,
  type LucideIcon,
} from 'lucide-react-native';
import Animated, {
  interpolate,
  runOnJS,
  useAnimatedReaction,
  useAnimatedScrollHandler,
  useAnimatedStyle,
  useSharedValue,
  Extrapolation,
} from 'react-native-reanimated';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import {
  AnimatedRouteProgress,
  GlassBottomSheet,
  ManifestSkeleton,
  SonarBeacon,
  VoyageTimeline,
} from '@/components/motion';
import { Button } from '@/components/ui/Button';
import { ReasonModal } from '@/components/ui/ReasonModal';
import { ErrorState } from '@/components/ui/StateViews';
import { useAuth } from '@/context/AuthContext';
import { useFeedback } from '@/context/FeedbackContext';
import { useManifestActions } from '@/hooks/useManifestActions';
import {
  invalidateMovementData,
  useMovementQuery,
} from '@/hooks/useMaritimeQueries';
import { useQuickStatusAction } from '@/hooks/useQuickStatusAction';
import { useNow } from '@/hooks/useNow';
import { cn } from '@/lib/cn';
import {
  formatDate,
  formatDateTime,
  formatDurationFrom,
  formatNumber,
  formatTonnage,
} from '@/lib/format';
import {
  MARITIME,
  formatBerthMinutes,
  resolveVoyageProgress,
  voyagePhaseMeta,
} from '@/lib/vtsVisuals';
import { firstValidationError, normalizeApiError } from '@/services/api';
import { downloadVesselDocument } from '@/services/downloadService';
import { movementService } from '@/services/movementService';
import type {
  MovementStatus,
  QuickActionDefinition,
  StatusAction,
  VesselDocument,
  VesselMovement,
} from '@/types/maritime';

const HEADER_HEIGHT = 330;

const QUICK_ICONS: Record<string, LucideIcon> = {
  'shield-check': ShieldCheck,
  anchor: Anchor,
  ship: Ship,
  navigation: Navigation,
};

const STATUS_DESCRIPTION: Record<MovementStatus, string> = {
  draft: 'PKK masih berupa draft. Lengkapi data lalu ajukan untuk persetujuan SPB.',
  pending: 'Pengajuan SPB sedang menunggu persetujuan petugas berwenang.',
  approved: 'SPB telah disetujui. Kapal dapat melanjutkan kegiatan di pelabuhan.',
  rejected: 'Pengajuan SPB ditolak. Periksa alasan penolakan lalu perbaiki data.',
  completed: 'Pergerakan kapal telah selesai dan seluruh kegiatan tercatat.',
  cancelled: 'Pergerakan kapal dibatalkan dan tidak lagi diproses.',
};

const DOCUMENT_META: Record<
  string,
  { container: string; text: string; dot: string; label: string }
> = {
  valid: {
    container: 'border-spb/25 bg-spb/10',
    text: 'text-spb-soft',
    dot: 'bg-spb',
    label: 'Berlaku',
  },
  expiring_soon: {
    container: 'border-harbor/25 bg-harbor/10',
    text: 'text-harbor-soft',
    dot: 'bg-harbor',
    label: 'Segera Berakhir',
  },
  expired: {
    container: 'border-alert/25 bg-alert/10',
    text: 'text-alert-soft',
    dot: 'bg-alert',
    label: 'Kedaluwarsa',
  },
  revoked: {
    container: 'border-white/10 bg-white/5',
    text: 'text-slate-300',
    dot: 'bg-slate-400',
    label: 'Dicabut',
  },
};

function ToneGradient(tone: string): [string, string] {
  if (tone === 'harbor') {
    return ['#FFB020', '#B45309'];
  }

  if (tone === 'spb') {
    return ['#10B981', '#047857'];
  }

  if (tone === 'alert') {
    return ['#FF3B5C', '#BE123C'];
  }

  return ['#00E5FF', '#0891B2'];
}

function Section({
  eyebrow,
  title,
  icon,
  action,
  children,
}: {
  eyebrow?: string;
  title: string;
  icon?: ReactNode;
  action?: ReactNode;
  children: ReactNode;
}) {
  return (
    <View className="mt-3 rounded-3xl border border-white/[0.07] bg-hull/80 p-4">
      <View className="mb-3 flex-row items-start justify-between gap-3">
        <View className="flex-1 flex-row items-start gap-2.5">
          {icon ? (
            <View className="mt-0.5 h-8 w-8 items-center justify-center rounded-xl border border-radar/20 bg-radar/[0.08]">
              {icon}
            </View>
          ) : null}
          <View className="flex-1">
            {eyebrow ? (
              <Text className="text-[8px] font-bold uppercase tracking-[2px] text-steel">
                {eyebrow}
              </Text>
            ) : null}
            <Text className="mt-0.5 text-sm font-semibold text-white">{title}</Text>
          </View>
        </View>
        {action}
      </View>
      {children}
    </View>
  );
}

function DetailRow({
  label,
  value,
  icon,
  copyValue,
  mono = false,
}: {
  label: string;
  value: string;
  icon?: ReactNode;
  copyValue?: string | null;
  mono?: boolean;
}) {
  const { showToast } = useFeedback();

  const copy = async () => {
    if (!copyValue) {
      return;
    }

    await Clipboard.setStringAsync(copyValue);
    showToast(`${label} disalin ke clipboard.`, 'success');
  };

  return (
    <View className="flex-row items-center gap-2.5 border-b border-white/[0.05] py-2.5 last:border-b-0">
      {icon ? (
        <View className="h-7 w-7 items-center justify-center rounded-lg border border-white/[0.06] bg-white/[0.025]">
          {icon}
        </View>
      ) : null}
      <Text className="w-28 text-[10px] uppercase tracking-wide text-steel">{label}</Text>
      <Text
        className="flex-1 text-right text-[11px] font-medium text-slate-200"
        style={mono ? { fontVariant: ['tabular-nums'] } : undefined}
        numberOfLines={2}
      >
        {value}
      </Text>
      {copyValue ? (
        <Pressable
          onPress={() => void copy()}
          hitSlop={8}
          accessibilityLabel={`Salin ${label}`}
        >
          <ClipboardCopy size={13} color="#4C6584" />
        </Pressable>
      ) : null}
    </View>
  );
}

function MetricBlock({
  label,
  value,
  icon,
  color,
}: {
  label: string;
  value: string;
  icon: ReactNode;
  color: string;
}) {
  return (
    <View
      className="flex-1 items-center gap-1 rounded-2xl border px-2 py-3"
      style={{ borderColor: `${color}2E`, backgroundColor: `${color}0D` }}
    >
      {icon}
      <Text
        className="text-center text-sm font-bold text-slate-100"
        style={{ fontVariant: ['tabular-nums'] }}
        numberOfLines={1}
      >
        {value}
      </Text>
      <Text className="text-[8px] uppercase tracking-wider text-steel">{label}</Text>
    </View>
  );
}

function DocumentRow({
  document,
  downloading,
  onDownload,
}: {
  document: VesselDocument;
  downloading: boolean;
  onDownload: () => void;
}) {
  const meta = DOCUMENT_META[document.status] ?? DOCUMENT_META.valid;

  return (
    <View className="mb-2.5 rounded-2xl border border-white/[0.06] bg-abyss/50 p-3">
      <View className="flex-row items-start gap-2.5">
        <View className="h-9 w-9 items-center justify-center rounded-xl border border-radar/20 bg-radar/[0.08]">
          <FileText size={15} color={MARITIME.radar} />
        </View>

        <View className="flex-1">
          <Text className="text-[11px] font-semibold text-slate-100" numberOfLines={1}>
            {document.title}
          </Text>
          <Text className="mt-0.5 text-[9px] text-steel" numberOfLines={1}>
            {document.type_label} · {document.document_number}
          </Text>
          <View className="mt-1.5 flex-row flex-wrap items-center gap-1.5">
            <View className={cn('flex-row items-center gap-1 rounded-full border px-1.5 py-0.5', meta.container)}>
              <View className={cn('h-1.5 w-1.5 rounded-full', meta.dot)} />
              <Text className={cn('text-[8px] font-semibold uppercase tracking-wide', meta.text)}>
                {document.status_label || meta.label}
              </Text>
            </View>
            <Text className="text-[8px] text-steel">{document.file_size_label}</Text>
            {document.expires_at ? (
              <Text className="text-[8px] text-steel">
                s.d. {formatDate(document.expires_at)}
              </Text>
            ) : null}
          </View>
        </View>

        <Pressable
          onPress={onDownload}
          disabled={downloading}
          accessibilityLabel={`Unduh ${document.title}`}
          className="h-8 w-8 items-center justify-center rounded-lg border border-spb/25 bg-spb/10"
          style={{ opacity: downloading ? 0.55 : 1 }}
        >
          <Download size={14} color={MARITIME.spb} />
        </Pressable>
      </View>
    </View>
  );
}

function DetailSkeleton({ topInset }: { topInset: number }) {
  return (
    <View style={{ paddingTop: topInset + 16 }} className="flex-1 bg-abyss px-5">
      <View className="h-48 rounded-3xl border border-radar/10 bg-hull/70" />
      <View className="mt-3">
        <ManifestSkeleton count={3} compact />
      </View>
    </View>
  );
}

export default function MovementDetailScreen() {
  const params = useLocalSearchParams<{ id?: string | string[] }>();
  const rawId = Array.isArray(params.id) ? params.id[0] : params.id;
  const parsedId = Number(rawId);
  const movementId = Number.isFinite(parsedId) && parsedId > 0 ? parsedId : null;

  const insets = useSafeAreaInsets();
  const { capabilities } = useAuth();
  const { showToast } = useFeedback();
  const queryClient = useQueryClient();
  const now = useNow(30_000);
  const quickStatus = useQuickStatusAction();
  const { copyIdentity } = useManifestActions();

  const movementQuery = useMovementQuery(movementId);
  const movement = movementQuery.data;

  const [deleteOpen, setDeleteOpen] = useState(false);
  const [reasonAction, setReasonAction] = useState<'reject' | 'cancel' | null>(null);
  const [downloadingId, setDownloadingId] = useState<number | null>(null);
  const [stickyActive, setStickyActive] = useState(false);

  const scrollY = useSharedValue(0);

  const scrollHandler = useAnimatedScrollHandler((event) => {
    scrollY.value = event.contentOffset.y;
  });

  useAnimatedReaction(
    () => scrollY.value > 190,
    (current, previous) => {
      if (current !== previous) {
        runOnJS(setStickyActive)(current);
      }
    },
  );

  const headerStyle = useAnimatedStyle(() => ({
    transform: [
      {
        translateY:
          scrollY.value > 0 ? scrollY.value * 0.42 : scrollY.value * 0.18,
      },
      {
        scale: interpolate(
          scrollY.value,
          [-180, 0],
          [1.45, 1],
          Extrapolation.CLAMP,
        ),
      },
    ],
  }));

  const stickyStyle = useAnimatedStyle(() => ({
    opacity: interpolate(scrollY.value, [150, 230], [0, 1], Extrapolation.CLAMP),
    transform: [
      {
        translateY: interpolate(
          scrollY.value,
          [150, 230],
          [-18, 0],
          Extrapolation.CLAMP,
        ),
      },
    ],
  }));

  const statusMutation = useMutation({
    mutationFn: ({ action, reason }: { action: StatusAction; reason?: string }) =>
      movementService.updateStatus(movementId as number, action, reason),
    onSuccess: async (_updated, variables) => {
      if (movementId) {
        await invalidateMovementData(queryClient);
      }

      setReasonAction(null);

      const labels: Record<StatusAction, string> = {
        submit: 'Pengajuan SPB berhasil dikirim.',
        approve: 'SPB berhasil disetujui.',
        reject: 'Pengajuan SPB ditolak.',
        complete: 'Pergerakan ditandai selesai.',
        cancel: 'Pergerakan berhasil dibatalkan.',
      };

      showToast(labels[variables.action], variables.action === 'reject' ? 'warning' : 'success');
    },
    onError: (error) => {
      const apiError = normalizeApiError(error);
      showToast(firstValidationError(apiError) ?? apiError.message, 'error');
    },
  });

  const deleteMutation = useMutation({
    mutationFn: () => movementService.remove(movementId as number),
    onSuccess: async () => {
      await invalidateMovementData(queryClient);
      setDeleteOpen(false);
      showToast('Pergerakan kapal berhasil dihapus.', 'success');
      router.replace('/movements');
    },
    onError: (error) => {
      const apiError = normalizeApiError(error);
      showToast(firstValidationError(apiError) ?? apiError.message, 'error');
    },
  });

  const liveDuration = useMemo(
    () => formatDurationFrom(movement?.berthed_at ?? movement?.actual_arrival_at, now),
    [movement?.berthed_at, movement?.actual_arrival_at, now],
  );

  const downloadDocument = useCallback(
    async (document: VesselDocument) => {
      if (!capabilities.can_download_documents) {
        showToast('Akun Anda tidak memiliki akses mengunduh dokumen.', 'error');
        return;
      }

      setDownloadingId(document.id);

      try {
        await downloadVesselDocument(document);
        showToast('Dokumen berhasil diunduh.', 'success');
      } catch (error) {
        const apiError = normalizeApiError(error);
        showToast(firstValidationError(apiError) ?? apiError.message, 'error');
      } finally {
        setDownloadingId(null);
      }
    },
    [capabilities.can_download_documents, showToast],
  );

  const confirmDelete = () => {
    if (!capabilities.is_admin) {
      showToast('Hanya Super Admin yang dapat menghapus pergerakan.', 'error');
      return;
    }

    setDeleteOpen(true);
  };

  const runAction = (action: StatusAction) => {
    if (action === 'reject' || action === 'cancel') {
      setReasonAction(action);
      return;
    }

    statusMutation.mutate({ action });
  };

  const runQuickStatus = (definition: QuickActionDefinition) => {
    if (!movement || quickStatus.isPending) {
      return;
    }

    quickStatus.mutate({ movement, action: definition.action });
  };

  if (movementId === null) {
    return (
      <View className="flex-1 bg-abyss">
        <View style={{ paddingTop: insets.top + 8 }} className="flex-row items-center gap-3 px-5 py-4">
          <Pressable
            onPress={() => router.back()}
            className="h-10 w-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
          >
            <ArrowLeft size={18} color="#CBD5E1" />
          </Pressable>
          <Text className="text-base font-semibold text-white">Detail Pergerakan</Text>
        </View>
        <ErrorState
          message="ID pergerakan tidak valid. Kembali ke daftar dan pilih data yang benar."
          onRetry={() => router.replace('/movements')}
        />
      </View>
    );
  }

  if (movementQuery.isLoading) {
    return <DetailSkeleton topInset={insets.top} />;
  }

  if (movementQuery.isError || !movement) {
    return (
      <View className="flex-1 bg-abyss">
        <View style={{ paddingTop: insets.top + 8 }} className="flex-row items-center gap-3 px-5 py-4">
          <Pressable
            onPress={() => router.back()}
            className="h-10 w-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
          >
            <ArrowLeft size={18} color="#CBD5E1" />
          </Pressable>
          <Text className="text-base font-semibold text-white">Detail Pergerakan</Text>
        </View>
        <ErrorState
          message={
            movementQuery.error
              ? normalizeApiError(movementQuery.error).message
              : 'Detail pergerakan gagal dimuat.'
          }
          onRetry={() => {
            void movementQuery.refetch();
          }}
        />
      </View>
    );
  }

  const phase = voyagePhaseMeta(movement.voyage_phase);
  const progress = resolveVoyageProgress(movement);
  const isArrival = movement.movement_type === 'arrival';
  const canEdit = movement.can.update;
  const canDelete = capabilities.is_admin && movement.can.delete;
  const canSubmit =
    movement.can.update && (movement.status === 'draft' || movement.status === 'rejected');
  const canApprove = movement.can.approve && movement.status === 'pending';
  const canReject = movement.can.reject && movement.status === 'pending';
  const canComplete = movement.can.update && movement.status === 'approved';
  const canCancel =
    movement.can.update &&
    movement.status !== 'completed' &&
    movement.status !== 'cancelled';
  const hasActions = canSubmit || canApprove || canReject || canComplete || canCancel || canDelete;
  const isBusy = statusMutation.isPending || quickStatus.isPending;
  const quickAction = movement.quick_action;
  const QuickIcon = quickAction ? QUICK_ICONS[quickAction.icon] ?? ArrowRight : ArrowRight;
  const quickColors = quickAction ? ToneGradient(quickAction.tone) : (['#00E5FF', '#0891B2'] as [string, string]);

  return (
    <View className="flex-1 bg-abyss">
      <Animated.View
        style={[styles.stickyBar, { paddingTop: insets.top }, stickyStyle]}
        pointerEvents={stickyActive ? 'auto' : 'none'}
      >
        <BlurView
          tint="dark"
          intensity={55}
          experimentalBlurMethod="dimezisBlurView"
          style={StyleSheet.absoluteFill}
        />
        <View style={[StyleSheet.absoluteFill, { backgroundColor: 'rgba(4, 9, 20, 0.72)' }]} />
        <View className="flex-row items-center gap-3 px-4 pb-2.5">
          <Pressable
            onPress={() => router.back()}
            accessibilityLabel="Kembali"
            className="h-9 w-9 items-center justify-center rounded-xl border border-white/10 bg-white/[0.05]"
          >
            <ArrowLeft size={16} color="#CBD5E1" />
          </Pressable>

          <View className="flex-1">
            <Text className="text-[8px] font-bold uppercase tracking-[2px] text-radar-soft/80">
              {movement.reference_number ?? `PKK #${movement.id}`}
            </Text>
            <Text className="text-[11px] font-semibold text-white" numberOfLines={1}>
              {movement.vessel?.name ?? 'Detail Pergerakan'}
            </Text>
          </View>

          <View
            className="rounded-full px-2 py-0.5"
            style={{ backgroundColor: `${phase.color}1F`, borderWidth: 1, borderColor: `${phase.color}55` }}
          >
            <Text className="text-[8px] font-bold uppercase tracking-wider" style={{ color: phase.color }}>
              {phase.label}
            </Text>
          </View>

          <Pressable
            onPress={() => {
              void movementQuery.refetch();
            }}
            accessibilityLabel="Segarkan detail"
            className="h-9 w-9 items-center justify-center rounded-xl border border-white/10 bg-white/[0.05]"
          >
            <RotateCcw size={14} color="#CBD5E1" />
          </Pressable>
        </View>
      </Animated.View>

      <Animated.ScrollView
        onScroll={scrollHandler}
        scrollEventThrottle={16}
        showsVerticalScrollIndicator={false}
        contentContainerStyle={{ paddingBottom: 44 }}
        refreshControl={
          <RefreshControl
            refreshing={movementQuery.isRefetching}
            onRefresh={() => {
              void movementQuery.refetch();
            }}
            tintColor={MARITIME.radar}
            colors={[MARITIME.radar]}
            progressBackgroundColor="#07101F"
          />
        }
      >
        <Animated.View style={headerStyle}>
          <LinearGradient
            colors={[`${phase.color}33`, '#0B1426', '#040914']}
            locations={[0, 0.58, 1]}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={{
              height: HEADER_HEIGHT + insets.top,
              paddingTop: insets.top + 10,
              paddingHorizontal: 20,
              borderBottomWidth: 1,
              borderBottomColor: `${phase.color}22`,
            }}
          >
            <View pointerEvents="none" style={styles.headerOrbit1} />
            <View pointerEvents="none" style={styles.headerOrbit2} />
            <View pointerEvents="none" style={styles.headerOrbit3} />

            <View className="flex-row items-center justify-between">
              <Pressable
                onPress={() => router.back()}
                accessibilityLabel="Kembali"
                className="h-10 w-10 items-center justify-center rounded-2xl border border-white/12 bg-white/[0.06]"
              >
                <ArrowLeft size={18} color="#E2E8F0" />
              </Pressable>

              <View className="flex-row items-center gap-2">
                <Pressable
                  onPress={() => {
                    void movementQuery.refetch();
                  }}
                  accessibilityLabel="Segarkan detail"
                  className="h-10 w-10 items-center justify-center rounded-2xl border border-white/12 bg-white/[0.06]"
                >
                  <RotateCcw size={16} color="#E2E8F0" />
                </Pressable>

                {canEdit ? (
                  <Pressable
                    onPress={() => router.push(`/movement/form?id=${movement.id}`)}
                    accessibilityLabel="Ubah pergerakan"
                    className="h-10 w-10 items-center justify-center rounded-2xl border border-radar/35 bg-radar/10"
                  >
                    <Pencil size={16} color={MARITIME.radar} />
                  </Pressable>
                ) : null}
              </View>
            </View>

            <View className="mt-5 flex-row items-center gap-2">
              <View
                className="flex-row items-center gap-1.5 rounded-full px-2.5 py-1"
                style={{ backgroundColor: `${phase.color}1C`, borderWidth: 1, borderColor: `${phase.color}55` }}
              >
                <SonarBeacon size={4} color={phase.color} />
                <Text className="text-[8px] font-bold uppercase tracking-[2px]" style={{ color: phase.color }}>
                  {movement.voyage_phase_label}
                </Text>
              </View>
              <Text className="text-[9px] uppercase tracking-[2px] text-mist/70">
                {movement.movement_type_label}
              </Text>
            </View>

            <Text className="mt-3 text-[26px] font-bold leading-8 text-white" numberOfLines={2}>
              {movement.vessel?.name ?? 'Kapal tanpa nama'}
            </Text>

            <Text
              className="mt-1 text-[10px] text-mist"
              numberOfLines={1}
              style={{ fontVariant: ['tabular-nums'] }}
            >
              {movement.reference_number ?? `PKK #${movement.id}`} · IMO{' '}
              {movement.vessel?.imo_number ?? '—'} · {movement.vessel?.call_sign ?? '—'}
            </Text>

            <View className="mt-4 flex-row items-center gap-2 rounded-2xl border border-white/10 bg-white/[0.05] px-3 py-2.5">
              <Route size={15} color={phase.color} />
              <Text className="flex-1 text-[11px] font-medium text-slate-100" numberOfLines={1}>
                {movement.route_label}
              </Text>
              <ChevronRight size={14} color="rgba(255,255,255,0.4)" />
            </View>

            <View className="mt-3 flex-row gap-2">
              <View className="flex-1 rounded-2xl border border-white/10 bg-white/[0.04] px-3 py-2.5">
                <View className="flex-row items-center gap-1">
                  <CalendarClock size={9} color="#8BA6C9" />
                  <Text className="text-[8px] uppercase tracking-wider text-mist">ETA</Text>
                </View>
                <Text
                  className="mt-0.5 text-[10px] font-semibold text-slate-100"
                  style={{ fontVariant: ['tabular-nums'] }}
                >
                  {formatDateTime(movement.arrival_at)}
                </Text>
              </View>
              <View className="flex-1 rounded-2xl border border-white/10 bg-white/[0.04] px-3 py-2.5">
                <View className="flex-row items-center gap-1">
                  <CalendarDays size={9} color="#8BA6C9" />
                  <Text className="text-[8px] uppercase tracking-wider text-mist">ETD</Text>
                </View>
                <Text
                  className="mt-0.5 text-[10px] font-semibold text-slate-100"
                  style={{ fontVariant: ['tabular-nums'] }}
                >
                  {formatDateTime(movement.departure_at)}
                </Text>
              </View>
              <View className="rounded-2xl border border-white/10 bg-white/[0.04] px-3 py-2.5">
                <View className="flex-row items-center gap-1">
                  <Anchor size={9} color="#8BA6C9" />
                  <Text className="text-[8px] uppercase tracking-wider text-mist">Sandar</Text>
                </View>
                <Text
                  className="mt-0.5 text-[10px] font-semibold text-slate-100"
                  style={{ fontVariant: ['tabular-nums'] }}
                >
                  {movement.is_berthed ? liveDuration : '—'}
                </Text>
              </View>
            </View>
          </LinearGradient>
        </Animated.View>

        <View className="px-5" style={{ marginTop: -24 }}>
          <View className="rounded-3xl border border-white/[0.08] bg-hull p-4">
            <View className="flex-row items-start justify-between gap-3">
              <View className="flex-1">
                <Text className="text-[8px] font-bold uppercase tracking-[2px] text-steel">
                  Voyage Progress
                </Text>
                <Text className="mt-1 text-sm font-semibold text-white">
                  {movement.voyage_phase_label}
                </Text>
                <Text className="mt-0.5 text-[10px] leading-4 text-mist">
                  {movement.voyage_phase_caption}
                </Text>
              </View>

              <View className="items-end">
                <Text className="text-2xl font-bold" style={{ color: phase.color, fontVariant: ['tabular-nums'] }}>
                  {progress}%
                </Text>
                <Text className="text-[8px] uppercase tracking-wider text-steel">
                  {movement.status_label}
                </Text>
              </View>
            </View>

            <View className="mt-3 h-1.5 overflow-hidden rounded-full bg-white/[0.06]">
              <View
                className="h-full rounded-full"
                style={{ width: `${progress}%`, backgroundColor: phase.color }}
              />
            </View>

            <View className="mt-3">
              <AnimatedRouteProgress
                originCode={movement.origin_port?.code ?? movement.port?.code ?? 'ASAL'}
                originName={movement.origin_port?.name ?? movement.port?.name}
                destinationCode={movement.destination_port?.code ?? movement.port?.code ?? 'TUJUAN'}
                destinationName={movement.destination_port?.name ?? movement.port?.name}
                progress={progress}
                tone={movement.voyage_phase_tone}
                caption={movement.route_label}
              />
            </View>

            {quickAction ? (
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={quickAction.label}
                disabled={isBusy}
                onPress={() => runQuickStatus(quickAction)}
                className="mt-3 overflow-hidden rounded-2xl"
                style={{ opacity: isBusy ? 0.6 : 1 }}
              >
                <LinearGradient
                  colors={quickColors}
                  start={{ x: 0, y: 0 }}
                  end={{ x: 1, y: 1 }}
                  style={{
                    flexDirection: 'row',
                    alignItems: 'center',
                    gap: 10,
                    paddingHorizontal: 14,
                    paddingVertical: 12,
                  }}
                >
                  <View className="h-8 w-8 items-center justify-center rounded-xl bg-black/15">
                    {quickStatus.isPending ? (
                      <SonarBeacon size={6} color="#FFFFFF" />
                    ) : (
                      <QuickIcon size={17} color="#FFFFFF" />
                    )}
                  </View>
                  <View className="flex-1">
                    <Text className="text-[12px] font-bold text-white">
                      {quickAction.label}
                    </Text>
                    <Text className="text-[9px] leading-3 text-white/80" numberOfLines={2}>
                      {quickAction.description}
                    </Text>
                  </View>
                  <ArrowRight size={16} color="#FFFFFF" />
                </LinearGradient>
              </Pressable>
            ) : null}

            {!quickAction && movement.status === 'completed' ? (
              <View className="mt-3 flex-row items-center gap-2 rounded-2xl border border-spb/20 bg-spb/[0.06] px-3 py-2.5">
                <CheckCircle2 size={14} color={MARITIME.spb} />
                <Text className="text-[10px] text-spb-soft">
                  Voyage selesai. Seluruh timestamp aktual telah tercatat.
                </Text>
              </View>
            ) : null}
          </View>

          <View className="mt-3 flex-row items-start gap-2 rounded-2xl border border-white/[0.07] bg-white/[0.02] p-3">
            <Radio size={14} color={MARITIME.radar} />
            <Text className="flex-1 text-[10px] leading-4 text-mist">
              {STATUS_DESCRIPTION[movement.status]}
            </Text>
          </View>

          {movement.status === 'rejected' && movement.rejection_reason ? (
            <View className="mt-3 flex-row items-start gap-2 rounded-2xl border border-alert/25 bg-alert/[0.08] p-3">
              <TriangleAlert size={16} color={MARITIME.alert} />
              <View className="flex-1">
                <Text className="text-[9px] font-semibold uppercase tracking-wide text-alert-soft">
                  Alasan Penolakan
                </Text>
                <Text className="mt-1 text-[11px] leading-4 text-alert-soft/90">
                  {movement.rejection_reason}
                </Text>
              </View>
            </View>
          ) : null}

          <Section
            eyebrow="Telemetry"
            title="Timeline Voyage"
            icon={<CalendarClock size={16} color={MARITIME.radar} />}
            action={
              <View className="rounded-full border border-white/10 bg-white/[0.03] px-2 py-1">
                <Text className="text-[8px] uppercase tracking-wider text-steel">
                  ETA → ATD
                </Text>
              </View>
            }
          >
            <VoyageTimeline steps={movement.timeline} />

            {movement.duration_at_berth_label ? (
              <View className="mt-3 flex-row items-center gap-2 rounded-2xl border border-spb/15 bg-spb/[0.05] px-3 py-2.5">
                <Clock3 size={13} color={MARITIME.spb} />
                <Text
                  className="flex-1 text-[10px] text-spb-soft"
                  style={{ fontVariant: ['tabular-nums'] }}
                >
                  Durasi tambat tercatat {movement.duration_at_berth_label}
                </Text>
              </View>
            ) : null}
          </Section>

          <Section
            eyebrow="Vessel"
            title="Identitas Kapal"
            icon={<Ship size={16} color={MARITIME.radar} />}
          >
            <View className="flex-row gap-2">
              <MetricBlock
                label="GT"
                value={movement.vessel?.gross_tonnage ? formatNumber(movement.vessel.gross_tonnage) : '—'}
                icon={<Container size={14} color={MARITIME.radar} />}
                color={MARITIME.radar}
              />
              <MetricBlock
                label="LOA"
                value={movement.vessel?.length_overall ? `${formatNumber(movement.vessel.length_overall)} m` : '—'}
                icon={<Ruler size={14} color={MARITIME.harbor} />}
                color={MARITIME.harbor}
              />
              <MetricBlock
                label="ABK"
                value={formatNumber(movement.crew_count)}
                icon={<Users size={14} color={MARITIME.spb} />}
                color={MARITIME.spb}
              />
            </View>

            <View className="mt-3">
              <DetailRow label="Nama kapal" value={movement.vessel?.name ?? '—'} icon={<Ship size={12} color="#4C6584" />} />
              <DetailRow
                label="IMO"
                value={movement.vessel?.imo_number ?? '—'}
                icon={<Hash size={12} color="#4C6584" />}
                mono
                copyValue={movement.vessel?.imo_number}
              />
              <DetailRow
                label="Call sign"
                value={movement.vessel?.call_sign ?? '—'}
                icon={<Radio size={12} color="#4C6584" />}
                mono
                copyValue={movement.vessel?.call_sign}
              />
              <DetailRow label="Bendera" value={movement.vessel?.flag ?? '—'} icon={<Flag size={12} color="#4C6584" />} />
              <DetailRow label="Tipe" value={movement.vessel?.type_label ?? '—'} icon={<Waves size={12} color="#4C6584" />} />
              <DetailRow
                label="Nakhoda"
                value={movement.captain_name ?? movement.vessel?.master_name ?? '—'}
                icon={<UserRound size={12} color="#4C6584" />}
              />
              <DetailRow
                label="Agen"
                value={movement.shipping_agency?.name ?? movement.vessel?.shipping_agency?.name ?? '—'}
                icon={<Building2 size={12} color="#4C6584" />}
              />
            </View>
          </Section>

          <Section
            eyebrow="Route"
            title="Rute & Dermaga"
            icon={<Compass size={16} color={MARITIME.harbor} />}
          >
            <View className="flex-row items-center gap-2">
              <View className="flex-1 items-center gap-1 rounded-2xl border border-white/[0.06] bg-abyss/50 px-2 py-3">
                <Globe2 size={15} color={MARITIME.harbor} />
                <Text className="text-[8px] uppercase tracking-wider text-steel">Asal</Text>
                <Text className="text-[10px] font-semibold text-slate-200" numberOfLines={2}>
                  {movement.origin_port?.name ?? '—'}
                </Text>
                <Text className="text-[8px] text-steel" style={{ fontVariant: ['tabular-nums'] }}>
                  {movement.origin_port?.code ?? '—'}
                </Text>
              </View>

              <ArrowRight size={14} color="#4C6584" />

              <View className="flex-1 items-center gap-1 rounded-2xl border border-radar/20 bg-radar/[0.06] px-2 py-3">
                <MapPin size={15} color={MARITIME.radar} />
                <Text className="text-[8px] uppercase tracking-wider text-radar-soft/70">
                  Singgah
                </Text>
                <Text className="text-[10px] font-semibold text-radar-soft" numberOfLines={2}>
                  {movement.port?.name ?? '—'}
                </Text>
                <Text className="text-[8px] text-steel" style={{ fontVariant: ['tabular-nums'] }}>
                  {movement.port?.code ?? '—'}
                </Text>
              </View>

              <ArrowRight size={14} color="#4C6584" />

              <View className="flex-1 items-center gap-1 rounded-2xl border border-white/[0.06] bg-abyss/50 px-2 py-3">
                <Flag size={15} color={MARITIME.spb} />
                <Text className="text-[8px] uppercase tracking-wider text-steel">Tujuan</Text>
                <Text className="text-[10px] font-semibold text-slate-200" numberOfLines={2}>
                  {movement.destination_port?.name ?? '—'}
                </Text>
                <Text className="text-[8px] text-steel" style={{ fontVariant: ['tabular-nums'] }}>
                  {movement.destination_port?.code ?? '—'}
                </Text>
              </View>
            </View>

            <View className="mt-3">
              <DetailRow
                label="Dermaga"
                value={movement.berth ? `${movement.berth.name}${movement.berth.code ? ` · ${movement.berth.code}` : ''}` : 'Belum ditentukan'}
                icon={<Anchor size={12} color="#4C6584" />}
              />
              <DetailRow
                label="Jenis"
                value={movement.movement_type_label}
                icon={<Navigation size={12} color="#4C6584" />}
              />
              <DetailRow
                label="Sandar"
                value={formatBerthMinutes(movement.duration_at_berth !== null ? movement.duration_at_berth * 60 : null)}
                icon={<Clock3 size={12} color="#4C6584" />}
                mono
              />
            </View>
          </Section>

          <Section
            eyebrow="Manifest"
            title="Muatan & Awak"
            icon={<Container size={16} color={MARITIME.harbor} />}
          >
            <View className="flex-row gap-2">
              <MetricBlock
                label="ABK"
                value={formatNumber(movement.crew_count)}
                icon={<Users size={14} color={MARITIME.radar} />}
                color={MARITIME.radar}
              />
              <MetricBlock
                label="Penumpang"
                value={formatNumber(movement.passenger_count)}
                icon={<UserRound size={14} color={MARITIME.spb} />}
                color={MARITIME.spb}
              />
              <MetricBlock
                label="Muatan"
                value={formatTonnage(movement.cargo_tonnage)}
                icon={<Container size={14} color={MARITIME.harbor} />}
                color={MARITIME.harbor}
              />
            </View>

            {movement.cargo_description ? (
              <View className="mt-3 rounded-2xl border border-white/[0.05] bg-abyss/50 p-3">
                <Text className="text-[8px] uppercase tracking-wider text-steel">
                  Deskripsi Muatan
                </Text>
                <Text className="mt-1 text-[11px] leading-5 text-slate-300">
                  {movement.cargo_description}
                </Text>
              </View>
            ) : null}

            <View className="mt-3">
              <DetailRow
                label="Nomor PKK"
                value={movement.reference_number ?? '—'}
                icon={<Hash size={12} color="#4C6584" />}
                mono
                copyValue={movement.reference_number}
              />
              <DetailRow
                label="Nomor SPB"
                value={movement.spb_number ?? '—'}
                icon={<FileText size={12} color="#4C6584" />}
                mono
                copyValue={movement.spb_number}
              />
              <DetailRow
                label="Tanggal SPB"
                value={formatDate(movement.spb_date)}
                icon={<CalendarDays size={12} color="#4C6584" />}
                mono
              />
              <DetailRow
                label="Voyage"
                value={movement.voyage_number ?? '—'}
                icon={<Route size={12} color="#4C6584" />}
                mono
              />
              <DetailRow
                label="Tujuan"
                value={movement.purpose ?? '—'}
                icon={<Navigation size={12} color="#4C6584" />}
              />
              <DetailRow
                label="Jadwal"
                value={movement.schedule ?? '—'}
                icon={<Clock3 size={12} color="#4C6584" />}
              />
            </View>

            <Button
              title={
                movement.reference_number
                  ? 'Salin Nomor PKK'
                  : movement.spb_number
                    ? 'Salin Nomor SPB'
                    : 'Identitas belum tersedia'
              }
              variant="secondary"
              size="sm"
              icon={<ClipboardCopy size={14} color="#E2E8F0" />}
              disabled={!movement.spb_number && !movement.reference_number}
              onPress={() => {
                void copyIdentity(movement);
              }}
              className="mt-3"
            />
          </Section>

          <Section
            eyebrow="Documents"
            title="Dokumen Kapal"
            icon={<FileText size={16} color={MARITIME.spb} />}
            action={
              <View className="rounded-full border border-spb/20 bg-spb/10 px-2 py-1">
                <Text className="text-[8px] font-semibold uppercase tracking-wider text-spb-soft">
                  {movement.documents?.length ?? 0} berkas
                </Text>
              </View>
            }
          >
            {movement.documents && movement.documents.length > 0 ? (
              movement.documents.map((document) => (
                <DocumentRow
                  key={document.id}
                  document={document}
                  downloading={downloadingId === document.id}
                  onDownload={() => {
                    void downloadDocument(document);
                  }}
                />
              ))
            ) : (
              <View className="items-center gap-2 rounded-2xl border border-dashed border-white/10 bg-white/[0.02] px-4 py-6">
                <FileText size={22} color="#4C6584" />
                <Text className="text-[11px] text-steel">
                  Belum ada dokumen yang terkait dengan pergerakan ini.
                </Text>
              </View>
            )}
          </Section>

          <Section
            eyebrow="Audit"
            title="Persetujuan & Catatan"
            icon={<ShieldCheck size={16} color={MARITIME.radar} />}
          >
            {movement.notes ? (
              <View className="mb-3 rounded-2xl border border-white/[0.05] bg-abyss/50 p-3">
                <Text className="text-[8px] uppercase tracking-wider text-steel">
                  Catatan Petugas
                </Text>
                <Text className="mt-1 text-[11px] leading-5 text-slate-300">
                  {movement.notes}
                </Text>
              </View>
            ) : null}

            <DetailRow
              label="Diajukan"
              value={formatDateTime(movement.submitted_at)}
              icon={<Send size={12} color="#4C6584" />}
              mono
            />
            <DetailRow
              label="Disetujui"
              value={formatDateTime(movement.approved_at)}
              icon={<CheckCircle2 size={12} color="#4C6584" />}
              mono
            />
            <DetailRow
              label="Oleh"
              value={
                movement.approved_by
                  ? `${movement.approved_by.name}${movement.approved_by.job_title ? ` · ${movement.approved_by.job_title}` : ''}`
                  : '—'
              }
              icon={<UserRound size={12} color="#4C6584" />}
            />
            <DetailRow
              label="Dibuat"
              value={formatDateTime(movement.created_at)}
              icon={<Clock3 size={12} color="#4C6584" />}
              mono
            />
            <DetailRow
              label="Diperbarui"
              value={formatDateTime(movement.updated_at)}
              icon={<Radio size={12} color="#4C6584" />}
              mono
            />
          </Section>

          {hasActions ? (
            <Section
              eyebrow="Actions"
              title="Tindakan Tersedia"
              icon={<ShieldCheck size={16} color={MARITIME.harbor} />}
            >
              <View className="flex-row flex-wrap gap-2">
                {canSubmit ? (
                  <Button
                    title={movement.status === 'rejected' ? 'Ajukan Ulang' : 'Ajukan SPB'}
                    size="sm"
                    icon={<Send size={14} color="#040914" />}
                    loading={isBusy && statusMutation.variables?.action === 'submit'}
                    disabled={isBusy}
                    onPress={() => runAction('submit')}
                    className="flex-1"
                  />
                ) : null}

                {canApprove ? (
                  <Button
                    title="Setujui SPB"
                    variant="success"
                    size="sm"
                    icon={<ShieldCheck size={14} color="#6EE7B7" />}
                    loading={isBusy && statusMutation.variables?.action === 'approve'}
                    disabled={isBusy}
                    onPress={() => runAction('approve')}
                    className="flex-1"
                  />
                ) : null}

                {canReject ? (
                  <Button
                    title="Tolak"
                    variant="warning"
                    size="sm"
                    icon={<XCircle size={14} color="#FFD166" />}
                    disabled={isBusy}
                    onPress={() => runAction('reject')}
                    className="flex-1"
                  />
                ) : null}

                {canComplete ? (
                  <Button
                    title="Tandai Selesai"
                    variant="success"
                    size="sm"
                    icon={<CheckCircle2 size={14} color="#6EE7B7" />}
                    loading={isBusy && statusMutation.variables?.action === 'complete'}
                    disabled={isBusy}
                    onPress={() => runAction('complete')}
                    className="flex-1"
                  />
                ) : null}

                {canCancel ? (
                  <Button
                    title="Batalkan"
                    variant="secondary"
                    size="sm"
                    icon={<XCircle size={14} color="#8BA6C9" />}
                    disabled={isBusy}
                    onPress={() => runAction('cancel')}
                    className="flex-1"
                  />
                ) : null}

                {canDelete ? (
                  <Button
                    title="Hapus PKK"
                    variant="danger"
                    size="sm"
                    icon={<Trash2 size={14} color="#FCA5B5" />}
                    disabled={isBusy || deleteMutation.isPending}
                    onPress={confirmDelete}
                    className="flex-1"
                  />
                ) : null}
              </View>

              {!capabilities.can_update_movements ? (
                <Text className="mt-2 text-[9px] leading-4 text-steel">
                  Akun Anda hanya memiliki akses baca. Tindakan mutasi memerlukan peran Port
                  Officer atau Super Admin.
                </Text>
              ) : null}
            </Section>
          ) : null}

          <View className="mt-5 items-center gap-1">
            <Waves size={14} color="#334155" />
            <Text className="text-[8px] uppercase tracking-[2px] text-steel/60">
              SIMKPL Maritime v2.0.0 · VTS Control
            </Text>
          </View>
        </View>
      </Animated.ScrollView>

      <ReasonModal
        visible={reasonAction === 'reject'}
        title="Tolak Pengajuan SPB"
        description={`Pengajuan ${movement.reference_number ?? 'PKK'} akan ditolak. Alasan wajib diisi dan akan terlihat oleh pengaju.`}
        placeholder="Contoh: Dokumen manifes muatan belum lengkap."
        confirmLabel="Tolak Pengajuan"
        destructive
        loading={statusMutation.isPending}
        onClose={() => setReasonAction(null)}
        onSubmit={(reason) => statusMutation.mutate({ action: 'reject', reason })}
      />

      <ReasonModal
        visible={reasonAction === 'cancel'}
        title="Batalkan Pergerakan"
        description={`Pergerakan ${movement.reference_number ?? 'PKK'} akan dibatalkan dan tidak dapat diproses lebih lanjut.`}
        placeholder="Catatan pembatalan (opsional)..."
        confirmLabel="Batalkan Pergerakan"
        destructive
        required={false}
        loading={statusMutation.isPending}
        onClose={() => setReasonAction(null)}
        onSubmit={(reason) =>
          statusMutation.mutate({ action: 'cancel', reason: reason || undefined })
        }
      />

      <GlassBottomSheet
        visible={deleteOpen}
        onClose={() => setDeleteOpen(false)}
        title="Hapus Pergerakan Kapal?"
        subtitle="Tindakan ini menghapus PKK dari daftar aktif. Data historis pada laporan tidak akan menampilkan pergerakan ini."
        footer={
          <View className="flex-row gap-2 px-5 pt-3">
            <Button
              title="Batal"
              variant="secondary"
              onPress={() => setDeleteOpen(false)}
              className="flex-1"
            />
            <Button
              title="Hapus Permanen"
              variant="danger"
              loading={deleteMutation.isPending}
              onPress={() => deleteMutation.mutate()}
              className="flex-1"
            />
          </View>
        }
      >
        <View className="items-center gap-3 px-5 pb-2 pt-1">
          <View className="h-16 w-16 items-center justify-center rounded-3xl border border-alert/25 bg-alert/10">
            <Trash2 size={28} color={MARITIME.alert} />
          </View>
          <Text className="text-center text-[11px] leading-5 text-mist">
            Anda akan menghapus{' '}
            <Text className="font-semibold text-slate-100">
              {movement.reference_number ?? 'pergerakan ini'}
            </Text>{' '}
            milik{' '}
            <Text className="font-semibold text-slate-100">
              {movement.vessel?.name ?? 'kapal'}
            </Text>
            . Pastikan data sudah tidak diperlukan.
          </Text>

          <View className="w-full rounded-2xl border border-white/[0.06] bg-abyss/50 p-3">
            <DetailRow label="Kapal" value={movement.vessel?.name ?? '—'} />
            <DetailRow label="Status" value={movement.status_label} />
            <DetailRow label="Pelabuhan" value={movement.port?.name ?? '—'} />
          </View>
        </View>
      </GlassBottomSheet>
    </View>
  );
}

const styles = StyleSheet.create({
  stickyBar: {
    position: 'absolute',
    top: 0,
    left: 0,
    right: 0,
    zIndex: 50,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(0, 229, 255, 0.2)',
  },
  headerOrbit1: {
    position: 'absolute',
    right: -70,
    top: -50,
    width: 230,
    height: 230,
    borderRadius: 115,
    borderWidth: 1,
    borderColor: 'rgba(0, 229, 255, 0.12)',
  },
  headerOrbit2: {
    position: 'absolute',
    right: -36,
    top: -16,
    width: 160,
    height: 160,
    borderRadius: 80,
    borderWidth: 1,
    borderColor: 'rgba(0, 229, 255, 0.09)',
  },
  headerOrbit3: {
    position: 'absolute',
    right: 10,
    top: 30,
    width: 80,
    height: 80,
    borderRadius: 40,
    backgroundColor: 'rgba(0, 229, 255, 0.05)',
  },
});
