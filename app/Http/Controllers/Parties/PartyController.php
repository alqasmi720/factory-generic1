<?php

namespace App\Http\Controllers\Parties;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartyController extends Controller
{
    public function saveParty(Request $request, string $type, AuditLogger $audit)
    {
        abort_unless(in_array($type,['customer','supplier']),404); $table=$type.'s';
        $v=$request->validate(['name'=>'required|string|max:160','business_name'=>'nullable|string|max:160','phone'=>'nullable|string|max:60','address'=>'nullable|string|max:2000','notes'=>'nullable|string|max:4000']);
        if ($request->id) { $row=DB::table($table)->where('id',$request->id)->first() ?? abort(404); $before=(array)$row; DB::table($table)->where('id',$request->id)->update($v+['updated_at'=>now()]); $id=$request->id; $audit->record('updated',$type,$id,$before,$v); }
        else { $id=DB::transaction(function()use($table,$type,$v){$last=(int)DB::table($table)->lockForUpdate()->max('id')+1;$code=strtoupper(substr($type,0,3)).'-'.str_pad((string)$last,4,'0',STR_PAD_LEFT);while(DB::table($table)->where('code',$code)->exists()){$last++;$code=strtoupper(substr($type,0,3)).'-'.str_pad((string)$last,4,'0',STR_PAD_LEFT);} return DB::table($table)->insertGetId($v+['code'=>$code,'created_at'=>now(),'updated_at'=>now()]);}); $audit->record('created',$type,$id,null,$v); }
        return redirect('/?page_name='.$type.'&id='.$id)->with('success',ucfirst($type).' saved successfully.');
    }


    public function toggleParty(Request $request,string $type,int $id,AuditLogger $audit)
    {
        abort_unless(in_array($type,['customer','supplier']),404);$table=$type.'s';$party=DB::table($table)->where('id',$id)->first() ?? abort(404);$active=!$party->active;DB::table($table)->where('id',$id)->update(['active'=>$active,'updated_at'=>now()]);$audit->record($active?'activated':'archived',$type,$id,['active'=>(bool)$party->active],['active'=>$active]);return back()->with('success',ucfirst($type).($active?' restored.':' archived.'));
    }





    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'customers') {
            $q = DB::table('customers')->when($request->search, fn($b,$s)=>$b->where(fn($x)=>$x->where('name','like',"%$s%")->orWhere('business_name','like',"%$s%")->orWhere('phone','like',"%$s%")->orWhere('code','like',"%$s%")))->orderBy('name');
            $rows = $q->paginate(12)->withQueryString();
            $customerIds = collect($rows->items())->pluck('id')->all();
            $orderStats = DB::table('orders')->whereIn('customer_id', $customerIds)->select('customer_id', DB::raw('count(*) as count'), DB::raw('coalesce(sum(total),0) as total'))->groupBy('customer_id')->get()->keyBy('customer_id');
            $chargesStats = DB::table('orders')->whereIn('customer_id', $customerIds)->whereNotIn('status', ['Cancelled'])->select('customer_id', DB::raw('coalesce(sum(total),0) as charges'))->groupBy('customer_id')->get()->keyBy('customer_id');
            $paymentStats = DB::table('customer_payments')->whereIn('customer_id', $customerIds)->whereNull('voided_at')->select('customer_id', DB::raw('coalesce(sum(amount),0) as paid'))->groupBy('customer_id')->get()->keyBy('customer_id');
            $rowStats = [];
            foreach ($rows->items() as $r) {
                $count = (int)($orderStats->get($r->id)?->count ?? 0);
                $total = (string)($orderStats->get($r->id)?->total ?? '0.00');
                $charges = (string)($chargesStats->get($r->id)?->charges ?? '0.00');
                $paid = (string)($paymentStats->get($r->id)?->paid ?? '0.00');
                $opening = (string)($r->opening_balance ?? '0.00');
                $balance = bcsub(bcadd($opening, $charges, 2), $paid, 2);
                $rowStats[$r->id] = ['count'=>$count, 'total'=>$total, 'paid'=>$paid, 'balance'=>$balance];
            }
            $data['rows'] = $rows;
            $data['rowStats'] = $rowStats;
                }
        if ($page === 'suppliers') {
            $q = DB::table('suppliers')->when($request->search, fn($b,$s)=>$b->where(fn($x)=>$x->where('name','like',"%$s%")->orWhere('business_name','like',"%$s%")->orWhere('phone','like',"%$s%")->orWhere('code','like',"%$s%")))->orderBy('name');
            $rows = $q->paginate(12)->withQueryString();
            $supplierIds = collect($rows->items())->pluck('id')->all();
            $purchaseStats = DB::table('purchases')->whereIn('supplier_id', $supplierIds)->select('supplier_id', DB::raw('count(*) as count'), DB::raw('coalesce(sum(total),0) as total'))->groupBy('supplier_id')->get()->keyBy('supplier_id');
            $openStats = DB::table('purchases')->whereIn('supplier_id', $supplierIds)->where('status', 'Open')->select('supplier_id', DB::raw('coalesce(sum(total),0) as charges'))->groupBy('supplier_id')->get()->keyBy('supplier_id');
            $paymentStats = DB::table('supplier_payments')->whereIn('supplier_id', $supplierIds)->whereNull('voided_at')->select('supplier_id', DB::raw('coalesce(sum(amount),0) as paid'))->groupBy('supplier_id')->get()->keyBy('supplier_id');
            $rowStats = [];
            foreach ($rows->items() as $r) {
                $count = (int)($purchaseStats->get($r->id)?->count ?? 0);
                $total = (string)($purchaseStats->get($r->id)?->total ?? '0.00');
                $charges = (string)($openStats->get($r->id)?->charges ?? '0.00');
                $paid = (string)($paymentStats->get($r->id)?->paid ?? '0.00');
                $opening = (string)($r->opening_balance ?? '0.00');
                $balance = bcsub(bcadd($opening, $charges, 2), $paid, 2);
                $rowStats[$r->id] = ['count'=>$count, 'total'=>$total, 'paid'=>$paid, 'balance'=>$balance];
            }
            $data['rows'] = $rows;
            $data['rowStats'] = $rowStats;
                }
        if ($page === 'customer') {
            $data['record']=DB::table('customers')->where('id',$request->id)->first() ?? abort(404); $data['orders']=DB::table('orders')->where('customer_id',$request->id)->latest('ordered_at')->get();
            $orderIds=$data['orders']->pluck('id')->all();
            $data['paidByDoc']=$orderIds?DB::table('customer_payment_allocations as a')->join('customer_payments as p','p.id','=','a.customer_payment_id')->whereIn('a.order_id',$orderIds)->whereNull('p.voided_at')->select('a.order_id',DB::raw('coalesce(sum(a.amount),0) as paid'))->groupBy('a.order_id')->pluck('paid','a.order_id')->all():[];
            $data['payments']=DB::table('customer_payments')->leftJoin('customer_payment_allocations','customer_payment_allocations.customer_payment_id','=','customer_payments.id')->leftJoin('orders','orders.id','=','customer_payment_allocations.order_id')->select('customer_payments.*','orders.number as order_number','customer_payment_allocations.amount as allocated_amount')->where('customer_payments.customer_id',$request->id)->whereNull('customer_payments.voided_at')->latest('paid_at')->get();
        }
        if ($page === 'supplier') {
            $data['record']=DB::table('suppliers')->where('id',$request->id)->first() ?? abort(404); $data['purchases']=DB::table('purchases')->where('supplier_id',$request->id)->latest('purchased_at')->get();
            $purchaseIds=$data['purchases']->pluck('id')->all();
            $data['paidByDoc']=$purchaseIds?DB::table('supplier_payment_allocations as a')->join('supplier_payments as p','p.id','=','a.supplier_payment_id')->whereIn('a.purchase_id',$purchaseIds)->whereNull('p.voided_at')->select('a.purchase_id',DB::raw('coalesce(sum(a.amount),0) as paid'))->groupBy('a.purchase_id')->pluck('paid','a.purchase_id')->all():[];
            $data['payments']=DB::table('supplier_payments')->leftJoin('supplier_payment_allocations','supplier_payment_allocations.supplier_payment_id','=','supplier_payments.id')->leftJoin('purchases','purchases.id','=','supplier_payment_allocations.purchase_id')->select('supplier_payments.*','purchases.number as purchase_number','supplier_payment_allocations.amount as allocated_amount')->where('supplier_payments.supplier_id',$request->id)->whereNull('supplier_payments.voided_at')->latest('paid_at')->get();
        }
        if ($page === 'new-customer' || $page === 'new-supplier') { $data['record']=$request->id ? DB::table($page==='new-customer'?'customers':'suppliers')->where('id',$request->id)->first() ?? abort(404) : null;         }
        return $data;
    }
}
