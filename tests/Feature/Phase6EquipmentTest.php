<?php

namespace Tests\Feature;

use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\AccessControlService;
use App\Domain\Equipment\Models\Equipment;
use App\Domain\Equipment\Models\EquipmentAssignment;
use App\Domain\Equipment\Models\EquipmentCategory;
use App\Domain\Equipment\Models\EquipmentMaintenance;
use App\Domain\Equipment\Models\EquipmentOperationLog;
use App\Domain\Equipment\Models\EquipmentRental;
use App\Models\Proyek;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6EquipmentTest extends TestCase
{
    use RefreshDatabase;

    private User $coordinator;
    private Proyek $proyekA;
    private Proyek $proyekB;
    private Equipment $excavator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->proyekA = Proyek::create(['nama' => 'Cut & Fill Lembang', 'status' => 'aktif']);
        $this->proyekB = Proyek::create(['nama' => 'Road Construction Sumedang', 'status' => 'aktif']);

        $this->coordinator = User::factory()->create(['is_active' => true]);
        $this->coordinator->roles()->attach(Role::where('code', 'equipment_coordinator')->firstOrFail());

        $access = app(AccessControlService::class);
        $access->assignUserToProject($this->coordinator, $this->proyekA, 'Equipment Coordinator');
        $access->assignUserToProject($this->coordinator, $this->proyekB, 'Equipment Coordinator');

        $cat = EquipmentCategory::create(['nama' => 'Excavator']);
        $this->excavator = Equipment::create([
            'kode_alat'             => 'EXC-01',
            'nama'                  => 'Komatsu PC200-8',
            'equipment_category_id' => $cat->id,
            'ownership_type'        => 'owned',
            'status'                => Equipment::STATUS_AVAILABLE,
            'hourly_rate'           => 400000,
            'daily_rate'            => 3000000,
            'hour_meter_current'    => 1000.00,
        ]);
    }

    public function test_equipment_cannot_be_reserved_for_overlapping_periods(): void
    {
        // Reserve EXC-01 for Proyek A: 10-20 June 2026
        $this->actingAs($this->coordinator)->post(route('equipment.assignments.store'), [
            'equipment_id'  => $this->excavator->id,
            'proyek_id'     => $this->proyekA->id,
            'start_date'    => '2026-06-10',
            'end_date'      => '2026-06-20',
            'operator_name' => 'Pak Ujang',
        ])->assertRedirect(route('equipment.operations.index'));

        $this->assertEquals(Equipment::STATUS_ASSIGNED, $this->excavator->fresh()->status);

        // Overlapping assignment for Proyek B: 15-25 June 2026 -> MUST FAIL
        $this->actingAs($this->coordinator)->post(route('equipment.assignments.store'), [
            'equipment_id' => $this->excavator->id,
            'proyek_id'    => $this->proyekB->id,
            'start_date'   => '2026-06-15',
            'end_date'     => '2026-06-25',
        ])->assertSessionHasErrors('start_date');

        // Overlapping outbound client rental: 18-22 June 2026 -> MUST FAIL
        $this->actingAs($this->coordinator)->post(route('equipment.rentals.store'), [
            'direction'    => EquipmentRental::DIRECTION_OUTBOUND_CLIENT,
            'equipment_id' => $this->excavator->id,
            'client_name'  => 'PT Karya Konstruksi',
            'start_date'   => '2026-06-18',
            'end_date'     => '2026-06-22',
            'rate_type'    => 'daily',
            'rate_amount'  => 3500000,
        ])->assertSessionHasErrors('start_date');

        // Non-overlapping assignment for Proyek B: 21-30 June 2026 -> SUCCEEDS
        $this->actingAs($this->coordinator)->post(route('equipment.assignments.store'), [
            'equipment_id' => $this->excavator->id,
            'proyek_id'    => $this->proyekB->id,
            'start_date'   => '2026-06-21',
            'end_date'     => '2026-06-30',
        ])->assertRedirect(route('equipment.operations.index'));

        $this->assertEquals(2, EquipmentAssignment::count());
    }

    public function test_operation_log_validates_hour_meter_and_daily_24h_limit(): void
    {
        // Backwards HM (< 1000.00) -> MUST FAIL
        $this->actingAs($this->coordinator)->post(route('equipment.logs.store'), [
            'equipment_id' => $this->excavator->id,
            'proyek_id'    => $this->proyekA->id,
            'tanggal'      => '2026-06-11',
            'hm_start'     => 995.0,
            'hm_end'       => 1002.0,
        ])->assertSessionHasErrors('hm_start');

        // > 24 hours in one day (1000 -> 1026 = 26h) -> MUST FAIL
        $this->actingAs($this->coordinator)->post(route('equipment.logs.store'), [
            'equipment_id' => $this->excavator->id,
            'proyek_id'    => $this->proyekA->id,
            'tanggal'      => '2026-06-11',
            'hm_start'     => 1000.0,
            'hm_end'       => 1026.0,
        ])->assertSessionHasErrors('hm_end');

        // Valid 8.5 hours operation log -> updates equipment hour_meter_current
        $this->actingAs($this->coordinator)->post(route('equipment.logs.store'), [
            'equipment_id'    => $this->excavator->id,
            'proyek_id'       => $this->proyekA->id,
            'tanggal'         => '2026-06-11',
            'hm_start'        => 1000.0,
            'hm_end'          => 1008.5,
            'idle_hours'      => 1.5,
            'fuel_used_liter' => 140,
            'operator_name'   => 'Pak Ujang',
        ])->assertRedirect(route('equipment.operations.index'));

        $log = EquipmentOperationLog::firstOrFail();
        $this->assertEquals(8.5, $log->operating_hours);
        $this->assertEquals(1008.5, $this->excavator->fresh()->hour_meter_current);
    }

    public function test_maintenance_lifecycle_updates_equipment_status(): void
    {
        $this->actingAs($this->coordinator)->post(route('equipment.maintenances.store'), [
            'equipment_id'  => $this->excavator->id,
            'tipe'          => 'preventive',
            'tanggal_mulai' => '2026-06-01',
            'biaya'         => 2500000,
            'deskripsi'     => 'Servis berkala 1000 HM',
        ])->assertRedirect();

        $this->assertEquals(Equipment::STATUS_MAINTENANCE, $this->excavator->fresh()->status);

        $mnt = EquipmentMaintenance::firstOrFail();
        $this->actingAs($this->coordinator)->post(route('equipment.maintenances.complete', $mnt))->assertRedirect();

        $this->assertEquals(EquipmentMaintenance::STATUS_COMPLETED, $mnt->fresh()->status);
        $this->assertEquals(Equipment::STATUS_AVAILABLE, $this->excavator->fresh()->status);
    }
}
