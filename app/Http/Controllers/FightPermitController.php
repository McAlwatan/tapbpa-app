<?php

namespace App\Http\Controllers;

use App\Models\FightNight;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FightPermitController extends Controller
{
    /** FGT-12: Printable official fight permit (owner promoter or office staff). */
    public function show(Request $request, FightNight $fightNight): View
    {
        $user = $request->user();
        abort_unless($fightNight->user_id === $user->id || $user->role->isOffice(), 403);
        abort_unless(filled($fightNight->permit_number), 404);

        $fightNight->load(['user:id,name', 'organisation', 'bouts', 'invoice']);

        return view('fights.permit', ['fightNight' => $fightNight]);
    }

    /** FGT-15: Public permit verification by permit number (exposes ONLY public-safe permit details). */
    public function verify(string $permitNumber): View
    {
        $fightNight = FightNight::with(['user:id,name', 'organisation', 'bouts'])
            ->where('permit_number', $permitNumber)
            ->first();

        return view('fights.verify-permit', [
            'permitNumber' => $permitNumber,
            'fightNight' => $fightNight,
        ]);
    }
}
