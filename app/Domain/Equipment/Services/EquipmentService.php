<?php

namespace App\Domain\Equipment\Services;

use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\NumberingService;
use App\Domain\Equipment\Models\Equipment;
use App\Domain\Equipment\Models\EquipmentAssignment;
use App\Domain\Equipment\Models\EquipmentMaintenance;
use App\Domain\Equipment\Models\EquipmentOperationLog;
use App\Domain\Equipment\Models\EquipmentRental;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipmentService
{
    public function __construct(
        private readonly NumberingService $numberingService,
        private readonly AuditService $auditService
    ) {
    }

    /**
     * Reserve/assign equipment to a project while preventing overlapping reservation periods (Rule #10).
     */
    public function assignToProject(array $data, User $actor): EquipmentAssignment
    {
        return DB::transaction(function () use ($data, $actor) {
            $equipment = Equipment::whereKey($data['equipment_id'])->lockForUpdate()->firstOrFail();

            if ($equipment->status === Equipment::STATUS_RETIRED) {
                throw ValidationException::withMessages([
                    'equipment_id' => 'Alat berat ini sudah berstatus retired dan tidak dapat digunakan.',
                ]);
            }

            $this->assertNoScheduleOverlap($equipment, $data['start_date'], $data['end_date']);

            $assignment = EquipmentAssignment::create([
                'no_assignment' => $this->numberingService->generateUniqueCode('EQA', 'equipment_assignments', 'no_assignment'),
                'equipment_id'  => $equipment->id,
                'proyek_id'     => $data['proyek_id'],
                'start_date'    => $data['start_date'],
                'end_date'      => $data['end_date'],
                'status'        => EquipmentAssignment::STATUS_ACTIVE,
                'operator_name' => $data['operator_name'] ?? null,
                'notes'         => $data['notes'] ?? null,
                'created_by'    => $actor->id,
            ]);

            if ($equipment->status === Equipment::STATUS_AVAILABLE) {
                $equipment->update(['status' => Equipment::STATUS_ASSIGNED]);
            }

            $this->auditService->log('equipment.assigned', $assignment, null, $assignment->toArray(), $assignment->proyek_id, $actor);

            return $assignment;
        });
    }

    public function completeAssignment(EquipmentAssignment $assignment, User $actor): EquipmentAssignment
    {
        return DB::transaction(function () use ($assignment, $actor) {
            $locked = EquipmentAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $equipment = Equipment::whereKey($locked->equipment_id)->lockForUpdate()->firstOrFail();

            $locked->update(['status' => EquipmentAssignment::STATUS_COMPLETED]);

            $hasOtherActive = EquipmentAssignment::where('equipment_id', $equipment->id)
                ->whereIn('status', [EquipmentAssignment::STATUS_RESERVED, EquipmentAssignment::STATUS_ACTIVE])
                ->exists();

            if (! $hasOtherActive && $equipment->status === Equipment::STATUS_ASSIGNED) {
                $equipment->update(['status' => Equipment::STATUS_AVAILABLE]);
            }

            $this->auditService->log('equipment.assignment_completed', $locked, null, ['status' => 'completed'], $locked->proyek_id, $actor);

            return $locked->fresh();
        });
    }

    /**
     * Create an equipment rental contract (outbound to client or inbound from vendor).
     * Outbound rentals also enforce overlap protection (Rule #10).
     */
    public function createRental(array $data, User $actor): EquipmentRental
    {
        return DB::transaction(function () use ($data, $actor) {
            $equipment = Equipment::whereKey($data['equipment_id'])->lockForUpdate()->firstOrFail();

            if ($data['direction'] === EquipmentRental::DIRECTION_OUTBOUND_CLIENT) {
                $this->assertNoScheduleOverlap($equipment, $data['start_date'], $data['end_date']);
            }

            $days = max(1, (int) Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1);
            $rate = (float) $data['rate_amount'];
            $estimatedTotal = match ($data['rate_type']) {
                'hourly'  => round($rate * 8 * $days, 2),
                'monthly' => round($rate * max(1, ceil($days / 30)), 2),
                default   => round($rate * $days, 2),
            };

            $rental = EquipmentRental::create([
                'no_rental'       => $this->numberingService->generateUniqueCode('RNT', 'equipment_rentals', 'no_rental'),
                'direction'       => $data['direction'],
                'proyek_id'       => $data['proyek_id'] ?? null,
                'supplier_id'     => $data['supplier_id'] ?? null,
                'client_name'     => $data['client_name'] ?? null,
                'equipment_id'    => $equipment->id,
                'start_date'      => $data['start_date'],
                'end_date'        => $data['end_date'],
                'rate_type'       => $data['rate_type'],
                'rate_amount'     => $rate,
                'estimated_total' => $estimatedTotal,
                'status'          => EquipmentRental::STATUS_ACTIVE,
                'notes'           => $data['notes'] ?? null,
                'created_by'      => $actor->id,
            ]);

            $this->auditService->log('equipment.rental_created', $rental, null, $rental->toArray(), $rental->proyek_id, $actor);

            return $rental;
        });
    }

    /**
     * Record daily operation hours with strict hour-meter & daily-limit validation (Rule #11).
     */
    public function recordOperationLog(array $data, User $actor): EquipmentOperationLog
    {
        return DB::transaction(function () use ($data, $actor) {
            $equipment = Equipment::whereKey($data['equipment_id'])->lockForUpdate()->firstOrFail();

            $hmStart = round((float) $data['hm_start'], 2);
            $hmEnd = round((float) $data['hm_end'], 2);
            $idleHours = round((float) ($data['idle_hours'] ?? 0), 2);
            $fuelUsed = round((float) ($data['fuel_used_liter'] ?? 0), 2);

            if ($hmStart < (float) $equipment->hour_meter_current) {
                throw ValidationException::withMessages([
                    'hm_start' => "HM awal ({$hmStart}) tidak boleh lebih kecil dari HM alat saat ini ({$equipment->hour_meter_current}).",
                ]);
            }

            if ($hmEnd < $hmStart) {
                throw ValidationException::withMessages([
                    'hm_end' => 'HM akhir harus lebih besar atau sama dengan HM awal.',
                ]);
            }

            $operatingHours = round($hmEnd - $hmStart, 2);

            if (($operatingHours + $idleHours) > 24.0) {
                throw ValidationException::withMessages([
                    'hm_end' => "Total jam operasi + idle ({$operatingHours} + {$idleHours}) tidak boleh melebihi 24 jam dalam satu hari.",
                ]);
            }

            $log = EquipmentOperationLog::create([
                'equipment_id'    => $equipment->id,
                'assignment_id'   => $data['assignment_id'] ?? null,
                'proyek_id'       => $data['proyek_id'] ?? null,
                'tanggal'         => $data['tanggal'],
                'hm_start'        => $hmStart,
                'hm_end'          => $hmEnd,
                'operating_hours' => $operatingHours,
                'idle_hours'      => $idleHours,
                'fuel_used_liter' => $fuelUsed,
                'operator_name'   => $data['operator_name'] ?? null,
                'notes'           => $data['notes'] ?? null,
                'created_by'      => $actor->id,
            ]);

            $equipment->update(['hour_meter_current' => $hmEnd]);

            $this->auditService->log('equipment.operation_logged', $log, null, $log->toArray(), $log->proyek_id, $actor);

            return $log;
        });
    }

    public function recordMaintenance(array $data, User $actor): EquipmentMaintenance
    {
        return DB::transaction(function () use ($data, $actor) {
            $equipment = Equipment::whereKey($data['equipment_id'])->lockForUpdate()->firstOrFail();

            $maintenance = EquipmentMaintenance::create([
                'no_maintenance'  => $this->numberingService->generateUniqueCode('MNT', 'equipment_maintenances', 'no_maintenance'),
                'equipment_id'    => $equipment->id,
                'tipe'            => $data['tipe'],
                'tanggal_mulai'   => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
                'biaya'           => $data['biaya'] ?? 0,
                'vendor_name'     => $data['vendor_name'] ?? null,
                'status'          => $data['status'] ?? EquipmentMaintenance::STATUS_IN_PROGRESS,
                'deskripsi'       => $data['deskripsi'] ?? null,
                'created_by'      => $actor->id,
            ]);

            if ($maintenance->status === EquipmentMaintenance::STATUS_IN_PROGRESS) {
                $equipment->update(['status' => Equipment::STATUS_MAINTENANCE]);
            }

            $this->auditService->log('equipment.maintenance_recorded', $maintenance, null, $maintenance->toArray(), null, $actor);

            return $maintenance;
        });
    }

    public function completeMaintenance(EquipmentMaintenance $maintenance, User $actor): EquipmentMaintenance
    {
        return DB::transaction(function () use ($maintenance, $actor) {
            $locked = EquipmentMaintenance::whereKey($maintenance->id)->lockForUpdate()->firstOrFail();
            $equipment = Equipment::whereKey($locked->equipment_id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status'          => EquipmentMaintenance::STATUS_COMPLETED,
                'tanggal_selesai' => $locked->tanggal_selesai ?? now()->toDateString(),
            ]);

            $hasActiveAssignment = EquipmentAssignment::where('equipment_id', $equipment->id)
                ->whereIn('status', [EquipmentAssignment::STATUS_RESERVED, EquipmentAssignment::STATUS_ACTIVE])
                ->exists();

            $equipment->update([
                'status' => $hasActiveAssignment ? Equipment::STATUS_ASSIGNED : Equipment::STATUS_AVAILABLE,
            ]);

            $this->auditService->log('equipment.maintenance_completed', $locked, null, ['status' => 'completed'], null, $actor);

            return $locked->fresh();
        });
    }

    private function assertNoScheduleOverlap(Equipment $equipment, string $startDate, string $endDate): void
    {
        $overlappingAssignment = EquipmentAssignment::where('equipment_id', $equipment->id)
            ->whereIn('status', [EquipmentAssignment::STATUS_RESERVED, EquipmentAssignment::STATUS_ACTIVE])
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->first();

        if ($overlappingAssignment) {
            throw ValidationException::withMessages([
                'start_date' => "Alat {$equipment->kode_alat} sudah dipesan pada periode {$overlappingAssignment->start_date->format('d M Y')} – {$overlappingAssignment->end_date->format('d M Y')} ({$overlappingAssignment->no_assignment}).",
            ]);
        }

        $overlappingRental = EquipmentRental::where('equipment_id', $equipment->id)
            ->where('direction', EquipmentRental::DIRECTION_OUTBOUND_CLIENT)
            ->whereIn('status', [EquipmentRental::STATUS_DRAFT, EquipmentRental::STATUS_ACTIVE])
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->first();

        if ($overlappingRental) {
            throw ValidationException::withMessages([
                'start_date' => "Alat {$equipment->kode_alat} sedang disewa klien pada periode {$overlappingRental->start_date->format('d M Y')} – {$overlappingRental->end_date->format('d M Y')} ({$overlappingRental->no_rental}).",
            ]);
        }
    }
}
