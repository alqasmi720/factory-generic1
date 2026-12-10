<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\DatabaseBackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BackupController extends Controller
{
    public function downloadSaved(string $filename)
    {
        abort_unless(preg_match('/^before-restore-[0-9-]+-[A-Za-z0-9]+\.sql$/', $filename) === 1, 404);
        $path = 'backups/'.$filename;
        abort_unless(Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path, $filename, ['Cache-Control' => 'private, no-store']);
    }

    public function download(DatabaseBackupService $backups)
    {
        try {
            $backup = $backups->create();
        } catch (Throwable $exception) {
            report($exception);
            return redirect('/?page_name=backup')->withErrors(['backup' => 'Could not create the backup. Check the database connection and try again.']);
        }

        return response($backup['content'], 200, [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$backup['filename'].'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function restore(Request $request, DatabaseBackupService $backups, AuditLogger $audit)
    {
        $validated = $request->validate([
            'backup_file' => 'required|file|max:51200',
            'confirmation' => 'required|in:RESTORE',
        ], ['confirmation.in' => 'Type RESTORE exactly to confirm replacing the current database.']);

        abort_unless(strtolower($validated['backup_file']->getClientOriginalExtension()) === 'sql', 422, 'Choose a .sql backup file.');

        $sql = file_get_contents($validated['backup_file']->getRealPath());
        abort_if($sql === false || !str_contains($sql, 'Factory database backup') && !str_contains($sql, 'CREATE TABLE'), 422, 'This does not look like a valid factory database backup.');

        try {
            $current = $backups->create();
            $savedPath = $backups->storeAutomaticBackup($current['content'], 'before-restore-'.now()->format('Y-m-d-His').'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)).'.sql');
            $backups->restore($sql);
        } catch (Throwable $exception) {
            report($exception);
            return redirect('/?page_name=backup')->withErrors(['backup_file' => $exception->getMessage() === 'Restore cannot run inside an active database transaction. Use a normal application session or restore from the database command line.' ? $exception->getMessage() : 'Restore failed and should be checked by the system administrator. A copy of the current database was saved before restore.']);
        }

        DB::purge();
        try {
            $audit->record('database_restored', 'database', null, null, ['source_file' => $validated['backup_file']->getClientOriginalName(), 'safety_backup' => $savedPath]);
        } catch (Throwable $exception) {
            report($exception);
        }
        try {
            Storage::disk('local')->append('backups/restore-history.log', now()->toDateTimeString().' | user '.$request->user()->id.' | source '.$validated['backup_file']->getClientOriginalName().' | safety copy '.$savedPath);
        } catch (Throwable $exception) {
            report($exception);
        }
        return redirect('/?page_name=backup')->with('success', 'Database restored. The previous database was saved automatically before restore.');
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'backup') {
            abort_unless($request->user()->role === 'Administrator / Owner',403);
            $data['savedBackups'] = collect(\Illuminate\Support\Facades\Storage::disk('local')->files('backups'))
                ->filter(fn($path) => str_starts_with(basename($path), 'before-restore-') && str_ends_with($path, '.sql'))
                ->sortDesc()->map(fn($path) => ['filename'=>basename($path),'size'=>\Illuminate\Support\Facades\Storage::disk('local')->size($path),'modified'=>\Illuminate\Support\Facades\Storage::disk('local')->lastModified($path)])->values();
        }
        return $data;
    }
}
