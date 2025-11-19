<?php
// database/seeders/DatabaseSeeder.php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create default admin user
        User::create([
            'name' => 'System Administrator',
            'email' => 'admin@projectmanager.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        // Create sample Team Head
        User::create([
            'name' => 'John Smith',
            'email' => 'teamhead@projectmanager.com',
            'password' => Hash::make('password123'),
            'role' => 'team_head',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        // Create sample Team Member
        User::create([
            'name' => 'Jane Doe',
            'email' => 'member@projectmanager.com',
            'password' => Hash::make('password123'),
            'role' => 'team_member',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        // Create sample Client
        User::create([
            'name' => 'Client Company',
            'email' => 'client@projectmanager.com',
            'password' => Hash::make('password123'),
            'role' => 'client',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        echo "✅ Default users created:\n";
        echo "   Admin: admin@projectmanager.com / admin123\n";
        echo "   Team Head: teamhead@projectmanager.com / password123\n";
        echo "   Team Member: member@projectmanager.com / password123\n";
        echo "   Client: client@projectmanager.com / password123\n";
    }
}