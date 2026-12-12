@php
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = $tanggal ?? now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: 210mm 330mm; margin: 16mm 16mm; }
        body { font-family: DejaVu Serif, Georgia, serif; font-size: 11px; color: #111; line-height: 1.38; }
        .sheet-break { page-break-after: always; }
        .kop { text-align: center; margin-bottom: 12px; }
        .kop .t1 { font-size: 12.5px; font-weight: bold; text-transform: uppercase; letter-spacing: .4px; }
        .kop .t2 { font-size: 13.5px; font-weight: bold; margin: 2px 0; }
        .kop .t3 { font-size: 10.5px; }
        .kop .t4 { font-size: 10.5px; font-style: italic; font-weight: bold; margin-top: 2px; }
        table.ident { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.ident td { padding: 2px 4px; vertical-align: top; }
        table.ident .lbl { width: 105px; }
        table.ident .lbl-sm { width: 75px; }
        table.ident .col { width: 10px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #222; padding: 5px 6px; vertical-align: middle; }
        table.grid-compact th, table.grid-compact td { padding: 3.5px 6px; }
        table.grid th { font-size: 10.5px; text-align: center; background: #f3f4f6; }
        .shade { background: #d1d5db; }
        .c { text-align: center; }
        .bold { font-weight: bold; }
        .catatan { font-size: 10px; text-align: left; }
        table.ttd { width: 100%; border-collapse: collapse; margin-top: 22px; }
        table.ttd td { text-align: center; vertical-align: top; }
        .ttd .space { height: 50px; }
    </style>
</head>
<body>
    @forelse ($sheets as $sheet)
        <div class="{{ ! $loop->last ? 'sheet-break' : '' }}">
            @if ($sheet['type'] === 'lampiran')
                @include('rapot-quran.partials._lampiran-sheet', ['sheet' => $sheet, 'tanggal' => $tanggal])
            @else
                @include('rapot-quran.partials._rapot-sheet', ['sheet' => $sheet, 'tanggal' => $tanggal])
            @endif
        </div>
    @empty
        <p class="c" style="margin-top: 40px;">Belum ada data santri untuk dicetak.</p>
    @endforelse
</body>
</html>
