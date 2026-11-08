@php
    $rupiah = fn ($n) => number_format($n, 0, ',', '.');
    $waveTotals = collect($psb['waves'])->keys()->map(fn ($i) => collect($psb['fees'])->sum(fn ($f) => $f['amounts'][$i]))->all();
    $waLink = 'https://wa.me/'.$psb['admin_whatsapp'].'?text='.rawurlencode('Assalamu\'alaikum, saya ingin bertanya tentang pendaftaran santri baru Kuttab Baitul Izzah.');
    $icon = fn (string $d, int $size = 20, float $stroke = 2) => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="'.$stroke.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
    $arrow = 'M5 12h14M13 5l7 7-7 7';
    $waIcon = 'M7.9 20A9 9 0 1 0 4 16.1L2 22z';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuttab Baitul Izzah — Penerimaan Santri Baru {{ $psb['academic_year'] }}</title>
    <meta name="description" content="Kuttab Baitul Izzah Samarinda membuka Penerimaan Santri Baru Tahun Pelajaran {{ $psb['academic_year'] }} untuk anak usia 5–7 tahun. Lihat syarat, biaya, dan jadwal pendaftaran.">
    @include('partials.brand-head')
    <style>
        .nav-links { display: flex; align-items: center; gap: 6px; }
        .nav-links a.link { padding: 10px 12px; border-radius: 10px; font-weight: 700; font-size: 15px; color: var(--ink-muted); text-decoration: none; transition: color .18s, background-color .18s; }
        .nav-links a.link:hover { color: var(--primary-ink); background: var(--primary-soft); }
        .nav-cta { display: flex; gap: 8px; }

        /* Hero */
        .hero { position: relative; isolation: isolate; padding: 56px 0 72px; overflow: hidden; }
        .hero::before {
            content: ""; position: absolute; inset: 0; z-index: -1;
            background:
                radial-gradient(600px 320px at 85% 10%, color-mix(in srgb, var(--gold-400) 28%, transparent), transparent 70%),
                radial-gradient(700px 420px at 0% 100%, color-mix(in srgb, var(--green-600) 16%, transparent), transparent 70%);
        }
        .hero-grid { display: grid; grid-template-columns: 1.1fr .9fr; gap: 48px; align-items: center; }
        .hero h1 { font-size: clamp(36px, 5.4vw, 60px); font-weight: 800; margin: 18px 0 18px; }
        .hero h1 .hl { color: var(--primary-ink); position: relative; white-space: nowrap; }
        .hero h1 .hl::after { content: ""; position: absolute; left: 0; right: 0; bottom: .08em; height: .22em; background: var(--gold-400); opacity: .55; z-index: -1; border-radius: 4px; }
        .hero .lead { font-size: 18px; color: var(--ink-muted); max-width: 540px; }
        .hero-cta { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 28px; }
        .hero-meta { display: flex; flex-wrap: wrap; gap: 10px 22px; margin-top: 26px; color: var(--ink-muted); font-size: 14px; font-weight: 700; }
        .hero-meta span { display: inline-flex; align-items: center; gap: 8px; }
        .hero-meta svg { color: var(--primary-ink); }

        .psb-card {
            background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg);
            box-shadow: var(--shadow); padding: 26px; position: relative;
        }
        .psb-card .head { display: flex; align-items: center; gap: 14px; padding-bottom: 18px; border-bottom: 1px dashed var(--border); }
        .psb-card .head img { width: 72px; height: auto; background: #fff; border-radius: 12px; padding: 6px; border: 1px solid var(--border); }
        .psb-card .head strong { font-family: var(--font-head); font-size: 20px; display: block; line-height: 1.15; }
        .psb-card .head small { color: var(--ink-muted); font-weight: 700; }
        .wave-list { display: grid; gap: 12px; margin: 18px 0; }
        .wave { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; border-radius: var(--radius-sm); background: var(--surface-alt); border: 1px solid var(--border); }
        .wave .w-name { font-weight: 800; }
        .wave .w-sub { font-size: 13px; color: var(--ink-muted); font-weight: 600; }
        .wave .w-price { font-family: var(--font-head); font-size: 22px; font-weight: 800; color: var(--primary-ink); white-space: nowrap; font-variant-numeric: tabular-nums; }
        .wave.best { background: var(--accent-soft); border-color: color-mix(in srgb, var(--gold-500) 45%, var(--border)); }
        .badge { display: inline-block; font-size: 11px; font-weight: 800; padding: 3px 9px; border-radius: 999px; background: var(--gold-400); color: var(--green-900); margin-left: 6px; vertical-align: middle; }
        .psb-card .note { font-size: 13px; color: var(--ink-muted); margin-bottom: 16px; }

        /* Statistik */
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-top: 52px; }
        .stat { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px; text-align: center; }
        .stat .num { font-family: var(--font-head); font-size: 32px; font-weight: 800; color: var(--primary-ink); line-height: 1.1; }
        .stat .lbl { font-size: 13px; color: var(--ink-muted); font-weight: 700; margin-top: 4px; }

        /* Seksi */
        section.block { padding: 80px 0; scroll-margin-top: 72px; }
        section.alt { background: var(--surface-alt); border-block: 1px solid var(--border); }
        .sec-head { max-width: 660px; margin: 0 auto 44px; text-align: center; }
        .sec-head h2 { font-size: clamp(28px, 4vw, 40px); font-weight: 800; margin-top: 8px; }
        .sec-head p { color: var(--ink-muted); font-size: 17px; margin-top: 10px; }

        /* Syarat */
        .req-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
        .req { display: flex; gap: 12px; align-items: flex-start; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px; }
        .req .n { flex-shrink: 0; width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; background: var(--primary-soft); color: var(--primary-ink); font-family: var(--font-head); font-weight: 800; }
        .req p { font-weight: 700; font-size: 15px; line-height: 1.45; }

        /* Alur */
        .steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; counter-reset: step; }
        .step { position: relative; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 22px; }
        .step .ic { width: 48px; height: 48px; border-radius: 14px; display: grid; place-items: center; background: var(--primary); color: #fff; margin-bottom: 14px; }
        .step .k { font-size: 12px; font-weight: 800; color: var(--accent-ink); letter-spacing: .06em; text-transform: uppercase; }
        .step h3 { font-size: 19px; margin: 4px 0 6px; }
        .step p { color: var(--ink-muted); font-size: 14px; }

        /* Biaya */
        .fee-wrap { display: grid; grid-template-columns: 1.4fr .8fr; gap: 20px; align-items: start; }
        .fee-aside { background: var(--green-800); color: #f0fdf4; border-radius: var(--radius-lg); padding: 26px; }
        .fee-aside h3 { font-size: 22px; color: #fff; }
        .fee-aside ul { list-style: none; display: grid; gap: 12px; margin: 16px 0 22px; }
        .fee-aside li { display: flex; gap: 10px; font-size: 15px; }
        .fee-aside li svg { color: var(--gold-400); flex-shrink: 0; margin-top: 3px; }

        /* Jadwal */
        .timeline { list-style: none; max-width: 760px; margin: 0 auto; position: relative; }
        .timeline::before { content: ""; position: absolute; left: 19px; top: 8px; bottom: 8px; width: 2px; background: var(--border); }
        .timeline li { position: relative; display: grid; grid-template-columns: 40px 1fr auto; gap: 14px; align-items: center; padding: 10px 0; }
        .timeline .dot { width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; background: var(--surface); border: 2px solid var(--primary); color: var(--primary-ink); font-family: var(--font-head); font-weight: 800; z-index: 1; }
        .timeline li.key .dot { background: var(--primary); color: #fff; }
        .timeline .act { font-weight: 800; }
        .timeline .date { font-weight: 700; color: var(--ink-muted); font-size: 14px; white-space: nowrap; background: var(--surface); border: 1px solid var(--border); padding: 6px 12px; border-radius: 999px; font-variant-numeric: tabular-nums; }

        /* Kampus */
        .campus-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        .campus { display: flex; gap: 16px; align-items: flex-start; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 22px; }
        .campus .ic { width: 48px; height: 48px; flex-shrink: 0; border-radius: 14px; display: grid; place-items: center; background: var(--accent-soft); color: var(--accent-ink); }
        .campus h3 { font-size: 19px; }
        .campus p { color: var(--ink-muted); font-size: 15px; margin: 4px 0 10px; }
        .text-link { display: inline-flex; align-items: center; gap: 6px; font-weight: 800; color: var(--primary-ink); text-decoration: none; padding: 6px 0; }
        .text-link:hover { text-decoration: underline; }

        /* Portal */
        .portal-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
        .portal { display: flex; align-items: center; gap: 14px; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px 20px; text-decoration: none; transition: border-color .18s, transform .18s var(--ease), box-shadow .18s; }
        .portal:hover { border-color: var(--primary); box-shadow: var(--shadow-sm); transform: translateY(-2px); }
        .portal .ic { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; background: var(--primary-soft); color: var(--primary-ink); flex-shrink: 0; }
        .portal strong { display: block; font-size: 16px; }
        .portal small { color: var(--ink-muted); font-weight: 600; }
        .portal .go { margin-left: auto; color: var(--ink-muted); }

        /* CTA */
        .cta-band { position: relative; overflow: hidden; border-radius: var(--radius-lg); padding: 52px 32px; text-align: center; color: #fff; background: linear-gradient(135deg, var(--green-700), var(--green-900)); box-shadow: var(--shadow); }
        .cta-band::after { content: ""; position: absolute; width: 340px; height: 340px; right: -110px; top: -140px; border-radius: 50%; background: var(--gold-400); opacity: .18; }
        .cta-band h2 { font-size: clamp(28px, 4vw, 40px); color: #fff; }
        .cta-band p { font-size: 18px; margin: 10px auto 0; max-width: 560px; color: #ecfdf3; }
        .cta-band .actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 12px; margin-top: 26px; position: relative; z-index: 1; }

        footer.ft { padding: 40px 0 48px; border-top: 1px solid var(--border); color: var(--ink-muted); font-size: 14px; }
        .ft-inner { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; flex-wrap: wrap; }
        .ft a { font-weight: 700; color: var(--primary-ink); text-decoration: none; }

        @media (max-width: 1000px) {
            .req-grid, .steps { grid-template-columns: repeat(2, 1fr); }
            .fee-wrap { grid-template-columns: 1fr; }
            .nav-links a.link { display: none; }
        }
        @media (max-width: 860px) {
            .hero { padding: 36px 0 56px; }
            .hero-grid { grid-template-columns: 1fr; gap: 32px; }
            .stats { grid-template-columns: repeat(2, 1fr); margin-top: 36px; }
            .portal-grid, .campus-grid { grid-template-columns: 1fr; }
            section.block { padding: 56px 0; }
        }
        @media (max-width: 560px) {
            .req-grid, .steps { grid-template-columns: 1fr; }
            .nav-cta .btn-outline { display: none; }
            .brand-text small { display: none; }
            .hero-cta .btn { width: 100%; }
            .timeline li { grid-template-columns: 40px 1fr; }
            .wave { flex-direction: column; align-items: flex-start; gap: 6px; }
            .badge { margin: 4px 0 0; }
            .timeline .date { grid-column: 2; justify-self: start; padding: 4px 10px; font-size: 13px; }
            .cta-band { padding: 40px 20px; }
            .cta-band .btn { width: 100%; }
        }
    </style>
</head>
<body>
    <a href="#konten" class="skip-link">Langsung ke konten</a>

    <header class="site-nav">
        <div class="container inner">
            <a href="/" class="brand" aria-label="Kuttab Baitul Izzah — beranda">
                <span class="brand-mark"><img src="{{ asset('logo.png') }}" alt="" width="38" height="38"></span>
                <span class="brand-text"><strong>Kuttab Baitul Izzah</strong><small>Samarinda · Kalimantan Timur</small></span>
            </a>
            <nav class="nav-links" aria-label="Navigasi utama">
                <a href="#syarat" class="link">Syarat</a>
                <a href="#biaya" class="link">Biaya</a>
                <a href="#jadwal" class="link">Jadwal</a>
                <a href="#kampus" class="link">Kampus</a>
                <span class="nav-cta">
                    <a href="#masuk" class="btn btn-outline">Masuk</a>
                    <a href="{{ route('ppdb.gate') }}" class="btn btn-primary">Daftar</a>
                </span>
            </nav>
        </div>
    </header>

    <main id="konten">
        <section class="hero">
            <div class="container hero-grid">
                <div>
                    <span class="pill"><span class="dot"></span>PSB Tahun Pelajaran {{ $psb['academic_year'] }} dibuka</span>
                    <h1>Tumbuhkan iman dan adab <span class="hl">sejak dini</span>.</h1>
                    <p class="lead">
                        Kuttab Baitul Izzah menerima santri baru usia 5–7 tahun di dua kampus di Samarinda.
                        Daftar secara online, lalu ikuti tes identifikasi dan wawancara sesuai jadwal.
                    </p>
                    <div class="hero-cta">
                        <a href="{{ route('ppdb.gate') }}" class="btn btn-gold">
                            Daftar Sekarang {!! $icon($arrow, 18, 2.4) !!}
                        </a>
                        <a href="{{ $waLink }}" class="btn btn-outline" target="_blank" rel="noopener">
                            {!! $icon($waIcon, 18) !!} Tanya via WhatsApp
                        </a>
                    </div>
                    <div class="hero-meta">
                        <span>{!! $icon('M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5', 18) !!} 2 kampus di Samarinda</span>
                        <span>{!! $icon('M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z', 18) !!} Ditutup {{ collect($psb['schedule'])->last()['date'] }}</span>
                    </div>
                </div>

                <aside class="psb-card" aria-label="Ringkasan biaya pendaftaran">
                    <div class="head">
                        <img src="{{ asset('logo.png') }}" alt="Logo Kuttab Baitul Izzah" width="64" height="48">
                        <div>
                            <strong>Penerimaan Santri Baru</strong>
                            <small>Tahun Pelajaran {{ $psb['academic_year'] }}</small>
                        </div>
                    </div>
                    <div class="wave-list">
                        @foreach ($psb['waves'] as $i => $wave)
                            <div class="wave {{ $i === 0 ? 'best' : '' }}">
                                <div>
                                    <div class="w-name">{{ $wave }} @if ($i === 0)<span class="badge">Hemat {{ $rupiah($psb['discounts'][0]) }}</span>@endif</div>
                                    <div class="w-sub">Total bayar setelah potongan</div>
                                </div>
                                <div class="w-price">Rp {{ $rupiah($waveTotals[$i] - ($psb['discounts'][$i] ?? 0)) }}</div>
                            </div>
                        @endforeach
                    </div>
                    <p class="note">Uang pendaftaran Rp 100.000. Infaq sarana &amp; prasarana boleh dicicil.</p>
                    <a href="#biaya" class="btn btn-primary btn-block">Lihat rincian biaya</a>
                </aside>
            </div>

            <div class="container">
                <div class="stats">
                    <div class="stat"><div class="num">{{ $stats['campuses'] }}</div><div class="lbl">Kampus</div></div>
                    <div class="stat"><div class="num">{{ $stats['students'] }}</div><div class="lbl">Santri</div></div>
                    <div class="stat"><div class="num">{{ $stats['tutors'] }}</div><div class="lbl">Pengajar</div></div>
                    <div class="stat"><div class="num">{{ $stats['subjects'] }}</div><div class="lbl">Mata Pelajaran</div></div>
                </div>
            </div>
        </section>

        <section class="block alt" id="syarat">
            <div class="container">
                <div class="sec-head">
                    <span class="eyebrow">Persyaratan</span>
                    <h2>Syarat Pendaftaran</h2>
                    <p>Siapkan berkas berikut sebelum mendaftar. Berkas fisik diserahkan saat tes identifikasi.</p>
                </div>
                <div class="req-grid">
                    @foreach ($psb['requirements'] as $i => $req)
                        <div class="req"><span class="n">{{ $i + 1 }}</span><p>{{ $req }}</p></div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="block" id="alur">
            <div class="container">
                <div class="sec-head">
                    <span class="eyebrow">Alur Pendaftaran</span>
                    <h2>Empat langkah mudah</h2>
                </div>
                <div class="steps">
                    @php
                        $steps = [
                            ['Hubungi admin', 'Tanyakan info pendaftaran via WhatsApp dan bayar uang pendaftaran Rp 100.000.', $waIcon],
                            ['Terima kode akses', 'Admin mengirim kode akses formulir setelah pembayaran dikonfirmasi.', 'M15 7a2 2 0 0 1 2 2M21 9a6 6 0 0 1-7.7 5.7L11 17H9v2H7v2H3v-3.6l6.3-6.3A6 6 0 1 1 21 9z'],
                            ['Isi formulir online', 'Lengkapi identitas anak, kondisi anak, serta data orang tua/wali.', 'M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2M9 14l2 2 4-4'],
                            ['Tes & wawancara', 'Ikuti tes identifikasi, wawancara, MOU, dan tata tertib sesuai jadwal.', 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75'],
                        ];
                    @endphp
                    @foreach ($steps as $i => [$title, $desc, $path])
                        <div class="step">
                            <div class="ic">{!! $icon($path, 22) !!}</div>
                            <div class="k">Langkah {{ $i + 1 }}</div>
                            <h3>{{ $title }}</h3>
                            <p>{{ $desc }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="block alt" id="biaya">
            <div class="container">
                <div class="sec-head">
                    <span class="eyebrow">Pembiayaan</span>
                    <h2>Pembiayaan Siswa Baru</h2>
                    <p>Daftar lebih awal di Gelombang 1 untuk potongan lebih besar.</p>
                </div>
                <div class="fee-wrap">
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Jenis Pembiayaan</th>
                                    @foreach ($psb['waves'] as $wave)
                                        <th scope="col" class="num">{{ $wave }}</th>
                                    @endforeach
                                    <th scope="col">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($psb['fees'] as $fee)
                                    <tr>
                                        <td>{{ $fee['item'] }}</td>
                                        @foreach ($fee['amounts'] as $amount)
                                            <td class="num">{{ $rupiah($amount) }}</td>
                                        @endforeach
                                        <td>{{ $fee['note'] }}</td>
                                    </tr>
                                @endforeach
                                <tr class="strong">
                                    <td>Jumlah</td>
                                    @foreach ($waveTotals as $total)
                                        <td class="num">{{ $rupiah($total) }}</td>
                                    @endforeach
                                    <td>{{ $psb['fee_total_note'] }}</td>
                                </tr>
                                <tr>
                                    <td>Potongan</td>
                                    @foreach ($psb['discounts'] as $discount)
                                        <td class="num">− {{ $rupiah($discount) }}</td>
                                    @endforeach
                                    <td></td>
                                </tr>
                                <tr class="strong total">
                                    <td>Total Bayar</td>
                                    @foreach ($waveTotals as $i => $total)
                                        <td class="num">{{ $rupiah($total - ($psb['discounts'][$i] ?? 0)) }}</td>
                                    @endforeach
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="fee-aside">
                        <h3>Yang perlu diketahui</h3>
                        <ul>
                            <li>{!! $icon('M20 6L9 17l-5-5', 18, 3) !!} Uang pendaftaran Rp 100.000 dibayar sebelum mengisi formulir.</li>
                            <li>{!! $icon('M20 6L9 17l-5-5', 18, 3) !!} Infaq sarana &amp; prasarana boleh dicicil s/d November 2027.</li>
                            <li>{!! $icon('M20 6L9 17l-5-5', 18, 3) !!} Infaq pendidikan (SPP) dibayar per bulan.</li>
                        </ul>
                        <a href="{{ $waLink }}" class="btn btn-gold btn-block" target="_blank" rel="noopener">Tanya rincian biaya</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="block" id="jadwal">
            <div class="container">
                <div class="sec-head">
                    <span class="eyebrow">Jadwal</span>
                    <h2>Alur Penerimaan Santri Baru</h2>
                    <p>Pilih salah satu jadwal tes identifikasi yang sesuai.</p>
                </div>
                <ol class="timeline">
                    @foreach ($psb['schedule'] as $i => $row)
                        <li class="{{ $loop->first || $loop->last ? 'key' : '' }}">
                            <span class="dot">{{ $i + 1 }}</span>
                            <span class="act">{{ $row['activity'] }}</span>
                            <span class="date">{{ $row['date'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="block alt" id="kampus">
            <div class="container">
                <div class="sec-head">
                    <span class="eyebrow">Lokasi</span>
                    <h2>Kampus Kami</h2>
                </div>
                <div class="campus-grid">
                    @foreach ($psb['school']['campuses'] as $line)
                        @php
                            [$label, $address] = array_pad(preg_split('/\s+(?=Jalan)/', $line, 2), 2, '');
                        @endphp
                        <div class="campus">
                            <span class="ic">{!! $icon('M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5', 22) !!}</span>
                            <div>
                                <h3>{{ $label }}</h3>
                                <p>{{ $address }}, {{ $psb['school']['region'] }}</p>
                                <a class="text-link" target="_blank" rel="noopener"
                                   href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode('Kuttab Baitul Izzah '.$address) }}">
                                    Buka di Google Maps {!! $icon($arrow, 16) !!}
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="block" id="masuk">
            <div class="container">
                <div class="sec-head">
                    <span class="eyebrow">Portal</span>
                    <h2>Masuk ke Aplikasi</h2>
                    <p>Untuk pengelola, pengajar, dan orang tua santri yang sudah terdaftar.</p>
                </div>
                <div class="portal-grid">
                    @php
                        $portals = [
                            ['Admin', 'Pengelola sekolah', '/admin', 'M12 2l8 4v6c0 5-3.5 9-8 10-4.5-1-8-5-8-10V6z'],
                            ['Guru', 'Jurnal, nilai & rapot', '/guru', 'M2 3h20v14H2zM8 21h8M12 17v4'],
                            ['Orang Tua', 'Perkembangan & SPP anak', '/ortu', 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75'],
                        ];
                    @endphp
                    @foreach ($portals as [$name, $desc, $url, $path])
                        <a href="{{ url($url) }}" class="portal">
                            <span class="ic">{!! $icon($path, 22) !!}</span>
                            <span><strong>Masuk sebagai {{ $name }}</strong><small>{{ $desc }}</small></span>
                            <span class="go">{!! $icon($arrow, 18) !!}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="block" style="padding-top:0">
            <div class="container">
                <div class="cta-band">
                    <h2>Kuota terbatas, daftar sekarang</h2>
                    <p>Hubungi admin untuk mendapatkan kode akses formulir pendaftaran santri baru.</p>
                    <div class="actions">
                        <a href="{{ route('ppdb.gate') }}" class="btn btn-gold">Daftar Sekarang {!! $icon($arrow, 18, 2.4) !!}</a>
                        <a href="{{ $waLink }}" class="btn btn-wa" target="_blank" rel="noopener">{!! $icon($waIcon, 18) !!} {{ $psb['admin_whatsapp_display'] }}</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="ft">
        <div class="container ft-inner">
            <div>
                <a href="/" class="brand" style="margin-bottom:10px">
                    <span class="brand-mark"><img src="{{ asset('logo.png') }}" alt="" width="38" height="38"></span>
                    <span class="brand-text"><strong style="color:var(--ink)">Kuttab Baitul Izzah</strong></span>
                </a>
                @foreach ($psb['school']['campuses'] as $line)
                    <div>{{ $line }}</div>
                @endforeach
            </div>
            <div>
                <div>WhatsApp: <a href="{{ $waLink }}" target="_blank" rel="noopener">{{ $psb['admin_whatsapp_display'] }}</a></div>
                <div>&copy; {{ date('Y') }} Kuttab Baitul Izzah</div>
            </div>
        </div>
    </footer>
</body>
</html>
