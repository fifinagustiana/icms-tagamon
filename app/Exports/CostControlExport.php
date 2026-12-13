<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CostControlExport implements FromCollection, WithHeadings
{
    public function __construct(
        private readonly array $summary
    ) {
    }

    public function headings(): array
    {
        return ['Kategori Biaya', 'Anggaran (Budget)', 'Komitmen Terbuka (Open PO)', 'Biaya Aktual (Actual)', 'Sisa Anggaran (Variance)'];
    }

    public function collection()
    {
        $rows = collect();

        foreach ($this->summary['by_category'] as $category => $vals) {
            $rows->push([
                'kategori'   => strtoupper($category),
                'budget'     => $vals['budget'],
                'commitment' => $vals['commitment'],
                'actual'     => $vals['actual'],
                'variance'   => $vals['variance'],
            ]);
        }

        $rows->push([
            'kategori'   => 'TOTAL PROYEK',
            'budget'     => $this->summary['budget_total'],
            'commitment' => $this->summary['commitment_total'],
            'actual'     => $this->summary['actual_total'],
            'variance'   => $this->summary['remaining_budget'],
        ]);

        return $rows;
    }
}
