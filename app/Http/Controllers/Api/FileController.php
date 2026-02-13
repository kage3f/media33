<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Jobs\AssembleFileChunks;

class FileController extends Controller
{
    private function validateDevice(Request $request)
    {
        $deviceToken = $request->header('X-Device-Token') ?? $request->query('device_token');
        if (!$deviceToken) {
            abort(401, 'Device token missing');
        }

        $device = Device::where('device_token', $deviceToken)
            ->whereHas('session', function ($q) {
                $q->where('status', 'active')
                    ->where('expires_at', '>', Carbon::now());
            })
            ->first();

        if (!$device) {
            abort(401, 'Invalid device token');
        }

        $device->update(['last_connected_at' => Carbon::now()]);

        return $device;
    }

    public function index(Request $request)
    {
        $device = $this->validateDevice($request);
        $files = File::where('session_id', $device->session_id)
            ->where('status', 'active')
            ->where('expires_at', '>', Carbon::now())
            ->get();

        return response()->json($files);
    }

    public function download(Request $request, $fileId)
    {
        $device = $this->validateDevice($request);

        $file = File::where('id', $fileId)
            ->where('session_id', $device->session_id)
            ->where('status', 'active')
            ->where('expires_at', '>', Carbon::now())
            ->firstOrFail();

        if (!Storage::exists($file->file_path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return Storage::download($file->file_path, $file->file_name);
    }

    use App\Jobs\AssembleFileChunks;

    public function uploadChunk(Request $request)
    {
        $device = $this->validateDevice($request);

        $request->validate([
            'file_id'       => 'required|string',
            'chunk_index'   => 'required|integer|min:0',
            'total_chunks'  => 'required|integer|min:1',
            'file_name'     => 'required|string',
            'file_size'     => 'required|integer',
            'mime_type'     => 'nullable|string',
            'chunk_data'    => 'required|string', // base64
        ]);

        $sessionId = $device->session_id;
        $fileId = $request->file_id;
        $chunkIndex = $request->chunk_index;
        $totalChunks = $request->total_chunks;
        $fileName = $request->file_name;
        $fileSize = $request->file_size;
        $mimeType = $request->mime_type;
        $chunkData = base64_decode($request->chunk_data);

        $chunkDir = 'chunks/' . $sessionId . '/' . $fileId;
        Storage::makeDirectory($chunkDir);

        $chunkPath = $chunkDir . '/chunk_' . $chunkIndex;
        Storage::put($chunkPath, $chunkData);

        // Se for o último chunk, dispara job para montar
        if ($chunkIndex == $totalChunks - 1) {
            AssembleFileChunks::dispatch(
                $sessionId,
                $fileId,
                $fileName,
                $totalChunks,
                $device->id,
                $fileSize,
                $mimeType
            )->onQueue('uploads');
        }

        return response()->json(['message' => 'Chunk uploaded']);
    }
}
