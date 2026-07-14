import React from "react";
import { Pressable } from "react-native";
import * as Haptics from "expo-haptics";
import Animated, {
  useSharedValue,
  useAnimatedStyle,
  withSpring,
  useReducedMotion,
} from "react-native-reanimated";

const AnimatedPressable = Animated.createAnimatedComponent(Pressable);

/**
 * Pressable dengan umpan balik "squish" halus (scale spring) saat ditekan,
 * plus haptic ringan. Menghormati preferensi reduced-motion.
 */
export default function PressableScale({
  children,
  onPress,
  haptic = true,
  style,
  ...rest
}) {
  const scale = useSharedValue(1);
  const reduceMotion = useReducedMotion();

  const animatedStyle = useAnimatedStyle(() => ({
    transform: [{ scale: scale.value }],
  }));

  function handlePressIn() {
    if (!reduceMotion) {
      scale.value = withSpring(0.96, { damping: 15, stiffness: 320 });
    }
  }

  function handlePressOut() {
    scale.value = withSpring(1, { damping: 15, stiffness: 320 });
  }

  function handlePress(e) {
    if (haptic) {
      // Getaran ringan sebagai konfirmasi sentuhan
      Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light).catch(() => {});
    }
    onPress?.(e);
  }

  return (
    <AnimatedPressable
      onPressIn={handlePressIn}
      onPressOut={handlePressOut}
      onPress={handlePress}
      style={[animatedStyle, style]}
      {...rest}
    >
      {children}
    </AnimatedPressable>
  );
}
