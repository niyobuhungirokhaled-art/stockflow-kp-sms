<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaasCredential extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'url',
        'username',
        'password',
        'description',
    ];

    protected $casts = [
        'password' => 'encrypted',
    ];
}
