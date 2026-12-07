<?php

namespace App\Http\Controllers;

use App\Models\ProfessionalProfile;
use App\Models\User;
use App\Services\ActivityCatalog;
use App\Services\StudentAutonomy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdministrationController extends Controller
{
    private const INCIDENTS = ['availability' => 'Disponibilidad', 'access' => 'Acceso', 'content' => 'Contenido'];

    public function index(): View
    {
        $available = Schema::hasTable('administrative_events');
        $counts = User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
        $users = User::query()->select('id', 'name', 'email', 'role', ...($available ? ['suspended_at'] : []))
            ->orderBy('id')->simplePaginate(20);
        $reviews = $available ? ProfessionalProfile::whereNotNull('verification_requested_at')->orderBy('verification_requested_at')
            ->simplePaginate(12, ['*'], 'reviews') : collect();
        $catalog = ActivityCatalog::ITEMS;
        $settings = $available ? DB::table('educational_activity_settings')->get()->keyBy('activity_code') : collect();
        $incidents = $available ? DB::table('administrative_incidents')->latest('id')->simplePaginate(12, ['*'], 'incidents') : collect();
        $audit = $available ? DB::table('administrative_events')->latest('id')->simplePaginate(20, ['*'], 'audit') : collect();
        $categories = self::INCIDENTS;

        return view('admin.dashboard', compact('available', 'counts', 'users', 'reviews', 'catalog', 'settings', 'incidents', 'audit', 'categories'));
    }

    public function account(Request $request, int $user): RedirectResponse
    {
        $this->ensureAvailable();
        $data = $request->validate(['decision' => ['required', 'in:suspend,restore,role'],
            'role' => ['required_if:decision,role', 'nullable', 'in:tutor,professional'],
            'specialty' => ['nullable', 'string', 'max:100'], 'license_number' => ['nullable', 'string', 'max:80']]);
        DB::transaction(function () use ($request, $user, $data): void {
            $target = User::query()->lockForUpdate()->findOrFail($user);
            abort_if($target->isAdministrator() || $target->is($request->user()), 403);
            $patch = match ($data['decision']) {
                'suspend' => $target->isSuspended() ? [] : ['suspended_at' => now()],
                'restore' => $target->isSuspended() ? ['suspended_at' => null] : [],
                'role' => $this->changeRole($target, $data),
            };
            if (!$patch) {
                return;
            }
            $target->forceFill($patch + ['access_revision' => (int) $target->access_revision + 1, 'remember_token' => Str::random(60)])->save();
            $this->audit($request, 'account.'.$data['decision'], 'user:'.$target->id);
        });

        return $this->done();
    }

    public function verify(Request $request, int $professional): RedirectResponse
    {
        $this->ensureAvailable();
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'revision' => ['required', 'string', 'size:64']]);
        DB::transaction(function () use ($request, $professional, $data): void {
            $profile = ProfessionalProfile::query()->lockForUpdate()->findOrFail($professional);
            abort_unless($profile->verification_requested_at && hash_equals($profile->verificationRevision(), $data['revision']), 409);
            $profile->forceFill(['verified' => $data['decision'] === 'approve', 'verification_requested_at' => null,
                'verification_reviewed_at' => now()])->save();
            $this->audit($request, 'verification.'.$data['decision'], 'professional:'.$profile->id);
        });

        return $this->done();
    }

    public function offerAutonomy(Request $request, StudentAutonomy $autonomy): RedirectResponse
    {
        $this->ensureAvailable();
        abort_unless(StudentAutonomy::available(), 503);
        $input = $request->validate(['profile_id' => ['required', 'integer', 'min:1'],
            'recipient_id' => ['required', 'integer', 'min:1'], 'verified' => ['accepted']]);

        DB::transaction(function () use ($request, $autonomy, $input): void {
            $autonomy->offer((int) $input['profile_id'], (int) $input['recipient_id']);
            $this->audit($request, 'autonomy.offer', 'transfer-profile:'.(int) $input['profile_id']);
        });

        return $this->done();
    }

    public function activity(Request $request, string $activity): RedirectResponse
    {
        $this->ensureAvailable();
        abort_unless(isset(ActivityCatalog::ITEMS[$activity]), 404);
        $input = $request->validate(['enabled' => ['required', 'boolean'], 'guidance' => ['nullable', 'string', 'max:240']]);
        DB::transaction(function () use ($request, $activity, $input): void {
            DB::table('educational_activity_settings')->upsert([['activity_code' => $activity, 'enabled' => (bool) $input['enabled'],
                'guidance' => $input['guidance'] ?? null, 'created_at' => now(), 'updated_at' => now()]],
                ['activity_code'], ['enabled', 'guidance', 'updated_at']);
            $this->audit($request, 'activity.configure', $activity);
        });

        return $this->done();
    }

    public function incident(Request $request, ?int $incident = null): RedirectResponse
    {
        $this->ensureAvailable();
        DB::transaction(function () use ($request, $incident): void {
            if ($incident === null) {
                $input = $request->validate(['category' => ['required', Rule::in(array_keys(self::INCIDENTS))]]);
                $incident = DB::table('administrative_incidents')->insertGetId(['category' => $input['category'], 'created_at' => now(), 'updated_at' => now()]);
                $this->audit($request, 'incident.open', 'incident:'.$incident);
            } elseif (DB::table('administrative_incidents')->where('id', $incident)->where('state', 'open')->update(['state' => 'closed', 'updated_at' => now()])) {
                $this->audit($request, 'incident.close', 'incident:'.$incident);
            }
        });

        return $this->done();
    }

    private function changeRole(User $target, array $data): array
    {
        $role = $data['role'];
        if ($target->role === $role) {
            return [];
        }
        abort_if($target->childProfiles()->exists() || $target->professionalProfile()->exists(), 409,
            'Esta cuenta tiene datos vinculados y requiere una transición revisada.');
        if ($role === 'professional') {
            $identity = validator($data, ['specialty' => ['required', 'string', 'max:100'],
                'license_number' => ['required', 'string', 'max:80', 'unique:professional_profiles,license_number']])->validate();
            $target->professionalProfile()->create($identity);
        }

        return ['role' => $role];
    }

    private function audit(Request $request, string $action, string $subject): void
    {
        DB::table('administrative_events')->insert(['actor_id' => $request->user()->id,
            'action' => $action, 'subject' => $subject, 'created_at' => now()]);
    }

    private function ensureAvailable(): void
    {
        abort_unless(Schema::hasTable('administrative_events'), 503);
    }

    private function done(): RedirectResponse
    {
        return redirect()->route('admin.dashboard')->with('success', 'Operación registrada.');
    }
}
