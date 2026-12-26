<?php

namespace LaveroAdmin\Admin\Backup;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Layout\Content;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController
{
    protected BackupManager $manager;

    public function __construct(BackupManager $manager)
    {
        $this->manager = $manager;
    }

    public function index(): Content
    {
        return Admin::content(function (Content $content) {
            $content->header(trans('lavero-admin-backup::backup.title'));
            $content->description(trans('lavero-admin-backup::backup.description'));

            $backups = $this->manager->getBackups();
            $stats = $this->manager->getStatistics($backups);
            $isConfigured = $this->manager->isConfigured();
            $schedule = $this->manager->getScheduleConfig();

            $content->body(view('lavero-admin-backup::index', [
                'backups'      => $backups,
                'stats'        => $stats,
                'isConfigured' => $isConfigured,
                'schedule'     => $schedule,
            ]));
        });
    }

    public function run(Request $request): JsonResponse
    {
        $type = $request->input('type', 'full');

        try {
            $output = $this->manager->runBackup($type);

            return response()->json([
                'status'  => true,
                'message' => trans('lavero-admin-backup::backup.backup_success'),
                'output'  => $output,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function clean(): JsonResponse
    {
        try {
            $output = $this->manager->cleanOldBackups();

            return response()->json([
                'status'  => true,
                'message' => trans('lavero-admin-backup::backup.clean_success'),
                'output'  => $output,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function download(Request $request): StreamedResponse
    {
        $disk = (string) $request->input('disk', '');
        $path = (string) $request->input('path', '');

        if ($disk === '' || $path === '') {
            abort(400, 'Invalid backup parameters.');
        }

        return $this->manager->downloadBackup($disk, $path);
    }

    public function verify(Request $request): JsonResponse
    {
        $disk = (string) $request->input('disk');
        $path = (string) $request->input('path');

        try {
            $result = $this->manager->verifyBackup($disk, $path);

            return response()->json([
                'status'  => true,
                'message' => trans('lavero-admin-backup::backup.verify_success', [
                    'files' => $result['files'],
                    'size'  => $result['uncompressed_size'],
                ]),
                'data'    => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function saveSchedule(Request $request): JsonResponse
    {
        $config = $this->manager->saveScheduleConfig($request->only(['frequency', 'time', 'type', 'clean']));

        return response()->json([
            'status'  => true,
            'message' => trans('lavero-admin-backup::backup.schedule_saved'),
            'data'    => $config,
        ]);
    }

    public function delete(Request $request): JsonResponse
    {
        $disk = $request->input('disk');
        $path = $request->input('path');

        try {
            $this->manager->deleteBackup($disk, $path);

            return response()->json([
                'status'  => true,
                'message' => trans('lavero-admin-backup::backup.delete_success'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
