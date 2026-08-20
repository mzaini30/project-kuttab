<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Homeschooling — Sistem Belajar Terpadu</title>
    <meta name="description" content="Sistem informasi homeschooling terpadu: jadwal belajar, materi, absensi, pembayaran SPP, rapot digital, dan sarana prasarana dalam satu tempat.">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <style>
        :root {
            --primary: #0d9488;
            --primary-dark: #0f766e;
            --primary-light: #ccfbf1;
            --accent: #d97706;
            --accent-light: #fef3c7;
            /* Teks di atas --accent-light: #d97706 sendiri cuma 2.86:1, gagal AA
               untuk teks kecil, jadi dipisah jadi token sendiri. */
            --accent-ink: #92400e;
            --grade: #16a34a;
            --surface: #f0fdfa;
            --card: #ffffff;
            --ink: #134e4a;
            --ink-muted: #4d6a66;
            /* Teks teal di atas --primary-light: nilainya sendiri beda dari
               --primary-dark supaya kontrasnya tetap aman saat --primary-light
               berubah gelap di dark mode. */
            --primary-ink: #0f766e;
            --border: #cdeae6;
            --shadow: 0 18px 40px -18px rgba(13, 148, 136, .35);
            --radius: 24px;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --surface: #06201d;
                --card: #0c2b28;
                --ink: #e6fffb;
                --ink-muted: #8fb3ad;
                --border: #14403a;
                --primary-light: #103b36;
                --accent-light: #3a2a06;
                --accent-ink: #fcd34d;
                --primary-ink: #2dd4bf;
                --shadow: 0 18px 40px -18px rgba(0, 0, 0, .6);
            }
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--surface);
            color: var(--ink);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }
        a { text-decoration: none; color: inherit; }
        .wrap { width: 100%; max-width: 1120px; margin: 0 auto; padding: 0 24px; }

        a:focus-visible, button:focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 3px;
            border-radius: 4px;
        }

        .skip-link {
            position: absolute; top: -100%; left: 16px; z-index: 100;
            background: var(--card); color: var(--ink); font-weight: 600;
            padding: 12px 18px; border-radius: 10px; box-shadow: var(--shadow);
        }
        .skip-link:focus-visible { top: 12px; }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after {
                animation-duration: .001ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .001ms !important;
            }
            .btn-primary:hover, .btn-ghost:hover, .btn-light:hover, .feature:hover {
                transform: none;
            }
        }

        /* Buttons */
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            font-weight: 600; font-size: 15px;
            padding: 14px 24px; border-radius: 999px;
            border: 1px solid transparent; cursor: pointer;
            transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
            min-height: 48px;
        }
        .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 10px 24px -10px rgba(13,148,136,.7); }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-2px); }
        .btn-ghost { background: transparent; color: var(--ink); border-color: var(--border); }
        .btn-ghost:hover { background: var(--primary-light); transform: translateY(-2px); }
        .btn-light { background: #fff; color: var(--primary-dark); }
        .btn-light:hover { transform: translateY(-2px); }

        /* Nav */
        header.nav {
            position: sticky; top: 0; z-index: 50;
            background: color-mix(in srgb, var(--surface) 82%, transparent);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
        }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 72px; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 18px; }
        .brand .logo {
            width: 40px; height: 40px; border-radius: 12px; overflow: hidden;
            display: grid; place-items: center; box-shadow: 0 8px 18px -8px rgba(13,148,136,.8);
        }
        /* contain + padding agar seluruh wordmark terlihat, tidak terpotong. */
        .brand .logo img { width: 100%; height: 100%; object-fit: contain; padding: 3px; display: block; }
        .nav-links { display: flex; align-items: center; gap: 28px; }
        .nav-links a.link { font-weight: 500; color: var(--ink-muted); }
        .nav-links a.link:hover { color: var(--primary); }

        /* Hero */
        .hero { position: relative; padding: 72px 0 40px; }
        .hero-grid { display: grid; grid-template-columns: 1.05fr .95fr; gap: 48px; align-items: center; }
        .pill {
            display: inline-flex; align-items: center; gap: 8px;
            background: var(--primary-light); color: var(--primary-ink);
            font-weight: 600; font-size: 13px; padding: 8px 14px; border-radius: 999px; margin-bottom: 22px;
        }
        .hero h1 { font-size: clamp(34px, 5vw, 52px); line-height: 1.1; letter-spacing: -.02em; font-weight: 800; }
        .hero h1 .hl { color: var(--primary); }
        .hero p.lead { margin-top: 20px; font-size: 18px; color: var(--ink-muted); max-width: 520px; }
        .hero-cta { margin-top: 32px; display: flex; gap: 14px; flex-wrap: wrap; }

        /* Hero visual card */
        .mock {
            background: var(--card); border-radius: var(--radius); padding: 22px;
            box-shadow: var(--shadow); border: 1px solid var(--border); position: relative;
        }
        .mock-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
        .mock-title { font-weight: 700; font-size: 15px; }
        .mock-row {
            display: flex; align-items: center; gap: 12px; padding: 14px;
            border-radius: 16px; background: var(--surface); margin-bottom: 10px; border: 1px solid var(--border);
        }
        .mock-ic { width: 40px; height: 40px; border-radius: 12px; background: var(--primary-light); display: grid; place-items: center; color: var(--primary); flex-shrink: 0; }
        .mock-row .t { font-weight: 600; font-size: 14px; }
        .mock-row .s { font-size: 12px; color: var(--ink-muted); }
        .tag { margin-left: auto; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px; white-space: nowrap; }
        .tag-green { background: #dcfce7; color: #15803d; }
        .tag-amber { background: var(--accent-light); color: var(--accent-ink); }
        .blob { position: absolute; border-radius: 50%; filter: blur(50px); opacity: .5; z-index: -1; }
        .blob-1 { width: 320px; height: 320px; background: #5eead4; top: -60px; right: -80px; }

        /* Stats */
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-top: 56px; }
        .stat { background: var(--card); border: 1px solid var(--border); border-radius: 20px; padding: 22px; text-align: center; }
        .stat .num { font-size: 32px; font-weight: 800; color: var(--primary); }
        .stat .lbl { font-size: 13px; color: var(--ink-muted); margin-top: 4px; }

        /* Sections */
        section.block { padding: 80px 0; }
        .sec-head { text-align: center; max-width: 640px; margin: 0 auto 48px; }
        .sec-head .eyebrow { color: var(--accent-ink); font-weight: 700; font-size: 13px; letter-spacing: .08em; text-transform: uppercase; }
        .sec-head h2 { font-size: clamp(26px, 4vw, 38px); font-weight: 800; margin-top: 10px; letter-spacing: -.01em; }
        .sec-head p { color: var(--ink-muted); margin-top: 12px; font-size: 17px; }

        .features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .feature { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 26px; transition: transform .2s ease, box-shadow .2s ease; }
        .feature:hover { transform: translateY(-4px); box-shadow: var(--shadow); }
        .feature .fic { width: 52px; height: 52px; border-radius: 16px; display: grid; place-items: center; margin-bottom: 16px; }
        .feature h3 { font-size: 18px; font-weight: 700; }
        .feature p { color: var(--ink-muted); font-size: 15px; margin-top: 8px; }

        .roles { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .role { border-radius: var(--radius); padding: 28px; border: 1px solid var(--border); background: var(--card); }
        .role .ravatar { width: 48px; height: 48px; border-radius: 14px; display: grid; place-items: center; color: #fff; margin-bottom: 14px; }
        .role h3 { font-size: 18px; font-weight: 700; }
        .role ul { list-style: none; margin-top: 14px; display: grid; gap: 10px; }
        .role li { display: flex; gap: 10px; align-items: flex-start; font-size: 14px; color: var(--ink-muted); }
        .role li svg { flex-shrink: 0; margin-top: 3px; color: var(--grade); }
        .role-link {
            display: inline-flex; align-items: center; gap: 6px;
            margin-top: 18px; padding: 8px 0; font-weight: 600; font-size: 14px; color: var(--primary-ink);
        }
        .role-link:hover { text-decoration: underline; }

        /* CTA band */
        .cta-band { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border-radius: 32px; padding: 56px 40px; text-align: center; color: #fff; box-shadow: var(--shadow); }
        .cta-band h2 { font-size: clamp(26px, 4vw, 36px); font-weight: 800; }
        /* Putih di atas gradasi --primary hanya ~3.7:1 di titik paling terang —
           cukup untuk teks besar (>=18.66px bold) tapi tidak untuk teks normal,
           jadi ukuran & bobotnya dinaikkan alih-alih diredupkan opacity. */
        .cta-band p { margin-top: 12px; font-size: 19px; font-weight: 600; }
        .cta-band .btn-wrap { margin-top: 28px; }

        /* Footer */
        footer.ft { padding: 48px 0; border-top: 1px solid var(--border); color: var(--ink-muted); font-size: 14px; }
        .ft-inner { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; }

        @media (max-width: 860px) {
            .hero-grid { grid-template-columns: 1fr; gap: 36px; }
            .hero { padding: 48px 0 24px; }
            .stats { grid-template-columns: repeat(2, 1fr); }
            .features, .roles { grid-template-columns: 1fr; }
            .nav-links .link { display: none; }
            section.block { padding: 56px 0; }
        }
    </style>
</head>
<body>
    <a href="#konten" class="skip-link">Langsung ke konten</a>

    <!-- NAV -->
    <header class="nav">
        <div class="wrap nav-inner">
            <a href="/" class="brand">
                <span class="logo">
                    {{-- Halaman ini bertema gelap, jadi memakai varian logo berteks terang. --}}
                    <img src="{{ asset('favicon-dark.png') }}" alt="Logo Kuttab Baitul Izzah">
                </span>
                Homeschooling
            </a>
            <nav class="nav-links">
                <a href="#fitur" class="link">Fitur</a>
                <a href="#peran" class="link">Peran</a>
                <a href="#mulai" class="link">Mulai</a>
                <a href="{{ url('/admin') }}" class="btn btn-primary">
                    Masuk
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </a>
            </nav>
        </div>
    </header>

    <main id="konten">
    <!-- HERO -->
    <section class="hero">
        <div class="blob blob-1"></div>
        <div class="wrap hero-grid">
            <div>
                <span class="pill">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l2.4 7.4H22l-6 4.6 2.3 7.4-6.3-4.6L5.7 21.4 8 14 2 9.4h7.6z"/></svg>
                    Sistem Homeschooling Terpadu
                </span>
                <h1>Pantau belajar<br>si kecil, <span class="hl">satu aplikasi</span>.</h1>
                <p class="lead">Kelola jadwal, materi, absensi harian, pembayaran SPP, hingga rapot digital untuk seluruh rumah belajar — rapi, mudah, dan transparan untuk orang tua.</p>
                <div class="hero-cta">
                    <a href="{{ url('/admin') }}" class="btn btn-primary">
                        Buka Dashboard
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                    <a href="#fitur" class="btn btn-ghost">Lihat Fitur</a>
                </div>
            </div>

            <!-- Visual mockup -->
            <div class="mock">
                <div class="mock-head">
                    <span class="mock-title">Jadwal Hari Ini</span>
                    <span class="tag tag-green">2 kegiatan</span>
                </div>
                <div class="mock-row">
                    <span class="mock-ic">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v16H4zM16 3v4M8 3v4M4 11h16"/></svg>
                    </span>
                    <div>
                        <div class="t">Matematika — Perkalian</div>
                        <div class="s">Ustadz Budi · 09.00</div>
                    </div>
                    <span class="tag tag-green">Tatap Muka</span>
                </div>
                <div class="mock-row">
                    <span class="mock-ic">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h20v14H2zM8 21h8M12 17v4"/></svg>
                    </span>
                    <div>
                        <div class="t">IPA — Fotosintesis</div>
                        <div class="s">Ustadzah Sari · 13.00</div>
                    </div>
                    <span class="tag tag-amber">Online</span>
                </div>
                <div class="mock-row" style="margin-bottom:0;">
                    <span class="mock-ic" style="background:var(--accent-light);color:var(--accent);">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </span>
                    <div>
                        <div class="t">SPP Maret</div>
                        <div class="s">Rp150.000</div>
                    </div>
                    <span class="tag tag-amber">Belum Bayar</span>
                </div>
            </div>
        </div>

        <!-- STATS -->
        <div class="wrap">
            <div class="stats">
                <div class="stat"><div class="num">{{ $stats['campuses'] }}</div><div class="lbl">Rumah Belajar</div></div>
                <div class="stat"><div class="num">{{ $stats['students'] }}</div><div class="lbl">Siswa / Santri</div></div>
                <div class="stat"><div class="num">{{ $stats['tutors'] }}</div><div class="lbl">Tutor</div></div>
                <div class="stat"><div class="num">{{ $stats['subjects'] }}</div><div class="lbl">Mata Pelajaran</div></div>
            </div>
        </div>
    </section>

    <!-- FEATURES -->
    <section class="block" id="fitur">
        <div class="wrap">
            <div class="sec-head">
                <span class="eyebrow">Fitur Lengkap</span>
                <h2>Semua kebutuhan homeschooling dalam satu sistem</h2>
                <p>Dari perencanaan belajar hingga administrasi keuangan, semuanya terintegrasi dan mudah diakses.</p>
            </div>
            <div class="features">
                @php
                    $features = [
                        ['Jadwal Belajar', 'Atur jadwal online maupun tatap muka per mata pelajaran, tutor, dan kampus.', 'M4 5h16v16H4zM16 3v4M8 3v4M4 11h16', 'var(--primary-light)', 'var(--primary)'],
                        ['Materi Belajar', 'Bagikan materi berupa file, video, teks, atau tautan kepada siswa.', 'M4 4h16v16H4zM8 8h8M8 12h8M8 16h5', 'var(--primary-light)', 'var(--primary)'],
                        ['Absensi & Logbook', 'Presensi kehadiran harian beserta catatan dan foto portofolio belajar.', 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11', 'var(--primary-light)', 'var(--primary)'],
                        ['Pembayaran SPP', 'Kelola tagihan SPP bulanan, status lunas/belum, dan riwayat pembayaran.', 'M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6', 'var(--accent-light)', 'var(--accent)'],
                        ['Rapot Digital', 'Nilai per mata pelajaran, rata-rata, dan catatan wali kelas per semester.', 'M6 2h9l5 5v15H6zM14 2v6h6M9 13h6M9 17h4', 'var(--accent-light)', 'var(--accent)'],
                        ['Sarana & Prasarana', 'Inventaris fasilitas tiap rumah belajar lengkap dengan kondisi barang.', 'M14 7l-1.5-1.5a2 2 0 0 0-3 0L3 12l4 4 6-6M14 7l4 4', 'var(--primary-light)', 'var(--primary)'],
                    ];
                @endphp
                @foreach ($features as $f)
                    <div class="feature">
                        <div class="fic" style="background: {{ $f[3] }}; color: {{ $f[4] }};">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $f[2] }}"/></svg>
                        </div>
                        <h3>{{ $f[0] }}</h3>
                        <p>{{ $f[1] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ROLES -->
    <section class="block" id="peran" style="background: color-mix(in srgb, var(--primary-light) 45%, var(--surface));">
        <div class="wrap">
            <div class="sec-head">
                <span class="eyebrow">Untuk Semua Peran</span>
                <h2>Dirancang untuk Admin, Tutor, dan Orang Tua</h2>
            </div>
            <div class="roles">
                @php
                    $check = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>';
                    $roles = [
                        ['Super Admin', 'var(--primary)', 'M12 2a5 5 0 1 0 0 10 5 5 0 0 0 0-10zM3 21a9 9 0 0 1 18 0', ['Kelola pengguna, siswa & kampus', 'Pantau SPP, rapot & sarpras', 'Dashboard lengkap & rapi'], '/admin'],
                        ['Tutor', 'var(--accent)', 'M2 3h20v14H2zM8 21h8M12 17v4', ['Buat jadwal & materi belajar', 'Isi presensi & nilai rapot', 'Pantau perkembangan siswa'], '/guru'],
                        ['Orang Tua', 'var(--grade)', 'M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2M9 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6z', ['Lihat jadwal & absensi anak', 'Cek tagihan SPP & rapot', 'Aplikasi mobile khusus'], '/ortu'],
                    ];
                @endphp
                @foreach ($roles as $r)
                    <div class="role">
                        <div class="ravatar" style="background: {{ $r[1] }};">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $r[2] }}"/></svg>
                        </div>
                        <h3>{{ $r[0] }}</h3>
                        <ul>
                            @foreach ($r[3] as $item)
                                <li>{!! $check !!} {{ $item }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ url($r[4]) }}" class="role-link">
                            Masuk sebagai {{ $r[0] }}
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="block" id="mulai">
        <div class="wrap">
            <div class="cta-band">
                <h2>Siap mengelola homeschooling lebih rapi?</h2>
                <p>Masuk ke dashboard admin dan mulai kelola data belajar hari ini.</p>
                <div class="btn-wrap">
                    <a href="{{ url('/admin') }}" class="btn btn-light">
                        Masuk Dashboard
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </section>
    </main>

    <!-- FOOTER -->
    <footer class="ft">
        <div class="wrap ft-inner">
            <div class="brand" style="font-size:16px;">
                <span class="logo" style="width:32px;height:32px;border-radius:10px;">
                    {{-- Halaman ini bertema gelap, jadi memakai varian logo berteks terang. --}}
                    <img src="{{ asset('favicon-dark.png') }}" alt="Logo Kuttab Baitul Izzah">
                </span>
                Homeschooling
            </div>
            <div>&copy; {{ date('Y') }} Sistem Homeschooling. Dibuat untuk belajar yang lebih baik.</div>
        </div>
    </footer>
</body>
</html>
