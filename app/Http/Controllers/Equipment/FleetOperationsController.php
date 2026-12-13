<?php

namespace App\Http\Controllers\Equipment;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Equipment\Models\Equipment;
use App\Domain\Equipment\Models\EquipmentAssignment;
use App\Domain\Equipment\Models\EquipmentMaintenance;
use App\Domain\Equipment\Models\EquipmentOperationLog;
use App\Domain\Equipment\Models\EquipmentRental;
use App\Domain\Equipment\Services\EquipmentService;
use App\Http\Controllers\Controller;
use App\Models\Proyek;
use App\Models\Supplier;
use Illuminate\Http\Request;

class FleetOperationsController extends Controller
{
    public function __construct(
        private readonly EquipmentService $equipmentService,
        private readonly AccessControlService $accessControlService
    ) {
    }

    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $assignments = EquipmentAssignment::with(['equipment', 'proyek'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest()
            ->limit(15)
            ->get();

        $rentals = EquipmentRental::with(['equipment', 'proyek', 'supplier'])
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            })
            ->latest()
            ->limit(15)
            ->get();

        $logs = EquipmentOperationLog::with(['equipment', 'proyek'])
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            })
            ->latest('tanggal')
            ->latest('id')
            ->limit(15)
            ->get();

        $maintenances = EquipmentMaintenance::with('equipment')->latest()->limit(15)->get();

        $equipments = Equipment::orderBy('kode_alat')->get();
        $proyekQuery = Proyek::where('status', 'aktif')->orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();
        $suppliers = Supplier::orderBy('nama')->get();

        return view('equipment.operations', compact(
            'assignments',
            'rentals',
            'logs',
            'maintenances',
            'equipments',
            'proyeks',
            'suppliers'
        ));
    }

    public function storeAssignment(Request $request)
    {
        $data = $request->validate([
            'equipment_id'  => ['required', 'exists:equipments,id'],
            'proyek_id'     => ['required', 'exists:proyeks,id'],
            'start_date'    => ['required', 'date'],
            'end_date'      => ['required', 'date', 'after_or_equal:start_date'],
            'operator_name' => ['nullable', 'string', 'max:120'],
            'notes'         => ['nullable', 'string'],
        ]);

        if (! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $this->equipmentService->assignToProject($data, $request->user());

        return redirect()->route('equipment.operations.index')
            ->with('success', 'Penugasan / reservasi alat berat berhasil disimpan.');
    }

    public function completeAssignment(Request $request, EquipmentAssignment $assignment)
    {
        if (! $request->user()->canAccessProyek($assignment->proyek_id)) {
            abort(403);
        }

        $this->equipmentService->completeAssignment($assignment, $request->user());

        return redirect()->route('equipment.operations.index')
            ->with('success', "Penugasan {$assignment->no_assignment} diselesaikan.");
    }

    public function storeRental(Request $request)
    {
        $data = $request->validate([
            'direction'    => ['required', 'in:outbound_to_client,inbound_from_vendor'],
            'equipment_id' => ['required', 'exists:equipments,id'],
            'proyek_id'    => ['nullable', 'exists:proyeks,id'],
            'supplier_id'  => ['nullable', 'exists:suppliers,id'],
            'client_name'  => ['nullable', 'string', 'max:150'],
            'start_date'   => ['required', 'date'],
            'end_date'     => ['required', 'date', 'after_or_equal:start_date'],
            'rate_type'    => ['required', 'in:hourly,daily,monthly'],
            'rate_amount'  => ['required', 'numeric', 'min:0'],
            'notes'        => ['nullable', 'string'],
        ]);

        if (! empty($data['proyek_id']) && ! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $this->equipmentService->createRental($data, $request->user());

        return redirect()->route('equipment.operations.index')
            ->with('success', 'Kontrak sewa alat berat berhasil dibuat.');
    }

    public function storeLog(Request $request)
    {
        $data = $request->validate([
            'equipment_id'    => ['required', 'exists:equipments,id'],
            'assignment_id'   => ['nullable', 'exists:equipment_assignments,id'],
            'proyek_id'       => ['nullable', 'exists:proyeks,id'],
            'tanggal'         => ['required', 'date'],
            'hm_start'        => ['required', 'numeric', 'min:0'],
            'hm_end'          => ['required', 'numeric', 'gte:hm_start'],
            'idle_hours'      => ['nullable', 'numeric', 'min:0', 'max:24'],
            'fuel_used_liter' => ['nullable', 'numeric', 'min:0'],
            'operator_name'   => ['nullable', 'string', 'max:120'],
            'notes'           => ['nullable', 'string'],
        ]);

        if (! empty($data['proyek_id']) && ! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $this->equipmentService->recordOperationLog($data, $request->user());

        return redirect()->route('equipment.operations.index')
            ->with('success', 'Log operasi alat berat berhasil dicatat & hour meter diperbarui.');
    }

    public function storeMaintenance(Request $request)
    {
        $data = $request->validate([
            'equipment_id'  => ['required', 'exists:equipments,id'],
            'tipe'          => ['required', 'in:preventive,corrective'],
            'tanggal_mulai' => ['required', 'date'],
            'biaya'         => ['nullable', 'numeric', 'min:0'],
            'vendor_name'   => ['nullable', 'string', 'max:150'],
            'deskripsi'     => ['nullable', 'string'],
        ]);

        $this->equipmentService->recordMaintenance($data, $request->user());

        return redirect()->route('equipment.operations.index')
            ->with('success', 'Data maintenance alat berat berhasil dicatat.');
    }

    public function completeMaintenance(Request $request, EquipmentMaintenance $maintenance)
    {
        $this->equipmentService->completeMaintenance($maintenance, $request->user());

        return redirect()->route('equipment.operations.index')
            ->with('success', "Maintenance {$maintenance->no_maintenance} selesai.");
    }
}
