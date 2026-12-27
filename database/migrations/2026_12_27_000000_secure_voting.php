<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Pilihan lama kehilangan identitas pemilihnya dan tidak bisa dikembalikan. Cadangkan database dulu.
     */
    public function up(): void
    {
        // Suara mana yang sah adalah keputusan panitia, jadi migrasi berhenti sebelum mengubah apa pun.
        $ganda = DB::table('votes')->select('voter_id')->groupBy('voter_id')->havingRaw('count(*) > 1')->get()->count();
        if ($ganda > 0) {
            throw new RuntimeException("Ada {$ganda} pemilih dengan lebih dari satu suara. Tentukan dulu suara yang sah, lihat bagian Upgrading di README.");
        }

        Schema::create('elections', function (Blueprint $table) {
            $table->id();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->text('visi')->change();
            $table->text('misi')->change();
            $table->unsignedInteger('sort_order')->change();
        });

        Schema::table('voters', function (Blueprint $table) {
            $table->timestamp('voted_at')->nullable();
        });

        // Kunci acak dan tanpa waktu, supaya urutan suara tidak bisa dicocokkan dengan voters.voted_at.
        Schema::create('anonymous_votes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('candidate_id')->constrained()->restrictOnDelete();
        });

        // Pemilihan yang sudah punya suara dianggap masih dibuka, sama seperti perilaku lama.
        DB::table('elections')->insert(['opened_at' => DB::table('votes')->min('created_at')]);

        $votes = DB::table('votes')->get();
        foreach ($votes as $vote) {
            DB::table('voters')->where('id', $vote->voter_id)->update(['voted_at' => $vote->created_at ?? now()]);
        }
        foreach ($votes->shuffle() as $vote) {
            DB::table('anonymous_votes')->insert(['id' => (string) Str::uuid(), 'candidate_id' => $vote->candidate_id]);
        }

        Schema::drop('votes');
        Schema::rename('anonymous_votes', 'votes');
    }

    public function down(): void
    {
        throw new RuntimeException('Identitas pada suara sudah dihapus. Pulihkan dari cadangan database.');
    }
};
