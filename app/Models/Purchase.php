<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'supplier_id',
        'purchased_at',
        'description',
        'total',
        'notes',
        'status',
        'created_by',
        'receipt_path',
        'receipt_disk',
        'receipt_original_name',
        'receipt_mime_type',
        'receipt_size',
    ];

    protected $casts = [
        'purchased_at' => 'datetime',
        'total' => 'decimal:2',
        'receipt_size' => 'integer',
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hasReceipt(): bool
    {
        if (!$this->receipt_path) {
            return false;
        }

        $disk = $this->receipt_disk ?: config('filesystems.default', 'local');

        return Storage::disk($disk)->exists($this->receipt_path);
    }

    public function isImageReceipt(): bool
    {
        return str_starts_with((string) $this->receipt_mime_type, 'image/');
    }

    public function isPdfReceipt(): bool
    {
        return $this->receipt_mime_type === 'application/pdf';
    }

    public function formattedReceiptSize(): ?string
    {
        if ($this->receipt_size === null) {
            return null;
        }

        if ($this->receipt_size >= 1048576) {
            return number_format($this->receipt_size / 1048576, 2) . ' MB';
        }

        return number_format(max(1, (int) ceil($this->receipt_size / 1024))) . ' KB';
    }
}
