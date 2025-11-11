<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'unique_key',
        'title',
        'description',
        'style',
        'main_color',
        'size',
        'color_name',
        'price',
    ];
}
