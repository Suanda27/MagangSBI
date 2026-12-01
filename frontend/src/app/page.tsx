import Link from "next/link";
import {
  Activity,
  ArrowRight,
  Bell,
  ChartColumn,
  Check,
  ClipboardList,
  Eye,
  Lock,
  Paperclip,
  Settings,
  ShieldCheck,
  User,
  Wrench,
} from "lucide-react";
import NavbarLanding from "@/components/landing/navbar-landing";
import Muncul from "@/components/landing/muncul";
import VisualHero from "@/components/landing/visual-hero";
import LogoSbi from "@/components/shared/logo-sbi";
import { CountUp } from "@/components/fx/motion";

const LANGKAH = [
  {
    no: "01",
    judul: "Diajukan",
    isi: "Karyawan memilih section, kategori, dan layanan, mengisi lokasi serta urgensi, lalu melampirkan berkas. Nomor tiket dibuat otomatis.",
  },
  {
    no: "02",
    judul: "Diproses",
    isi: "PIC section menerima tiket dan mengerjakannya. Bila perlu menunggu, status dapat ditunda dengan alasan yang tercatat.",
  },
  {
    no: "03",
    judul: "Menunggu Konfirmasi",
    isi: "PIC mengirim bukti pekerjaan. Karyawan meninjau hasilnya dan menyatakan sesuai atau perlu revisi beserta alasannya.",
  },
  {
    no: "04",
    judul: "Selesai",
    isi: "Tiket ditutup setelah disetujui, atau otomatis setelah 3 hari kerja. Seluruh riwayatnya tetap tersimpan.",
  },
];

const FITUR = [
  { ikon: ClipboardList, judul: "Pengajuan yang terarah", isi: "Alur bertahap dari section, layanan, hingga lokasi plant dan lantai, sehingga permintaan masuk lengkap dan tepat sasaran." },
  { ikon: Bell, judul: "Pantau dan terima kabar", isi: "Setiap perubahan status memunculkan notifikasi di lonceng, jadi tidak perlu bertanya satu per satu." },
  { ikon: Paperclip, judul: "Lampiran yang aman", isi: "Unggah JPG, PNG, atau PDF. Berkas disimpan privat dan hanya dapat dibuka oleh pihak yang berhak." },
  { ikon: ChartColumn, judul: "Laporan dan ekspor", isi: "Ringkasan, tren, dan rekap per periode, lengkap dengan ekspor ke Excel, PDF, dan CSV." },
  { ikon: ShieldCheck, judul: "Akses sesuai peran", isi: "Karyawan, PIC, Supervisor, dan Admin hanya melihat dan melakukan hal yang menjadi haknya." },
  { ikon: Activity, judul: "Riwayat yang tercatat", isi: "Setiap langkah tiket terekam dalam log aktivitas, dari diajukan sampai selesai." },
];

const PERAN = [
  { ikon: User, judul: "Karyawan", butir: ["Mengajukan dan memantau permintaan", "Meninjau hasil kerja PIC", "Menerima notifikasi status"] },
  { ikon: Wrench, judul: "PIC", butir: ["Menerima antrean section sendiri", "Mengubah status dan mengirim bukti", "Melihat laporan pribadi"] },
  { ikon: Eye, judul: "Supervisor", butir: ["Memantau tiket section", "Membaca laporan dan tren", "Mengekspor rekap"] },
  { ikon: Settings, judul: "Admin", butir: ["Mengelola pengguna dan PIC", "Mengatur section, layanan, dan lokasi", "Melihat seluruh permintaan"] },
];

const SECTION = ["ASM", "HR", "IS", "PE", "GA"];

export default function Beranda() {
  return (
    <main className="bg-white text-slate-900 antialiased">
      <NavbarLanding />

      {/* HERO */}
      <section className="relative isolate overflow-hidden bg-[#0a1430] text-white">
        <div className="lp-blob absolute -left-40 -top-40 -z-10 h-[34rem] w-[34rem] rounded-full bg-blue-600/30 blur-3xl" />
        <div className="lp-blob absolute -right-32 top-1/4 -z-10 h-[28rem] w-[28rem] rounded-full bg-indigo-500/25 blur-3xl" style={{ animationDelay: "-8s" }} />
        <div className="absolute inset-0 -z-10 opacity-[0.12] [background-image:radial-gradient(#93c5fd_1px,transparent_1px)] [background-size:26px_26px]" />
        <div className="absolute inset-0 -z-10 bg-gradient-to-b from-transparent via-transparent to-[#0a1430]" />

        {/* Tanda raksasa berputar pelan sebagai latar */}
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src="/logo/logo-sbi-tanda-putih.svg" alt="" aria-hidden className="lp-orbit pointer-events-none absolute -right-48 top-8 -z-10 hidden h-[44rem] w-[44rem] opacity-[0.045] lg:block" />

        <div className="mx-auto grid max-w-6xl items-center gap-16 px-5 pb-24 pt-32 sm:px-8 grid-cols-1 lg:grid-cols-[1.05fr_0.95fr] lg:pb-32 lg:pt-40">
          <div className="min-w-0">
            <Muncul>
              <span className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.07] px-4 py-1.5 text-xs font-medium text-blue-100 backdrop-blur">
                <span className="relative flex h-2 w-2">
                  <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400/70" />
                  <span className="relative inline-flex h-2 w-2 rounded-full bg-emerald-400" />
                </span>
                Sistem layanan internal PT Sumitomo Wiring Systems Batam Indonesia
              </span>
            </Muncul>

            <Muncul jeda={120}>
              <h1 className="mt-7 text-4xl font-bold leading-[1.08] tracking-tight sm:text-5xl lg:text-[3.6rem]">
                <span className="lp-teks-gradien">Satu pintu</span> untuk setiap permintaan layanan internal.
              </h1>
            </Muncul>

            <Muncul jeda={240}>
              <p className="mt-6 max-w-xl text-base leading-relaxed text-blue-100/75 sm:text-lg">
                Ajukan, pantau, dan selesaikan permintaan ke lima section, dari pengajuan sampai konfirmasi, dalam satu platform yang rapi, terukur, dan transparan.
              </p>
            </Muncul>

            <Muncul jeda={360}>
              <div className="mt-9 flex flex-col gap-3 sm:flex-row">
                <Link
                  href="/login"
                  className="lp-tombol-terang group inline-flex items-center justify-center gap-2 rounded-full bg-white px-7 py-3.5 text-sm font-semibold text-[#102046] shadow-xl shadow-blue-950/40"
                >
                  Masuk ke Sistem
                  <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" />
                </Link>
                <Link
                  href="/register"
                  className="inline-flex items-center justify-center gap-2 rounded-full border border-white/25 bg-white/[0.06] px-7 py-3.5 text-sm font-semibold text-white backdrop-blur transition-colors hover:bg-white/[0.12]"
                >
                  Daftar Akun Baru
                </Link>
              </div>
            </Muncul>

            <Muncul jeda={480}>
              <dl className="mt-12 grid max-w-md grid-cols-3 gap-6 border-t border-white/10 pt-8">
                {[
                  { n: 5, l: "Section layanan" },
                  { n: 4, l: "Peran pengguna" },
                  { n: 6, l: "Status tiket" },
                ].map((s) => (
                  <div key={s.l}>
                    <dt className="sr-only">{s.l}</dt>
                    <dd className="text-3xl font-bold tracking-tight text-white">
                      <CountUp value={s.n} delay={600} />
                    </dd>
                    <p className="mt-1 text-xs text-blue-200/60">{s.l}</p>
                  </div>
                ))}
              </dl>
            </Muncul>
          </div>

          <Muncul jeda={300} className="min-w-0 lg:pl-4">
            <VisualHero />
          </Muncul>
        </div>

        {/* Lengkung pemisah */}
        <svg className="absolute inset-x-0 bottom-0 block h-12 w-full text-white sm:h-16" viewBox="0 0 1440 64" preserveAspectRatio="none" aria-hidden>
          <path fill="currentColor" d="M0 64V32c240 28 480 40 720 32 240-8 480-32 720-32v32z" />
        </svg>
      </section>

      {/* ALUR */}
      <section id="alur" className="relative scroll-mt-16 bg-white py-24 sm:py-28">
        <div className="mx-auto max-w-6xl px-5 sm:px-8">
          <Muncul className="mx-auto max-w-2xl text-center">
            <p className="text-xs font-semibold uppercase tracking-[0.2em] text-blue-600">Alur tiket</p>
            <h2 className="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl text-balance">Dari pengajuan sampai selesai, tiap langkah tercatat.</h2>
            <p className="mt-4 text-slate-500">Empat tahap yang jelas, sehingga siapa pun tahu posisi permintaannya dan apa yang terjadi berikutnya.</p>
          </Muncul>

          <div className="relative mt-16">
            <Muncul className="lp-garis-alur absolute left-0 right-0 top-7 hidden h-px bg-gradient-to-r from-transparent via-blue-200 to-transparent lg:block">
              <span />
            </Muncul>
            <ol className="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
              {LANGKAH.map((l, i) => (
                <Muncul as="li" key={l.no} jeda={i * 130} className="relative">
                  <div className="lp-kartu-langkah group relative h-full rounded-3xl border border-slate-200/80 bg-white p-7">
                    <span className="relative z-10 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-[#1e2a8a] to-[#0a1161] text-sm font-bold text-white shadow-lg shadow-blue-900/25 transition-transform duration-500 group-hover:-rotate-6 group-hover:scale-110">
                      {l.no}
                    </span>
                    <h3 className="mt-5 text-lg font-semibold text-slate-900">{l.judul}</h3>
                    <p className="mt-2 text-sm leading-relaxed text-slate-500">{l.isi}</p>
                  </div>
                </Muncul>
              ))}
            </ol>
          </div>

          <Muncul className="mx-auto mt-10 max-w-2xl rounded-2xl border border-rose-100 bg-rose-50/60 px-5 py-4 text-center text-sm text-slate-600">
            PIC juga dapat <span className="font-semibold text-rose-700">menolak</span> tiket dengan alasan yang wajib diisi, dan karyawan dapat meminta <span className="font-semibold text-blue-700">revisi</span> sampai hasilnya sesuai.
          </Muncul>
        </div>
      </section>

      {/* FITUR */}
      <section id="fitur" className="relative scroll-mt-16 overflow-hidden bg-[#f5f7fc] py-24 sm:py-28">
        <div className="absolute left-1/2 top-0 -z-0 h-px w-3/4 -translate-x-1/2 bg-gradient-to-r from-transparent via-blue-300/50 to-transparent" />
        <div className="relative mx-auto max-w-6xl px-5 sm:px-8">
          <Muncul className="mx-auto max-w-2xl text-center">
            <p className="text-xs font-semibold uppercase tracking-[0.2em] text-blue-600">Fitur</p>
            <h2 className="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl text-balance">Dirancang untuk kerja layanan <span className="whitespace-nowrap">sehari-hari.</span></h2>
            <p className="mt-4 text-slate-500">Semua yang dibutuhkan untuk mengelola permintaan antarbagian, tanpa lembar kerja dan pesan yang tercecer.</p>
          </Muncul>

          <div className="mt-16 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {FITUR.map((f, i) => (
              <Muncul key={f.judul} jeda={(i % 3) * 110}>
                <article className="lp-kartu group relative h-full overflow-hidden rounded-3xl border border-slate-200/80 bg-white p-7">
                  <span className="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-700 ring-1 ring-blue-100 transition-all duration-500 group-hover:bg-gradient-to-br group-hover:from-[#1e2a8a] group-hover:to-[#0a1161] group-hover:text-white group-hover:ring-0">
                    <f.ikon className="h-5 w-5" />
                  </span>
                  <h3 className="mt-5 text-base font-semibold text-slate-900">{f.judul}</h3>
                  <p className="mt-2 text-sm leading-relaxed text-slate-500">{f.isi}</p>
                </article>
              </Muncul>
            ))}
          </div>
        </div>
      </section>

      {/* PERAN */}
      <section id="peran" className="relative scroll-mt-16 bg-white py-24 sm:py-28">
        <div className="mx-auto max-w-6xl px-5 sm:px-8">
          <Muncul className="mx-auto max-w-2xl text-center">
            <p className="text-xs font-semibold uppercase tracking-[0.2em] text-blue-600">Peran</p>
            <h2 className="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl text-balance">Setiap peran punya ruang kerjanya sendiri.</h2>
          </Muncul>

          <div className="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            {PERAN.map((p, i) => (
              <Muncul key={p.judul} jeda={i * 100}>
                <article className="lp-kartu-gelap group relative h-full overflow-hidden rounded-3xl bg-gradient-to-b from-[#13265a] to-[#0a1430] p-7 text-white">
                  <div className="absolute -right-10 -top-10 h-36 w-36 rounded-full bg-blue-400/10 blur-2xl transition-opacity duration-500 group-hover:opacity-100" />
                  <span className="relative flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/15">
                    <p.ikon className="h-5 w-5 text-blue-200" />
                  </span>
                  <h3 className="relative mt-5 text-lg font-semibold">{p.judul}</h3>
                  <ul className="relative mt-4 space-y-2.5">
                    {p.butir.map((b) => (
                      <li key={b} className="flex gap-2.5 text-sm text-blue-100/75">
                        <Check className="mt-0.5 h-4 w-4 shrink-0 text-blue-300" />
                        {b}
                      </li>
                    ))}
                  </ul>
                </article>
              </Muncul>
            ))}
          </div>

          <Muncul className="mt-14">
            <div className="flex flex-col items-center gap-5 rounded-3xl border border-slate-200/80 bg-[#f5f7fc] px-6 py-8 sm:flex-row sm:justify-between sm:px-10">
              <div className="text-center sm:text-left">
                <p className="text-sm font-semibold text-slate-900">Lima section dalam satu platform</p>
                <p className="mt-1 text-sm text-slate-500">Permintaan diarahkan langsung ke section yang tepat.</p>
              </div>
              <ul className="flex flex-wrap justify-center gap-2.5">
                {SECTION.map((s) => (
                  <li key={s} className="lp-lencana rounded-xl border border-blue-100 bg-white px-4 py-2 text-sm font-bold tracking-wider text-[#102046] shadow-sm">
                    {s}
                  </li>
                ))}
              </ul>
            </div>
          </Muncul>
        </div>
      </section>

      {/* CTA */}
      <section className="relative isolate overflow-hidden bg-[#0a1430] py-24 text-white sm:py-28">
        <div className="lp-blob absolute -left-24 top-0 -z-10 h-96 w-96 rounded-full bg-blue-600/30 blur-3xl" />
        <div className="lp-blob absolute -right-24 bottom-0 -z-10 h-96 w-96 rounded-full bg-indigo-500/25 blur-3xl" style={{ animationDelay: "-10s" }} />
        <div className="absolute inset-0 -z-10 opacity-[0.1] [background-image:radial-gradient(#93c5fd_1px,transparent_1px)] [background-size:26px_26px]" />
        <Muncul className="mx-auto flex max-w-3xl flex-col items-center px-5 text-center sm:px-8">
          <LogoSbi jenis="tanda" warna="putih" gambarClassName="h-16 w-16" />
          <h2 className="mt-8 text-3xl font-bold tracking-tight sm:text-4xl">Siap menyederhanakan layanan internal Anda?</h2>
          <p className="mt-4 max-w-xl text-blue-100/70">Masuk dengan akun Anda, atau daftar sebagai karyawan untuk mulai mengajukan permintaan.</p>
          <div className="mt-9 flex flex-col gap-3 sm:flex-row">
            <Link href="/login" className="lp-tombol-terang group inline-flex items-center justify-center gap-2 rounded-full bg-white px-8 py-3.5 text-sm font-semibold text-[#102046] shadow-xl shadow-blue-950/40">
              Masuk ke Sistem
              <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" />
            </Link>
            <Link href="/register" className="inline-flex items-center justify-center rounded-full border border-white/25 bg-white/[0.06] px-8 py-3.5 text-sm font-semibold text-white backdrop-blur transition-colors hover:bg-white/[0.12]">
              Daftar Akun Baru
            </Link>
          </div>
          <p className="mt-8 inline-flex items-center gap-2 text-xs text-blue-200/50">
            <Lock className="h-3.5 w-3.5" />
            Akses dibatasi sesuai peran dan data dilindungi
          </p>
        </Muncul>
      </section>

      {/* FOOTER */}
      <footer className="border-t border-white/10 bg-[#07101f] py-8 text-blue-200/55">
        <div className="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-5 text-xs sm:flex-row sm:px-8">
          <p>&copy; 2026 PT Sumitomo Wiring Systems Batam Indonesia. Hak cipta dilindungi.</p>
          <p>ISM System &middot; Internal Service</p>
        </div>
      </footer>
    </main>
  );
}
