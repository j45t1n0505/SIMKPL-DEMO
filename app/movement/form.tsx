import { useEffect, useMemo, useRef, useState } from 'react';
import {
  Alert,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  Text,
  View,
} from 'react-native';
import { router, useLocalSearchParams } from 'expo-router';
import {
  Anchor,
  ArrowLeft,
  CalendarClock,
  Check,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  Clock3,
  Compass,
  Container,
  FileText,
  Hash,
  Info,
  MapPin,
  Navigation,
  Route,
  Save,
  Send,
  Ship,
  TriangleAlert,
  UserRound,
  Users,
} from 'lucide-react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useQueryClient } from '@tanstack/react-query';

import { Button } from '@/components/ui/Button';
import { DateTimeField } from '@/components/ui/DateTimeField';
import { SectionCard } from '@/components/ui/SectionCard';
import {
  SelectField,
  type SelectOptionItem,
} from '@/components/ui/SelectField';
import { ErrorState, ScreenLoader } from '@/components/ui/StateViews';
import { TextField } from '@/components/ui/TextField';
import { useAuth } from '@/context/AuthContext';
import { useFeedback } from '@/context/FeedbackContext';
import {
  invalidateMovementData,
  useMasterDataQuery,
  useMovementQuery,
} from '@/hooks/useMaritimeQueries';
import { cn } from '@/lib/cn';
import {
  formatDateTime,
  formatNumber,
  formatTonnage,
} from '@/lib/format';
import {
  firstValidationError,
  normalizeApiError,
} from '@/services/api';
import { movementService } from '@/services/movementService';
import type {
  MovementMutationPayload,
  MovementType,
  Vessel,
  VesselMovement,
} from '@/types/maritime';

const STEPS = [
  {
    title: 'Kapal',
    subtitle: 'Identitas & voyage',
    icon: Ship,
  },
  {
    title: 'Jadwal',
    subtitle: 'Rute & waktu',
    icon: CalendarClock,
  },
  {
    title: 'Muatan',
    subtitle: 'Kargo & catatan',
    icon: Container,
  },
] as const;

const FIELD_STEPS: Record<string, number> = {
  vessel_id: 0,
  movement_type: 0,
  shipping_agency_id: 0,
  voyage_number: 0,
  captain_name: 0,
  purpose: 0,
  port_id: 1,
  berth_id: 1,
  origin_port_id: 1,
  destination_port_id: 1,
  spb_date: 1,
  arrival_at: 1,
  departure_at: 1,
  actual_arrival_at: 1,
  berthed_at: 1,
  actual_departure_at: 1,
  crew_count: 2,
  passenger_count: 2,
  cargo_description: 2,
  cargo_tonnage: 2,
  notes: 2,
};

interface FormState {
  vesselId: number | null;
  shippingAgencyId: number | null;
  movementType: MovementType;
  voyageNumber: string;
  captainName: string;
  purpose: string;
  portId: number | null;
  berthId: number | null;
  originPortId: number | null;
  destinationPortId: number | null;
  spbDate: string | null;
  arrivalAt: string | null;
  departureAt: string | null;
  actualArrivalAt: string | null;
  berthedAt: string | null;
  actualDepartureAt: string | null;
  crewCount: string;
  passengerCount: string;
  cargoDescription: string;
  cargoTonnage: string;
  notes: string;
}

const EMPTY_FORM: FormState = {
  vesselId: null,
  shippingAgencyId: null,
  movementType: 'arrival',
  voyageNumber: '',
  captainName: '',
  purpose: '',
  portId: null,
  berthId: null,
  originPortId: null,
  destinationPortId: null,
  spbDate: null,
  arrivalAt: null,
  departureAt: null,
  actualArrivalAt: null,
  berthedAt: null,
  actualDepartureAt: null,
  crewCount: '',
  passengerCount: '',
  cargoDescription: '',
  cargoTonnage: '',
  notes: '',
};

function toFormState(movement: VesselMovement): FormState {
  return {
    vesselId: movement.vessel?.id ?? null,
    shippingAgencyId:
      movement.shipping_agency?.id ??
      movement.vessel?.shipping_agency_id ??
      null,
    movementType: movement.movement_type ?? 'arrival',
    voyageNumber: movement.voyage_number ?? '',
    captainName: movement.captain_name ?? '',
    purpose: movement.purpose ?? '',
    portId: movement.port?.id ?? null,
    berthId: movement.berth?.id ?? null,
    originPortId: movement.origin_port?.id ?? null,
    destinationPortId: movement.destination_port?.id ?? null,
    spbDate: movement.spb_date ?? null,
    arrivalAt: movement.arrival_at ?? null,
    departureAt: movement.departure_at ?? null,
    actualArrivalAt: movement.actual_arrival_at ?? null,
    berthedAt: movement.berthed_at ?? null,
    actualDepartureAt: movement.actual_departure_at ?? null,
    crewCount: movement.crew_count > 0 ? String(movement.crew_count) : '',
    passengerCount:
      movement.passenger_count > 0 ? String(movement.passenger_count) : '',
    cargoDescription: movement.cargo_description ?? '',
    cargoTonnage: movement.cargo_tonnage !== null ? String(movement.cargo_tonnage) : '',
    notes: movement.notes ?? '',
  };
}

function trimOrNull(value: string): string | null {
  const trimmed = value.trim();

  return trimmed.length > 0 ? trimmed : null;
}

function parseInteger(value: string): number | null {
  const digits = value.replace(/[^\d]/g, '');

  if (!digits) {
    return null;
  }

  const parsed = Number.parseInt(digits, 10);

  return Number.isFinite(parsed) ? parsed : null;
}

function parseDecimal(value: string): number | null {
  const normalized = value.replace(',', '.').replace(/[^\d.]/g, '');

  if (!normalized || normalized === '.') {
    return null;
  }

  const parsed = Number.parseFloat(normalized);

  return Number.isFinite(parsed) ? parsed : null;
}

function isBefore(first: string | null, second: string | null): boolean {
  if (!first || !second) {
    return false;
  }

  const firstTime = Date.parse(first);
  const secondTime = Date.parse(second);

  if (Number.isNaN(firstTime) || Number.isNaN(secondTime)) {
    return false;
  }

  return secondTime < firstTime;
}

export default function MovementFormScreen() {
  const params = useLocalSearchParams<{ id?: string | string[] }>();
  const rawId = Array.isArray(params.id) ? params.id[0] : params.id;
  const parsedId = Number(rawId);
  const editId = Number.isFinite(parsedId) && parsedId > 0 ? parsedId : null;
  const isEditing = editId !== null;

  const { capabilities } = useAuth();
  const { showToast } = useFeedback();
  const queryClient = useQueryClient();
  const scrollRef = useRef<ScrollView>(null);

  const masterDataQuery = useMasterDataQuery();
  const movementQuery = useMovementQuery(editId);

  const [form, setForm] = useState<FormState>(EMPTY_FORM);
  const [initialSnapshot, setInitialSnapshot] = useState(JSON.stringify(EMPTY_FORM));
  const [hydrated, setHydrated] = useState(!isEditing);
  const [step, setStep] = useState(0);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [submitError, setSubmitError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    setHydrated(!isEditing);
    setStep(0);
    setErrors({});
    setSubmitError(null);

    if (!isEditing) {
      setForm(EMPTY_FORM);
      setInitialSnapshot(JSON.stringify(EMPTY_FORM));
    }
  }, [editId, isEditing]);

  useEffect(() => {
    if (!isEditing || hydrated) {
      return;
    }

    const movement = movementQuery.data;

    if (!movement) {
      return;
    }

    const next = toFormState(movement);
    setForm(next);
    setInitialSnapshot(JSON.stringify(next));
    setHydrated(true);
  }, [hydrated, isEditing, movementQuery.data]);

  const master = masterDataQuery.data;

  const vesselOptions = useMemo<SelectOptionItem[]>(
    () =>
      (master?.vessels ?? []).map((vessel) => ({
        value: vessel.id,
        label: vessel.name,
        description: [
          vessel.imo_number ? `IMO ${vessel.imo_number}` : null,
          vessel.type_label,
          vessel.shipping_agency?.name ?? null,
        ]
          .filter(Boolean)
          .join(' • '),
        badge: vessel.flag,
      })),
    [master],
  );

  const agencyOptions = useMemo<SelectOptionItem[]>(
    () =>
      (master?.shipping_agencies ?? []).map((agency) => ({
        value: agency.id,
        label: agency.name,
        description: `${agency.city} • ${agency.code}`,
      })),
    [master],
  );

  const portOptions = useMemo<SelectOptionItem[]>(
    () =>
      (master?.ports ?? []).map((port) => ({
        value: port.id,
        label: port.name,
        description: `${port.city}, ${port.province} • ${port.code}`,
        badge: port.type_label,
      })),
    [master],
  );

  const berthOptions = useMemo<SelectOptionItem[]>(
    () =>
      (master?.berths ?? [])
        .filter((berth) => !form.portId || berth.port_id === form.portId)
        .map((berth) => ({
          value: berth.id,
          label: berth.name,
          description: [
            berth.port?.name ?? null,
            berth.type_label,
            berth.length_m ? `Panjang ${formatNumber(berth.length_m, 0)} m` : null,
            berth.depth_m ? `Draft ${formatNumber(berth.depth_m, 1)} m` : null,
          ]
            .filter(Boolean)
            .join(' • '),
          badge: berth.availability_label,
        })),
    [form.portId, master],
  );

  const selectedVessel = useMemo<Vessel | undefined>(
    () => master?.vessels.find((vessel) => vessel.id === form.vesselId),
    [form.vesselId, master],
  );

  const selectedPort = useMemo(
    () => master?.ports.find((port) => port.id === form.portId),
    [form.portId, master],
  );

  const selectedBerth = useMemo(
    () => master?.berths.find((berth) => berth.id === form.berthId),
    [form.berthId, master],
  );

  const dirty = JSON.stringify(form) !== initialSnapshot;

  const update = <K extends keyof FormState>(key: K, value: FormState[K]) => {
    setForm((previous) => ({ ...previous, [key]: value }));
    setErrors((previous) => {
      if (!previous[key]) {
        return previous;
      }

      const next = { ...previous };
      delete next[key];
      return next;
    });
    setSubmitError(null);
  };

  const errorFor = (key: string): string | null => errors[key]?.[0] ?? null;

  const validateStep = (index: number, state: FormState): Record<string, string[]> => {
    const found: Record<string, string[]> = {};

    if (index === 0) {
      if (!state.vesselId) {
        found.vessel_id = ['Pilih kapal yang akan dicatat pergerakannya.'];
      }

      if (!state.movementType) {
        found.movement_type = ['Pilih jenis pergerakan kapal.'];
      }
    }

    if (index === 1) {
      if (!state.portId) {
        found.port_id = ['Pilih pelabuhan singgah.'];
      }

      if (
        state.berthId &&
        state.portId &&
        master?.berths.some((berth) => berth.id === state.berthId) &&
        !master.berths.some(
          (berth) => berth.id === state.berthId && berth.port_id === state.portId,
        )
      ) {
        found.berth_id = ['Dermaga tidak berada pada pelabuhan yang dipilih.'];
      }

      if (isBefore(state.arrivalAt, state.departureAt)) {
        found.arrival_at = ['ETA tidak boleh setelah ETD.'];
      }

      if (isBefore(state.actualArrivalAt, state.actualDepartureAt)) {
        found.actual_departure_at = [
          'Waktu berangkat aktual tidak boleh sebelum waktu tiba aktual.',
        ];
      }

      if (
        state.actualArrivalAt &&
        state.berthedAt &&
        isBefore(state.actualArrivalAt, state.berthedAt)
      ) {
        found.berthed_at = ['Waktu tambat tidak boleh sebelum waktu tiba aktual.'];
      }
    }

    if (index === 2) {
      if (state.crewCount && parseInteger(state.crewCount) === null) {
        found.crew_count = ['Jumlah ABK harus berupa angka bulat.'];
      }

      if (state.passengerCount && parseInteger(state.passengerCount) === null) {
        found.passenger_count = ['Jumlah penumpang harus berupa angka bulat.'];
      }

      if (state.cargoTonnage && parseDecimal(state.cargoTonnage) === null) {
        found.cargo_tonnage = ['Tonase muatan harus berupa angka.'];
      }
    }

    return found;
  };

  const buildErrors = (): Record<string, string[]> => ({
    ...validateStep(0, form),
    ...validateStep(1, form),
    ...validateStep(2, form),
  });

  const focusFirstError = (found: Record<string, string[]>) => {
    const firstKey = Object.keys(found)[0];

    if (!firstKey) {
      return;
    }

    const target = FIELD_STEPS[firstKey];

    if (typeof target === 'number') {
      setStep(target);
    }
  };

  const goNext = () => {
    const found = validateStep(step, form);

    if (Object.keys(found).length > 0) {
      setErrors((previous) => ({ ...previous, ...found }));
      showToast('Lengkapi data wajib sebelum melanjutkan.', 'warning');
      return;
    }

    setErrors({});
    setStep((previous) => Math.min(previous + 1, STEPS.length - 1));
    scrollRef.current?.scrollTo({ y: 0, animated: true });
  };

  const goBack = () => {
    setStep((previous) => Math.max(previous - 1, 0));
    scrollRef.current?.scrollTo({ y: 0, animated: true });
  };

  const requestClose = () => {
    if (!dirty || submitting) {
      router.back();
      return;
    }

    Alert.alert(
      'Batalkan perubahan?',
      'Data yang sudah Anda isi akan hilang jika keluar dari formulir ini.',
      [
        { text: 'Lanjut Mengisi', style: 'cancel' },
        {
          text: 'Keluar',
          style: 'destructive',
          onPress: () => router.back(),
        },
      ],
    );
  };

  const buildPayload = (): MovementMutationPayload => {
    const vessel = master?.vessels.find((item) => item.id === form.vesselId);

    return {
      vessel_id: form.vesselId as number,
      port_id: form.portId as number,
      movement_type: form.movementType,
      berth_id: form.berthId,
      shipping_agency_id: form.shippingAgencyId ?? vessel?.shipping_agency_id ?? null,
      origin_port_id: form.originPortId,
      destination_port_id: form.destinationPortId,
      spb_date: form.spbDate || null,
      voyage_number: trimOrNull(form.voyageNumber),
      captain_name: trimOrNull(form.captainName),
      arrival_at: form.arrivalAt,
      departure_at: form.departureAt,
      actual_arrival_at: form.actualArrivalAt,
      berthed_at: form.berthedAt,
      actual_departure_at: form.actualDepartureAt,
      crew_count: parseInteger(form.crewCount),
      passenger_count: parseInteger(form.passengerCount),
      cargo_description: trimOrNull(form.cargoDescription),
      cargo_tonnage: parseDecimal(form.cargoTonnage),
      purpose: trimOrNull(form.purpose),
      notes: trimOrNull(form.notes),
    };
  };

  const submit = async () => {
    if (submitting) {
      return;
    }

    const found = buildErrors();

    if (Object.keys(found).length > 0) {
      setErrors(found);
      focusFirstError(found);
      showToast('Masih ada data yang belum valid. Periksa kembali formulir.', 'warning');
      return;
    }

    setSubmitting(true);
    setErrors({});
    setSubmitError(null);

    try {
      const payload = buildPayload();
      const saved = isEditing
        ? await movementService.update(editId as number, payload)
        : await movementService.create(payload);

      await invalidateMovementData(queryClient);
      setInitialSnapshot(JSON.stringify(form));
      showToast(
        isEditing
          ? 'Perubahan PKK berhasil disimpan.'
          : 'PKK baru berhasil dibuat dengan status draft.',
        'success',
      );
      router.replace(`/movement/${saved.id}`);
    } catch (caught) {
      const apiError = normalizeApiError(caught);
      const validationErrors = apiError.errors ?? {};

      if (Object.keys(validationErrors).length > 0) {
        setErrors(validationErrors);
        focusFirstError(validationErrors);
      }

      setSubmitError(firstValidationError(apiError) ?? apiError.message);
      showToast(firstValidationError(apiError) ?? apiError.message, 'error');
    } finally {
      setSubmitting(false);
    }
  };

  if (!isEditing && !capabilities.can_create_movements) {
    return (
      <SafeAreaView className="flex-1 bg-navy-950">
        <View className="flex-row items-center gap-3 px-5 py-4">
          <Pressable
            onPress={() => router.back()}
            className="h-10 w-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
          >
            <ArrowLeft size={18} color="#CBD5E1" />
          </Pressable>
          <Text className="text-base font-semibold text-white">PKK Baru</Text>
        </View>
        <ErrorState
          message="Akun Anda tidak memiliki hak untuk membuat PKK baru. Hubungi Super Admin atau Port Officer untuk pendaftaran pergerakan kapal."
          onRetry={() => router.replace('/movements')}
        />
      </SafeAreaView>
    );
  }

  if (isEditing && movementQuery.isError) {
    return (
      <SafeAreaView className="flex-1 bg-navy-950">
        <View className="flex-row items-center gap-3 px-5 py-4">
          <Pressable
            onPress={() => router.back()}
            className="h-10 w-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
          >
            <ArrowLeft size={18} color="#CBD5E1" />
          </Pressable>
          <Text className="text-base font-semibold text-white">Ubah PKK</Text>
        </View>
        <ErrorState
          message={normalizeApiError(movementQuery.error).message}
          onRetry={() => {
            void movementQuery.refetch();
          }}
        />
      </SafeAreaView>
    );
  }

  if (isEditing && movementQuery.data && !movementQuery.data.can.update) {
    return (
      <SafeAreaView className="flex-1 bg-navy-950">
        <View className="flex-row items-center gap-3 px-5 py-4">
          <Pressable
            onPress={() => router.back()}
            className="h-10 w-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
          >
            <ArrowLeft size={18} color="#CBD5E1" />
          </Pressable>
          <Text className="text-base font-semibold text-white">Ubah PKK</Text>
        </View>
        <ErrorState
          message="Anda tidak memiliki hak untuk mengubah pergerakan ini."
          onRetry={() => router.back()}
        />
      </SafeAreaView>
    );
  }

  if (!hydrated || masterDataQuery.isLoading || (isEditing && movementQuery.isLoading)) {
    return <ScreenLoader label="Menyiapkan formulir PKK..." />;
  }

  if (masterDataQuery.isError || !master) {
    return (
      <SafeAreaView className="flex-1 bg-navy-950">
        <View className="flex-row items-center gap-3 px-5 py-4">
          <Pressable
            onPress={() => router.back()}
            className="h-10 w-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
          >
            <ArrowLeft size={18} color="#CBD5E1" />
          </Pressable>
          <Text className="text-base font-semibold text-white">Formulir PKK</Text>
        </View>
        <ErrorState
          message="Master data kapal dan pelabuhan gagal dimuat. Formulir memerlukan data tersebut."
          onRetry={() => {
            void masterDataQuery.refetch();
          }}
        />
      </SafeAreaView>
    );
  }

  const movement = movementQuery.data;

  return (
    <SafeAreaView className="flex-1 bg-navy-950" edges={['top']}>
      <KeyboardAvoidingView
        className="flex-1"
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <View className="flex-row items-center justify-between gap-3 px-5 pb-2 pt-2">
          <View className="flex-row items-center gap-3">
            <Pressable
              onPress={requestClose}
              accessibilityLabel="Tutup formulir"
              className="h-10 w-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04]"
            >
              <ArrowLeft size={18} color="#CBD5E1" />
            </Pressable>
            <View>
              <Text className="text-[10px] font-semibold uppercase tracking-widest text-cyan-300/80">
                {isEditing ? 'Ubah Pergerakan' : 'Pendaftaran Baru'}
              </Text>
              <Text className="text-sm font-semibold text-white">
                {isEditing
                  ? movement?.reference_number ?? `PKK #${editId}`
                  : 'Formulir PKK Kapal'}
              </Text>
            </View>
          </View>

          {isEditing && movement ? (
            <View className="rounded-full border border-cyan-400/25 bg-cyan-500/10 px-2.5 py-1">
              <Text className="text-[9px] font-semibold uppercase tracking-wide text-cyan-300">
                {movement.status_label}
              </Text>
            </View>
          ) : (
            <View className="flex-row items-center gap-1 rounded-full border border-white/[0.08] bg-white/[0.03] px-2.5 py-1">
              <Info size={10} color="#64748B" />
              <Text className="text-[9px] font-medium text-slate-500">Draft otomatis</Text>
            </View>
          )}
        </View>

        <View className="px-5 pb-3 pt-2">
          <View className="flex-row items-center gap-1.5">
            {STEPS.map((item, index) => {
              const Icon = item.icon;
              const done = index < step;
              const active = index === step;

              return (
                <View key={item.title} className="flex-1">
                  <View
                    className={cn(
                      'h-1 rounded-full',
                      done || active ? 'bg-cyan-400' : 'bg-white/[0.08]',
                    )}
                  />
                  <View className="mt-2 flex-row items-center gap-1.5">
                    <View
                      className={cn(
                        'h-6 w-6 items-center justify-center rounded-full border',
                        active
                          ? 'border-cyan-400/40 bg-cyan-500/15'
                          : done
                            ? 'border-emerald-400/35 bg-emerald-500/15'
                            : 'border-white/10 bg-white/[0.03]',
                      )}
                    >
                      {done ? (
                        <Check size={11} color="#6EE7B7" />
                      ) : (
                        <Icon
                          size={11}
                          color={active ? '#67E8F9' : '#475569'}
                        />
                      )}
                    </View>
                    <View className="flex-1">
                      <Text
                        className={cn(
                          'text-[10px] font-semibold',
                          active ? 'text-cyan-200' : done ? 'text-emerald-300' : 'text-slate-500',
                        )}
                        numberOfLines={1}
                      >
                        {item.title}
                      </Text>
                      <Text className="text-[8px] text-slate-600" numberOfLines={1}>
                        {item.subtitle}
                      </Text>
                    </View>
                  </View>
                </View>
              );
            })}
          </View>
        </View>

        <ScrollView
          ref={scrollRef}
          className="flex-1"
          contentContainerStyle={{
            paddingHorizontal: 20,
            paddingTop: 8,
            paddingBottom: 36,
          }}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          {submitError ? (
            <View className="mb-3 flex-row items-start gap-2 rounded-2xl border border-rose-400/25 bg-rose-500/10 p-3.5">
              <TriangleAlert size={16} color="#FB7185" />
              <View className="flex-1">
                <Text className="text-[11px] leading-5 text-rose-100">{submitError}</Text>
                {errors.status?.[0] ? (
                  <Text className="mt-1 text-[10px] text-rose-200">{errors.status[0]}</Text>
                ) : null}
              </View>
            </View>
          ) : null}

          {step === 0 ? (
            <View className="gap-3">
              <SectionCard
                title="Jenis Pergerakan"
                subtitle="Tentukan apakah kapal datang atau berangkat"
                icon={<Compass size={17} color="#22D3EE" />}
              >
                <View className="flex-row gap-2">
                  {[
                    {
                      value: 'arrival' as MovementType,
                      label: 'Kedatangan',
                      caption: 'Kapal masuk & sandar',
                      icon: Navigation,
                    },
                    {
                      value: 'departure' as MovementType,
                      label: 'Keberangkatan',
                      caption: 'Kapal keluar pelabuhan',
                      icon: Send,
                    },
                  ].map((option) => {
                    const Icon = option.icon;
                    const selected = form.movementType === option.value;

                    return (
                      <Pressable
                        key={option.value}
                        onPress={() => update('movementType', option.value)}
                        className={cn(
                          'flex-1 gap-1 rounded-2xl border px-3 py-3.5',
                          selected
                            ? 'border-cyan-400/45 bg-cyan-400/10'
                            : 'border-white/[0.08] bg-white/[0.03]',
                        )}
                      >
                        <Icon
                          size={18}
                          color={selected ? '#67E8F9' : '#64748B'}
                        />
                        <Text
                          className={cn(
                            'mt-1 text-xs font-semibold',
                            selected ? 'text-cyan-200' : 'text-slate-300',
                          )}
                        >
                          {option.label}
                        </Text>
                        <Text className="text-[9px] leading-4 text-slate-500">
                          {option.caption}
                        </Text>
                      </Pressable>
                    );
                  })}
                </View>
                {errorFor('movement_type') ? (
                  <Text className="mt-2 text-xs text-rose-300">
                    {errorFor('movement_type')}
                  </Text>
                ) : null}
              </SectionCard>

              <SectionCard
                title="Identitas Kapal"
                subtitle="Pilih kapal terdaftar pada master data"
                icon={<Ship size={17} color="#C4B5FD" />}
              >
                <View className="gap-4">
                  <SelectField
                    label="Kapal"
                    required
                    value={form.vesselId}
                    options={vesselOptions}
                    error={errorFor('vessel_id')}
                    placeholder="Cari dan pilih kapal"
                    onChange={(value) => {
                      const vesselId = typeof value === 'number' ? value : null;
                      const vessel = master.vessels.find((item) => item.id === vesselId);

                      setForm((previous) => ({
                        ...previous,
                        vesselId,
                        shippingAgencyId:
                          vessel?.shipping_agency_id ?? previous.shippingAgencyId,
                      }));
                      setErrors((previous) => {
                        const next = { ...previous };
                        delete next.vessel_id;
                        return next;
                      });
                    }}
                  />

                  {selectedVessel ? (
                    <View className="flex-row flex-wrap gap-2 rounded-2xl border border-violet-400/15 bg-violet-500/[0.06] p-3">
                      <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
                        <Text className="text-[9px] font-medium text-slate-300">
                          {selectedVessel.type_label}
                        </Text>
                      </View>
                      <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
                        <Text className="text-[9px] font-medium text-slate-300">
                          {selectedVessel.flag}
                        </Text>
                      </View>
                      {selectedVessel.imo_number ? (
                        <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
                          <Text className="text-[9px] font-medium text-slate-300">
                            IMO {selectedVessel.imo_number}
                          </Text>
                        </View>
                      ) : null}
                      {selectedVessel.gross_tonnage ? (
                        <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
                          <Text className="text-[9px] font-medium text-slate-300">
                            GT {formatNumber(selectedVessel.gross_tonnage)}
                          </Text>
                        </View>
                      ) : null}
                    </View>
                  ) : null}

                  <SelectField
                    label="Agen Pelayaran"
                    value={form.shippingAgencyId}
                    options={agencyOptions}
                    error={errorFor('shipping_agency_id')}
                    placeholder="Pilih agen (opsional)"
                    hint="Otomatis mengikuti agen kapal, dapat diubah bila diperlukan."
                    onChange={(value) =>
                      update(
                        'shippingAgencyId',
                        typeof value === 'number' ? value : null,
                      )
                    }
                  />

                  <TextField
                    label="Nomor Voyage"
                    value={form.voyageNumber}
                    onChangeText={(value) => update('voyageNumber', value.toUpperCase())}
                    placeholder="Contoh: VOY-2026-014"
                    autoCapitalize="characters"
                    autoCorrect={false}
                    maxLength={40}
                    icon={<Route size={18} color="#64748B" />}
                    error={errorFor('voyage_number')}
                  />

                  <TextField
                    label="Nama Nakhoda"
                    value={form.captainName}
                    onChangeText={(value) => update('captainName', value)}
                    placeholder="Nama lengkap kapten kapal"
                    autoCapitalize="words"
                    maxLength={120}
                    icon={<UserRound size={18} color="#64748B" />}
                    error={errorFor('captain_name')}
                  />

                  <TextField
                    label="Tujuan Kunjungan"
                    value={form.purpose}
                    onChangeText={(value) => update('purpose', value)}
                    placeholder="Bongkar muat, bunker, transit, ..."
                    maxLength={150}
                    icon={<Navigation size={18} color="#64748B" />}
                    error={errorFor('purpose')}
                  />
                </View>
              </SectionCard>

              <View className="flex-row items-start gap-2 rounded-2xl border border-cyan-400/15 bg-cyan-500/[0.05] p-3.5">
                <Info size={15} color="#67E8F9" />
                <Text className="flex-1 text-[10px] leading-4 text-slate-400">
                  Nomor PKK dan SPB dibuat otomatis oleh server setelah formulir disimpan. Draft
                  dapat diajukan untuk persetujuan dari halaman detail.
                </Text>
              </View>
            </View>
          ) : null}

          {step === 1 ? (
            <View className="gap-3">
              <SectionCard
                title="Pelabuhan & Dermaga"
                subtitle="Lokasi singgah dan penambatan kapal"
                icon={<MapPin size={17} color="#22D3EE" />}
              >
                <View className="gap-4">
                  <SelectField
                    label="Pelabuhan Singgah"
                    required
                    value={form.portId}
                    options={portOptions}
                    error={errorFor('port_id')}
                    placeholder="Pilih pelabuhan"
                    onChange={(value) => {
                      const portId = typeof value === 'number' ? value : null;
                      const berth = master.berths.find((item) => item.id === form.berthId);

                      setForm((previous) => ({
                        ...previous,
                        portId,
                        berthId: berth && berth.port_id === portId ? previous.berthId : null,
                      }));
                      setErrors((previous) => {
                        const next = { ...previous };
                        delete next.port_id;
                        delete next.berth_id;
                        return next;
                      });
                    }}
                  />

                  {selectedPort ? (
                    <View className="rounded-2xl border border-cyan-400/15 bg-cyan-500/[0.05] px-3 py-2.5">
                      <Text className="text-[10px] text-cyan-200/80">
                        {selectedPort.display_name}
                      </Text>
                      <Text className="mt-0.5 text-[9px] text-slate-500">
                        {selectedPort.address ?? `${selectedPort.city}, ${selectedPort.province}`}
                      </Text>
                    </View>
                  ) : null}

                  <SelectField
                    label="Dermaga"
                    value={form.berthId}
                    options={berthOptions}
                    error={errorFor('berth_id')}
                    placeholder={
                      form.portId ? 'Pilih dermaga (opsional)' : 'Pilih pelabuhan terlebih dahulu'
                    }
                    disabled={!form.portId}
                    onChange={(value) =>
                      update('berthId', typeof value === 'number' ? value : null)
                    }
                  />

                  {selectedBerth ? (
                    <View className="flex-row flex-wrap gap-2">
                      <View className="rounded-full border border-emerald-400/20 bg-emerald-500/10 px-2.5 py-1">
                        <Text className="text-[9px] font-medium text-emerald-300">
                          {selectedBerth.availability_label}
                        </Text>
                      </View>
                      {selectedBerth.length_m ? (
                        <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
                          <Text className="text-[9px] font-medium text-slate-400">
                            Panjang {formatNumber(selectedBerth.length_m, 0)} m
                          </Text>
                        </View>
                      ) : null}
                      {selectedBerth.depth_m ? (
                        <View className="rounded-full border border-white/10 bg-white/[0.04] px-2.5 py-1">
                          <Text className="text-[9px] font-medium text-slate-400">
                            Draft {formatNumber(selectedBerth.depth_m, 1)} m
                          </Text>
                        </View>
                      ) : null}
                    </View>
                  ) : null}
                </View>
              </SectionCard>

              <SectionCard
                title="Rute Pelayaran"
                subtitle="Pelabuhan asal dan tujuan akhir kapal"
                icon={<Route size={17} color="#C4B5FD" />}
              >
                <View className="gap-4">
                  <SelectField
                    label="Pelabuhan Asal"
                    value={form.originPortId}
                    options={portOptions}
                    error={errorFor('origin_port_id')}
                    placeholder="Pilih pelabuhan asal (opsional)"
                    onChange={(value) =>
                      update('originPortId', typeof value === 'number' ? value : null)
                    }
                  />

                  <SelectField
                    label="Pelabuhan Tujuan"
                    value={form.destinationPortId}
                    options={portOptions}
                    error={errorFor('destination_port_id')}
                    placeholder="Pilih pelabuhan tujuan (opsional)"
                    onChange={(value) =>
                      update('destinationPortId', typeof value === 'number' ? value : null)
                    }
                  />
                </View>
              </SectionCard>

              <SectionCard
                title="Dokumen & Jadwal"
                subtitle="Tanggal SPB serta estimasi dan realisasi waktu"
                icon={<CalendarClock size={17} color="#34D399" />}
              >
                <View className="gap-4">
                  <DateTimeField
                    label="Tanggal SPB"
                    mode="date"
                    value={form.spbDate}
                    onChange={(value) => update('spbDate', value)}
                    error={errorFor('spb_date')}
                    placeholder="Pilih tanggal SPB"
                  />

                  <View className="flex-row gap-3">
                    <View className="flex-1">
                      <DateTimeField
                        label="ETA"
                        value={form.arrivalAt}
                        onChange={(value) => update('arrivalAt', value)}
                        error={errorFor('arrival_at')}
                        placeholder="Rencana tiba"
                      />
                    </View>
                    <View className="flex-1">
                      <DateTimeField
                        label="ETD"
                        value={form.departureAt}
                        onChange={(value) => update('departureAt', value)}
                        error={errorFor('departure_at')}
                        placeholder="Rencana berangkat"
                      />
                    </View>
                  </View>

                  <View className="h-px bg-white/[0.06]" />

                  <View className="flex-row gap-3">
                    <View className="flex-1">
                      <DateTimeField
                        label="ATA"
                        value={form.actualArrivalAt}
                        onChange={(value) => update('actualArrivalAt', value)}
                        error={errorFor('actual_arrival_at')}
                        placeholder="Tiba aktual"
                      />
                    </View>
                    <View className="flex-1">
                      <DateTimeField
                        label="ATB"
                        value={form.berthedAt}
                        onChange={(value) => update('berthedAt', value)}
                        error={errorFor('berthed_at')}
                        placeholder="Waktu tambat"
                      />
                    </View>
                  </View>

                  <DateTimeField
                    label="ATD"
                    value={form.actualDepartureAt}
                    onChange={(value) => update('actualDepartureAt', value)}
                    error={errorFor('actual_departure_at')}
                    placeholder="Waktu berangkat aktual"
                  />

                  <View className="flex-row items-start gap-2 rounded-2xl border border-white/[0.06] bg-navy-950/40 p-3">
                    <Clock3 size={13} color="#64748B" />
                    <Text className="flex-1 text-[9px] leading-4 text-slate-500">
                      Semua waktu menggunakan zona WIB (Asia/Jakarta). Biarkan kosong bila belum
                      diketahui; dapat dilengkapi melalui pembaruan data.
                    </Text>
                  </View>
                </View>
              </SectionCard>
            </View>
          ) : null}

          {step === 2 ? (
            <View className="gap-3">
              <SectionCard
                title="Awak & Penumpang"
                subtitle="Jumlah orang di atas kapal"
                icon={<Users size={17} color="#22D3EE" />}
              >
                <View className="flex-row gap-3">
                  <View className="flex-1">
                    <TextField
                      label="Jumlah ABK"
                      value={form.crewCount}
                      onChangeText={(value) =>
                        update('crewCount', value.replace(/[^\d]/g, '').slice(0, 4))
                      }
                      placeholder="0"
                      keyboardType="number-pad"
                      maxLength={4}
                      icon={<Users size={18} color="#64748B" />}
                      error={errorFor('crew_count')}
                    />
                  </View>
                  <View className="flex-1">
                    <TextField
                      label="Penumpang"
                      value={form.passengerCount}
                      onChangeText={(value) =>
                        update('passengerCount', value.replace(/[^\d]/g, '').slice(0, 4))
                      }
                      placeholder="0"
                      keyboardType="number-pad"
                      maxLength={4}
                      icon={<UserRound size={18} color="#64748B" />}
                      error={errorFor('passenger_count')}
                    />
                  </View>
                </View>
              </SectionCard>

              <SectionCard
                title="Muatan Kargo"
                subtitle="Deskripsi dan tonase muatan"
                icon={<Container size={17} color="#FCD34D" />}
              >
                <View className="gap-4">
                  <TextField
                    label="Deskripsi Muatan"
                    value={form.cargoDescription}
                    onChangeText={(value) => update('cargoDescription', value)}
                    placeholder="Contoh: Peti kemas 40 feet, 240 unit"
                    multiline
                    maxLength={2000}
                    icon={<Container size={18} color="#64748B" />}
                    error={errorFor('cargo_description')}
                  />

                  <TextField
                    label="Tonase Muatan"
                    value={form.cargoTonnage}
                    onChangeText={(value) =>
                      update(
                        'cargoTonnage',
                        value.replace(/[^\d.,]/g, '').replace(/(\..*)\./g, '$1'),
                      )
                    }
                    placeholder="0,00"
                    keyboardType="decimal-pad"
                    maxLength={16}
                    rightAccessory={
                      <Text className="text-xs font-medium text-slate-500">ton</Text>
                    }
                    icon={<Anchor size={18} color="#64748B" />}
                    error={errorFor('cargo_tonnage')}
                  />
                </View>
              </SectionCard>

              <SectionCard
                title="Catatan Tambahan"
                subtitle="Informasi lain yang perlu diketahui petugas"
                icon={<FileText size={17} color="#67E8F9" />}
              >
                <TextField
                  value={form.notes}
                  onChangeText={(value) => update('notes', value)}
                  placeholder="Kondisi khusus, kebutuhan sandar, atau informasi operasional lainnya..."
                  multiline
                  maxLength={3000}
                  hint={`${form.notes.length}/3000 karakter`}
                  error={errorFor('notes')}
                />
              </SectionCard>

              <SectionCard
                title="Ringkasan PKK"
                subtitle="Periksa kembali sebelum menyimpan"
                icon={<CheckCircle2 size={17} color="#34D399" />}
              >
                <View className="gap-2">
                  <View className="flex-row items-center justify-between gap-3">
                    <Text className="text-[11px] text-slate-500">Kapal</Text>
                    <Text className="flex-1 text-right text-[11px] font-medium text-slate-300">
                      {selectedVessel?.name ?? '—'}
                    </Text>
                  </View>
                  <View className="flex-row items-center justify-between gap-3">
                    <Text className="text-[11px] text-slate-500">Jenis</Text>
                    <Text className="flex-1 text-right text-[11px] font-medium text-slate-300">
                      {form.movementType === 'arrival' ? 'Kedatangan' : 'Keberangkatan'}
                    </Text>
                  </View>
                  <View className="flex-row items-center justify-between gap-3">
                    <Text className="text-[11px] text-slate-500">Rute</Text>
                    <Text className="flex-1 text-right text-[11px] font-medium text-slate-300">
                      {master.ports.find((port) => port.id === form.originPortId)?.name ?? '—'}
                      {' → '}
                      {selectedPort?.name ?? '—'}
                      {' → '}
                      {master.ports.find((port) => port.id === form.destinationPortId)?.name ??
                        '—'}
                    </Text>
                  </View>
                  <View className="flex-row items-center justify-between gap-3">
                    <Text className="text-[11px] text-slate-500">ETA / ETD</Text>
                    <Text className="flex-1 text-right text-[11px] font-medium text-slate-300">
                      {formatDateTime(form.arrivalAt)} / {formatDateTime(form.departureAt)}
                    </Text>
                  </View>
                  <View className="flex-row items-center justify-between gap-3">
                    <Text className="text-[11px] text-slate-500">Dermaga</Text>
                    <Text className="flex-1 text-right text-[11px] font-medium text-slate-300">
                      {selectedBerth?.name ?? 'Belum ditentukan'}
                    </Text>
                  </View>
                  <View className="flex-row items-center justify-between gap-3">
                    <Text className="text-[11px] text-slate-500">ABK / Penumpang</Text>
                    <Text className="flex-1 text-right text-[11px] font-medium text-slate-300">
                      {form.crewCount || '0'} / {form.passengerCount || '0'} orang
                    </Text>
                  </View>
                  <View className="flex-row items-center justify-between gap-3">
                    <Text className="text-[11px] text-slate-500">Muatan</Text>
                    <Text className="flex-1 text-right text-[11px] font-medium text-slate-300">
                      {form.cargoTonnage ? formatTonnage(parseDecimal(form.cargoTonnage)) : '—'}
                    </Text>
                  </View>
                </View>

                <View className="mt-3 flex-row items-start gap-2 rounded-2xl border border-amber-400/20 bg-amber-500/[0.07] p-3">
                  <Info size={13} color="#FCD34D" />
                  <Text className="flex-1 text-[9px] leading-4 text-amber-100/80">
                    {isEditing
                      ? 'Perubahan akan langsung tersimpan pada PKK. Status pergerakan tidak berubah.'
                      : 'PKK akan dibuat sebagai draft. Ajukan SPB dari halaman detail setelah data lengkap.'}
                  </Text>
                </View>
              </SectionCard>

              {errors.status?.[0] ? (
                <View className="flex-row items-start gap-2 rounded-2xl border border-rose-400/25 bg-rose-500/10 p-3.5">
                  <TriangleAlert size={15} color="#FB7185" />
                  <Text className="flex-1 text-[11px] leading-5 text-rose-100">
                    {errors.status[0]}
                  </Text>
                </View>
              ) : null}
            </View>
          ) : null}

          <View className="mt-4 flex-row items-center gap-2">
            {step > 0 ? (
              <Button
                title="Kembali"
                variant="secondary"
                onPress={goBack}
                icon={<ChevronLeft size={16} color="#E2E8F0" />}
                className="flex-1"
              />
            ) : (
              <Button
                title="Batal"
                variant="secondary"
                onPress={requestClose}
                className="flex-1"
              />
            )}

            {step < STEPS.length - 1 ? (
              <Button
                title="Lanjut"
                onPress={goNext}
                icon={<ChevronRight size={16} color="#06101F" />}
                className="flex-[2]"
              />
            ) : (
              <Button
                title={isEditing ? 'Simpan Perubahan' : 'Simpan PKK'}
                loading={submitting}
                disabled={submitting}
                onPress={() => {
                  void submit();
                }}
                icon={<Save size={16} color="#06101F" />}
                className="flex-[2]"
              />
            )}
          </View>

          <View className="mt-4 flex-row items-center justify-center gap-1.5">
            <Hash size={11} color="#334155" />
            <Text className="text-[9px] uppercase tracking-widest text-slate-700">
              Langkah {step + 1} dari {STEPS.length}
            </Text>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
