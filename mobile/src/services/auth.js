import AsyncStorage from "@react-native-async-storage/async-storage";
import api, { TOKEN_KEY } from "./api";

/**
 * Kumpulan fungsi pemanggilan API terkait autentikasi & data.
 * Semua response API memakai format standar { success, message, data }.
 */

export async function login(email, password) {
  const { data } = await api.post("/login", {
    email,
    password,
    device_name: "mobile",
  });
  const token = data?.data?.token;
  if (token) {
    await AsyncStorage.setItem(TOKEN_KEY, token);
  }
  return data?.data?.user;
}

export async function fetchProfile() {
  const { data } = await api.get("/profile");
  return data?.data;
}

export async function logout() {
  try {
    await api.post("/logout");
  } finally {
    await AsyncStorage.removeItem(TOKEN_KEY);
  }
}

export async function getStoredToken() {
  return AsyncStorage.getItem(TOKEN_KEY);
}

/**
 * Ambil jadwal sesuai peran user yang login.
 * @param {string} [date] filter tanggal opsional (YYYY-MM-DD)
 */
export async function fetchSchedules(date) {
  const { data } = await api.get("/schedules", {
    params: date ? { date } : {},
  });
  return data?.data ?? [];
}

/** Daftar anak (siswa) milik orang tua yang login. */
export async function fetchChildren() {
  const { data } = await api.get("/children");
  return data?.data ?? [];
}

/** Riwayat SPP seorang anak. Mengembalikan { student, unpaid_count, payments }. */
export async function fetchStudentSpp(studentId) {
  const { data } = await api.get(`/students/${studentId}/spp`);
  return data?.data ?? { payments: [], unpaid_count: 0 };
}

/** Daftar rapot beserta nilai seorang anak. */
export async function fetchStudentReportCards(studentId) {
  const { data } = await api.get(`/students/${studentId}/report-cards`);
  return data?.data ?? [];
}

/** Riwayat absensi seorang anak. */
export async function fetchStudentAttendances(studentId) {
  const { data } = await api.get(`/students/${studentId}/attendances`);
  return data?.data ?? [];
}
