<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'store_id',
        'name',
        'sku',
        'category',
        'product_type',
        'brand',
        'description',
        'unit',
        'custom_attributes',
        'web_collection',
        'stock_quantity',
        'minimum_stock',
        'unit_price',
        'purchase_price',
        'barcode',
        'image_path',
        'is_active',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_published' => 'boolean',
            'custom_attributes' => 'array',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function components(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_components', 'bundle_product_id', 'component_product_id')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_components', 'component_product_id', 'bundle_product_id')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function availableStock(): int
    {
        if ($this->product_type !== 'bundle') {
            return (int) $this->stock_quantity;
        }

        $this->loadMissing('components');

        if ($this->components->isEmpty()) {
            return (int) $this->stock_quantity;
        }

        return $this->components
            ->map(fn (self $component): int => intdiv((int) $component->stock_quantity, max(1, (int) $component->pivot->quantity)))
            ->min() ?? 0;
    }

    public function hasComponentStock(): bool
    {
        if ($this->product_type !== 'bundle') {
            return false;
        }

        return $this->relationLoaded('components')
            ? $this->components->isNotEmpty()
            : $this->components()->exists();
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class)->withTimestamps();
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function salesOrderItems(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function isLowStock(): bool
    {
        return $this->availableStock() <= $this->minimum_stock;
    }
}
