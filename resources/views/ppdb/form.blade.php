<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Formulir Pendaftaran Santri Baru</title>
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
            <span class="pill">Kode akses: {{ $code->code }} · Tahun Pelajaran {{ $psb['academic_year'] }}</span>
            <h1>Formulir Pendaftaran Santri Baru</h1>
            <p class="lead">Isi data berikut dengan lengkap dan benar. Data akan ditinjau admin sebelum resmi terdaftar.</p>

            <details class="info-toggle">
                <summary>Lihat syarat pendaftaran, pembiayaan &amp; jadwal</summary>
                @include('ppdb._info')
            </details>

            @if ($errors->any())
                <div class="alert alert-error" style="margin-top:16px">
                    Beberapa data belum lengkap/benar. Silakan periksa kembali isian di bawah.
                </div>
            @endif

            <form method="POST" action="{{ route('ppdb.store') }}" class="form">
                @csrf

                {{-- A. IDENTITAS ANAK --}}
                <fieldset>
                    <div class="section-title">A. Identitas Anak</div>

                    @include('ppdb._field', ['name' => 'name', 'label' => 'Nama Lengkap', 'required' => true])
                    @include('ppdb._field', ['name' => 'nik', 'label' => 'NIK', 'extra' => 'maxlength="32" inputmode="numeric"'])
                    @include('ppdb._field', ['name' => 'nickname', 'label' => 'Nama Panggilan'])

                    <div class="grid-2">
                        @include('ppdb._field', ['name' => 'birth_place', 'label' => 'Tempat Lahir'])
                        @include('ppdb._field', ['name' => 'birth_date', 'label' => 'Tanggal Lahir', 'type' => 'date'])
                    </div>

                    @include('ppdb._field', ['name' => 'address', 'label' => 'Alamat'])

                    <div class="grid-2">
                        <div>
                            <label for="gender">Jenis Kelamin *</label>
                            <select id="gender" name="gender" required>
                                <option value="">Pilih</option>
                                <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                            </select>
                            @error('gender') <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                        @include('ppdb._field', ['name' => 'child_order', 'label' => 'Anak ke', 'type' => 'number', 'extra' => 'min="1" max="30"'])
                    </div>

                    <div class="grid-2">
                        @include('ppdb._field', ['name' => 'height_cm', 'label' => 'Tinggi Badan (cm)', 'type' => 'number', 'extra' => 'min="30" max="250"'])
                        <div>
                            <label for="blood_type">Golongan Darah</label>
                            <select id="blood_type" name="blood_type">
                                <option value="">Belum diketahui</option>
                                @foreach ($psb['blood_types'] as $type)
                                    <option value="{{ $type }}" @selected(old('blood_type') === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                            @error('blood_type') <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    @if ($campuses->isNotEmpty())
                        <label for="campus_id">Kampus Pilihan</label>
                        <select id="campus_id" name="campus_id">
                            <option value="">Pilih</option>
                            @foreach ($campuses as $campus)
                                <option value="{{ $campus->id }}" @selected((string) old('campus_id') === (string) $campus->id)>
                                    {{ $campus->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('campus_id') <div class="error-text">{{ $message }}</div> @enderror
                    @endif
                </fieldset>

                {{-- B. KONDISI ANAK --}}
                <fieldset>
                    <div class="section-title">B. Kondisi Anak</div>

                    @include('ppdb._field', ['name' => 'birth_weight', 'label' => 'Berat Badan saat Lahir', 'placeholder' => 'mis. 3,2 kg'])

                    <label for="medical_history">Penyakit Berat / Cacat Fisik yang Pernah Diderita</label>
                    <textarea id="medical_history" name="medical_history" placeholder="Kosongkan bila tidak ada">{{ old('medical_history') }}</textarea>
                    @error('medical_history') <div class="error-text">{{ $message }}</div> @enderror

                    @include('ppdb._field', ['name' => 'immunizations', 'label' => 'Imunisasi yang Diterima', 'placeholder' => 'mis. BCG, Polio, DPT, Campak, Hepatitis B'])
                    @include('ppdb._field', ['name' => 'allergies', 'label' => 'Alergi / Pantangan Makan', 'placeholder' => 'Kosongkan bila tidak ada'])
                </fieldset>

                {{-- C. ORANG TUA / WALI --}}
                <fieldset>
                    <div class="section-title">C. Orang Tua / Wali</div>

                    @foreach (['father' => ['1. Ayah', 'Ayah'], 'mother' => ['2. Ibu', 'Ibu'], 'guardian' => ['3. Wali', 'Wali']] as $who => [$title, $short])
                        <div class="sub-legend">{{ $title }}</div>
                        @if ($who === 'guardian')
                            <div class="hint" style="margin:0 0 10px">Isi hanya bila santri didaftarkan oleh wali selain ayah/ibu kandung.</div>
                        @endif

                        @include('ppdb._field', ['name' => "{$who}_name", 'label' => "Nama {$short}"])
                        @include('ppdb._field', ['name' => "{$who}_nik", 'label' => 'NIK', 'extra' => 'maxlength="32" inputmode="numeric"'])

                        <div class="grid-2">
                            @include('ppdb._field', ['name' => "{$who}_birth_place", 'label' => 'Tempat Lahir'])
                            @include('ppdb._field', ['name' => "{$who}_birth_date", 'label' => 'Tanggal Lahir', 'type' => 'date'])
                        </div>

                        <div class="grid-2">
                            <div>
                                <label for="{{ $who }}_education">Pendidikan Terakhir</label>
                                <select id="{{ $who }}_education" name="{{ $who }}_education">
                                    <option value="">Pilih</option>
                                    @foreach ($psb['education_options'] as $edu)
                                        <option value="{{ $edu }}" @selected(old("{$who}_education") === $edu)>{{ $edu }}</option>
                                    @endforeach
                                </select>
                                @error("{$who}_education") <div class="error-text">{{ $message }}</div> @enderror
                            </div>
                            @include('ppdb._field', ['name' => "{$who}_occupation", 'label' => 'Pekerjaan'])
                        </div>

                        <label>Penghasilan per Bulan</label>
                        <div class="radio-row">
                            @foreach ($psb['income_options'] as $value => $text)
                                <label>
                                    <input type="radio" name="{{ $who }}_income" value="{{ $value }}" @checked(old("{$who}_income") === $value)>
                                    {{ $text }}
                                </label>
                            @endforeach
                        </div>
                        @error("{$who}_income") <div class="error-text">{{ $message }}</div> @enderror

                        @include('ppdb._field', ['name' => "{$who}_address", 'label' => 'Alamat'])
                        @include('ppdb._field', ['name' => "{$who}_phone", 'label' => 'No. Telp / HP', 'type' => 'tel'])
                    @endforeach
                </fieldset>

                <fieldset>
                    <div class="section-title">Catatan Tambahan</div>
                    <textarea name="notes" placeholder="Opsional — hal lain yang perlu diketahui sekolah.">{{ old('notes') }}</textarea>
                </fieldset>

                <button type="submit" class="btn btn-primary">Kirim Pendaftaran</button>
            </form>
        </div>
    </div>
</body>
</html>
