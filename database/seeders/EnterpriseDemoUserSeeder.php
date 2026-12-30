<?php

namespace Database\Seeders;

use App\Domain\Core\Models\ProjectUser;
use App\Domain\Core\Models\Role;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EnterpriseDemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $rolesByCode = Role::all()->keyBy('code');
        $admin = User::where('email', 'admin@gmail.com')->first();
        $proyeks = Proyek::orderBy('id')->get();

        // Streamlined 4-Account Capstone Model:
        // 1. Admin Sistem (admin@gmail.com - seeded earlier)
        // 2. Project Manager (pm@tagamon.co.id)
        // 3. Staff Gudang & Pengadaan (gudang@tagamon.co.id)
        // 4. Site Engineer / Lapangan (site@tagamon.co.id)
        $coreAccounts = [
            [
                'email' => 'pm@tagamon.co.id',
                'name' => 'Rizky Pratama, ST',
                'jabatan' => 'Project Manager',
                'role' => 'project_manager',
            ],
            [
                'email' => 'gudang@tagamon.co.id',
                'name' => 'Dedi Supriyadi',
                'jabatan' => 'Staff Gudang & Pengadaan',
                'role' => 'warehouse_admin',
            ],
            [
                'email' => 'site@tagamon.co.id',
                'name' => 'Andi Kurniawan',
                'jabatan' => 'Site Engineer / Lapangan',
                'role' => 'site_engineer',
            ],
        ];

        foreach ($coreAccounts as $acc) {
            $user = User::updateOrCreate(
                ['email' => $acc['email']],
                [
                    'name' => $acc['name'],
                    'jabatan' => $acc['jabatan'],
                    'is_active' => true,
                    'password' => Hash::make('password'),
                ]
            );

            if (isset($rolesByCode[$acc['role']])) {
                $user->roles()->sync([$rolesByCode[$acc['role']]->id]);
            }

            foreach ($proyeks as $proyek) {
                ProjectUser::updateOrCreate(
                    ['proyek_id' => $proyek->id, 'user_id' => $user->id],
                    [
                        'project_role' => $acc['jabatan'],
                        'is_active' => true,
                        'assigned_by' => $admin?->id,
                    ]
                );
            }
        }

        // Deactivate legacy consolidated demo emails (preserve historical FK references)
        User::whereIn('email', [
            'director@tagamon.co.id',
            'finance@tagamon.co.id',
            'procurement@tagamon.co.id',
            'hse@tagamon.co.id',
            'equipment@tagamon.co.id',
            'site2@tagamon.co.id',
            'pm2@tagamon.co.id',
        ])->update(['is_active' => false]);
    }
}
