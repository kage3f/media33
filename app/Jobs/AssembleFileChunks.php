<?php

namespace App\Jobs;

use App\Models\File;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AssembleFileChunks implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $sessionId;
    public $fileId;
    public $fileName;
    public $totalChunks;
    public $deviceId;
    public $fileSize;
    public $mimeType;

    public function __construct($sessionId, $fileId, $fileName, $totalChunks, $deviceId, $fileSize, $mimeType)
    {
        $this->sessionId = $sessionId;
        $this->fileId = $fileId;
        $this->fileName = $fileName;
        $this->totalChunks = $totalChunks;
        $this->deviceId = $deviceId;
        $this->fileSize = $fileSize;
        $this->mimeType = $mimeType;
    }

    public function handle()
    {
        $chunksPath = 'chunks/' . $this->sessionId . '/' . $this->fileId;
        $finalPath = 'uploads/' . $this->sessionId . '/' . uniqid() . '_' . $this->fileName;

        // Verifica se todos os chunks existem
        for ($i = 0; $i < $this->totalChunks; $i++) {
            if (!Storage::exists($chunksPath . '/chunk_' . $i)) {
                // Se faltar algum chunk, aborta (pode-se implementar retry ou limpeza)
                return;
            }
        }

        // Garante que o diretório de destino existe
        Storage::makeDirectory(dirname($finalPath));

        // Abre arquivo final para escrita
        $finalHandle = fopen(Storage::path($finalPath), 'wb');

        for ($i = 0; $i < $this->totalChunks; $i++) {
            $chunkContent = Storage::get($chunksPath . '/chunk_' . $i);
            fwrite($finalHandle, $chunkContent);
            Storage::delete($chunksPath . '/chunk_' . $i);
        }

        fclose($finalHandle);
        Storage::deleteDirectory($chunksPath);

        // Registra o arquivo no banco
        File::create([
            'id' => $this->fileId,
            'session_id' => $this->sessionId,
            'uploaded_by_device_id' => $this->deviceId,
            'file_name' => $this->fileName,
            'file_path' => $finalPath,
            'file_size' => $this->fileSize,
            'mime_type' => $this->mimeType,
            'expires_at' => Carbon::now()->addHour(),
            'status' => 'active',
        ]);

        // ex: disparar um evento via WebSocket para notificar os dispositivos
        // Ex: event(new FileUploaded($this->sessionId, $this->fileId));
    }
}
