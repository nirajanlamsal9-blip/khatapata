<?php

namespace App\Console\Commands;

use App\Support\Db;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class Backup extends Command
{
    protected $signature = 'khata:backup {--keep=30 : How many copies stay}';

    protected $description = 'Save a copy of the database. Safe while the app is in use';

    public function handle(): int
    {
        $dir = storage_path('app/private/backups');
        File::ensureDirectoryExists($dir, 0700);
        $to = "$dir/khatapata-".now()->format('Y-m-d-His').'.sqlite';
        Db::run('VACUUM INTO ?', $to);
        chmod($to, 0600);
        $files = File::glob("$dir/khatapata-*.sqlite");
        rsort($files);
        File::delete(array_slice($files, max(1, (int) $this->option('keep'))));
        $this->info("Saved $to");
        $this->line('Copy it, with storage/app/private/files and .env, somewhere off this computer.');

        return self::SUCCESS;
    }
}
