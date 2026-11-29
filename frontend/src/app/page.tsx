import { redirect } from "next/navigation";

/** Halaman awal: langsung ke login. Pengguna yang sudah masuk diteruskan login ke dashboard perannya. */
export default function Home() {
  redirect("/login");
}
