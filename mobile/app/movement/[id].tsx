import { useMemo, useState, type ReactNode } from 'react';
import {
  ActivityIndicator,
  Pressable,
  RefreshControl,
  ScrollView,
  Text,
  View,
} from 'react-native';
import { router, useLocalSearchParams } from 'expo-router';
import { LinearGradient } from 'expo-linear-gradient';
import * as Clipboard from 'expo-clipboard';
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
  Info,
  MapPin,
  Navigation,
  Pencil,
  Radio,
  Route,
  RotateCcw,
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
} from 'lucide-react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { BottomSheet } from '@/components/ui/BottomSheet';
import { Button } from '@/components/ui/Button';
import { ReasonModal } from '@/components/ui/ReasonModal';
import { SectionCard } from '@/components/ui/SectionCard';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { ErrorState, ScreenLoader } from '@/components/ui/StateViews';
import { useAuth } from '@/context/AuthContext';
import { useFeedback } from '@/context/FeedbackContext';
import {
  invalidateMovementData,
  useMovementQuery,
} from '@/hooks/useMaritimeQueries';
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
  firstValidationError,
  normalizeApiError,
} from '@/services/api';
import { downloadVesselDocument } from '@/services/downloadService';
import { movementService } from '@/services/movementService';
import type {
  MovementStatus,
  StatusAction,
  TimelineStep,
  VesselDocument,
} from '@/types/maritime';

const DOCUMENT_STATUS_META: Record<
  string,
  { container: string; text: string; dot: string; label: string }
> = {
  valid: {
    container: 'border-emerald-400/25 bg-emerald-500/10',
    text: 'text-emerald-300',
    dot: 'bg-emerald-400',
    label: 'Berlaku',
  },
  expiring_soon: {
    container: 'border-amber-400/25 bg-amber-500/10',
    text: 'text-amber-300',
    dot: 'bg-amber-400',
    label: 'Segera Berakhir',
  },
  expired: {
    container: 'border-rose-400/25 bg-rose-500/10',
    text: 'text-rose-300',
    dot: 'bg-rose-400',
    label: 'Kedaluwarsa',
  },
  revoked: {
    container: 'border-slate-400/25 bg-slate-500/10',
    text: 'text-slate-300',
    dot: 'bg-slate-400',
    label: 'Dicabut',
  },
};

const STATUS_DESCRIPTION: Record<MovementStatus, string> = {
  draft: 'PKK masih berupa draft. Lengkapi data lalu ajukan untuk persetujuan SPB.',
  pending: 'Pengajuan SPB sedang menunggu persetujuan petugas berwenang.',
  approved: 'SPB telah disetujui. Kapal dapat melanjutkan kegiatan di pelabuhan.',
  rejected: 'Pengajuan SPB ditolak. Periksa alasan penolakan lalu perbaiki data.',
  completed: 'Pergerakan kapal telah selesai dan seluruh kegiatan tercatat.',
  cancelled: 'Pergerakan kapal dibatalkan dan tidak lagi diproses.',
};

function DetailRow({
  label,
  value,
  icon,
  copyValue,
}: {
  label: string;
  value: string;
  icon?: ReactNode;
  copyValue?: string | null;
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
    <View className="flex-row items-center gap-3 border-b border-white/[0.05] py-2.5 last:border-b-0">
      {icon ? (
        <View className="h-7 w-7 items-center justify-center rounded-lg border border-white/[0.06] bg-white/[0.03]">
          {icon}
        </View>
      ) : null}
      <Text className="w-28 text-[11px] text-slate-500">{label}</Text>
      <Text className="flex-1 text-right text-[11px] font-medium text-slate-300">
        {value}
      </Text>
      {copyValue ? (
        <Pressable onPress={() => void copy()} hitSlop={8} accessibilityLabel={`Salin ${label}`}>
          <ClipboardCopy size={13} color="#475569" />
        </Pressable>
      ) : null}
    </View>
  );
}

function Timeline({ steps }: { steps: TimelineStep[] }) {
  return (
    <View>
      {steps.map((step, index) => {
        const isLast = index === steps.length - 1;
        const recorded = step.is_recorded;
        const actual = step.kind === 'actual';

        return (
          <View key={step.key} className="flex-row gap-3">
            <View className="items-center">
              <View
                className={cn(
                  'h-8 w-8 items-center justify-center rounded-full border',
                  recorded
                    ? actual
                      ? 'border-emerald-400/35 bg-emerald-500/15'
                      : 'border-cyan-400/35 bg-cyan-500/15'
                    : 'border-dashed border-white/15 bg-white/[0.02]',
                )}
              >
                {recorded ? (
                  <CheckCircle2 size={15} color={actual ? '#34D399' : '#22D3EE'} />
                ) : (
                  <Clock3 size={13} color="#475569" />
                )}
              </View>

              {!isLast ? (
                <View
                  className={cn(
                    'my-1 w-px flex-1',
                    recorded ? 'bg-cyan-400/25' : 'bg-white/[0.08]',
                  )}
                  style={{ minHeight: 30 }}
                />
              ) : null}
            </View>

            <View className={cn('flex-1 pb-4', isLast && 'pb-0')}>
              <View className="flex-row items-center gap-2">
                <Text
                  className={cn(
                    'text-xs font-bold tracking-wide',
                    recorded ? 'text-slate-100' : 'text-slate-500',
                  )}
                >
                  {step.label}
                </Text>
                <View
                  className={cn(
                    'rounded-full border px-1.5 py-0.5',
                    actual
                      ? 'border-emerald-400/20 bg-emerald-500/10'
                      : 'border-white/10 bg-white/[0.04]',
                  )}
                >
                  <Text
                    className={cn(
                      'text-[8px] font-semibold uppercase tracking-wider',
                      actual ? 'text-emerald-300' : 'text-slate-500',
                    )}
                  >
                    {actual ? 'Aktual' : 'Rencana'}
                  </Text>
                </View>
              </View>
              <Text className="mt-0.5 text-[10px] text-slate-500">{step.caption}</Text>
              <Text
                className={cn(
                  'mt-1 text-xs font-medium',
                  recorded ? 'text-slate-300' : 'text-slate-600',
                )}
              >
                {recorded ? formatDateTime(step.time) : 'Belum dicatat'}
              </Text>
            </View>
          </View>
        );
      })}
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
  const meta = DOCUMENT_STATUS_META[document.status] ?? DOCUMENT_STATUS_META.valid;

  return (
    <View className="mb-2.5 rounded-2xl border border-white/[0.06] bg-navy-950/50 p-3.5">
      <View className="flex-row items-start gap-3">
        <View className="h-9 w-9 items-center justify-center rounded-xl border border-cyan-400/20 bg-cyan-500/10">
          <FileText size={16} color="#22D3EE" />
        </View>

        <View className="flex-1">
          <Text className="text-xs font-semibold text-slate-100" numberOfLines={1}>
            {document.title}
          </Text>
          <Text className="mt-0.5 text-[10px] text-slate-500" numberOfLines={1}>
            {document.type_label} · {document.document_number}
          </Text>
          <View className="mt-1.5 flex-row flex-wrap items-center gap-1.5">
            <View className={cn('flex-row items-center gap-1 rounded-full border px-2 py-0.5', meta.container)}>
              <View className={cn('h-1.5 w-1.5 rounded-full', meta.dot)} />
              <Text className={cn('text-[9px] font-semibold uppercase tracking-wide', meta.text)}>
                {document.status_label || meta.label}
              </Text>
            </View>
            <Text className="text-[9px] text-slate-600">{document.file_size_label}</Text>
            {document.expires_at ? (
              <Text className="text-[9px] text-slate-600">
                Berlaku s.d. {formatDate(document.expires_at)}
              </Text>
            ) : null}
          </View>
        </View>

        <Pressable
          onPress={onDownload}
          disabled={downloading}
          accessibilityLabel={`Unduh ${document.title}`}
          className="h-9 w-9 items-center justify-center rounded-xl border border-emerald-400/25 bg-emerald-500/10"
          style={{ opacity: downloading ? 0.6 : 1 }}
        >
          {downloading ? (
            <ActivityIndicator size="small" color="#6EE7B7" />
          ) : (
            <Download size={15} color="#6EE7B7" />
          )}
        </Pressable>
      </View>
    </View>
  );
}

export default function MovementDetailScreen() {
  const params = useLocalSearchParams<{ id?: string | string[] }>();
  const rawId = Array.isArray(params.id) ? params.id[0] : params.id;
  const parsedId = Number(rawId);
  const movementId = Number.isFinite(parsedId) && parsedId > 0 ? parsedId : null;

  const { capabilities } = useAuth();
  const { showToast } = useFeedback();
  const queryClient = useQueryClient();
  const now = useNow(30_000);

  const movementQuery = useMovementQuery(movementId);
  const movement = movementQuery.data;

  const [deleteOpen, setDeleteOpen] = useState(false);
  const [reasonAction, setReasonAction] = useState<'reject' | 'cancel' | null>(null);
  const [downloadingId, setDownloadingId] = useState<number | null>(null);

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

  const copy = async (label: string, value: string | null | undefined) => {
    if (!value) {
      showToast(`${label} belum tersedia.`, 'warning');
      return;
    }

    await Clipboard.setStringAsync(value);
    showToast(`${label} disalin ke clipboard.`, 'success');
  };

  const downloadDocument = async (document: VesselDocument) => {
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
  };

  const confirmDelete = () => {
    if (!capabilities.is_admin) {
      showToast('Hanya Super Admin yang dapat menghapus pergerakan.', 'error');
      return;
    }

    setDeleteOpen(true);
  };

  if (movementId === null) {
    return (
      <SafeAreaView className="flex-1 bg-navy-950">
        <View className="flex-row items-center gap-3 px-5 py-4">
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
      </SafeAreaView>
    );
  }

  if (movementQuery.isLoading) {
    return <ScreenLoader label="Memuat detail pergerakan..." />;
  }

  if (movementQuery.isError || !movement) {
    return (
      <SafeAreaView className="flex-1 bg-navy-950">
        <View className="flex-row items-center gap-3 px-5 py-4">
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
      </SafeAreaView>
    );
  }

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

  const hasActions = canSubmit || canApprove || canReject || canComplete || canCancel;
  const isBusy = statusMutation.isPending;

  const runAction = (action: StatusAction) => {
    if (action === 'reject' || action === 'cancel') {
      setReasonAction(action);
      return;
    }

    statusMutation.mutate({ action });
  };

  return (
    <SafeAreaView className="flex-1 bg-navy-950" edges={['top']}>
      <View className="flex-row items-center justify-between gap-3 px-5 pb-3 pt-2">
        <View className="flex-row items-center gap-3">
          <Pressable
            onPress={() => router.back()}
            accessibilityLabel="Kembali"
            className="h-10 w-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
          >
            <ArrowLeft size={18} color="#CBD5E1" />
          </Pressable>
          <View>
            <Text className="text-[10px] font-semibold uppercase tracking-widest text-cyan-300/80">
              Detail Pergerakan
            </Text>
            <Text className="text-sm font-semibold text-white">
              {movement.reference_number ?? `PKK #${movement.id}`}
            </Text>
          </View>
        </View>

        <View className="flex-row items-center gap-2">
          <Pressable
            onPress={() => {
              void movementQuery.refetch();
            }}
            accessibilityLabel="Segarkan detail"
            className="h-10 w-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
          >
            {movementQuery.isRefetching ? (
              <ActivityIndicator size="small" color="#22D3EE" />
            ) : (
              <RotateCcw size={16} color="#CBD5E1" />
            )}
          </Pressable>

          {canEdit ? (
            <Pressable
              onPress={() => router.push(`/movement/form?id=${movement.id}`)}
              accessibilityLabel="Ubah pergerakan"
              className="h-10 w-10 items-center justify-center rounded-2xl border border-cyan-400/25 bg-cyan-500/10"
            >
              <Pencil size={16} color="#67E8F9" />
            </Pressable>
          ) : null}
        </View>
      </View>

      <ScrollView
        className="flex-1"
        contentContainerStyle={{ paddingHorizontal: 20, paddingBottom: 40 }}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={movementQuery.isRefetching}
            onRefresh={() => {
              void movementQuery.refetch();
            }}
            tintColor="#22D3EE"
            colors={['#22D3EE']}
            progressBackgroundColor="#0E1728"
          />
        }
      >
        <LinearGradient
          colors={
            isArrival
              ? ['#0E7490', '#155E75', '#1B3A5C']
              : ['#5B21B6', '#4C1D95', '#1B3A5C']
          }
          start={{ x: 0, y: 0 }}
          end={{ x: 1, y: 1 }}
          style={{ borderRadius: 28, padding: 20 }}
        >
          <View className="flex-row items-center justify-between gap-2">
            <StatusBadge status={movement.status} label={movement.status_label} />
            <View className="flex-row items-center gap-1 rounded-full border border-white/20 bg-white/10 px-2.5 py-1">
              {isArrival ? (
                <Navigation size={11} color="#E0F2FE" />
              ) : (
                <Send size={11} color="#EDE9FE" />
              )}
              <Text className="text-[9px] font-bold uppercase tracking-wider text-white/90">
                {movement.movement_type_label}
              </Text>
            </View>
          </View>

          <View className="mt-4 flex-row items-start gap-3">
            <View className="h-12 w-12 items-center justify-center rounded-2xl border border-white/20 bg-white/10">
              <Ship size={24} color="#FFFFFF" />
            </View>
            <View className="flex-1">
              <Text className="text-xl font-bold text-white" numberOfLines={2}>
                {movement.vessel?.name ?? 'Kapal tanpa nama'}
              </Text>
              <Text className="mt-0.5 text-[11px] text-white/70" numberOfLines={1}>
                {movement.vessel?.imo_number ? `IMO ${movement.vessel.imo_number}` : 'IMO belum terdaftar'}
                {movement.vessel?.call_sign ? ` · ${movement.vessel.call_sign}` : ''}
                {movement.vessel?.type_label ? ` · ${movement.vessel.type_label}` : ''}
              </Text>
            </View>
          </View>

          <View className="mt-4 flex-row items-center gap-2 rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5">
            <Route size={15} color="#E0F2FE" />
            <Text className="flex-1 text-xs font-medium text-white" numberOfLines={2}>
              {movement.route_label}
            </Text>
            <ChevronRight size={15} color="rgba(255,255,255,0.5)" />
          </View>

          <View className="mt-3 flex-row flex-wrap gap-2">
            <View className="rounded-full border border-white/15 bg-white/10 px-2.5 py-1">
              <Text className="text-[9px] font-medium text-white/85">
                {movement.port?.name ?? 'Pelabuhan'}
              </Text>
            </View>
            {movement.berth?.name ? (
              <View className="rounded-full border border-white/15 bg-white/10 px-2.5 py-1">
                <Text className="text-[9px] font-medium text-white/85">
                  {movement.berth.name}
                </Text>
              </View>
            ) : null}
            {movement.is_berthed ? (
              <View className="flex-row items-center gap-1 rounded-full border border-emerald-200/25 bg-emerald-300/15 px-2.5 py-1">
                <View className="h-1.5 w-1.5 rounded-full bg-emerald-300" />
                <Text className="text-[9px] font-semibold text-emerald-50">
                  Sandar {liveDuration}
                </Text>
              </View>
            ) : null}
          </View>

          <View className="mt-4 flex-row gap-2">
            <View className="flex-1 rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5">
              <View className="flex-row items-center gap-1">
                <CalendarClock size={10} color="rgba(255,255,255,0.6)" />
                <Text className="text-[8px] uppercase tracking-wider text-white/60">ETA</Text>
              </View>
              <Text className="mt-0.5 text-[11px] font-semibold text-white">
                {formatDateTime(movement.arrival_at)}
              </Text>
            </View>
            <View className="flex-1 rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5">
              <View className="flex-row items-center gap-1">
                <CalendarDays size={10} color="rgba(255,255,255,0.6)" />
                <Text className="text-[8px] uppercase tracking-wider text-white/60">ETD</Text>
              </View>
              <Text className="mt-0.5 text-[11px] font-semibold text-white">
                {formatDateTime(movement.departure_at)}
              </Text>
            </View>
          </View>
        </LinearGradient>

        <View className="mt-3 flex-row items-start gap-2 rounded-2xl border border-white/[0.07] bg-white/[0.025] p-3.5">
          <Info size={15} color="#67E8F9" />
          <Text className="flex-1 text-[11px] leading-5 text-slate-400">
            {STATUS_DESCRIPTION[movement.status]}
          </Text>
        </View>

        {movement.status === 'rejected' && movement.rejection_reason ? (
          <View className="mt-3 flex-row items-start gap-2 rounded-2xl border border-rose-400/25 bg-rose-500/10 p-3.5">
            <TriangleAlert size={16} color="#FB7185" />
            <View className="flex-1">
              <Text className="text-[10px] font-semibold uppercase tracking-wide text-rose-300">
                Alasan Penolakan
              </Text>
              <Text className="mt-1 text-xs leading-5 text-rose-100">
                {movement.rejection_reason}
              </Text>
            </View>
          </View>
        ) : null}

        {hasActions ? (
          <View className="mt-4 gap-2">
            <Text className="text-[10px] font-semibold uppercase tracking-widest text-slate-500">
              Tindakan Tersedia
            </Text>

            <View className="flex-row flex-wrap gap-2">
              {canSubmit ? (
                <Button
                  title={movement.status === 'rejected' ? 'Ajukan Ulang' : 'Ajukan SPB'}
                  size="sm"
                  icon={<Send size={14} color="#06101F" />}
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
                  icon={<XCircle size={14} color="#FCD34D" />}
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
                  icon={<XCircle size={14} color="#94A3B8" />}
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
                  icon={<Trash2 size={14} color="#FDA4AF" />}
                  disabled={isBusy || deleteMutation.isPending}
                  onPress={confirmDelete}
                  className="flex-1"
                />
              ) : null}
            </View>

            {!capabilities.can_update_movements ? (
              <Text className="text-[10px] leading-4 text-slate-600">
                Akun Anda hanya memiliki akses baca. Tindakan mutasi memerlukan peran Port Officer
                atau Super Admin.
              </Text>
            ) : null}
          </View>
        ) : null}

        <View className="mt-4">
          <SectionCard
            title="Jadwal & Timeline"
            subtitle="Rencana dan realisasi pergerakan kapal"
            icon={<CalendarClock size={17} color="#22D3EE" />}
          >
            <Timeline steps={movement.timeline} />

            {movement.duration_at_berth_label ? (
              <View className="mt-3 flex-row items-center gap-2 rounded-2xl border border-emerald-400/15 bg-emerald-500/[0.06] px-3 py-2.5">
                <Clock3 size={14} color="#34D399" />
                <Text className="flex-1 text-[11px] text-emerald-200">
                  Durasi tambat tercatat {movement.duration_at_berth_label}
                </Text>
              </View>
            ) : null}
          </SectionCard>
        </View>

        <View className="mt-3">
          <SectionCard
            title="Rute Pelayaran"
            subtitle="Pelabuhan asal, singgah, dan tujuan"
            icon={<Compass size={17} color="#C4B5FD" />}
          >
            <View className="flex-row items-center gap-2">
              <View className="flex-1 items-center gap-1 rounded-2xl border border-white/[0.06] bg-navy-950/50 px-2 py-3">
                <Globe2 size={15} color="#A78BFA" />
                <Text className="text-[8px] uppercase tracking-wider text-slate-500">Asal</Text>
                <Text className="text-[10px] font-semibold text-slate-300" numberOfLines={2}>
                  {movement.origin_port?.name ?? '—'}
                </Text>
              </View>

              <ArrowRight size={14} color="#475569" />

              <View className="flex-1 items-center gap-1 rounded-2xl border border-cyan-400/20 bg-cyan-500/[0.07] px-2 py-3">
                <MapPin size={15} color="#22D3EE" />
                <Text className="text-[8px] uppercase tracking-wider text-cyan-300/70">
                  Singgah
                </Text>
                <Text className="text-[10px] font-semibold text-cyan-100" numberOfLines={2}>
                  {movement.port?.name ?? '—'}
                </Text>
              </View>

              <ArrowRight size={14} color="#475569" />

              <View className="flex-1 items-center gap-1 rounded-2xl border border-white/[0.06] bg-navy-950/50 px-2 py-3">
                <Flag size={15} color="#FCD34D" />
                <Text className="text-[8px] uppercase tracking-wider text-slate-500">Tujuan</Text>
                <Text className="text-[10px] font-semibold text-slate-300" numberOfLines={2}>
                  {movement.destination_port?.name ?? '—'}
                </Text>
              </View>
            </View>

            <View className="mt-3 gap-2">
              <View className="flex-row items-center gap-2">
                <Anchor size={12} color="#64748B" />
                <Text className="flex-1 text-[11px] text-slate-500">Dermaga</Text>
                <Text className="text-[11px] font-medium text-slate-300">
                  {movement.berth?.name ?? 'Belum ditentukan'}
                </Text>
              </View>
              <View className="flex-row items-center gap-2">
                <Building2 size={12} color="#64748B" />
                <Text className="flex-1 text-[11px] text-slate-500">Agen pelayaran</Text>
                <Text className="text-[11px] font-medium text-slate-300">
                  {movement.shipping_agency?.name ?? movement.vessel?.shipping_agency?.name ?? '—'}
                </Text>
              </View>
              <View className="flex-row items-center gap-2">
                <Ruler size={12} color="#64748B" />
                <Text className="flex-1 text-[11px] text-slate-500">Kapal</Text>
                <Text className="text-[11px] font-medium text-slate-300">
                  {movement.vessel?.flag ?? '—'}
                  {movement.vessel?.gross_tonnage
                    ? ` · GT ${formatNumber(movement.vessel.gross_tonnage)}`
                    : ''}
                </Text>
              </View>
            </View>
          </SectionCard>
        </View>

        <View className="mt-3">
          <SectionCard
            title="Data Pergerakan"
            subtitle="Nomor dokumen, nakhoda, dan awak kapal"
            icon={<Hash size={17} color="#FCD34D" />}
          >
            <DetailRow
              label="Nomor PKK"
              value={movement.reference_number ?? '—'}
              icon={<Hash size={12} color="#64748B" />}
              copyValue={movement.reference_number}
            />
            <DetailRow
              label="Nomor SPB"
              value={movement.spb_number ?? '—'}
              icon={<FileText size={12} color="#64748B" />}
              copyValue={movement.spb_number}
            />
            <DetailRow
              label="Tanggal SPB"
              value={formatDate(movement.spb_date)}
              icon={<CalendarDays size={12} color="#64748B" />}
            />
            <DetailRow
              label="Voyage"
              value={movement.voyage_number ?? '—'}
              icon={<Route size={12} color="#64748B" />}
            />
            <DetailRow
              label="Nakhoda"
              value={movement.captain_name ?? movement.vessel?.master_name ?? '—'}
              icon={<UserRound size={12} color="#64748B" />}
            />
            <DetailRow
              label="Jadwal"
              value={movement.schedule ?? '—'}
              icon={<Clock3 size={12} color="#64748B" />}
            />
            <DetailRow
              label="Tujuan"
              value={movement.purpose ?? '—'}
              icon={<Navigation size={12} color="#64748B" />}
            />
          </SectionCard>
        </View>

        <View className="mt-3">
          <SectionCard
            title="Muatan & Awak"
            subtitle="Data operasional kapal saat ini"
            icon={<Container size={17} color="#FBBF24" />}
          >
            <View className="flex-row gap-2">
              <View className="flex-1 items-center gap-1 rounded-2xl border border-white/[0.06] bg-navy-950/50 py-3">
                <Users size={16} color="#22D3EE" />
                <Text className="text-lg font-bold text-slate-100">
                  {formatNumber(movement.crew_count)}
                </Text>
                <Text className="text-[8px] uppercase tracking-wider text-slate-500">ABK</Text>
              </View>
              <View className="flex-1 items-center gap-1 rounded-2xl border border-white/[0.06] bg-navy-950/50 py-3">
                <UserRound size={16} color="#C4B5FD" />
                <Text className="text-lg font-bold text-slate-100">
                  {formatNumber(movement.passenger_count)}
                </Text>
                <Text className="text-[8px] uppercase tracking-wider text-slate-500">
                  Penumpang
                </Text>
              </View>
              <View className="flex-1 items-center gap-1 rounded-2xl border border-amber-400/20 bg-amber-500/[0.07] py-3">
                <Container size={16} color="#FCD34D" />
                <Text className="text-base font-bold text-amber-200" numberOfLines={1}>
                  {formatTonnage(movement.cargo_tonnage)}
                </Text>
                <Text className="text-[8px] uppercase tracking-wider text-amber-300/70">
                  Muatan
                </Text>
              </View>
            </View>

            {movement.cargo_description ? (
              <View className="mt-3 rounded-2xl border border-white/[0.05] bg-navy-950/50 p-3">
                <Text className="text-[9px] uppercase tracking-wider text-slate-500">
                  Deskripsi Muatan
                </Text>
                <Text className="mt-1 text-xs leading-5 text-slate-300">
                  {movement.cargo_description}
                </Text>
              </View>
            ) : null}
          </SectionCard>
        </View>

        <View className="mt-3">
          <SectionCard
            title="Dokumen Kapal"
            subtitle={`${movement.documents?.length ?? 0} dokumen terkait PKK ini`}
            icon={<FileText size={17} color="#34D399" />}
            action={
              capabilities.can_download_documents ? (
                <View className="rounded-full border border-emerald-400/20 bg-emerald-500/10 px-2 py-1">
                  <Text className="text-[8px] font-semibold uppercase tracking-wider text-emerald-300">
                    Unduh Tersedia
                  </Text>
                </View>
              ) : null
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
                <FileText size={22} color="#475569" />
                <Text className="text-xs text-slate-500">
                  Belum ada dokumen yang terkait dengan pergerakan ini.
                </Text>
              </View>
            )}
          </SectionCard>
        </View>

        <View className="mt-3">
          <SectionCard
            title="Catatan & Persetujuan"
            subtitle="Jejak audit pengajuan SPB"
            icon={<ShieldCheck size={17} color="#67E8F9" />}
          >
            {movement.notes ? (
              <View className="mb-3 rounded-2xl border border-white/[0.05] bg-navy-950/50 p-3">
                <Text className="text-[9px] uppercase tracking-wider text-slate-500">
                  Catatan Petugas
                </Text>
                <Text className="mt-1 text-xs leading-5 text-slate-300">{movement.notes}</Text>
              </View>
            ) : null}

            <DetailRow
              label="Diajukan"
              value={formatDateTime(movement.submitted_at)}
              icon={<Send size={12} color="#64748B" />}
            />
            <DetailRow
              label="Disetujui"
              value={formatDateTime(movement.approved_at)}
              icon={<CheckCircle2 size={12} color="#64748B" />}
            />
            <DetailRow
              label="Oleh"
              value={
                movement.approved_by
                  ? `${movement.approved_by.name}${movement.approved_by.job_title ? ` · ${movement.approved_by.job_title}` : ''}`
                  : '—'
              }
              icon={<UserRound size={12} color="#64748B" />}
            />
            <DetailRow
              label="Dibuat"
              value={formatDateTime(movement.created_at)}
              icon={<Clock3 size={12} color="#64748B" />}
            />
            <DetailRow
              label="Diperbarui"
              value={formatDateTime(movement.updated_at)}
              icon={<Radio size={12} color="#64748B" />}
            />
          </SectionCard>
        </View>

        <View className="mt-4 items-center gap-1">
          <Waves size={14} color="#334155" />
          <Text className="text-[10px] uppercase tracking-widest text-slate-700">
            SIMKPL Maritime · Data real-time
          </Text>
        </View>
      </ScrollView>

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

      <BottomSheet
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
          <View className="h-16 w-16 items-center justify-center rounded-3xl border border-rose-400/25 bg-rose-500/10">
            <Trash2 size={28} color="#FB7185" />
          </View>
          <Text className="text-center text-xs leading-5 text-slate-400">
            Anda akan menghapus{' '}
            <Text className="font-semibold text-slate-200">
              {movement.reference_number ?? 'pergerakan ini'}
            </Text>{' '}
            milik{' '}
            <Text className="font-semibold text-slate-200">
              {movement.vessel?.name ?? 'kapal'}
            </Text>
            . Pastikan data sudah tidak diperlukan.
          </Text>

          <View className="w-full rounded-2xl border border-white/[0.06] bg-navy-950/50 p-3">
            <DetailRow label="Kapal" value={movement.vessel?.name ?? '—'} />
            <DetailRow label="Status" value={movement.status_label} />
            <DetailRow label="Pelabuhan" value={movement.port?.name ?? '—'} />
          </View>
        </View>
      </BottomSheet>
    </SafeAreaView>
  );
}
