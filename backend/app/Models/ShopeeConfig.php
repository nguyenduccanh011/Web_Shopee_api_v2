<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopeeConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'environment',
        'partner_id',
        'partner_key_encrypted',
        'redirect_url',
    ];
}

