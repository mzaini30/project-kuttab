<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pendaftaran Terkirim — Penerimaan Santri Baru</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @include('ppdb._style')
</head>
<body>
    <div class="wrap">
        <a href="/" class="brand">
            <span class="logo"><img src="{{ asset('favicon-dark.png') }}" alt="Logo"></span>
            Homeschooling
        </a>

        <div class="card">
            <div class="alert alert-success">Pendaftaran berhasil dikirim.</div>
            <h1>Terima kasih, {{ $registration->name }}</h1>
            <p class="lead">
                Nomor referensi pendaftaran: <strong>#{{ $registration->id }}</strong><br>
                Data Anda akan ditinjau oleh admin. Admin akan menghubungi Anda lewat
                WhatsApp setelah data diverifikasi dan santri resmi terdaftar.
            </p>
            <a class="btn btn-whatsapp"
               href="https://wa.me/{{ $adminWhatsapp }}?text={{ urlencode('Assalamu\'alaikum, saya sudah mengisi formulir pendaftaran santri baru atas nama '.$registration->name.' (ref #'.$registration->id.').') }}"
               target="_blank" rel="noopener">
                Konfirmasi via WhatsApp
            </a>
        </div>
    </div>
</body>
</html>
