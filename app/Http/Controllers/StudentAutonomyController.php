<?php

namespace App\Http\Controllers;

use App\Services\StudentAutonomy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentAutonomyController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isTutor() && StudentAutonomy::available(), 404);
        $user = $request->user();
        $transfers = DB::table('student_autonomy_transfers')->whereNull('accepted_at')->where('expires_at', '>', now())
            ->where(fn ($query) => $query->where('requester_id', $user->id)->orWhere('recipient_id', $user->id))
            ->latest('id')->simplePaginate(12);

        $eligible = $user->childProfiles()->where('age', 18)->whereNull('autonomous_at')->orderBy('id')->get(['id', 'name']);

        return view('child-profiles.autonomy', compact('user', 'transfers', 'eligible'));
    }

    public function decide(Request $request, int $transfer, StudentAutonomy $autonomy): RedirectResponse
    {
        abort_unless($request->user()->isTutor() && StudentAutonomy::available(), 404);
        $input = $request->validate([
            'decision' => ['required', 'in:confirm,cancel,accept'],
            'consent' => ['accepted'], 'password' => ['required', 'current_password'],
        ]);
        $autonomy->decide($request->user(), $transfer, $input['decision']);
        $request->session()->regenerate(true);

        return redirect()->route('student.autonomy')->with('success', 'Solicitud actualizada.');
    }
}
