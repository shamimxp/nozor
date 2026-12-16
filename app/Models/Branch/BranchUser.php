<?php

namespace App\Models\Branch;

use App\Models\Branch;
use App\Traits\TracksSoftDeletion;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class BranchUser extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, TracksSoftDeletion;

    protected $table = 'branch_users';

    protected $guard = 'branch';

    protected $guard_name = 'branch';

    protected $fillable = [
        'branch_id',
        'name',
        'email',
        'image',
        'phone_number',
        'password',
        'status',
        'dob',
        'code',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'status' => 'boolean',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
