<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Election extends Model
{
    public const GENERIC_LABEL = 'Nomor Pemilih';

    public const LABELS = ['NIM', 'NIS/NISN', self::GENERIC_LABEL];

    public $timestamps = false;

    protected $fillable = [
        'opened_at',
        'closed_at',
        'organization',
        'name',
        'identity_label',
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

    // tampil di kepala halaman dan judul tab
    public function title(): string
    {
        return $this->name ?: $this->organization ?: 'E-Voting';
    }

    public function isOpen(): bool
    {
        return $this->opened_at && ! $this->closed_at;
    }

    // label sudah tercetak di kartu; sebelum ada token masih boleh diganti, misalnya sesudah memperbarui versi lama
    public function labelLocked(): bool
    {
        return $this->opened_at && Voter::whereNotNull('token_created_at')->exists();
    }

    // data calon tidak boleh berubah sejak pemungutan suara dibuka
    public static function abortIfStarted(): void
    {
        abort_if(self::current()->opened_at, 403, 'Data calon sudah terkunci karena pemungutan suara sudah dibuka.');
    }
}
