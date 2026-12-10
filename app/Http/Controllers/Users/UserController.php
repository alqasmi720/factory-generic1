<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function saveUser(Request $request)
    {
        abort_unless(auth()->user()->role==='Administrator / Owner',403); $v=$request->validate(['name'=>'required|string|max:160','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:12|confirmed','role'=>'required|in:Administrator / Owner,Manager,Accounts Staff,Operational Staff']); $id=DB::table('users')->insertGetId(['name'=>$v['name'],'email'=>$v['email'],'password'=>bcrypt($v['password']),'role'=>$v['role'],'active'=>true,'created_at'=>now(),'updated_at'=>now()]); app(AuditLogger::class)->record('created','user',$id,null,['name'=>$v['name'],'email'=>$v['email'],'role'=>$v['role']]); return back()->with('success','Staff account created.');
    }


    public function toggleUserStatus(Request $request, int $id, AuditLogger $audit)
    {
        abort_unless(auth()->user()->role === 'Administrator / Owner', 403);
        abort_if(auth()->id() === $id, 422, 'You cannot deactivate your own account.');
        $user = DB::table('users')->where('id', $id)->first() ?? abort(404);
        $newStatus = !$user->active;
        DB::table('users')->where('id', $id)->update(['active' => $newStatus, 'updated_at' => now()]);
        $audit->record($newStatus ? 'activated' : 'deactivated', 'user', $id, ['active' => (bool)$user->active], ['active' => $newStatus]);
        return back()->with('success', 'User ' . ($newStatus ? 'activated' : 'deactivated') . ' successfully.');
    }




    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'users') { abort_unless($request->user()->role==='Administrator / Owner',403); $data['users']=DB::table('users')->orderBy('name')->paginate(20);         }
        return $data;
    }
}
