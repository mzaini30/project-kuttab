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
            <span class="pill">Kode akses: {{ $code->code }}</span>
            <h1>Formulir Pendaftaran Santri Baru</h1>
            <p class="lead">Isi data berikut dengan lengkap dan benar. Data akan ditinjau admin sebelum resmi terdaftar.</p>

            @if ($errors->any())
                <div class="alert alert-error">
                    Beberapa data belum lengkap/benar. Silakan periksa kembali isian di bawah.
                </div>
            @endif

            <form method="POST" action="{{ route('ppdb.store') }}" class="form">
                @csrf

                <fieldset>
                    <legend>Data Calon Santri</legend>

                    <label for="name">Nama Lengkap *</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required>
                    @error('name') <div class="error-text">{{ $message }}</div> @enderror

                    <div class="grid-2">
                        <div>
                            <label for="nickname">Nama Panggilan</label>
                            <input type="text" id="nickname" name="nickname" value="{{ old('nickname') }}">
                        </div>
                        <div>
                            <label for="gender">Jenis Kelamin *</label>
                            <select id="gender" name="gender" required>
                                <option value="">Pilih</option>
                                <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                            </select>
                        </div>
                    </div>
                    @error('gender') <div class="error-text">{{ $message }}</div> @enderror

                    <div class="grid-2">
                        <div>
                            <label for="birth_place">Tempat Lahir</label>
                            <input type="text" id="birth_place" name="birth_place" value="{{ old('birth_place') }}">
                        </div>
                        <div>
                            <label for="birth_date">Tanggal Lahir</label>
                            <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date') }}">
                        </div>
                    </div>

                    <label for="nik">NIK</label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik') }}" maxlength="32">

                    <label for="address">Alamat</label>
                    <input type="text" id="address" name="address" value="{{ old('address') }}">

                    <label for="previous_school">Asal Sekolah / TK</label>
                    <input type="text" id="previous_school" name="previous_school" value="{{ old('previous_school') }}">

                    <div class="grid-2">
                        <div>
                            <label for="registration_class">Mendaftar untuk Kelas</label>
                            <input type="text" id="registration_class" name="registration_class"
                                   value="{{ old('registration_class') }}" placeholder="mis. Kuttab Awwal">
                        </div>
                        <div>
                            <label for="campus_id">Kampus / Rumah Belajar</label>
                            <select id="campus_id" name="campus_id">
                                <option value="">Pilih</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected((string) old('campus_id') === (string) $campus->id)>
                                        {{ $campus->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Data Ayah</legend>
                    <label for="father_name">Nama Ayah</label>
                    <input type="text" id="father_name" name="father_name" value="{{ old('father_name') }}">
                    <div class="grid-2">
                        <div>
                            <label for="father_phone">No. HP Ayah</label>
                            <input type="tel" id="father_phone" name="father_phone" value="{{ old('father_phone') }}">
                        </div>
                        <div>
                            <label for="father_occupation">Pekerjaan Ayah</label>
                            <input type="text" id="father_occupation" name="father_occupation" value="{{ old('father_occupation') }}">
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Data Ibu</legend>
                    <label for="mother_name">Nama Ibu</label>
                    <input type="text" id="mother_name" name="mother_name" value="{{ old('mother_name') }}">
                    <div class="grid-2">
                        <div>
                            <label for="mother_phone">No. HP Ibu</label>
                            <input type="tel" id="mother_phone" name="mother_phone" value="{{ old('mother_phone') }}">
                        </div>
                        <div>
                            <label for="mother_occupation">Pekerjaan Ibu</label>
                            <input type="text" id="mother_occupation" name="mother_occupation" value="{{ old('mother_occupation') }}">
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Data Wali (bila bukan ayah/ibu)</legend>
                    <div class="hint">Isi hanya bila santri didaftarkan oleh wali selain ayah/ibu kandung.</div>
                    <div class="grid-2">
                        <div>
                            <label for="guardian_name">Nama Wali</label>
                            <input type="text" id="guardian_name" name="guardian_name" value="{{ old('guardian_name') }}">
                        </div>
                        <div>
                            <label for="guardian_phone">No. HP Wali</label>
                            <input type="tel" id="guardian_phone" name="guardian_phone" value="{{ old('guardian_phone') }}">
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Catatan Tambahan</legend>
                    <textarea name="notes" placeholder="Opsional — mis. riwayat kesehatan, kebutuhan khusus, dsb.">{{ old('notes') }}</textarea>
                </fieldset>

                <button type="submit" class="btn btn-primary">Kirim Pendaftaran</button>
            </form>
        </div>
    </div>
</body>
</html>
