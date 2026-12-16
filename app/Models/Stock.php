<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use HasFactory;

    protected $table = 'stocks';

    protected $fillable = [
        'branch_id',
        'product_id',
        'quantity',
        'type',              // 'in' or 'out'
        'purchase_id',
        'stock_type',        // 'production', 'purchase', 'adjustment', 'order', 'transfer'
        'before_stock',
        'after_stock',
        'source_type',       // 'purchase', 'manufacture_receive', 'dealer_order', 'pos_order', 'web_order', 'stock_adjustment', 'stock_transfer_in', 'stock_transfer_out'
        'source_id',
        'reference_no',
        'note',
        'created_by'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'before_stock' => 'decimal:2',
        'after_stock' => 'decimal:2',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\Admin\Admin::class, 'created_by');
    }
}
