<div class="heading">
    <div>
        <h1>Audit history</h1>
        <p>Administrative and financial actions with actor and timestamp.</p>
    </div>
</div>
<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Staff</th>
                    <th>Action</th>
                    <th>Record</th>
                    <th>Changes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{\Carbon\Carbon::parse($log->created_at)->format('d M Y h:i A')}}</td>
                        <td><strong>{{$log->actor?:'System'}}</strong></td>
                        <td><span class="pill">{{$log->action}}</span></td>
                        <td>{{$log->record_type}} #{{$log->record_id}}</td>
                        <td>
                            <details>
                                <summary class="text-primary small fw-semibold" style="cursor:pointer">View JSON</summary>
                                <pre class="small mb-0 mt-2 p-2 rounded-3" style="background:#F8F9FA">{{json_encode(['before'=>json_decode($log->before_values,true),'after'=>json_decode($log->after_values,true)],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)}}</pre>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-soft.empty icon="bi-clock-history" title="No audit events yet" message="System changes and financial actions are logged here." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{$logs->links()}}</div>
</div>
