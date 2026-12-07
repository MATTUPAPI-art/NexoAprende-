<?php

namespace App\Http\Controllers;

use App\Models\ProfessionalProfile;
use App\Services\QuestionnaireImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfessionalPhotoController extends Controller
{
    public static function path(ProfessionalProfile $profile): string
    {
        return 'professional-photos/'.$profile->id.'.webp';
    }

    public function show(Request $request): StreamedResponse
    {
        $path = self::path($this->profile($request));
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, 'perfil.webp', ['Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function store(Request $request, QuestionnaireImageService $images): RedirectResponse
    {
        $profile = $this->profile($request);
        $temp = $images->store($images->uploadedImage($request), professionalPhoto: true);
        try {
            DB::transaction(function () use ($profile, $temp): void {
                $locked = ProfessionalProfile::query()->where('user_id', $profile->user_id)->lockForUpdate()->findOrFail($profile->id);
                if (!Storage::disk('local')->move($temp, self::path($locked))) {
                    throw ValidationException::withMessages(['image' => 'No se pudo guardar la fotografía.']);
                }
            });
        } finally {
            $images->delete($temp);
        }

        return redirect()->route('professional.profile.edit')->with('success', 'Fotografía actualizada.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        DB::transaction(function () use ($profile): void {
            $locked = ProfessionalProfile::query()->where('user_id', $profile->user_id)->lockForUpdate()->findOrFail($profile->id);
            $disk = Storage::disk('local');
            $path = self::path($locked);
            if ($disk->exists($path) && !$disk->delete($path)) {
                throw ValidationException::withMessages(['image' => 'No se pudo retirar la fotografía.']);
            }
        });

        return redirect()->route('professional.profile.edit')->with('success', 'Fotografía retirada.');
    }

    private function profile(Request $request): ProfessionalProfile
    {
        abort_unless($request->user()->isProfessional(), 403);

        return $request->user()->professionalProfile()->firstOrFail();
    }
}
