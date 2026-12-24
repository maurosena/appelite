<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('username', 'admin')
            ->orWhere('email', 'admin@eliteretail.co')
            ->first();

        if ($user) {
            $user->update([
                'name' => 'Administrador ELITE',
                'username' => 'admin',
                'email' => 'admin@eliteretail.co',
                'role' => 'admin',
                'is_active' => true,
                'password' => Hash::make('Elit3_gr0up'),
            ]);

            return;
        }

        User::create([
            'name' => 'Administrador ELITE',
            'username' => 'admin',
            'email' => 'admin@eliteretail.co',
            'role' => 'admin',
            'is_active' => true,
            'password' => Hash::make('Elit3_gr0up'),
        ]);
    }
}
