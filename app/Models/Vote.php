<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

// Sengaja tidak menyimpan pemilih maupun waktu, supaya pilihan tetap rahasia.
class Vote extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'candidate_id',
    ];

    protected static function booted(): void
    {
        // uuid v4: uuid bawaan HasUuids berurutan waktu
        static::creating(fn (Vote $vote) => $vote->id = (string) Str::uuid());
    }

    // relasi ke tabel candidate
    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }
}
