<div class="heading">
    <div>
        <h1>User management</h1>
        <p>Provision named staff accounts with role-based access.</p>
    </div>
</div>

<div class="row g-4 align-items-start">
    <div class="col-lg-5">
        <div class="card p-4">
            <h2 class="section-title mb-3">Add staff user</h2>
            <form method="post" action="/users">@csrf
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input class="form-control" name="name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input class="form-control" type="email" name="email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select class="form-select" name="role">
                        @foreach(['Administrator / Owner','Manager','Accounts Staff','Operational Staff'] as $role)
                            <option>{{$role}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Temporary password (12+ characters)</label>
                    <input class="form-control" type="password" name="password" required minlength="12">
                </div>
                <div class="mb-4">
                    <label class="form-label">Confirm password</label>
                    <input class="form-control" type="password" name="password_confirmation" required>
                </div>
                <button class="btn btn-primary w-100">Create staff account</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Staff accounts</h2>
                    <p class="section-sub">Active accounts can sign in according to their assigned role.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $u)
                            <tr>
                                <td><strong>{{$u->name}}</strong></td>
                                <td class="text-secondary">{{$u->email}}</td>
                                <td>{{$u->role}}</td>
                                <td><span class="status {{$u->active?'Delivered':'Cancelled'}}">{{$u->active?'Active':'Inactive'}}</span></td>
                                <td class="text-end">
                                    @if(auth()->id() !== $u->id)
                                        <form method="post" action="/users/{{$u->id}}/toggle-status" style="display:inline" onsubmit="return confirm('Change active status for this user?')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-secondary">{{$u->active?'Deactivate':'Activate'}}</button>
                                        </form>
                                    @else
                                        <span class="text-secondary small">Current user</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{$users->links()}}</div>
        </div>
    </div>
</div>
