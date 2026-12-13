<?php

namespace App\Http\Controllers\Core;

use App\Domain\Core\Models\Document;
use App\Domain\Core\Services\AccessControlService;
use App\Domain\Core\Services\DocumentService;
use App\Http\Controllers\Controller;
use App\Models\Proyek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documentService,
        private readonly AccessControlService $accessControlService
    ) {
    }

    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $documents = Document::with(['proyek', 'uploader'])
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            })
            ->when($request->q, fn ($q) => $q->where('title', 'like', "%{$request->q}%"))
            ->when($request->proyek_id, fn ($q) => $q->where('proyek_id', $request->proyek_id))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $proyekQuery = Proyek::orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        return view('core.documents.index', compact('documents', 'proyeks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'proyek_id' => ['required', 'exists:proyeks,id'],
            'title'     => ['required', 'string', 'max:150'],
            'category'  => ['required', 'in:contract,drawing,boq,rab,permit,hse,invoice,general'],
            'file'      => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png'],
        ]);

        $proyek = Proyek::findOrFail($data['proyek_id']);

        if (! $request->user()->canAccessProyek($proyek)) {
            abort(403, 'Anda tidak memiliki akses ke proyek ini.');
        }

        $this->documentService->upload(
            $proyek,
            $request->file('file'),
            $data['title'],
            $data['category'],
            $request->user(),
            $proyek->id
        );

        return back()->with('success', 'Dokumen berhasil diunggah.');
    }

    public function download(Request $request, Document $document)
    {
        if ($document->proyek_id && ! $request->user()->canAccessProyek($document->proyek_id)) {
            abort(403, 'Anda tidak memiliki akses ke dokumen proyek ini.');
        }

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'Berkas dokumen tidak ditemukan di penyimpanan.');
        }

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function destroy(Request $request, Document $document)
    {
        if ($document->proyek_id && ! $request->user()->canAccessProyek($document->proyek_id)) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus dokumen proyek ini.');
        }

        $this->documentService->delete($document, $request->user());

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }
}
