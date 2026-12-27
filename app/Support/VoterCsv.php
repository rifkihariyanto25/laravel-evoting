<?php

namespace App\Support;

use App\Models\Election;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class VoterCsv
{
    public const MAX_ROWS = 5000;

    private const HEADERS = [
        // yang paling khusus didahulukan; "no" sengaja tidak diterima karena biasanya nomor baris tabel
        'number' => ['nim', 'nis/nisn', 'nisn', 'nis', 'nomor pemilih', 'nomor identitas', 'nomor'],
        'name' => ['nama', 'nama lengkap', 'nama pemilih'],
        'email' => ['email', 'e-mail'],
    ];

    /** @var array<int, string> nomor baris => alasan */
    public array $errors = [];

    /** @var array<int, array{number: string, name: string, voter_id: ?int}> */
    public array $rows = [];

    public function __construct(public string $text)
    {
        // Excel lama menyimpan CSV sebagai Windows-1252
        $this->text = preg_replace('/^\xEF\xBB\xBF/', '', mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252'));
        $this->parse();
    }

    private function parse(): void
    {
        $label = Election::current()->identity_label;
        $firstLine = strtok($this->text, "\r\n") ?: '';
        $counts = array_map(fn ($separator) => substr_count($firstLine, $separator), [';' => ';', ',' => ',', "\t" => "\t"]);
        $separator = array_search(max($counts), $counts);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $this->text);
        rewind($stream);

        $header = array_map(fn ($cell) => mb_strtolower(trim((string) $cell)), fgetcsv($stream, null, $separator, '"', '') ?: []);
        $column = [];
        foreach (self::HEADERS as $key => $names) {
            $found = array_values(array_intersect($names, $header));
            $column[$key] = $found ? array_search($found[0], $header, true) : null;
        }
        if ($column['name'] === null || ($column['number'] === null && $label !== Election::GENERIC_LABEL)) {
            $this->errors[1] = 'Baris pertama harus berisi judul kolom: nomor dan nama.';

            return;
        }

        $taken = Voter::whereNotNull('identity_number')->pluck('id', 'identity_number')->all();
        $old = Voter::join('users', 'users.id', '=', 'voters.user_id')->whereNotNull('users.email')
            ->get(['voters.id', 'voters.identity_number', 'users.email'])->keyBy(fn ($voter) => mb_strtolower($voter->email));
        $seen = [];
        $unnumbered = [];

        for ($line = 2; ($cells = fgetcsv($stream, null, $separator, '"', '')) !== false; $line++) {
            $cell = fn (string $key) => $column[$key] === null ? '' : trim((string) ($cells[$column[$key]] ?? ''));
            if (implode('', array_map(fn ($value) => trim((string) $value), $cells)) === '') {
                continue;
            }
            if (count($this->rows) + count($this->errors) >= self::MAX_ROWS) {
                $this->errors[$line] = 'Paling banyak ' . self::MAX_ROWS . ' pemilih per berkas. Bagi menjadi beberapa berkas.';
                break;
            }

            $number = Voter::normalizeIdentity($cell('number'));
            $name = $cell('name');
            $match = $old->get(mb_strtolower($cell('email')));

            $this->errors[$line] = match (true) {
                $name === '' => 'Nama belum diisi.',
                mb_strlen($name) > 255 => 'Nama terlalu panjang.',
                $number === null && $label !== Election::GENERIC_LABEL => "{$label} belum diisi.",
                $number === null => null,
                (bool) ($reason = Voter::identityError($number, $label)) => $reason,
                isset($seen[$number]) => "Nomor {$number} sama dengan baris {$seen[$number]}.",
                isset($taken[$number]) && $taken[$number] !== $match?->id => "Nomor {$number} sudah terdaftar.",
                $match && $match->identity_number && $match->identity_number !== $number => "Email ini milik pemilih yang sudah punya nomor {$match->identity_number}.",
                default => null,
            };
            if ($this->errors[$line] !== null) {
                continue;
            }
            unset($this->errors[$line]);

            // pemilih lama yang sudah bernomor sama tidak perlu diapa-apakan
            if ($match?->identity_number) {
                $number !== null && $seen[$number] = $line;

                continue;
            }

            $this->rows[$line] = ['number' => $number, 'name' => $name, 'voter_id' => $match?->id];
            $number === null ? $unnumbered[] = $line : $seen[$number] = $line;
        }
        fclose($stream);

        $next = max([Voter::nextSequence() - 1, 0, ...array_map('intval', array_filter(array_map('strval', array_keys($seen)), fn ($number) => preg_match('/^\d{1,6}$/', $number)))]) + 1;
        foreach ($unnumbered as $line) {
            $this->rows[$line]['number'] = str_pad($next++, 3, '0', STR_PAD_LEFT);
        }

        if (! $this->errors && ! $this->rows) {
            $this->errors[1] = 'Tidak ada pemilih baru di berkas ini.';
        }
    }

    // semua atau tidak sama sekali
    public function save(): int
    {
        DB::transaction(function () {
            $role = Role::findOrCreate('voter', 'web')->id;
            $now = now();
            $links = [];

            foreach ($this->rows as $row) {
                if ($row['voter_id']) {
                    Voter::whereKey($row['voter_id'])->update(['identity_number' => $row['number']]);

                    continue;
                }
                // tanda seru bukan hash, jadi akun ini belum bisa dipakai masuk sampai tokennya dibuat
                $user = User::toBase()->insertGetId(['password' => '!', 'created_at' => $now, 'updated_at' => $now]);
                Voter::toBase()->insert(['user_id' => $user, 'identity_number' => $row['number'], 'name' => $row['name'], 'created_at' => $now, 'updated_at' => $now]);
                $links[] = ['role_id' => $role, 'model_type' => User::class, 'model_id' => $user];
            }

            foreach (array_chunk($links, 500) as $chunk) {
                DB::table(config('permission.table_names.model_has_roles'))->insert($chunk);
            }
        });

        return count($this->rows);
    }
}
