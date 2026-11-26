<style>
    .backup-stat-card {
        border-radius: 8px;
        transition: transform 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    .backup-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }
    .backup-stat-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        font-size: 22px;
    }
    .output-console {
        background: #1e1e1e;
        color: #00ff66;
        font-family: Consolas, "Courier New", monospace;
        font-size: 13px;
        padding: 16px;
        border-radius: 6px;
        max-height: 400px;
        overflow-y: auto;
        white-space: pre-wrap;
    }
</style>

@if(!$isConfigured)
<div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
    <i class="icon-exclamation-triangle me-2 fs-5"></i>
    <div>
        {{ trans('lavero-admin-backup::backup.not_configured_alert') }}
    </div>
</div>
@endif

<!-- Statistics Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card backup-stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="backup-stat-icon bg-primary bg-opacity-10 text-primary me-3">
                    <i class="icon-archive"></i>
                </div>
                <div>
                    <h6 class="card-subtitle text-muted mb-1">{{ trans('lavero-admin-backup::backup.total_backups') }}</h6>
                    <h3 class="card-title mb-0 fw-bold">{{ $stats['count'] }}</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card backup-stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="backup-stat-icon bg-success bg-opacity-10 text-success me-3">
                    <i class="icon-hdd"></i>
                </div>
                <div>
                    <h6 class="card-subtitle text-muted mb-1">{{ trans('lavero-admin-backup::backup.total_size') }}</h6>
                    <h3 class="card-title mb-0 fw-bold">{{ $stats['total_size'] }}</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card backup-stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="backup-stat-icon bg-info bg-opacity-10 text-info me-3">
                    <i class="icon-clock"></i>
                </div>
                <div>
                    <h6 class="card-subtitle text-muted mb-1">{{ trans('lavero-admin-backup::backup.newest_backup') }}</h6>
                    <h6 class="card-title mb-0 fw-bold">
                        @if($stats['newest'])
                            {{ $stats['newest_age'] }}
                            <small class="text-muted d-block fw-normal" style="font-size: 11px;">{{ $stats['newest'] }}</small>
                        @else
                            {{ trans('lavero-admin-backup::backup.never') }}
                        @endif
                    </h6>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card backup-stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="backup-stat-icon bg-warning bg-opacity-10 text-warning me-3">
                    <i class="icon-server"></i>
                </div>
                <div>
                    <h6 class="card-subtitle text-muted mb-1">{{ trans('lavero-admin-backup::backup.configured_disks') }}</h6>
                    <h6 class="card-title mb-0">
                        @foreach($stats['disks'] as $disk)
                            <span class="badge bg-secondary me-1">{{ $disk }}</span>
                        @endforeach
                    </h6>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toolbar and Main Table Card -->
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
        <div class="d-flex align-items-center gap-2">
            <h5 class="card-title mb-0">
                <i class="icon-database me-1 text-primary"></i> {{ trans('lavero-admin-backup::backup.title') }}
            </h5>
            <span class="badge bg-light text-dark border">{{ count($backups) }}</span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Create Backup Dropdown -->
            <div class="btn-group">
                <button type="button" class="btn btn-primary dropdown-toggle" id="btn-create-backup" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="icon-play me-1"></i> {{ trans('lavero-admin-backup::backup.create_backup') }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li>
                        <a class="dropdown-item run-backup-action" href="javascript:void(0);" data-type="full">
                            <i class="icon-cube text-primary me-2"></i> {{ trans('lavero-admin-backup::backup.run_full_backup') }}
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item run-backup-action" href="javascript:void(0);" data-type="only-db">
                            <i class="icon-database text-info me-2"></i> {{ trans('lavero-admin-backup::backup.run_db_backup') }}
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item run-backup-action" href="javascript:void(0);" data-type="only-files">
                            <i class="icon-copy text-warning me-2"></i> {{ trans('lavero-admin-backup::backup.run_files_backup') }}
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Clean Old Backups Button -->
            <button type="button" class="btn btn-outline-danger" id="btn-clean-backups">
                <i class="icon-trash me-1"></i> {{ trans('lavero-admin-backup::backup.clean_old_backups') }}
            </button>

            <!-- Schedule Button -->
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#backupScheduleModal">
                <i class="icon-clock me-1"></i> {{ trans('lavero-admin-backup::backup.schedule_title') }}
                @if(($schedule['frequency'] ?? 'disabled') !== 'disabled')
                    <span class="badge bg-primary ms-1">{{ $schedule['frequency'] }}</span>
                @endif
            </button>

            <!-- Refresh Button -->
            <button type="button" class="btn btn-outline-secondary" onclick="admin.ajax.reload();" title="{{ trans('lavero-admin-backup::backup.refresh') }}">
                <i class="icon-sync-alt me-1"></i> {{ trans('lavero-admin-backup::backup.refresh') }}
            </button>
        </div>
    </div>

    @if(empty($backups))
        <div class="card-body text-center py-5">
            <div class="d-flex flex-column align-items-center justify-content-center text-muted">
                <div class="mb-3 opacity-50">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 8v13H3V8"></path>
                        <path d="M1 3h22v5H1z"></path>
                        <path d="M10 12h4"></path>
                    </svg>
                </div>
                <h5 class="fw-normal mb-1">{{ trans('lavero-admin-backup::backup.empty_title') }}</h5>
                <p class="small text-secondary mb-3">{{ trans('lavero-admin-backup::backup.empty_description') }}</p>
                <button type="button" class="btn btn-sm btn-primary run-backup-action" data-type="full">
                    <i class="icon-play me-1"></i> {{ trans('lavero-admin-backup::backup.create_first_backup') }}
                </button>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>{{ trans('lavero-admin-backup::backup.filename') }}</th>
                        <th style="width: 120px;">{{ trans('lavero-admin-backup::backup.disk') }}</th>
                        <th style="width: 130px;">{{ trans('lavero-admin-backup::backup.size') }}</th>
                        <th style="width: 200px;">{{ trans('lavero-admin-backup::backup.created_at') }}</th>
                        <th style="width: 160px;" class="text-end pe-3">{{ trans('lavero-admin-backup::backup.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($backups as $index => $backup)
                    <tr>
                        <td class="text-muted">{{ $index + 1 }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <i class="icon-file-archive fs-5 text-secondary me-2"></i>
                                <span class="fw-medium font-monospace">{{ $backup['filename'] }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-secondary bg-opacity-75">{{ $backup['disk'] }}</span>
                        </td>
                        <td>
                            <span class="badge bg-info bg-opacity-10 text-info fw-semibold">{{ $backup['size_readable'] }}</span>
                        </td>
                        <td>
                            <div>{{ $backup['date'] }}</div>
                            <small class="text-muted">{{ $backup['age'] }}</small>
                        </td>
                        <td class="text-end pe-3">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-success btn-verify-backup" data-disk="{{ $backup['disk'] }}" data-path="{{ $backup['path'] }}" title="{{ trans('lavero-admin-backup::backup.verify') }}">
                                    <i class="icon-check-circle"></i>
                                </button>
                                <a href="{{ route('backup-download', ['disk' => $backup['disk'], 'path' => $backup['path']]) }}" class="btn btn-outline-primary" title="{{ trans('lavero-admin-backup::backup.download') }}">
                                    <i class="icon-download"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger btn-delete-backup" data-disk="{{ $backup['disk'] }}" data-path="{{ $backup['path'] }}" data-filename="{{ $backup['filename'] }}" title="{{ trans('lavero-admin-backup::backup.delete') }}">
                                    <i class="icon-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Console Output Card -->
<div class="card output-box d-none mt-4 shadow-sm">
    <div class="card-header bg-dark text-white d-flex align-items-center justify-content-between py-2">
        <h6 class="card-title mb-0 font-monospace" style="font-size: 13px;">
            <i class="icon-terminal me-2 text-success"></i> {{ trans('lavero-admin-backup::backup.console_output') }}
        </h6>
        <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" onclick="document.querySelector('.output-box').classList.add('d-none');">
            <i class="icon-times"></i>
        </button>
    </div>
    <div class="card-body p-0">
        <pre class="output-console mb-0"></pre>
    </div>
</div>

<!-- Schedule Modal -->
<div class="modal fade" id="backupScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="icon-clock me-2 text-primary"></i>{{ trans('lavero-admin-backup::backup.schedule_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">{{ trans('lavero-admin-backup::backup.schedule_frequency') }}</label>
                    <select id="schedule-frequency" class="form-select">
                        <option value="disabled" @selected(($schedule['frequency'] ?? 'disabled') === 'disabled')>{{ trans('lavero-admin-backup::backup.schedule_disabled') }}</option>
                        <option value="daily" @selected(($schedule['frequency'] ?? '') === 'daily')>{{ trans('lavero-admin-backup::backup.schedule_daily') }}</option>
                        <option value="weekly" @selected(($schedule['frequency'] ?? '') === 'weekly')>{{ trans('lavero-admin-backup::backup.schedule_weekly') }}</option>
                        <option value="monthly" @selected(($schedule['frequency'] ?? '') === 'monthly')>{{ trans('lavero-admin-backup::backup.schedule_monthly') }}</option>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold">{{ trans('lavero-admin-backup::backup.schedule_time') }}</label>
                        <input type="time" id="schedule-time" class="form-control" value="{{ $schedule['time'] ?? '03:00' }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">{{ trans('lavero-admin-backup::backup.schedule_type') }}</label>
                        <select id="schedule-type" class="form-select">
                            <option value="full" @selected(($schedule['type'] ?? 'full') === 'full')>{{ trans('lavero-admin-backup::backup.run_full_backup') }}</option>
                            <option value="only-db" @selected(($schedule['type'] ?? '') === 'only-db')>{{ trans('lavero-admin-backup::backup.run_db_backup') }}</option>
                            <option value="only-files" @selected(($schedule['type'] ?? '') === 'only-files')>{{ trans('lavero-admin-backup::backup.run_files_backup') }}</option>
                        </select>
                    </div>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="schedule-clean" @checked(!empty($schedule['clean']))>
                    <label class="form-check-label" for="schedule-clean">{{ trans('lavero-admin-backup::backup.schedule_clean') }}</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ admin_trans('admin.cancel') }}</button>
                <button type="button" class="btn btn-primary" id="btn-save-schedule">{{ trans('lavero-admin-backup::backup.schedule_save') }}</button>
            </div>
        </div>
    </div>
</div>

<script data-exec-on-popstate>
(function () {
    const runBackupUrl = '{{ route("backup-run") }}';
    const cleanBackupUrl = '{{ route("backup-clean") }}';
    const deleteBackupUrl = '{{ route("backup-delete") }}';
    const verifyBackupUrl = '{{ route("backup-verify") }}';
    const scheduleBackupUrl = '{{ route("backup-schedule") }}';

    function showOutput(output) {
        const box = document.querySelector('.output-box');
        const pre = box.querySelector('.output-console');
        pre.textContent = output;
        box.classList.remove('d-none');
        box.scrollIntoView({ behavior: 'smooth', block: 'end' });
    }

    // Run Backup Action
    document.querySelectorAll('.run-backup-action').forEach(btn => {
        btn.addEventListener('click', function () {
            const type = this.dataset.type || 'full';
            const createBtn = document.getElementById('btn-create-backup');
            const originalHtml = createBtn ? createBtn.innerHTML : '';

            if (createBtn) {
                createBtn.disabled = true;
                createBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> {{ trans("lavero-admin-backup::backup.backup_running") }}';
            }

            admin.toastr.info('{{ trans("lavero-admin-backup::backup.backup_running") }}');

            admin.ajax.post(runBackupUrl, { type: type }, function (response) {
                if (createBtn) {
                    createBtn.disabled = false;
                    createBtn.innerHTML = originalHtml;
                }

                if (response && response.data && response.data.status) {
                    admin.toastr.success(response.data.message || '{{ trans("lavero-admin-backup::backup.backup_success") }}');
                    if (response.data.output) {
                        showOutput(response.data.output);
                    }
                    setTimeout(() => admin.ajax.reload(), 1500);
                } else {
                    const errorMsg = (response && response.data && response.data.message) ? response.data.message : 'Error';
                    admin.toastr.error(errorMsg);
                    if (response && response.data && response.data.output) {
                        showOutput(response.data.output);
                    }
                }
            });
        });
    });

    // Clean Old Backups Action
    const cleanBtn = document.getElementById('btn-clean-backups');
    if (cleanBtn) {
        cleanBtn.addEventListener('click', function () {
            Swal.fire({
                title: '{{ trans("lavero-admin-backup::backup.clean_confirm") }}',
                text: '{{ trans("lavero-admin-backup::backup.clean_confirm_text") }}',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '{{ trans("lavero-admin-backup::backup.clean_old_backups") }}',
                cancelButtonText: '{{ admin_trans("admin.cancel") }}'
            }).then((result) => {
                if (result.isConfirmed) {
                    const origHtml = cleanBtn.innerHTML;
                    cleanBtn.disabled = true;
                    cleanBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> {{ trans("lavero-admin-backup::backup.clean_running") }}';

                    admin.toastr.info('{{ trans("lavero-admin-backup::backup.clean_running") }}');

                    admin.ajax.post(cleanBackupUrl, {}, function (response) {
                        cleanBtn.disabled = false;
                        cleanBtn.innerHTML = origHtml;

                        if (response && response.data && response.data.status) {
                            admin.toastr.success(response.data.message || '{{ trans("lavero-admin-backup::backup.clean_success") }}');
                            if (response.data.output) {
                                showOutput(response.data.output);
                            }
                            setTimeout(() => admin.ajax.reload(), 1500);
                        } else {
                            const errorMsg = (response && response.data && response.data.message) ? response.data.message : 'Error';
                            admin.toastr.error(errorMsg);
                        }
                    });
                }
            });
        });
    }

    // Delete Backup Action
    document.querySelectorAll('.btn-delete-backup').forEach(btn => {
        btn.addEventListener('click', function () {
            const disk = this.dataset.disk;
            const path = this.dataset.path;
            const filename = this.dataset.filename;

            Swal.fire({
                title: '{{ trans("lavero-admin-backup::backup.delete_confirm") }}',
                text: filename,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '{{ trans("lavero-admin-backup::backup.delete") }}',
                cancelButtonText: '{{ admin_trans("admin.cancel") }}'
            }).then((result) => {
                if (result.isConfirmed) {
                    const deleteUrl = deleteBackupUrl + '?disk=' + encodeURIComponent(disk) + '&path=' + encodeURIComponent(path);
                    const deleteFn = (admin.ajax && typeof admin.ajax.delete === 'function') ? admin.ajax.delete.bind(admin.ajax) : admin.ajax.post.bind(admin.ajax);
                    deleteFn(deleteUrl, { disk: disk, path: path, _method: 'DELETE' }, function (response) {
                        if (response && response.data && response.data.status) {
                            admin.toastr.success(response.data.message || '{{ trans("lavero-admin-backup::backup.delete_success") }}');
                            setTimeout(() => admin.ajax.reload(), 800);
                        } else {
                            const errorMsg = (response && response.data && response.data.message) ? response.data.message : 'Error';
                            admin.toastr.error(errorMsg);
                        }
                    });
                }
            });
        });
    });

    // Verify Backup Archive Action
    document.querySelectorAll('.btn-verify-backup').forEach(btn => {
        btn.addEventListener('click', function () {
            const disk = this.dataset.disk;
            const path = this.dataset.path;
            const orig = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

            admin.ajax.post(verifyBackupUrl, { disk: disk, path: path }, (response) => {
                this.disabled = false;
                this.innerHTML = orig;
                if (response && response.data && response.data.status) {
                    admin.toastr.success(response.data.message);
                } else {
                    admin.toastr.error((response && response.data && response.data.message) ? response.data.message : 'Verification failed');
                }
            });
        });
    });

    // Save Auto-Backup Schedule Action
    const saveScheduleBtn = document.getElementById('btn-save-schedule');
    if (saveScheduleBtn) {
        saveScheduleBtn.addEventListener('click', function () {
            admin.ajax.post(scheduleBackupUrl, {
                frequency: document.getElementById('schedule-frequency').value,
                time: document.getElementById('schedule-time').value,
                type: document.getElementById('schedule-type').value,
                clean: document.getElementById('schedule-clean').checked ? 1 : 0,
            }, function (response) {
                if (response && response.data && response.data.status) {
                    admin.toastr.success(response.data.message);
                    const modalEl = document.getElementById('backupScheduleModal');
                    if (modalEl && window.bootstrap) {
                        bootstrap.Modal.getInstance(modalEl)?.hide();
                    }
                    setTimeout(() => admin.ajax.reload(), 600);
                } else {
                    admin.toastr.error('Error saving schedule');
                }
            });
        });
    }
})();
</script>
