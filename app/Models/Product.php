<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_code',
        'name',
        'product_type_id',
        'product_type',
        'paper_grade',
        'paper_type',
        'description',
        'status',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            if (isset($product->status)) {
                $product->active = ($product->status === 'active');
            } elseif (isset($product->active)) {
                $product->status = $product->active ? 'active' : 'inactive';
            }

            if ($product->product_type_id && empty($product->product_type)) {
                $product->product_type = ProductType::where('id', $product->product_type_id)->value('name') ?? '';
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true)->where('status', 'active');
    }

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
