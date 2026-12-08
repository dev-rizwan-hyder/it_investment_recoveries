<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UniversalWasteItem extends Model
{
    use HasFactory, SoftDeletes;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($item) {
            if (!isset($item->scrap_quantity) || $item->scrap_quantity === null || (int)$item->scrap_quantity === 0) {
                if (!empty($item->quantity)) {
                    $item->scrap_quantity = $item->quantity;
                }
            }
            if (!isset($item->scrap_weight) || $item->scrap_weight === null || (float)$item->scrap_weight == 0.0) {
                if (!empty($item->weight)) {
                    $item->scrap_weight = $item->weight;
                }
            }
            if (empty($item->status)) {
                $item->status = 'Completed';
            }
        });
    }

    protected $table = 'universal_waste_items';

    protected $fillable = [
        'intake_type',
        'barcode',
        'name',
        'brand',
        'model',
        'description',
        'serial_number',
        'previous_asset_tag',
        'manufacture_serial',
        'itir_serial',
        'estimated_item_count',
        'gross_weight',
        'tare_weight',
        'category',
        'sub_category',
        'sub_sub_category',
        'category_id',
        'sub_category_id',
        'sub_sub_category_id',
        'condition',
        'estimated_value',
        'weight',
        'reuse_weight',
        'scrap_weight',
        'quantity',
        'reuse_quantity',
        'scrap_quantity',
        'transferred_quantity',
        'notes',
        'receiving_employee',
        'processing_employee',
        'intake_employee',
        'ecommerce_employee',
        'refurbishing_employee',
        'universal_waste_employee',
        'data_destruction_employee',
        'pallet_number',
        'pallet_id',
        'item_placement',
        'photos_paths',
        'status',
    ];

    protected $casts = [
        'photos_paths' => 'array',
        'estimated_value' => 'float',
        'weight' => 'float',
        'gross_weight' => 'float',
        'tare_weight' => 'float',
        'estimated_item_count' => 'integer',
        'transferred_quantity' => 'integer',
    ];

    public function isInventoryAdded()
    {
        return $this->status === 'Completed';
    }

    /**
     * Relationship with Pallet.
     */
    public function pallet()
    {
        return $this->belongsTo(Pallet::class, 'pallet_id')->withTrashed();
    }

    /**
     * Get Job number from related pallet or pallet barcode.
     */
    public function getJobNoAttribute(): ?string
    {
        if ($this->relationLoaded('pallet') && $this->pallet) {
            return $this->pallet->job_no;
        }
        if ($this->pallet_id && $this->pallet) {
            return $this->pallet->job_no;
        }
        if ($this->pallet_number) {
            return Pallet::withTrashed()->where('barcode_number', $this->pallet_number)->value('job_no');
        }
        return null;
    }
}

