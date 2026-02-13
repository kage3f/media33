<?php

namespace App\Console\Commands;

use App\Models\File;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanExpiredData extends Command
{
    protected $signature = 'app:clean-expired';
    protected $description = 'Remove arquivos e sessões expirados';

    public function handle()
    {
        // Remove arquivos expirados
        $expiredFiles = File::where('expires_at', '<', Carbon::now())->get();
        foreach ($expiredFiles as $file) {
            if (Storage::exists($file->file_path)) {
                Storage::delete($file->file_path);
            }
            $file->delete();
        }

        // Remove sessões expiradas e seus dados
        $expiredSessions = Session::where('expires_at', '<', Carbon::now())->get();
        foreach ($expiredSessions as $session) {
            // Apaga todos os arquivos da sessão
            foreach ($session->files as $file) {
                if (Storage::exists($file->file_path)) {
                    Storage::delete($file->file_path);
                }
                $file->delete();
            }
            // Apaga diretórios de chunks
            $chunkDir = 'chunks/' . $session->id;
            if (Storage::exists($chunkDir)) {
                Storage::deleteDirectory($chunkDir);
            }
            $session->delete();
        }

        $this->info('Expired data cleaned.');
    }
}
