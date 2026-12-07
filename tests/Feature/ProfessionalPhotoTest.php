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

    public function test_photo_is_optional_replaceable_and_only_accessible_to_its_owner(): void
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
}
