<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Api\V1\FileController as ApiFileController;
use App\Http\Requests\Api\V1\StoreFileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FileController extends ApiFileController
{
    public function upload(StoreFileRequest $request, string $appId): RedirectResponse
    {
        $this->storeUploadedFile($request, $appId);

        return back()->with('status', 'Datei wurde hochgeladen.');
    }

    public function delete(Request $request, string $fileId): RedirectResponse
    {
        $this->findOwnedFile($request, $fileId)->delete();

        return back()->with('status', 'Datei wurde gelöscht.');
    }
}
