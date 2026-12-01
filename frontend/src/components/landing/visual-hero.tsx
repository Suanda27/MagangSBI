"use client";

import { useRef } from "react";
import { Bell, Check, Paperclip } from "lucide-react";

const TIKET = [
  { kode: "GA-2026-0014", judul: "Perbaikan pendingin ruangan rapat", status: "Sedang Diproses", warna: "bg-blue-400", lencana: "bg-blue-500/15 text-blue-200 ring-blue-400/30" },
  { kode: "IS-2026-0031", judul: "Akses jaringan ruang produksi", status: "Menunggu Konfirmasi", warna: "bg-violet-400", lencana: "bg-violet-500/15 text-violet-200 ring-violet-400/30" },
  { kode: "HR-2026-0007", judul: "Pembaruan data karyawan", status: "Selesai", warna: "bg-emerald-400", lencana: "bg-emerald-500/15 text-emerald-200 ring-emerald-400/30" },
];

const TAHAP = ["Diajukan", "Diproses", "Konfirmasi", "Selesai"];

/** Ilustrasi tampilan sistem. Data di sini hanya contoh visual, bukan data nyata. */
export default function VisualHero() {
  const ref = useRef<HTMLDivElement>(null);

  const gerak = (e: React.MouseEvent<HTMLDivElement>) => {
    const el = ref.current;
    if (!el) return;
    const r = el.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width - 0.5;
    const y = (e.clientY - r.top) / r.height - 0.5;
    el.style.setProperty("--rx", `${(-y * 8).toFixed(2)}deg`);
    el.style.setProperty("--ry", `${(x * 10).toFixed(2)}deg`);
  };
  const lepas = () => {
    ref.current?.style.setProperty("--rx", "0deg");
    ref.current?.style.setProperty("--ry", "0deg");
  };

  return (
    <div className="lp-perspektif relative mx-auto w-full max-w-[520px]" onMouseMove={gerak} onMouseLeave={lepas}>
      <div className="absolute -inset-10 rounded-full bg-blue-500/20 blur-3xl" aria-hidden />

      <div ref={ref} className="lp-miring relative">
        {/* Kartu utama */}
        <div className="relative overflow-hidden rounded-3xl border border-white/15 bg-gradient-to-b from-white/[0.12] to-white/[0.04] p-5 shadow-2xl shadow-blue-950/50 backdrop-blur-xl">
          <div className="lp-kilau-kartu" aria-hidden />
          <div className="flex items-center justify-between">
            <div>
              <p className="text-[11px] uppercase tracking-[0.18em] text-blue-200/60">Permintaan Saya</p>
              <p className="mt-0.5 text-sm font-semibold text-white">Ringkasan tiket</p>
            </div>
            <span className="rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-medium text-blue-100/70 ring-1 ring-white/15">Ilustrasi</span>
          </div>

          {/* Tahap kemajuan */}
          <div className="mt-5 rounded-2xl bg-white/[0.06] p-4 ring-1 ring-white/10">
            <div className="relative flex items-center justify-between">
              <div className="absolute left-3 right-3 top-3 h-0.5 bg-white/15" />
              <div className="lp-garis-isi absolute left-3 top-3 h-0.5 bg-gradient-to-r from-blue-300 to-indigo-300" />
              {TAHAP.map((t, i) => (
                <div key={t} className="relative z-10 flex flex-col items-center gap-2">
                  <span
                    className={`flex h-6 w-6 items-center justify-center rounded-full text-[10px] font-bold ring-4 ring-[#0f1d45] ${
                      i < 2 ? "bg-blue-300 text-[#0a1430]" : i === 2 ? "lp-denyut bg-indigo-300 text-[#0a1430]" : "bg-white/15 text-white/50"
                    }`}
                  >
                    {i < 2 ? <Check className="h-3.5 w-3.5" strokeWidth={3} /> : i + 1}
                  </span>
                  <span className={`text-[10px] font-medium ${i <= 2 ? "text-blue-100" : "text-white/40"}`}>{t}</span>
                </div>
              ))}
            </div>
          </div>

          {/* Daftar tiket */}
          <ul className="mt-4 space-y-2.5">
            {TIKET.map((t, i) => (
              <li
                key={t.kode}
                className="lp-baris flex items-center gap-3 rounded-xl bg-white/[0.06] px-3.5 py-3 ring-1 ring-white/10"
                style={{ animationDelay: `${0.5 + i * 0.18}s` }}
              >
                <span className={`h-2 w-2 shrink-0 rounded-full ${t.warna}`} />
                <div className="min-w-0 flex-1">
                  <p className="truncate text-[13px] font-medium text-white">{t.judul}</p>
                  <p className="font-mono text-[10px] text-blue-200/50">{t.kode}</p>
                </div>
                <span className={`shrink-0 rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ${t.lencana}`}>{t.status}</span>
              </li>
            ))}
          </ul>
        </div>

        {/* Kartu melayang: notifikasi */}
        <div className="lp-melayang absolute -right-3 -top-6 hidden items-center gap-3 rounded-2xl border border-white/20 bg-[#13265a]/90 px-4 py-3 shadow-xl shadow-blue-950/40 backdrop-blur-md sm:flex sm:-right-8">
          <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-400/20 text-blue-200">
            <Bell className="h-4 w-4" />
          </span>
          <div>
            <p className="text-xs font-semibold text-white">Tiket diterima PIC</p>
            <p className="text-[10px] text-blue-200/60">baru saja</p>
          </div>
        </div>

        {/* Kartu melayang: lampiran */}
        <div className="lp-melayang-lambat absolute -bottom-6 -left-3 hidden items-center gap-3 rounded-2xl border border-white/20 bg-[#13265a]/90 px-4 py-3 shadow-xl shadow-blue-950/40 backdrop-blur-md sm:flex sm:-left-8">
          <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-400/20 text-emerald-200">
            <Paperclip className="h-4 w-4" />
          </span>
          <div>
            <p className="text-xs font-semibold text-white">Bukti pekerjaan</p>
            <p className="text-[10px] text-blue-200/60">siap ditinjau</p>
          </div>
        </div>
      </div>
    </div>
  );
}
