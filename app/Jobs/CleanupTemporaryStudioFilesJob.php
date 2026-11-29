<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class CleanupTemporaryStudioFilesJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $files = Storage::disk('local')->allFiles('temp-studio');
        $cutoff = now()->subHours(24)->timestamp;

        foreach ($files as $file) {
            if (Storage::disk('local')->lastModified($file) < $cutoff) {
                Storage::disk('local')->delete($file);
            }
        }
    }
}
