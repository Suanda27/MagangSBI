"use client";

import { useEffect, useRef, useState } from "react";
import { ChevronDown, Download, FileSpreadsheet, FileText, Loader2 } from "lucide-react";
import { errorMessage } from "@/lib/api/errors";
import { MAKS_BARIS_PDF, simpanBlob, type FormatEkspor } from "@/lib/api/unduh";

const PILIHAN = [
  { f: "excel", judul: "Excel (.xlsx)", ket: "Semua tiket sesuai filter", icon: FileSpreadsheet },
  { f: "csv", judul: "CSV", ket: "Semua tiket sesuai filter", icon: FileText },
  { f: "pdf", judul: "PDF", ket: `Ringkasan dan maks. ${MAKS_BARIS_PDF} tiket`, icon: FileText },
] as const;

/**
 * Tombol "Ekspor" dengan pilihan Excel, CSV, dan PDF. Mengunduh SELURUH hasil filter yang aktif (bukan satu halaman).
 * `unduh` meminta berkas ke server untuk format terpilih; hasilnya langsung disimpan di browser.
 * Galat (mis. PDF terlalu banyak baris) dilaporkan lewat `onGalat`, keberhasilan lewat `onSelesai`.
 */
export function MenuEkspor({
  unduh,
  nonaktif = false,
  onGalat,
  onSelesai,
}: {
  unduh: (format: FormatEkspor) => Promise<{ blob: Blob; nama: string }>;
  nonaktif?: boolean;
  onGalat?: (pesan: string) => void;
  onSelesai?: (format: FormatEkspor) => void;
}) {
  const [terbuka, setTerbuka] = useState(false);
  const [mengunduh, setMengunduh] = useState<FormatEkspor | null>(null);
  const wadah = useRef<HTMLDivElement>(null);

  // Menu tertutup saat klik di luar atau menekan Escape.
  useEffect(() => {
    if (!terbuka) return;
    const luar = (e: MouseEvent) => {
      if (!wadah.current?.contains(e.target as Node)) setTerbuka(false);
    };
    const esc = (e: KeyboardEvent) => {
      if (e.key === "Escape") setTerbuka(false);
    };
    document.addEventListener("mousedown", luar);
    document.addEventListener("keydown", esc);
    return () => {
      document.removeEventListener("mousedown", luar);
      document.removeEventListener("keydown", esc);
    };
  }, [terbuka]);

  const ekspor = async (format: FormatEkspor) => {
    setTerbuka(false);
    setMengunduh(format);
    try {
      simpanBlob(await unduh(format));
      onSelesai?.(format);
    } catch (e) {
      onGalat?.(errorMessage(e, "Berkas laporan gagal dibuat."));
    } finally {
      setMengunduh(null);
    }
  };

  return (
    <div ref={wadah} className="relative print:hidden">
      <button
        type="button"
        onClick={() => setTerbuka((b) => !b)}
        disabled={nonaktif || mengunduh !== null}
        aria-haspopup="menu"
        aria-expanded={terbuka}
        className="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-blue-700 text-[13px] font-semibold text-white shadow-sm hover:bg-blue-800 disabled:opacity-60 transition-colors"
      >
        {mengunduh ? <Loader2 className="w-4 h-4 animate-spin" /> : <Download className="w-4 h-4" />}
        {mengunduh ? "Menyiapkan berkas..." : "Ekspor"}
        {!mengunduh && <ChevronDown className="w-3.5 h-3.5" />}
      </button>
      {terbuka && (
        <div role="menu" className="absolute right-0 z-20 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
          {PILIHAN.map(({ f, judul, ket, icon: Ikon }) => (
            <button key={f} type="button" role="menuitem" onClick={() => ekspor(f)} className="w-full flex items-start gap-3 rounded-lg px-3 py-2 text-left hover:bg-slate-50">
              <Ikon className="w-4 h-4 mt-0.5 text-blue-700" />
              <span>
                <span className="block text-[13px] font-medium text-slate-800">{judul}</span>
                <span className="block text-[11.5px] text-slate-400">{ket}</span>
              </span>
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
