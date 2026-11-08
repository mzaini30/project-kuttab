<?php

namespace App\Http\Controllers;

use App\Models\Campus;
use App\Models\RegistrationAccessCode;
use App\Models\StudentRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Formulir pendaftaran santri baru (PPDB) publik — terkunci di belakang
 * kode akses yang diberikan admin lewat WhatsApp setelah pembayaran
 * pendaftaran diterima. Lihat App\Http\Middleware\EnsurePpdbAccess.
 */
class PpdbController extends Controller
{
    public function gate(): View
    {
        return view('ppdb.gate', [
            'adminWhatsapp' => config('ppdb.admin_whatsapp'),
            'psb' => config('ppdb'),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ], [], ['code' => 'Kode akses']);

        $code = RegistrationAccessCode::where('code', strtoupper(trim($data['code'])))->first();

        if (! $code || ! $code->isUsable()) {
            return back()
                ->withErrors(['code' => 'Kode akses tidak valid, sudah dipakai, atau kedaluwarsa. Silakan hubungi admin.'])
                ->withInput();
        }

        $request->session()->put('ppdb_code_id', $code->id);

        return redirect()->route('ppdb.form');
    }

    public function form(Request $request): View
    {
        $code = RegistrationAccessCode::find($request->session()->get('ppdb_code_id'));

        return view('ppdb.form', [
            'code' => $code,
            'campuses' => Campus::orderBy('name')->get(),
            'psb' => config('ppdb'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $code = RegistrationAccessCode::find($request->session()->get('ppdb_code_id'));

        // Isian mengikuti Formulir PSB cetak (docs/Formulir PSB 2027-2028.pdf).
        $parentRules = [];
        foreach (['father', 'mother', 'guardian'] as $who) {
            $parentRules += [
                "{$who}_name" => ['nullable', 'string', 'max:255'],
                "{$who}_nik" => ['nullable', 'string', 'max:32'],
                "{$who}_birth_place" => ['nullable', 'string', 'max:255'],
                "{$who}_birth_date" => ['nullable', 'date', 'before:today'],
                "{$who}_education" => ['nullable', Rule::in(config('ppdb.education_options'))],
                "{$who}_occupation" => ['nullable', 'string', 'max:255'],
                "{$who}_income" => ['nullable', Rule::in(array_keys(config('ppdb.income_options')))],
                "{$who}_address" => ['nullable', 'string', 'max:255'],
                "{$who}_phone" => ['nullable', 'string', 'max:32'],
            ];
        }

        $data = $request->validate([
            // A. Identitas anak
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:32'],
            'nickname' => ['nullable', 'string', 'max:255'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'gender' => ['required', 'in:L,P'],
            'child_order' => ['nullable', 'integer', 'min:1', 'max:30'],
            'height_cm' => ['nullable', 'integer', 'min:30', 'max:250'],
            'blood_type' => ['nullable', Rule::in(config('ppdb.blood_types'))],
            'campus_id' => ['nullable', 'exists:campuses,id'],
            // B. Kondisi anak
            'birth_weight' => ['nullable', 'string', 'max:32'],
            'medical_history' => ['nullable', 'string', 'max:2000'],
            'immunizations' => ['nullable', 'string', 'max:255'],
            'allergies' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + $parentRules, [], [
            'name' => 'Nama lengkap',
            'gender' => 'Jenis kelamin',
            'birth_date' => 'Tanggal lahir',
            'child_order' => 'Anak ke',
            'height_cm' => 'Tinggi badan',
            'blood_type' => 'Golongan darah',
        ]);

        if (! $code || ! $code->isUsable()) {
            $request->session()->forget('ppdb_code_id');

            return redirect()->route('ppdb.gate')
                ->withErrors(['code' => 'Sesi kode akses sudah berakhir, silakan masukkan kembali.']);
        }

        $registration = DB::transaction(function () use ($data, $code) {
            $code = RegistrationAccessCode::query()->lockForUpdate()->find($code->id);
            if (! $code || ! $code->isUsable()) {
                throw ValidationException::withMessages(['code' => 'Kode akses sudah dipakai atau kedaluwarsa.']);
            }

            $registration = StudentRegistration::create($data + [
                'registration_access_code_id' => $code->id,
            ]);

            $code->update(['status' => 'terpakai', 'used_at' => now()]);

            return $registration;
        });

        $request->session()->forget('ppdb_code_id');
        $request->session()->flash('ppdb_registration_id', $registration->id);

        return redirect()->route('ppdb.success');
    }

    public function success(Request $request): View|RedirectResponse
    {
        $registrationId = $request->session()->get('ppdb_registration_id');
        $registration = $registrationId ? StudentRegistration::find($registrationId) : null;

        if (! $registration) {
            return redirect()->route('ppdb.gate');
        }

        return view('ppdb.success', [
            'registration' => $registration,
            'adminWhatsapp' => config('ppdb.admin_whatsapp'),
        ]);
    }
}
