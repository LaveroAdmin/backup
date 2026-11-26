<?php

namespace LaveroAdmin\Admin\Backup;

use LaveroAdmin\Admin\Admin;
use LaveroAdmin\Admin\Extension;

class Backup extends Extension
{
    /**
     * Bootstrap this package.
     *
     * @return void
     */
    public static function boot()
    {
        static::registerRoutes();

        Admin::extend('backup', __CLASS__);
    }

    /**
     * Register routes for LaveroAdmin.
     *
     * @return void
     */
    protected static function registerRoutes()
    {
        parent::routes(function ($router) {
            /* @var \Illuminate\Routing\Router $router */
            $router->get('backup', 'LaveroAdmin\Admin\Backup\BackupController@index')->name('backup-index');
            $router->post('backup/run', 'LaveroAdmin\Admin\Backup\BackupController@run')->name('backup-run');
            $router->post('backup/clean', 'LaveroAdmin\Admin\Backup\BackupController@clean')->name('backup-clean');
            $router->post('backup/verify', 'LaveroAdmin\Admin\Backup\BackupController@verify')->name('backup-verify');
            $router->post('backup/schedule', 'LaveroAdmin\Admin\Backup\BackupController@saveSchedule')->name('backup-schedule');
            $router->get('backup/download', 'LaveroAdmin\Admin\Backup\BackupController@download')->name('backup-download');
            $router->delete('backup/delete', 'LaveroAdmin\Admin\Backup\BackupController@delete')->name('backup-delete');
        });
    }

    /**
     * {@inheritdoc}
     */
    public static function import()
    {
        parent::createMenu('Backup', 'backup', 'icon-database');

        parent::createPermission('Backup', 'ext.backup', 'backup*');
    }
}
