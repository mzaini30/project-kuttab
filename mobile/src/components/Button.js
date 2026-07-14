import React from "react";
import { Pressable, Text, ActivityIndicator } from "react-native";

/**
 * Tombol utama dengan gaya bersih & konsisten.
 */
export default function Button({ label, onPress, loading, disabled, variant = "primary" }) {
  const isDisabled = disabled || loading;

  const base = "w-full flex-row items-center justify-center rounded-2xl py-4";
  const variants = {
    primary: "bg-primary active:bg-primary-dark",
    outline: "border border-slate-300 bg-white active:bg-slate-100",
  };
  const textVariants = {
    primary: "text-white",
    outline: "text-ink",
  };

  return (
    <Pressable
      onPress={onPress}
      disabled={isDisabled}
      className={`${base} ${variants[variant]} ${isDisabled ? "opacity-60" : ""}`}
    >
      {loading ? (
        <ActivityIndicator color={variant === "primary" ? "#fff" : "#0d9488"} />
      ) : (
        <Text className={`text-base font-semibold ${textVariants[variant]}`}>
          {label}
        </Text>
      )}
    </Pressable>
  );
}
