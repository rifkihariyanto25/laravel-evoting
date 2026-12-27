<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Election extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'opened_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    // hanya ada satu pemilihan, barisnya dibuat oleh migrasi
    public static function current(): self
    {
        return self::firstOrFail();
    }

    public function isOpen(): bool
    {
        return $this->opened_at && ! $this->closed_at;
    }

    // data calon tidak boleh berubah sejak pemungutan suara dibuka
    public static function abortIfStarted(): void
    {
        abort_if(self::current()->opened_at, 403, 'Data pasangan calon sudah terkunci karena pemungutan suara sudah dibuka.');
    }
}
