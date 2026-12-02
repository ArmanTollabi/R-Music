<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Services\ChunkedUpload;
use Illuminate\Foundation\Http\FormRequest;

class ArchiveChunkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('accessAdmin', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'chunk' => ['required', 'file', 'max:'.(int) ceil(ChunkedUpload::CHUNK_BYTES / 1024 * 1.05)],
            'upload_id' => ['required', 'string', 'regex:/^[a-f0-9]{32}$/'],
            'total' => ['required', 'integer', 'min:1', 'max:'.ChunkedUpload::maxChunks()],
            'index' => ['required', 'integer', 'min:0', 'lt:total'],
            'name' => ['required', 'string', 'max:190'],
        ];
    }

    public function attributes(): array
    {
        return ['chunk' => __('admin.archive.attribute'), 'name' => __('admin.archive.attribute')];
    }
}
