<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Memproses Cetak — {{ $title }}</title>
    @include('partials.brand-head')
    <style>
        :root {
            color-scheme: light;
            --bg: #fbfaf5;
            --surface: #ffffff;
            --surface-alt: #f4f7ef;
            --ink: #1c2a22;
            --ink-muted: #4f5f55;
            --border: #e3e8dc;
            --primary: var(--green-700);
            --primary-hover: var(--green-800);
            --primary-soft: var(--green-100);
            --primary-ink: var(--green-700);
            --accent-soft: var(--gold-100);
            --accent-ink: var(--gold-ink);
            --danger: #b91c1c;
            --danger-soft: #fee2e2;
        }
        .wrap {
            min-height: 100vh; display: grid; place-items: center; padding: 24px;
        }
        .card {
            width: 100%; max-width: 560px; background: var(--surface);
            border: 1px solid var(--border); border-radius: var(--radius);
            box-shadow: var(--shadow); padding: 28px;
        }
        .card h1 { font-size: 24px; margin: 6px 0 4px; }
        .meta { color: var(--ink-muted); font-size: 14px; margin-bottom: 20px; }
        .progress-track {
            width: 100%; height: 14px; border-radius: 999px;
            background: var(--surface-alt); border: 1px solid var(--border);
            overflow: hidden; margin-bottom: 10px;
        }
        .progress-bar {
            height: 100%; width: 0%; background: var(--primary);
            transition: width .2s var(--ease);
        }
        .status-text { font-size: 14px; font-weight: 700; color: var(--ink); min-height: 22px; }
        .status-text.is-done { color: var(--primary-ink); }
        .status-text.is-error { color: var(--danger); }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
        .btn-sm { min-height: 40px; padding: 8px 18px; font-size: 14px; }
        .parts-fallback {
            margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--border);
        }
        .parts-fallback p { font-size: 13px; color: var(--ink-muted); margin-bottom: 8px; }
        .parts-list { display: flex; flex-wrap: wrap; gap: 6px; }
        .part-chip {
            padding: 4px 10px; border-radius: 8px; font-size: 12px; font-weight: 700;
            background: var(--surface-alt); border: 1px solid var(--border); text-decoration: none;
        }
        .part-chip:hover { border-color: var(--primary); color: var(--primary-ink); }
        [hidden] { display: none !important; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/pdf-lib@1.17.1/dist/pdf-lib.min.js" defer></script>
</head>
<body>
    <main class="wrap">
        <section class="card">
            <span class="eyebrow">Cetak Bertahap (Partial)</span>
            <h1>{{ $title }}</h1>
            <p class="meta">
                {{ $scopeLabel }} · Semester {{ $semesterLabel }} {{ $academicYear }} ·
                <strong>{{ $totalItems }} {{ $unitLabel }}</strong> ({{ $totalParts }} bagian)
            </p>

            <div class="progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                <div id="bar" class="progress-bar"></div>
            </div>
            <div id="status" class="status-text">Menyiapkan pengolahan bertahap...</div>

            <div class="actions">
                <button id="btn-download" type="button" class="btn btn-primary btn-sm" hidden>Unduh Ulang PDF</button>
                <a id="btn-open" href="#" target="_blank" class="btn btn-outline btn-sm" hidden>Buka PDF</a>
                <button id="btn-retry" type="button" class="btn btn-primary btn-sm" hidden>Coba Lagi</button>
                <a href="{{ $backUrl }}" class="btn btn-outline btn-sm">Kembali ke Rapot Quran</a>
            </div>

            <div id="fallback-box" class="parts-fallback" hidden>
                <p>Atau unduh manual per bagian (masing-masing ringan untuk server):</p>
                <div class="parts-list">
                    @foreach ($partUrls as $idx => $url)
                        <a href="{{ $url }}" target="_blank" class="part-chip">Bagian {{ $idx + 1 }}</a>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            const partUrls = @json($partUrls);
            const filename = @json($filename);
            const bar = document.getElementById('bar');
            const track = bar.parentElement;
            const status = document.getElementById('status');
            const btnDownload = document.getElementById('btn-download');
            const btnOpen = document.getElementById('btn-open');
            const btnRetry = document.getElementById('btn-retry');
            const fallbackBox = document.getElementById('fallback-box');

            let mergedUrl = null;

            const setProgress = (pct, text, cls = '') => {
                bar.style.width = pct + '%';
                track.setAttribute('aria-valuenow', String(Math.round(pct)));
                status.textContent = text;
                status.className = 'status-text' + (cls ? ' ' + cls : '');
            };

            const triggerDownload = () => {
                if (!mergedUrl) return;
                const a = document.createElement('a');
                a.href = mergedUrl;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
            };

            btnDownload.addEventListener('click', triggerDownload);

            const run = async () => {
                btnDownload.hidden = true;
                btnOpen.hidden = true;
                btnRetry.hidden = true;
                fallbackBox.hidden = true;

                if (!window.PDFLib) {
                    setProgress(0, 'Pustaka penggabung PDF tidak termuat (offline). Gunakan tautan per bagian di bawah.', 'is-error');
                    fallbackBox.hidden = false;
                    return;
                }

                try {
                    const merged = await window.PDFLib.PDFDocument.create();
                    let pageCount = 0;

                    for (let i = 0; i < partUrls.length; i++) {
                        setProgress(
                            (i / partUrls.length) * 92,
                            `Mengolah bagian ${i + 1} dari ${partUrls.length}...`
                        );

                        const res = await fetch(partUrls[i], { credentials: 'same-origin' });
                        if (res.status === 204) continue;
                        if (!res.ok) {
                            throw new Error(`Bagian ${i + 1} gagal diproses (HTTP ${res.status}).`);
                        }

                        const bytes = await res.arrayBuffer();
                        const chunkDoc = await window.PDFLib.PDFDocument.load(bytes);
                        const copied = await merged.copyPages(chunkDoc, chunkDoc.getPageIndices());
                        copied.forEach((p) => {
                            merged.addPage(p);
                            pageCount++;
                        });
                    }

                    if (pageCount === 0) {
                        setProgress(100, 'Tidak ada halaman yang berisi data untuk dicetak.', 'is-error');
                        return;
                    }

                    setProgress(96, `Menggabungkan ${pageCount} halaman PDF...`);
                    const finalBytes = await merged.save();

                    if (mergedUrl) URL.revokeObjectURL(mergedUrl);
                    mergedUrl = URL.createObjectURL(new Blob([finalBytes], { type: 'application/pdf' }));

                    btnOpen.href = mergedUrl;
                    btnDownload.hidden = false;
                    btnOpen.hidden = false;
                    setProgress(100, `Selesai! ${pageCount} halaman digabung dan sedang diunduh (${filename}).`, 'is-done');
                    triggerDownload();
                } catch (err) {
                    setProgress(0, err?.message || 'Gagal mengolah sebagian data PDF.', 'is-error');
                    btnRetry.hidden = false;
                    fallbackBox.hidden = false;
                }
            };

            btnRetry.addEventListener('click', run);
            run();
        });
    </script>
</body>
</html>
