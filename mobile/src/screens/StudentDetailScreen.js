import React, { useCallback, useEffect, useState } from "react";
import { View, Text, ScrollView } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { Ionicons } from "@expo/vector-icons";
import * as Haptics from "expo-haptics";
import Card from "../components/Card";
import Badge from "../components/Badge";
import SegmentedTabs from "../components/SegmentedTabs";
import PressableScale from "../components/PressableScale";
import { SkeletonList } from "../components/Skeleton";
import { initials, formatRupiah, formatDate } from "../utils/format";
import {
  fetchStudentSpp,
  fetchStudentReportCards,
  fetchStudentAttendances,
} from "../services/auth";

const TABS = [
  { key: "spp", label: "SPP" },
  { key: "rapot", label: "Rapot" },
  { key: "absensi", label: "Absensi" },
];

const SPP_STATUS = {
  paid: { label: "Lunas", variant: "success" },
  pending: { label: "Menunggu", variant: "warning" },
  unpaid: { label: "Belum Bayar", variant: "danger" },
};

const ATTENDANCE_STATUS = {
  present: { label: "Hadir", variant: "success" },
  sick: { label: "Sakit", variant: "warning" },
  permit: { label: "Izin", variant: "info" },
  absent: { label: "Tidak Hadir", variant: "danger" },
};

export default function StudentDetailScreen({ route, navigation }) {
  const { student } = route.params;
  const [active, setActive] = useState("spp");
  const [loading, setLoading] = useState(false);
  const [spp, setSpp] = useState(null);
  const [reports, setReports] = useState(null);
  const [attendances, setAttendances] = useState(null);

  const loadTab = useCallback(
    async (tab) => {
      setLoading(true);
      try {
        if (tab === "spp" && spp === null) {
          setSpp(await fetchStudentSpp(student.id));
        } else if (tab === "rapot" && reports === null) {
          setReports(await fetchStudentReportCards(student.id));
        } else if (tab === "absensi" && attendances === null) {
          setAttendances(await fetchStudentAttendances(student.id));
        }
      } catch (e) {
        // biarkan; tampilkan empty state
      } finally {
        setLoading(false);
      }
    },
    [student.id, spp, reports, attendances]
  );

  useEffect(() => {
    loadTab(active);
  }, [active, loadTab]);

  function handleTabChange(key) {
    // Getaran ringan sebagai umpan balik pindah tab
    Haptics.selectionAsync().catch(() => {});
    setActive(key);
  }

  return (
    <SafeAreaView className="flex-1 bg-surface" edges={["top", "left", "right"]}>
      {/* Header */}
      <View className="px-5 pt-1">
        <PressableScale
          onPress={() => navigation.goBack()}
          hitSlop={10}
          className="mb-3 h-10 w-10 items-center justify-center rounded-2xl bg-card"
          style={{ elevation: 2 }}
          accessibilityLabel="Kembali"
          accessibilityRole="button"
        >
          <Ionicons name="arrow-back" size={22} color="#0d9488" />
        </PressableScale>

        <View className="flex-row items-center">
          <View className="h-16 w-16 items-center justify-center rounded-3xl bg-primary-light">
            <Text className="text-xl font-bold text-primary">{initials(student.name)}</Text>
          </View>
          <View className="ml-4 flex-1">
            <Text className="text-xl font-bold text-ink" numberOfLines={1}>
              {student.name}
            </Text>
            <View className="mt-1.5 flex-row items-center gap-2">
              <Badge label={student.grade_label ?? "Siswa"} variant="info" />
              {student.campus?.name ? (
                <Text className="flex-1 text-xs text-ink-muted" numberOfLines={1}>
                  {student.campus.name}
                </Text>
              ) : null}
            </View>
          </View>
        </View>

        <View className="mt-5">
          <SegmentedTabs tabs={TABS} active={active} onChange={handleTabChange} />
        </View>
      </View>

      <ScrollView className="mt-4 flex-1 px-5" contentContainerStyle={{ paddingBottom: 32 }}>
        {loading ? (
          <SkeletonList count={4} />
        ) : (
          <>
            {active === "spp" && <SppTab data={spp} />}
            {active === "rapot" && <RapotTab reports={reports} />}
            {active === "absensi" && <AbsensiTab items={attendances} />}
          </>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

/* ---------------- SPP ---------------- */
function SppTab({ data }) {
  const payments = data?.payments ?? [];
  const unpaid = data?.unpaid_count ?? 0;

  if (payments.length === 0) return <EmptyState icon="card-outline" text="Belum ada data SPP." />;

  return (
    <View className="gap-3">
      {/* Ringkasan tunggakan */}
      <Card className={unpaid > 0 ? "bg-red-50" : "bg-green-50"}>
        <View className="flex-row items-center">
          <Ionicons
            name={unpaid > 0 ? "alert-circle" : "checkmark-circle"}
            size={26}
            color={unpaid > 0 ? "#dc2626" : "#16a34a"}
          />
          <Text className="ml-3 flex-1 text-sm font-semibold text-ink">
            {unpaid > 0
              ? `Ada ${unpaid} bulan SPP yang belum dibayar`
              : "Semua SPP sudah lunas. Terima kasih!"}
          </Text>
        </View>
      </Card>

      {payments.map((p) => {
        const st = SPP_STATUS[p.status] ?? SPP_STATUS.unpaid;
        return (
          <Card key={p.id} className="flex-row items-center">
            <View className="h-11 w-11 items-center justify-center rounded-2xl bg-primary-light">
              <Ionicons name="calendar" size={20} color="#0d9488" />
            </View>
            <View className="ml-3 flex-1">
              <Text className="text-base font-semibold text-ink">{p.period_label}</Text>
              <Text className="mt-0.5 text-sm text-ink-muted">{formatRupiah(p.amount)}</Text>
            </View>
            <Badge label={st.label} variant={st.variant} />
          </Card>
        );
      })}
    </View>
  );
}

/* ---------------- Rapot ---------------- */
function RapotTab({ reports }) {
  if (!reports || reports.length === 0)
    return <EmptyState icon="document-text-outline" text="Belum ada rapot." />;

  return (
    <View className="gap-4">
      {reports.map((r) => (
        <Card key={r.id}>
          <View className="flex-row items-center justify-between">
            <View>
              <Text className="text-base font-bold text-ink">
                Semester {r.semester_label}
              </Text>
              <Text className="text-xs text-ink-muted">{r.academic_year}</Text>
            </View>
            <View className="items-center rounded-2xl bg-primary-light px-4 py-2">
              <Text className="text-xs text-ink-muted">Rata-rata</Text>
              <Text className="text-lg font-bold text-primary">{r.average_score}</Text>
            </View>
          </View>

          <View className="mt-3 gap-2 border-t border-primary-light pt-3">
            {(r.grades ?? []).map((g, i) => (
              <View key={i} className="flex-row items-center justify-between">
                <Text className="flex-1 text-sm text-ink">{g.subject}</Text>
                <Text
                  className="text-sm font-bold"
                  style={{ color: g.score >= 85 ? "#16a34a" : g.score >= 70 ? "#d97706" : "#dc2626" }}
                >
                  {g.score}
                </Text>
              </View>
            ))}
          </View>

          {r.homeroom_note ? (
            <View className="mt-3 rounded-2xl bg-accent-light px-3 py-2.5">
              <Text className="text-xs text-amber-800">
                Catatan wali: {r.homeroom_note}
              </Text>
            </View>
          ) : null}
        </Card>
      ))}
    </View>
  );
}

/* ---------------- Absensi ---------------- */
function AbsensiTab({ items }) {
  if (!items || items.length === 0)
    return <EmptyState icon="checkbox-outline" text="Belum ada riwayat absensi." />;

  return (
    <View className="gap-3">
      {items.map((a) => {
        const st = ATTENDANCE_STATUS[a.status] ?? ATTENDANCE_STATUS.absent;
        return (
          <Card key={a.id} className="flex-row items-center">
            <View className="h-11 w-11 items-center justify-center rounded-2xl bg-primary-light">
              <Ionicons name="book-outline" size={20} color="#0d9488" />
            </View>
            <View className="ml-3 flex-1">
              <Text className="text-base font-semibold text-ink">
                {a.schedule?.subject?.name ?? "Kegiatan"}
              </Text>
              <Text className="mt-0.5 text-xs text-ink-muted">{formatDate(a.created_at)}</Text>
              {a.notes ? (
                <Text className="mt-1 text-xs text-ink-muted" numberOfLines={2}>
                  {a.notes}
                </Text>
              ) : null}
            </View>
            <Badge label={st.label} variant={st.variant} />
          </Card>
        );
      })}
    </View>
  );
}

function EmptyState({ icon, text }) {
  return (
    <Card className="items-center py-10">
      <Ionicons name={icon} size={34} color="#94a3b8" />
      <Text className="mt-3 text-sm text-ink-muted">{text}</Text>
    </Card>
  );
}
