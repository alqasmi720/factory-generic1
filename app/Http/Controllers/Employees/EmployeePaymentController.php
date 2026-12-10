<?php

namespace App\Http\Controllers\Employees;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeePaymentController extends Controller
{
    public function payEmployee(Request $request, int $id, AuditLogger $audit)
    {
        $employee=DB::table('employees')->where('id',$id)->where('active',true)->first() ?? abort(404);
        $v=$request->validate(['paid_at'=>'required|date','amount'=>'required|numeric|min:0.01|decimal:0,2','notes'=>'nullable|string|max:1000']);
        $paymentId=DB::table('employee_payments')->insertGetId($v+['employee_id'=>$employee->id,'recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
        $audit->record('weekly_pay_recorded','employee_payment',$paymentId,null,$v+['employee_id'=>$employee->id]);
        return back()->with('success','Employee pay recorded.');
    }


}
