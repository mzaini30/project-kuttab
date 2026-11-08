@php($rupiah = fn ($n) => number_format($n, 0, ',', '.'))
@php($totals = collect($psb['waves'])->keys()->map(fn ($i) => collect($psb['fees'])->sum(fn ($f) => $f['amounts'][$i]))->all())

<section class="info-block">
    <h2>Syarat Pendaftaran</h2>
    <ol class="req-list">
        @foreach ($psb['requirements'] as $req)
            <li>{{ $req }}</li>
        @endforeach
    </ol>
</section>

<section class="info-block">
    <h2>Pembiayaan Siswa Baru</h2>
    <div class="table-scroll">
        <table class="fee-table">
            <thead>
                <tr>
                    <th>Jenis Pembiayaan</th>
                    @foreach ($psb['waves'] as $wave)
                        <th class="num">{{ $wave }}</th>
                    @endforeach
                    <th>Keterangan</th>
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
                        <td class="num">{{ $rupiah($discount) }}</td>
                    @endforeach
                    <td>Potongan</td>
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
    <h2>{{ $psb['schedule_title'] }}</h2>
    <div class="table-scroll">
        <table class="fee-table">
            <thead>
                <tr><th class="num">No</th><th>Kegiatan</th><th>Jadwal</th></tr>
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
