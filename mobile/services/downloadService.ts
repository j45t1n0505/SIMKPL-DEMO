import * as FileSystem from 'expo-file-system';
import * as Sharing from 'expo-sharing';

import { buildQueryParams } from '@/lib/movementFilters';
import { getApiOrigin, resolveApiAssetUrl } from '@/lib/serverConfig';
import { ApiError, getApiToken, triggerUnauthorized } from '@/services/api';
import type {
  DownloadResult,
  MovementListParams,
  VesselDocument,
  VesselMovement,
} from '@/types/maritime';

function encodeQuery(query: Record<string, string>): string {
  return Object.entries(query)
    .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(value)}`)
    .join('&');
}

function sanitizeFileName(name: string): string {
  const cleaned = name.replace(/[\\/:*?"<>|]+/g, '-').trim();

  return cleaned.length > 0 ? cleaned : 'unduhan-simkpl';
}

function readFileName(headers: Record<string, string> | undefined): string | null {
  if (!headers) {
    return null;
  }

  const disposition =
    headers['content-disposition'] ??
    headers['Content-Disposition'] ??
    '';

  if (!disposition) {
    return null;
  }

  const encoded = /filename\*=UTF-8''([^;]+)/i.exec(disposition)?.[1];
  const plain = /filename="?([^";]+)"?/i.exec(disposition)?.[1];

  const candidate = encoded ?? plain;

  if (!candidate) {
    return null;
  }

  try {
    return decodeURIComponent(candidate).replace(/^"|"$/g, '');
  } catch {
    return candidate.replace(/^"|"$/g, '');
  }
}

function ensureToken(): string {
  const token = getApiToken();

  if (!token) {
    throw new ApiError('Sesi Anda tidak ditemukan. Silakan login kembali.', { status: 401 });
  }

  return token;
}

async function downloadFile(
  url: string,
  fallbackFileName: string,
  mimeType?: string,
): Promise<DownloadResult> {
  const token = ensureToken();

  if (!FileSystem.cacheDirectory) {
    throw new ApiError('Direktori unduhan tidak tersedia pada perangkat ini.');
  }

  const directory = `${FileSystem.cacheDirectory}simkpl-downloads/`;

  try {
    await FileSystem.makeDirectoryAsync(directory, { intermediates: true });
  } catch {
    // Directory already exists.
  }

  const safeName = sanitizeFileName(fallbackFileName);
  const target = `${directory}${Date.now()}-${safeName}`;

  let result: FileSystem.FileSystemDownloadResult;

  try {
    result = await FileSystem.downloadAsync(url, target, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: '*/*',
      },
    });
  } catch (error) {
    throw new ApiError(
      error instanceof Error
        ? `Gagal mengunduh berkas: ${error.message}`
        : 'Gagal mengunduh berkas dari server SIMKPL.',
    );
  }

  if (result.status === 401) {
    await FileSystem.deleteAsync(result.uri, { idempotent: true }).catch(() => undefined);
    triggerUnauthorized();
    throw new ApiError('Sesi Anda berakhir. Silakan login kembali.', { status: 401 });
  }

  if (result.status < 200 || result.status >= 300) {
    await FileSystem.deleteAsync(result.uri, { idempotent: true }).catch(() => undefined);
    throw new ApiError(`Unduhan gagal dengan kode HTTP ${result.status}.`, {
      status: result.status,
    });
  }

  return {
    uri: result.uri,
    fileName: readFileName(result.headers) ?? safeName,
    mimeType: result.mimeType ?? mimeType ?? 'application/octet-stream',
  };
}

async function shareFile(file: DownloadResult): Promise<void> {
  const available = await Sharing.isAvailableAsync();

  if (!available) {
    throw new ApiError(
      `Berkas tersimpan di ${file.uri}, tetapi fitur berbagi tidak tersedia pada perangkat ini.`,
    );
  }

  await Sharing.shareAsync(file.uri, {
    mimeType: file.mimeType,
    dialogTitle: file.fileName,
  });
}

export async function exportMovementsExcel(params: MovementListParams): Promise<DownloadResult> {
  const query = encodeQuery(buildQueryParams(params, { includePagination: false }));
  const url = `${getApiOrigin()}/api/v1/vessel-movements/export/excel${query ? `?${query}` : ''}`;
  const timestamp = new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-');
  const fallback = `laporan-pergerakan-kapal-${timestamp}.xlsx`;

  const file = await downloadFile(
    url,
    fallback,
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  );

  await shareFile(file);

  return file;
}

export async function exportSingleManifest(
  movement: Pick<
    VesselMovement,
    'id' | 'reference_number' | 'spb_number' | 'vessel'
  >,
): Promise<DownloadResult> {
  const url = `${getApiOrigin()}/api/v1/vessel-movements/${movement.id}/export/excel`;
  const identity =
    movement.spb_number ?? movement.reference_number ?? `pkk-${movement.id}`;
  const fallback = `manifest-${sanitizeFileName(identity)}.xlsx`;

  const file = await downloadFile(
    url,
    fallback,
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  );

  await shareFile(file);

  return file;
}

export async function downloadVesselDocument(
  document: VesselDocument,
): Promise<DownloadResult> {
  const url = resolveApiAssetUrl(document.download_url);
  const fallback = document.file_name || `${document.title || 'dokumen'}.pdf`;

  const file = await downloadFile(url, fallback, document.mime_type);

  await shareFile(file);

  return file;
}
