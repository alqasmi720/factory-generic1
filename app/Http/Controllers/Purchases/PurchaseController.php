<?php

namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePurchaseRequest;
use App\Models\Purchase;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function savePurchase(StorePurchaseRequest $request, \App\Services\DocumentNumber $numbers, AuditLogger $audit)
    {
        $v = $request->validated();
        $disk = config('filesystems.default', 'local');
        $storedPath = null;
        $receiptMeta = [
            'receipt_path' => null,
            'receipt_disk' => null,
            'receipt_original_name' => null,
            'receipt_mime_type' => null,
            'receipt_size' => null,
        ];

        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            $filename = (string) Str::uuid() . '.' . $ext;
            $storedPath = Storage::disk($disk)->putFileAs('purchase-receipts', $file, $filename);
            if (!$storedPath) {
                throw new \RuntimeException('Failed to store uploaded purchase receipt.');
            }
            $receiptMeta = [
                'receipt_path' => $storedPath,
                'receipt_disk' => $disk,
                'receipt_original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'receipt_mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                'receipt_size' => $file->getSize(),
            ];
        }

        try {
            $purchase = DB::transaction(function () use ($v, $numbers, $receiptMeta) {
                $purchase = Purchase::create([
                    'number' => $numbers->next('purchase', 'PUR'),
                    'supplier_id' => $v['supplier_id'],
                    'purchased_at' => $v['purchased_at'],
                    'description' => $v['description'],
                    'total' => $v['total'],
                    'notes' => $v['notes'] ?? null,
                    'status' => 'Open',
                    'created_by' => auth()->id(),
                    ...$receiptMeta,
                ]);
                $initial = (string) ($v['initial_payment'] ?? '0.00');
                if (bccomp($initial, '0.00', 2) > 0) {
                    $pid = DB::table('supplier_payments')->insertGetId([
                        'number' => $numbers->next('supplier_payment', 'SP'),
                        'supplier_id' => $v['supplier_id'],
                        'purchase_id' => $purchase->id,
                        'paid_at' => now(),
                        'amount' => $initial,
                        'method' => 'Cash',
                        'recorded_by' => auth()->id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('supplier_payment_allocations')->insert([
                        'supplier_payment_id' => $pid,
                        'purchase_id' => $purchase->id,
                        'amount' => $initial,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                return $purchase;
            });
        } catch (\Throwable $e) {
            if ($storedPath && Storage::disk($disk)->exists($storedPath)) {
                Storage::disk($disk)->delete($storedPath);
            }
            throw $e;
        }

        $audit->record('created', 'purchase', $purchase->id, null, [
            'supplier_id' => $v['supplier_id'],
            'total' => $v['total'],
            'has_receipt' => (bool) $purchase->receipt_path,
        ]);

        return redirect('/?page_name=purchase&id=' . $purchase->id)->with('success', 'Purchase recorded.');
    }

    public function updatePurchase(Request $request, int $id, AuditLogger $audit)
    {
        $values = $request->validateWithBag('purchaseEdit', [
            'supplier_id' => 'required|integer|exists:suppliers,id',
            'purchased_at' => 'required|date',
            'description' => 'required|string|max:180',
            'total' => 'required|numeric|min:0.01|max:999999999999.99|decimal:0,2',
            'notes' => 'nullable|string|max:2000',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
        ]);

        $disk = config('filesystems.default', 'local');
        $storedPath = null;
        $receiptMeta = [];
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            $storedPath = Storage::disk($disk)->putFileAs('purchase-receipts', $file, (string) Str::uuid() . '.' . $ext);
            if (!$storedPath) {
                throw new \RuntimeException('Failed to store uploaded purchase receipt.');
            }
            $receiptMeta = [
                'receipt_path' => $storedPath,
                'receipt_disk' => $disk,
                'receipt_original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'receipt_mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                'receipt_size' => $file->getSize(),
            ];
        }

        $before = null;
        $oldReceipt = null;
        try {
            $purchase = DB::transaction(function () use ($id, $values, $receiptMeta, &$before, &$oldReceipt) {
                $purchase = Purchase::query()->lockForUpdate()->findOrFail($id);
                $before = $purchase->toArray();
                if ($receiptMeta) {
                    $oldReceipt = [
                        'path' => $purchase->receipt_path,
                        'disk' => $purchase->receipt_disk ?: config('filesystems.default', 'local'),
                    ];
                }

                $hasPaymentRecords = DB::table('supplier_payment_allocations')->where('purchase_id', $id)->exists()
                    || DB::table('supplier_payments')->where('purchase_id', $id)->exists();
                if ($hasPaymentRecords && (int) $values['supplier_id'] !== (int) $purchase->supplier_id) {
                    throw ValidationException::withMessages([
                        'supplier_id' => 'The supplier cannot be changed after a payment has been recorded for this purchase.',
                    ]);
                }

                $paid = DB::table('supplier_payment_allocations as a')
                    ->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')
                    ->where('a.purchase_id', $id)
                    ->whereNull('p.voided_at')
                    ->sum('a.amount');
                if (bccomp((string) $values['total'], (string) $paid, 2) < 0) {
                    throw ValidationException::withMessages([
                        'total' => 'The total cannot be less than the payments already recorded for this purchase.',
                    ]);
                }

                $purchase->update([
                    'supplier_id' => $values['supplier_id'],
                    'purchased_at' => $values['purchased_at'],
                    'description' => $values['description'],
                    'total' => $values['total'],
                    'notes' => $values['notes'] ?? null,
                    ...$receiptMeta,
                ]);

                return $purchase->fresh();
            });
        } catch (\Throwable $exception) {
            if ($storedPath && Storage::disk($disk)->exists($storedPath)) {
                Storage::disk($disk)->delete($storedPath);
            }
            throw $exception;
        }

        if ($oldReceipt && $oldReceipt['path']) {
            Storage::disk($oldReceipt['disk'])->delete($oldReceipt['path']);
        }

        $audit->record('updated', 'purchase', $purchase->id, $before, $values);

        return redirect('/?page_name=purchase&id=' . $purchase->id)->with('success', 'Purchase updated.');
    }

    public function receipt(Request $request, int $id)
    {
        $purchase = Purchase::findOrFail($id);
        $disk = $purchase->receipt_disk ?: config('filesystems.default', 'local');

        abort_unless($purchase->receipt_path && Storage::disk($disk)->exists($purchase->receipt_path), 404, 'Receipt not found.');

        $filename = $purchase->receipt_original_name ?: basename($purchase->receipt_path);

        if ($request->boolean('download')) {
            return Storage::disk($disk)->download($purchase->receipt_path, $filename, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return Storage::disk($disk)->response($purchase->receipt_path, $filename, [
            'Content-Type' => $purchase->receipt_mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function printDocument(int $id)
    {
        $purchase = Purchase::query()->findOrFail($id);
        $supplier = DB::table('suppliers')->where('id', $purchase->supplier_id)->first() ?? abort(404);
        $payments = DB::table('supplier_payment_allocations as a')
            ->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')
            ->where('a.purchase_id', $purchase->id)
            ->whereNull('p.voided_at')
            ->select('p.number', 'p.paid_at', 'p.method', 'p.reference', 'a.amount as allocated_amount')
            ->orderBy('p.paid_at')
            ->get();
        $paid = (float) $payments->sum('allocated_amount');

        return view('documents.purchase-print', [
            'purchase' => $purchase,
            'supplier' => $supplier,
            'payments' => $payments,
            'paid' => $paid,
            'remaining' => max(0, (float) $purchase->total - $paid),
            'printedAt' => now(),
            'autoprint' => true,
        ]);
    }

    public function deletePurchase(Request $request, int $id, AuditLogger $audit)
    {
        $purchase = Purchase::findOrFail($id);

        $hasPayments = DB::table('supplier_payment_allocations')
            ->where('purchase_id', $purchase->id)
            ->exists()
            || DB::table('supplier_payments')
                ->where('purchase_id', $purchase->id)
                ->exists();

        abort_if($hasPayments, 422, 'Cannot delete a purchase that has payment records.');

        $before = $purchase->toArray();
        $receiptPath = $purchase->receipt_path;
        $receiptDisk = $purchase->receipt_disk ?: config('filesystems.default', 'local');

        DB::transaction(function () use ($purchase) {
            $purchase->delete();
        });

        if ($receiptPath && Storage::disk($receiptDisk)->exists($receiptPath)) {
            Storage::disk($receiptDisk)->delete($receiptPath);
        }

        $audit->record('deleted', 'purchase', $id, $before, null);

        return redirect('/?page_name=purchases')->with('success', 'Purchase deleted.');
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'purchases') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $data['rows'] = DB::table('purchases')->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
                ->select('purchases.*', 'suppliers.name as supplier', 'suppliers.code as supplier_code')
                ->when($request->search, fn($q, $s) => $q->where(fn($w) => $w->where('purchases.number', 'like', "%$s%")
                    ->orWhere('purchases.description', 'like', "%$s%")
                    ->orWhere('suppliers.name', 'like', "%$s%")))
                ->when($request->supplier_id, fn($q, $id) => $q->where('purchases.supplier_id', $id))
                ->when($request->from, fn($q, $d) => $q->whereDate('purchased_at', '>=', $d))
                ->when($request->to, fn($q, $d) => $q->whereDate('purchased_at', '<=', $d))
                ->latest('purchased_at')->paginate(15)->withQueryString();
            $purchaseIds = collect($data['rows']->items())->pluck('id')->all();
            $data['paidByPurchase'] = $purchaseIds ? DB::table('supplier_payment_allocations as a')
                ->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')
                ->whereIn('a.purchase_id', $purchaseIds)
                ->whereNull('p.voided_at')
                ->select('a.purchase_id', DB::raw('coalesce(sum(a.amount),0) as paid'))
                ->groupBy('a.purchase_id')
                ->pluck('paid', 'a.purchase_id')
                ->all() : [];
            $data['suppliersList'] = DB::table('suppliers')->where('active', 1)->orderBy('name')->get();
            $data['purchaseTotal'] = DB::table('purchases')->where('status', 'Open')->sum('total');
            $data['supplierPaymentsTotal'] = DB::table('supplier_payments')->whereNull('voided_at')->sum('amount');
        }
        if ($page === 'purchase') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $purchase = Purchase::findOrFail((int) $request->query('id'));
            $supplier = DB::table('suppliers')->where('id', $purchase->supplier_id)->first();
            $payments = DB::table('supplier_payment_allocations as a')
                ->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')
                ->where('a.purchase_id', $purchase->id)
                ->whereNull('p.voided_at')
                ->select('p.*', 'a.amount as allocated_amount')
                ->orderByDesc('p.paid_at')
                ->get();
            $paid = (string) ($payments->sum('allocated_amount') ?: 0);

            $data['record'] = $purchase;
            $data['supplier'] = $supplier;
            $data['supplierList'] = DB::table('suppliers')
                ->where('active', 1)
                ->orWhere('id', $purchase->supplier_id)
                ->orderBy('name')
                ->get(['id', 'name', 'code']);
            $data['payments'] = $payments;
            $data['paid'] = $paid;
            $data['hasPayments'] = DB::table('supplier_payment_allocations')->where('purchase_id', $purchase->id)->exists()
                || DB::table('supplier_payments')->where('purchase_id', $purchase->id)->exists();
        }
        if ($page === 'new-purchase') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $data['supplierList'] = DB::table('suppliers')->where('active', 1)->orderBy('name')->get();
            $data['selectedSupplier'] = $request->supplier_id;
        }
        return $data;
    }
}
