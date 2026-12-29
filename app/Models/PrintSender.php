<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintSender extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_name',
        'address',
        'attention',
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
