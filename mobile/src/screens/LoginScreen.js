import React, { useState } from "react";
import {
  View,
  Text,
  TextInput,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  Alert,
  Pressable,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { Ionicons } from "@expo/vector-icons";
import Button from "../components/Button";
import { useAuth } from "../context/AuthContext";

/**
 * Halaman login — soft & ramah (tema edukasi teal).
 */
export default function LoginScreen() {
  const { signIn } = useAuth();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);

  async function handleLogin() {
    if (!email || !password) {
      Alert.alert("Lengkapi Data", "Email dan password wajib diisi.");
      return;
    }
    setLoading(true);
    try {
      await signIn(email.trim(), password);
    } catch (error) {
      const message =
        error?.response?.data?.message ||
        "Gagal masuk. Periksa koneksi atau kredensial Anda.";
      Alert.alert("Login Gagal", message);
    } finally {
      setLoading(false);
    }
  }

  return (
    <SafeAreaView className="flex-1 bg-surface">
      <KeyboardAvoidingView
        className="flex-1"
        behavior={Platform.OS === "ios" ? "padding" : undefined}
      >
        <ScrollView
          contentContainerStyle={{ flexGrow: 1, justifyContent: "center" }}
          keyboardShouldPersistTaps="handled"
          className="px-6"
        >
          {/* Branding */}
          <View className="mb-10 items-center">
            <View
              className="mb-4 h-20 w-20 items-center justify-center rounded-4xl bg-primary"
              style={{
                shadowColor: "#0d9488",
                shadowOpacity: 0.35,
                shadowRadius: 16,
                shadowOffset: { width: 0, height: 8 },
                elevation: 6,
              }}
            >
              <Ionicons name="school" size={38} color="#ffffff" />
            </View>
            <Text className="text-3xl font-bold text-ink">Homeschooling</Text>
            <Text className="mt-1 text-base text-ink-muted">
              Pantau belajar si kecil dengan mudah
            </Text>
          </View>

          {/* Form */}
          <View className="gap-4">
            <View>
              <Text className="mb-2 ml-1 text-sm font-semibold text-ink">Email</Text>
              <View className="flex-row items-center rounded-3xl border border-primary-light bg-card px-4">
                <Ionicons name="mail-outline" size={20} color="#5f7d79" />
                <TextInput
                  value={email}
                  onChangeText={setEmail}
                  placeholder="nama@email.com"
                  placeholderTextColor="#94a3b8"
                  autoCapitalize="none"
                  keyboardType="email-address"
                  autoComplete="email"
                  className="ml-3 flex-1 py-4 text-base text-ink"
                />
              </View>
            </View>

            <View>
              <Text className="mb-2 ml-1 text-sm font-semibold text-ink">Password</Text>
              <View className="flex-row items-center rounded-3xl border border-primary-light bg-card px-4">
                <Ionicons name="lock-closed-outline" size={20} color="#5f7d79" />
                <TextInput
                  value={password}
                  onChangeText={setPassword}
                  placeholder="••••••••"
                  placeholderTextColor="#94a3b8"
                  secureTextEntry={!showPassword}
                  autoComplete="password"
                  className="ml-3 flex-1 py-4 text-base text-ink"
                />
                <Pressable
                  onPress={() => setShowPassword((s) => !s)}
                  hitSlop={10}
                  accessibilityLabel={showPassword ? "Sembunyikan password" : "Tampilkan password"}
                >
                  <Ionicons
                    name={showPassword ? "eye-off-outline" : "eye-outline"}
                    size={20}
                    color="#5f7d79"
                  />
                </Pressable>
              </View>
            </View>

            <View className="mt-2">
              <Button label="Masuk" onPress={handleLogin} loading={loading} />
            </View>
          </View>

          <Text className="mt-8 text-center text-xs text-ink-muted">
            Aplikasi Homeschooling • untuk Orang Tua
          </Text>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
