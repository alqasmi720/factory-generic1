<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminWorkspaceController extends Controller
{

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'audit') { abort_unless($request->user()->role==='Administrator / Owner',403); $data['logs']=DB::table('audit_logs')->leftJoin('users','users.id','=','audit_logs.user_id')->select('audit_logs.*','users.name as actor')->latest('audit_logs.created_at')->paginate(30);         }
        if ($page === 'imports') { abort_unless($request->user()->role==='Administrator / Owner',403); $type=$request->query('type','customer'); abort_unless(in_array($type,['customer','supplier']),404); $data['importType']=$type; $data['importPreview']=$request->session()->get('factory_import_'.$type);         }
        return $data;
    }
}
