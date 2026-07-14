import React from "react";
import { View, Text, Pressable } from "react-native";

/**
 * Segmented control untuk berpindah tab dalam satu layar.
 *
 * @param {{key: string, label: string}[]} tabs
 * @param {string} active
 * @param {(key: string) => void} onChange
 */
export default function SegmentedTabs({ tabs, active, onChange }) {
  return (
    <View className="flex-row rounded-2xl bg-primary-light p-1">
      {tabs.map((tab) => {
        const isActive = tab.key === active;
        return (
          <Pressable
            key={tab.key}
            onPress={() => onChange(tab.key)}
            className={`flex-1 items-center rounded-xl py-2.5 ${
              isActive ? "bg-card" : ""
            }`}
            style={
              isActive
                ? {
                    shadowColor: "#134e4a",
                    shadowOpacity: 0.08,
                    shadowRadius: 6,
                    shadowOffset: { width: 0, height: 2 },
                    elevation: 2,
                  }
                : undefined
            }
            accessibilityRole="tab"
            accessibilityState={{ selected: isActive }}
          >
            <Text
              className={`text-sm font-semibold ${
                isActive ? "text-primary" : "text-ink-muted"
              }`}
            >
              {tab.label}
            </Text>
          </Pressable>
        );
      })}
    </View>
  );
}
