import React, { useEffect } from "react";
import { View } from "react-native";
import Animated, {
  useSharedValue,
  useAnimatedStyle,
  withRepeat,
  withTiming,
  useReducedMotion,
  Easing,
} from "react-native-reanimated";
import Card from "./Card";

/**
 * Blok skeleton dengan animasi pulse lembut (opacity).
 * Menghormati reduced-motion (statis bila diaktifkan).
 */
export function SkeletonBlock({ className = "", style }) {
  const opacity = useSharedValue(0.5);
  const reduceMotion = useReducedMotion();

  useEffect(() => {
    if (reduceMotion) return;
    opacity.value = withRepeat(
      withTiming(1, { duration: 800, easing: Easing.inOut(Easing.ease) }),
      -1,
      true
    );
  }, [reduceMotion, opacity]);

  const animatedStyle = useAnimatedStyle(() => ({ opacity: opacity.value }));

  return (
    <Animated.View
      className={`rounded-xl bg-primary-light ${className}`}
      style={[animatedStyle, style]}
    />
  );
}

/** Kartu skeleton menyerupai item daftar (avatar + 2 baris teks). */
export function SkeletonCard() {
  return (
    <Card className="flex-row items-center">
      <SkeletonBlock className="h-12 w-12 rounded-2xl" />
      <View className="ml-4 flex-1 gap-2">
        <SkeletonBlock className="h-4 w-2/3" />
        <SkeletonBlock className="h-3 w-1/3" />
      </View>
    </Card>
  );
}

/** Daftar beberapa kartu skeleton. */
export function SkeletonList({ count = 3 }) {
  return (
    <View className="gap-3">
      {Array.from({ length: count }).map((_, i) => (
        <SkeletonCard key={i} />
      ))}
    </View>
  );
}
