<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Model;

class Manufacture extends Model
{
    use TracksSoftDeletion;

    protected $fillable = [
        'company_id',
        'product_id',
        'invoice_no',
        'reff_invoice',
        'dealer_id',
        'dealer_name',
        'dealer_phone',
        'dealer_address',
        'worker_id',
        'manufacture_qty',
        'received_qty',
        'body_part_price',
        'finishing_part_price',
        'body_total',
        'finishing_total',
        'grand_total',
        'note',
        'is_confirm',
        'status',
        'completed_by',
        'collected_by',
        'created_by',
        'updated_by',
    ];

    public function items()
    {
        return $this->hasMany(ManufactureOrderItem::class, 'manufacture_id');
    }

    public function workerPayments()
    {
        return $this->hasMany(WorkerPayment::class, 'manufacture_order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function dealer()
    {
        return $this->belongsTo(Dealer::class);
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\Admin\Admin::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(\App\Models\Admin\Admin::class, 'updated_by');
    }

    public function completedBy()
    {
        return $this->belongsTo(\App\Models\Admin\Admin::class, 'completed_by');
    }

    public function collectedBy()
    {
        return $this->belongsTo(\App\Models\Admin\Admin::class, 'collected_by');
    }
}
