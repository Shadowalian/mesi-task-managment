<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--path= : Output file path}';

    protected $description = 'Create a database backup (mysqldump or SQLite file copy)';

    public function handle(): int
    {
        $connection = Config::get('database.default');
        $driver = Config::get("database.connections.{$connection}.driver");
        $timestamp = now()->format('Y-m-d_His');
        $defaultPath = storage_path("app/backups/backup-{$timestamp}.sql");
        $path = $this->option('path') ?? $defaultPath;

        File::ensureDirectoryExists(dirname($path));

        if ($driver === 'sqlite') {
            $database = Config::get("database.connections.{$connection}.database");

            if ($database === ':memory:' || ! is_string($database) || ! file_exists($database)) {
                $this->error('SQLite backup requires a file-based database path.');

                return self::FAILURE;
            }

            $sqliteBackup = preg_replace('/\.sql$/', '.sqlite', $path) ?: "{$path}.sqlite";
            File::copy($database, $sqliteBackup);
            $this->info("SQLite database copied to {$sqliteBackup}");

            return self::SUCCESS;
        }

        if ($driver === 'mysql') {
            $host = Config::get("database.connections.{$connection}.host");
            $port = Config::get("database.connections.{$connection}.port", 3306);
            $database = Config::get("database.connections.{$connection}.database");
            $username = Config::get("database.connections.{$connection}.username");
            $password = Config::get("database.connections.{$connection}.password");

            $command = sprintf(
                'mysqldump --host=%s --port=%s --user=%s --password=%s --single-transaction --routines --triggers %s > %s',
                escapeshellarg($host),
                escapeshellarg((string) $port),
                escapeshellarg($username),
                escapeshellarg((string) $password),
                escapeshellarg($database),
                escapeshellarg($path),
            );

            $this->warn('Ensure mysqldump is installed and available on PATH.');
            $this->line("Planned command: {$command}");
            $this->info("Backup stub ready — run mysqldump manually or wire this command in production.");

            return self::SUCCESS;
        }

        $this->error("Backup not implemented for driver [{$driver}].");

        return self::FAILURE;
    }
}
