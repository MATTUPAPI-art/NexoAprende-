<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfessionalPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_photo_is_replaceable_and_private_by_default(): void
    {
        Storage::fake('local');
        $first = User::factory()->professional()->create();
        $second = User::factory()->professional()->create();
        foreach ([$first, $second] as $user) {
            $user->professionalProfile()->create(['specialty' => 'Educación', 'license_number' => 'FICTICIA-'.$user->id]);
        }
        $show = route('professional.profile.photo.show');
        $upload = route('professional.profile.photo.store');
        $this->actingAs($first)->get($show)->assertNotFound();
        $this->post($upload, ['image' => UploadedFile::fake()->image('carnet-ficticio.jpg', 40, 40)])->assertRedirect(route('professional.profile.edit'));
        $this->get($show)->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post($upload, ['image' => UploadedFile::fake()->create('otro.svg', 1, 'image/svg+xml')])->assertSessionHasErrors('image');
        $this->get($show)->assertOk();
        $this->post($upload, ['image' => UploadedFile::fake()->image('perfil-ficticio.png', 50, 60)])->assertRedirect();
        $this->assertCount(1, Storage::disk('local')->allFiles('professional-photos'));
        $this->actingAs($second)->get($show)->assertNotFound();
        $this->actingAs(User::factory()->create())->get($show)->assertForbidden();
        $this->actingAs($first)->delete(route('professional.profile.photo.destroy'))->assertRedirect();
        $this->get($show)->assertNotFound();
        $this->assertSame([], Storage::disk('local')->allFiles('professional-photos'));
    }

    public function test_linked_photo_requires_opt_in_and_a_current_profile_link(): void
    {
        Storage::fake('local');
        $professional = User::factory()->professional()->create();
        $identity = $professional->professionalProfile()->create(['specialty' => 'Educación', 'license_number' => 'DEMO-PHOTO']);
        $tutor = User::factory()->tutor()->create();
        $child = $tutor->childProfiles()->create(['name' => 'Perfil de muestra', 'age' => 10]);
        $child->professionals()->attach($identity, ['allow_progress' => true, 'allow_questionnaires' => true]);
        $url = route('child-profiles.professionals.photo', [$child, $identity]);
        $presentation = route('child-profiles.professionals.presentation', [$child, $identity]);
        $sharing = route('professional.profile.photo.sharing');

        $this->actingAs($professional)->post(route('professional.profile.photo.store'), [
            'image' => UploadedFile::fake()->image('foto-ficticia.jpg', 40, 40),
        ])->assertRedirect();
        $this->actingAs($tutor)->get($presentation)->assertOk()->assertDontSee($url);
        $this->get($url)->assertNotFound();
        $this->actingAs($professional)->patch($sharing, ['share_photo' => true])->assertRedirect();
        $this->actingAs($tutor)->get($presentation)->assertOk()->assertSee($url);
        $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('student.start', $child))->assertRedirect();
        $this->get($presentation)->assertOk()->assertDontSee('Permisos y comunicación');
        $this->get($url)->assertOk();
        $this->post(route('student.leave'), ['password' => 'password'])->assertRedirect();
        $state = $this->getJson(route('private-consent.state'))->json('state');
        $this->patch(route('child-profiles.professionals.restrict', [$child, $identity]), ['remove' => ['allow_progress']])->assertRedirect();
        $this->assertNotSame($state, $this->getJson(route('private-consent.state'))->json('state'));
        $this->assertDatabaseHas('child_profile_professional', ['child_profile_id' => $child->id, 'allow_progress' => false, 'allow_questionnaires' => true]);
        $this->delete(route('child-profiles.professionals.destroy', [$child, $identity]))->assertRedirect();
        $this->get($url)->assertNotFound();
    }
}
