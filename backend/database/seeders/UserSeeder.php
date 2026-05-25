<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $email    = 'admin@stock.local';
        $password = 'password';

        User::firstOrCreate(
            ['email' => $email],
            [
                'name'     => 'Admin',
                'password' => Hash::make($password),
            ]
        );

        $this->command->info('');
        $this->command->info('  ┌─────────────────────────────────────┐');
        $this->command->info('  │        Usuário padrão criado        │');
        $this->command->info('  │  Email:  ' . $email . '    │');
        $this->command->info('  │  Senha:  ' . $password . '                    │');
        $this->command->info('  └─────────────────────────────────────┘');
        $this->command->info('');
    }
}
