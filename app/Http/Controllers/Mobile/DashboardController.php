<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\ScoreSheet;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $sheets = $this->sheetsQuery()
            ->withCount('rows')
            ->latest('id')
            ->get();

        return view('mobile.dashboard', [
            'sheets' => $sheets,
            'user' => Auth::user(),
        ]);
    }

    public function profile(): View
    {
        return view('mobile.profil', ['user' => Auth::user()]);
    }

    /**
     * Daftar santri yang diampu, dikelompokkan per rombel.
     */
    public function students(): View
    {
        $sheets = $this->sheetsQuery()->with('rombel.students')->get();

        $rombels = $sheets
            ->pluck('rombel')
            ->filter()
            ->unique('id')
            ->values();

        return view('mobile.santri', ['rombels' => $rombels]);
    }

    /**
     * Lembar milik guru yang login. Super admin melihat seluruhnya.
     */
    protected function sheetsQuery()
    {
        $user = Auth::user();

        return ScoreSheet::query()
            ->with(['subject', 'rombel'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('tutor_id', $user->id));
    }
}
