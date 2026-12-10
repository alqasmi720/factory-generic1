<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function payment(Request $request, string $type, AuditLogger $audit, \App\Services\DocumentNumber $numbers)
    {
        abort_unless(in_array($type,['customer','supplier']),404);
        $partyTable = $type.'s';
        $v=$request->validate([
            'party_id'=>'required|integer|exists:'.$partyTable.',id',
            'order_id'=>'nullable|integer',
            'purchase_id'=>'nullable|integer',
            'amount'=>'required|numeric|min:0.01|max:999999999999.99|decimal:0,2',
            'method'=>'required|string|max:40',
            'paid_at'=>'required|date',
            'reference'=>'nullable|string|max:120',
            'notes'=>'nullable|string|max:2000',
        ]);
        $table=$type.'_payments'; $party=$type.'_id';
        $paymentId=DB::transaction(function()use($v,$table,$party,$type,$numbers,$request){
            $target=$type==='customer'?'order_id':'purchase_id';
            $targetId=$v[$target]??null;
            if($targetId){
                $record=DB::table($type==='customer'?'orders':'purchases')->where('id',$targetId)->lockForUpdate()->first();
                abort_unless($record && $record->{$type.'_id'}==$v['party_id'],404);
                if ($type === 'customer' && $record->status === 'Cancelled') {
                    if (!$request->boolean('_payment_form')) {
                        abort(422, 'Cancelled orders cannot receive payments.');
                    }
                    throw \Illuminate\Validation\ValidationException::withMessages(['order_id' => 'Cancelled orders cannot receive payments.']);
                }
                abort_if($type==='supplier' && $record->status!=='Open',422,'Closed purchases cannot receive payments.');
                $allocTable=$type==='customer'?'customer_payment_allocations':'supplier_payment_allocations';
                $paymentKey=$type.'_payment_id';
                $allocated=DB::table($allocTable.' as a')->join($table.' as p','p.id','=','a.'.$paymentKey)->where('a.'.$target,$targetId)->whereNull('p.voided_at')->sum('a.amount');
                if (bccomp((string) $v['amount'], bcsub((string) $record->total, (string) $allocated, 2), 2) > 0) {
                    if (!$request->boolean('_payment_form')) {
                        abort(422, 'Payment exceeds the outstanding balance.');
                    }
                    throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Payment exceeds the outstanding balance.']);
                }
            }
            $id=DB::table($table)->insertGetId([$party=>$v['party_id'],$target=>$targetId,'paid_at'=>$v['paid_at'],'amount'=>$v['amount'],'method'=>$v['method'],'reference'=>$v['reference']??null,'notes'=>$v['notes']??null,'number'=>$numbers->next($type.'_payment',$type==='customer'?'CR':'SP'),'recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
            if($targetId) DB::table($type==='customer'?'customer_payment_allocations':'supplier_payment_allocations')->insert([$type.'_payment_id'=>$id,$target=>$targetId,'amount'=>$v['amount'],'created_at'=>now(),'updated_at'=>now()]);
            return $id;
        });
        $audit->record('created',$type.'_payment',$paymentId,null,['amount'=>$v['amount'],'method'=>$v['method']]);
        return back()->with('success','Payment recorded.');
    }

    public function supplierPayment(Request $request, AuditLogger $audit, \App\Services\DocumentNumber $numbers)
    {
        $v=$request->validate([
            'supplier_id'=>'required|exists:suppliers,id',
            'purchase_id'=>'nullable|exists:purchases,id',
            'paid_at'=>'required|date',
            'amount'=>'required|numeric|min:0.01|max:999999999999.99|decimal:0,2',
            'method'=>'required|string|max:40',
            'reference'=>'nullable|string|max:120',
            'notes'=>'nullable|string|max:2000',
        ]);
        $id=DB::transaction(function()use($v,$numbers){
            $purchase=null;
            if($v['purchase_id']){
                $purchase=DB::table('purchases')->where('id',$v['purchase_id'])->lockForUpdate()->first() ?? abort(404);
                if ((int) $purchase->supplier_id !== (int) $v['supplier_id']) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['purchase_id' => 'This purchase does not belong to the selected supplier.']);
                }
                if ($purchase->status !== 'Open') {
                    throw \Illuminate\Validation\ValidationException::withMessages(['purchase_id' => 'Closed purchases cannot receive payments.']);
                }
                $allocated=DB::table('supplier_payment_allocations as a')->join('supplier_payments as p','p.id','=','a.supplier_payment_id')->where('a.purchase_id',$purchase->id)->whereNull('p.voided_at')->sum('a.amount');
                if (bccomp((string) $v['amount'], bcsub((string) $purchase->total, (string) $allocated, 2), 2) > 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Payment exceeds the outstanding balance.']);
                }
            }
            $id=DB::table('supplier_payments')->insertGetId(['number'=>$numbers->next('supplier_payment','SP'),'supplier_id'=>$v['supplier_id'],'purchase_id'=>$v['purchase_id']??null,'paid_at'=>$v['paid_at'],'amount'=>$v['amount'],'method'=>$v['method'],'reference'=>$v['reference']??null,'notes'=>$v['notes']??null,'recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
            if($purchase)DB::table('supplier_payment_allocations')->insert(['supplier_payment_id'=>$id,'purchase_id'=>$purchase->id,'amount'=>$v['amount'],'created_at'=>now(),'updated_at'=>now()]);
            return $id;
        });
        $audit->record('created','supplier_payment',$id,null,['amount'=>$v['amount'],'purchase_id'=>$v['purchase_id']??null]);
        return back()->with('success','Supplier payment recorded.');
    }

    public function allocatePayment(Request $request,string $type,int $id,AuditLogger $audit)
    {
        abort_unless(in_array($type,['customer','supplier']),404);
        $v=$request->validate(['allocations'=>'required|array|min:1','allocations.*.document_id'=>'required|integer|distinct','allocations.*.amount'=>'required|numeric|min:0.01|max:999999999999.99|decimal:0,2']);
        $customer=$type==='customer';$payTable=$type.'_payments';$allocTable=$type.'_payment_allocations';$foreign=$type.'_payment_id';$docKey=$customer?'order_id':'purchase_id';
        $payment=DB::table($payTable)->where('id',$id)->whereNull('voided_at')->first() ?? abort(404);
        DB::transaction(function()use($v,$customer,$type,$payTable,$allocTable,$foreign,$docKey,$id,$payment){
            $locked=DB::table($payTable)->where('id',$id)->whereNull('voided_at')->lockForUpdate()->first() ?? abort(404);
            $already=DB::table($allocTable)->where($foreign,$id)->sum('amount');
            $remaining=bcsub((string)$locked->amount,(string)$already,2);
            $submitted='0.00';$ids=[];
            foreach($v['allocations'] as $entry){$submitted=bcadd($submitted,(string)$entry['amount'],2);$ids[]=(int)$entry['document_id'];}
            abort_if(bccomp($submitted,$remaining,2)>0,422,'Allocation exceeds the unallocated payment amount.');
            $docTable=$customer?'orders':'purchases';$docParty=$type.'_id';
            $docs=DB::table($docTable)->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach($v['allocations'] as $entry){
                $doc=$docs->get((int)$entry['document_id']);
                abort_unless($doc && $doc->{$docParty}==$payment->{$docParty},422,'Selected document does not belong to this party.');
                abort_if($customer && $doc->status==='Cancelled',422,'Cancelled orders cannot receive payment allocations.');
                abort_if(!$customer && $doc->status!=='Open',422,'Closed purchases cannot receive payment allocations.');
                $alreadyForDoc=DB::table($allocTable.' as a')->join($payTable.' as p','p.id','=','a.'.$foreign)->where('a.'.$docKey,$doc->id)->whereNull('p.voided_at')->sum('a.amount');
                abort_if(bccomp((string)$entry['amount'],bcsub((string)$doc->total,(string)$alreadyForDoc,2),2)>0,422,'Allocation exceeds document balance.');
                DB::table($allocTable)->insert([$foreign=>$id,$docKey=>$doc->id,'amount'=>$entry['amount'],'created_at'=>now(),'updated_at'=>now()]);
            }
        });
        $audit->record('allocated',$type.'_payment',$id,null,$v['allocations']);
        return back()->with('success','Payment allocations saved.');
    }

    public function voidPayment(Request $request, string $type, int $id, AuditLogger $audit)
    {
        abort_unless(in_array($type,['customer','supplier']),404);
        $request->validate(['reason'=>'required|string|min:5|max:1000']);
        $table=$type.'_payments';
        $row=DB::transaction(function()use($table,$id,$request){
            $locked=DB::table($table)->where('id',$id)->whereNull('voided_at')->lockForUpdate()->first() ?? abort(404);
            DB::table($table)->where('id',$id)->update(['voided_at'=>now(),'voided_by'=>auth()->id(),'void_reason'=>$request->reason,'updated_at'=>now()]);
            return $locked;
        });
        $audit->record('voided',$type.'_payment',$id,(array)$row,['reason'=>$request->reason]);
        return back()->with('success','Payment voided with audit history retained.');
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'transactions') { abort_unless($request->user()->role!=='Operational Staff',403); $data['customerTransactions']=DB::table('customer_payments')->join('customers','customers.id','=','customer_payments.customer_id')->whereNull('voided_at')->select('customer_payments.*','customers.name as party_name','customers.code as party_code')->when($request->from,fn($q,$v)=>$q->whereDate('paid_at','>=',$v))->when($request->to,fn($q,$v)=>$q->whereDate('paid_at','<=',$v))->latest('paid_at')->paginate(20,['*'],'customer_page')->withQueryString(); $data['supplierTransactions']=DB::table('supplier_payments')->join('suppliers','suppliers.id','=','supplier_payments.supplier_id')->whereNull('voided_at')->select('supplier_payments.*','suppliers.name as party_name','suppliers.code as party_code')->when($request->from,fn($q,$v)=>$q->whereDate('paid_at','>=',$v))->when($request->to,fn($q,$v)=>$q->whereDate('paid_at','<=',$v))->latest('paid_at')->paginate(20,['*'],'supplier_page')->withQueryString(); }
        if ($page === 'allocate') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $type = $request->query('type', 'customer');
            abort_unless(in_array($type, ['customer', 'supplier'], true), 404);

            $data['allocationType'] = $type;
            $table = $type . '_payments';
            $payment = DB::table($table)
                ->where('id', $request->payment_id)
                ->whereNull('voided_at')
                ->first() ?? abort(404);
            $data['allocationPayment'] = $payment;

            $allocationTable = $type . '_payment_allocations';
            $paymentKey = $type . '_payment_id';
            $data['allocated'] = DB::table($allocationTable)
                ->where($paymentKey, $payment->id)
                ->sum('amount');
            $data['remainingAlloc'] = bccomp((string) $payment->amount, (string) $data['allocated'], 2) > 0
                ? bcsub((string) $payment->amount, (string) $data['allocated'], 2)
                : '0.00';

            $data['allocationTargets'] = $type === 'customer'
                ? DB::table('orders')->where('customer_id', $payment->customer_id)->whereNotIn('status', ['Cancelled'])
                    ->whereRaw('total > (select coalesce(sum(a.amount),0) from customer_payment_allocations a join customer_payments p on p.id=a.customer_payment_id where a.order_id=orders.id and p.voided_at is null)')
                    ->orderByDesc('ordered_at')->get()
                : DB::table('purchases')->where('supplier_id', $payment->supplier_id)->where('status', 'Open')
                    ->whereRaw('total > (select coalesce(sum(a.amount),0) from supplier_payment_allocations a join supplier_payments p on p.id=a.supplier_payment_id where a.purchase_id=purchases.id and p.voided_at is null)')
                    ->orderByDesc('purchased_at')->get();
        }
        return $data;
    }
}
