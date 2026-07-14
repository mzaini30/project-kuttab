import React, { createContext, useContext, useEffect, useState } from "react";
import * as authService from "../services/auth";

const AuthContext = createContext(null);

/**
 * Menyediakan state autentikasi global: user, status loading,
 * serta aksi signIn / signOut.
 */
export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [initializing, setInitializing] = useState(true);

  // Saat aplikasi dibuka, coba pulihkan sesi dari token tersimpan.
  useEffect(() => {
    (async () => {
      try {
        const token = await authService.getStoredToken();
        if (token) {
          const profile = await authService.fetchProfile();
          setUser(profile);
        }
      } catch (e) {
        // Token tidak valid / kadaluarsa — abaikan, user diarahkan ke login.
        setUser(null);
      } finally {
        setInitializing(false);
      }
    })();
  }, []);

  async function signIn(email, password) {
    await authService.login(email, password);
    // Ambil profil lengkap (termasuk daftar anak untuk parent).
    const profile = await authService.fetchProfile();
    setUser(profile);
    return profile;
  }

  async function signOut() {
    await authService.logout();
    setUser(null);
  }

  return (
    <AuthContext.Provider value={{ user, initializing, signIn, signOut }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error("useAuth harus dipakai di dalam <AuthProvider>");
  }
  return ctx;
}
