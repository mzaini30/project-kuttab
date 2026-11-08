<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pendaftaran Terkirim — Kuttab Baitul Izzah</title>
    @include('ppdb._style')
</head>
<body>
    @include('ppdb._nav')

    <main id="konten" class="page">
        <div class="container narrow">
            <div class="card card-elevated" style="text-align:center">
                <div class="success-icon" style="margin-inline:auto">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                </div>
                <div class="alert alert-success" role="status" style="justify-content:center">Pendaftaran berhasil dikirim.</div>
                <h1>Jazakumullahu khairan, {{ $registration->name }}</h1>
                <p class="lead">
                    Data akan ditinjau admin. Admin akan menghubungi Anda lewat WhatsApp untuk
                    jadwal tes identifikasi dan wawancara.
                </p>
                <div class="ref-box">No. referensi <strong>#{{ $registration->id }}</strong></div>
                <p class="hint-inline">Simpan nomor ini untuk konfirmasi ke admin.</p>
                <a class="btn btn-wa btn-block" style="margin-top:20px"
                   href="https://wa.me/{{ $adminWhatsapp }}?text={{ urlencode('Assalamu\'alaikum, saya sudah mengisi formulir pendaftaran santri baru atas nama '.$registration->name.' (ref #'.$registration->id.').') }}"
                   target="_blank" rel="noopener">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22z"/></svg>
                    Konfirmasi via WhatsApp
                </a>
                <a href="/" class="back-link" style="margin-top:10px">Kembali ke beranda</a>
            </div>
        </div>
    </main>
</body>
</html>
