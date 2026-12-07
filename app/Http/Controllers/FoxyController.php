<?php

namespace App\Http\Controllers;

use App\Services\FoxyGuide;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FoxyController extends Controller
{
    public function show(Request $request): View
    {
        $this->authorizeAdult($request);

        return $this->render();
    }

    public function help(Request $request, FoxyGuide $guide): View
    {
        $this->authorizeAdult($request);
        $data = $request->validate(['scenario' => ['required', 'string', Rule::in(array_keys(FoxyGuide::SITUATIONS))]]);

        return $this->render($guide->answer($data['scenario']), $data['scenario']);
    }

    private function authorizeAdult(Request $request): void
    {
        abort_unless(!$request->session()->has('student.supervision')
            && ($request->user()->isTutor() || $request->user()->isProfessional()), 403);
    }

    private function render(?array $answer = null, ?string $scenario = null): View
    {
        return view('foxy.guide', ['situations' => FoxyGuide::SITUATIONS, 'answer' => $answer, 'scenario' => $scenario]);
    }
}
