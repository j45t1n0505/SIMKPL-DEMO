<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = 'Simkpl#2026';

        $accounts = [
            [
                'name' => 'Administrator SIMKPL',
                'username' => 'admin',
                'email' => 'admin@simkpl.test',
                'phone' => '0811-2000-001',
                'job_title' => 'Administrator Sistem',
                'role' => 'admin',
            ],
            [
                'name' => 'Ahmad Fauzi',
                'username' => 'petugas.vts',
                'email' => 'officer@simkpl.test',
                'phone' => '0811-2000-002',
                'job_title' => 'Petugas VTS Tanjung Priok',
                'role' => 'officer',
            ],
            [
                'name' => 'Siti Rahmawati',
                'username' => 'petugas.operasi',
                'email' => 'operations@simkpl.test',
                'phone' => '0811-2000-003',
                'job_title' => 'Staf Operasional Pelabuhan',
                'role' => 'officer',
            ],
            [
                'name' => 'Portal Maritim Publik',
                'username' => 'portal',
                'email' => 'user@simkpl.test',
                'phone' => '0811-2000-004',
                'job_title' => 'Pengguna Portal',
                'role' => 'user',
            ],
            [
                'name' => 'Agen Pelayaran Nusantara',
                'username' => 'agen.nusantara',
                'email' => 'agency@simkpl.test',
                'phone' => '0811-2000-005',
                'job_title' => 'Perwakilan Agen Pelayaran',
                'role' => 'user',
            ],
        ];

        foreach ($accounts as $account) {
            /** @var User $user */
            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'username' => $account['username'],
                    'phone' => $account['phone'],
                    'job_title' => $account['job_title'],
                    'password' => $password,
                    'is_active' => true,
                ],
            );

            $user->syncRoles([$account['role']]);
        }
    }
}
