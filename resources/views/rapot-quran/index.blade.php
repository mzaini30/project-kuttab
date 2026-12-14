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
            border-radius: var(--radius); box-shadow: var(--shadow-sm);
        }
        .teacher-panel-head {
            padding: 14px 20px; display: flex; flex-wrap: wrap; align-items: center;
            justify-content: space-between; gap: 12px;
            background: var(--surface-alt); border-bottom: 1px solid var(--border);
            border-radius: var(--radius) var(--radius) 0 0;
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
        .w-examiner { min-width: 195px; }
        .predikat-hint { display: block; text-align: center; font-size: 11px; color: var(--primary-ink); font-weight: 700; margin-top: 3px; }

        /* Mini-drawer Surah Setoran per santri di Leger */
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
        .surah-row { display: grid; grid-template-columns: 24px 1fr 62px; gap: 5px; align-items: center; }
        .surah-row small { color: var(--ink-muted); font-weight: 700; text-align: center; }
        .surah-add-btn {
            margin-top: 7px; width: 100%; padding: 6px 10px; border-radius: 8px;
            border: 1px dashed var(--primary); background: var(--surface-alt);
            color: var(--primary-ink); font: 700 12px/1.2 var(--font-body);
            cursor: pointer; text-align: center;
        }
        .surah-add-btn:hover { background: var(--primary-soft); }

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
        .table-pagination {
            margin-top: 12px; padding: 10px 14px;
            border: 1px solid var(--border); border-radius: var(--radius-sm);
            background: var(--surface-alt);
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            font-size: 13px; color: var(--ink-muted); font-weight: 700;
        }
        .table-page-links { display: flex; flex-wrap: wrap; align-items: center; gap: 4px; }
        .table-page-link {
            min-width: 34px; height: 32px; padding: 0 10px; border-radius: 8px;
            border: 1px solid var(--border); background: var(--surface); color: var(--ink);
            font: 700 13px/1 var(--font-body); text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .table-page-link:hover { border-color: var(--primary); color: var(--primary-ink); background: var(--primary-soft); }
        .table-page-link.is-active { background: var(--primary); border-color: var(--primary); color: #fff; }
        .table-page-link.is-disabled { opacity: .45; pointer-events: none; }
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
        .save-status {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 700;
            background: var(--bg); border: 1px solid var(--border); color: var(--ink-muted);
        }
        .save-status.is-saving { background: var(--accent-soft); border-color: #fde047; color: var(--accent-ink); }
        .save-status.is-saved { background: var(--primary-soft); border-color: #bbf7d0; color: var(--primary-ink); }
        .save-status.is-error { background: var(--danger-soft); border-color: #fecaca; color: var(--danger); }

        /* Dropdown menu Cetak */
        .print-menu { position: relative; display: inline-block; }
        .print-menu summary {
            list-style: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;
            min-height: 36px; padding: 6px 14px; border-radius: 999px;
            font: 700 13px/1.2 var(--font-body); border: 1.5px solid var(--primary);
            background: var(--surface); color: var(--primary-ink);
        }
        .print-menu summary::-webkit-details-marker { display: none; }
        .print-menu summary:hover, .print-menu[open] summary { background: var(--primary); color: #fff; }
        .print-menu-list {
            position: absolute; right: 0; top: calc(100% + 6px); z-index: 30;
            min-width: 245px; padding: 6px; border-radius: var(--radius-sm);
            background: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow);
            display: flex; flex-direction: column; gap: 2px;
        }
        .print-menu-list a {
            display: block; padding: 8px 12px; border-radius: 8px;
            font: 700 13px/1.3 var(--font-body); color: var(--ink); text-decoration: none;
        }
        .print-menu-list a:hover { background: var(--primary-soft); color: var(--primary-ink); }
        .print-menu-sep { height: 1px; background: var(--border); margin: 4px 6px; }
        .panel-head-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }

        .muted { color: var(--ink-muted); font-size: 12px; }
        .empty-state {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 36px 20px; text-align: center;
            color: var(--ink-muted);
        }
        .empty-state-actions { margin-top: 14px; display: flex; justify-content: center; gap: 10px; }
        .sidebar-head-right { display: flex; align-items: center; gap: 6px; }
        .btn-danger-outline {
            background: transparent; color: var(--danger); border-color: #fecaca;
        }
        .btn-danger-outline:hover { background: var(--danger-soft); border-color: var(--danger); color: var(--danger); }

        /* Modal pengaturan Guru Qur'an & Santri (khusus admin/super admin) */
        .assign-modal {
            position: fixed; inset: 0; z-index: 80;
            display: none; align-items: center; justify-content: center; padding: 18px;
            background: rgba(15, 29, 20, .52);
            backdrop-filter: blur(4px);
        }
        .assign-modal.is-open { display: flex; }
        .assign-modal-card {
            width: 100%; max-width: 1020px; max-height: 90vh;
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); box-shadow: var(--shadow);
            display: flex; flex-direction: column; overflow: hidden;
        }
        .assign-modal-head {
            padding: 16px 22px; background: var(--surface-alt); border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .assign-modal-head h2 { font-size: 20px; color: var(--ink); }
        .assign-modal-head p { font-size: 13px; color: var(--ink-muted); margin-top: 2px; }
        .assign-close-btn {
            width: 36px; height: 36px; border-radius: 999px; border: 1px solid var(--border);
            background: var(--surface); color: var(--ink); font-size: 20px; line-height: 1;
            cursor: pointer; display: grid; place-items: center; flex-shrink: 0;
        }
        .assign-close-btn:hover { background: var(--danger-soft); color: var(--danger); border-color: #fecaca; }
        .assign-modal-alert { padding: 10px 22px 0; }
        .assign-modal-alert .alert { margin-bottom: 0; padding: 9px 14px; font-size: 13px; }
        .assign-modal-body {
            display: grid; grid-template-columns: 290px minmax(0, 1fr);
            flex: 1; min-height: 0; overflow: hidden;
        }
        .assign-left {
            border-right: 1px solid var(--border); background: #fcfdf9;
            display: flex; flex-direction: column; min-height: 0;
        }
        .assign-add-box {
            padding: 14px; border-bottom: 1px solid var(--border);
            display: flex; flex-direction: column; gap: 8px;
        }
        .assign-add-box label { font-size: 12px; font-weight: 800; color: var(--ink-muted); }
        .assign-add-row { display: flex; gap: 6px; }
        .assign-add-row select {
            flex: 1; min-width: 0; min-height: 36px; padding: 6px 9px;
            border-radius: 10px; border: 1.5px solid var(--border); background: #fff;
            color: var(--ink); font: 600 13px/1.2 var(--font-body);
        }
        .assign-teacher-list {
            flex: 1; overflow-y: auto; padding: 8px;
            display: flex; flex-direction: column; gap: 4px;
        }
        .assign-teacher-btn {
            width: 100%; text-align: left; border: 1px solid transparent; background: transparent;
            padding: 9px 11px; border-radius: 10px; cursor: pointer;
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            color: var(--ink); font: 700 13px/1.3 var(--font-body);
        }
        .assign-teacher-btn:hover { background: var(--surface-alt); border-color: var(--border); }
        .assign-teacher-btn.is-active { background: var(--primary); color: #fff; border-color: var(--primary); }
        .assign-teacher-btn .nav-count { background: var(--surface-alt); color: var(--ink-muted); }
        .assign-teacher-btn.is-active .nav-count { background: rgba(255, 255, 255, .22); color: #fff; }
        .assign-tag-new {
            display: inline-block; margin-left: 4px; padding: 1px 6px; border-radius: 999px;
            font-size: 10px; font-weight: 800; background: var(--accent-soft); color: var(--accent-ink);
        }
        .assign-left-foot {
            padding: 10px 14px; border-top: 1px solid var(--border); background: var(--surface-alt);
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            font-size: 12px; font-weight: 700; color: var(--ink-muted);
        }
        .assign-unassigned-link {
            border: none; background: transparent; color: var(--primary-ink);
            font: 800 12px/1.2 var(--font-body); cursor: pointer; text-decoration: underline;
        }

        .assign-right {
            display: flex; flex-direction: column; min-height: 0; background: var(--surface);
        }
        .assign-right-empty {
            flex: 1; display: grid; place-items: center; padding: 32px 24px;
            text-align: center; color: var(--ink-muted); font-size: 14px;
        }
        .assign-form { display: flex; flex-direction: column; flex: 1; min-height: 0; }
        .assign-teacher-meta {
            padding: 14px 18px; border-bottom: 1px solid var(--border); background: #fff;
            display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 10px;
        }
        .assign-meta-fields { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; flex: 1; }
        .assign-meta-title { min-width: 170px; }
        .assign-meta-title h3 { font-size: 17px; color: var(--ink); }
        .assign-meta-field { display: flex; flex-direction: column; gap: 4px; min-width: 190px; }
        .assign-meta-field label { font-size: 11px; font-weight: 800; color: var(--ink-muted); }
        .assign-meta-field input, .assign-meta-field select {
            min-height: 34px; padding: 5px 10px; border-radius: 8px;
            border: 1.5px solid var(--border); background: var(--bg); color: var(--ink);
            font: 600 13px/1.2 var(--font-body);
        }
        .assign-toolbar {
            padding: 12px 18px; border-bottom: 1px solid var(--border); background: var(--surface-alt);
            display: flex; flex-direction: column; gap: 10px;
        }
        .assign-toolbar-top { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .assign-search {
            flex: 1; min-width: 180px; min-height: 36px; padding: 6px 11px;
            border-radius: 10px; border: 1.5px solid var(--border); background: #fff;
            color: var(--ink); font: 600 13px/1.2 var(--font-body);
        }
        .assign-rombel-select {
            min-height: 36px; padding: 6px 10px; border-radius: 10px;
            border: 1.5px solid var(--border); background: #fff;
            color: var(--ink); font: 600 13px/1.2 var(--font-body);
        }
        .assign-toolbar-bottom {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        }
        .assign-filter-pills { display: flex; flex-wrap: wrap; gap: 6px; }
        .assign-filter-pill {
            padding: 4px 11px; border-radius: 999px; border: 1px solid var(--border);
            background: #fff; color: var(--ink-muted); font: 700 12px/1.2 var(--font-body);
            cursor: pointer;
        }
        .assign-filter-pill.is-active {
            background: var(--primary); border-color: var(--primary); color: #fff;
        }
        .assign-bulk-actions { display: flex; gap: 6px; }
        .assign-bulk-btn {
            padding: 4px 10px; border-radius: 8px; border: 1px solid var(--border);
            background: #fff; color: var(--primary-ink); font: 700 12px/1.2 var(--font-body);
            cursor: pointer;
        }
        .assign-bulk-btn:hover { background: var(--primary-soft); border-color: var(--primary); }

        .assign-student-list {
            flex: 1; overflow-y: auto; padding: 10px 18px;
            display: flex; flex-direction: column; gap: 6px;
        }
        .assign-student-row {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 9px 12px; border-radius: 10px; border: 1px solid var(--border);
            background: #fff; cursor: pointer;
            transition: border-color .12s var(--ease), background-color .12s var(--ease);
        }
        .assign-student-row:hover { border-color: var(--primary); background: #fbfdf8; }
        .assign-student-row.is-checked { border-color: var(--primary); background: var(--green-50); }
        .assign-student-main { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .assign-student-main input[type="checkbox"] {
            width: 17px; height: 17px; accent-color: var(--primary); flex-shrink: 0; cursor: pointer;
        }
        .assign-student-name { font-size: 13.5px; font-weight: 800; color: var(--ink); line-height: 1.25; }
        .assign-student-sub { font-size: 11.5px; color: var(--ink-muted); }
        .assign-pill {
            flex-shrink: 0; padding: 3px 9px; border-radius: 999px;
            font-size: 11px; font-weight: 800; white-space: nowrap;
        }
        .assign-pill-selected { background: var(--primary-soft); color: var(--primary-ink); }
        .assign-pill-move { background: var(--accent-soft); color: var(--accent-ink); }
        .assign-pill-other { background: var(--bg); border: 1px solid var(--border); color: var(--ink-muted); }
        .assign-pill-none { background: #fff7ed; color: #9a3412; border: 1px solid #fed7aa; }

        .assign-pagination {
            flex-shrink: 0;
            padding: 8px 18px; border-top: 1px solid var(--border); background: #fcfdf9;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
            font-size: 12px; color: var(--ink-muted); font-weight: 700;
        }
        .assign-page-controls { display: flex; flex-wrap: wrap; align-items: center; gap: 4px; }
        .assign-page-btn {
            min-width: 30px; height: 28px; padding: 0 8px; border-radius: 7px;
            border: 1px solid var(--border); background: #fff; color: var(--ink);
            font: 700 12px/1 var(--font-body); cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .assign-page-btn:hover:not(:disabled) {
            border-color: var(--primary); color: var(--primary-ink); background: var(--primary-soft);
        }
        .assign-page-btn.is-active { background: var(--primary); border-color: var(--primary); color: #fff; }
        .assign-page-btn:disabled { opacity: .45; cursor: not-allowed; }
        .assign-page-ellipsis { padding: 0 4px; color: var(--ink-muted); font-weight: 700; }

        .assign-modal-foot {
            flex-shrink: 0;
            padding: 12px 22px; border-top: 1px solid var(--border); background: var(--surface-alt);
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        }
        .assign-foot-summary { font-size: 13px; font-weight: 700; color: var(--ink); }
        .assign-foot-summary small { display: block; font-size: 11.5px; color: var(--accent-ink); font-weight: 700; }
        .assign-foot-actions { display: flex; flex-wrap: wrap; gap: 8px; }

        @media (max-width: 960px) {
            .container-wide { padding-left: 16px; padding-right: 16px; }
            .workspace-grid { grid-template-columns: 1fr; }
            .teacher-sidebar { position: static; }
            .teacher-nav { max-height: 240px; }
        }
        @media (max-width: 820px) {
            .assign-modal { padding: 8px; }
            .assign-modal-card { max-height: 95vh; }
            .assign-modal-body { grid-template-columns: 1fr; overflow-y: auto; }
            .assign-left { border-right: none; border-bottom: 1px solid var(--border); max-height: 240px; }
            .assign-right { min-height: 360px; }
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
                <p>Pilih Guru Qur'an di sidebar kiri, lalu pilih lembar <strong>Leger Rapot Qur'an</strong> (Adab, Tahsin, Tahfidz &amp; Surah Setoran) atau <strong>Form Juziyah</strong>.</p>
            </div>
            <div class="stats-bar">
                <span class="stat-chip"><strong>{{ $groups->count() }}</strong> Guru Qur'an</span>
                <span class="stat-chip"><strong>{{ $totalStudents }}</strong> Santri</span>
                <span class="stat-chip">{{ $filters['semester'] === 1 ? 'Ganjil' : 'Genap' }} · {{ $filters['tahun_ajaran'] }}</span>
                @if ($canManageAssignments)
                    <button type="button" class="btn btn-gold btn-sm" data-open-assign-modal="{{ $activeGroup && $activeGroup['teacher_id'] !== null ? $activeGroup['teacher_id'] : '' }}">
                        Atur Guru &amp; Santri
                    </button>
                @endif
                @if ($totalStudents > 0)
                    @php
                        $allPrintParams = array_filter([
                            'tahun_ajaran' => $filters['tahun_ajaran'],
                            'semester' => $filters['semester'],
                            'q' => $filters['q'],
                            'guru' => 'all',
                        ], fn ($v) => $v !== '' && $v !== null);
                    @endphp
                    <details class="print-menu" data-print-menu>
                        <summary>Cetak Semua Rapot Quran &#9662;</summary>
                        <div class="print-menu-list">
                            <a href="{{ route('rapot-quran.cetak-semua', array_merge($allPrintParams, ['jenis' => 'lengkap'])) }}" target="_blank" data-print-date>Cetak Rapot + Lampiran</a>
                            <a href="{{ route('rapot-quran.cetak-semua', array_merge($allPrintParams, ['jenis' => 'leger'])) }}" target="_blank" data-print-date>Leger Rekap (Landscape)</a>
                        </div>
                    </details>
                @endif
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

            @if (($canManageCoordinator ?? false) || $canManageAssignments)
                <div class="coordinator-card" style="margin-top: 12px;">
                    <div style="font-weight: 600; font-size: 13px; margin-bottom: 8px;">Koordinator Qur'an ({{ $filters['tahun_ajaran'] }} · {{ $filters['semester'] === 1 ? 'Ganjil' : 'Genap' }})</div>
                    <form method="POST" action="{{ route('rapot-quran.koordinator.store') }}" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
                        @csrf
                        <input type="hidden" name="tahun_ajaran" value="{{ $filters['tahun_ajaran'] }}">
                        <input type="hidden" name="semester" value="{{ $filters['semester'] }}">
                        <div class="field">
                            <label for="koordinator_id">Koordinator</label>
                            <select name="koordinator_id" id="koordinator_id" style="min-width: 220px; padding: 7px 10px; border: 1px solid #d6d3d1; border-radius: 7px; font: inherit;">
                                <option value="">— Belum diatur —</option>
                                @foreach (($allTeachers ?? []) as $teacher)
                                    <option value="{{ $teacher['id'] }}" @selected(($currentCoordinatorId ?? null) == $teacher['id'])>{{ $teacher['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Koordinator</button>
                    </form>
                </div>
            @endif
        </section>

        @if ($groups->isEmpty())
            <div class="empty-state">
                <div>Belum ada santri untuk periode {{ $filters['semester'] === 1 ? 'Ganjil' : 'Genap' }} {{ $filters['tahun_ajaran'] }}.</div>
                @if ($canManageAssignments)
                    <div class="empty-state-actions">
                        <button type="button" class="btn btn-primary btn-sm" data-open-assign-modal>
                            + Tentukan Guru &amp; Santri Qur'an
                        </button>
                    </div>
                @endif
            </div>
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
                        <div class="sidebar-head-right">
                            <span class="badge">{{ $groups->count() }}</span>
                            @if ($canManageAssignments)
                                <button type="button" class="btn btn-outline btn-xs" data-open-assign-modal>+ Atur</button>
                            @endif
                        </div>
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
                            <div class="panel-head-actions">
                                @if ($canManageAssignments && $activeGroup['teacher_id'] !== null)
                                    <button type="button" class="btn btn-outline btn-xs" data-open-assign-modal="{{ $activeGroup['teacher_id'] }}">
                                        Atur Santri
                                    </button>
                                @endif
                                @if ($activeGroup['rows']->isNotEmpty())
                                    <span id="autosave-status" class="save-status" aria-live="polite">Auto-save aktif</span>
                                    @php
                                        $guruPrintParams = array_filter([
                                            'tahun_ajaran' => $filters['tahun_ajaran'],
                                            'semester' => $filters['semester'],
                                            'q' => $filters['q'],
                                            'guru' => $activeGroup['key'],
                                                        ], fn ($v) => $v !== '' && $v !== null);
                                    @endphp
                                    <details class="print-menu" data-print-menu>
                                        <summary>Cetak Rapot Quran &#9662;</summary>
                                        <div class="print-menu-list">
                                            <a href="{{ route('rapot-quran.cetak-semua', array_merge($guruPrintParams, ['jenis' => 'lengkap'])) }}" target="_blank" data-print-date>Cetak Rapot + Lampiran</a>
                                            <a href="{{ route('rapot-quran.cetak-semua', array_merge($guruPrintParams, ['jenis' => 'leger'])) }}" target="_blank" data-print-date>Leger Rekap (Landscape)</a>
                                        </div>
                                    </details>
                                @endif
                            </div>
                        </div>

                        @php
                            $paginationQueryBase = array_filter([
                                'tahun_ajaran' => $filters['tahun_ajaran'],
                                'semester' => $filters['semester'],
                                'q' => $filters['q'],
                                'guru' => $activeGroup['key'],
                                'mode' => $mode,
                                'juz' => $mode === 'juz_halaman' ? $selectedJuz : '',
                            ], fn ($v) => $v !== '' && $v !== null);
                        @endphp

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
                                            'page' => $activePagination && $activePagination['current_page'] > 1 ? $activePagination['current_page'] : '',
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
                                    @if ($activePagination && $activePagination['current_page'] > 1)
                                        <input type="hidden" name="page" value="{{ $activePagination['current_page'] }}">
                                    @endif
                                    <label for="juz_select">Juz:</label>
                                    <select id="juz_select" name="juz" onchange="this.form.submit()">
                                        @for ($j = 1; $j <= 28; $j++)
                                            @php [$juzStart, $juzEnd] = \App\Support\QuranJuziyah::juzPageRange($j); @endphp
                                            <option value="{{ $j }}" @selected($selectedJuz === $j)>Juz {{ $j }} (Hal. {{ $juzStart }}–{{ $juzEnd }})</option>
                                        @endfor
                                    </select>
                                </form>
                            @endif
                        </div>

                        @if ($activeGroup['rows']->isEmpty())
                            <div class="teacher-body">
                                <div class="empty-state" style="border-style: dashed;">
                                    <div>Belum ada santri untuk <strong>{{ $activeGroup['teacher_name'] }}</strong> pada periode ini.</div>
                                    @if ($canManageAssignments && $activeGroup['teacher_id'] !== null)
                                        <div class="empty-state-actions">
                                            <button type="button" class="btn btn-primary btn-sm" data-open-assign-modal="{{ $activeGroup['teacher_id'] }}">
                                                Pilih Santri untuk {{ $activeGroup['teacher_name'] }}
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @elseif ($mode === 'leger')
                            <form method="POST" action="{{ route('rapot-quran.store') }}" class="teacher-body" data-autosave>
                                @csrf
                                <input type="hidden" name="tahun_ajaran" value="{{ $filters['tahun_ajaran'] }}">
                                <input type="hidden" name="semester" value="{{ $filters['semester'] }}">
                                <input type="hidden" name="guru" value="{{ $activeGroup['key'] }}">
                                <input type="hidden" name="q" value="{{ $filters['q'] }}">
                                @if ($activePagination && $activePagination['current_page'] > 1)
                                    <input type="hidden" name="page" value="{{ $activePagination['current_page'] }}">
                                @endif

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
                                                <th class="group-tahfidz">Surah Setoran</th>
                                                <th class="group-tahfidz">Catatan Tahfidz</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($activeRows as $i => $row)
                                                @php $sid = $row['student']->id; @endphp
                                                <tr>
                                                    <td style="text-align: center;" class="muted">{{ ($activePagination['offset'] ?? 0) + $i + 1 }}</td>
                                                    <td class="col-student sticky-col">
                                                        <strong>{{ $row['student']->name }}</strong>
                                                        <div class="muted">
                                                            {{ $row['student']->nis ? 'NIS ' . $row['student']->nis : '' }}
                                                            {{ $row['kuttab_label'] !== '-' ? ' · ' . $row['kuttab_label'] : '' }}
                                                        </div>
                                                        <div class="row-links">
                                                            <a
                                                                href="{{ route('rapot-quran.cetak', ['student' => $sid, 'tahun_ajaran' => $filters['tahun_ajaran'], 'semester' => $filters['semester']]) }}"
                                                                target="_blank"
                                                                class="row-link" data-print-date
                                                            >Rapot</a>
                                                            <a
                                                                href="{{ route('rapot-quran.lampiran', ['student' => $sid, 'tahun_ajaran' => $filters['tahun_ajaran'], 'semester' => $filters['semester']]) }}"
                                                                target="_blank"
                                                                class="row-link" data-print-date
                                                            >Lampiran</a>
                                                            <a
                                                                href="{{ route('rapot-quran.cetak', ['student' => $sid, 'tahun_ajaran' => $filters['tahun_ajaran'], 'semester' => $filters['semester'], 'jenis' => 'lengkap']) }}"
                                                                target="_blank"
                                                                class="row-link" data-print-date
                                                            >Lengkap</a>
                                                        </div>
                                                    </td>
                                                    <td class="w-lg">
                                                        <textarea
                                                            class="cell-textarea"
                                                            name="nilai[{{ $sid }}][adab_note]"
                                                            data-col="adab_note"
                                                            placeholder="Deskripsi adab selama majelis Qur'an..."
                                                            maxlength="1500"
                                                        >{{ old("nilai.$sid.adab_note", $row['adab_note']) }}</textarea>
                                                    </td>
                                                    <td class="w-md">
                                                        <input
                                                            type="text"
                                                            class="cell-input"
                                                            name="nilai[{{ $sid }}][tahsin_target]"
                                                            data-col="tahsin_target"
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
                                                            data-col="tahsin_achievement"
                                                            value="{{ old("nilai.$sid.tahsin_achievement", $row['tahsin_achievement']) }}"
                                                            placeholder="mis. UMMI 2 hal 11"
                                                            maxlength="255"
                                                        >
                                                    </td>
                                                    <td>
                                                        <input
                                                            type="tel"
                                                            inputmode="numeric"
                                                            pattern="[0-9]*"
                                                            maxlength="3"
                                                            autocomplete="off"
                                                            class="cell-input w-num"
                                                            name="nilai[{{ $sid }}][tahsin_score]"
                                                            data-col="tahsin_score"
                                                            data-numeric-score
                                                            value="{{ old("nilai.$sid.tahsin_score", $row['tahsin_score']) }}"
                                                            placeholder="0-100"
                                                            data-predikat-target="predikat-{{ $sid }}"
                                                        >
                                                        <span id="predikat-{{ $sid }}" class="predikat-hint">{{ $row['tahsin_predikat'] ?? '' }}</span>
                                                    </td>
                                                    <td class="w-lg">
                                                        <textarea
                                                            class="cell-textarea"
                                                            name="nilai[{{ $sid }}][tahsin_note]"
                                                            data-col="tahsin_note"
                                                            placeholder="Catatan tahsin..."
                                                            maxlength="1500"
                                                        >{{ old("nilai.$sid.tahsin_note", $row['tahsin_note']) }}</textarea>
                                                    </td>
                                                    <td class="w-md">
                                                        <input
                                                            type="text"
                                                            class="cell-input"
                                                            name="nilai[{{ $sid }}][tahfidz_target]"
                                                            data-col="tahfidz_target"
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
                                                            data-col="tahfidz_achievement"
                                                            value="{{ old("nilai.$sid.tahfidz_achievement", $row['tahfidz_achievement']) }}"
                                                            placeholder="mis. Juz 30 (Quraisy 4)"
                                                            maxlength="255"
                                                        >
                                                    </td>
                                                    <td class="w-status">
                                                        @php $selectedStatus = old("nilai.$sid.tahfidz_status", $row['tahfidz_status']); @endphp
                                                        <select class="cell-select" name="nilai[{{ $sid }}][tahfidz_status]" data-col="tahfidz_status">
                                                            <option value="">—</option>
                                                            @foreach ($statusOptions as $statusKey => $statusLabel)
                                                                <option value="{{ $statusKey }}" @selected($selectedStatus === $statusKey)>{{ $statusLabel }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td>
                                                        @php
                                                            $oldSurahs = (array) old("nilai.$sid.surahs", []);
                                                            $surahSlotTotal = max(count($row['surahs']), count($oldSurahs));
                                                        @endphp
                                                        <details class="surah-details" data-surah-box data-student-id="{{ $sid }}">
                                                            <summary data-surah-summary>Isi Surah ({{ $row['surah_filled_count'] }}/{{ $surahSlotTotal }})</summary>
                                                            <div class="surah-grid" data-surah-list>
                                                                @for ($slotIdx = 0; $slotIdx < $surahSlotTotal; $slotIdx++)
                                                                    @php $slot = $row['surahs'][$slotIdx] ?? ['surah' => null, 'score' => null]; @endphp
                                                                    <div class="surah-row">
                                                                        <small>{{ $slotIdx + 1 }}</small>
                                                                        <input
                                                                            type="text"
                                                                            class="cell-input"
                                                                            name="nilai[{{ $sid }}][surahs][{{ $slotIdx }}][surah]"
                                                                            value="{{ old("nilai.$sid.surahs.$slotIdx.surah", $slot['surah']) }}"
                                                                            list="quran-surahs"
                                                                            autocomplete="off"
                                                                            placeholder="Ketik nama surah..."
                                                                            maxlength="120"
                                                                            data-surah-name
                                                                            data-subcol="surah"
                                                                        >
                                                                        <input
                                                                            type="tel"
                                                                            inputmode="numeric"
                                                                            pattern="[0-9]*"
                                                                            maxlength="3"
                                                                            autocomplete="off"
                                                                            class="cell-input w-juz-cell"
                                                                            name="nilai[{{ $sid }}][surahs][{{ $slotIdx }}][score]"
                                                                            value="{{ old("nilai.$sid.surahs.$slotIdx.score", $slot['score']) }}"
                                                                            placeholder="Nilai"
                                                                            data-numeric-score
                                                                            data-subcol="score"
                                                                        >
                                                                    </div>
                                                                @endfor
                                                            </div>
                                                            <button type="button" class="surah-add-btn" data-add-surah>+ Tambah Hafalan</button>
                                                        </details>
                                                    </td>
                                                    <td class="w-lg">
                                                        <textarea
                                                            class="cell-textarea"
                                                            name="nilai[{{ $sid }}][tahfidz_note]"
                                                            data-col="tahfidz_note"
                                                            placeholder="Catatan tahfidz..."
                                                            maxlength="1500"
                                                        >{{ old("nilai.$sid.tahfidz_note", $row['tahfidz_note']) }}</textarea>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                @if ($activePagination)
                                    <nav class="table-pagination" aria-label="Navigasi halaman santri">
                                        <span>Menampilkan {{ $activePagination['from'] }}–{{ $activePagination['to'] }} dari {{ $activePagination['total'] }} santri</span>
                                        <div class="table-page-links">
                                            @if ($activePagination['current_page'] > 1)
                                                <a class="table-page-link" href="{{ route('rapot-quran.index', array_merge($paginationQueryBase, ['page' => $activePagination['current_page'] - 1])) }}" aria-label="Halaman sebelumnya">&lsaquo;</a>
                                            @else
                                                <span class="table-page-link is-disabled" aria-disabled="true">&lsaquo;</span>
                                            @endif
                                            @foreach ($activePagination['pages'] as $pageEntry)
                                                @if ($pageEntry === '...')
                                                    <span class="assign-page-ellipsis">&hellip;</span>
                                                @elseif ($pageEntry === $activePagination['current_page'])
                                                    <span class="table-page-link is-active" aria-current="page">{{ $pageEntry }}</span>
                                                @else
                                                    <a class="table-page-link" href="{{ route('rapot-quran.index', array_merge($paginationQueryBase, ['page' => $pageEntry])) }}">{{ $pageEntry }}</a>
                                                @endif
                                            @endforeach
                                            @if ($activePagination['current_page'] < $activePagination['total_pages'])
                                                <a class="table-page-link" href="{{ route('rapot-quran.index', array_merge($paginationQueryBase, ['page' => $activePagination['current_page'] + 1])) }}" aria-label="Halaman berikutnya">&rsaquo;</a>
                                            @else
                                                <span class="table-page-link is-disabled" aria-disabled="true">&rsaquo;</span>
                                            @endif
                                        </div>
                                    </nav>
                                @endif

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
                            <form method="POST" action="{{ route('rapot-quran.juziyah.store') }}" class="teacher-body" data-autosave>
                                @csrf
                                <input type="hidden" name="tahun_ajaran" value="{{ $filters['tahun_ajaran'] }}">
                                <input type="hidden" name="semester" value="{{ $filters['semester'] }}">
                                <input type="hidden" name="guru" value="{{ $activeGroup['key'] }}">
                                <input type="hidden" name="q" value="{{ $filters['q'] }}">
                                <input type="hidden" name="mode" value="{{ $mode }}">
                                @if ($mode === 'juz_halaman')
                                    <input type="hidden" name="juz" value="{{ $selectedJuz }}">
                                @endif
                                @if ($activePagination && $activePagination['current_page'] > 1)
                                    <input type="hidden" name="page" value="{{ $activePagination['current_page'] }}">
                                @endif

                                <div class="table-scroll">
                                    <table class="input-table">
                                        <thead>
                                            <tr>
                                                <th rowspan="2">No</th>
                                                <th rowspan="2" class="sticky-col" style="text-align: left;">Santri</th>
                                                <th rowspan="2" class="w-examiner" style="text-align: left;">Penguji Tahfidz</th>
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
                                            @foreach ($activeRows as $i => $row)
                                                @php $sid = $row['student']->id; @endphp
                                                <tr>
                                                    <td style="text-align: center;" class="muted">{{ ($activePagination['offset'] ?? 0) + $i + 1 }}</td>
                                                    <td class="col-student sticky-col">
                                                        <strong>{{ $row['student']->name }}</strong>
                                                        <div class="muted">
                                                            {{ $row['student']->nis ? 'NIS ' . $row['student']->nis : '' }}
                                                            {{ $row['kuttab_label'] !== '-' ? ' · ' . $row['kuttab_label'] : '' }}
                                                        </div>
                                                        <div class="row-links">
                                                            <a
                                                                href="{{ route('rapot-quran.lampiran', ['student' => $sid, 'tahun_ajaran' => $filters['tahun_ajaran'], 'semester' => $filters['semester'], 'juz' => $activeJuzNumber]) }}"
                                                                target="_blank"
                                                                class="row-link" data-print-date
                                                            >Lampiran Juz {{ $activeJuzNumber }}</a>
                                                            <a
                                                                href="{{ route('rapot-quran.cetak', ['student' => $sid, 'tahun_ajaran' => $filters['tahun_ajaran'], 'semester' => $filters['semester']]) }}"
                                                                target="_blank"
                                                                class="row-link" data-print-date
                                                            >Rapot</a>
                                                            <a
                                                                href="{{ route('rapot-quran.cetak', ['student' => $sid, 'tahun_ajaran' => $filters['tahun_ajaran'], 'semester' => $filters['semester'], 'jenis' => 'lengkap']) }}"
                                                                target="_blank"
                                                                class="row-link" data-print-date
                                                            >Lengkap</a>
                                                        </div>
                                                    </td>
                                                    @php
                                                        $defaultExaminerId = $row['teacher_id'] ?? null;
                                                        $defaultExaminerLabel = ! empty($row['teacher_name'])
                                                            ? "Guru Qur'an ({$row['teacher_name']})"
                                                            : '— Pilih Penguji —';
                                                        $savedExaminerId = $row['juziyah_examiner_id'] ?? null;
                                                        if ($savedExaminerId !== null && $defaultExaminerId !== null && (int) $savedExaminerId === (int) $defaultExaminerId) {
                                                            $savedExaminerId = null;
                                                        }
                                                        $selectedExaminerId = (string) old("juziyah_examiners.$sid", $savedExaminerId ?? '');
                                                    @endphp
                                                    <td class="w-examiner">
                                                        <select
                                                            class="cell-select"
                                                            name="juziyah_examiners[{{ $sid }}]"
                                                            data-col="juz-examiner"
                                                            aria-label="Penguji Tahfidz {{ $row['student']->name }} — Juz {{ $activeJuzNumber }}"
                                                        >
                                                            <option value="" @selected($selectedExaminerId === '')>{{ $defaultExaminerLabel }}</option>
                                                            @foreach ($examinerOptions as $examiner)
                                                                @if ($defaultExaminerId === null || (int) $examiner->id !== (int) $defaultExaminerId)
                                                                    <option value="{{ $examiner->id }}" @selected($selectedExaminerId === (string) $examiner->id)>{{ $examiner->name }}</option>
                                                                @endif
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    @foreach ($juziyahItems as $itemIdx => $itemLabel)
                                                        <td style="text-align: center;">
                                                            <input
                                                                type="tel"
                                                                inputmode="numeric"
                                                                pattern="[0-9]*"
                                                                maxlength="3"
                                                                autocomplete="off"
                                                                class="cell-input w-juz-cell"
                                                                name="juziyah[{{ $sid }}][{{ $itemIdx }}]"
                                                                data-col="juz-{{ $itemIdx }}"
                                                                data-numeric-score
                                                                value="{{ old("juziyah.$sid.$itemIdx", $row['juziyah_scores'][$itemLabel] ?? '') }}"
                                                                aria-label="{{ $row['student']->name }} — {{ $itemLabel }}"
                                                            >
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                @if ($activePagination)
                                    <nav class="table-pagination" aria-label="Navigasi halaman santri">
                                        <span>Menampilkan {{ $activePagination['from'] }}–{{ $activePagination['to'] }} dari {{ $activePagination['total'] }} santri</span>
                                        <div class="table-page-links">
                                            @if ($activePagination['current_page'] > 1)
                                                <a class="table-page-link" href="{{ route('rapot-quran.index', array_merge($paginationQueryBase, ['page' => $activePagination['current_page'] - 1])) }}" aria-label="Halaman sebelumnya">&lsaquo;</a>
                                            @else
                                                <span class="table-page-link is-disabled" aria-disabled="true">&lsaquo;</span>
                                            @endif
                                            @foreach ($activePagination['pages'] as $pageEntry)
                                                @if ($pageEntry === '...')
                                                    <span class="assign-page-ellipsis">&hellip;</span>
                                                @elseif ($pageEntry === $activePagination['current_page'])
                                                    <span class="table-page-link is-active" aria-current="page">{{ $pageEntry }}</span>
                                                @else
                                                    <a class="table-page-link" href="{{ route('rapot-quran.index', array_merge($paginationQueryBase, ['page' => $pageEntry])) }}">{{ $pageEntry }}</a>
                                                @endif
                                            @endforeach
                                            @if ($activePagination['current_page'] < $activePagination['total_pages'])
                                                <a class="table-page-link" href="{{ route('rapot-quran.index', array_merge($paginationQueryBase, ['page' => $activePagination['current_page'] + 1])) }}" aria-label="Halaman berikutnya">&rsaquo;</a>
                                            @else
                                                <span class="table-page-link is-disabled" aria-disabled="true">&rsaquo;</span>
                                            @endif
                                        </div>
                                    </nav>
                                @endif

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

    <datalist id="quran-surahs">
        @foreach ($surahSuggestions as $surahName)
            <option value="{{ $surahName }}"></option>
        @endforeach
    </datalist>

    @if ($canManageAssignments && $assignmentData)
        @php
            $shouldOpenModal = $openAssignmentModal || collect($errors->keys())->contains(
                fn (string $key): bool => in_array($key, ['teacher_id', 'halaqah_name', 'campus_id', 'student_ids', 'assignments'], true)
                    || str_starts_with($key, 'assignments.')
            );
        @endphp
        <div
            id="assign-modal"
            class="assign-modal {{ $shouldOpenModal ? 'is-open' : '' }}"
            role="dialog"
            aria-modal="true"
            aria-labelledby="assign-modal-title"
            data-initial-teacher="{{ $initialManageTeacherId }}"
            data-remove-url-template="{{ route('rapot-quran.assignments.remove', ['teacher' => '__TEACHER_ID__']) }}"
        >
            <div class="assign-modal-card">
                <div class="assign-modal-head">
                    <div>
                        <h2 id="assign-modal-title">Atur Guru Qur'an &amp; Santri</h2>
                        <p>Tentukan Guru Qur'an beserta santri binaannya untuk Tahun Ajaran <strong>{{ $filters['tahun_ajaran'] }}</strong> · Semester {{ $filters['semester'] === 1 ? 'Ganjil' : 'Genap' }}.</p>
                    </div>
                    <button type="button" class="assign-close-btn" data-close-assign-modal aria-label="Tutup">&times;</button>
                </div>

                @if ($shouldOpenModal && (session('status') || $errors->any()))
                    <div class="assign-modal-alert">
                        @if (session('status'))
                            <div class="alert alert-success">{{ session('status') }}</div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <div class="assign-modal-body">
                    <div class="assign-left">
                        <div class="assign-add-box">
                            <label for="assign-add-teacher-select">Tambah Guru Qur'an</label>
                            <div class="assign-add-row">
                                <select id="assign-add-teacher-select"></select>
                                <button type="button" id="assign-add-teacher-btn" class="btn btn-primary btn-xs">+ Tambah</button>
                            </div>
                        </div>

                        <div id="assign-teacher-list" class="assign-teacher-list" role="listbox" aria-label="Daftar Guru Qur'an"></div>

                        <div class="assign-left-foot">
                            <span id="assign-unassigned-count">Belum punya guru: 0 santri</span>
                            <button type="button" id="assign-filter-unassigned-shortcut" class="assign-unassigned-link">Lihat</button>
                        </div>
                    </div>

                    <div class="assign-right">
                        <div id="assign-right-empty" class="assign-right-empty">
                            <div>
                                <strong>Pilih atau tambahkan Guru Qur'an di sebelah kiri</strong>
                                <p class="muted" style="margin-top: 6px;">Setelah memilih guru, centang santri yang menjadi binaannya lalu klik Simpan.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('rapot-quran.assignments.sync') }}" id="assign-sync-form" class="assign-form" hidden>
                            @csrf
                            <input type="hidden" name="tahun_ajaran" value="{{ $filters['tahun_ajaran'] }}">
                            <input type="hidden" name="semester" value="{{ $filters['semester'] }}">
                            <input type="hidden" name="mode" value="{{ $mode }}">
                            @if ($mode === 'juz_halaman')
                                <input type="hidden" name="juz" value="{{ $selectedJuz }}">
                            @endif
                            <input type="hidden" name="q" value="{{ $filters['q'] }}">
                            <input type="hidden" name="active_teacher_id" id="assign-active-teacher-id" value="">
                            <input type="hidden" name="assignments_json" id="assign-payload-json" value="[]">

                            <div class="assign-teacher-meta">
                                <div class="assign-meta-fields">
                                    <div class="assign-meta-title">
                                        <h3 id="assign-selected-teacher-name">Guru Qur'an</h3>
                                        <div id="assign-selected-teacher-sub" class="muted"></div>
                                    </div>
                                    <div class="assign-meta-field">
                                        <label for="assign-halaqah-name">Nama Halaqah (opsional)</label>
                                        <input type="text" id="assign-halaqah-name" maxlength="255" placeholder="mis. Halaqah Abu Bakar">
                                    </div>
                                    @if (count($assignmentData['campuses']) > 1)
                                        <div class="assign-meta-field" id="assign-campus-wrap" style="min-width: 155px;">
                                            <label for="assign-campus-id">Kampus</label>
                                            <select id="assign-campus-id">
                                                @foreach ($assignmentData['campuses'] as $campusItem)
                                                    <option value="{{ $campusItem['id'] }}">{{ $campusItem['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                </div>
                                <button type="button" id="assign-remove-teacher-btn" class="btn btn-danger-outline btn-xs" hidden>
                                    Hapus Guru
                                </button>
                            </div>

                            <div class="assign-toolbar">
                                <div class="assign-toolbar-top">
                                    <input type="search" id="assign-student-search" class="assign-search" placeholder="Cari nama atau NIS santri...">
                                    <select id="assign-rombel-filter" class="assign-rombel-select" aria-label="Filter Rombel">
                                        <option value="">Semua Rombel / Kelas</option>
                                        @foreach ($assignmentData['rombels'] as $rombelLabel)
                                            <option value="{{ $rombelLabel }}">{{ $rombelLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="assign-toolbar-bottom">
                                    <div class="assign-filter-pills" role="group" aria-label="Filter status santri">
                                        <button type="button" class="assign-filter-pill is-active" data-assign-filter="all">Semua</button>
                                        <button type="button" class="assign-filter-pill" data-assign-filter="selected">Dipilih (<span id="assign-count-selected-pill">0</span>)</button>
                                        <button type="button" class="assign-filter-pill" data-assign-filter="unassigned">Belum Ada Guru (<span id="assign-count-unassigned-pill">0</span>)</button>
                                    </div>
                                    <div class="assign-bulk-actions">
                                        <button type="button" id="assign-check-visible" class="assign-bulk-btn">Pilih Tampil</button>
                                        <button type="button" id="assign-uncheck-visible" class="assign-bulk-btn">Batal Pilih Tampil</button>
                                    </div>
                                </div>
                            </div>

                            <div id="assign-student-list" class="assign-student-list"></div>

                            <div id="assign-pagination" class="assign-pagination" hidden>
                                <span id="assign-page-info"></span>
                                <div id="assign-page-controls" class="assign-page-controls" role="navigation" aria-label="Halaman daftar santri"></div>
                            </div>
                        </form>

                        <form method="POST" id="assign-remove-form" hidden>
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="tahun_ajaran" value="{{ $filters['tahun_ajaran'] }}">
                            <input type="hidden" name="semester" value="{{ $filters['semester'] }}">
                            <input type="hidden" name="mode" value="{{ $mode }}">
                            @if ($mode === 'juz_halaman')
                                <input type="hidden" name="juz" value="{{ $selectedJuz }}">
                            @endif
                            <input type="hidden" name="q" value="{{ $filters['q'] }}">
                            <input type="hidden" name="keep_open" value="1">
                        </form>
                    </div>
                </div>

                <div class="assign-modal-foot">
                    <div class="assign-foot-summary">
                        <span id="assign-selected-summary">Belum ada Guru Qur'an</span>
                        <small id="assign-move-summary" hidden></small>
                    </div>
                    <div class="assign-foot-actions">
                        <button type="submit" form="assign-sync-form" id="assign-save-btn" class="btn btn-primary btn-sm" disabled>Simpan</button>
                    </div>
                </div>
            </div>
        </div>

        <script type="application/json" id="assign-modal-data">@json($assignmentData)</script>
    @endif

    <div id="print-date-dialog" class="assign-modal" role="dialog" aria-modal="true" aria-labelledby="print-date-dialog-title">
        <div class="assign-modal-card" style="max-width: 380px;">
            <div class="assign-modal-head">
                <div>
                    <h2 id="print-date-dialog-title" style="font-size: 16px;">Tanggal di Kop Rapot</h2>
                    <p>Pilih tanggal yang akan tampil di PDF, lalu cetak.</p>
                </div>
                <button type="button" class="assign-close-btn" data-close-print-date-dialog aria-label="Tutup">&times;</button>
            </div>
            <form id="print-date-form" style="padding: 16px 22px; display: grid; gap: 14px;">
                <label style="font-size: 13px; font-weight: 600;">
                    Tanggal Cetak
                    <input type="date" id="print-date-input" name="tanggal" style="margin-top: 6px; width: 100%; padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px; font: inherit;"> </label>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline btn-sm" data-close-print-date-dialog>Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Cetak PDF</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (() => {
            const form = document.querySelector('form[data-autosave]');
            const statusEl = document.getElementById('autosave-status');
            if (!form || !statusEl) return;

            let timer = null;
            let inFlight = false;
            let pending = false;

            const setStatus = (text, cls) => {
                statusEl.textContent = text;
                statusEl.className = 'save-status' + (cls ? ' ' + cls : '');
            };

            const predikatFor = (val) => {
                if (val === '' || val === null) return '';
                const n = Number(val);
                if (Number.isNaN(n) || n < 0 || n > 100) return '';
                if (n >= 90) return 'Mumtaz';
                if (n >= 80) return 'Jayyid Jiddan';
                if (n >= 70) return 'Jayyid';
                if (n >= 60) return 'Maqbul';
                return 'Rasib';
            };

            const nowTime = () => new Date().toLocaleTimeString('id-ID', {
                hour: '2-digit', minute: '2-digit', second: '2-digit',
            });

            const performSave = async () => {
                if (inFlight) {
                    pending = true;
                    return;
                }
                inFlight = true;
                pending = false;
                setStatus('Menyimpan...', 'is-saving');

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(form),
                    });

                    const data = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
                        setStatus(firstErr || data?.message || 'Gagal menyimpan', 'is-error');
                    } else {
                        setStatus('Tersimpan · ' + nowTime(), 'is-saved');
                    }
                } catch {
                    setStatus('Koneksi terputus, klik Simpan manual', 'is-error');
                } finally {
                    inFlight = false;
                    if (pending) {
                        performSave();
                    }
                }
            };

            const scheduleSave = (delay) => {
                clearTimeout(timer);
                setStatus('Perubahan belum tersimpan...', 'is-saving');
                timer = setTimeout(() => {
                    timer = null;
                    performSave();
                }, delay);
            };

                const updateSurahSummary = (box) => {
                    const summary = box?.querySelector('[data-surah-summary]');
                    if (!box || !summary) return;
                    const inputs = Array.from(box.querySelectorAll('[data-surah-name]'));
                    const filled = inputs.filter((i) => i.value.trim() !== '').length;
                    summary.textContent = `Isi Surah (${filled}/${inputs.length})`;
                };

                form.addEventListener('click', (e) => {
                    const addBtn = e.target.closest('[data-add-surah]');
                    if (!addBtn) return;

                    const box = addBtn.closest('[data-surah-box]');
                    const list = box?.querySelector('[data-surah-list]');
                    const sid = box?.dataset.studentId;
                    if (!box || !list || !sid) return;

                    const nextIdx = list.querySelectorAll('.surah-row').length;

                    const row = document.createElement('div');
                    row.className = 'surah-row';

                    const num = document.createElement('small');
                    num.textContent = String(nextIdx + 1);

                    const nameInput = document.createElement('input');
                    nameInput.type = 'text';
                    nameInput.className = 'cell-input';
                    nameInput.name = `nilai[${sid}][surahs][${nextIdx}][surah]`;
                    nameInput.setAttribute('list', 'quran-surahs');
                    nameInput.autocomplete = 'off';
                    nameInput.placeholder = 'Ketik nama surah...';
                    nameInput.maxLength = 120;
                    nameInput.setAttribute('data-surah-name', '');
                    nameInput.setAttribute('data-subcol', 'surah');

                    const scoreInput = document.createElement('input');
                    scoreInput.type = 'tel';
                    scoreInput.inputMode = 'numeric';
                    scoreInput.pattern = '[0-9]*';
                    scoreInput.maxLength = 3;
                    scoreInput.autocomplete = 'off';
                    scoreInput.className = 'cell-input w-juz-cell';
                    scoreInput.name = `nilai[${sid}][surahs][${nextIdx}][score]`;
                    scoreInput.placeholder = 'Nilai';
                    scoreInput.setAttribute('data-numeric-score', '');
                    scoreInput.setAttribute('data-subcol', 'score');

                    row.appendChild(num);
                    row.appendChild(nameInput);
                    row.appendChild(scoreInput);
                    list.appendChild(row);

                    updateSurahSummary(box);
                    nameInput.focus();
                });

                form.addEventListener('input', (e) => {
                    const el = e.target;
                    if (el.hasAttribute('data-numeric-score')) {
                        const digits = el.value.replace(/\D/g, '');
                        if (el.value !== digits) el.value = digits;
                    }
                    if (el.dataset.predikatTarget) {
                        const out = document.getElementById(el.dataset.predikatTarget);
                        if (out) out.textContent = predikatFor(el.value);
                    }
                    if (el.hasAttribute('data-surah-name')) {
                        updateSurahSummary(el.closest('[data-surah-box]'));
                    }
                    scheduleSave(700);
                });

            form.addEventListener('change', (e) => {
                if (e.target.tagName === 'SELECT') {
                    scheduleSave(150);
                }
            });

            // Navigasi keyboard ala spreadsheet (Panah Kanan/Kiri/Atas/Bawah + Enter/Shift+Enter)
            const focusEdge = (el, pos) => {
                el.focus();
                if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                    try {
                        const p = pos === 'end' ? el.value.length : 0;
                        el.setSelectionRange(p, p);
                    } catch {}
                }
            };

            const focusSelect = (el) => {
                el.focus();
                if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                    try { el.select(); } catch {}
                }
            };

            form.addEventListener('keydown', (e) => {
                const el = e.target;
                const isSubGrid = el.hasAttribute('data-subcol');
                const isMainCell = el.hasAttribute('data-col');
                if (!isSubGrid && !isMainCell) return;

                const isSelect = el.tagName === 'SELECT';
                const isTextarea = el.tagName === 'TEXTAREA';
                const hasList = el.hasAttribute('list');

                const atLeft = isSelect || (el.selectionStart === el.selectionEnd && el.selectionStart === 0);
                const atRight = isSelect || (el.selectionStart === el.selectionEnd && el.selectionStart === el.value.length);

                const rowSelector = isSubGrid ? '.surah-row' : 'tbody tr';
                const cellSelector = isSubGrid ? '[data-subcol]' : '[data-col]';
                const colAttr = isSubGrid ? 'data-subcol' : 'data-col';
                const currentRow = el.closest(rowSelector);
                if (!currentRow) return;

                if (e.key === 'ArrowRight' && atRight) {
                    const cells = Array.from(currentRow.querySelectorAll(cellSelector));
                    const idx = cells.indexOf(el);
                    if (idx !== -1 && idx < cells.length - 1) {
                        e.preventDefault();
                        focusEdge(cells[idx + 1], 'start');
                    }
                    return;
                }

                if (e.key === 'ArrowLeft' && atLeft) {
                    const cells = Array.from(currentRow.querySelectorAll(cellSelector));
                    const idx = cells.indexOf(el);
                    if (idx > 0) {
                        e.preventDefault();
                        focusEdge(cells[idx - 1], 'end');
                    }
                    return;
                }

                const isUp = (e.key === 'ArrowUp' && !isSelect && !hasList) || (e.key === 'Enter' && e.shiftKey && !isTextarea);
                const isDown = (e.key === 'ArrowDown' && !isSelect && !hasList) || (e.key === 'Enter' && !e.shiftKey && !isTextarea);

                if (isUp || isDown) {
                    if (isTextarea) {
                        const val = el.value;
                        const onFirstLine = val.lastIndexOf('\n', Math.max(0, el.selectionStart - 1)) === -1;
                        const onLastLine = val.indexOf('\n', el.selectionEnd) === -1;
                        if ((isUp && !onFirstLine) || (isDown && !onLastLine)) return;
                    }

                    const scope = isSubGrid ? currentRow.parentElement : form.querySelector('tbody');
                    const rows = Array.from(scope.querySelectorAll(rowSelector));
                    const rowIdx = rows.indexOf(currentRow);
                    const targetRow = rows[isUp ? rowIdx - 1 : rowIdx + 1];

                    if (targetRow) {
                        const colKey = el.getAttribute(colAttr);
                        const target = targetRow.querySelector(`[${colAttr}="${colKey}"]`);
                        if (target) {
                            e.preventDefault();
                            focusSelect(target);
                        }
                    } else if (e.key === 'Enter') {
                        // Hindari submit penuh halaman saat menekan Enter di baris terakhir.
                        e.preventDefault();
                    }
                }
            });

            // Tutup dropdown menu cetak bila klik di luar.
            document.addEventListener('click', (e) => {
                document.querySelectorAll('details[data-print-menu][open]').forEach((menu) => {
                    if (!menu.contains(e.target)) menu.removeAttribute('open');
                });
            });

            window.addEventListener('beforeunload', (e) => {
                if (timer !== null || inFlight || pending) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        })();

        (() => {
            const modal = document.getElementById('assign-modal');
            const dataEl = document.getElementById('assign-modal-data');
            if (!modal || !dataEl) return;

            let data;
            try {
                data = JSON.parse(dataEl.textContent || '{}');
            } catch {
                return;
            }

            const allTeachers = Array.isArray(data.all_teachers) ? data.all_teachers : [];
            const allStudents = (Array.isArray(data.students) ? data.students : []).map((s) => ({
                ...s,
                _id: Number(s.id),
                _hay: `${s.name || ''} ${s.nis || ''} ${s.kuttab || ''}`.toLowerCase(),
            }));
            const defaultCampusId = data.default_campus_id ?? '';
            const removeUrlTemplate = modal.dataset.removeUrlTemplate || '';
            const PAGE_SIZE = 25;

            const snapshotTeacher = (item) => ({
                halaqah_name: String(item.halaqah_name || '').trim(),
                campus_id: String(item.campus_id ?? ''),
                student_ids: [...item.student_ids].sort((a, b) => a - b).join(','),
            });

            const teacherMap = new Map(allTeachers.map((t) => [Number(t.id), t]));
            const studentOwnerMap = new Map();
            const configured = (Array.isArray(data.configured_teachers) ? data.configured_teachers : []).map((item) => {
                const entry = {
                    teacher_id: Number(item.teacher_id),
                    teacher_name: String(item.teacher_name || ''),
                    halaqah_name: String(item.halaqah_name || ''),
                    campus_id: item.campus_id ?? defaultCampusId,
                    student_ids: new Set((item.student_ids || []).map(Number)),
                    is_saved: Boolean(item.is_saved),
                    initial: null,
                };
                entry.initial = entry.is_saved ? snapshotTeacher(entry) : null;
                entry.student_ids.forEach((sid) => studentOwnerMap.set(sid, entry));
                return entry;
            });

            let activeTeacherId = null;
            let statusFilter = 'all';
            let currentPage = 1;

            const addSelect = document.getElementById('assign-add-teacher-select');
            const addBtn = document.getElementById('assign-add-teacher-btn');
            const teacherListEl = document.getElementById('assign-teacher-list');
            const unassignedCountEl = document.getElementById('assign-unassigned-count');
            const unassignedShortcutBtn = document.getElementById('assign-filter-unassigned-shortcut');

            const rightEmptyEl = document.getElementById('assign-right-empty');
            const syncForm = document.getElementById('assign-sync-form');
            const removeForm = document.getElementById('assign-remove-form');
            const activeTeacherIdInput = document.getElementById('assign-active-teacher-id');
            const payloadJsonInput = document.getElementById('assign-payload-json');
            const selectedTeacherNameEl = document.getElementById('assign-selected-teacher-name');
            const selectedTeacherSubEl = document.getElementById('assign-selected-teacher-sub');
            const halaqahInput = document.getElementById('assign-halaqah-name');
            const campusWrap = document.getElementById('assign-campus-wrap');
            const campusSelect = document.getElementById('assign-campus-id');
            const removeBtn = document.getElementById('assign-remove-teacher-btn');

            const searchInput = document.getElementById('assign-student-search');
            const rombelSelect = document.getElementById('assign-rombel-filter');
            const filterPillBtns = Array.from(modal.querySelectorAll('[data-assign-filter]'));
            const selectedPillCountEl = document.getElementById('assign-count-selected-pill');
            const unassignedPillCountEl = document.getElementById('assign-count-unassigned-pill');
            const checkVisibleBtn = document.getElementById('assign-check-visible');
            const uncheckVisibleBtn = document.getElementById('assign-uncheck-visible');
            const studentListEl = document.getElementById('assign-student-list');
            const paginationEl = document.getElementById('assign-pagination');
            const pageInfoEl = document.getElementById('assign-page-info');
            const pageControlsEl = document.getElementById('assign-page-controls');
            const selectedSummaryEl = document.getElementById('assign-selected-summary');
            const moveSummaryEl = document.getElementById('assign-move-summary');
            const saveBtn = document.getElementById('assign-save-btn');

            const getActiveTeacher = () => configured.find((t) => t.teacher_id === activeTeacherId) || null;

            const isTeacherDirty = (item) => {
                if (!item.is_saved || !item.initial) return true;
                const cur = snapshotTeacher(item);
                return cur.halaqah_name !== item.initial.halaqah_name
                    || cur.campus_id !== item.initial.campus_id
                    || cur.student_ids !== item.initial.student_ids;
            };

            const getDraftOwner = (sid) => studentOwnerMap.get(sid) || null;

            const assignStudentToTeacher = (sid, targetTeacher) => {
                const prevOwner = studentOwnerMap.get(sid);
                if (prevOwner && prevOwner.teacher_id !== targetTeacher.teacher_id) {
                    prevOwner.student_ids.delete(sid);
                }
                targetTeacher.student_ids.add(sid);
                studentOwnerMap.set(sid, targetTeacher);
            };

            const unassignStudentFromTeacher = (sid, teacher) => {
                teacher.student_ids.delete(sid);
                if (studentOwnerMap.get(sid) === teacher) {
                    studentOwnerMap.delete(sid);
                }
            };

            const saveCurrentMetaDraft = () => {
                const current = getActiveTeacher();
                if (!current) return;
                if (halaqahInput) current.halaqah_name = halaqahInput.value;
                if (campusSelect) current.campus_id = campusSelect.value;
            };

            const countUnassigned = () => allStudents.filter((s) => !studentOwnerMap.has(s._id)).length;

            const renderAddSelect = () => {
                const usedIds = new Set(configured.map((t) => t.teacher_id));
                const available = allTeachers.filter((t) => !usedIds.has(Number(t.id)));

                addSelect.innerHTML = '';
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = available.length > 0
                    ? '-- Pilih guru untuk ditambahkan --'
                    : 'Semua guru sudah ada di daftar';
                addSelect.appendChild(placeholder);

                available.forEach((t) => {
                    const opt = document.createElement('option');
                    opt.value = String(t.id);
                    opt.textContent = t.name;
                    addSelect.appendChild(opt);
                });

                addSelect.disabled = available.length === 0;
                addBtn.disabled = available.length === 0;
            };

            const renderTeacherList = () => {
                teacherListEl.innerHTML = '';

                if (configured.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'muted';
                    empty.style.padding = '16px 10px';
                    empty.style.textAlign = 'center';
                    empty.textContent = "Belum ada Guru Qur'an pada tahun ajaran ini. Tambahkan guru di atas.";
                    teacherListEl.appendChild(empty);
                } else {
                    const sorted = [...configured].sort((a, b) => a.teacher_name.localeCompare(b.teacher_name, 'id'));
                    sorted.forEach((item) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'assign-teacher-btn' + (item.teacher_id === activeTeacherId ? ' is-active' : '');
                        btn.setAttribute('role', 'option');
                        btn.setAttribute('aria-selected', item.teacher_id === activeTeacherId ? 'true' : 'false');

                        const leftSpan = document.createElement('span');
                        leftSpan.textContent = item.teacher_name;
                        if (!item.is_saved) {
                            const tag = document.createElement('span');
                            tag.className = 'assign-tag-new';
                            tag.textContent = 'Baru';
                            leftSpan.appendChild(tag);
                        } else if (isTeacherDirty(item)) {
                            const tag = document.createElement('span');
                            tag.className = 'assign-tag-new';
                            tag.textContent = 'Diubah';
                            leftSpan.appendChild(tag);
                        }

                        const countSpan = document.createElement('span');
                        countSpan.className = 'nav-count';
                        countSpan.textContent = String(item.student_ids.size);

                        btn.appendChild(leftSpan);
                        btn.appendChild(countSpan);
                        btn.addEventListener('click', () => selectTeacher(item.teacher_id));
                        teacherListEl.appendChild(btn);
                    });
                }

                const unassigned = countUnassigned();
                unassignedCountEl.textContent = `Belum punya guru: ${unassigned} santri`;
                unassignedPillCountEl.textContent = String(unassigned);
                unassignedShortcutBtn.hidden = unassigned === 0 || activeTeacherId === null;
            };

            const getFilteredStudents = () => {
                const active = getActiveTeacher();
                if (!active) return [];

                const q = (searchInput.value || '').trim().toLowerCase();
                const rombel = rombelSelect.value || '';

                return allStudents.filter((s) => {
                    const sid = s._id;
                    const isChecked = active.student_ids.has(sid);
                    if (statusFilter === 'selected' && !isChecked) return false;
                    if (statusFilter === 'unassigned' && studentOwnerMap.has(sid)) return false;
                    if (rombel !== '' && s.kuttab !== rombel) return false;
                    if (q !== '' && !s._hay.includes(q)) return false;
                    return true;
                });
            };

            const isPaginationEnabled = () => (rombelSelect.value || '') === '';

            const buildPageNumbers = (current, total) => {
                if (total <= 7) {
                    return Array.from({ length: total }, (_, idx) => idx + 1);
                }

                const set = new Set([1, total, current - 1, current, current + 1]);
                if (current <= 3) {
                    set.add(2);
                    set.add(3);
                    set.add(4);
                }
                if (current >= total - 2) {
                    set.add(total - 3);
                    set.add(total - 2);
                    set.add(total - 1);
                }

                const sorted = [...set].filter((p) => p >= 1 && p <= total).sort((a, b) => a - b);
                const result = [];
                sorted.forEach((p, idx) => {
                    if (idx > 0 && p - sorted[idx - 1] > 1) {
                        result.push('...');
                    }
                    result.push(p);
                });
                return result;
            };

            const getVisibleSlice = (filtered) => {
                if (!isPaginationEnabled()) {
                    return {
                        items: filtered,
                        startIdx: 0,
                        endIdx: filtered.length,
                        totalPages: 1,
                        paginated: false,
                    };
                }

                const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
                if (currentPage > totalPages) currentPage = totalPages;
                if (currentPage < 1) currentPage = 1;

                const startIdx = (currentPage - 1) * PAGE_SIZE;
                const endIdx = Math.min(startIdx + PAGE_SIZE, filtered.length);

                return {
                    items: filtered.slice(startIdx, endIdx),
                    startIdx,
                    endIdx,
                    totalPages,
                    paginated: totalPages > 1,
                };
            };

            const renderPagination = (totalCount, slice) => {
                if (!paginationEl || !pageInfoEl || !pageControlsEl) return;

                if (!slice.paginated) {
                    paginationEl.hidden = true;
                    pageInfoEl.textContent = '';
                    pageControlsEl.innerHTML = '';
                    return;
                }

                paginationEl.hidden = false;
                pageInfoEl.textContent = `Menampilkan ${slice.startIdx + 1}–${slice.endIdx} dari ${totalCount} santri`;
                pageControlsEl.innerHTML = '';

                const goToPage = (page) => {
                    currentPage = page;
                    renderStudentList();
                    studentListEl.scrollTop = 0;
                };

                const prevBtn = document.createElement('button');
                prevBtn.type = 'button';
                prevBtn.className = 'assign-page-btn';
                prevBtn.textContent = '‹';
                prevBtn.title = 'Halaman sebelumnya';
                prevBtn.disabled = currentPage <= 1;
                prevBtn.addEventListener('click', () => goToPage(currentPage - 1));
                pageControlsEl.appendChild(prevBtn);

                buildPageNumbers(currentPage, slice.totalPages).forEach((entry) => {
                    if (entry === '...') {
                        const ell = document.createElement('span');
                        ell.className = 'assign-page-ellipsis';
                        ell.textContent = '…';
                        pageControlsEl.appendChild(ell);
                        return;
                    }

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'assign-page-btn' + (entry === currentPage ? ' is-active' : '');
                    btn.textContent = String(entry);
                    if (entry === currentPage) {
                        btn.setAttribute('aria-current', 'page');
                    } else {
                        btn.addEventListener('click', () => goToPage(entry));
                    }
                    pageControlsEl.appendChild(btn);
                });

                const nextBtn = document.createElement('button');
                nextBtn.type = 'button';
                nextBtn.className = 'assign-page-btn';
                nextBtn.textContent = '›';
                nextBtn.title = 'Halaman berikutnya';
                nextBtn.disabled = currentPage >= slice.totalPages;
                nextBtn.addEventListener('click', () => goToPage(currentPage + 1));
                pageControlsEl.appendChild(nextBtn);
            };

            const updateSummary = () => {
                const active = getActiveTeacher();
                const totalTeachers = configured.length;
                const totalAssigned = configured.reduce((sum, t) => sum + t.student_ids.size, 0);
                const dirtyCount = configured.filter((t) => isTeacherDirty(t)).length;

                if (saveBtn) {
                    saveBtn.disabled = totalTeachers === 0;
                }

                if (active) {
                    selectedPillCountEl.textContent = String(active.student_ids.size);
                    selectedSummaryEl.textContent = `${active.teacher_name}: ${active.student_ids.size} santri · Total ${totalTeachers} guru (${totalAssigned} santri)`;
                } else {
                    selectedPillCountEl.textContent = '0';
                    selectedSummaryEl.textContent = totalTeachers > 0
                        ? `Total ${totalTeachers} guru (${totalAssigned} santri)`
                        : "Belum ada Guru Qur'an ditambahkan";
                }

                let movedCount = 0;
                allStudents.forEach((s) => {
                    const owner = getDraftOwner(Number(s.id));
                    if (owner && s.teacher_id !== null && Number(s.teacher_id) !== owner.teacher_id) {
                        movedCount++;
                    }
                });

                if (dirtyCount > 0 && movedCount > 0) {
                    moveSummaryEl.textContent = `${dirtyCount} guru berubah (${movedCount} santri dipindahkan) — klik Simpan untuk menyimpan semua guru.`;
                    moveSummaryEl.hidden = false;
                } else if (dirtyCount > 0) {
                    moveSummaryEl.textContent = `${dirtyCount} guru memiliki perubahan — klik Simpan untuk menyimpan semua guru.`;
                    moveSummaryEl.hidden = false;
                } else if (movedCount > 0) {
                    moveSummaryEl.textContent = `${movedCount} santri akan dipindahkan dari guru lain saat disimpan.`;
                    moveSummaryEl.hidden = false;
                } else {
                    moveSummaryEl.hidden = true;
                }
            };

            const renderStudentList = () => {
                const active = getActiveTeacher();
                if (!active) {
                    if (paginationEl) paginationEl.hidden = true;
                    updateSummary();
                    return;
                }

                const filtered = getFilteredStudents();
                const slice = getVisibleSlice(filtered);
                studentListEl.innerHTML = '';

                if (allStudents.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'muted';
                    empty.style.padding = '28px 12px';
                    empty.style.textAlign = 'center';
                    empty.textContent = 'Belum ada data santri aktif.';
                    studentListEl.appendChild(empty);
                    renderPagination(0, slice);
                    updateSummary();
                    return;
                }

                if (filtered.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'muted';
                    empty.style.padding = '28px 12px';
                    empty.style.textAlign = 'center';
                    empty.textContent = 'Tidak ada santri yang sesuai filter pencarian.';
                    studentListEl.appendChild(empty);
                    renderPagination(0, slice);
                    updateSummary();
                    return;
                }

                const frag = document.createDocumentFragment();
                slice.items.forEach((s) => {
                    const sid = s._id;
                    const isChecked = active.student_ids.has(sid);
                    const draftOwner = getDraftOwner(sid);
                    const isFromOtherDraft = draftOwner !== null && draftOwner.teacher_id !== active.teacher_id;
                    const isMovedFromSavedOther = isChecked && s.teacher_id !== null && Number(s.teacher_id) !== active.teacher_id;

                    const row = document.createElement('label');
                    row.className = 'assign-student-row' + (isChecked ? ' is-checked' : '');

                    const main = document.createElement('div');
                    main.className = 'assign-student-main';

                    const cb = document.createElement('input');
                    cb.type = 'checkbox';
                    cb.checked = isChecked;
                    cb.value = String(sid);
                    cb.addEventListener('change', () => {
                        if (cb.checked) {
                            assignStudentToTeacher(sid, active);
                        } else {
                            unassignStudentFromTeacher(sid, active);
                        }
                        renderTeacherList();
                        renderStudentList();
                    });

                    const info = document.createElement('div');
                    const nameEl = document.createElement('div');
                    nameEl.className = 'assign-student-name';
                    nameEl.textContent = s.name;

                    const subEl = document.createElement('div');
                    subEl.className = 'assign-student-sub';
                    const subParts = [];
                    if (s.nis) subParts.push(`NIS ${s.nis}`);
                    if (s.kuttab && s.kuttab !== '-') subParts.push(s.kuttab);
                    subEl.textContent = subParts.join(' · ') || 'Santri';

                    info.appendChild(nameEl);
                    info.appendChild(subEl);
                    main.appendChild(cb);
                    main.appendChild(info);

                    const pill = document.createElement('span');
                    if (isMovedFromSavedOther) {
                        pill.className = 'assign-pill assign-pill-move';
                        pill.textContent = `Pindah dari ${s.teacher_name}`;
                    } else if (isChecked) {
                        pill.className = 'assign-pill assign-pill-selected';
                        pill.textContent = 'Terpilih';
                    } else if (isFromOtherDraft) {
                        pill.className = 'assign-pill assign-pill-other';
                        pill.textContent = `Guru: ${draftOwner.teacher_name}`;
                    } else {
                        pill.className = 'assign-pill assign-pill-none';
                        pill.textContent = 'Belum ada guru';
                    }

                    row.appendChild(main);
                    row.appendChild(pill);
                    frag.appendChild(row);
                });

                studentListEl.appendChild(frag);
                renderPagination(filtered.length, slice);
                updateSummary();
            };

            const selectTeacher = (teacherId) => {
                saveCurrentMetaDraft();
                activeTeacherId = teacherId !== null ? Number(teacherId) : null;
                currentPage = 1;

                const active = getActiveTeacher();
                renderTeacherList();

                if (!active) {
                    rightEmptyEl.hidden = false;
                    syncForm.hidden = true;
                    if (paginationEl) paginationEl.hidden = true;
                    updateSummary();
                    return;
                }

                rightEmptyEl.hidden = true;
                syncForm.hidden = false;

                activeTeacherIdInput.value = String(active.teacher_id);
                selectedTeacherNameEl.textContent = active.teacher_name;
                const info = teacherMap.get(active.teacher_id);
                selectedTeacherSubEl.textContent = info?.nip ? `NITP. ${info.nip}` : "Guru Al-Qur'an";
                halaqahInput.value = active.halaqah_name;

                if (campusWrap && campusSelect) {
                    campusWrap.hidden = active.is_saved;
                    if (active.campus_id) {
                        campusSelect.value = String(active.campus_id);
                    }
                }

                removeBtn.hidden = false;
                removeBtn.textContent = active.is_saved ? 'Hapus Guru' : 'Batal Tambah';
                renderStudentList();
                studentListEl.scrollTop = 0;
            };

            const setStatusFilter = (nextFilter) => {
                statusFilter = nextFilter;
                currentPage = 1;
                filterPillBtns.forEach((btn) => {
                    btn.classList.toggle('is-active', btn.dataset.assignFilter === statusFilter);
                });
                renderStudentList();
                studentListEl.scrollTop = 0;
            };

            const openModal = (preferredTeacherId) => {
                modal.classList.add('is-open');
                document.body.style.overflow = 'hidden';
                renderAddSelect();

                let targetId = null;
                if (preferredTeacherId) {
                    const pid = Number(preferredTeacherId);
                    if (!configured.some((t) => t.teacher_id === pid) && teacherMap.has(pid)) {
                        const meta = teacherMap.get(pid);
                        configured.push({
                            teacher_id: pid,
                            teacher_name: meta.name,
                            halaqah_name: `Halaqah ${meta.name}`,
                            campus_id: defaultCampusId,
                            student_ids: new Set(),
                            is_saved: false,
                            initial: null,
                        });
                        renderAddSelect();
                    }
                    if (configured.some((t) => t.teacher_id === pid)) {
                        targetId = pid;
                    }
                }
                if (targetId === null && activeTeacherId && configured.some((t) => t.teacher_id === activeTeacherId)) {
                    targetId = activeTeacherId;
                } else if (targetId === null && configured.length > 0) {
                    const sorted = [...configured].sort((a, b) => a.teacher_name.localeCompare(b.teacher_name, 'id'));
                    targetId = sorted[0].teacher_id;
                }

                selectTeacher(targetId);
            };

            const closeModal = () => {
                modal.classList.remove('is-open');
                document.body.style.overflow = '';
            };

            addBtn.addEventListener('click', () => {
                const pickedId = Number(addSelect.value);
                if (!pickedId) return;

                let existing = configured.find((t) => t.teacher_id === pickedId);
                if (!existing) {
                    const meta = teacherMap.get(pickedId);
                    if (!meta) return;
                    existing = {
                        teacher_id: pickedId,
                        teacher_name: meta.name,
                        halaqah_name: `Halaqah ${meta.name}`,
                        campus_id: defaultCampusId,
                        student_ids: new Set(),
                        is_saved: false,
                        initial: null,
                    };
                    configured.push(existing);
                }

                renderAddSelect();
                selectTeacher(pickedId);
                searchInput.focus();
            });

            if (halaqahInput) {
                halaqahInput.addEventListener('input', () => {
                    saveCurrentMetaDraft();
                    renderTeacherList();
                    updateSummary();
                });
            }
            if (campusSelect) {
                campusSelect.addEventListener('change', () => {
                    saveCurrentMetaDraft();
                    renderTeacherList();
                    updateSummary();
                });
            }

            searchInput.addEventListener('input', () => {
                currentPage = 1;
                renderStudentList();
                studentListEl.scrollTop = 0;
            });
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') e.preventDefault();
            });
            rombelSelect.addEventListener('change', () => {
                currentPage = 1;
                renderStudentList();
                studentListEl.scrollTop = 0;
            });
            filterPillBtns.forEach((btn) => {
                btn.addEventListener('click', () => setStatusFilter(btn.dataset.assignFilter || 'all'));
            });

            unassignedShortcutBtn.addEventListener('click', () => {
                if (activeTeacherId !== null) {
                    setStatusFilter('unassigned');
                }
            });

            checkVisibleBtn.addEventListener('click', () => {
                const active = getActiveTeacher();
                if (!active) return;
                const slice = getVisibleSlice(getFilteredStudents());
                slice.items.forEach((s) => assignStudentToTeacher(s._id, active));
                renderTeacherList();
                renderStudentList();
            });

            uncheckVisibleBtn.addEventListener('click', () => {
                const active = getActiveTeacher();
                if (!active) return;
                const slice = getVisibleSlice(getFilteredStudents());
                slice.items.forEach((s) => unassignStudentFromTeacher(s._id, active));
                renderTeacherList();
                renderStudentList();
            });

            syncForm.addEventListener('submit', (e) => {
                saveCurrentMetaDraft();
                if (configured.length === 0) {
                    e.preventDefault();
                    return;
                }

                activeTeacherIdInput.value = activeTeacherId !== null ? String(activeTeacherId) : '';
                const payload = configured.map((item) => ({
                    teacher_id: item.teacher_id,
                    halaqah_name: item.halaqah_name || null,
                    campus_id: item.campus_id !== '' && item.campus_id !== null ? Number(item.campus_id) : null,
                    student_ids: Array.from(item.student_ids),
                }));
                payloadJsonInput.value = JSON.stringify(payload);
            });

            removeBtn.addEventListener('click', () => {
                const active = getActiveTeacher();
                if (!active) return;

                if (!active.is_saved) {
                    active.student_ids.forEach((sid) => {
                        if (studentOwnerMap.get(sid) === active) {
                            studentOwnerMap.delete(sid);
                        }
                    });
                    const idx = configured.findIndex((t) => t.teacher_id === active.teacher_id);
                    if (idx >= 0) configured.splice(idx, 1);
                    renderAddSelect();
                    const nextTeacher = [...configured].sort((a, b) => a.teacher_name.localeCompare(b.teacher_name, 'id'))[0] || null;
                    selectTeacher(nextTeacher ? nextTeacher.teacher_id : null);
                    return;
                }

                const otherDirty = configured.some((t) => t.teacher_id !== active.teacher_id && isTeacherDirty(t));
                const confirmMsg = `Hapus Guru Qur'an ${active.teacher_name} dari periode ini?\nNilai rapot santri yang sudah diisi tetap aman dan tidak akan terhapus.`
                    + (otherDirty ? '\n\nPerubahan pada guru lain yang belum disimpan akan dibatalkan.' : '');
                if (!window.confirm(confirmMsg)) return;

                removeForm.action = removeUrlTemplate.replace('__TEACHER_ID__', String(active.teacher_id));
                removeForm.submit();
            });

            document.querySelectorAll('[data-open-assign-modal]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const tid = btn.getAttribute('data-open-assign-modal');
                    openModal(tid ? Number(tid) : null);
                });
            });

            modal.querySelectorAll('[data-close-assign-modal]').forEach((btn) => {
                btn.addEventListener('click', closeModal);
            });

            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                    closeModal();
                }
            });

            renderAddSelect();
            if (modal.classList.contains('is-open')) {
                const initialId = modal.dataset.initialTeacher ? Number(modal.dataset.initialTeacher) : null;
                openModal(initialId);
            }
        })();

        (function () {
            const dialog = document.getElementById('print-date-dialog');
            if (!dialog) {
                return;
            }
            const input = document.getElementById('print-date-input');
            const form = document.getElementById('print-date-form');
            let baseUrl = null;

            const openDialog = (url) => {
                baseUrl = url;
                input.value = new Date().toISOString().slice(0, 10);
                dialog.classList.add('is-open');
                input.focus();
            };

            document.querySelectorAll('a[data-print-date]').forEach((anchor) => {
                anchor.addEventListener('click', (event) => {
                    event.preventDefault();
                    openDialog(anchor.getAttribute('href'));
                });
            });

            dialog.querySelectorAll('[data-close-print-date-dialog]').forEach((btn) => {
                btn.addEventListener('click', () => dialog.classList.remove('is-open'));
            });

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                const tanggal = input.value;
                const url = tanggal !== '' ? baseUrl + '&tanggal=' + encodeURIComponent(tanggal) : baseUrl;
                window.open(url, '_blank');
                dialog.classList.remove('is-open');
            });
        })();
    </script>
</body>
</html>
