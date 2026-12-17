<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'store_id',
        'name',
        'sku',
        'category',
        'provenance',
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
        'is_trade_item',
        'is_active',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_published' => 'boolean',
            'is_trade_item' => 'boolean',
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

    public function tradeInOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'trade_in_product_id');
    }

    public function scopeWithRecordedOperations(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereHas('salesOrderItems')
                ->orWhereHas('purchaseOrderItems')
                ->orWhereHas('movements')
                ->orWhereHas('tradeInOrders')
                ->orWhereExists(function (QueryBuilder $query): void {
                    $query->selectRaw('1')
                        ->from('sales_order_item_components')
                        ->whereColumn('sales_order_item_components.product_id', 'products.id');
                })
                ->orWhereExists(function (QueryBuilder $query): void {
                    $query->selectRaw('1')
                        ->from('b2b_document_items')
                        ->whereColumn('b2b_document_items.product_id', 'products.id');
                });
        });
    }

    public function hasRecordedOperations(): bool
    {
        return static::withTrashed()
            ->withRecordedOperations()
            ->whereKey($this->getKey())
            ->exists();
    }

    public function isLowStock(): bool
    {
        return $this->availableStock() <= $this->minimum_stock;
    }
}
