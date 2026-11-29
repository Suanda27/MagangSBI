import { api } from "./client";

/**
 * Mengunduh berkas dari endpoint yang butuh sesi login (cookie), jadi tidak bisa berupa tautan biasa.
 * Nama berkas dibaca dari header Content-Disposition (diekspos lewat config/cors.php di backend).
 */
export async function unduhBerkas(url: string, params: object = {}, namaCadangan = "berkas.csv"): Promise<{ blob: Blob; nama: string }> {
  const res = await api.get<Blob>(url, { params, responseType: "blob" });
  const nama = /filename="?([^";]+)"?/i.exec(String(res.headers["content-disposition"] ?? ""))?.[1] ?? namaCadangan;
  return { blob: res.data, nama };
}

export type FormatEkspor = "csv" | "excel" | "pdf";

/** PDF dibuat utuh di memori server; di atas jumlah ini server menolak dan menyarankan CSV atau Excel. */
export const MAKS_BARIS_PDF = 100;

/**
 * Mengunduh laporan dalam format csv, excel, atau pdf dari endpoint ekspor. Berkas diterima sebagai arraybuffer;
 * bila server menjawab JSON (mis. 422 "terlalu banyak baris untuk PDF"), isinya di-parse supaya pesannya sampai ke pengguna.
 */
export async function unduhLaporanFormat(
  url: string,
  format: FormatEkspor,
  params: object = {},
  namaCadangan = "laporan-tiket",
): Promise<{ blob: Blob; nama: string }> {
  const res = await api.get<ArrayBuffer>(url, {
    params: { ...params, format },
    responseType: "arraybuffer",
    headers: { Accept: "application/json, */*" },
    transformResponse: [
      (data: unknown, headers) => {
        const jenis = String(headers?.["content-type"] ?? "");
        if (jenis.includes("json") && data instanceof ArrayBuffer) {
          try {
            return JSON.parse(new TextDecoder().decode(data));
          } catch {
            return data;
          }
        }
        return data;
      },
    ],
  });
  const ext = format === "excel" ? "xlsx" : format;
  const nama = /filename="?([^";]+)"?/i.exec(String(res.headers["content-disposition"] ?? ""))?.[1] ?? `${namaCadangan}.${ext}`;
  return { blob: new Blob([res.data], { type: String(res.headers["content-type"] ?? "application/octet-stream") }), nama };
}

/** Memicu unduhan di browser untuk blob yang sudah diterima. */
export function simpanBlob({ blob, nama }: { blob: Blob; nama: string }): void {
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = nama;
  a.click();
  URL.revokeObjectURL(url);
}
