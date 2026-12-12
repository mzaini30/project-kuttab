@props(['title' => 'E-Rapot Guru'])
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Kuttab Baitul Izzah</title>

    {{-- PWA --}}
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#126745">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="E-Rapot Guru">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#f6f4ef] text-slate-800 antialiased"
      @auth data-pengguna="{{ auth()->id() }}" @endauth>

@isset($header)
    <header class="sticky top-0 z-20 bg-kuttab-700 text-white shadow-sm">
        <div class="mx-auto flex max-w-lg items-center gap-3 px-4 py-3">
            {{ $header }}
        </div>
    </header>
@endisset

@auth
    @include('mobile.partials.antrian')
@endauth

<main class="mx-auto max-w-lg px-4 pb-28 pt-4">
    @if (session('status'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="mb-4 flex items-start gap-2 rounded-xl border border-kuttab-200 bg-kuttab-50 px-4 py-3 text-sm text-kuttab-800">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if (session('warning'))
        <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900" role="alert">
            {{ session('warning') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{ $slot }}
</main>

@isset($nav)
    {{ $nav }}
@else
    @includeWhen(auth()->check(), 'mobile.partials.nav')
@endisset

<script>
    // Navigasi Panah Atas/Bawah & Enter antar input nilai (NAK, NTH/NUH, Ujian).
    document.addEventListener('keydown', (e) => {
        const el = e.target;
        if (!el || !el.matches('input[data-nav-nilai]')) return;

        const isUp = e.key === 'ArrowUp' || (e.key === 'Enter' && e.shiftKey);
        const isDown = e.key === 'ArrowDown' || (e.key === 'Enter' && !e.shiftKey);
        if (!isUp && !isDown) return;

        const form = el.closest('form') || document;
        const inputs = Array.from(form.querySelectorAll('input[data-nav-nilai]'));
        const idx = inputs.indexOf(el);
        if (idx === -1) return;

        const target = inputs[isUp ? idx - 1 : idx + 1];
        if (target) {
            e.preventDefault();
            target.focus();
            try { target.select(); } catch {}
        } else if (e.key === 'Enter') {
            e.preventDefault();
        }
    });

    document.addEventListener('input', (e) => {
        const el = e.target;
        if (!el || !el.matches('input[data-nav-nilai]')) return;

        const mode = el.dataset.navNilai;
        let clean = el.value;
        if (mode === 'decimal') {
            clean = clean.replace(/[^0-9.,]/g, '');
            const sep = clean.search(/[.,]/);
            if (sep !== -1) {
                clean = clean.slice(0, sep + 1) + clean.slice(sep + 1).replace(/[.,]/g, '');
            }
        } else {
            clean = clean.replace(/\D/g, '');
        }
        if (el.value !== clean) el.value = clean;
    });

    // Auto-save terdebounced untuk form nilai mobile (Sikap, NAK, Tugas, Ulangan, MID, Semester).
    (() => {
        const form = document.querySelector('form[data-antrian]');
        if (!form || (!form.hasAttribute('data-autosave') && !form.querySelector('input[data-nav-nilai]'))) return;

        const submitBtn = form.querySelector('button[type="submit"]');
        let statusEl = null;
        if (submitBtn?.parentElement) {
            statusEl = document.createElement('div');
            statusEl.className = 'mb-1.5 text-center text-[11px] font-semibold text-slate-500';
            statusEl.setAttribute('aria-live', 'polite');
            statusEl.textContent = 'Auto-save aktif';
            submitBtn.parentElement.insertBefore(statusEl, submitBtn);
        }

        let timer = null;
        let inFlight = false;
        let pending = false;

        const setStatus = (text, tone = 'muted') => {
            if (!statusEl) return;
            statusEl.textContent = text;
            statusEl.className = 'mb-1.5 text-center text-[11px] font-semibold ' + (
                tone === 'ok' ? 'text-kuttab-700' :
                tone === 'warn' ? 'text-amber-700' :
                tone === 'err' ? 'text-red-600' : 'text-slate-500'
            );
        };

        const csrfHeaders = () => {
            const cookie = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));
            if (cookie) return { 'X-XSRF-TOKEN': decodeURIComponent(cookie.split('=')[1]) };
            const meta = document.querySelector('meta[name="csrf-token"]')?.content;
            return meta ? { 'X-CSRF-TOKEN': meta } : {};
        };

        const nowTime = () => new Date().toLocaleTimeString('id-ID', {
            hour: '2-digit', minute: '2-digit', second: '2-digit',
        });

        const performSave = async () => {
            if (inFlight) {
                pending = true;
                return;
            }
            if (!navigator.onLine) {
                setStatus('Luring — klik Simpan untuk antre di perangkat', 'warn');
                return;
            }

            inFlight = true;
            pending = false;
            setStatus('Menyimpan otomatis…', 'warn');

            try {
                const pairs = [...new FormData(form)].filter(([k]) => k !== '_token');
                const res = await fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        ...csrfHeaders(),
                    },
                    body: new URLSearchParams(pairs).toString(),
                });

                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    setStatus(`Tersimpan otomatis · ${nowTime()}`, 'ok');
                } else {
                    const firstErr = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
                    setStatus(firstErr || data?.pesan || 'Gagal auto-save, klik Simpan manual', 'err');
                }
            } catch {
                setStatus('Koneksi terputus — klik Simpan untuk antre luring', 'warn');
            } finally {
                inFlight = false;
                if (pending) performSave();
            }
        };

        const scheduleSave = () => {
            clearTimeout(timer);
            setStatus('Perubahan belum tersimpan…', 'warn');
            timer = setTimeout(() => {
                timer = null;
                performSave();
            }, 700);
        };

        form.addEventListener('input', (e) => {
            if (!e.target?.matches('input[data-nav-nilai]')) return;
            scheduleSave();
        });

        form.addEventListener('autosave', scheduleSave);

        form.addEventListener('autosave:cancel', () => {
            clearTimeout(timer);
            timer = null;
            pending = false;
            inFlight = false;
        });

        form.addEventListener('submit', () => {
            clearTimeout(timer);
            timer = null;
            pending = false;
            setStatus('Auto-save aktif');
        });

        window.addEventListener('beforeunload', (e) => {
            if (timer !== null || inFlight || pending) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    })();
</script>

</body>
</html>
