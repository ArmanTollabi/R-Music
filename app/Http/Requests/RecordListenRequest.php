<?php

namespace App\Http\Requests;

use App\Services\SongTraffic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordListenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source' => ['required', 'string', Rule::in(SongTraffic::SOURCES)],
        ];
    }
}
