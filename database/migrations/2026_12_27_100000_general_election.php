<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Hanya menambah kolom dan melonggarkan aturan. Tidak ada data yang dihapus.
     */
    public function up(): void
    {
        Schema::table('elections', function (Blueprint $table) {
            $table->string('organization')->nullable();
            $table->string('name')->nullable();
            $table->string('identity_label')->default('Nomor Pemilih');
        });

        // isian .env versi sebelumnya dipindahkan ke halaman Pengaturan
        DB::table('elections')->update([
            'organization' => config('election.organization'),
            'name' => config('election.name'),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->string('namaWakilKetua')->nullable()->change();
        });

        Schema::table('voters', function (Blueprint $table) {
            // teks, supaya nol di depan tidak hilang
            $table->string('identity_number', 50)->nullable()->unique();
            $table->timestamp('token_created_at')->nullable()->index();
            $table->foreignId('token_created_by')->nullable()->constrained('users')->nullOnDelete();
        });

        foreach (['token-create', 'setting-update'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        Role::where('name', 'admin')->first()?->givePermissionTo(['token-create', 'setting-update']);
    }

    public function down(): void
    {
        Schema::table('voters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('token_created_by');
            $table->dropUnique(['identity_number']);
            $table->dropIndex(['token_created_at']);
        });
        Schema::table('voters', function (Blueprint $table) {
            $table->dropColumn(['identity_number', 'token_created_at']);
        });
        Schema::table('elections', function (Blueprint $table) {
            $table->dropColumn(['organization', 'name', 'identity_label']);
        });
        // email dan wakil dibiarkan boleh kosong, karena bisa jadi sudah ada baris yang kosong
        Permission::whereIn('name', ['token-create', 'setting-update'])->delete();
    }
};
