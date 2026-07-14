import React from "react";
import { View } from "react-native";

/**
 * Kartu putih dengan shadow lembut untuk mengelompokkan konten.
 */
export default function Card({ children, className = "" }) {
  return (
    <View
      className={`rounded-3xl bg-card p-4 ${className}`}
      style={{
        // Shadow halus & lembut (soft clay) lintas platform
        shadowColor: "#0d9488",
        shadowOpacity: 0.1,
        shadowRadius: 16,
        shadowOffset: { width: 0, height: 6 },
        elevation: 3,
      }}
    >
      {children}
    </View>
  );
}
