<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use App\Traits\UploadAble;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubSubCategory extends Model
{
    use HasFactory, TracksSoftDeletion, UploadAble;

    protected $fillable = ['category_id', 'sub_category_id', 'name', 'slug', 'image', 'status'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subCategory()
    {
        return $this->belongsTo(SubCategory::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
