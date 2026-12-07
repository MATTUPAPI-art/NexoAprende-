<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UniversityDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UniversityDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_prepares_only_fixtures_and_no_fabricated_results(): void
    {
        (new UniversityDemoSeeder)->run('clave-ficticia-larga');
        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('child_profiles', 3);
        $this->assertDatabaseCount('activity_results', 0);
        $this->assertDatabaseCount('questionnaire_responses', 0);
        $this->assertDatabaseHas('activity_assignments', ['target_level' => 1]);
        $this->assertTrue(User::where('email', 'administracion@lumina.example')->firstOrFail()->requiresTwoFactor());
        $this->expectException(\RuntimeException::class);
        (new UniversityDemoSeeder)->run('clave-ficticia-larga');
    }
}
