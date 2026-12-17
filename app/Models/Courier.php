<?php

namespace App\Models;

use App\CourierLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    /** @use HasFactory<\Database\Factories\CourierFactory> */
    use HasFactory;

    /**
     * {@inheritDoc}
     * 
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'level'
    ];

    /**
     * {@inheritDoc}
     */
    protected function casts(): array
    {
        return [
            'level' => CourierLevel::class,
        ];
    }
}
