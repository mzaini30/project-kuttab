/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./App.js",
    "./src/**/*.{js,jsx,ts,tsx}",
  ],
  presets: [require("nativewind/preset")],
  theme: {
    extend: {
      colors: {
        // Palet edukasi: teal (utama) + amber (aksen) + hijau nilai.
        // Soft & ramah untuk konteks anak SD, tetap bersih & terbaca untuk data.
        primary: {
          DEFAULT: "#0d9488", // teal-600
          dark: "#0f766e", // teal-700
          light: "#ccfbf1", // teal-100
        },
        accent: {
          DEFAULT: "#d97706", // amber-600
          light: "#fef3c7", // amber-100
        },
        grade: "#16a34a", // green-600 (nilai bagus)
        surface: "#f0fdfa", // teal-50 (latar lembut)
        card: "#ffffff",
        ink: {
          DEFAULT: "#134e4a", // teal-900 (teks utama)
          muted: "#5f7d79", // teal-tinted gray (teks sekunder)
        },
      },
      borderRadius: {
        "4xl": "28px",
      },
    },
  },
  plugins: [],
};
