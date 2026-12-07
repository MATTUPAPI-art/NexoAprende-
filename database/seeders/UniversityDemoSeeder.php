<?php

namespace Database\Seeders;

use App\Models\ActivityAssignment;
use App\Models\ProfessionalConsent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class UniversityDemoSeeder
{
    public function run(string $password): void
    {
        $db = DB::connection();
        $target = $db->getDatabaseName();
        $fixtureOnly = app()->environment('testing') && $target === ':memory:';
        $demoOnly = app()->environment('demo') && realpath($target) !== false
            && realpath($target) === realpath(storage_path('app/demo/lumina_demo.sqlite'));
        if ($db->getDriverName() !== 'sqlite' || (!$fixtureOnly && !$demoOnly)
            || !Schema::hasTable('administrative_events') || User::exists() || mb_strlen($password) < 12) {
            throw new RuntimeException('La demo requiere una base aislada vacía, esquema completo y una contraseña de 12 caracteres como mínimo.');
        }

        DB::transaction(function () use ($password): void {
            $accounts = [];
            foreach (['tutor' => 'tutor', 'profesional' => 'professional', 'administracion' => 'admin', 'estudiante' => 'tutor'] as $alias => $role) {
                $user = new User(['name' => ucfirst($alias).' de demostración', 'email' => $alias.'@lumina.example', 'password' => $password, 'role' => $role]);
                $user->forceFill(['email_verified_at' => now()])->save();
                $accounts[$alias] = $user;
            }

            $tutor = $accounts['tutor'];
            $profiles = [];
            foreach (['Explorador de muestra' => 7, 'Aventurera de muestra' => 11, 'Perfil juvenil de muestra' => 18] as $name => $age) {
                $profiles[$age] = $tutor->childProfiles()->create(compact('name', 'age'));
            }
            $tutorProfile = $profiles[11];
            $tutorProfile->forceFill(['routine_activity' => 'memory-pairs', 'routine_weekly_target' => 2])->save();
            $professional = $accounts['profesional']->professionalProfile()->create(['specialty' => 'Educación de muestra', 'license_number' => 'DEMO-UNIVERSITARIA']);
            $professional->forceFill(['verification_requested_at' => now()])->save();
            $scopes = ['allow_progress' => true, 'allow_questionnaires' => true];
            $tutorProfile->professionals()->attach($professional->id, $scopes);
            ProfessionalConsent::create($scopes + ['child_profile_id' => $tutorProfile->id, 'professional_profile_id' => $professional->id,
                'status' => 'active', 'requested_at' => now(), 'accepted_at' => now()]);
            ActivityAssignment::create(['child_profile_id' => $tutorProfile->id, 'professional_profile_id' => $professional->id,
                'activity_code' => 'memory-pairs', 'target_level' => 1, 'instructions' => 'Practica con calma y usa una pista si lo necesitas.']);
        });
    }
}
