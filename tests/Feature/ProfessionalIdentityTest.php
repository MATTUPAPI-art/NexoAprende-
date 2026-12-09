<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfessionalIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_exact_lookup_discloses_only_profile_summary_and_does_not_confer_access(): void
    {
        Storage::fake('local');
        $professional = User::factory()->professional()->create(['email' => 'privado@example.test']);
        $profile = $professional->professionalProfile()->create(['specialty' => 'Apoyo ficticio', 'license_number' => 'MAT-PRIVADA']);
        $other = User::factory()->professional()->create();
        $otherProfile = $other->professionalProfile()->create(['specialty' => 'Otra área', 'license_number' => 'MAT-OTRA']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{24}$/D', $profile->public_id);
        $this->assertNotSame($profile->public_id, $otherProfile->public_id);
        $tutor = User::factory()->tutor()->create();
        $child = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 10]);
        $this->actingAs($tutor)->get(route('child-profiles.professionals', $child))->assertOk()->assertDontSee($professional->name);
        $lookup = route('child-profiles.professionals', [$child, 'public_id' => strtoupper($profile->public_id)]);
        $this->get($lookup)->assertOk()->assertDontSee($professional->name);
        $this->postJson(route('child-profiles.professionals.store', $child), [
            'public_id' => $profile->public_id, 'consent' => 1, 'allow_progress' => 1,
        ])->assertNotFound();
        $this->actingAs($professional)->post(route('professional.profile.photo.store'), [
            'image' => UploadedFile::fake()->image('perfil-ficticio.jpg', 40, 40),
        ])->assertRedirect(route('professional.profile.edit'));
        $this->actingAs($tutor)->get($lookup)->assertOk()
            ->assertSee($professional->name)->assertDontSee($other->name)->assertDontSee($professional->email)->assertDontSee($profile->license_number);
        $this->assertDatabaseCount('child_profile_professional', 0);
        $this->actingAs($professional)->get(route('professional.child-profiles.progress', $child))->assertNotFound();
        $this->actingAs($tutor)->postJson(route('child-profiles.professionals.store', $child), ['professional_profile_id' => $profile->id])
            ->assertUnprocessable()->assertJsonValidationErrors('public_id');
        $this->post(route('child-profiles.professionals.store', $child), [
            'public_id' => $profile->public_id, 'consent' => 1, 'allow_progress' => 1,
        ])->assertRedirect();
        $this->assertDatabaseCount('child_profile_professional', 0);
        $this->assertDatabaseHas('professional_consents', ['child_profile_id' => $child->id, 'professional_profile_id' => $profile->id, 'status' => 'pending']);
    }

    public function test_verified_status_requires_operator_and_a_current_credential_review(): void
    {
        $user = User::factory()->professional()->create();
        $profile = $user->professionalProfile()->create(['specialty' => 'Apoyo ficticio', 'license_number' => 'MAT-FICTICIA']);
        $code = $profile->public_id;
        $route = route('professional.profile.edit');
        $data = ['specialty' => 'Nueva área', 'license_number' => 'OTRA-MAT', 'years_experience' => 4, 'biography' => null];
        $this->actingAs(User::factory()->tutor()->create())->get($route)->assertForbidden();
        $this->actingAs($user)->get($route)->assertOk()->assertSee($code);
        $this->putJson($route, $data + ['verified' => true, 'public_id' => str_repeat('0', 24)])->assertUnprocessable()
            ->assertJsonValidationErrors(['verified', 'public_id']);
        $this->post(route('professional.profile.verification'))->assertRedirect($route);
        $expected = $profile->fresh()->verificationRevision();
        $this->artisan('professional:verification', ['publicId' => $code])->assertExitCode(0);
        $this->artisan('professional:verification', ['publicId' => $code, '--decision' => 'approve', '--expected' => str_repeat('0', 64)])->assertExitCode(1);
        $this->artisan('professional:verification', ['publicId' => $code, '--decision' => 'approve', '--expected' => $expected])->assertExitCode(0);
        $this->assertTrue($profile->fresh()->verified);
        $this->put($route, $data)->assertRedirect($route);
        $this->assertFalse($profile->fresh()->verified);
        $this->assertSame($code, $profile->fresh()->public_id);
        $this->assertNull($profile->fresh()->verification_requested_at);
    }
}
