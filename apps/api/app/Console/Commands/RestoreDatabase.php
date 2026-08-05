<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;

class RestoreDatabase extends Command
{
    protected $signature = 'db:restore {path : Backup file (.sql or .sqlite)}';

    protected $description = 'Restore database from a backup file (stub — destructive)';

    public function handle(): int
    {
        $path = $this->argument('path');

        if (! is_string($path) || ! file_exists($path)) {
            $this->error("Backup file not found: {$path}");

            return self::FAILURE;
        }

        $this->warn('WARNING: Restoring a database will overwrite existing data.');
        $this->warn('This command is a stub — review and test on a non-production environment first.');

        if (! $this->confirm('Do you want to continue?', false)) {
            $this->info('Restore cancelled.');

            return self::SUCCESS;
        }

        $connection = Config::get('database.default');
        $driver = Config::get("database.connections.{$connection}.driver");

        if ($driver === 'sqlite' && str_ends_with($path, '.sqlite')) {
            $database = Config::get("database.connections.{$connection}.database");

            if (! is_string($database) || $database === ':memory:') {
                $this->error('SQLite restore requires a file-based database path.');

                return self::FAILURE;
            }

            copy($path, $database);
            $this->info("SQLite database restored from {$path}");

            return self::SUCCESS;
        }

        if ($driver === 'mysql' && str_ends_with($path, '.sql')) {
            $host = Config::get("database.connections.{$connection}.host");
            $port = Config::get("database.connections.{$connection}.port", 3306);
            $database = Config::get("database.connections.{$connection}.database");
            $username = Config::get("database.connections.{$connection}.username");
            $password = Config::get("database.connections.{$connection}.password");

            $command = sprintf(
                'mysql --host=%s --port=%s --user=%s --password=%s %s < %s',
                escapeshellarg($host),
                escapeshellarg((string) $port),
                escapeshellarg($username),
                escapeshellarg((string) $password),
                escapeshellarg($database),
                escapeshellarg($path),
            );

            $this->line("Planned command: {$command}");
            $this->info('Restore stub ready — execute mysql import manually or extend this command for automation.');

            return self::SUCCESS;
        }

        $this->error('Unsupported backup format or database driver for restore.');

        return self::FAILURE;
    }
}
