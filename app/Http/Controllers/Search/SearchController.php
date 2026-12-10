<?php

namespace App\Http\Controllers\Search;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    public function globalResults(Request $request, string $page, array $data): array
    {
        if ($request->filled('search') && ($page === 'search' || !in_array($page, ['customers','suppliers','orders'], true))) {
            $term = trim((string) $request->query('search'));
            if ($term !== '') {
                $like = '%'.$term.'%';
                $canViewFinancialParties = $request->user()->role !== 'Operational Staff';
                if ($canViewFinancialParties) {
                    $data['globalCustomers'] = DB::table('customers')->where(fn($q) => $q->where('name','like',$like)->orWhere('business_name','like',$like)->orWhere('phone','like',$like)->orWhere('code','like',$like))->orderBy('name')->limit(8)->get();
                    $data['globalSuppliers'] = DB::table('suppliers')->where(fn($q) => $q->where('name','like',$like)->orWhere('business_name','like',$like)->orWhere('phone','like',$like)->orWhere('code','like',$like))->orderBy('name')->limit(8)->get();
                } else {
                    $data['globalCustomers'] = collect();
                    $data['globalSuppliers'] = collect();
                }
                $data['globalOrders'] = DB::table('orders')->join('customers','customers.id','=','orders.customer_id')->select('orders.*','customers.name as customer')->where(fn($q) => $q->where('orders.number','like',$like)->orWhere('customers.name','like',$like))->latest('ordered_at')->limit(8)->get();
            }
        }
        return $data;
    }
}
