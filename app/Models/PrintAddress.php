<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintAddress extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_name',
        'address',
        'recipient',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }
}
