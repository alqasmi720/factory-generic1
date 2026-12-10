<?php

namespace App\Http\Controllers\Expenses;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseController extends Controller
{
    public function saveExpense(Request $request, AuditLogger $audit, \App\Services\DocumentNumber $numbers)
    {
        $v=$request->validate(['spent_at'=>'required|date','description'=>'required|string|max:255','category'=>'required|string|max:100','amount'=>'required|numeric|min:0.01|max:999999999999.99|decimal:0,2','notes'=>'nullable|string|max:2000']);
        $id=DB::transaction(fn()=>DB::table('expenses')->insertGetId($v+['number'=>$numbers->next('expense','EXP'),'method'=>'Cash','recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]));
        $audit->record('created','expense',$id,null,$v);
        return redirect('/?page_name=expenses&period=daily')->with('success','Expense recorded.');
    }





    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'expenses') {
            abort_unless($request->user()->role!=='Operational Staff',403);
            $period = $request->query('period','daily'); abort_unless(in_array($period,['daily','weekly','monthly'],true),404);
            $start = $period==='daily' ? today() : ($period==='weekly' ? now()->startOfWeek()->toDateString() : now()->startOfMonth()->toDateString());
            $end = $period==='daily' ? today() : ($period==='weekly' ? now()->endOfWeek()->toDateString() : now()->endOfMonth()->toDateString());
            $data['expensePeriod']=$period; $data['expenseStart']=$start; $data['expenseEnd']=$end;
            $categoryFilter=$request->query('category');
            $data['dailyExpenseTotal']=DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at',today())->when($categoryFilter,fn($q,$c)=>$q->where('category',$c))->sum('amount');
            $data['weeklyExpenseTotal']=DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at','>=',now()->startOfWeek()->toDateString())->whereDate('spent_at','<=',now()->endOfWeek()->toDateString())->when($categoryFilter,fn($q,$c)=>$q->where('category',$c))->sum('amount');
            $data['monthlyExpenseTotal']=DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at','>=',now()->startOfMonth()->toDateString())->whereDate('spent_at','<=',now()->endOfMonth()->toDateString())->when($categoryFilter,fn($q,$c)=>$q->where('category',$c))->sum('amount');
            $expenseQuery=DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at','>=',$start)->whereDate('spent_at','<=',$end)->when($request->category,fn($q,$category)=>$q->where('category',$category));
            $data['expenses']=$expenseQuery->orderByDesc('spent_at')->paginate(20)->withQueryString();
            $data['expenseTotal']=(clone $expenseQuery)->sum('amount');
            $data['expenseCategories']=DB::table('expenses')->whereNull('voided_at')->select('category')->distinct()->orderBy('category')->pluck('category');
                }
        return $data;
    }
}
