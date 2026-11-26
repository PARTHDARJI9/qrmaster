<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateOwnerCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'qrmaster:create-owner
                            {--name= : Owner display name}
                            {--email= : Owner login email}
                            {--password= : Owner password (min. 8 characters)}
                            {--force : Update existing owner account if found or bypass single-owner prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Provision or initialize the primary QRMASTER Studio Owner account';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('==================================================');
        $this->info(' QRMASTER – Personal QR Code Studio Owner Setup   ');
        $this->info('==================================================');

        $isInteractive = $this->input->isInteractive();

        // Retrieve or prompt for inputs
        $name = $this->option('name') ?: ($isInteractive ? $this->ask('Owner display name', config('qrmaster.owner.name', 'Studio Owner')) : config('qrmaster.owner.name', 'Studio Owner'));
        $email = $this->option('email') ?: ($isInteractive ? $this->ask('Owner login email', config('qrmaster.owner.email', 'owner@qrmaster.local')) : config('qrmaster.owner.email', 'owner@qrmaster.local'));
        $password = $this->option('password');

        if (! $password && $isInteractive) {
            $password = $this->secret('Owner password (min. 8 characters)');
            $passwordConfirmation = $this->secret('Confirm owner password');

            if ($password !== $passwordConfirmation) {
                $this->error('Password confirmation does not match.');
                return self::FAILURE;
            }
        }

        // Validate credentials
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

        // Check if an existing owner with this email already exists
        $existingUser = User::where('email', $email)->first();

        if ($existingUser) {
            if ($this->option('force') || ($isInteractive && $this->confirm("An owner with email '{$email}' already exists. Would you like to update the password and reactivate this account?", true))) {
                $existingUser->update([
                    'name' => $name,
                    'password' => $password,
                    'is_active' => true,
                ]);

                $this->info("Owner account '{$email}' updated and activated successfully.");
                $this->renderSummaryTable($existingUser);
                return self::SUCCESS;
            }

            $this->error("Owner account '{$email}' already exists. Use --force to update credentials.");
            return self::FAILURE;
        }

        // Enforce single-owner design confirmation if other accounts exist
        $totalUsers = User::count();
        if ($totalUsers > 0 && ! $this->option('force')) {
            if ($isInteractive) {
                if (! $this->confirm('An owner account already exists. QRMASTER is optimized for a single owner. Proceed with adding another account?', false)) {
                    $this->info('Operation cancelled.');
                    return self::SUCCESS;
                }
            } else {
                $this->error('An account already exists in this QRMASTER studio. Pass --force to provision an additional account.');
                return self::FAILURE;
            }
        }

        // Create new Owner
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);

        $this->info('Owner account created successfully!');
        $this->renderSummaryTable($user);

        return self::SUCCESS;
    }

    /**
     * Render a masked summary table of the owner record.
     */
    protected function renderSummaryTable(User $user): void
    {
        $this->table(
            ['ID', 'Name', 'Email', 'Status', 'Studio Role', 'Created At'],
            [[
                $user->id,
                $user->name,
                $user->email,
                $user->is_active ? 'Active' : 'Inactive',
                'Studio Owner',
                $user->created_at?->toDateTimeString() ?? 'Now',
            ]]
        );
    }
}
