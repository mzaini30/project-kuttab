<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengisian Nilai Qur'an — Kuttab Baitul Izzah</title>
    @include('partials.brand-head')
    <style>
        /* Paksa mode terang walau sistem/browser memakai dark mode. */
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
            --shadow-sm: 0 1px 2px rgba(20, 83, 45, .06), 0 2px 8px -2px rgba(20, 83, 45, .08);
            --shadow: 0 2px 4px rgba(20, 83, 45, .05), 0 18px 40px -18px rgba(20, 83, 45, .28);
        }

        .container-wide { width: 100%; max-width: 100%; margin: 0 auto; padding-left: 28px; padding-right: 28px; }
        .page-main { padding-top: 28px; padding-bottom: 64px; }
        .page-head {
            display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between;
            gap: 16px; margin-bottom: 20px;
        }
        .page-head h1 { font-size: clamp(24px, 3.2vw, 30px); margin-top: 4px; }
        .page-head p { color: var(--ink-muted); font-size: 14px; margin-top: 4px; }
        .stats-bar { display: flex; flex-wrap: wrap; gap: 10px; }
        .stat-chip {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 999px; padding: 7px 14px; font-size: 13px; font-weight: 700;
            box-shadow: var(--shadow-sm);
        }
        .stat-chip strong { color: var(--primary-ink); margin-right: 4px; }

        .alert {
            border-radius: var(--radius-sm); padding: 12px 16px; margin-bottom: 18px;
            font-size: 14px; font-weight: 700; border: 1px solid transparent;
        }
        .alert-success { background: var(--primary-soft); color: var(--primary-ink); border-color: #bbf7d0; }
        .alert-danger { background: var(--danger-soft); color: var(--danger); border-color: #fecaca; }

        .filter-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 16px 18px; margin-bottom: 20px;
            box-shadow: var(--shadow-sm);
        }
        .filter-form {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px; align-items: end;
        }
        .field { display: flex; flex-direction: column; gap: 6px; }
        .field label { font-size: 12px; font-weight: 700; color: var(--ink-muted); }
        .field input, .field select {
            min-height: 40px; padding: 8px 12px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--bg); color: var(--ink);
            font: 600 14px/1.3 var(--font-body);
        }
        .filter-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-sm { min-height: 38px; padding: 7px 15px; font-size: 13px; }
        .btn-xs { min-height: 30px; padding: 4px 10px; font-size: 12px; }

        /* Layout dua kolom: sidebar Guru Qur'an di kiri + area pengisian lebar di kanan */
        .workspace-grid {
            display: grid;
            grid-template-columns: 250px minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }
        .teacher-sidebar {
            position: sticky; top: 84px;
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); box-shadow: var(--shadow-sm);
            overflow: hidden;
        }
        .teacher-sidebar-head {
            padding: 13px 16px; background: var(--surface-alt);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
        }
        .teacher-sidebar-head h2 { font-size: 15px; color: var(--ink); }
        .teacher-nav {
            display: flex; flex-direction: column; gap: 4px; padding: 8px;
            max-height: calc(100vh - 160px); overflow-y: auto;
        }
        .teacher-nav-item {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 9px 12px; border-radius: 10px;
            color: var(--ink-muted); font: 700 13px/1.3 var(--font-body);
            text-decoration: none;
            transition: background-color .15s var(--ease), color .15s var(--ease);
        }
        .teacher-nav-item:hover { background: var(--surface-alt); color: var(--ink); }
        .teacher-nav-item.is-active { background: var(--primary); color: #fff; }
        .nav-count {
            flex-shrink: 0; display: inline-block; padding: 2px 8px; border-radius: 999px;
            font-size: 11px; font-weight: 800;
            background: var(--surface-alt); color: var(--ink-muted);
        }
        .teacher-nav-item.is-active .nav-count { background: rgba(255, 255, 255, .22); color: #fff; }

        /* Switch lembar input (Leger / Juziyah Juz 30 / Juz 29 / Juz 1,2 dst.) */
        .mode-bar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 10px; padding: 12px 18px;
            background: #fff; border-bottom: 1px solid var(--border);
        }
        .mode-pills { display: flex; flex-wrap: wrap; gap: 6px; }
        .mode-pill {
            display: inline-flex; align-items: center; padding: 7px 13px;
            border-radius: 999px; border: 1.5px solid var(--border);
            background: var(--bg); color: var(--ink-muted);
            font: 700 12.5px/1.2 var(--font-body); text-decoration: none;
        }
        .mode-pill:hover { border-color: var(--primary); color: var(--primary-ink); }
        .mode-pill.is-active { background: var(--primary); border-color: var(--primary); color: #fff; }
        .juz-picker { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; }
        .juz-picker select {
            min-height: 34px; padding: 4px 10px; border-radius: 8px;
            border: 1.5px solid var(--border); background: var(--bg); color: var(--ink);
            font: 700 13px/1.2 var(--font-body);
        }

        .teacher-panel {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); box-shadow: var(--shadow-sm); overflow: hidden;
        }
        .teacher-panel-head {
            padding: 14px 20px; display: flex; flex-wrap: wrap; align-items: center;
            justify-content: space-between; gap: 12px;
            background: var(--surface-alt); border-bottom: 1px solid var(--border);
        }
        .teacher-title { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .teacher-title h2 { font-size: 19px; }
        .teacher-body { padding: 16px 18px 20px; }

        /* Tabel pengisian nilai */
        .input-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .input-table th, .input-table td {
            padding: 7px 8px; border: 1px solid var(--border); vertical-align: top;
        }
        .input-table thead th {
            background: var(--primary-soft); color: var(--primary-ink);
            font-weight: 800; font-size: 12px; text-align: center; white-space: nowrap;
            vertical-align: middle;
        }
        .input-table thead th.group-adab { background: #e0f2fe; color: #075985; }
        .input-table thead th.group-tahfidz { background: var(--accent-soft); color: var(--accent-ink); }
        .input-table tbody tr:nth-child(even) { background: #fcfdf9; }
        .input-table .col-student { min-width: 170px; white-space: nowrap; }
        .input-table .sticky-col {
            position: sticky; left: 0; z-index: 2; background: #fff;
            box-shadow: 2px 0 4px rgba(0, 0, 0, .04);
        }
        .input-table tbody tr:nth-child(even) .sticky-col { background: #fcfdf9; }
        .input-table thead .sticky-col { z-index: 3; background: var(--primary-soft); }

        .cell-input, .cell-select, .cell-textarea {
            width: 100%; padding: 6px 8px;
            border: 1px solid var(--border); border-radius: 8px;
            background: #fff; color: var(--ink); font: 600 12.5px/1.35 var(--font-body);
        }
        .cell-input, .cell-select { min-height: 34px; }
        .cell-textarea { min-height: 68px; resize: vertical; }
        .cell-input:focus, .cell-select:focus, .cell-textarea:focus {
            outline: none; border-color: var(--primary);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 16%, transparent);
        }
        .w-num { width: 68px; text-align: center; }
        .w-juz-cell { width: 58px; text-align: center; padding: 5px 4px; }
        .w-md { min-width: 145px; }
        .w-lg { min-width: 210px; }
        .w-status { min-width: 130px; }
        .predikat-hint { display: block; text-align: center; font-size: 11px; color: var(--primary-ink); font-weight: 700; margin-top: 3px; }

        /* Mini-drawer Surah 1–10 per santri di Leger */
        .surah-details { min-width: 165px; }
        .surah-details summary {
            cursor: pointer; list-style: none; padding: 6px 10px; border-radius: 8px;
            border: 1px solid var(--border); background: var(--surface-alt);
            font-size: 12px; font-weight: 700; color: var(--primary-ink); text-align: center;
        }
        .surah-details summary::-webkit-details-marker { display: none; }
        .surah-grid {
            margin-top: 8px; display: flex; flex-direction: column; gap: 5px;
            min-width: 245px;
        }
        .surah-row { display: grid; grid-template-columns: 20px 1fr 62px; gap: 5px; align-items: center; }
        .surah-row small { color: var(--ink-muted); font-weight: 700; text-align: center; }

        .row-links { margin-top: 6px; display: flex; flex-wrap: wrap; gap: 6px; }
        .row-link {
            font-size: 11.5px; font-weight: 700; color: var(--primary-ink);
            text-decoration: none; padding: 2px 7px; border-radius: 6px;
            background: var(--primary-soft);
        }
        .row-link:hover { background: var(--primary); color: #fff; }

        .panel-footer {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 14px; margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border);
        }
        .legend-inline { display: flex; flex-wrap: wrap; gap: 8px; font-size: 12px; color: var(--ink-muted); }
        .legend-inline span {
            background: var(--surface-alt); border: 1px solid var(--border);
            padding: 3px 9px; border-radius: 999px;
        }

        .badge {
            display: inline-block; padding: 3px 10px; border-radius: 999px;
            font-size: 12px; font-weight: 700; background: var(--primary-soft); color: var(--primary-ink);
        }
        .badge-muted { background: var(--bg); border: 1px solid var(--border); color: var(--ink-muted); }
        .muted { color: var(--ink-muted); font-size: 12px; }
        .empty-state {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 36px 20px; text-align: center;
            color: var(--ink-muted);
        }

        @media (max-width: 960px) {
            .container-wide { padding-left: 16px; padding-right: 16px; }
            .workspace-grid { grid-template-columns: 1fr; }
            .teacher-sidebar { position: static; }
            .teacher-nav { max-height: 240px; }
        }
    </style>
</head>
<body>
    <header class="site-nav">
        <div class="container-wide inner">
            <a href="{{ route('rapot-quran.index') }}" class="brand">
                <span class="brand-mark">
                    <img src="{{ asset('logo.png') }}" alt="Kuttab Baitul Izzah">
                </span>
                <span class="brand-text">
                    <strong>Rapot Quran</strong>
                    <small>Input Leger &amp; Juziyah Al-Qur'an</small>
                </span>
            </a>

            <div style="display: flex; align-items: center; gap: 12px;">
                <span class="muted">{{ auth()->user()->name }}</span>
                <a href="{{ $panelUrl }}" class="btn btn-outline btn-sm">Kembali ke Panel</a>
            </div>
        </div>
    </header>

    <main class="container-wide page-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">Rapot · Kelas Qur'an</span>
                <h1>Input Nilai &amp; Leger Rapot Qur'an</h1>
                <p>Pilih Guru Qur'an di sidebar kiri, lalu pilih lembar <strong>Leger Rapot Qur'an</strong> (Adab, Tahsin, Tahfidz &amp; Surah 1–10) atau <strong>Form Juziyah</strong>.</p>
            </div>
            <div class="stats-bar">
                <span class="stat-chip"><strong>{{ $groups->count() }}</strong> Guru Qur'an</span>
                <span class="stat-chip"><strong>{{ $totalStudents }}</strong> Santri</span>
                <span class="stat-chip">{{ $filters['semester'] === 1 ? 'Ganjil' : 'Genap' }} · {{ $filters['tahun_ajaran'] }}</span>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <section class="filter-card">
            <form method="GET" action="{{ route('rapot-quran.index') }}" class="filter-form">
                <input type="hidden" name="mode" value="{{ $mode }}">
                @if ($mode === 'juz_halaman')
                    <input type="hidden" name="juz" value="{{ $selectedJuz }}">
                @endif

                <div class="field">
                    <label for="tahun_ajaran">Tahun Ajaran</label>
                    <select id="tahun_ajaran" name="tahun_ajaran">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year }}" @selected($filters['tahun_ajaran'] === $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="semester">Semester</label>
                    <select id="semester" name="semester">
                        <option value="1" @selected($filters['semester'] === 1)>Ganjil</option>
                        <option value="2" @selected($filters['semester'] === 2)>Genap</option>
                    </select>
                </div>

                <div class="field">
                    <label for="q">Cari Santri</label>
                    <input id="q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nama atau NIS...">
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
                    @if ($filters['q'] !== '')
                        <a href="{{ route('rapot-quran.index', ['tahun_ajaran' => $filters['tahun_ajaran'], 'semester' => $filters['semester'], 'mode' => $mode]) }}" class="btn btn-outline btn-sm">Reset Cari</a>
                    @endif
                </div>
            </form>
        </section>

        @if ($groups->isEmpty())
            <div class="empty-state">Belum ada santri untuk periode {{ $filters['semester'] === 1 ? 'Ganjil' : 'Genap' }} {{ $filters['tahun_ajaran'] }}.</div>
        @else
            @php
                $baseQuery = array_filter([
                    'tahun_ajaran' => $filters['tahun_ajaran'],
                    'semester' => $filters['semester'],
                    'q' => $filters['q'],
                    'mode' => $mode,
                    'juz' => $mode === 'juz_halaman' ? $selectedJuz : '',
                ], fn ($v) => $v !== '' && $v !== null);
            @endphp

            <div class="workspace-grid">
                <aside class="teacher-sidebar" aria-label="Daftar Guru Qur'an">
                    <div class="teacher-sidebar-head">
                        <h2>Guru Qur'an</h2>
                        <span class="badge">{{ $groups->count() }}</span>
                    </div>
                    <nav class="teacher-nav">
                        @foreach ($groups as $group)
                            @php
                                $isActive = $activeGroup && $activeGroup['key'] === $group['key'];
                                $navUrl = route('rapot-quran.index', array_merge($baseQuery, ['guru' => $group['key']]));
                            @endphp
                            <a
                                href="{{ $navUrl }}"
                                aria-current="{{ $isActive ? 'page' : 'false' }}"
                                class="teacher-nav-item {{ $isActive ? 'is-active' : '' }}"
                            >
                                <span>{{ $group['teacher_name'] }}</span>
                                <span class="nav-count">{{ $group['rows']->count() }}</span>
                            </a>
                        @endforeach
                    </nav>
                </aside>

                @if ($activeGroup)
                    <div class="teacher-panel">
                        <div class="teacher-panel-head">
                            <div class="teacher-title">
                                <h2>{{ $activeGroup['teacher_name'] }}</h2>
                                @foreach ($activeGroup['halaqahs'] as $halaqahName)
                                    <span class="badge badge-muted">Halaqah: {{ $halaqahName }}</span>
                                @endforeach
                                <span class="badge">{{ $activeGroup['rows']->count() }} santri</span>
                            </div>
                        </div>

                        <div class="mode-bar">
                            <div class="mode-pills" role="navigation" aria-label="Lembar pengisian">
                                @foreach ($modes as $modeKey => $modeLabel)
                                    @php
                                        $modeQuery = array_filter([
                                            'tahun_ajaran' => $filters['tahun_ajaran'],
                                            'semester' => $filters['semester'],
                                            'q' => $filters['q'],
                                            'guru' => $activeGroup['key'],
                                            'mode' => $modeKey,
                                            'juz' => $modeKey === 'juz_halaman' ? $selectedJuz : '',
                                        ], fn ($v) => $v !== '' && $v !== null);
                                    @endphp
                                    <a
                                        href="{{ route('rapot-quran.index', $modeQuery) }}"
                                        class="mode-pill {{ $mode === $modeKey ? 'is-active' : '' }}"
                                    >{{ $modeLabel }}</a>
                                @endforeach
                            </div>

                            @if ($mode === 'juz_halaman')
                                <form method="GET" action="{{ route('rapot-quran.index') }}" class="juz-picker">
                                    <input type="hidden" name="tahun_ajaran" value="{{ $filters['tahun_ajaran'] }}">
                                    <input type="hidden" name="semester" value="{{ $filters['semester'] }}">
                                    <input type="hidden" name="guru" value="{{ $activeGroup['key'] }}">
                                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                                    <input type="hidden" name="mode" value="juz_halaman">
                                    <label for="juz_select">Juz:</label>
                                    <select id="juz_select" name="juz" onchange="this.form.submit()">
                                        @for ($j = 1; $j <= 28; $j++)
                                            <option value="{{ $j }}" @selected($selectedJuz === $j)>Juz {{ $j }}</option>
                                        @endfor
                                    </select>
                                </form>
                            @endif
                        </div>

                        @if ($mode === 'leger')
                            <form method="POST" action="{{ route('rapot-quran.store') }}" class="teacher-body">
                                @csrf
                                <input type="hidden" name="tahun_ajaran" value="{{ $filters['tahun_ajaran'] }}">
                                <input type="hidden" name="semester" value="{{ $filters['semester'] }}">
                                <input type="hidden" name="guru" value="{{ $activeGroup['key'] }}">
                                <input type="hidden" name="q" value="{{ $filters['q'] }}">

                                <div class="table-scroll">
                                    <table class="input-table">
                                        <thead>
                                            <tr>
                                                <th rowspan="2" style="text-align: left;">No</th>
                                                <th rowspan="2" class="sticky-col" style="text-align: left;">Santri</th>
                                                <th class="group-adab">ADAB</th>
                                                <th colspan="4">TAHSIN</th>
                                                <th colspan="5" class="group-tahfidz">TAHFIDZ</th>
                                            </tr>
                                            <tr>
                                                <th class="group-adab">Deskripsi Adab</th>
                                                <th>Target</th>
                                                <th>Capaian</th>
                                                <th>Nilai</th>
                                                <th>Catatan Tahsin</th>
                                                <th class="group-tahfidz">Target</th>
                                                <th class="group-tahfidz">Pencapaian</th>
                                                <th class="group-tahfidz">Ketercapaian</th>
                                                <th class="group-tahfidz">Surah Setoran (1–10)</th>
                                                <th class="group-tahfidz">Catatan Tahfidz</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($activeGroup['rows'] as $i => $row)
                                                @php $sid = $row['student']->id; @endphp
                                                <tr>
                                                    <td style="text-align: center;" class="muted">{{ $i + 1 }}</td>
                                                    <td class="col-student sticky-col">
                                                        <strong>{{ $row['student']->name }}</strong>
                                                        <div class="muted">
                                                            {{ $row['student']->nis ? 'NIS ' . $row['student']->nis : '' }}
                                                            {{ $row['student']->kuttab ? ' · ' . $row['student']->kuttab : '' }}
                                                        </div>
                                                        @if ($row['has_report'])
                                                            <div class="row-links">
                                                                <a
                                                                    href="{{ route('rapot-quran.cetak', ['student' => $sid, 'tahun_ajaran' => $filters['tahun_ajaran'], 'semester' => $filters['semester']]) }}"
                                                                    target="_blank"
                                                                    class="row-link"
                                                                >Cetak Rapot</a>
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td class="w-lg">
                                                        <textarea
                                                            class="cell-textarea"
                                                            name="nilai[{{ $sid }}][adab_note]"
                                                            placeholder="Deskripsi adab selama majelis Qur'an..."
                                                            maxlength="1500"
                                                        >{{ old("nilai.$sid.adab_note", $row['adab_note']) }}</textarea>
                                                    </td>
                                                    <td class="w-md">
                                                        <input
                                                            type="text"
                                                            class="cell-input"
                                                            name="nilai[{{ $sid }}][tahsin_target]"
                                                            value="{{ old("nilai.$sid.tahsin_target", $row['tahsin_target']) }}"
                                                            placeholder="mis. UMMI 1 hal 40"
                                                            maxlength="255"
                                                        >
                                                    </td>
                                                    <td class="w-md">
                                                        <input
                                                            type="text"
                                                            class="cell-input"
                                                            name="nilai[{{ $sid }}][tahsin_achievement]"
                                                            value="{{ old("nilai.$sid.tahsin_achievement", $row['tahsin_achievement']) }}"
                                                            placeholder="mis. UMMI 2 hal 11"
                                                            maxlength="255"
                                                        >
                                                    </td>
                                                    <td>
                                                        <input
                                                            type="number"
                                                            class="cell-input w-num"
                                                            name="nilai[{{ $sid }}][tahsin_score]"
                                                            value="{{ old("nilai.$sid.tahsin_score", $row['tahsin_score']) }}"
                                                            min="0"
                                                            max="100"
                                                            placeholder="0-100"
                                                        >
                                                        @if ($row['tahsin_predikat'])
                                                            <span class="predikat-hint">{{ $row['tahsin_predikat'] }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="w-lg">
                                                        <textarea
                                                            class="cell-textarea"
                                                            name="nilai[{{ $sid }}][tahsin_note]"
                                                            placeholder="Catatan tahsin..."
                                                            maxlength="1500"
                                                        >{{ old("nilai.$sid.tahsin_note", $row['tahsin_note']) }}</textarea>
                                                    </td>
                                                    <td class="w-md">
                                                        <input
                                                            type="text"
                                                            class="cell-input"
                                                            name="nilai[{{ $sid }}][tahfidz_target]"
                                                            value="{{ old("nilai.$sid.tahfidz_target", $row['tahfidz_target']) }}"
                                                            placeholder="mis. Juz 30 (An Nashr)"
                                                            maxlength="255"
                                                        >
                                                    </td>
                                                    <td class="w-md">
                                                        <input
                                                            type="text"
                                                            class="cell-input"
                                                            name="nilai[{{ $sid }}][tahfidz_achievement]"
                                                            value="{{ old("nilai.$sid.tahfidz_achievement", $row['tahfidz_achievement']) }}"
                                                            placeholder="mis. Juz 30 (Quraisy 4)"
                                                            maxlength="255"
                                                        >
                                                    </td>
                                                    <td class="w-status">
                                                        @php $selectedStatus = old("nilai.$sid.tahfidz_status", $row['tahfidz_status']); @endphp
                                                        <select class="cell-select" name="nilai[{{ $sid }}][tahfidz_status]">
                                                            <option value="">—</option>
                                                            @foreach ($statusOptions as $statusKey => $statusLabel)
                                                                <option value="{{ $statusKey }}" @selected($selectedStatus === $statusKey)>{{ $statusLabel }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <details class="surah-details">
                                                            <summary>Isi Surah ({{ $row['surah_filled_count'] }}/10)</summary>
                                                            <div class="surah-grid">
                                                                @foreach ($row['surahs'] as $slotIdx => $slot)
                                                                    <div class="surah-row">
                                                                        <small>{{ $slotIdx + 1 }}</small>
                                                                        <input
                                                                            type="text"
                                                                            class="cell-input"
                                                                            name="nilai[{{ $sid }}][surahs][{{ $slotIdx }}][surah]"
                                                                            value="{{ old("nilai.$sid.surahs.$slotIdx.surah", $slot['surah']) }}"
                                                                            placeholder="QS. ..."
                                                                            maxlength="120"
                                                                        >
                                                                        <input
                                                                            type="number"
                                                                            class="cell-input w-juz-cell"
                                                                            name="nilai[{{ $sid }}][surahs][{{ $slotIdx }}][score]"
                                                                            value="{{ old("nilai.$sid.surahs.$slotIdx.score", $slot['score']) }}"
                                                                            min="0"
                                                                            max="100"
                                                                            placeholder="Nilai"
                                                                        >
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </details>
                                                    </td>
                                                    <td class="w-lg">
                                                        <textarea
                                                            class="cell-textarea"
                                                            name="nilai[{{ $sid }}][tahfidz_note]"
                                                            placeholder="Catatan tahfidz..."
                                                            maxlength="1500"
                                                        >{{ old("nilai.$sid.tahfidz_note", $row['tahfidz_note']) }}</textarea>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <div class="panel-footer">
                                    <div class="legend-inline">
                                        @foreach ($predikatLegend as $range => $label)
                                            <span><strong>{{ $range }}</strong> {{ $label }}</span>
                                        @endforeach
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Leger</button>
                                </div>
                            </form>
                        @else
                            <form method="POST" action="{{ route('rapot-quran.juziyah.store') }}" class="teacher-body">
                                @csrf
                                <input type="hidden" name="tahun_ajaran" value="{{ $filters['tahun_ajaran'] }}">
                                <input type="hidden" name="semester" value="{{ $filters['semester'] }}">
                                <input type="hidden" name="guru" value="{{ $activeGroup['key'] }}">
                                <input type="hidden" name="q" value="{{ $filters['q'] }}">
                                <input type="hidden" name="mode" value="{{ $mode }}">
                                @if ($mode === 'juz_halaman')
                                    <input type="hidden" name="juz" value="{{ $selectedJuz }}">
                                @endif

                                <div class="table-scroll">
                                    <table class="input-table">
                                        <thead>
                                            <tr>
                                                <th rowspan="2">No</th>
                                                <th rowspan="2" class="sticky-col" style="text-align: left;">Santri</th>
                                                <th colspan="{{ count($juziyahItems) }}" class="group-tahfidz">
                                                    Nilai tiap {{ $mode === 'juz_halaman' ? 'halaman' : 'surah' }} pada Juz {{ $activeJuzNumber }}
                                                </th>
                                            </tr>
                                            <tr>
                                                @foreach ($juziyahItems as $itemLabel)
                                                    <th>{{ $itemLabel }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($activeGroup['rows'] as $i => $row)
                                                @php $sid = $row['student']->id; @endphp
                                                <tr>
                                                    <td style="text-align: center;" class="muted">{{ $i + 1 }}</td>
                                                    <td class="col-student sticky-col">
                                                        <strong>{{ $row['student']->name }}</strong>
                                                        <div class="muted">
                                                            {{ $row['student']->nis ? 'NIS ' . $row['student']->nis : '' }}
                                                            {{ $row['student']->kuttab ? ' · ' . $row['student']->kuttab : '' }}
                                                        </div>
                                                        @if (! empty($row['juziyah_scores']))
                                                            <div class="row-links">
                                                                <a
                                                                    href="{{ route('rapot-quran.lampiran', ['student' => $sid, 'tahun_ajaran' => $filters['tahun_ajaran'], 'semester' => $filters['semester'], 'juz' => $activeJuzNumber]) }}"
                                                                    target="_blank"
                                                                    class="row-link"
                                                                >Cetak Lampiran Juz {{ $activeJuzNumber }}</a>
                                                            </div>
                                                        @endif
                                                    </td>
                                                    @foreach ($juziyahItems as $itemIdx => $itemLabel)
                                                        <td style="text-align: center;">
                                                            <input
                                                                type="number"
                                                                class="cell-input w-juz-cell"
                                                                name="juziyah[{{ $sid }}][{{ $itemIdx }}]"
                                                                value="{{ old("juziyah.$sid.$itemIdx", $row['juziyah_scores'][$itemLabel] ?? '') }}"
                                                                min="0"
                                                                max="100"
                                                                aria-label="{{ $row['student']->name }} — {{ $itemLabel }}"
                                                            >
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <div class="panel-footer">
                                    <div class="legend-inline">
                                        @foreach ($predikatLegend as $range => $label)
                                            <span><strong>{{ $range }}</strong> {{ $label }}</span>
                                        @endforeach
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Juziyah Juz {{ $activeJuzNumber }}</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </main>
</body>
</html>
