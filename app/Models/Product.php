<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'original_price',
        'discounted_price',
        'discount_percentage',
        'image_url',
        'category',
        'stock_quantity',
    ];

    protected function casts(): array
    {
        return [
            'original_price'     => 'decimal:2',
            'discounted_price'   => 'decimal:2',
            'stock_quantity'     => 'integer',
            'discount_percentage'=> 'integer',
        ];
    }

    protected function formattedOriginalPrice(): Attribute
    {
        return Attribute::get(fn () => '₹' . number_format($this->original_price, 2));
    }

    protected function formattedDiscountedPrice(): Attribute
    {
        return Attribute::get(fn () => '₹' . number_format($this->discounted_price, 2));
    }

    public function carts()
    {
        return $this->hasMany(Cart::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
