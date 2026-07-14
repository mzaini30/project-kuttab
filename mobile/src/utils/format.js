/** Utilitas format tampilan. */

/** Format angka menjadi Rupiah, mis. 150000 -> "Rp150.000". */
export function formatRupiah(value) {
  const n = Number(value) || 0;
  return "Rp" + n.toLocaleString("id-ID");
}

/** Inisial nama (maks 2 huruf) untuk avatar. */
export function initials(name = "") {
  return name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((s) => s.charAt(0).toUpperCase())
    .join("");
}

/** Jam lokal HH:mm dari ISO string. */
export function formatTime(iso) {
  if (!iso) return "-";
  try {
    return new Date(iso).toLocaleTimeString("id-ID", {
      hour: "2-digit",
      minute: "2-digit",
    });
  } catch {
    return "-";
  }
}

/** Tanggal lokal "d MMM yyyy" dari ISO/date string. */
export function formatDate(iso) {
  if (!iso) return "-";
  try {
    return new Date(iso).toLocaleDateString("id-ID", {
      day: "numeric",
      month: "short",
      year: "numeric",
    });
  } catch {
    return "-";
  }
}

/** Tanggal YYYY-MM-DD untuk hari ini (lokal). */
export function todayString() {
  const d = new Date();
  const m = String(d.getMonth() + 1).padStart(2, "0");
  const day = String(d.getDate()).padStart(2, "0");
  return `${d.getFullYear()}-${m}-${day}`;
}
