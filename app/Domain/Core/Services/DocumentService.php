<?php

namespace App\Domain\Core\Services;

use App\Domain\Core\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DocumentService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {
    }

    public function upload(
        Model $documentable,
        UploadedFile $file,
        string $title,
        string $category,
        User $uploader,
        ?int $proyekId = null
    ): Document {
        return DB::transaction(function () use ($documentable, $file, $title, $category, $uploader, $proyekId) {
            $path = $file->store('documents/' . now()->format('Y/m'), 'local');

            $document = Document::create([
                'documentable_type' => $documentable->getMorphClass(),
                'documentable_id'   => $documentable->getKey(),
                'proyek_id'         => $proyekId,
                'title'             => $title,
                'category'          => $category,
                'file_path'         => $path,
                'original_name'     => $file->getClientOriginalName(),
                'mime_type'         => $file->getClientMimeType(),
                'file_size'         => $file->getSize() ?? 0,
                'uploaded_by'       => $uploader->id,
            ]);

            $this->auditService->log(
                'document.uploaded',
                $document,
                null,
                [
                    'title'         => $title,
                    'category'      => $category,
                    'original_name' => $document->original_name,
                ],
                $proyekId,
                $uploader
            );

            return $document;
        });
    }

    public function delete(Document $document, User $actor): void
    {
        DB::transaction(function () use ($document, $actor) {
            $snapshot = $document->only(['id', 'title', 'original_name', 'proyek_id']);
            $path = $document->file_path;

            $document->delete();

            if ($path && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }

            $this->auditService->log(
                'document.deleted',
                null,
                $snapshot,
                null,
                $snapshot['proyek_id'],
                $actor
            );
        });
    }
}
