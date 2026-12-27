<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Candidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'image',
        'namaKetua',
        'namaWakilKetua',
        'visi',
        'misi',
        'sort_order',
    ];

    // urutan di surat suara
    public function scopeBallot($query)
    {
        return $query->orderBy('sort_order');
    }

    // relasi vote
    public function votes()
    {
        // satu candidate bisa memiliki banyak vote
        return $this->hasMany(Vote::class);
    }
}
