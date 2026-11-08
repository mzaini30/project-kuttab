<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pendaftaran Santri Baru {{ $psb['academic_year'] }} — Kuttab Baitul Izzah</title>
    <meta name="description" content="Syarat, biaya, jadwal, dan formulir Penerimaan Santri Baru Kuttab Baitul Izzah Tahun Pelajaran {{ $psb['academic_year'] }}.">
    @include('ppdb._style')
</head>
<body>
    @include('ppdb._nav')

    <main id="konten" class="page">
        <div class="container">
            <a href="/" class="back-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 19l-7-7 7-7"/></svg>
                Beranda
            </a>

            <div class="ppdb-grid">
                <div class="sticky">
                    <div class="card card-elevated">
                        @include('ppdb._kop')
                        <span class="pill"><span class="dot"></span>Tahun Pelajaran {{ $psb['academic_year'] }}</span>
                        <h1>Buka Formulir Pendaftaran</h1>
                        <p class="lead">
                            Masukkan kode akses dari admin. Kode dikirim lewat WhatsApp setelah
                            uang pendaftaran diterima.
                        </p>

                        @if ($errors->any())
                            <div class="alert alert-error" role="alert">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v4M12 16h.01M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20z"/></svg>
                                <span>{{ $errors->first() }}</span>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('ppdb.verify') }}" class="form" data-loading-form>
                            @csrf
                            <label for="code">Kode Akses</label>
                            <input type="text" id="code" name="code" class="code-input" value="{{ old('code') }}"
                                   placeholder="AB12CD34" maxlength="32" autocomplete="off" spellcheck="false"
                                   autocapitalize="characters" required @error('code') aria-invalid="true" @enderror>
                            <button type="submit" class="btn btn-primary btn-block" data-loading-text="Memeriksa kode…">
                                Buka Formulir
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                            </button>
                        </form>
                    </div>

                    <div class="card card-soft">
                        <h2>Belum punya kode akses?</h2>
                        <ol class="steps-list">
                            <li><b>1</b><span>Hubungi admin lewat WhatsApp untuk info pendaftaran.</span></li>
                            <li><b>2</b><span>Bayar uang pendaftaran Rp 100.000 sesuai arahan admin.</span></li>
                            <li><b>3</b><span>Admin mengirim kode akses setelah pembayaran dikonfirmasi.</span></li>
                        </ol>
                        <a class="btn btn-wa btn-block" style="margin-top:18px"
                           href="https://wa.me/{{ $adminWhatsapp }}?text={{ urlencode('Assalamu\'alaikum, saya ingin bertanya tentang pendaftaran santri baru.') }}"
                           target="_blank" rel="noopener">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22z"/></svg>
                            WhatsApp Admin · {{ $psb['admin_whatsapp_display'] }}
                        </a>
                    </div>
                </div>

                <div class="card">
                    @include('ppdb._info')
                </div>
            </div>
        </div>
    </main>

    @include('ppdb._loading-script')
</body>
</html>
