@php
    $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true' : '';
    $chev = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Formulir Pendaftaran Santri Baru — Kuttab Baitul Izzah</title>
    @include('ppdb._style')
</head>
<body>
    @include('ppdb._nav')

    <main id="konten" class="page">
        <div class="container narrow">
            <div class="card card-elevated">
                @include('ppdb._kop')
                <span class="pill"><span class="dot"></span>Kode akses: {{ $code->code }} · Tahun Pelajaran {{ $psb['academic_year'] }}</span>
                <h1>Formulir Pendaftaran Santri Baru</h1>
                <p class="lead">Isi data dengan lengkap dan benar. Kolom bertanda <span class="req-star" style="color:var(--danger)">*</span> wajib diisi. Data ditinjau admin sebelum santri resmi terdaftar.</p>

                <details class="info-toggle">
                    <summary>Lihat syarat pendaftaran, pembiayaan &amp; jadwal {!! $chev !!}</summary>
                    @include('ppdb._info')
                </details>

                @if ($errors->any())
                    <div class="alert alert-error" role="alert">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v4M12 16h.01M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20z"/></svg>
                        <div>
                            Beberapa data belum lengkap/benar. Silakan periksa kembali:
                            <ul>
                                @foreach ($errors->messages() as $field => $messages)
                                    <li><a href="#{{ $field }}">{{ $messages[0] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            </div>

            <nav class="form-steps" aria-label="Bagian formulir">
                <a href="#bagian-a"><b>A</b>Identitas Anak</a>
                <a href="#bagian-b"><b>B</b>Kondisi Anak</a>
                <a href="#bagian-c"><b>C</b>Orang Tua / Wali</a>
            </nav>

            <form method="POST" action="{{ route('ppdb.store') }}" data-loading-form>
                @csrf

                {{-- A. IDENTITAS ANAK --}}
                <fieldset class="section" id="bagian-a">
                    <legend class="section-title"><span class="no">A</span>Identitas Anak</legend>

                    @include('ppdb._field', ['name' => 'name', 'label' => 'Nama Lengkap', 'required' => true, 'extra' => 'maxlength="255"'])
                    <div class="grid-2">
                        @include('ppdb._field', ['name' => 'nik', 'label' => 'NIK', 'placeholder' => '16 digit sesuai KK', 'extra' => 'maxlength="32" inputmode="numeric"'])
                        @include('ppdb._field', ['name' => 'nickname', 'label' => 'Nama Panggilan'])
                    </div>

                    <div class="grid-2">
                        @include('ppdb._field', ['name' => 'birth_place', 'label' => 'Tempat Lahir'])
                        @include('ppdb._field', ['name' => 'birth_date', 'label' => 'Tanggal Lahir', 'fieldType' => 'date'])
                    </div>

                    @include('ppdb._field', ['name' => 'address', 'label' => 'Alamat', 'autocomplete' => 'street-address'])

                    <div class="grid-2">
                        <div>
                            <label for="gender">Jenis Kelamin <span class="req-star" aria-hidden="true">*</span></label>
                            <select id="gender" name="gender" required {{ $invalid('gender') }}>
                                <option value="">Pilih</option>
                                <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                            </select>
                            @error('gender') <div class="error-text" role="alert">{{ $message }}</div> @enderror
                        </div>
                        @include('ppdb._field', ['name' => 'child_order', 'label' => 'Anak ke', 'fieldType' => 'number', 'extra' => 'min="1" max="30" inputmode="numeric"'])
                    </div>

                    <div class="grid-2">
                        @include('ppdb._field', ['name' => 'height_cm', 'label' => 'Tinggi Badan (cm)', 'fieldType' => 'number', 'extra' => 'min="30" max="250" inputmode="numeric"'])
                        <div>
                            <label for="blood_type">Golongan Darah</label>
                            <select id="blood_type" name="blood_type" {{ $invalid('blood_type') }}>
                                <option value="">Belum diketahui</option>
                                @foreach ($psb['blood_types'] as $bloodType)
                                    <option value="{{ $bloodType }}" @selected(old('blood_type') === $bloodType)>{{ $bloodType }}</option>
                                @endforeach
                            </select>
                            @error('blood_type') <div class="error-text" role="alert">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    @if ($campuses->isNotEmpty())
                        <label for="campus_id">Kampus Pilihan</label>
                        <select id="campus_id" name="campus_id" {{ $invalid('campus_id') }}>
                            <option value="">Pilih</option>
                            @foreach ($campuses as $campus)
                                <option value="{{ $campus->id }}" @selected((string) old('campus_id') === (string) $campus->id)>
                                    {{ $campus->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('campus_id') <div class="error-text" role="alert">{{ $message }}</div> @enderror
                    @endif
                </fieldset>

                {{-- B. KONDISI ANAK --}}
                <fieldset class="section" id="bagian-b">
                    <legend class="section-title"><span class="no">B</span>Kondisi Anak</legend>

                    @include('ppdb._field', ['name' => 'birth_weight', 'label' => 'Berat Badan saat Lahir', 'placeholder' => 'mis. 3,2 kg'])

                    <label for="medical_history">Penyakit Berat / Cacat Fisik yang Pernah Diderita</label>
                    <textarea id="medical_history" name="medical_history" placeholder="Kosongkan bila tidak ada" {{ $invalid('medical_history') }}>{{ old('medical_history') }}</textarea>
                    @error('medical_history') <div class="error-text" role="alert">{{ $message }}</div> @enderror

                    @include('ppdb._field', ['name' => 'immunizations', 'label' => 'Imunisasi yang Diterima', 'placeholder' => 'mis. BCG, Polio, DPT, Campak, Hepatitis B'])
                    @include('ppdb._field', ['name' => 'allergies', 'label' => 'Alergi / Pantangan Makan', 'placeholder' => 'Kosongkan bila tidak ada'])
                </fieldset>

                {{-- C. ORANG TUA / WALI --}}
                <fieldset class="section" id="bagian-c">
                    <legend class="section-title"><span class="no">C</span>Orang Tua / Wali</legend>

                    @php
                        $guardianFilled = collect(old())->keys()->contains(fn ($k) => str_starts_with($k, 'guardian_') && filled(old($k)))
                            || collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'guardian_'));
                    @endphp
                    @foreach (['father' => ['1. Ayah', 'Ayah'], 'mother' => ['2. Ibu', 'Ibu'], 'guardian' => ['3. Wali', 'Wali']] as $who => [$title, $short])
                        @if ($who === 'guardian')
                            <details class="guardian-toggle" @if ($guardianFilled) open @endif>
                                <summary>
                                    <span><strong>{{ $title }}</strong><small>Opsional — isi bila santri didaftarkan oleh wali selain ayah/ibu kandung.</small></span>
                                    {!! $chev !!}
                                </summary>
                        @endif
                        <div class="parent-block">
                            @if ($who !== 'guardian')
                                <div class="sub-legend">{{ $title }}</div>
                            @endif

                            @include('ppdb._field', ['name' => "{$who}_name", 'label' => "Nama {$short}"])

                            <div class="grid-2">
                                @include('ppdb._field', ['name' => "{$who}_nik", 'label' => 'NIK', 'extra' => 'maxlength="32" inputmode="numeric"'])
                                @include('ppdb._field', ['name' => "{$who}_phone", 'label' => 'No. Telp / HP', 'fieldType' => 'tel', 'placeholder' => '08…', 'extra' => 'inputmode="tel"'])
                            </div>

                            <div class="grid-2">
                                @include('ppdb._field', ['name' => "{$who}_birth_place", 'label' => 'Tempat Lahir'])
                                @include('ppdb._field', ['name' => "{$who}_birth_date", 'label' => 'Tanggal Lahir', 'fieldType' => 'date'])
                            </div>

                            <div class="grid-2">
                                <div>
                                    <label for="{{ $who }}_education">Pendidikan Terakhir</label>
                                    <select id="{{ $who }}_education" name="{{ $who }}_education" {{ $invalid("{$who}_education") }}>
                                        <option value="">Pilih</option>
                                        @foreach ($psb['education_options'] as $edu)
                                            <option value="{{ $edu }}" @selected(old("{$who}_education") === $edu)>{{ $edu }}</option>
                                        @endforeach
                                    </select>
                                    @error("{$who}_education") <div class="error-text" role="alert">{{ $message }}</div> @enderror
                                </div>
                                @include('ppdb._field', ['name' => "{$who}_occupation", 'label' => 'Pekerjaan'])
                            </div>

                            <fieldset class="plain">
                                <legend class="field-legend">Penghasilan per Bulan</legend>
                                <div class="radio-row">
                                    @foreach ($psb['income_options'] as $value => $text)
                                        <label class="radio-chip">
                                            <input type="radio" name="{{ $who }}_income" value="{{ $value }}" @checked(old("{$who}_income") === $value)>
                                            <span>{{ $text }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error("{$who}_income") <div class="error-text" role="alert">{{ $message }}</div> @enderror
                            </fieldset>

                            @include('ppdb._field', ['name' => "{$who}_address", 'label' => 'Alamat'])
                        </div>
                        @if ($who === 'guardian')
                            </details>
                        @endif
                    @endforeach
                </fieldset>

                <fieldset class="section">
                    <legend class="section-title"><span class="no" style="background:var(--gold-400);color:var(--green-900)">+</span>Catatan Tambahan</legend>
                    <label for="notes" class="sr-only">Catatan tambahan</label>
                    <textarea id="notes" name="notes" placeholder="Opsional — hal lain yang perlu diketahui sekolah.">{{ old('notes') }}</textarea>
                </fieldset>

                <div class="submit-bar">
                    <button type="submit" class="btn btn-primary btn-block" data-loading-text="Mengirim pendaftaran…">
                        Kirim Pendaftaran
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/></svg>
                    </button>
                </div>
            </form>
        </div>
    </main>

    @include('ppdb._loading-script')
</body>
</html>
