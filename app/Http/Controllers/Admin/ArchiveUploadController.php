<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArchiveChunkRequest;
use App\Services\ChunkedUpload;
use App\Services\PublicFileStorage;
use Illuminate\Http\JsonResponse;

class ArchiveUploadController extends Controller
{
    /**
     * یک تکه از فایل zip/rar آلبوم را می‌گیرد. تا کامل نشدن همه‌ی تکه‌ها فقط {complete:false} برمی‌گردد؛
     * با رسیدن آخرین تکه، فایل ساخته می‌شود و توکن موقت (مثل آپلود mp3) برگردانده می‌شود.
     */
    public function store(ArchiveChunkRequest $request, ChunkedUpload $uploads, PublicFileStorage $files): JsonResponse
    {
        $files->purgeStaleTemporary();

        $result = $uploads->receive(
            $request->file('chunk'),
            $request->string('upload_id')->toString(),
            $request->integer('index'),
            $request->integer('total'),
            $request->string('name')->toString(),
            $request->user(),
        );

        if ($result === null) {
            return response()->json(['complete' => false, 'received' => $request->integer('index')]);
        }

        return response()->json(['complete' => true] + $result);
    }
}
