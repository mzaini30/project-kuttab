import { Platform } from 'react-native';
import * as SecureStore from 'expo-secure-store';
import AsyncStorage from '@react-native-async-storage/async-storage';

const TOKEN_KEY = 'homeschooling.token';
const LEGACY_KEY = '@homeschooling_token';
const OPTIONS = { keychainAccessible: SecureStore.WHEN_UNLOCKED_THIS_DEVICE_ONLY };
let webToken = null;

// Token versi lama dihapus; pengguna masuk kembali setelah pembaruan ini.
async function removeLegacyToken() {
  await AsyncStorage.removeItem(LEGACY_KEY);
}

export async function getToken() {
  await removeLegacyToken();
  return Platform.OS === 'web' ? webToken : SecureStore.getItemAsync(TOKEN_KEY, OPTIONS);
}

export async function setToken(token) {
  await removeLegacyToken();
  if (Platform.OS === 'web') {
    webToken = token;
  } else {
    await SecureStore.setItemAsync(TOKEN_KEY, token, OPTIONS);
  }
}

export async function clearToken() {
  webToken = null;
  await removeLegacyToken();
  if (Platform.OS !== 'web') await SecureStore.deleteItemAsync(TOKEN_KEY, OPTIONS);
}
