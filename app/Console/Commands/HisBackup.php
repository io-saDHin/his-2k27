<?php

namespace App\Console\Commands;

use App\Models\Backup;
use Illuminate\Console\Command;

class HisBackup extends Command
{
    protected $signature = 'his:backup {--type=scheduled : manual|scheduled}';

    protected $description = 'Create a timestamped SQLite backup of the HMS database';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $type = $this->option('type');
        $file = 'his-'.$type.'-'.now()->format('Ymd-His').'.sqlite';
        $dest = "$dir/$file";
        try {
            $src = new \SQLite3(database_path('database.sqlite'));
            $dst = new \SQLite3($dest);
            $src->backup($dst);
            $dst->close();
            $src->close();
        } catch (\Throwable) {
            copy(database_path('database.sqlite'), $dest);
        }
        $size = filesize($dest) ?: 0;
        Backup::create(['filename' => $file, 'size_bytes' => $size, 'type' => $type,
            'status' => 'ok', 'notes' => 'CLI backup']);
        $this->info("Backup created: {$file} (".round($size / 1048576, 2).' MB)');

        return self::SUCCESS;
    }
}
