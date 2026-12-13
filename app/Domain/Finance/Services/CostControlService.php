<?php

namespace App\Domain\Finance\Services;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Engineering\Models\RabItem;
use App\Domain\Equipment\Models\Equipment;
use App\Domain\Equipment\Models\EquipmentOperationLog;
use App\Domain\Equipment\Models\EquipmentRental;
use App\Domain\Execution\Models\Ncr;
use App\Domain\Finance\Models\ApInvoice;
use App\Domain\Finance\Models\ArBilling;
use App\Domain\Logistics\Models\MaterialIssueItem;
use App\Domain\Logistics\Models\WarehouseStock;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Models\MaterialKeluar;
use App\Models\Proyek;

class CostControlService
{
    /**
     * Compute Budget vs Open Commitment vs Actual Cost per project without double-counting (Rule #14):
     * - Budget: Approved RAB items from latest approved BudgetVersion
     * - Open Commitment: Unreceived remainder on approved/partial_received POs (qty_ordered - qty_received) * unit_price
     * - Actual Material Cost: Posted MaterialIssueItems + MaterialKeluar (snapshot total_price)
     * - Actual Equipment Cost: Operation logs (operating_hours * hourly_rate) + vendor inbound rentals
     * - Actual Other Costs (Labor/Subcon/Overhead): Posted non-PO/non-rental AP Invoices
     */
    public function projectSummary(Proyek $proyek): array
    {
        $categories = ['material', 'labor', 'equipment', 'subcon', 'overhead'];
        $byCategory = [];
        foreach ($categories as $cat) {
            $byCategory[$cat] = [
                'budget'     => 0.0,
                'commitment' => 0.0,
                'actual'     => 0.0,
                'variance'   => 0.0,
            ];
        }

        // 1. Budget from latest approved BudgetVersion
        $activeBudget = $proyek->activeBudgetVersion();
        if ($activeBudget) {
            $rabSums = RabItem::where('budget_version_id', $activeBudget->id)
                ->selectRaw('cost_category, SUM(subtotal) as total')
                ->groupBy('cost_category')
                ->pluck('total', 'cost_category');

            foreach ($categories as $cat) {
                $byCategory[$cat]['budget'] = round((float) ($rabSums[$cat] ?? 0), 2);
            }
        }

        // 2. Open Commitments (only unreceived PO remainder so received goods are NOT double-counted)
        $openPos = PurchaseOrder::with('items')
            ->where('proyek_id', $proyek->id)
            ->whereIn('status', [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIAL_RECEIVED])
            ->get();

        $poCommitment = 0.0;
        foreach ($openPos as $po) {
            $taxFactor = (float) $po->subtotal > 0
                ? ((float) $po->total_amount / (float) $po->subtotal)
                : 1.0;

            foreach ($po->items as $item) {
                $rem = $item->remainingQty();
                if ($rem > 0) {
                    $poCommitment += round($rem * (float) $item->unit_price * $taxFactor, 2);
                }
            }
        }
        $byCategory['material']['commitment'] = round($poCommitment, 2);

        // 3. Actual Material Cost (using historical snapshot prices!)
        $issueActual = (float) MaterialIssueItem::whereHas('issue', function ($q) use ($proyek) {
            $q->where('proyek_id', $proyek->id)->where('status', 'posted');
        })->sum('total_cost');

        $legacyKeluarActual = (float) MaterialKeluar::where('proyek_id', $proyek->id)
            ->where('status', MaterialKeluar::STATUS_POSTED)
            ->sum('total_price');

        $byCategory['material']['actual'] = round($issueActual + $legacyKeluarActual, 2);

        // 4. Actual Equipment Cost (Operation Logs + Vendor Inbound Rentals)
        $opLogs = EquipmentOperationLog::with('equipment:id,hourly_rate')
            ->where('proyek_id', $proyek->id)
            ->get();

        $opLogCost = $opLogs->sum(function (EquipmentOperationLog $log) {
            return round((float) $log->operating_hours * (float) ($log->equipment->hourly_rate ?? 0), 2);
        });

        $vendorRentalCost = (float) EquipmentRental::where('proyek_id', $proyek->id)
            ->where('direction', EquipmentRental::DIRECTION_INBOUND_VENDOR)
            ->whereIn('status', [EquipmentRental::STATUS_ACTIVE, EquipmentRental::STATUS_COMPLETED])
            ->sum('estimated_total');

        $byCategory['equipment']['actual'] = round($opLogCost + $vendorRentalCost, 2);

        // 5. Actual Non-PO / Non-Rental AP Invoices (Labor, Subcon, Overhead, or Direct Equipment Services)
        $directApInvoices = ApInvoice::with('costCode')
            ->where('proyek_id', $proyek->id)
            ->where('status', '!=', ApInvoice::STATUS_VOID)
            ->whereNull('purchase_order_id')
            ->whereNull('equipment_rental_id')
            ->get();

        foreach ($directApInvoices as $inv) {
            $cat = $inv->costCode?->kategori ?? 'overhead';
            if (isset($byCategory[$cat])) {
                $byCategory[$cat]['actual'] = round($byCategory[$cat]['actual'] + (float) $inv->total_amount, 2);
            }
        }

        // Totals & Variance
        $budgetTotal = 0.0;
        $commitmentTotal = 0.0;
        $actualTotal = 0.0;

        foreach ($categories as $cat) {
            $byCategory[$cat]['variance'] = round(
                $byCategory[$cat]['budget'] - $byCategory[$cat]['commitment'] - $byCategory[$cat]['actual'],
                2
            );
            $budgetTotal += $byCategory[$cat]['budget'];
            $commitmentTotal += $byCategory[$cat]['commitment'];
            $actualTotal += $byCategory[$cat]['actual'];
        }

        $apOutstanding = (float) ApInvoice::where('proyek_id', $proyek->id)
            ->whereIn('status', [ApInvoice::STATUS_UNPAID, ApInvoice::STATUS_PARTIAL])
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as rem')
            ->value('rem');

        $arOutstanding = (float) ArBilling::where('proyek_id', $proyek->id)
            ->whereIn('status', [ArBilling::STATUS_UNPAID, ArBilling::STATUS_PARTIAL])
            ->selectRaw('COALESCE(SUM(nilai_netto - received_amount), 0) as rem')
            ->value('rem');

        return [
            'proyek'            => $proyek,
            'contract_value'    => $proyek->effectiveContractValue(),
            'physical_progress' => $proyek->officialPhysicalProgress(),
            'budget_version'    => $activeBudget,
            'budget_total'      => round($budgetTotal, 2),
            'commitment_total'  => round($commitmentTotal, 2),
            'actual_total'      => round($actualTotal, 2),
            'remaining_budget'  => round($budgetTotal - $commitmentTotal - $actualTotal, 2),
            'by_category'       => $byCategory,
            'ap_outstanding'    => round($apOutstanding, 2),
            'ar_outstanding'    => round($arOutstanding, 2),
        ];
    }

    public function executivePortfolioSummary(?array $accessibleProyekIds = null): array
    {
        $proyeks = Proyek::query()
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('id', $accessibleProyekIds))
            ->get();

        $totalBudget = 0.0;
        $totalCommitment = 0.0;
        $totalActual = 0.0;
        $totalContract = 0.0;
        $totalApOutstanding = 0.0;
        $totalArOutstanding = 0.0;

        foreach ($proyeks as $proyek) {
            $summary = $this->projectSummary($proyek);
            $totalBudget += $summary['budget_total'];
            $totalCommitment += $summary['commitment_total'];
            $totalActual += $summary['actual_total'];
            $totalContract += $summary['contract_value'];
            $totalApOutstanding += $summary['ap_outstanding'];
            $totalArOutstanding += $summary['ar_outstanding'];
        }

        $inventoryValuation = (float) WarehouseStock::with('material:id,harga')
            ->get()
            ->sum(fn (WarehouseStock $s) => round((float) $s->qty_on_hand * (float) ($s->material->harga ?? 0), 2));

        $pendingApprovals = ApprovalRequest::where('status', ApprovalRequest::STATUS_PENDING)
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            })
            ->count();

        $openNcrs = Ncr::whereIn('status', [Ncr::STATUS_OPEN, Ncr::STATUS_IN_PROGRESS])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->count();

        $assignedEquipments = Equipment::where('status', Equipment::STATUS_ASSIGNED)->count();
        $totalEquipments = Equipment::count();

        return [
            'active_projects_count' => $proyeks->where('status', 'aktif')->count(),
            'total_contract_value'  => round($totalContract, 2),
            'total_budget'          => round($totalBudget, 2),
            'total_commitment'      => round($totalCommitment, 2),
            'total_actual_cost'     => round($totalActual, 2),
            'inventory_valuation'   => round($inventoryValuation, 2),
            'ap_outstanding'        => round($totalApOutstanding, 2),
            'ar_outstanding'        => round($totalArOutstanding, 2),
            'pending_approvals'     => $pendingApprovals,
            'open_ncrs'             => $openNcrs,
            'assigned_equipments'   => $assignedEquipments,
            'total_equipments'      => $totalEquipments,
        ];
    }
}
