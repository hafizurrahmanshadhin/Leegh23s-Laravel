<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubCategory extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Relationship with Ads
    public function ads()
    {
        return $this->hasMany(Ad::class, 'subcategory_id');
    }

    protected $casts = [
        'id' => 'integer',
        'category_id' => 'integer',
    ];
}
