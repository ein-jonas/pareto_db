<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreFileRequest;
use App\Http\Resources\Api\V1\FileResource;
use App\Models\App;
use App\Models\AppGrant;
use App\Models\Record;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FileController extends Controller
{
    public function store(StoreFileRequest $request, string $appId): JsonResponse
    {
        $storedFile = $this->storeUploadedFile($request, $appId);

        return (new FileResource($storedFile))->response()->setStatusCode(201);
    }

    protected function storeUploadedFile(StoreFileRequest $request, string $appId): StoredFile
    {
        $owner = $this->owner($request);
        $app = $owner->apps()->findOrFail($appId);
        $upload = $request->file('upload');
        abort_if($upload === null, 422, 'An upload is required.');

        $size = (int) $upload->getSize();
        abort_if($size > $this->maxUploadBytes(), 413, 'File exceeds the upload limit.');
        $grant = $request->attributes->get('datahort_grant');
        if ($grant instanceof AppGrant && $grant->max_storage_bytes !== null) {
            $usedBytes = (int) $app->files()->sum('size_bytes');
            abort_if($usedBytes + $size > $grant->max_storage_bytes, 413, 'App storage quota exceeded.');
        }

        $originalName = basename(str_replace('\\', '/', $upload->getClientOriginalName())) ?: 'file';
        abort_if(Str::length($originalName) > 255, 422, 'Filename is too long.');
        $logicalPath = $this->normalizeLogicalPath(
            $request->string('logical_path')->toString() ?: $originalName
        );
        $record = $this->resolveRecord($request, $owner, $app);
        $storageName = (string) Str::uuid();
        $storagePath = $this->storageDirectory().'/'.$storageName;
        $checksum = hash_file('sha256', $upload->getRealPath());
        $mimeType = $upload->getMimeType() ?: 'application/octet-stream';

        try {
            $storedPath = Storage::disk($this->fileDisk())->putFileAs(
                $this->storageDirectory(),
                $upload,
                $storageName,
            );
            if ($storedPath === false) {
                throw new RuntimeException('The uploaded file could not be stored.');
            }

            $storedFile = new StoredFile([
                'original_name' => $originalName,
                'logical_path' => $logicalPath,
                'storage_name' => $storageName,
                'mime_type' => $mimeType,
                'size_bytes' => $size,
                'checksum' => $checksum,
            ]);
            $storedFile->owner()->associate($owner);
            $storedFile->app()->associate($app);
            $storedFile->record()->associate($record);
            $storedFile->save();
        } catch (UniqueConstraintViolationException) {
            Storage::disk($this->fileDisk())->delete($storagePath);
            abort(409, 'Logical path already exists.');
        } catch (Throwable $exception) {
            Storage::disk($this->fileDisk())->delete($storagePath);
            throw $exception;
        }

        return $storedFile;
    }

    public function show(Request $request, string $fileId): FileResource
    {
        return new FileResource($this->findOwnedFile($request, $fileId));
    }

    public function content(Request $request, string $fileId): StreamedResponse
    {
        $storedFile = $this->findOwnedFile($request, $fileId);
        $path = $this->storageDirectory().'/'.$storedFile->storage_name;
        abort_unless(Storage::disk($this->fileDisk())->exists($path), 404);

        return Storage::disk($this->fileDisk())->download(
            $path,
            $storedFile->original_name,
            [
                'Content-Type' => $storedFile->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function destroy(Request $request, string $fileId): Response
    {
        $this->findOwnedFile($request, $fileId)->delete();

        return response()->noContent();
    }

    private function resolveRecord(Request $request, User $owner, App $app): ?Record
    {
        $recordId = $request->input('record_id');
        if ($recordId === null || $recordId === '') {
            return null;
        }

        $record = Record::query()->whereBelongsTo($owner, 'owner')->findOrFail($recordId);
        abort_unless($record->collection()->where('app_id', $app->id)->exists(), 422);

        return $record;
    }

    protected function findOwnedFile(Request $request, string $fileId): StoredFile
    {
        return StoredFile::query()
            ->whereBelongsTo($this->owner($request), 'owner')
            ->findOrFail($fileId);
    }

    private function normalizeLogicalPath(string $path): string
    {
        $candidate = trim(str_replace('\\', '/', $path));
        abort_if($candidate === '' || Str::startsWith($candidate, '/'), 422);

        $parts = [];
        foreach (explode('/', $candidate) as $part) {
            if ($part === '..') {
                abort(422, 'Logical path must be a safe relative path.');
            }
            if ($part !== '' && $part !== '.') {
                $parts[] = $part;
            }
        }

        $normalized = implode('/', $parts);
        abort_if($normalized === '', 422, 'Logical path must include a filename.');

        return $normalized;
    }

    private function owner(Request $request): User
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 401);

        return $owner;
    }

    private function fileDisk(): string
    {
        return (string) config('datahort.file_disk');
    }

    private function storageDirectory(): string
    {
        return trim((string) config('datahort.file_directory'), '/');
    }

    private function maxUploadBytes(): int
    {
        return (int) config('datahort.max_upload_bytes');
    }
}
