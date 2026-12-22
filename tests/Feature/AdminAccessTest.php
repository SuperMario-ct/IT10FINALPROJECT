<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_redirects_to_the_panel(): void
    {
        $this->get('/')->assertRedirect('/admin');
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Project Tracker');
    }

    public function test_only_admins_can_open_the_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin')->assertOk();
    }

    public function test_admin_can_log_in(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::test(Login::class)
            ->fillForm(['email' => $admin->email, 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($admin);
    }

    public function test_invalid_logins_are_rejected(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create();

        foreach ([[$admin->email, 'wrong-password'], [$member->email, 'password']] as [$email, $password]) {
            Livewire::test(Login::class)
                ->fillForm(['email' => $email, 'password' => $password])
                ->call('authenticate')
                ->assertHasFormErrors(['email']);
        }

        $this->assertGuest();
    }

    public function test_admin_grant_command_asks_for_an_email(): void
    {
        $user = User::factory()->create();

        $this->artisan('admin:grant')
            ->expectsQuestion('What is the email address of the user?', $user->email)
            ->expectsOutput("{$user->name} is now an administrator.")
            ->assertSuccessful();

        $this->assertTrue($user->refresh()->is_admin);
    }

    public function test_admin_grant_command_reports_an_unknown_email(): void
    {
        $this->artisan('admin:grant', ['email' => 'missing@example.test'])
            ->expectsOutputToContain('No user was found with that email address.')
            ->assertFailed();
    }
}
