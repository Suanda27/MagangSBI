type Props = {
  /** "lengkap" = tanda + tulisan, "tanda" = hanya tanda. */
  jenis?: "lengkap" | "tanda";
  /** "biru" untuk latar terang, "putih" untuk latar gelap. */
  warna?: "biru" | "putih";
  /** Kelas untuk pembungkus (posisi, margin, animasi masuk). */
  className?: string;
  /** Kelas untuk gambar (ukuran). */
  gambarClassName?: string;
};

/**
 * Logo SBI dengan efek: kilau yang menyapu bentuk logo, cahaya lembut di belakangnya,
 * dan putaran saat disorot kursor. Efek mati otomatis bila pengguna memilih "kurangi gerakan".
 */
export default function LogoSbi({ jenis = "lengkap", warna = "biru", className = "", gambarClassName = "h-10 w-auto" }: Props) {
  const berkas = `/logo/logo-sbi${jenis === "tanda" ? "-tanda" : ""}${warna === "putih" ? "-putih" : ""}.svg`;
  const topeng = `url(${berkas})`;

  return (
    <span className={`logo-fx logo-fx-${jenis} logo-fx-${warna} ${className}`}>
      <span aria-hidden className="logo-fx-cahaya" />
      {/* eslint-disable-next-line @next/next/no-img-element */}
      <img src={berkas} alt="Logo PT. Sumitomo Wiring Systems Batam Indonesia" className={`logo-fx-gambar ${gambarClassName}`} />
      <span aria-hidden className="logo-fx-kilau" style={{ maskImage: topeng, WebkitMaskImage: topeng }} />
    </span>
  );
}
