<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Voter extends Model
{
    use HasFactory;

    // tanpa huruf dan angka yang mirip satu sama lain: 0 O, 1 I L, 2 Z, 5 S, 8 B
    private const TOKEN_ALPHABET = 'ACDEFGHJKMNPQRTUVWXY34679';

    protected $fillable = [
        'user_id',
        'identity_number',
        'name',
    ];

    protected function casts(): array
    {
        return [
            'voted_at' => 'datetime',
            'token_created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tokenCreator()
    {
        return $this->belongsTo(User::class, 'token_created_by');
    }

    protected function identityNumber(): Attribute
    {
        return Attribute::set(fn (?string $value) => self::normalizeIdentity($value));
    }

    // "a11 001" dan "A11001" dianggap sama, supaya pemilih tidak gagal masuk karena spasi atau huruf kecil
    public static function normalizeIdentity(?string $value): ?string
    {
        return Str::upper(preg_replace('/\s+/u', '', (string) $value)) ?: null;
    }

    // Alasan nomor ditolak, atau null kalau boleh. Dipakai formulir, pengaturan, dan impor CSV.
    public static function identityError(string $number, string $label): ?string
    {
        if (preg_match('/^\d([.,]\d+)?E\+?\d+$/', $number)) {
            return 'Nomor ini sudah diubah oleh Excel. Atur format kolomnya menjadi Teks, lalu isi ulang.';
        }
        if (! preg_match('/^[A-Z0-9.\/-]{1,50}$/', $number)) {
            return 'Nomor hanya boleh berisi huruf, angka, titik, garis miring, dan tanda hubung.';
        }
        if ($label === Election::GENERIC_LABEL && preg_match('/^\d{16}$/', $number)) {
            return 'Nomor 16 angka ditolak karena menyerupai NIK atau nomor KK. Pakai nomor urut saja.';
        }

        return null;
    }

    // nomor urut berikutnya untuk pemilihan yang tidak punya nomor sendiri, misalnya RT/RW
    public static function nextSequence(): int
    {
        return self::pluck('identity_number')->filter(fn ($number) => preg_match('/^\d{1,6}$/', (string) $number))->max() + 1;
    }

    public static function randomToken(): string
    {
        return implode('', array_map(fn () => self::TOKEN_ALPHABET[random_int(0, strlen(self::TOKEN_ALPHABET) - 1)], range(1, 8)));
    }

    public static function normalizeToken(?string $value): string
    {
        return Str::upper(preg_replace('/[^a-z0-9]/i', '', (string) $value));
    }

    // belum memilih, sudah punya nomor, dan bukan panitia (panitia tetap masuk dengan email)
    public function scopeCanReceiveToken($query)
    {
        return $query->whereNull('voted_at')
            ->whereNotNull('identity_number')
            ->whereDoesntHave('user.roles', fn ($roles) => $roles->where('name', '!=', 'voter'));
    }
}
