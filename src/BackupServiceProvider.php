<?php

namespace LaveroAdmin\Admin\Backup;

use Illuminate\Support\ServiceProvider;

class BackupServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'lavero-admin-backup');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'lavero-admin-backup');

        Backup::boot();
    }
}
