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
        $firstProyek = Proyek::orderBy('id')->first();

        $enterpriseAccounts = [
            [
                'email' => 'director@tagamon.co.id',
                'name' => 'Ir. Tagamon Director',
                'jabatan' => 'Project Director',
                'role' => Role::PROJECT_DIRECTOR,
                'assign_projects' => false,
            ],
            [
                'email' => 'pm@tagamon.co.id',
                'name' => 'Rizky Pratama, ST',
                'jabatan' => 'Project Manager',
                'role' => 'project_manager',
                'assign_projects' => true,
            ],
            [
                'email' => 'site@tagamon.co.id',
                'name' => 'Andi Kurniawan',
                'jabatan' => 'Site Engineer',
                'role' => 'site_engineer',
                'assign_projects' => true,
            ],
            [
                'email' => 'gudang@tagamon.co.id',
                'name' => 'Dedi Supriyadi',
                'jabatan' => 'Warehouse Admin',
                'role' => 'warehouse_admin',
                'assign_projects' => true,
            ],
            [
                'email' => 'procurement@tagamon.co.id',
                'name' => 'Siti Rahmawati',
                'jabatan' => 'Procurement Officer',
                'role' => 'procurement_officer',
                'assign_projects' => true,
            ],
            [
                'email' => 'finance@tagamon.co.id',
                'name' => 'Budi Santoso, SE',
                'jabatan' => 'Finance & Cost Controller',
                'role' => 'finance_controller',
                'assign_projects' => false,
            ],
        ];

        foreach ($enterpriseAccounts as $acc) {
            $user = User::firstOrCreate(
                ['email' => $acc['email']],
                [
                    'name' => $acc['name'],
                    'jabatan' => $acc['jabatan'],
                    'is_active' => true,
                    'password' => Hash::make('password'),
                ]
            );

            if (isset($rolesByCode[$acc['role']])) {
                $user->roles()->syncWithoutDetaching([$rolesByCode[$acc['role']]->id]);
            }

            if ($acc['assign_projects'] && $firstProyek) {
                ProjectUser::firstOrCreate(
                    ['proyek_id' => $firstProyek->id, 'user_id' => $user->id],
                    [
                        'project_role' => $acc['jabatan'],
                        'is_active' => true,
                        'assigned_by' => $admin?->id,
                    ]
                );
            }
        }
    }
}
