"use client";

import { useEffect, useRef, useState } from "react";

/** Membungkus konten agar muncul halus (naik + memudar) saat masuk layar. */
export default function Muncul({
  children,
  className = "",
  jeda = 0,
  as: Tag = "div",
}: {
  children: React.ReactNode;
  className?: string;
  /** Jeda animasi dalam milidetik, untuk efek berurutan. */
  jeda?: number;
  as?: "div" | "section" | "li" | "article";
}) {
  const ref = useRef<HTMLElement>(null);
  const [tampil, setTampil] = useState(false);

  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    const pengamat = new IntersectionObserver(
      ([e]) => {
        if (e.isIntersecting) {
          setTampil(true);
          pengamat.disconnect();
        }
      },
      { threshold: 0.15, rootMargin: "0px 0px -40px 0px" },
    );
    pengamat.observe(el);
    return () => pengamat.disconnect();
  }, []);

  return (
    <Tag
      ref={ref as never}
      className={`lp-muncul ${tampil ? "lp-masuk" : ""} ${className}`}
      style={{ transitionDelay: `${jeda}ms` }}
    >
      {children}
    </Tag>
  );
}
