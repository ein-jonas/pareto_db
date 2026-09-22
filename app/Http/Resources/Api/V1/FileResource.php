<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'app_id' => $this->app_id,
            'record_id' => $this->record_id,
            'original_name' => $this->original_name,
            'logical_path' => $this->logical_path,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'checksum' => $this->checksum,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
