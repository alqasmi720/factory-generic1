<div class="heading">
    <div>
        <h1>Backup & restore</h1>
        <p>Download a copy of your factory records or restore from a backup file.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card p-4 h-100 d-flex flex-column">
            <div class="soft-kpi-icon soft-grad-info mb-3"><i class="bi bi-download"></i></div>
            <h2 class="section-title mb-2">Download a backup</h2>
            <p class="text-secondary">Save a complete copy of the current database to your computer. Keep the file somewhere safe.</p>
            <a class="btn btn-primary mt-auto align-self-start" href="{{route('backup.download')}}">
                <i class="bi bi-download"></i>Download database backup
            </a>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <div class="soft-kpi-icon soft-grad-amber mb-3"><i class="bi bi-upload"></i></div>
            <h2 class="section-title mb-2">Restore a backup</h2>
            <p class="text-secondary">Restoring replaces the current records with the records in the selected backup. The app saves today's database first.</p>
            <form method="post" action="{{route('backup.restore')}}" enctype="multipart/form-data" class="mt-2">@csrf
                <div class="mb-3">
                    <label class="form-label">Backup file (.sql)</label>
                    <input class="form-control" type="file" name="backup_file" accept=".sql,text/plain,application/sql" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Type <strong>RESTORE</strong> to confirm</label>
                    <input class="form-control" name="confirmation" autocomplete="off" placeholder="RESTORE" required>
                </div>
                <button class="btn btn-danger" onclick="return confirm('Replace the current factory records with this backup? A safety copy will be created first.')">
                    <i class="bi bi-arrow-counterclockwise"></i>Restore database
                </button>
            </form>
        </div>
    </div>
</div>

<div class="notice mb-4">Backups include private customer, supplier, employee, order, payment, and expense information. Keep downloaded files private. The automatic safety copy is stored on this server outside the public web folder.</div>

<div class="card">
    <div class="card-head">
        <div>
            <h2 class="section-title">Safety backups on this server</h2>
            <p class="section-sub">Copies made automatically before a restore.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Saved</th><th>File</th><th>Size</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($savedBackups as $backup)
                    <tr>
                        <td>{{\Carbon\Carbon::createFromTimestamp($backup['modified'])->format('d M Y, h:i A')}}</td>
                        <td><span class="pill">{{$backup['filename']}}</span></td>
                        <td>{{number_format($backup['size']/1024,1)}} KB</td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{route('backup.saved-download',['filename'=>$backup['filename']])}}"><i class="bi bi-download"></i>Download</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-secondary text-center py-4">No automatic restore safety backups yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
