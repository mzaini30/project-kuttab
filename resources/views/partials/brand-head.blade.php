{{--
    Fondasi tampilan publik Kuttab Baitul Izzah (halaman depan & pendaftaran):
    font, token warna dari logo (hijau + emas), dan gaya dasar bersama.
--}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<meta name="theme-color" content="#14532d">
<style>
    :root {
        color-scheme: light dark;
        --green-900: #0f3d22;
        --green-800: #14532d;
        --green-700: #166534;
        --green-600: #15803d;
        --green-100: #dcfce7;
        --green-50: #f0fdf4;
        --gold-500: #eab308;
        --gold-400: #facc15;
        --gold-100: #fef9c3;
        --gold-ink: #713f12;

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
        --accent: var(--gold-500);
        --accent-soft: var(--gold-100);
        --accent-ink: var(--gold-ink);
        --danger: #b91c1c;
        --danger-soft: #fee2e2;
        --wa: #25d366;
        --wa-ink: #053d1d;

        --radius-sm: 12px;
        --radius: 20px;
        --radius-lg: 28px;
        --shadow-sm: 0 1px 2px rgba(20, 83, 45, .06), 0 2px 8px -2px rgba(20, 83, 45, .08);
        --shadow: 0 2px 4px rgba(20, 83, 45, .05), 0 18px 40px -18px rgba(20, 83, 45, .28);
        --font-head: "Baloo 2", "Nunito", system-ui, sans-serif;
        --font-body: "Nunito", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        --ease: cubic-bezier(.2, .8, .2, 1);
    }

    @media (prefers-color-scheme: dark) {
        :root {
            --bg: #0b1510;
            --surface: #12201a;
            --surface-alt: #0f1b15;
            --ink: #eef5ef;
            --ink-muted: #a9bbae;
            --border: #24372c;
            --primary: #22a35a;
            --primary-hover: #1c8a4c;
            --primary-soft: #163423;
            --primary-ink: #6ee7a0;
            --accent-soft: #3a3010;
            --accent-ink: #fde68a;
            --danger-soft: #3f1515;
            --danger: #fca5a5;
            --shadow-sm: 0 1px 2px rgba(0, 0, 0, .4);
            --shadow: 0 18px 40px -18px rgba(0, 0, 0, .7);
        }
    }

    *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
    [hidden] { display: none !important; }
    html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }
    body {
        font-family: var(--font-body);
        font-size: 16px;
        line-height: 1.6;
        background: var(--bg);
        color: var(--ink);
        -webkit-font-smoothing: antialiased;
        overflow-x: hidden;
    }
    h1, h2, h3 { font-family: var(--font-head); line-height: 1.15; letter-spacing: -.01em; }
    a { color: inherit; }
    img { max-width: 100%; display: block; }
    :focus-visible { outline: 3px solid var(--accent); outline-offset: 3px; border-radius: 6px; }

    .skip-link {
        position: absolute; top: -100px; left: 16px; z-index: 100;
        background: var(--surface); color: var(--ink); font-weight: 700;
        padding: 12px 18px; border-radius: var(--radius-sm); box-shadow: var(--shadow);
    }
    .skip-link:focus-visible { top: 12px; }

    /* Tombol */
    .btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        min-height: 48px; padding: 12px 22px; border-radius: 999px;
        font: 700 15px/1.2 var(--font-body); text-decoration: none; cursor: pointer;
        border: 1.5px solid transparent; touch-action: manipulation;
        transition: background-color .18s var(--ease), border-color .18s var(--ease), transform .18s var(--ease), box-shadow .18s var(--ease);
    }
    .btn:active { transform: scale(.97); }
    .btn svg { flex-shrink: 0; }
    .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 10px 22px -12px rgba(22, 101, 52, .9); }
    .btn-primary:hover { background: var(--primary-hover); }
    .btn-gold { background: var(--gold-400); color: var(--green-900); box-shadow: 0 10px 22px -12px rgba(161, 98, 7, .8); }
    .btn-gold:hover { background: var(--gold-500); }
    .btn-outline { background: transparent; color: var(--ink); border-color: var(--border); }
    .btn-outline:hover { border-color: var(--primary); color: var(--primary-ink); }
    .btn-wa { background: var(--wa); color: var(--wa-ink); }
    .btn-wa:hover { background: #1fbe5b; }
    .btn-block { width: 100%; }
    .btn[disabled] { opacity: .55; cursor: progress; }

    /* Navigasi */
    .site-nav {
        position: sticky; top: 0; z-index: 40;
        background: color-mix(in srgb, var(--bg) 86%, transparent);
        backdrop-filter: saturate(1.4) blur(12px);
        -webkit-backdrop-filter: saturate(1.4) blur(12px);
        border-bottom: 1px solid var(--border);
    }
    .site-nav .inner { display: flex; align-items: center; justify-content: space-between; gap: 16px; min-height: 68px; }
    .brand { display: inline-flex; align-items: center; gap: 10px; text-decoration: none; }
    .brand-mark {
        width: 44px; height: 44px; border-radius: 12px; background: #fff; flex-shrink: 0;
        display: grid; place-items: center; box-shadow: var(--shadow-sm); border: 1px solid var(--border);
    }
    .brand-mark img { width: 38px; height: 38px; object-fit: contain; }
    .brand-text { display: flex; flex-direction: column; line-height: 1.1; }
    .brand-text strong { font-family: var(--font-head); font-size: 18px; font-weight: 800; }
    .brand-text small { font-size: 12px; color: var(--ink-muted); font-weight: 600; }

    .container { width: 100%; max-width: 1140px; margin: 0 auto; padding: 0 20px; }

    .pill {
        display: inline-flex; align-items: center; gap: 8px;
        background: var(--accent-soft); color: var(--accent-ink);
        font-weight: 800; font-size: 13px; padding: 7px 14px; border-radius: 999px;
    }
    .pill .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--gold-500); box-shadow: 0 0 0 4px color-mix(in srgb, var(--gold-500) 30%, transparent); }

    .eyebrow { display: inline-block; color: var(--primary-ink); font-weight: 800; font-size: 13px; letter-spacing: .08em; text-transform: uppercase; }

    /* Tabel biaya & jadwal */
    .table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--surface); }
    .data-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .data-table th, .data-table td { padding: 11px 14px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
    .data-table th { background: var(--primary-soft); color: var(--primary-ink); font-weight: 800; font-size: 13px; }
    .data-table tr:last-child td { border-bottom: none; }
    .data-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .data-table .nowrap { white-space: nowrap; }
    .data-table tr.strong td { font-weight: 800; }
    .data-table tr.total td { background: var(--accent-soft); color: var(--ink); }

    @media (prefers-reduced-motion: reduce) {
        html { scroll-behavior: auto; }
        *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; }
    }
</style>
