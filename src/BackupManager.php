<?php

namespace LaveroAdmin\Admin\Backup;

use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupManager
{
    /**
     * Get list of destination disks configured for backups.
     *
     * @return array
     */
    public function getDisks(): array
    {
        return config('backup.backup.destination.disks', ['local']);
    }

    /**
     * Get backup app name folder.
     *
     * @return string
     */
    public function getBackupName(): string
    {
        return config('backup.backup.name', config('app.name', 'laravel'));
    }

    /**
     * Check if Spatie Backup configuration exists.
     *
     * @return bool
     */
    public function isConfigured(): bool
    {
        return config('backup') !== null;
    }

    /**
     * Get all backups across all configured disks.
     *
     * @return array
     */
    public function getBackups(): array
    {
        $backups = [];
        $disks = $this->getDisks();
        $backupName = $this->getBackupName();

        foreach ($disks as $disk) {
            try {
                $storage = Storage::disk($disk);
                $files = $storage->allFiles($backupName);

                foreach ($files as $file) {
                    if (pathinfo($file, PATHINFO_EXTENSION) !== 'zip') {
                        continue;
                    }

                    $size = $storage->size($file);
                    $timestamp = $storage->lastModified($file);
                    $date = Carbon::createFromTimestamp($timestamp);

                    $backups[] = [
                        'disk'          => $disk,
                        'path'          => $file,
                        'filename'      => basename($file),
                        'size'          => $size,
                        'size_readable' => $this->formatSize($size),
                        'date'          => $date->format('Y-m-d H:i:s'),
                        'age'           => $date->diffForHumans(),
                        'timestamp'     => $timestamp,
                    ];
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        usort($backups, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return $backups;
    }

    /**
     * Get overall statistics about backups.
     *
     * @param array $backups
     * @return array
     */
    public function getStatistics(array $backups): array
    {
        $totalSize = array_sum(array_column($backups, 'size'));
        $count = count($backups);
        $newest = $count > 0 ? $backups[0]['date'] : null;
        $newestAge = $count > 0 ? $backups[0]['age'] : null;

        return [
            'count'          => $count,
            'total_size'     => $this->formatSize($totalSize),
            'raw_total_size' => $totalSize,
            'newest'         => $newest,
            'newest_age'     => $newestAge,
            'disks'          => $this->getDisks(),
        ];
    }

    /**
     * Run backup command.
     *
     * @param string $type ('full', 'only-db', 'only-files')
     * @return string Console output
     */
    public function runBackup(string $type = 'full'): string
    {
        set_time_limit(0);

        $this->configureDumpBinaryPath();

        $params = ['--disable-notifications' => true];

        if ($type === 'only-db') {
            $params['--only-db'] = true;
        } elseif ($type === 'only-files') {
            $params['--only-files'] = true;
        }

        Artisan::call('backup:run', $params);

        return Artisan::output();
    }

    /**
     * Automatically configure dump_binary_path if running on Windows and not explicitly configured.
     *
     * @return void
     */
    protected function configureDumpBinaryPath(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return;
        }

        $connection = config('database.default', 'sqlite');
        $existing = config("database.connections.{$connection}.dump.dump_binary_path");
        if (!empty($existing)) {
            return;
        }

        $driver = config("database.connections.{$connection}.driver", $connection);

        if ($driver === 'sqlite') {
            $binary = 'sqlite3.exe';
            $searchPaths = [
                'C:\\OSPanel\\modules\\http\\Apache_2.4-PHP_8.0-8.1\\bin',
                'C:\\OSPanel\\modules\\http\\Apache_2.4-PHP_7.2-7.4\\bin',
                'C:\\OSPanel\\modules\\http\\Apache_2.4-PHP_8.0-8.1+Nginx_1.23\\bin',
                'C:\\OSPanel\\modules\\http\\Apache_2.4-PHP_7.2-7.4+Nginx_1.23\\bin',
                'C:\\sqlite',
                'C:\\Program Files\\SQLite',
            ];
        } elseif ($driver === 'mysql') {
            $binary = 'mysqldump.exe';
            $searchPaths = [
                'C:\\OSPanel\\modules\\database\\MySQL-8.0\\bin',
                'C:\\OSPanel\\modules\\database\\MySQL-8.2\\bin',
                'C:\\OSPanel\\modules\\database\\MySQL-5.7\\bin',
                'C:\\OSPanel\\modules\\database\\MariaDB-10.8\\bin',
                'C:\\OSPanel\\modules\\database\\MariaDB-10.6\\bin',
                'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin',
            ];
        } else {
            return;
        }

        foreach ($searchPaths as $dir) {
            if (file_exists($dir.'\\'.$binary)) {
                config(["database.connections.{$connection}.dump.dump_binary_path" => $dir]);
                putenv('PATH='.$dir.';'.getenv('PATH'));
                $_ENV['PATH'] = $dir.';'.($_ENV['PATH'] ?? '');
                break;
            }
        }
    }

    /**
     * Run backup clean command.
     *
     * @return string Console output
     */
    public function cleanOldBackups(): string
    {
        set_time_limit(0);

        Artisan::call('backup:clean', ['--disable-notifications' => true]);

        return Artisan::output();
    }

    /**
     * Validate that a backup path belongs to a configured disk, ends with .zip, and stays inside the backup directory.
     *
     * @param string $disk Disk name.
     * @param string $path Relative archive path.
     *
     * @return void
     */
    protected function assertValidBackupPath(string $disk, string $path): void
    {
        if (!in_array($disk, $this->getDisks(), true)) {
            throw new \InvalidArgumentException("Disk [{$disk}] is not a configured backup disk.");
        }

        $normalized = str_replace(["\0", '\\'], ['', '/'], $path);
        $normalized = ltrim($normalized, '/');
        if ($normalized === '' || strpos($normalized, '..') !== false) {
            throw new \InvalidArgumentException('Invalid backup archive path.');
        }

        if (strtolower(pathinfo($normalized, PATHINFO_EXTENSION)) !== 'zip') {
            throw new \InvalidArgumentException('Only .zip backup archives are allowed.');
        }

        $backupPrefix = trim($this->getBackupName(), '/');
        if ($backupPrefix !== '' && strpos($normalized, $backupPrefix . '/') !== 0) {
            throw new \InvalidArgumentException('Backup path must reside inside the configured backup directory.');
        }
    }

    /**
     * Delete a backup file.
     *
     * @param string $disk
     * @param string $path
     * @return bool
     */
    public function deleteBackup(string $disk, string $path): bool
    {
        $this->assertValidBackupPath($disk, $path);

        $storage = Storage::disk($disk);
        if (!$storage->exists($path)) {
            throw new \RuntimeException("Backup file [{$path}] not found on disk [{$disk}].");
        }

        return $storage->delete($path);
    }

    /**
     * Download backup file.
     *
     * @param string $disk
     * @param string $path
     * @return StreamedResponse
     */
    public function downloadBackup(string $disk, string $path): StreamedResponse
    {
        $this->assertValidBackupPath($disk, $path);

        $storage = Storage::disk($disk);
        if (!$storage->exists($path)) {
            throw new \RuntimeException("Backup file [{$path}] not found on disk [{$disk}].");
        }

        return $storage->download($path, basename($path));
    }

    /**
     * Verify ZIP archive integrity and return entry statistics.
     *
     * @param string $disk
     * @param string $path
     * @return array
     */
    public function verifyBackup(string $disk, string $path): array
    {
        $this->assertValidBackupPath($disk, $path);

        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('PHP ZipArchive extension is not installed.');
        }

        $storage = Storage::disk($disk);
        if (!$storage->exists($path)) {
            throw new \RuntimeException("Backup file [{$path}] not found on disk [{$disk}].");
        }

        $tempFile = null;
        $localPath = null;

        try {
            $localPath = $storage->path($path);
        } catch (\Throwable) {
            $localPath = null;
        }

        if (!$localPath || !is_file($localPath)) {
            $tempFile = tempnam(sys_get_temp_dir(), 'lavero_bkp_');
            if ($tempFile === false) {
                throw new \RuntimeException('Unable to create temporary file for verification.');
            }
            $stream = $storage->readStream($path);
            if ($stream === null) {
                @unlink($tempFile);
                throw new \RuntimeException("Unable to read backup [{$path}].");
            }
            $out = fopen($tempFile, 'wb');
            stream_copy_to_stream($stream, $out);
            fclose($out);
            if (is_resource($stream)) {
                fclose($stream);
            }
            $localPath = $tempFile;
        }

        try {
            $zip = new \ZipArchive();
            $res = $zip->open($localPath, \ZipArchive::CHECKCONS);

            if ($res !== true) {
                throw new \RuntimeException("ZIP integrity check failed (error code: {$res}).");
            }

            $fileCount = $zip->numFiles;
            $uncompressed = 0;
            for ($i = 0; $i < $fileCount; $i++) {
                $stat = $zip->statIndex($i);
                if (is_array($stat)) {
                    $uncompressed += (int) ($stat['size'] ?? 0);
                }
            }
            $zip->close();

            return [
                'valid'             => true,
                'files'             => $fileCount,
                'uncompressed_size' => $this->formatSize($uncompressed),
            ];
        } finally {
            if ($tempFile && is_file($tempFile)) {
                @unlink($tempFile);
            }
        }
    }

    /**
     * Get saved auto-backup schedule settings.
     *
     * @return array
     */
    public function getScheduleConfig(): array
    {
        return Cache::rememberForever('lavero_backup_schedule', function () {
            return [
                'frequency' => 'disabled',
                'time'      => '03:00',
                'type'      => 'full',
                'clean'     => true,
            ];
        });
    }

    /**
     * Save auto-backup schedule settings.
     *
     * @param array $input
     * @return array
     */
    public function saveScheduleConfig(array $input): array
    {
        $frequency = in_array($input['frequency'] ?? '', ['disabled', 'daily', 'weekly', 'monthly'], true)
            ? $input['frequency']
            : 'disabled';
        $time = preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', (string) ($input['time'] ?? '')) ? $input['time'] : '03:00';
        $type = in_array($input['type'] ?? '', ['full', 'only-db', 'only-files'], true)
            ? $input['type']
            : 'full';
        $clean = filter_var($input['clean'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $config = [
            'frequency' => $frequency,
            'time'      => $time,
            'type'      => $type,
            'clean'     => $clean,
        ];

        Cache::forget('lavero_backup_schedule');
        Cache::forever('lavero_backup_schedule', $config);

        return $config;
    }

    /**
     * Format bytes into human-readable string.
     *
     * @param int $bytes
     * @param int $precision
     * @return string
     */
    public function formatSize(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);

        $size = $bytes / pow(1024, $power);

        return round($size, $precision).' '.$units[$power];
    }
}
