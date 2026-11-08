<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode Akses Pendaftaran — Penerimaan Santri Baru</title>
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
            @include('ppdb._kop')
            <span class="pill">Penerimaan Santri Baru · Tahun Pelajaran {{ $psb['academic_year'] }}</span>
            <h1>Masukkan Kode Akses</h1>
            <p class="lead">
                Formulir pendaftaran santri baru hanya terbuka dengan kode akses.
                Kode akses diberikan admin lewat WhatsApp setelah pembayaran biaya
                pendaftaran diterima.
            </p>

            @if ($errors->any())
                <div class="alert alert-error">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('ppdb.verify') }}" class="form">
                @csrf
                <label for="code">Kode Akses</label>
                <input type="text" id="code" name="code" value="{{ old('code') }}"
                       placeholder="mis. AB12CD34" maxlength="32" autocomplete="off"
                       autocapitalize="characters" required>
                <button type="submit" class="btn btn-primary">Buka Formulir</button>
            </form>
        </div>

        <div class="card">
            @include('ppdb._info')
        </div>

        <div class="card card-muted">
            <h2>Belum punya kode akses?</h2>
            <ol class="steps">
                <li>Hubungi admin lewat WhatsApp untuk info pendaftaran & biaya.</li>
                <li>Lakukan pembayaran biaya pendaftaran sesuai arahan admin.</li>
                <li>Admin mengirimkan kode akses lewat WhatsApp setelah pembayaran dikonfirmasi.</li>
            </ol>
            <a class="btn btn-whatsapp"
               href="https://wa.me/{{ $adminWhatsapp }}?text={{ urlencode('Assalamu\'alaikum, saya ingin bertanya tentang pendaftaran santri baru.') }}"
               target="_blank" rel="noopener">
                Hubungi Admin via WhatsApp
            </a>
        </div>
    </div>
</body>
</html>
