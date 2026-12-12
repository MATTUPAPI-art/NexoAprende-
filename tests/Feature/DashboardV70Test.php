<?php

namespace Tests\Feature;

use App\Http\Middleware\RequirePrivilegedMfa;
use App\Models\User;
use App\Services\DashboardPreferences;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardV70Test extends TestCase
{
    use RefreshDatabase;

    public function test_family_search_and_background_use_only_the_current_account_and_profile(): void
    {
        $tutor = User::factory()->create();
        $other = User::factory()->create();
        $student = $tutor->childProfiles()->create(['name' => 'Ágata ficticia', 'age' => 9, 'student_avatar' => 'robot']);
        $sibling = $tutor->childProfiles()->create(['name' => 'Brisa ficticia', 'age' => 12]);
        $foreign = $other->childProfiles()->create(['name' => 'Ágata ajena', 'age' => 9]);

        $this->actingAs($tutor)->get(route('dashboard', ['name' => 'agata', 'age' => 9]))->assertOk()
            ->assertSee('Ágata ficticia')->assertDontSee('Brisa ficticia')->assertDontSee('Ágata ajena');
        $this->put(route('adult-profile.update'), ['nickname' => 'Apodo ficticio', 'background' => 'blue', 'intensity' => 72, 'avatar' => 'owl'])
            ->assertRedirect(route('adult-profile.show'));
        $this->assertSame(['#a8b8ee', 72], DashboardPreferences::backdrop($tutor->fresh()));
        $this->assertSame([null, 45], DashboardPreferences::backdrop($other));
        $this->assertSame($tutor->name, $tutor->fresh()->name);
        $this->put(route('student.own.background', $foreign), ['background' => 'pink', 'intensity' => 80])->assertNotFound();

        $this->post(route('student.start', $student))->assertRedirect();
        $this->getJson(route('adult-profile.show'))->assertForbidden();
        $this->put(route('student.background'), ['background' => 'pink', 'intensity' => 80])->assertRedirect(route('student.supervised'));
        $this->get(route('student.games.index', $student))->assertSee('#f2accc');
        $this->getJson(route('student.games.index', $sibling))->assertForbidden();
        $this->assertSame([null, 45], DashboardPreferences::backdrop($sibling->fresh()));
        $this->putJson(route('student.background'), ['background' => 'invalid', 'intensity' => 101])->assertUnprocessable();
        $this->put(route('student.background'), ['background' => '', 'intensity' => 45])->assertRedirect();
        $this->assertSame([null, 45], DashboardPreferences::backdrop($student->fresh()));
    }

    public function test_professional_filter_excludes_other_families_and_active_drafts_are_not_assignable(): void
    {
        Storage::fake('local');
        $professional = User::factory()->professional()->create();
        $professional->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now()])->save();
        $identity = $professional->professionalProfile()->create(['specialty' => 'Educación', 'license_number' => 'V70-TEST']);
        $tutor = User::factory()->create(['name' => 'Tutora Álamo ficticia']);
        $other = User::factory()->create(['name' => 'Tutora Ajena ficticia']);
        $linked = $tutor->childProfiles()->create(['name' => 'Escolar vinculado', 'age' => 10]);
        $other->childProfiles()->create(['name' => 'Escolar ajeno', 'age' => 10]);
        $identity->childProfiles()->attach($linked, ['allow_progress' => true]);
        $identity->questionnaires()->create(['title' => 'Borrador de prueba', 'is_active' => true]);

        $this->actingAs($professional)->withSession(['auth.mfa_proof' => RequirePrivilegedMfa::proof($professional)])
            ->get(route('professional.dashboard', ['name' => 'escolar', 'tutor' => 'alamo', 'age' => 10]))->assertOk()
            ->assertSee('Escolar vinculado')->assertDontSee('Escolar ajeno')->assertDontSee('Tutora Ajena');
        $this->get(route('professional.questionnaires.index'))->assertOk()
            ->assertSee('Borrador de prueba')->assertDontSee('>Asignable<', false);
    }
}
