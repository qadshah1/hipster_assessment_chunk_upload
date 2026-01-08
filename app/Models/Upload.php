<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Upload extends Model
{
    protected $fillable = [
        'uuid',
        'original_filename',
        'mime_type',
        'total_chunks',
        'uploaded_chunks',
        'checksum',
        'status',
    ];

    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }
}
