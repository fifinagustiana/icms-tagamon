<?php

namespace App\Http\Controllers;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\NumberingService;
use App\Http\Requests\StoreProyekRequest;
use App\Http\Requests\UpdateProyekRequest;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProyekController extends Controller
{
    public function __construct(
        private readonly AccessControlService $accessControlService,
        private readonly AuditService $auditService,
        private readonly NumberingService $numberingService
    ) {
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Proyek::class);

        $query = Proyek::with('projectManager')
            ->when($request->q, function ($q) use ($request) {
                $q->where('nama', 'like', "%{$request->q}%")
                    ->orWhere('kode_proyek', 'like', "%{$request->q}%")
                    ->orWhere('klien', 'like', "%{$request->q}%");
            })
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest();

        $this->accessControlService->scopeProyeksQuery($query, $request->user());

        $proyeks = $query->paginate(10)->withQueryString();

        return view('data-proyek.index', compact('proyeks'));
    }

    public function create()
    {
        Gate::authorize('create', Proyek::class);

        $managers = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'jabatan']);
        $jenisPekerjaan = Proyek::JENIS_PEKERJAAN;

        return view('data-proyek.create', compact('managers', 'jenisPekerjaan'));
    }

    public function store(StoreProyekRequest $request)
    {
        Gate::authorize('create', Proyek::class);

        $data = $request->validated();
        $data['kode_proyek'] = $data['kode_proyek'] ?: $this->numberingService->generateUniqueCode('PRJ', 'proyeks', 'kode_proyek');
        $data['nilai_kontrak'] = $data['nilai_kontrak'] ?? 0;
        $data['retensi_persen'] = $data['retensi_persen'] ?? 5.00;

        $proyek = Proyek::create($data);

        if (! empty($data['project_manager_id'])) {
            $pm = User::find($data['project_manager_id']);
            if ($pm) {
                $this->accessControlService->assignUserToProject($pm, $proyek, 'Project Manager', true, $request->user());
            }
        }

        if ($request->user() && ! $request->user()->hasGlobalProjectAccess()) {
            $this->accessControlService->assignUserToProject($request->user(), $proyek, 'Project Owner', true, $request->user());
        }

        if (! $request->user()->hasGlobalProjectAccess()) {
            $this->accessControlService->assignUserToProject(
                $request->user(),
                $proyek,
                'Project Creator',
                true,
                $request->user()
            );
        }

        $this->auditService->log('proyek.created', $proyek, null, $proyek->toArray(), $proyek->id, $request->user());

        return redirect()->route('data-proyek.show', $proyek)
            ->with('success', 'Proyek berhasil ditambahkan.');
    }

    public function show(Proyek $data_proyek)
    {
        Gate::authorize('view', $data_proyek);

        $data_proyek->load([
            'projectManager',
            'contracts.addendums.approver',
            'contracts.addendums.approvalRequests',
            'milestones',
            'materialMasuks.material',
            'materialKeluars.material',
            'projectUsers.user',
            'documents.uploader',
        ]);

        return view('data-proyek.show', [
            'proyek' => $data_proyek,
            'effectiveValue' => $data_proyek->effectiveContractValue(),
        ]);
    }

    public function edit(Proyek $data_proyek)
    {
        Gate::authorize('update', $data_proyek);

        $managers = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'jabatan']);
        $jenisPekerjaan = Proyek::JENIS_PEKERJAAN;

        return view('data-proyek.edit', [
            'proyek' => $data_proyek,
            'managers' => $managers,
            'jenisPekerjaan' => $jenisPekerjaan,
        ]);
    }

    public function update(UpdateProyekRequest $request, Proyek $data_proyek)
    {
        Gate::authorize('update', $data_proyek);

        $data = $request->validated();
        $data['nilai_kontrak'] = $data['nilai_kontrak'] ?? 0;
        $data['retensi_persen'] = $data['retensi_persen'] ?? 5.00;

        $old = $data_proyek->only(['kode_proyek', 'nama', 'lokasi', 'klien', 'jenis_pekerjaan', 'nilai_kontrak', 'retensi_persen', 'project_manager_id', 'tanggal_mulai', 'tanggal_selesai', 'status', 'deskripsi']);
        $data_proyek->update($data);

        if (! empty($data['project_manager_id'])) {
            $pm = User::find($data['project_manager_id']);
            if ($pm) {
                $this->accessControlService->assignUserToProject($pm, $data_proyek, 'Project Manager', true, $request->user());
            }
        }

        $this->auditService->log('proyek.updated', $data_proyek, $old, $data, $data_proyek->id, $request->user());

        return redirect()->route('data-proyek.show', $data_proyek)
            ->with('success', 'Proyek berhasil diperbarui.');
    }

    public function destroy(Request $request, Proyek $data_proyek)
    {
        Gate::authorize('delete', $data_proyek);

        if ($data_proyek->materialKeluars()->exists() || $data_proyek->contracts()->exists()) {
            return back()->with('error', 'Proyek tidak bisa dihapus karena memiliki riwayat material keluar atau kontrak.');
        }

        $old = $data_proyek->toArray();
        $data_proyek->delete();

        $this->auditService->log('proyek.deleted', null, $old, null, null, $request->user());

        return redirect()->route('data-proyek.index')
            ->with('success', 'Proyek berhasil dihapus.');
    }
}
