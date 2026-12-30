<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use SQLite3;

class Backup extends Command
{
    protected $signature = 'khata:backup {--keep=30 : How many copies stay}';

    protected $description = 'Save a copy of the database. Safe while the app is in use';

    public function handle(): int
    {
        $dir = storage_path('app/private/backups');
        File::ensureDirectoryExists($dir, 0700);
        $to = "$dir/khatapata-".now()->format('Y-m-d-His').'.sqlite';
        if (version_compare(DB::getServerVersion(), '3.27.0', '>=')) {
            DB::statement('VACUUM INTO ?', [$to]);
        } else { // older hosting servers
            $from = new SQLite3(DB::getDatabaseName(), SQLITE3_OPEN_READONLY);
            $from->enableExceptions(true);
            $from->busyTimeout(5000);
            $copy = new SQLite3($to);
            if (! $from->backup($copy)) {
                $copy->close();
                File::delete($to);
                $this->error('The copy could not be made');

                return self::FAILURE;
            }
            $copy->close();
            $from->close();
        }
        chmod($to, 0600);
        $files = File::glob("$dir/khatapata-*.sqlite");
        rsort($files);
        File::delete(array_slice($files, max(1, (int) $this->option('keep'))));
        $this->info("Saved $to");
        $this->line('Copy it, with storage/app/private/files and .env, somewhere off this computer.');

        return self::SUCCESS;
    }
}
