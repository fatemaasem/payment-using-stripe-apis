<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;
    //
    protected $fillable = ['name', 'description', 'price'];

    // علاقة المنتج مع عناصر السلة
    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    // علاقة المنتج مع عناصر الطلب
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
