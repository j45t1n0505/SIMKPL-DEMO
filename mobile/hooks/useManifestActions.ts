import { useCallback, useState } from 'react';
import * as Clipboard from 'expo-clipboard';

import { useFeedback } from '@/context/FeedbackContext';
import { hapticError, hapticSuccess } from '@/lib/motion';
import { firstValidationError, normalizeApiError } from '@/services/api';
import { exportSingleManifest } from '@/services/downloadService';
import type { VesselMovement } from '@/types/maritime';

/**
 * Aksi cepat yang dipakai kartu manifest dan layar detail:
 * salin identitas PKK/SPB dan unduh manifest satu kapal.
 */
export function useManifestActions() {
  const { showToast } = useFeedback();
  const [exportingId, setExportingId] = useState<number | null>(null);

  const copyIdentity = useCallback(
    async (movement: VesselMovement) => {
      const value = movement.reference_number ?? movement.spb_number;

      if (!value) {
        showToast('Nomor PKK/SPB belum tersedia untuk pergerakan ini.', 'warning');
        hapticError();
        return;
      }

      try {
        await Clipboard.setStringAsync(value);
        hapticSuccess();
        showToast(`Nomor PKK ${value} disalin ke clipboard.`, 'success');
      } catch {
        hapticError();
        showToast('Nomor gagal disalin. Coba lagi.', 'error');
      }
    },
    [showToast],
  );

  const exportManifest = useCallback(
    async (movement: VesselMovement) => {
      if (exportingId !== null) {
        return;
      }

      setExportingId(movement.id);

      try {
        await exportSingleManifest(movement);
        hapticSuccess();
        showToast(
          `Manifest ${movement.reference_number ?? `PKK #${movement.id}`} siap dibagikan.`,
          'success',
        );
      } catch (error) {
        hapticError();
        const apiError = normalizeApiError(error);
        showToast(firstValidationError(apiError) ?? apiError.message, 'error');
      } finally {
        setExportingId(null);
      }
    },
    [exportingId, showToast],
  );

  return { copyIdentity, exportManifest, exportingId };
}
