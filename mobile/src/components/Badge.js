import React from "react";
import { View, Text } from "react-native";

/**
 * Pill badge kecil dengan varian warna semantik.
 * variant: success | warning | danger | info | neutral
 */
const VARIANTS = {
  success: { bg: "bg-green-100", text: "text-green-700" },
  warning: { bg: "bg-amber-100", text: "text-amber-700" },
  danger: { bg: "bg-red-100", text: "text-red-700" },
  info: { bg: "bg-primary-light", text: "text-primary-dark" },
  neutral: { bg: "bg-slate-100", text: "text-slate-600" },
};

export default function Badge({ label, variant = "neutral" }) {
  const v = VARIANTS[variant] ?? VARIANTS.neutral;
  return (
    <View className={`self-start rounded-full px-3 py-1 ${v.bg}`}>
      <Text className={`text-xs font-semibold ${v.text}`}>{label}</Text>
    </View>
  );
}
