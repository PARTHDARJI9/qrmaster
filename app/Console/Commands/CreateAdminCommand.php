<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'linkscope:create-admin
                            {--name= : Admin display name}
                            {--email= : Admin login email}
                            {--password= : Admin password (min 8 characters)}
                            {--force : Bypass confirmation if an administrator already exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or initialize the primary LinkScope administrator account';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isInteractive = $this->input->isInteractive();

        // Prompt for inputs if not supplied via options
        $name = $this->option('name') ?: ($isInteractive ? $this->ask('Administrator display name', 'Admin') : null);
        $email = $this->option('email') ?: ($isInteractive ? $this->ask('Administrator email address') : null);
        $password = $this->option('password');

        if (! $password && $isInteractive) {
            $password = $this->secret('Administrator password (min. 8 characters)');
            $passwordConfirmation = $this->secret('Confirm administrator password');

            if ($password !== $passwordConfirmation) {
                $this->error('Password confirmation does not match.');
                return self::FAILURE;
            }
        }

        // Validate the gathered attributes
        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        // Check if an admin user already exists
        $existingAdminCount = User::count();
        if ($existingAdminCount > 0 && ! $this->option('force')) {
            if ($isInteractive) {
                if (! $this->confirm('An administrator already exists. LinkScope is designed for a single administrator. Do you wish to proceed?', false)) {
                    $this->info('Operation cancelled.');
                    return self::SUCCESS;
                }
            } else {
                $this->error('An administrator account already exists. Use --force to add another administrator in non-interactive mode.');
                return self::FAILURE;
            }
        }

        // Check for duplicate email
        if (User::where('email', $email)->exists()) {
            $this->error("An administrator with email '{$email}' already exists.");
            return self::FAILURE;
        }

        // Create the administrator
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);

        $this->info('Administrator account created successfully.');
        $this->table(
            ['ID', 'Name', 'Email', 'Active', 'Created At'],
            [[$user->id, $user->name, $user->email, $user->is_active ? 'Yes' : 'No', $user->created_at->toIso8601String()]]
        );

        return self::SUCCESS;
    }
}
