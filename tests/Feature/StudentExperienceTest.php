<?php

namespace Tests\Feature;

use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_stages_and_supervised_preferences_preserve_profile_isolation(): void
    {
        foreach ([5 => 'infantil', 8 => 'infantil', 9 => 'preadolescente', 13 => 'preadolescente', 14 => 'adolescente', 18 => 'adolescente'] as $age => $stage) {
            $this->assertSame($stage, (new ChildProfile(['age' => $age]))->ageGroup());
        }
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Estudiante ficticio', 'age' => 9]);
        $sibling = $tutor->childProfiles()->create(['name' => 'Hermana ficticia', 'age' => 7]);
        $this->actingAs($tutor)->put(route('student.preferences'), [])->assertNotFound();
        $this->post(route('student.start', $profile))->assertRedirect(route('student.supervised'));
        $this->get(route('student.supervised'))->assertOk()->assertSee('Aventureros')->assertDontSee($sibling->name);
        $this->putJson(route('student.preferences'), ['student_avatar' => 'https://example.test/photo', 'student_display' => 'large'])
            ->assertUnprocessable()->assertJsonValidationErrors('student_avatar');
        $this->put(route('student.preferences'), ['student_avatar' => 'robot', 'student_display' => 'large', 'child_profile_id' => $sibling->id])
            ->assertRedirect(route('student.supervised'));
        $this->assertSame('robot', $profile->fresh()->student_avatar);
        $this->assertNull($sibling->fresh()->student_avatar);
        $this->get(route('student.autonomy'))->assertForbidden();
    }

    public function test_autonomy_requires_verified_offer_and_both_decisions_and_moves_only_one_profile(): void
    {
        $tutor = User::factory()->create();
        $recipient = User::factory()->create();
        $outsider = User::factory()->create();
        $minor = $tutor->childProfiles()->create(['name' => 'Perfil menor ficticio', 'age' => 17]);
        $adult = $tutor->childProfiles()->create(['name' => 'Perfil adulto ficticio', 'age' => 18]);
        $professional = User::factory()->create(['role' => 'professional'])->professionalProfile()->create([
            'specialty' => 'Educación', 'license_number' => 'FICTICIA-180',
        ]);
        $adult->professionals()->attach($professional->id);
        $this->artisan('students:offer-autonomy', ['profile' => $minor->id, 'recipient' => $recipient->id, '--verified' => true])->assertFailed();
        $this->artisan('students:offer-autonomy', ['profile' => $adult->id, 'recipient' => $recipient->id])->assertFailed();
        $this->artisan('students:offer-autonomy', ['profile' => $adult->id, 'recipient' => $recipient->id, '--verified' => true])->assertSuccessful();
        $action = route('student.autonomy.decide', 1);
        $accept = ['decision' => 'accept', 'consent' => '1', 'password' => 'password'];
        $this->actingAs($outsider)->post($action, $accept)->assertNotFound();
        $this->actingAs($recipient)->post($action, $accept)->assertConflict();
        $this->actingAs($tutor)->post($action, array_replace($accept, ['decision' => 'confirm']))->assertRedirect(route('student.autonomy'));
        $this->actingAs($recipient)->post($action, $accept)->assertRedirect(route('student.autonomy'));
        $this->get(route('student.own', $adult))->assertOk();
        $this->get(route('student.own', $minor))->assertNotFound();
        $this->assertSame($recipient->id, $adult->fresh()->user_id);
        $this->assertSame($tutor->id, $minor->fresh()->user_id);
        $this->assertDatabaseHas('professional_consents', ['child_profile_id' => $adult->id, 'status' => 'revoked']);
        $this->assertDatabaseMissing('child_profile_professional', ['child_profile_id' => $adult->id]);
        $this->actingAs($tutor)->post(route('student.start', $adult))->assertNotFound();
    }
}
