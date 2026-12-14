import { useMutation, useQueryClient } from '@tanstack/react-query';

import { useFeedback } from '@/context/FeedbackContext';
import { invalidateMovementData } from '@/hooks/useMaritimeQueries';
import { hapticError, hapticSuccess } from '@/lib/motion';
import { firstValidationError, normalizeApiError } from '@/services/api';
import { movementService } from '@/services/movementService';
import type {
  QuickActionName,
  QuickStatusResult,
  VesselMovement,
} from '@/types/maritime';

export interface QuickStatusVariables {
  movement: VesselMovement;
  action?: QuickActionName | 'auto';
}

/**
 * Satu aksi cepat per pergerakan. Backend memvalidasi urutan fase, sehingga
 * UI cukup mengirim aksi yang ditawarkan pada payload `quick_action`.
 */
export function useQuickStatusAction(options?: { silent?: boolean }) {
  const queryClient = useQueryClient();
  const { showToast } = useFeedback();
  const silent = options?.silent ?? false;

  return useMutation<QuickStatusResult, unknown, QuickStatusVariables>({
    mutationFn: ({ movement, action }) =>
      movementService.quickStatus(movement.id, action ?? movement.quick_action?.action ?? 'auto'),
    onSuccess: async (result) => {
      await invalidateMovementData(queryClient);
      hapticSuccess();

      if (!silent) {
        showToast(result.message || 'Status pergerakan berhasil diperbarui.', 'success');
      }
    },
    onError: (error) => {
      hapticError();
      const apiError = normalizeApiError(error);
      showToast(firstValidationError(apiError) ?? apiError.message, 'error');
    },
  });
}
