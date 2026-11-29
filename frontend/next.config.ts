import type { NextConfig } from "next";

const isProd = process.env.NODE_ENV === "production";

/**
 * URL backend (Sanctum SPA). Diambil dari variabel yang sama dengan lib/axios.ts. Variabel NEXT_PUBLIC_ ditanam saat
 * build, jadi header ini ikut mengikuti URL backend yang dipakai saat `npm run build`.
 */
const backend = new URL(process.env.NEXT_PUBLIC_BACKEND_URL || "http://localhost:8000");
const backendHttps = backend.protocol === "https:";

/**
 * Content-Security-Policy tanpa nonce (nonce lewat proxy membuat semua halaman dinamis). 'unsafe-inline' pada skrip
 * dibutuhkan skrip bootstrap Next.js; perlindungan utamanya tetap berlaku: tidak ada sumber eksternal, tidak bisa
 * dibingkai, tidak ada <object>, <base>, atau form ke luar, dan sambungan jaringan hanya ke diri sendiri dan backend.
 * Hanya dipasang pada build produksi: mode `next dev` butuh eval dan websocket untuk HMR, jadi dibiarkan tanpa CSP.
 */
const csp = [
  "default-src 'self'",
  "script-src 'self' 'unsafe-inline'",
  "style-src 'self' 'unsafe-inline'",
  "img-src 'self' data: blob:",
  "font-src 'self' data:",
  `connect-src 'self' ${backend.origin}`,
  "object-src 'none'",
  "base-uri 'self'",
  "form-action 'self'",
  "frame-ancestors 'none'",
  ...(backendHttps ? ["upgrade-insecure-requests"] : []),
].join("; ");

const headerKeamanan = [
  ...(isProd ? [{ key: "Content-Security-Policy", value: csp }] : []),
  { key: "X-Frame-Options", value: "DENY" },
  { key: "X-Content-Type-Options", value: "nosniff" },
  { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
  { key: "Permissions-Policy", value: "camera=(), microphone=(), geolocation=(), payment=(), usb=()" },
  // HSTS hanya bila backend memakai HTTPS di build produksi (tanda lingkungan HTTPS sungguhan); jangan pernah di localhost.
  ...(isProd && backendHttps ? [{ key: "Strict-Transport-Security", value: "max-age=63072000; includeSubDomains" }] : []),
];

const nextConfig: NextConfig = {
  poweredByHeader: false, // jangan umumkan "X-Powered-By: Next.js"
  async headers() {
    return [{ source: "/:path*", headers: headerKeamanan }];
  },
};

export default nextConfig;
