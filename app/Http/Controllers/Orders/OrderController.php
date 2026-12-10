<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\OrderPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function saveOrder(Request $request, OrderPricingService $pricing, AuditLogger $audit, \App\Services\DocumentNumber $numbers, \App\Services\DimensionFormulaService $formulas, \App\Services\InstallmentScheduleService $installmentSchedules, \App\Services\OrderFieldService $orderFields)
    {
        $v=$request->validate(['customer_id'=>'nullable|required_without:new_customer.name|exists:customers,id','new_customer.name'=>'nullable|required_without:customer_id|string|max:160','new_customer.business_name'=>'nullable|string|max:160','new_customer.phone'=>'nullable|string|max:60','new_customer.address'=>'nullable|string|max:2000','new_customer.notes'=>'nullable|string|max:4000','expected_at'=>'nullable|date','notes'=>'nullable|string|max:4000','initial_payment'=>'nullable|numeric|min:0|max:999999999999.99|decimal:0,2','payment_method'=>'nullable|string|max:40','payment_reference'=>'nullable|string|max:120','payment_type'=>'nullable|in:full,installments','installment_plan_id'=>'nullable|required_if:payment_type,installments|integer|exists:installment_plans,id','items'=>'required|array|min:1','items.*.product_id'=>'nullable|integer|exists:products,id','items.*.product_type'=>'required_without:items.*.product_id|nullable|string|max:120','items.*.paper_grade'=>'nullable|string|max:120','items.*.paper_type'=>'nullable|string|max:120','items.*.length'=>'nullable|numeric|min:0|max:99999999.99|decimal:0,2','items.*.width'=>'nullable|numeric|min:0|max:99999999.99|decimal:0,2','items.*.height'=>'nullable|numeric|min:0|max:99999999.99|decimal:0,2','items.*.unit'=>'required|string|max:20','items.*.quantity'=>'required|integer|min:1|max:10000000','items.*.unit_price'=>'required|numeric|min:0|max:9999999999.99|decimal:0,2']);
        $customRules = $orderFields->rules('order') + $orderFields->rules('order_item');
        $request->validate($customRules);
        $v['custom_fields'] = $orderFields->values((array) $request->input('custom_fields', []), 'order');
        foreach ($v['items'] as $index => $line) {
            $v['items'][$index]['custom_fields'] = $orderFields->values((array) $request->input("items.$index.custom_fields", []), 'order_item');
        }
        $preparedItems=$this->prepareOrderItems($v['items'],$pricing,$formulas);
        $total=$pricing->orderTotal($preparedItems); $scheduleResult=null; $plan=null; if(($v['payment_type']??'full')==='installments'){ $plan=DB::table('installment_plans')->where('id',$v['installment_plan_id'])->where('active',true)->first() ?? abort(422,'Choose an active installment plan.'); $planData=(array)$plan; $scheduleResult=$installmentSchedules->build($total,$planData,now()->toDateString()); $total=$scheduleResult['total_payable']; $v['initial_payment']=$scheduleResult['down_payment']; } abort_if(bccomp((string)($v['initial_payment']??0),$total,2)>0,422,'Initial payment cannot exceed the order total.');
        $created=DB::transaction(function() use($v,$preparedItems,$total,$numbers,$scheduleResult,$plan) { $customerId=$v['customer_id']??null; $newCustomer=null; if(!$customerId){$newCustomer=$v['new_customer'];$next=(int)DB::table('customers')->lockForUpdate()->max('id')+1;$code='CUS-'.str_pad((string)$next,4,'0',STR_PAD_LEFT);while(DB::table('customers')->where('code',$code)->exists()){$next++;$code='CUS-'.str_pad((string)$next,4,'0',STR_PAD_LEFT);}$customerId=DB::table('customers')->insertGetId(['code'=>$code,'name'=>$newCustomer['name'],'business_name'=>$newCustomer['business_name']??null,'phone'=>$newCustomer['phone']??null,'address'=>$newCustomer['address']??null,'notes'=>$newCustomer['notes']??null,'active'=>true,'created_at'=>now(),'updated_at'=>now()]);} $number=$numbers->next('order','ORD'); $id=DB::table('orders')->insertGetId(['number'=>$number,'customer_id'=>$customerId,'ordered_at'=>now(),'expected_at'=>$v['expected_at']??null,'status'=>'Pending','delivery_status'=>'Pending','total'=>$total,'notes'=>$v['notes']??null,'custom_fields'=>json_encode($v['custom_fields']??[]),'created_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]); foreach($preparedItems as $item) DB::table('order_items')->insert($item+['order_id'=>$id,'created_at'=>now(),'updated_at'=>now()]); if($scheduleResult){ DB::table('order_installment_terms')->insert(['order_id'=>$id,'installment_plan_id'=>$plan->id,'terms_snapshot'=>json_encode((array)$plan),'original_total'=>$scheduleResult['original_total'],'total_payable'=>$scheduleResult['total_payable'],'created_at'=>now(),'updated_at'=>now()]); foreach($scheduleResult['schedule'] as $row) DB::table('order_installment_schedules')->insert($row+['order_id'=>$id,'created_at'=>now(),'updated_at'=>now()]); } $pay=(string)($v['initial_payment']??'0.00'); if(bccomp($pay,'0.00',2)>0) { $paymentId=DB::table('customer_payments')->insertGetId(['customer_id'=>$customerId,'order_id'=>$id,'paid_at'=>now(),'amount'=>$pay,'method'=>$v['payment_method']??'Cash','reference'=>$v['payment_reference']??null,'number'=>$numbers->next('customer_payment','CR'),'recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]); DB::table('customer_payment_allocations')->insert(['customer_payment_id'=>$paymentId,'order_id'=>$id,'amount'=>$pay,'created_at'=>now(),'updated_at'=>now()]); } DB::table('order_status_histories')->insert(['order_id'=>$id,'from_status'=>null,'to_status'=>'Pending','changed_at'=>now(),'changed_by'=>auth()->user()?->name,'created_at'=>now(),'updated_at'=>now()]); return ['order_id'=>$id,'customer_id'=>$customerId,'new_customer'=>$newCustomer]; });
        $orderId=$created['order_id'];
        if($created['new_customer']) $audit->record('created','customer',$created['customer_id'],null,$created['new_customer']);
        $audit->record('created','order',$orderId,null,['number'=>DB::table('orders')->where('id',$orderId)->value('number'),'total'=>$total,'customer_id'=>$created['customer_id']]);
        return redirect('/?page_name=order&id='.$orderId)->with('success',($created['new_customer']?'Customer added and order created. ':'Order created. ').'Prices are manually entered and must be approved by the factory.');
    }


    public function updateOrder(Request $request, int $id)
    {
        $v=$request->validate(['status'=>'required|in:Pending,In Production,Ready for Delivery,Delivered,Cancelled','delivery_status'=>'required|in:Pending,Scheduled,Delivered,Collected','delivery_method'=>'nullable|string|max:80','dispatched_at'=>'nullable|date','delivery_notes'=>'nullable|string|max:4000']); abort_if(auth()->user()->role==='Operational Staff' && $v['status']==='Cancelled',403); $oldRow=DB::table('orders')->where('id',$id)->first() ?? abort(404); if($v['status']==='Cancelled'){ $allocated=DB::table('customer_payment_allocations')->join('customer_payments','customer_payments.id','=','customer_payment_allocations.customer_payment_id')->where('customer_payment_allocations.order_id',$id)->whereNull('customer_payments.voided_at')->sum('customer_payment_allocations.amount'); abort_if(bccomp((string)$allocated,'0.00',2)>0,422,'This order has allocated payments. Reallocate or refund those payments before cancellation.'); } DB::transaction(function()use($id,$v,$oldRow){ DB::table('orders')->where('id',$id)->update($v+['updated_at'=>now()]); if($oldRow->status!==$v['status']) DB::table('order_status_histories')->insert(['order_id'=>$id,'from_status'=>$oldRow->status,'to_status'=>$v['status'],'changed_at'=>now(),'changed_by'=>auth()->user()->name,'created_at'=>now(),'updated_at'=>now()]); }); app(AuditLogger::class)->record('updated','order',$id,(array)$oldRow,$v); return back()->with('success','Order and delivery status updated.');
    }


    public function updateOrderDetails(Request $request, int $id, OrderPricingService $pricing, AuditLogger $audit, \App\Services\DimensionFormulaService $formulas, \App\Services\OrderFieldService $orderFields)
    {
        $v=$request->validate(['customer_id'=>'required|exists:customers,id','expected_at'=>'nullable|date','notes'=>'nullable|string|max:4000','items'=>'required|array|min:1','items.*.product_id'=>'nullable|integer|exists:products,id','items.*.product_type'=>'required_without:items.*.product_id|nullable|string|max:120','items.*.paper_grade'=>'nullable|string|max:120','items.*.paper_type'=>'nullable|string|max:120','items.*.length'=>'nullable|numeric|min:0|max:99999999.99|decimal:0,2','items.*.width'=>'nullable|numeric|min:0|max:99999999.99|decimal:0,2','items.*.height'=>'nullable|numeric|min:0|max:99999999.99|decimal:0,2','items.*.unit'=>'required|string|max:20','items.*.quantity'=>'required|integer|min:1|max:10000000','items.*.unit_price'=>'required|numeric|min:0|max:9999999999.99|decimal:0,2','items.*.notes'=>'nullable|string|max:1000']);
        $request->validate($orderFields->rules('order') + $orderFields->rules('order_item'));
        $v['custom_fields'] = $orderFields->values((array) $request->input('custom_fields', []), 'order');
        foreach ($v['items'] as $index => $line) $v['items'][$index]['custom_fields'] = $orderFields->values((array) $request->input("items.$index.custom_fields", []), 'order_item');
        $existingProductIds=DB::table('order_items')->where('order_id',$id)->whereNotNull('product_id')->pluck('product_id')->map(fn($pid)=>(int)$pid)->all();
        $preparedItems=$this->prepareOrderItems($v['items'],$pricing,$formulas,$existingProductIds);
        $total=$pricing->orderTotal($preparedItems);
        DB::transaction(function()use($id,$v,$preparedItems,$total,$audit){$order=DB::table('orders')->where('id',$id)->lockForUpdate()->first() ?? abort(404);abort_unless($order->status==='Pending',403,'Orders may only be edited before production begins.');$paid=DB::table('customer_payment_allocations')->join('customer_payments','customer_payments.id','=','customer_payment_allocations.customer_payment_id')->where('customer_payment_allocations.order_id',$id)->whereNull('customer_payments.voided_at')->sum('customer_payment_allocations.amount');abort_if(bccomp((string)$paid,$total,2)>0,422,'Revised order total cannot be lower than payments already allocated.');$before=['customer_id'=>$order->customer_id,'total'=>$order->total,'expected_at'=>$order->expected_at,'notes'=>$order->notes,'items'=>DB::table('order_items')->where('order_id',$id)->get()->toArray()];DB::table('orders')->where('id',$id)->update(['customer_id'=>$v['customer_id'],'total'=>$total,'expected_at'=>$v['expected_at']??null,'notes'=>$v['notes']??null,'custom_fields'=>json_encode($v['custom_fields']??[]),'updated_at'=>now()]);DB::table('order_items')->where('order_id',$id)->delete();foreach($preparedItems as $item)DB::table('order_items')->insert($item+['order_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);$audit->record('edited','order',$id,$before,['customer_id'=>$v['customer_id'],'total'=>$total,'items'=>$preparedItems]);});return redirect('/?page_name=order&id='.$id)->with('success','Order details updated.');
    }


    private function prepareOrderItems(array $items, OrderPricingService $pricing, \App\Services\DimensionFormulaService $formulas, array $allowedInactiveProductIds = []): array
    {
        $productIds = collect($items)->pluck('product_id')->filter()->unique()->values()->all();
        $products = $productIds ? \App\Models\Product::whereIn('id', $productIds)->get()->keyBy('id') : collect();
        $prepared = [];

        foreach ($items as $item) {
            $productId = !empty($item['product_id']) ? (int) $item['product_id'] : null;
            if ($productId) {
                $product = $products->get($productId) ?? abort(422, 'Selected product was not found.');
                abort_unless(
                    $product->active || in_array($product->id, $allowedInactiveProductIds, true),
                    422,
                    "Product '{$product->name}' is inactive and cannot be selected for an order."
                );
                $productCode = $product->product_code;
                $productName = $product->name;
                $productType = $product->product_type;
                $paperGrade = $product->paper_grade;
                $paperType = $product->paper_type;
            } else {
                $productCode = null;
                $productName = null;
                $productType = $item['product_type'];
                $paperGrade = $item['paper_grade'] ?? null;
                $paperType = $item['paper_type'] ?? null;
            }

            try { $calculated = $formulas->calculate(isset($item['length']) ? (float) $item['length'] : null, isset($item['width']) ? (float) $item['width'] : null, isset($item['height']) ? (float) $item['height'] : null); }
            catch (\InvalidArgumentException $e) { abort(422, $e->getMessage()); }
            $prepared[] = [
                'product_id' => $productId,
                'product_code' => $productCode,
                'product_name' => $productName,
                'product_type' => $productType,
                'paper_grade' => $paperGrade,
                'paper_type' => $paperType,
                'length' => $item['length'] ?? null,
                'width' => $item['width'] ?? null,
                'height' => $item['height'] ?? null,
                'nali' => $calculated['nali'],
                'kat' => $calculated['kat'],
                'unit' => $item['unit'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'line_total' => $pricing->lineTotal($item['quantity'], $item['unit_price']),
                'notes' => $item['notes'] ?? null,
                'custom_fields' => json_encode($item['custom_fields'] ?? []),
            ];
        }

        return $prepared;
    }





    public function prepareWorkspace(Request $request, string $page, array $data, ?\App\Services\InstallmentScheduleService $installmentSchedules = null): array
    {
        if ($page === 'orders') {
            $q = DB::table('orders')->join('customers','customers.id','=','orders.customer_id')->select('orders.*','customers.name as customer')
                ->when($request->search,fn($b,$s)=>$b->where(fn($x)=>$x->where('number','like',"%$s%" )->orWhere('customers.name','like',"%$s%")))
                ->when($request->active,fn($b)=>$b->whereIn('orders.status',['Pending','In Production','Ready for Delivery']))
                ->when($request->overdue,fn($b)=>$b->whereNotIn('orders.status',['Delivered','Cancelled'])->whereDate('orders.expected_at','<',today()))
                ->when($request->customer_id,fn($b,$s)=>$b->where('orders.customer_id',$s))
                ->when($request->status,fn($b,$s)=>$b->where('orders.status',$s))
                ->when($request->payment_status,function($b,$s){$comparison=$s==='Paid'?'>=':'<';$b->whereRaw('(select coalesce(sum(a.amount),0) from customer_payment_allocations a join customer_payments p on p.id=a.customer_payment_id where a.order_id=orders.id and p.voided_at is null) '.$comparison.' orders.total');})
                ->when($request->outstanding,fn($b)=>$b->whereRaw('(select coalesce(sum(a.amount),0) from customer_payment_allocations a join customer_payments p on p.id=a.customer_payment_id where a.order_id=orders.id and p.voided_at is null) < orders.total'))
                ->when($request->from,fn($b,$s)=>$b->whereDate('ordered_at','>=',$s))->when($request->to,fn($b,$s)=>$b->whereDate('ordered_at','<=',$s))->latest('ordered_at');
            $data['rows']=$q->paginate(12)->withQueryString();
            $orderIds=collect($data['rows']->items())->pluck('id')->all();
            $data['paidByOrder']=$orderIds?DB::table('customer_payment_allocations as a')->join('customer_payments as p','p.id','=','a.customer_payment_id')->whereIn('a.order_id',$orderIds)->whereNull('p.voided_at')->select('a.order_id',DB::raw('coalesce(sum(a.amount),0) as paid'))->groupBy('a.order_id')->pluck('paid','a.order_id')->all():[];
            $data['customersList']=DB::table('customers')->where('active',1)->orderBy('name')->get(); $data['orderReceivables']=DB::table('customers')->sum('opening_balance')+DB::table('orders')->whereNotIn('status',['Cancelled'])->sum('total')-DB::table('customer_payments')->whereNull('voided_at')->sum('amount'); $data['periodPayments']=DB::table('customer_payments')->whereNull('voided_at')->when($request->from,fn($b,$d)=>$b->whereDate('paid_at','>=',$d))->when($request->to,fn($b,$d)=>$b->whereDate('paid_at','<=',$d))->sum('amount');
                }
        if ($page === 'new-order' || $page === 'edit-order') { $data['installmentPlans']=DB::table('installment_plans')->where('active',true)->orderBy('duration')->get(); $data['orderFields']=app(\App\Services\OrderFieldService::class)->definitions('order'); $data['itemFields']=app(\App\Services\OrderFieldService::class)->definitions('order_item'); $data['customersList']=DB::table('customers')->where('active',1)->orderBy('name')->get(); $data['dimensionFormulas']=DB::table('dimension_formulas')->where('active',true)->get()->keyBy('kind'); $data['editing']=$page==='edit-order'; $data['selectedCustomer']=$request->customer_id; if($page==='edit-order'){ $data['record']=DB::table('orders')->where('id',$request->id)->first() ?? abort(404); abort_unless($data['record']->status==='Pending',403,'Orders may only be edited before production begins.'); $data['selectedCustomer']=$data['record']->customer_id; $data['editItems']=DB::table('order_items')->where('order_id',$request->id)->get(); }         }
        if ($page === 'order') { $data['record']=DB::table('orders')->join('customers','customers.id','=','orders.customer_id')->select('orders.*','customers.name as customer','customers.code as customer_code')->where('orders.id',$request->id)->first() ?? abort(404); $data['items']=DB::table('order_items')->where('order_id',$request->id)->get(); $data['payments']=DB::table('customer_payments')->join('customer_payment_allocations','customer_payment_allocations.customer_payment_id','=','customer_payments.id')->where('customer_payment_allocations.order_id',$request->id)->whereNull('customer_payments.voided_at')->select('customer_payments.*','customer_payment_allocations.amount as allocated_amount')->latest('paid_at')->get(); $data['paid']=DB::table('customer_payment_allocations')->join('customer_payments','customer_payments.id','=','customer_payment_allocations.customer_payment_id')->where('customer_payment_allocations.order_id',$request->id)->whereNull('customer_payments.voided_at')->sum('customer_payment_allocations.amount');         }
        if ($page === 'production') { $data['orders']=DB::table('orders')->join('customers','customers.id','=','orders.customer_id')->select('orders.*','customers.name as customer')->whereIn('orders.status',['Pending','In Production','Ready for Delivery'])->orderBy('expected_at')->paginate(20)->withQueryString();         }
        if ($page === 'order' && DB::table('order_installment_terms')->where('order_id', $request->id)->exists()) {
            $schedule = DB::table('order_installment_schedules')->where('order_id', $request->id)->orderBy('due_date')->orderBy('number')->get()->map(fn ($row) => (array) $row)->all();
            $data['installmentSchedule'] = ($installmentSchedules ?? app(\App\Services\InstallmentScheduleService::class))->applyPayments($schedule, (string) $data['paid']);
            $data['installmentTerms'] = DB::table('order_installment_terms')->where('order_id', $request->id)->first();
        }
        return $data;
    }
}
