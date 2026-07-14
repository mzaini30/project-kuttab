import React, { useCallback, useEffect, useState } from "react";
import {
  View,
  Text,
  ScrollView,
  RefreshControl,
  Pressable,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { Ionicons } from "@expo/vector-icons";
import Card from "../components/Card";
import Badge from "../components/Badge";
import PressableScale from "../components/PressableScale";
import { SkeletonList } from "../components/Skeleton";
import { useAuth } from "../context/AuthContext";
import { fetchChildren, fetchSchedules } from "../services/auth";
import { initials, formatTime, todayString } from "../utils/format";

export default function DashboardScreen({ navigation }) {
  const { user, signOut } = useAuth();
  const [children, setChildren] = useState(user?.children ?? []);
  const [schedules, setSchedules] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const loadData = useCallback(async () => {
    try {
      const [kids, todaySchedules] = await Promise.all([
        fetchChildren(),
        fetchSchedules(todayString()),
      ]);
      setChildren(kids);
      setSchedules(todaySchedules);
    } catch (e) {
      // biarkan data lama; tampilkan empty state bila kosong
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  function onRefresh() {
    setRefreshing(true);
    loadData();
  }

  return (
    <SafeAreaView className="flex-1 bg-surface" edges={["top", "left", "right"]}>
      <ScrollView
        className="flex-1 px-5"
        contentContainerStyle={{ paddingBottom: 32 }}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor="#0d9488" />
        }
      >
        {/* Header */}
        <View className="mt-2 flex-row items-center justify-between">
          <View className="flex-1 pr-3">
            <Text className="text-sm text-ink-muted">Assalamualaikum,</Text>
            <Text className="text-2xl font-bold text-ink" numberOfLines={1}>
              {user?.name}
            </Text>
          </View>
          <Pressable
            onPress={signOut}
            hitSlop={8}
            className="h-11 w-11 items-center justify-center rounded-2xl bg-card"
            style={{
              shadowColor: "#0d9488",
              shadowOpacity: 0.1,
              shadowRadius: 8,
              shadowOffset: { width: 0, height: 3 },
              elevation: 2,
            }}
            accessibilityLabel="Keluar"
          >
            <Ionicons name="log-out-outline" size={22} color="#0d9488" />
          </Pressable>
        </View>

        {/* Daftar Anak */}
        <View className="mb-3 mt-7 flex-row items-center gap-2">
          <Ionicons name="happy-outline" size={20} color="#0d9488" />
          <Text className="text-base font-bold text-ink">Anak Saya</Text>
        </View>

        {children.length === 0 ? (
          <Card>
            <Text className="text-sm text-ink-muted">
              Belum ada data anak yang terhubung.
            </Text>
          </Card>
        ) : (
          <View className="gap-3">
            {children.map((child) => (
              <PressableScale
                key={child.id}
                onPress={() => navigation.navigate("StudentDetail", { student: child })}
                accessibilityRole="button"
                accessibilityLabel={`Buka detail ${child.name}`}
              >
                <Card className="flex-row items-center">
                  <View className="h-14 w-14 items-center justify-center rounded-2xl bg-primary-light">
                    <Text className="text-lg font-bold text-primary">
                      {initials(child.name)}
                    </Text>
                  </View>
                  <View className="ml-4 flex-1">
                    <Text className="text-base font-bold text-ink" numberOfLines={1}>
                      {child.name}
                    </Text>
                    <View className="mt-1.5 flex-row items-center gap-2">
                      <Badge label={child.grade_label ?? "Siswa"} variant="info" />
                      {child.campus?.name ? (
                        <Text className="flex-1 text-xs text-ink-muted" numberOfLines={1}>
                          {child.campus.name}
                        </Text>
                      ) : null}
                    </View>
                  </View>
                  <Ionicons name="chevron-forward" size={22} color="#94a3b8" />
                </Card>
              </PressableScale>
            ))}
          </View>
        )}

        {/* Jadwal Hari Ini */}
        <View className="mb-3 mt-7 flex-row items-center gap-2">
          <Ionicons name="calendar-outline" size={20} color="#0d9488" />
          <Text className="text-base font-bold text-ink">Jadwal Belajar Hari Ini</Text>
        </View>

        {loading ? (
          <SkeletonList count={2} />
        ) : schedules.length === 0 ? (
          <Card className="items-center py-8">
            <Ionicons name="sunny-outline" size={32} color="#d97706" />
            <Text className="mt-2 text-sm text-ink-muted">
              Tidak ada jadwal belajar untuk hari ini.
            </Text>
          </Card>
        ) : (
          <View className="gap-3">
            {schedules.map((item) => (
              <Card key={item.id}>
                <View className="flex-row items-start justify-between">
                  <View className="flex-1 pr-3">
                    <Text className="text-base font-bold text-ink">
                      {item.subject?.name ?? "Mata Pelajaran"}
                    </Text>
                    {item.title ? (
                      <Text className="mt-0.5 text-sm text-ink-muted">{item.title}</Text>
                    ) : null}
                    <View className="mt-2 flex-row items-center gap-1.5">
                      <Ionicons name="person-outline" size={14} color="#5f7d79" />
                      <Text className="text-xs text-ink-muted">
                        {item.tutor?.name ?? "-"}
                      </Text>
                    </View>
                  </View>

                  <View className="items-end gap-2">
                    <Badge
                      label={item.type === "online" ? "Online" : "Tatap Muka"}
                      variant={item.type === "online" ? "info" : "warning"}
                    />
                    <View className="flex-row items-center gap-1">
                      <Ionicons name="time-outline" size={14} color="#0d9488" />
                      <Text className="text-sm font-bold text-ink">
                        {formatTime(item.start_time)}
                      </Text>
                    </View>
                  </View>
                </View>

                {Array.isArray(item.students) && item.students.length > 0 ? (
                  <View className="mt-3 border-t border-primary-light pt-2.5">
                    <Text className="text-xs text-ink-muted">
                      Peserta: {item.students.map((s) => s.name).join(", ")}
                    </Text>
                  </View>
                ) : null}
              </Card>
            ))}
          </View>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}
