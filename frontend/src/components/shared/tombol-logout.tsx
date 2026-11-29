"use client";

import { useState } from "react";
import { Loader2, LogOut, ShieldCheck } from "lucide-react";
import { Modal } from "@/components/shared/overlay";
import { useAuth } from "@/lib/auth/auth-context";
import { initialsOf, sectionOf } from "@/lib/auth/user-display";

/**
 * Tombol Logout di sidebar semua peran. Menekannya membuka dialog konfirmasi (bukan langsung keluar), supaya sesi
 * tidak berakhir karena salah klik. Tombol Batal difokuskan lebih dulu, Esc atau klik di luar dialog membatalkan.
 * Selama proses keluar dialog tidak bisa ditutup, lalu aplikasi berpindah ke halaman login.
 */
export default function TombolLogout() {
  const { user, logout } = useAuth();
  const [buka, setBuka] = useState(false);
  const [keluar, setKeluar] = useState(false);

  const tutup = () => {
    if (!keluar) setBuka(false);
  };

  const konfirmasi = async () => {
    setKeluar(true);
    await logout(); // selalu berakhir di /login, walau server tidak menjawab
  };

  return (
    <>
      <button
        type="button"
        onClick={() => setBuka(true)}
        className="group/logout w-full flex items-center gap-3 px-3 py-2.5 text-sm font-medium text-slate-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition-all duration-300"
      >
        <LogOut className="w-[18px] h-[18px] text-slate-400 transition-all duration-300 group-hover/logout:text-red-500 group-hover/logout:translate-x-1" />
        <span>Logout</span>
      </button>

      <Modal open={buka} onClose={tutup} maxWidth="max-w-sm">
        <div className="relative px-6 pt-8 pb-6 text-center" aria-labelledby="judul-logout" role="alertdialog">
          {/* Cahaya lembut di belakang ikon */}
          <div className="pointer-events-none absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-rose-50 to-transparent" />

          <div className="relative mx-auto w-16 h-16 rounded-full bg-rose-100 flex items-center justify-center ring-8 ring-rose-50">
            <span className="absolute inset-0 rounded-full bg-rose-200/60 animate-ping [animation-duration:2.4s]" aria-hidden />
            <LogOut className="relative w-7 h-7 text-rose-600" />
          </div>

          <h3 id="judul-logout" className="relative mt-5 text-lg font-semibold text-slate-900">Keluar dari ISM System?</h3>
          <p className="relative mt-1.5 text-[13px] leading-relaxed text-slate-500">
            Sesi Anda akan diakhiri. Anda perlu masuk kembali untuk membuka portal.
          </p>

          {user && (
            <div className="relative mt-5 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-3 text-left">
              <span className="w-10 h-10 shrink-0 rounded-full bg-gradient-to-br from-blue-700 to-blue-950 text-white flex items-center justify-center text-[13px] font-semibold">
                {initialsOf(user.name)}
              </span>
              <span className="min-w-0 flex-1">
                <span className="block truncate text-[13px] font-semibold text-slate-900">{user.name}</span>
                <span className="block truncate text-[11.5px] text-slate-500">
                  {user.role_label}
                  {user.bagian ? ` • ${sectionOf(user)}` : ""}
                </span>
              </span>
              <ShieldCheck className="w-4 h-4 shrink-0 text-emerald-500" aria-hidden />
            </div>
          )}

          <div className="relative mt-6 grid grid-cols-2 gap-3">
            <button
              type="button"
              autoFocus
              onClick={tutup}
              disabled={keluar}
              className="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-[13px] font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 disabled:opacity-50 transition-colors"
            >
              Batal
            </button>
            <button
              type="button"
              onClick={() => void konfirmasi()}
              disabled={keluar}
              className="inline-flex items-center justify-center gap-2 rounded-lg bg-gradient-to-r from-rose-600 to-red-600 px-4 py-2.5 text-[13px] font-semibold text-white shadow-sm shadow-rose-600/30 hover:from-rose-700 hover:to-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/50 disabled:opacity-80 transition-all"
            >
              {keluar ? (
                <>
                  <Loader2 className="w-4 h-4 animate-spin" /> Keluar...
                </>
              ) : (
                "Ya, Keluar"
              )}
            </button>
          </div>

          <p className="relative mt-4 text-[11px] text-slate-400">
            Tekan <kbd className="rounded border border-slate-200 bg-white px-1.5 py-px font-sans text-[10px] text-slate-500">Esc</kbd> untuk membatalkan
          </p>
        </div>
      </Modal>
    </>
  );
}
