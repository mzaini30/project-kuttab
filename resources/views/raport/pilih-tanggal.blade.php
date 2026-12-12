<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f5f4ef; color: #1c1a15; margin: 0; min-height: 100vh; display: grid; place-items: center; }
        .card { background: #fff; border: 1px solid #ddd; border-radius: 10px; padding: 24px 28px; width: 320px; box-shadow: 0 2px 10px rgba(0,0,0,.08); }
        h1 { font-size: 16px; margin: 0 0 4px; }
        p { font-size: 13px; color: #57534e; margin: 0 0 16px; }
        label { font-size: 13px; font-weight: 600; display: block; margin-bottom: 12px; }
        input[type="date"] { margin-top: 6px; width: 100%; padding: 8px 10px; border: 1px solid #d6d3d1; border-radius: 8px; font: inherit; box-sizing: border-box; }
        .actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
        button { font: inherit; padding: 8px 14px; border-radius: 8px; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background: #1d4ed8; color: #fff; }
        .btn-primary:hover { background: #1e40af; }
        .btn-outline { background: #fff; border-color: #d6d3d1; color: #1c1a15; }
    </style>
</head>
<body>
    <div class="card">
        @if ($cetakUrl === '')
            <h1>Tidak ada rapot untuk dicetak</h1>
            <p>Pilih santri di tabel rapot terlebih dahulu.</p>
            <a href="{{ url()->previous() }}" style="font-size: 13px;">&larr; Kembali ke daftar rapot</a>
        @else
            <h1>{{ $judul }}</h1>
            <p>Tanggal ini akan tampil di kop PDF ("Samarinda, ...").</p>
            <form method="get" action="{{ $cetakUrl }}" target="_blank">
                <label>
                    Tanggal Cetak
                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}">
                </label>
                <div class="actions">
                    <button type="button" class="btn-outline" onclick="history.back()">Batal</button>
                    <button type="submit" class="btn-primary">Cetak PDF</button>
                </div>
            </form>
        @endif
    </div>
</body>
</html>
