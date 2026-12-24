<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchemePdfDraft extends Model
{
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'extracted_pages' => 'array',
            'page_numbers' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
