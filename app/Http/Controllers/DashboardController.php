<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Services\CostControlService;
use App\Models\Material;
use App\Models\MaterialKeluar;
use App\Models\MaterialMasuk;
use App\Models\Proyek;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __construct(
        private readonly CostControlService $costControlService
    ) {
    }

    public function index(Request $request)
    {
        $today = Carbon::today();
        $user = $request->user();
        $accessibleProyekIds = $user?->accessibleProyekIds();

        $masukBase = MaterialMasuk::query()
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            });

        $keluarBase = MaterialKeluar::query()
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds));

        $stats = [
            'total_material'  => Material::count(),
            'masuk_hari_ini'  => (clone $masukBase)->whereDate('tanggal', $today)->count(),
            'keluar_hari_ini' => (clone $keluarBase)->whereDate('tanggal', $today)->count(),
            'stok_menipis'    => Material::menipis()->count(),
        ];

        // 7 hari terakhir untuk grafik arus material
        $chartLabels = [];
        $chartMasuk  = [];
        $chartKeluar = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $chartLabels[] = $date->translatedFormat('D');
            $chartMasuk[]  = (int) (clone $masukBase)->whereDate('tanggal', $date)->sum('jumlah');
            $chartKeluar[] = (int) (clone $keluarBase)->whereDate('tanggal', $date)->sum('jumlah');
        }

        // Peringatan stok menipis (maksimal 5 item terendah)
        $lowStock = Material::menipis()
            ->orderBy('stok')
            ->limit(5)
            ->get()
            ->map(fn ($m) => [
                'nama'   => $m->nama,
                'sisa'   => $m->stok,
                'min'    => $m->stok_minimum,
                'satuan' => $m->satuan,
            ])
            ->toArray();

        // Proyek aktif (progres resmi berbasis measurement fisik terverifikasi — Rule #13)
        $proyekAktif = Proyek::where('status', 'aktif')
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('id', $accessibleProyekIds))
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn ($p) => [
                'nama'     => $p->nama,
                'progress' => $p->officialPhysicalProgress(),
            ])
            ->toArray();

        // Riwayat transaksi terbaru (gabungan MaterialMasuk & MaterialKeluar)
        $latestMasuk = (clone $masukBase)->with(['material', 'proyek', 'supplier'])
            ->latest('tanggal')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn ($m) => [
                'tipe'      => 'masuk',
                'material'  => $m->material->nama ?? '-',
                'jumlah'    => $m->jumlah . ' ' . ($m->material->satuan ?? ''),
                'proyek'    => optional($m->proyek)->nama ?? (optional($m->supplier)->nama ?? '-'),
                'waktu'     => $m->created_at ? $m->created_at->format('H:i') : $m->tanggal->format('d/m'),
                'timestamp' => $m->created_at ?? $m->tanggal,
            ]);

        $latestKeluar = (clone $keluarBase)->with(['material', 'proyek'])
            ->latest('tanggal')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn ($k) => [
                'tipe'      => 'keluar',
                'material'  => $k->material->nama ?? '-',
                'jumlah'    => $k->jumlah . ' ' . ($k->material->satuan ?? ''),
                'proyek'    => optional($k->proyek)->nama ?? '-',
                'waktu'     => $k->created_at ? $k->created_at->format('H:i') : $k->tanggal->format('d/m'),
                'timestamp' => $k->created_at ?? $k->tanggal,
            ]);

        $riwayat = $latestMasuk->concat($latestKeluar)
            ->sortByDesc('timestamp')
            ->take(5)
            ->values()
            ->toArray();

        $executive = $this->costControlService->executivePortfolioSummary($accessibleProyekIds);

        return view('dashboard', compact(
            'stats', 'chartLabels', 'chartMasuk', 'chartKeluar', 'lowStock', 'proyekAktif', 'riwayat', 'executive'
        ));
    }
}
