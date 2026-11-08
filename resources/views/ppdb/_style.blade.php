<style>
    :root {
        --primary: #0d9488;
        --primary-dark: #0f766e;
        --primary-light: #ccfbf1;
        --accent: #d97706;
        --surface: #f0fdfa;
        --card: #ffffff;
        --ink: #134e4a;
        --ink-muted: #5f7d79;
        --border: #cdeae6;
        --shadow: 0 18px 40px -18px rgba(13, 148, 136, .35);
        --radius: 20px;
    }
    @media (prefers-color-scheme: dark) {
        :root {
            --surface: #06201d;
            --card: #0c2b28;
            --ink: #e6fffb;
            --ink-muted: #8fb3ad;
            --border: #14403a;
            --primary-light: #103b36;
            --shadow: 0 18px 40px -18px rgba(0, 0, 0, .6);
        }
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        background: var(--surface);
        color: var(--ink);
        line-height: 1.6;
        -webkit-font-smoothing: antialiased;
        padding: 32px 16px 64px;
    }
    a { color: inherit; }
    .wrap { width: 100%; max-width: 620px; margin: 0 auto; }
    .brand {
        display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 18px;
        text-decoration: none; margin-bottom: 24px;
    }
    .brand .logo {
        width: 36px; height: 36px; border-radius: 10px; overflow: hidden;
        display: grid; place-items: center; box-shadow: 0 8px 18px -8px rgba(13,148,136,.8);
    }
    .brand .logo img { width: 100%; height: 100%; object-fit: contain; padding: 3px; display: block; }
    .card {
        background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
        padding: 28px; box-shadow: var(--shadow); margin-bottom: 20px;
    }
    .card-muted { box-shadow: none; background: color-mix(in srgb, var(--primary-light) 45%, var(--card)); }
    .pill {
        display: inline-flex; align-items: center; gap: 8px;
        background: var(--primary-light); color: var(--primary-dark);
        font-weight: 600; font-size: 12px; padding: 6px 12px; border-radius: 999px; margin-bottom: 14px;
    }
    h1 { font-size: 26px; font-weight: 800; letter-spacing: -.01em; margin-bottom: 10px; }
    h2 { font-size: 17px; font-weight: 700; margin-bottom: 12px; }
    p.lead { color: var(--ink-muted); font-size: 15px; margin-bottom: 4px; }
    .form { display: flex; flex-direction: column; gap: 6px; margin-top: 20px; }
    label { font-weight: 600; font-size: 13px; color: var(--ink-muted); }
    input[type=text], input[type=tel], input[type=date], select, textarea {
        width: 100%; font: inherit; font-size: 15px; color: var(--ink);
        background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
        padding: 12px 14px; margin-bottom: 10px;
    }
    textarea { resize: vertical; min-height: 80px; }
    input:focus, select:focus, textarea:focus { outline: 2px solid var(--primary); outline-offset: 1px; }
    .btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        font-weight: 700; font-size: 15px; padding: 13px 22px; border-radius: 999px;
        border: 1px solid transparent; cursor: pointer; text-decoration: none;
        transition: transform .15s ease, background .15s ease;
    }
    .btn-primary { background: var(--primary); color: #fff; width: 100%; margin-top: 4px; }
    .btn-primary:hover { background: var(--primary-dark); }
    .btn-whatsapp { background: #25D366; color: #04250f; width: 100%; margin-top: 16px; }
    .btn-whatsapp:hover { transform: translateY(-2px); }
    .alert { border-radius: 12px; padding: 12px 14px; font-size: 14px; margin-bottom: 16px; }
    .alert-error { background: #fee2e2; color: #991b1b; }
    .alert-success { background: #dcfce7; color: #15803d; }
    .steps { padding-left: 20px; color: var(--ink-muted); font-size: 14px; display: grid; gap: 8px; }
    fieldset { border: none; margin-bottom: 18px; }
    fieldset legend { font-weight: 700; font-size: 15px; margin-bottom: 10px; padding: 0; }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0 12px; }
    @media (max-width: 480px) { .grid-2 { grid-template-columns: 1fr; } }
    .error-text { color: #dc2626; font-size: 12px; margin: -6px 0 8px; }
    .hint { color: var(--ink-muted); font-size: 12px; margin: -6px 0 10px; }
    .kop { display: flex; align-items: center; gap: 14px; padding-bottom: 16px; margin-bottom: 18px; border-bottom: 2px dashed var(--border); }
    .kop img { width: 72px; height: auto; flex-shrink: 0; }
    .kop-name { font-weight: 800; font-size: 17px; letter-spacing: .02em; }
    .kop-line { font-size: 12px; color: var(--ink-muted); line-height: 1.45; }
    .info-block + .info-block { margin-top: 24px; }
    .req-list { padding-left: 22px; display: grid; gap: 4px; font-size: 14px; }
    .table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; border: 1px solid var(--border); border-radius: 12px; }
    .fee-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .fee-table th, .fee-table td { padding: 8px 10px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
    .fee-table th { background: var(--primary-light); color: var(--primary-dark); font-weight: 700; }
    .fee-table tr:last-child td { border-bottom: none; }
    .fee-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .fee-table .nowrap { white-space: nowrap; }
    .fee-table tr.strong td { font-weight: 700; }
    .fee-table tr.total td { background: color-mix(in srgb, var(--primary-light) 60%, transparent); }
    .hint-inline { color: var(--ink-muted); font-size: 12px; margin-top: 8px; }
    details.info-toggle { border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; margin: 16px 0 4px; }
    details.info-toggle summary { cursor: pointer; font-weight: 700; font-size: 14px; color: var(--primary-dark); }
    details.info-toggle[open] summary { margin-bottom: 14px; }
    .section-title { font-weight: 800; font-size: 16px; margin: 8px 0 12px; padding-bottom: 6px; border-bottom: 1px solid var(--border); }
    .sub-legend { font-weight: 700; font-size: 14px; margin: 14px 0 8px; color: var(--primary-dark); }
    .radio-row { display: flex; flex-wrap: wrap; gap: 8px 16px; margin-bottom: 12px; font-size: 14px; }
    .radio-row label { font-weight: 500; color: var(--ink); display: inline-flex; align-items: center; gap: 6px; }
    input[type=number] { width: 100%; font: inherit; font-size: 15px; color: var(--ink); background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; margin-bottom: 10px; }
    @media (max-width: 480px) { .card { padding: 20px 16px; } .kop img { width: 56px; } }
</style>
