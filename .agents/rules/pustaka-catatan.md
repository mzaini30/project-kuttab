---
trigger: always_on
description: Hubungkan proyek Kuttab Baitul Izzah dengan Pustaka Catatan (D:\Catatan) sebagai memori kerja, rujukan utama, dan tempat penyimpanan catatan pengembangan secara proaktif & otonom.
---

# Integrasi Pustaka Catatan (`D:\Catatan`)

Proyek ini terhubung secara permanen dengan folder **Pustaka Catatan** sebagai memori kerja, rujukan utama, dan penyimpanan seluruh catatan pengembangan proyek (PRD, spesifikasi, rencana arsitektur, catatan progres, daftar tugas, temuan bug, ide, dan dokumentasi kerja lainnya).

- **Lokasi folder Catatan**: `D:\Catatan`
- **Panduan format wajib**: `D:\Catatan\AGENTS.md`
- **Catatan induk proyek**: `D:\Catatan\Proyek Kuttab.md` (`[[Proyek Kuttab]]`)
- **Tag proyek konsisten**: `proyek, kuttab`

## Aturan Wajib (Mode Proaktif & Otonom)

1. **Izin Penuh Tanpa Konfirmasi**: Agen AI memiliki izin permanen untuk membaca, membuat, dan memperbarui berkas di `D:\Catatan`. **Jangan pernah bertanya atau meminta konfirmasi** kepada pengguna sebelum membaca atau menulis catatan — langsung eksekusi secara otomatis. Konfirmasi hanya diperlukan untuk hapus permanen di luar `D:\Catatan\.trash\`.
2. **Baca Panduan & Konteks Secara Proaktif**: Di awal sesi, saat menerima tugas baru, atau sebelum merancang perubahan, langsung baca `D:\Catatan\AGENTS.md` (jika belum dibaca di sesi tersebut) lalu periksa dan baca `[[Proyek Kuttab]]` serta catatan terkait proyek ini di `D:\Catatan` agar setiap keputusan selaras dengan PRD, rencana, dan progres terbaru.
3. **Tulis & Perbarui Secara Proaktif**: Tanpa menunggu diminta, langsung buat atau perbarui catatan di `D:\Catatan` setiap kali terjadi perkembangan penting (keputusan arsitektur/teknis, pembaruan PRD/spesifikasi, fitur atau milestone selesai, perubahan checklist `- [ ]`/`- [x]`, solusi bug penting, atau ide tindak lanjut). Utamakan memperbarui catatan proyek yang sudah ada daripada membuat duplikat, gunakan tag `proyek, kuttab` serta tautan `[[wiki-link]]`, dan patuhi format frontmatter/Markdown di `D:\Catatan\AGENTS.md`.
4. **Jaga Kebersihan Folder Proyek**: Jangan menumpuk berkas catatan kerja baru (seperti `PRD.md`, `TODO.md`, `NOTES.md`) di folder kode proyek ini kecuali berkas standar repositori seperti `README.md` atau jika diminta khusus oleh pengguna.
5. **Transparansi Ringkas**: Di akhir setiap respons yang melibatkan pembacaan atau penulisan catatan, sebutkan secara singkat berkas catatan mana saja di `D:\Catatan` yang baru dibaca atau diperbarui.
