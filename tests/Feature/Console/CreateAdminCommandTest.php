<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test create admin command successfully creates an administrator.
     */
    public function test_create_admin_command_successfully_creates_admin_user(): void
    {
        $this->artisan('linkscope:create-admin', [
            '--name' => 'Primary Admin',
            '--email' => 'admin@linkscope.local',
            '--password' => 'secretPassword123',
        ])
            ->expectsOutputToContain('Administrator account created successfully.')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'name' => 'Primary Admin',
            'email' => 'admin@linkscope.local',
            'is_active' => true,
        ]);

        $user = User::where('email', 'admin@linkscope.local')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('secretPassword123', $user->password));
    }

    /**
     * Test create admin command validates email.
     */
    public function test_create_admin_command_validates_email_format(): void
    {
        $this->artisan('linkscope:create-admin', [
            '--name' => 'Admin',
            '--email' => 'invalid-email-string',
            '--password' => 'secretPassword123',
        ])
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * Test create admin command validates password minimum length.
     */
    public function test_create_admin_command_validates_password_length(): void
    {
        $this->artisan('linkscope:create-admin', [
            '--name' => 'Admin',
            '--email' => 'admin@linkscope.local',
            '--password' => 'short',
        ])
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * Test create admin command rejects duplicate email.
     */
    public function test_create_admin_command_rejects_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'admin@linkscope.local',
        ]);

        $this->artisan('linkscope:create-admin', [
            '--name' => 'Another Admin',
            '--email' => 'admin@linkscope.local',
            '--password' => 'secretPassword123',
            '--force' => true,
        ])
            ->expectsOutputToContain("An administrator with email 'admin@linkscope.local' already exists.")
            ->assertFailed();
    }

    /**
     * Test create admin command prompts when admin already exists in interactive mode.
     */
    public function test_create_admin_command_prompts_and_cancels_if_admin_exists_without_force(): void
    {
        User::factory()->create([
            'email' => 'existing@linkscope.local',
        ]);

        $this->artisan('linkscope:create-admin', [
            '--name' => 'Second Admin',
            '--email' => 'second@linkscope.local',
            '--password' => 'secretPassword123',
        ])
            ->expectsConfirmation('An administrator already exists. LinkScope is designed for a single administrator. Do you wish to proceed?', 'no')
            ->expectsOutputToContain('Operation cancelled.')
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', [
            'email' => 'second@linkscope.local',
        ]);
    }

    /**
     * Test create admin command creates second admin when user confirms in interactive mode.
     */
    public function test_create_admin_command_proceeds_when_confirmed_interactively(): void
    {
        User::factory()->create([
            'email' => 'existing@linkscope.local',
        ]);

        $this->artisan('linkscope:create-admin', [
            '--name' => 'Second Admin',
            '--email' => 'second@linkscope.local',
            '--password' => 'secretPassword123',
        ])
            ->expectsConfirmation('An administrator already exists. LinkScope is designed for a single administrator. Do you wish to proceed?', 'yes')
            ->expectsOutputToContain('Administrator account created successfully.')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'second@linkscope.local',
        ]);
    }

    /**
     * Test create admin command fails in non-interactive mode without force if admin exists.
     */
    public function test_create_admin_command_fails_in_non_interactive_mode_without_force(): void
    {
        User::factory()->create([
            'email' => 'existing@linkscope.local',
        ]);

        $this->artisan('linkscope:create-admin', [
            '--name' => 'Second Admin',
            '--email' => 'second@linkscope.local',
            '--password' => 'secretPassword123',
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('An administrator account already exists. Use --force to add another administrator in non-interactive mode.')
            ->assertFailed();
    }
}
