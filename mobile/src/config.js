import { Platform } from "react-native";

/**
 * Base URL API Laravel.
 *
 * Catatan:
 * - Android Emulator mengakses host melalui 10.0.2.2 (bukan localhost).
 * - iOS Simulator & Web bisa memakai 127.0.0.1.
 * - Untuk perangkat fisik, ganti dengan IP LAN komputer (mis. http://192.168.1.10:8001).
 *
 * Port 8001 dipakai karena port 8000 di mesin ini sudah dipakai aplikasi lain.
 */
const LOCAL_HOSTS = {
  android: "http://10.0.2.2:8001",
  ios: "http://127.0.0.1:8001",
  default: "http://127.0.0.1:8001",
};

const configuredUrl = process.env.EXPO_PUBLIC_API_BASE_URL;
if (!__DEV__ && !configuredUrl?.startsWith('https://')) {
  throw new Error('EXPO_PUBLIC_API_BASE_URL wajib menggunakan HTTPS pada build produksi.');
}

export const API_BASE_URL = configuredUrl
  ?? (LOCAL_HOSTS[Platform.OS] ?? LOCAL_HOSTS.default) + "/api";
