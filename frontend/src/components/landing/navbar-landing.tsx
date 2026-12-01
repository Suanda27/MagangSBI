"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { ArrowRight, Menu, X } from "lucide-react";
import LogoSbi from "@/components/shared/logo-sbi";

const TAUTAN = [
  { href: "#alur", label: "Alur" },
  { href: "#fitur", label: "Fitur" },
  { href: "#peran", label: "Peran" },
];

export default function NavbarLanding() {
  const [terbuka, setTerbuka] = useState(false);
  const [bergulir, setBergulir] = useState(false);

  useEffect(() => {
    const onScroll = () => setBergulir(window.scrollY > 12);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  return (
    <header
      className={`fixed inset-x-0 top-0 z-50 transition-all duration-500 ${
        bergulir ? "border-b border-white/10 bg-[#0a1430]/80 backdrop-blur-xl" : "border-b border-transparent bg-transparent"
      }`}
    >
      <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-5 sm:px-8">
        <Link href="/" className="flex items-center gap-3" aria-label="ISM System, beranda">
          <LogoSbi jenis="tanda" warna="putih" gambarClassName="h-9 w-9" />
          <span className="flex flex-col leading-tight">
            <span className="text-[15px] font-semibold tracking-tight text-white">ISM System</span>
            <span className="text-[11px] text-blue-200/70">Internal Service</span>
          </span>
        </Link>

        <nav className="hidden items-center gap-8 md:flex" aria-label="Navigasi utama">
          {TAUTAN.map((t) => (
            <a key={t.href} href={t.href} className="lp-tautan text-sm font-medium text-blue-100/80 transition-colors hover:text-white">
              {t.label}
            </a>
          ))}
        </nav>

        <div className="hidden items-center gap-3 md:flex">
          <Link href="/login" className="rounded-full px-4 py-2 text-sm font-semibold text-white/90 transition-colors hover:text-white">
            Masuk
          </Link>
          <Link
            href="/register"
            className="lp-tombol-terang group inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2 text-sm font-semibold text-[#102046] shadow-lg shadow-blue-950/30"
          >
            Daftar
            <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
          </Link>
        </div>

        <button
          type="button"
          onClick={() => setTerbuka((v) => !v)}
          className="inline-flex h-10 w-10 items-center justify-center rounded-lg text-white md:hidden"
          aria-label={terbuka ? "Tutup menu" : "Buka menu"}
          aria-expanded={terbuka}
        >
          {terbuka ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
        </button>
      </div>

      {terbuka && (
        <div className="border-t border-white/10 bg-[#0a1430]/95 px-5 pb-5 pt-3 backdrop-blur-xl md:hidden">
          <nav className="flex flex-col" aria-label="Navigasi seluler">
            {TAUTAN.map((t) => (
              <a key={t.href} href={t.href} onClick={() => setTerbuka(false)} className="py-3 text-sm font-medium text-blue-100/90">
                {t.label}
              </a>
            ))}
          </nav>
          <div className="mt-3 grid grid-cols-2 gap-3">
            <Link href="/login" className="rounded-full border border-white/20 py-2.5 text-center text-sm font-semibold text-white">
              Masuk
            </Link>
            <Link href="/register" className="rounded-full bg-white py-2.5 text-center text-sm font-semibold text-[#102046]">
              Daftar
            </Link>
          </div>
        </div>
      )}
    </header>
  );
}
