@include('partials.brand-head')
<style>
    .page { padding: 32px 0 72px; }
    .narrow { max-width: 760px; }
    .ppdb-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr); gap: 24px; align-items: start; }
    .ppdb-grid > .sticky { position: sticky; top: 92px; }

    .card { min-width: 0; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 28px; box-shadow: var(--shadow-sm); margin-bottom: 20px; }
    .card-elevated { box-shadow: var(--shadow); }
    .card-soft { background: var(--surface-alt); box-shadow: none; }
    h1 { font-size: clamp(28px, 4vw, 36px); font-weight: 800; margin: 14px 0 8px; }
    h2 { font-size: 22px; font-weight: 800; margin-bottom: 12px; }
    p.lead { color: var(--ink-muted); font-size: 16px; }

    .back-link { display: inline-flex; align-items: center; gap: 6px; min-height: 44px; font-weight: 700; color: var(--ink-muted); text-decoration: none; }
    .back-link:hover { color: var(--primary-ink); }

    /* Kop seperti formulir cetak */
    .kop { display: flex; align-items: center; gap: 16px; padding-bottom: 18px; margin-bottom: 20px; border-bottom: 2px dashed var(--border); }
    .kop img { width: 84px; height: auto; flex-shrink: 0; background: #fff; border-radius: 12px; padding: 6px; border: 1px solid var(--border); }
    .kop-name { font-family: var(--font-head); font-weight: 800; font-size: 20px; line-height: 1.2; }
    .kop-line { font-size: 13px; color: var(--ink-muted); line-height: 1.5; }

    /* Formulir */
    .form { display: flex; flex-direction: column; gap: 4px; margin-top: 18px; }
    label { display: block; font-weight: 700; font-size: 14px; color: var(--ink); margin-bottom: 6px; }
    label .req-star { color: var(--danger); }
    input[type=text], input[type=tel], input[type=date], input[type=number], select, textarea {
        width: 100%; min-height: 48px; font: inherit; font-size: 16px; color: var(--ink);
        background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-sm);
        padding: 11px 14px; margin-bottom: 14px;
        transition: border-color .18s var(--ease), box-shadow .18s var(--ease);
    }
    textarea { resize: vertical; min-height: 96px; }
    input:hover, select:hover, textarea:hover { border-color: color-mix(in srgb, var(--primary) 40%, var(--border)); }
    input:focus, select:focus, textarea:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 4px color-mix(in srgb, var(--primary) 18%, transparent); }
    input[aria-invalid=true], select[aria-invalid=true] { border-color: var(--danger); }
    input.code-input { font-family: var(--font-head); font-size: 24px; font-weight: 800; letter-spacing: .18em; text-transform: uppercase; text-align: center; min-height: 60px; }

    .error-text { display: flex; gap: 6px; align-items: flex-start; color: var(--danger); font-size: 13px; font-weight: 700; margin: -8px 0 12px; }
    .hint { color: var(--ink-muted); font-size: 13px; margin: -8px 0 14px; }
    .alert { display: flex; gap: 10px; align-items: flex-start; border-radius: var(--radius-sm); padding: 12px 14px; font-size: 14px; font-weight: 700; margin: 16px 0; }
    .alert svg { flex-shrink: 0; margin-top: 1px; }
    .alert-error { background: var(--danger-soft); color: var(--danger); }
    .alert-success { background: var(--primary-soft); color: var(--primary-ink); }
    .alert ul { margin: 6px 0 0 18px; font-weight: 600; }
    .alert a { color: inherit; }

    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0 14px; }

    .section { border: 1px solid var(--border); border-radius: var(--radius); padding: 22px 20px 8px; margin-bottom: 18px; background: var(--surface); scroll-margin-top: 140px; }
    .section-title { display: flex; align-items: center; gap: 12px; font-family: var(--font-head); font-weight: 800; font-size: 20px; margin-bottom: 18px; }
    .section-title .no { width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; background: var(--primary); color: #fff; font-size: 17px; flex-shrink: 0; }
    .sub-legend { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 16px; margin: 6px 0 14px; color: var(--primary-ink); }
    .sub-legend::after { content: ""; flex: 1; height: 1px; background: var(--border); }
    .parent-block + .parent-block { margin-top: 10px; padding-top: 6px; }

    .radio-row { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .radio-row label { margin: 0; }
    .radio-chip { position: relative; }
    .radio-chip input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .radio-chip span {
        display: inline-flex; align-items: center; min-height: 44px; padding: 8px 14px; border-radius: 999px;
        border: 1.5px solid var(--border); background: var(--surface); font-size: 14px; font-weight: 700; color: var(--ink-muted); cursor: pointer;
        transition: border-color .18s, background-color .18s, color .18s;
    }
    .radio-chip input:checked + span { border-color: var(--primary); background: var(--primary-soft); color: var(--primary-ink); }
    .radio-chip input:focus-visible + span { outline: 3px solid var(--accent); outline-offset: 2px; }

    /* Navigasi bagian formulir */
    .form-steps { position: sticky; top: 68px; z-index: 30; display: flex; gap: 8px; overflow-x: auto; padding: 10px 0; margin: 0 0 8px; background: color-mix(in srgb, var(--bg) 92%, transparent); backdrop-filter: blur(8px); scrollbar-width: none; }
    .form-steps::-webkit-scrollbar { display: none; }
    .form-steps a { flex-shrink: 0; display: inline-flex; align-items: center; gap: 8px; min-height: 40px; padding: 6px 14px 6px 6px; border-radius: 999px; background: var(--surface); border: 1px solid var(--border); font-weight: 800; font-size: 14px; text-decoration: none; color: var(--ink-muted); }
    .form-steps a b { width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; background: var(--primary-soft); color: var(--primary-ink); }
    .form-steps a:hover { border-color: var(--primary); color: var(--primary-ink); }

    .submit-bar { position: sticky; bottom: 0; padding: 14px 0 calc(14px + env(safe-area-inset-bottom)); background: linear-gradient(to top, var(--bg) 70%, transparent); }

    /* Info PSB */
    .info-block + .info-block { margin-top: 28px; }
    .info-block h2 { display: flex; align-items: center; gap: 10px; font-size: 20px; }
    .info-block h2 svg { color: var(--primary-ink); }
    .req-list { list-style: none; display: grid; gap: 8px; counter-reset: req; }
    .req-list li { counter-increment: req; display: flex; gap: 12px; align-items: flex-start; font-size: 15px; font-weight: 600; }
    .req-list li::before { content: counter(req); flex-shrink: 0; width: 26px; height: 26px; border-radius: 8px; display: grid; place-items: center; background: var(--primary-soft); color: var(--primary-ink); font-weight: 800; font-size: 13px; }
    .hint-inline { color: var(--ink-muted); font-size: 13px; margin-top: 10px; }

    details.info-toggle { border: 1.5px solid var(--border); border-radius: var(--radius); padding: 0 18px; margin: 20px 0 4px; background: var(--surface-alt); }
    details.info-toggle summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 52px; font-weight: 800; color: var(--primary-ink); }
    details.info-toggle summary::-webkit-details-marker { display: none; }
    details.info-toggle summary svg { transition: transform .2s var(--ease); flex-shrink: 0; }
    details.info-toggle[open] summary svg { transform: rotate(180deg); }
    details.info-toggle[open] { padding-bottom: 18px; }

    .steps-list { list-style: none; display: grid; gap: 14px; margin-top: 4px; }
    .steps-list li { display: flex; gap: 12px; align-items: flex-start; font-size: 15px; }
    .steps-list li b { flex-shrink: 0; width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; background: var(--gold-400); color: var(--green-900); font-family: var(--font-head); }

    .success-icon { width: 72px; height: 72px; border-radius: 50%; display: grid; place-items: center; background: var(--primary-soft); color: var(--primary-ink); margin-bottom: 8px; }
    .ref-box { display: inline-flex; align-items: center; gap: 10px; margin: 16px 0 6px; padding: 10px 16px; border-radius: var(--radius-sm); background: var(--accent-soft); color: var(--accent-ink); font-weight: 800; }
    .ref-box strong { font-family: var(--font-head); font-size: 22px; color: var(--ink); }

    .section > legend.section-title { float: left; width: 100%; padding: 0; }
    .section > legend.section-title + * { clear: both; }
    fieldset.plain { border: 0; min-width: 0; }
    .field-legend { display: block; font-weight: 700; font-size: 14px; margin-bottom: 8px; padding: 0; }
    .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; border: 0; }
    .alert a { text-decoration: underline; text-underline-offset: 2px; }

    details.guardian-toggle { border: 1.5px dashed var(--border); border-radius: var(--radius); padding: 0 16px; margin: 18px 0 14px; }
    details.guardian-toggle summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 64px; padding: 10px 0; }
    details.guardian-toggle summary::-webkit-details-marker { display: none; }
    details.guardian-toggle summary strong { display: block; color: var(--primary-ink); font-size: 16px; }
    details.guardian-toggle summary small { display: block; color: var(--ink-muted); font-size: 13px; font-weight: 600; }
    details.guardian-toggle summary svg { flex-shrink: 0; color: var(--ink-muted); transition: transform .2s var(--ease); }
    details.guardian-toggle[open] summary svg { transform: rotate(180deg); }
    details.guardian-toggle[open] { border-style: solid; padding-bottom: 4px; }

    @media (max-width: 900px) {
        .ppdb-grid { grid-template-columns: minmax(0, 1fr); }
        .ppdb-grid > .sticky { position: static; }
    }
    @media (max-width: 560px) {
        .page { padding: 20px 0 56px; }
        .card { padding: 20px 16px; border-radius: var(--radius); }
        .section { padding: 18px 14px 4px; }
        .grid-2 { grid-template-columns: 1fr; }
        .radio-row { display: grid; grid-template-columns: 1fr 1fr; }
        .radio-chip span { width: 100%; justify-content: center; text-align: center; border-radius: var(--radius-sm); font-size: 13px; }
        .kop img { width: 60px; }
        .kop-name { font-size: 17px; }
        .brand-text small { display: none; }
    }
</style>
