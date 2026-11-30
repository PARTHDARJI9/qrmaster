<?php

namespace App\Console\Commands;

use App\Services\QR\QRBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class QRMasterBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'qrmaster:backup {--json : Export as plain JSON dump instead of ZIP archive}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a complete, portable backup archive of all QRMASTER records and assets';

    /**
     * Execute the console command.
     */
    public function handle(QRBackupService $backupService): int
    {
        $this->info('Starting QRMASTER Studio Backup...');

        if ($this->option('json')) {
            $json = $backupService->exportJsonDump();
            $path = Storage::disk('local')->path('backups/qrmaster-export-' . now()->format('Y-m-d_His') . '.json');
            @mkdir(dirname($path), 0755, true);
            file_put_contents($path, $json);

            $this->info("JSON backup exported successfully: {$path} (" . round(strlen($json) / 1024, 2) . ' KB)');
            return self::SUCCESS;
        }

        $archive = $backupService->generateBackupArchive();

        $this->info('Backup archive created successfully!');
        $this->table(
            ['Property', 'Value'],
            [
                ['Filename', $archive['filename']],
                ['Size', round($archive['size'] / 1024, 2) . ' KB'],
                ['Storage Path', $archive['path']],
                ['Timestamp', now()->toDateTimeString()],
            ]
        );

        return self::SUCCESS;
    }
}
