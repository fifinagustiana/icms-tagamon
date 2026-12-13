<?php

namespace Database\Seeders;

use App\Domain\Core\Models\ApprovalStep;
use App\Domain\Core\Models\ApprovalWorkflow;
use App\Domain\Core\Models\Permission;
use App\Domain\Core\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionsData = [
            // Core
            ['code' => 'core.users.manage', 'module' => 'Core', 'name' => 'Kelola User & Akses Proyek'],
            ['code' => 'core.roles.manage', 'module' => 'Core', 'name' => 'Kelola Role & Permission'],
            ['code' => 'core.approvals.view', 'module' => 'Core', 'name' => 'Lihat Pusat Persetujuan'],
            ['code' => 'core.approvals.act', 'module' => 'Core', 'name' => 'Proses Persetujuan (Approve/Reject)'],
            ['code' => 'core.audit.view', 'module' => 'Core', 'name' => 'Lihat Audit Trail'],
            ['code' => 'core.documents.view', 'module' => 'Core', 'name' => 'Lihat & Unduh Dokumen'],
            ['code' => 'core.documents.manage', 'module' => 'Core', 'name' => 'Unggah & Hapus Dokumen'],

            // Projects
            ['code' => 'projects.view', 'module' => 'Project', 'name' => 'Lihat Proyek Terotorisasi'],
            ['code' => 'projects.view_all', 'module' => 'Project', 'name' => 'Lihat Seluruh Proyek'],
            ['code' => 'projects.create', 'module' => 'Project', 'name' => 'Tambah Proyek'],
            ['code' => 'projects.update', 'module' => 'Project', 'name' => 'Ubah Data Proyek'],
            ['code' => 'projects.delete', 'module' => 'Project', 'name' => 'Hapus Proyek'],

            // Master Data
            ['code' => 'master.material.view', 'module' => 'Master', 'name' => 'Lihat Master Material'],
            ['code' => 'master.material.manage', 'module' => 'Master', 'name' => 'Kelola Master Material'],
            ['code' => 'master.category.view', 'module' => 'Master', 'name' => 'Lihat Kategori Material'],
            ['code' => 'master.category.manage', 'module' => 'Master', 'name' => 'Kelola Kategori Material'],
            ['code' => 'master.supplier.view', 'module' => 'Master', 'name' => 'Lihat Supplier'],
            ['code' => 'master.supplier.manage', 'module' => 'Master', 'name' => 'Kelola Supplier'],

            // Logistics
            ['code' => 'logistics.stock.view', 'module' => 'Logistics', 'name' => 'Monitoring Stok Material'],
            ['code' => 'logistics.inbound.view', 'module' => 'Logistics', 'name' => 'Lihat Material Masuk'],
            ['code' => 'logistics.inbound.create', 'module' => 'Logistics', 'name' => 'Catat Material Masuk'],
            ['code' => 'logistics.outbound.view', 'module' => 'Logistics', 'name' => 'Lihat Material Keluar'],
            ['code' => 'logistics.outbound.create', 'module' => 'Logistics', 'name' => 'Catat Material Keluar'],
            ['code' => 'logistics.warehouse.manage', 'module' => 'Logistics', 'name' => 'Kelola Gudang & Multi-Warehouse'],
            ['code' => 'logistics.reserve.manage', 'module' => 'Logistics', 'name' => 'Kelola Reservasi Stok'],
            ['code' => 'logistics.issue.manage', 'module' => 'Logistics', 'name' => 'Kelola Material Issue Proyek'],
            ['code' => 'logistics.return.manage', 'module' => 'Logistics', 'name' => 'Kelola Material Return Proyek'],
            ['code' => 'logistics.opname.manage', 'module' => 'Logistics', 'name' => 'Kelola Stock Opname & Penyesuaian'],
            ['code' => 'logistics.reverse', 'module' => 'Logistics', 'name' => 'Reversal Transaksi Logistik'],

            // Future Domain Placeholders (Ready for Phase 3-8)
            ['code' => 'engineering.manage', 'module' => 'Engineering', 'name' => 'Kelola WBS, BOQ, RAB & Jadwal'],
            ['code' => 'procurement.mr.manage', 'module' => 'Procurement', 'name' => 'Buat & Ajukan Material Request'],
            ['code' => 'procurement.manage', 'module' => 'Procurement', 'name' => 'Kelola PR, RFQ, PO & GRN'],
            ['code' => 'procurement.qc.inspect', 'module' => 'Procurement', 'name' => 'Inspeksi QC Penerimaan Material'],
            ['code' => 'equipment.manage', 'module' => 'Equipment', 'name' => 'Kelola Alat Berat & Sewa'],
            ['code' => 'execution.manage', 'module' => 'Execution', 'name' => 'Kelola Laporan Harian, Progres, HSE & NCR'],
            ['code' => 'execution.verify', 'module' => 'Execution', 'name' => 'Verifikasi Laporan Harian, Progres Fisik & NCR'],
            ['code' => 'finance.manage', 'module' => 'Finance', 'name' => 'Kelola Cost Control, AP & AR'],

            // Reports
            ['code' => 'reports.view', 'module' => 'Reports', 'name' => 'Lihat Laporan'],
            ['code' => 'reports.export', 'module' => 'Reports', 'name' => 'Ekspor Laporan PDF & Excel'],
        ];

        $permissionsByCode = [];
        foreach ($permissionsData as $perm) {
            $permissionsByCode[$perm['code']] = Permission::updateOrCreate(
                ['code' => $perm['code']],
                ['module' => $perm['module'], 'name' => $perm['name']]
            );
        }

        $allPermissionIds = collect($permissionsByCode)->pluck('id')->all();

        $rolesConfig = [
            Role::SUPER_ADMIN => [
                'name' => 'Super Admin',
                'description' => 'Akses penuh seluruh modul, konfigurasi akses, dan seluruh proyek.',
                'is_system' => true,
                'permissions' => $allPermissionIds,
            ],
            Role::PROJECT_DIRECTOR => [
                'name' => 'Project Director',
                'description' => 'Direktur proyek dengan visibilitas lintas proyek dan approval level eksekutif.',
                'is_system' => true,
                'permissions' => $this->pickIds($permissionsByCode, [
                    'core.approvals.view', 'core.approvals.act', 'core.audit.view', 'core.documents.view',
                    'projects.view_all', 'projects.view', 'projects.create', 'projects.update',
                    'master.material.view', 'master.category.view', 'master.supplier.view',
                    'logistics.stock.view', 'logistics.inbound.view', 'logistics.outbound.view',
                    'execution.verify',
                    'reports.view', 'reports.export',
                ]),
            ],
            'project_manager' => [
                'name' => 'Project Manager',
                'description' => 'Manajer proyek yang bertanggung jawab atas operasional proyek yang ditugaskan.',
                'is_system' => true,
                'permissions' => $this->pickIds($permissionsByCode, [
                    'core.approvals.view', 'core.approvals.act', 'core.documents.view', 'core.documents.manage',
                    'projects.view', 'projects.update',
                    'master.material.view', 'master.category.view', 'master.supplier.view',
                    'logistics.stock.view', 'logistics.inbound.view', 'logistics.outbound.view', 'logistics.outbound.create',
                    'engineering.manage', 'procurement.mr.manage', 'execution.manage', 'execution.verify',
                    'reports.view', 'reports.export',
                ]),
            ],
            'site_engineer' => [
                'name' => 'Site Engineer',
                'description' => 'Engineer lapangan dengan akses proyek yang ditugaskan untuk monitoring, permintaan & laporan.',
                'is_system' => false,
                'permissions' => $this->pickIds($permissionsByCode, [
                    'core.approvals.view', 'core.documents.view', 'core.documents.manage',
                    'projects.view',
                    'master.material.view', 'master.category.view',
                    'logistics.stock.view', 'logistics.outbound.view', 'logistics.outbound.create',
                    'engineering.manage', 'procurement.mr.manage', 'execution.manage',
                    'reports.view',
                ]),
            ],
            'warehouse_admin' => [
                'name' => 'Warehouse Admin',
                'description' => 'Admin gudang & logistik material harian.',
                'is_system' => false,
                'permissions' => $this->pickIds($permissionsByCode, [
                    'core.documents.view', 'core.documents.manage',
                    'projects.view',
                    'master.material.view', 'master.material.manage',
                    'master.category.view', 'master.category.manage',
                    'master.supplier.view',
                    'logistics.stock.view', 'logistics.inbound.view', 'logistics.inbound.create',
                    'logistics.outbound.view', 'logistics.outbound.create',
                    'logistics.warehouse.manage', 'logistics.reserve.manage',
                    'logistics.issue.manage', 'logistics.return.manage',
                    'logistics.opname.manage', 'logistics.reverse',
                    'reports.view', 'reports.export',
                ]),
            ],
            'procurement_officer' => [
                'name' => 'Procurement Officer',
                'description' => 'Staf pengadaan supplier, RFQ, PO, dan penerimaan barang.',
                'is_system' => false,
                'permissions' => $this->pickIds($permissionsByCode, [
                    'core.approvals.view', 'core.documents.view', 'core.documents.manage',
                    'projects.view',
                    'master.material.view', 'master.category.view',
                    'master.supplier.view', 'master.supplier.manage',
                    'logistics.stock.view', 'logistics.inbound.view', 'logistics.inbound.create',
                    'procurement.mr.manage', 'procurement.manage', 'procurement.qc.inspect',
                    'reports.view',
                ]),
            ],
            'qc_hse_officer' => [
                'name' => 'QC / HSE Officer',
                'description' => 'Inspeksi kualitas material (QC), K3 (HSE), dan penanganan NCR.',
                'is_system' => false,
                'permissions' => $this->pickIds($permissionsByCode, [
                    'core.documents.view', 'core.documents.manage',
                    'projects.view',
                    'master.material.view',
                    'logistics.stock.view', 'logistics.inbound.view',
                    'procurement.qc.inspect', 'execution.manage', 'execution.verify',
                    'reports.view',
                ]),
            ],
            'equipment_coordinator' => [
                'name' => 'Equipment Coordinator',
                'description' => 'Koordinator armada alat berat, penyewaan, log operasi, dan pemeliharaan.',
                'is_system' => false,
                'permissions' => $this->pickIds($permissionsByCode, [
                    'core.documents.view', 'core.documents.manage',
                    'projects.view',
                    'equipment.manage',
                    'reports.view',
                ]),
            ],
            'finance_controller' => [
                'name' => 'Finance & Cost Controller',
                'description' => 'Pengendali anggaran, hutang/piutang (AP/AR), serta persetujuan finansial.',
                'is_system' => false,
                'permissions' => $this->pickIds($permissionsByCode, [
                    'core.approvals.view', 'core.approvals.act', 'core.audit.view', 'core.documents.view',
                    'projects.view_all', 'projects.view',
                    'master.material.view', 'master.supplier.view',
                    'logistics.stock.view', 'logistics.inbound.view', 'logistics.outbound.view',
                    'finance.manage',
                    'reports.view', 'reports.export',
                ]),
            ],
        ];

        $rolesByCode = [];
        foreach ($rolesConfig as $code => $cfg) {
            $role = Role::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $cfg['name'],
                    'description' => $cfg['description'],
                    'is_system' => $cfg['is_system'],
                ]
            );
            $role->permissions()->sync($cfg['permissions']);
            $rolesByCode[$code] = $role;
        }

        // Default Approval Workflows
        $workflows = [
            [
                'code' => 'material_request_approval',
                'name' => 'Persetujuan Permintaan Material Site',
                'document_type' => 'MaterialRequest',
                'steps' => [
                    ['step_order' => 1, 'step_name' => 'Review Project Manager', 'role_code' => 'project_manager', 'min_amount' => 0],
                ],
            ],
            [
                'code' => 'po_approval',
                'name' => 'Persetujuan Purchase Order (PO)',
                'document_type' => 'PurchaseOrder',
                'steps' => [
                    ['step_order' => 1, 'step_name' => 'Verifikasi Project Manager', 'role_code' => 'project_manager', 'min_amount' => 0],
                    ['step_order' => 2, 'step_name' => 'Kontrol Anggaran Finance', 'role_code' => 'finance_controller', 'min_amount' => 10000000],
                    ['step_order' => 3, 'step_name' => 'Otorisasi Project Director', 'role_code' => 'project_director', 'min_amount' => 50000000],
                ],
            ],
            [
                'code' => 'budget_revision_approval',
                'name' => 'Persetujuan Revisi Anggaran / RAB',
                'document_type' => 'BudgetVersion',
                'steps' => [
                    ['step_order' => 1, 'step_name' => 'Verifikasi Finance Controller', 'role_code' => 'finance_controller', 'min_amount' => 0],
                    ['step_order' => 2, 'step_name' => 'Approval Project Director', 'role_code' => 'project_director', 'min_amount' => 0],
                ],
            ],
            [
                'code' => 'contract_addendum_approval',
                'name' => 'Persetujuan Addendum / CCO Kontrak',
                'document_type' => 'ContractAddendum',
                'steps' => [
                    ['step_order' => 1, 'step_name' => 'Review Project Manager', 'role_code' => 'project_manager', 'min_amount' => 0],
                    ['step_order' => 2, 'step_name' => 'Otorisasi Project Director', 'role_code' => 'project_director', 'min_amount' => 0],
                ],
            ],
        ];

        foreach ($workflows as $wf) {
            $workflow = ApprovalWorkflow::updateOrCreate(
                ['code' => $wf['code']],
                [
                    'name' => $wf['name'],
                    'document_type' => $wf['document_type'],
                    'is_active' => true,
                ]
            );

            foreach ($wf['steps'] as $step) {
                ApprovalStep::updateOrCreate(
                    ['workflow_id' => $workflow->id, 'step_order' => $step['step_order']],
                    [
                        'step_name' => $step['step_name'],
                        'role_id' => $rolesByCode[$step['role_code']]->id,
                        'min_amount' => $step['min_amount'],
                    ]
                );
            }
        }

        // Preserve & elevate existing admin@gmail.com to Super Admin
        $admin = User::where('email', 'admin@gmail.com')->first();
        if ($admin) {
            $admin->update([
                'jabatan' => $admin->jabatan ?: 'Administrator Sistem & Logistik',
                'is_active' => true,
            ]);
            $admin->roles()->syncWithoutDetaching([$rolesByCode[Role::SUPER_ADMIN]->id]);
        }
    }

    private function pickIds(array $permissionsByCode, array $codes): array
    {
        return collect($codes)
            ->map(fn (string $code) => $permissionsByCode[$code]->id)
            ->values()
            ->all();
    }
}
