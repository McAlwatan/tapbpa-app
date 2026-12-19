<?php

namespace App\Http\Controllers;

use App\Models\BoxerTrip;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoxerTripController extends Controller
{
    /** M10 (BOX-04): Printable confirmation for a boxer's international trip abroad. */
    public function confirmation(Request $request, BoxerTrip $boxerTrip): View
    {
        $user = $request->user();
        abort_unless($boxerTrip->user_id === $user->id || $user->role->isOffice(), 403);
        abort_unless(filled($boxerTrip->confirmation_number), 404);

        $boxerTrip->load(['agent:id,name', 'boxer', 'invoice']);

        return view('trips.confirmation', ['trip' => $boxerTrip]);
    }
}
