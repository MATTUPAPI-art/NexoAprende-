<?php

namespace App\Http\Controllers;

use App\Models\ProfessionalProfile;
use App\Models\ProfessionalTemplate;
use App\Services\ProfessionalTemplates;
use App\Services\QuestionnairePublishing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfessionalTemplateController extends Controller
{
    public function index(Request $request, ProfessionalTemplates $templates)
    {
        $profile = $this->professional($request);
        $catalog = $templates->visible()->latest('id')->simplePaginate(20);
        $drafts = $profile->questionnaires()->doesntHave('assignments')->has('questions')->latest('id')->simplePaginate(20, ['*'], 'drafts');

        return view('templates.index', compact('catalog', 'drafts', 'profile'));
    }

    public function review(Request $request, int $questionnaire, QuestionnairePublishing $publishing)
    {
        $draft = $this->professional($request)->questionnaires()->doesntHave('assignments')->findOrFail($questionnaire)->load('questions.options');
        $content = $publishing->snapshot($draft)['content'];
        $revision = $publishing->fingerprint($draft);

        return view('templates.review', compact('draft', 'content', 'revision'));
    }

    public function publish(Request $request, int $questionnaire, ProfessionalTemplates $templates)
    {
        $author = $this->professional($request);
        $input = $request->validate(['confirmed' => 'accepted', 'images' => 'sometimes|accepted', 'revision' => 'required|string|size:64']);
        $template = $templates->publish($author, $questionnaire, $input['revision'], isset($input['images']));

        return redirect()->route('professional.templates.show', $template);
    }

    public function show(Request $request, int $template, ProfessionalTemplates $templates)
    {
        $profile = $this->professional($request);
        $record = $templates->visible()->findOrFail($template);
        $content = $record->content;

        return view('templates.show', compact('record', 'content', 'profile'));
    }

    public function copy(Request $request, int $template, ProfessionalTemplates $templates)
    {
        $draft = $templates->duplicate($this->professional($request), $template);

        return redirect()->route('professional.questionnaires.builder', $draft);
    }

    public function media(Request $request, int $template, string $asset, ProfessionalTemplates $templates)
    {
        $this->professional($request);
        $path = $templates->visible()->findOrFail($template)->assets[$asset] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'plantilla.webp', ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function withdraw(Request $request, int $template)
    {
        $profile = $this->professional($request, verified: false);
        $record = ProfessionalTemplate::where('professional_profile_id', $profile->id)->findOrFail($template);
        ProfessionalTemplate::whereKey($record)->whereNull('withdrawn_at')->update(['withdrawn_at' => now()]);

        return redirect()->route('professional.dashboard');
    }

    private function professional(Request $request, bool $verified = true): ProfessionalProfile
    {
        abort_unless($request->user()->isProfessional() && ProfessionalTemplate::available(), 404);
        $profile = $request->user()->professionalProfile()->firstOrFail();
        abort_if($verified && !$profile->verified, 403, 'El catálogo requiere credenciales profesionales verificadas.');

        return $profile;
    }
}
