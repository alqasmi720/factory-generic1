<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function save(Request $request, AuditLogger $audit)
    {
        $id = $request->input('id');
        $validated = $request->validate([
            'id' => 'nullable|integer|exists:products,id',
            'product_code' => 'required|string|max:60|unique:products,product_code' . ($id ? ',' . $id : ''),
            'name' => 'required|string|max:180',
            'description' => 'nullable|string|max:4000',
            'active' => 'nullable|boolean',
        ]);


        $payload = [
            'product_code' => trim($validated['product_code']),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'active' => (bool) ($validated['active'] ?? true),
        ];

        if ($id) {
            $product = Product::findOrFail($id);
            $before = $product->toArray();
            $product->update($payload);
            $audit->record('updated', 'product', $product->id, $before, $product->fresh()->toArray());

            return redirect('/?page_name=product&id=' . $product->id)
                ->with('success', "Product '{$product->name}' updated successfully.");
        }

        $product = Product::create($payload);
        $audit->record('created', 'product', $product->id, null, $product->toArray());

        return redirect('/?page_name=product&id=' . $product->id)
            ->with('success', "Product '{$product->name}' ({$product->product_code}) created successfully.");
    }

    public function toggleStatus(Request $request, int $id, AuditLogger $audit)
    {
        $product = Product::findOrFail($id);
        $oldStatus = (bool) $product->active;
        $newStatus = !$oldStatus;

        $product->update([
            'active' => $newStatus,
        ]);

        $audit->record(
            $newStatus ? 'activated' : 'deactivated',
            'product',
            $product->id,
            ['active' => $oldStatus],
            ['active' => $newStatus]
        );

        return back()->with('success', "Product '{$product->name}' is now " . ($newStatus ? 'active.' : 'inactive.'));
    }

    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        $products = Product::active()
            ->when($term !== '', function ($query) use ($term) {
                $like = '%' . $term . '%';
                $query->where(function ($w) use ($like) {
                    $w->where('product_code', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'product_code', 'name', 'description']);
        $products = $products->map(fn ($product) => ['id'=>$product->id, 'product_code'=>$product->product_code, 'name'=>$product->name, 'description'=>$product->description]);

        return response()->json($products);
    }





    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'products') {
            $search = trim((string) $request->query('search', ''));
            $statusFilter = $request->query('status', 'all');
            $productsQuery = \App\Models\Product::query()
                ->when($search !== '', function ($q) use ($search) {
                    $like = '%' . $search . '%';
                    $q->where(function ($w) use ($like) {
                        $w->where('product_code', 'like', $like)
                            ->orWhere('name', 'like', $like)
                            ->orWhere('description', 'like', $like);
                    });
                })
                ->when($statusFilter !== 'all', fn($q) => $q->where('active', $statusFilter === 'active'))
                ->orderBy('name');

            $data['products'] = $productsQuery->paginate(15)->withQueryString();
            $data['totalProducts'] = \App\Models\Product::count();
            $data['activeProducts'] = \App\Models\Product::where('active', true)->count();
            $data['inactiveProducts'] = \App\Models\Product::where('active', false)->count();
                }
        if ($page === 'product') {
            $product = \App\Models\Product::find($request->id) ?? abort(404);
            $data['record'] = $product;
            $data['orderHistory'] = collect();
                }
        if ($page === 'new-product' || $page === 'edit-product') {
            $data['editingProduct'] = $page === 'edit-product';
            $data['record'] = $page === 'edit-product'
                ? (\App\Models\Product::find($request->id) ?? abort(404))
                : null;
            $nextId = (int) DB::table('products')->max('id') + 1;
            $data['suggestedProductCode'] = 'PRD-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
                }
        return $data;
    }
}
