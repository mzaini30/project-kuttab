@php($rupiah = fn ($n) => number_format($n, 0, ',', '.'))
@php($totals = collect($psb['waves'])->keys()->map(fn ($i) => collect($psb['fees'])->sum(fn ($f) => $f['amounts'][$i]))->all())

<section class="info-block">
    <h2>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2M9 14l2 2 4-4"/></svg>
        Syarat Pendaftaran
    </h2>
    <ol class="req-list">
        @foreach ($psb['requirements'] as $req)
            <li>{{ $req }}</li>
        @endforeach
    </ol>
</section>

<section class="info-block">
    <h2>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 7h20v12H2zM2 11h20M6 15h4"/></svg>
        Pembiayaan Siswa Baru
    </h2>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Jenis Pembiayaan</th>
                    @foreach ($psb['waves'] as $wave)
                        <th scope="col" class="num">{{ $wave }}</th>
                    @endforeach
                    <th scope="col">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($psb['fees'] as $fee)
                    <tr>
                        <td>{{ $fee['item'] }}</td>
                        @foreach ($fee['amounts'] as $amount)
                            <td class="num">{{ $rupiah($amount) }}</td>
                        @endforeach
                        <td>{{ $fee['note'] }}</td>
                    </tr>
                @endforeach
                <tr class="strong">
                    <td>Jumlah</td>
                    @foreach ($totals as $total)
                        <td class="num">{{ $rupiah($total) }}</td>
                    @endforeach
                    <td>{{ $psb['fee_total_note'] }}</td>
                </tr>
                <tr>
                    <td>Potongan</td>
                    @foreach ($psb['discounts'] as $discount)
                        <td class="num">− {{ $rupiah($discount) }}</td>
                    @endforeach
                    <td></td>
                </tr>
                <tr class="strong total">
                    <td>Total Bayar</td>
                    @foreach ($totals as $i => $total)
                        <td class="num">{{ $rupiah($total - ($psb['discounts'][$i] ?? 0)) }}</td>
                    @endforeach
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<section class="info-block">
    <h2>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/></svg>
        Jadwal PSB
    </h2>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr><th scope="col" class="num">No</th><th scope="col">Kegiatan</th><th scope="col">Jadwal</th></tr>
            </thead>
            <tbody>
                @foreach ($psb['schedule'] as $i => $row)
                    <tr>
                        <td class="num">{{ $i + 1 }}</td>
                        <td>{{ $row['activity'] }}</td>
                        <td class="nowrap">{{ $row['date'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="hint-inline">CP: {{ $psb['contact'] }}</p>
</section>
