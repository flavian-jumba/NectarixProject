<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class NectarixAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Creates the initial admin user and Nectarix company.
     */
    public function run(): void
    {
        // Check if admin user already exists
        $existingUser = User::where('email', 'admin@nectarix.com')->first();
        
        if ($existingUser) {
            $this->command->info('Admin user already exists. Skipping...');
            return;
        }

        // Create the admin user with personal company
        $user = User::create([
            'name' => 'Nectarix Admin',
            'email' => 'admin@nectarix.com',
            'password' => Hash::make('password'), // Change this to a secure password!
            'email_verified_at' => now(),
        ]);

        // Create the Nectarix company
        $company = Company::create([
            'name' => 'Nectarix',
            'user_id' => $user->id,
            'personal_company' => true,
        ]);

        // Set the user's current company
        $user->update([
            'current_company_id' => $company->id,
        ]);

        // Attach the user to the company as owner
        $user->companies()->attach($company, [
            'role' => 'admin',
        ]);

        $this->command->info('✓ Admin user created successfully!');
        $this->command->info('  Email: admin@nectarix.com');
        $this->command->warn('  Password: password (Please change this immediately!)');
        $this->command->info('  Company: Nectarix');
    }
}
