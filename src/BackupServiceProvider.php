<?php

namespace LaveroAdmin\Admin\Backup;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

class BackupServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'lavero-admin-backup');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'lavero-admin-backup');

        Backup::boot();

        $this->app->booted(function () {
            if (!$this->app->runningInConsole()) {
                return;
            }

            try {
                $config = (new BackupManager())->getScheduleConfig();
                if (($config['frequency'] ?? 'disabled') === 'disabled') {
                    return;
                }

                $schedule = $this->app->make(Schedule::class);
                $params = ['--disable-notifications' => true];
                if (($config['type'] ?? 'full') === 'only-db') {
                    $params['--only-db'] = true;
                } elseif (($config['type'] ?? 'full') === 'only-files') {
                    $params['--only-files'] = true;
                }

                $event = $schedule->command('backup:run', $params);
                $time = $config['time'] ?? '03:00';

                match ($config['frequency']) {
                    'daily'   => $event->dailyAt($time),
                    'weekly'  => $event->weeklyOn(1, $time),
                    'monthly' => $event->monthlyOn(1, $time),
                    default   => null,
                };

                if (!empty($config['clean'])) {
                    $cleanEvent = $schedule->command('backup:clean', ['--disable-notifications' => true]);
                    match ($config['frequency']) {
                        'daily'   => $cleanEvent->dailyAt($time),
                        'weekly'  => $cleanEvent->weeklyOn(1, $time),
                        'monthly' => $cleanEvent->monthlyOn(1, $time),
                        default   => null,
                    };
                }
            } catch (\Throwable) {
            }
        });
    }
}
