# Backup Manager for LaveroAdmin

Application backup management extension for LaveroAdmin using [Spatie Laravel Backup](https://github.com/spatie/laravel-backup).

## Requirements

- PHP >= 8.1
- `laveroadmin/laveroadmin`: `^1.0`
- `spatie/laravel-backup`: `^8.0|^9.0`

## Installation

```bash
composer require laveroadmin/backup
```

Publish Spatie Backup configuration if not published yet:

```bash
php artisan vendor:publish --provider="Spatie\Backup\BackupServiceProvider"
```

Then import menu items and permissions:

```bash
php artisan admin:import backup
```

## Features

- **Dashboard Statistics**: View total backup count, total storage consumed across all disks, and time since last backup.
- **Multiple Disks Support**: Detects and displays backups across all configured storage disks (`local`, `s3`, etc.).
- **Flexible Backup Execution**:
  - Full Backup (Database + Files)
  - Database Only (`--only-db`)
  - Files Only (`--only-files`)
- **Automated Cleanup**: Trigger Spatie's cleanup strategy to remove old backups (`backup:clean`).
- **File Management**: Direct secure download and deletion of backup archives with SweetAlert2 confirmation.
- **Real-Time Console Output**: View live artisan command output directly within the admin interface.
- **Localization**: Full Russian and English language support.

## Publishing

Publish extension resources safely for customization:

```bash
php artisan admin:publish backup
php artisan vendor:publish --tag=lavero-admin-backup-views
php artisan vendor:publish --tag=lavero-admin-backup-lang
```

## License

The MIT License (MIT).
