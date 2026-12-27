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

    // pemilihan ketua RT/RW atau kelas sering tanpa wakil
    public function label(): string
    {
        return $this->namaWakilKetua ? "{$this->namaKetua} dan {$this->namaWakilKetua}" : $this->namaKetua;
    }

    // relasi vote
    public function votes()
    {
        // satu candidate bisa memiliki banyak vote
        return $this->hasMany(Vote::class);
    }
}
