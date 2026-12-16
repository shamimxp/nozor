<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class Dealer extends Authenticatable
{
    use HasFactory, TracksSoftDeletion, HasRoles;
    protected $guarded = ['id'];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'wallet_balance' => 'decimal:2',
        'is_special'     => 'boolean',
        'status'         => 'integer',
    ];

    public function setPasswordAttribute($value)
    {
        if (!empty($value)) {
            $this->attributes['password'] = bcrypt($value);
        }
    }

    public function orders()
    {
        return $this->hasMany(DealerOrder::class, 'dealer_id');
    }

    public function walletTransactions()
    {
        return $this->hasMany(DealerWalletTransaction::class, 'dealer_id');
    }

    public function incentives()
    {
        return $this->hasMany(DealerIncentive::class, 'dealer_id');
    }

    public function collections()
    {
        return $this->morphMany(Collection::class, 'party');
    }

    public function draftOrders()
    {
        return $this->hasMany(DraftOrder::class);
    }

    public function manufactures()
    {
        return $this->hasMany(Manufacture::class);
    }

    public function orderRequests()
    {
        return $this->hasMany(OrderRequest::class);
    }

    /**
     * Render a clean circular avatar image (or initials fallback) for on-screen dealer info blocks.
     */
    public function avatarHtml(int $size = 44, bool $zoomable = true): string
    {
        $displayName = trim((string) ($this->name ?: ($this->shop_name ?: 'Dealer')));
        $initials = strtoupper(mb_substr($displayName, 0, 2));

        if (!empty($this->profile_image) && file_exists(public_path($this->profile_image))) {
            $imgUrl = asset($this->profile_image);
            $zoomAttrs = $zoomable
                ? ' class="img-preview-trigger" data-preview-url="' . e($imgUrl) . '" data-preview-title="' . e($displayName) . '" title="Click to zoom"'
                : '';
            $cursor = $zoomable ? 'cursor:pointer;' : '';

            return '<img src="' . e($imgUrl) . '" alt="' . e($displayName) . '"' . $zoomAttrs .
                ' style="width:' . $size . 'px;height:' . $size . 'px;min-width:' . $size . 'px;border-radius:50%;object-fit:cover;border:2px solid #e2e8f0;' . $cursor . 'flex-shrink:0;">';
        }

        $fontSize = max(11, (int) round($size * 0.30));
        return '<div style="width:' . $size . 'px;height:' . $size . 'px;min-width:' . $size . 'px;border-radius:50%;background:#eef2f7;border:1px solid #cbd5e1;color:#111c38;font-weight:700;font-size:' . $fontSize . 'px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">' . e($initials) . '</div>';
    }
}
