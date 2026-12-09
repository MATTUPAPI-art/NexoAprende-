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
        return $this->stream($this->profile($request));
    }

    public static function hasPhoto(ProfessionalProfile $profile): bool
    {
        return Storage::disk('local')->exists(self::path($profile));
    }

    private static function sharingPath(ProfessionalProfile $profile): string
    {
        return 'professional-photos/'.$profile->id.'.linked-only';
    }

    public static function shared(ProfessionalProfile $profile): bool
    {
        return self::hasPhoto($profile) && Storage::disk('local')->exists(self::sharingPath($profile));
    }

    public function sharing(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        $enabled = $request->validate(['share_photo' => ['required', 'boolean']])['share_photo'];
        DB::transaction(function () use ($profile, $enabled): void {
            $locked = ProfessionalProfile::query()->lockForUpdate()->findOrFail($profile->id);
            abort_if($enabled && !self::hasPhoto($locked), 422);
            $disk = Storage::disk('local');
            $path = self::sharingPath($locked);
            $saved = $enabled ? $disk->put($path, 'linked-only') : (!$disk->exists($path) || $disk->delete($path));
            abort_unless($saved, 503);
        });

        return redirect()->route('professional.profile.edit')->with('success', 'Visibilidad de la fotografía actualizada.');
    }

    public function linked(Request $request, int $childProfile, int $professionalProfile): StreamedResponse
    {
        $professional = ProfessionalAccessController::linkedProfile($request, $childProfile, $professionalProfile);
        abort_unless(self::shared($professional), 404);

        return $this->stream($professional);
    }

    private function stream(ProfessionalProfile $profile): StreamedResponse
    {
        $path = self::path($profile);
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
            $sharing = self::sharingPath($locked);
            if ($disk->exists($sharing) && !$disk->delete($sharing)) {
                throw ValidationException::withMessages(['image' => 'No se pudo retirar el permiso de la fotografía.']);
            }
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
