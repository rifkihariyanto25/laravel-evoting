<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Election;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GeneralElectionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function asAdmin(): static
    {
        return $this->actingAs(User::firstWhere('email', 'admin@app.com'));
    }

    private function voter(?string $number, string $name = 'Pemilih', ?string $email = null): Voter
    {
        $user = User::create(['email' => $email, 'password' => 'sandi-lama']);
        $user->assignRole('voter');

        return $user->voter()->create(['identity_number' => $number, 'name' => $name]);
    }

    /** @return array<string, string> nomor => token seperti tercetak di kartu */
    private function cards(array $data = []): array
    {
        $html = $this->asAdmin()->post('/app/token', $data)->assertOk()->getContent();
        preg_match_all('#<dd>([^<]+)</dd></div>\s*<div><dt>Token</dt><dd>([A-Z0-9]{4}-[A-Z0-9]{4})</dd>#', $html, $match);

        return array_combine($match[1], $match[2]);
    }

    private function upload(string $csv)
    {
        return $this->asAdmin()->post('/app/voter/import', ['file' => UploadedFile::fake()->createWithContent('pemilih.csv', $csv)]);
    }

    private function loginAs(string $number, string $token)
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->post('/login', ['identity_number' => $number, 'token' => $token]);
    }

    public function test_a_voter_logs_in_with_number_and_token_and_only_the_hash_is_stored(): void
    {
        $voter = $this->voter('0012');
        $token = $this->cards()['0012'];

        $hash = $voter->user->fresh()->password;
        $this->assertStringNotContainsString(str_replace('-', '', $token), $hash);
        $this->assertTrue(Hash::check(str_replace('-', '', $token), $hash));
        $this->assertNotNull($voter->fresh()->tokenCreator);

        $this->loginAs('0012', 'AAAA-AAAA')->assertSessionHasErrors('identity_number');
        $this->loginAs('12', $token)->assertSessionHasErrors('identity_number');
        $this->assertGuest();
        $this->loginAs(' 0012 ', strtolower(str_replace('-', ' ', $token)))->assertRedirect('/app/vote');
        $this->assertAuthenticatedAs($voter->user);
    }

    public function test_a_new_token_replaces_the_old_one_and_ends_its_session(): void
    {
        $voter = $this->voter('1');
        $old = $this->cards()['1'];

        $this->loginAs('1', $old)->assertRedirect('/app/vote');
        $this->get('/app/vote')->assertOk();
        $new = Voter::randomToken();
        $voter->user->fresh()->update(['password' => $new]);
        $this->app['auth']->forgetGuards();
        $this->get('/app/vote')->assertRedirect('/login');

        $this->assertNotSame($old, $this->cards(['voter_id' => $voter->id])['1']);
        $this->loginAs('1', $old)->assertSessionHasErrors('identity_number');
    }

    public function test_tokens_skip_people_who_voted_have_no_number_or_are_committee(): void
    {
        $this->voter('1')->forceFill(['voted_at' => now()])->save();
        $this->voter(null);
        $admin = User::firstWhere('email', 'admin@app.com');
        $admin->voter()->create(['identity_number' => '3', 'name' => 'Panitia']);
        $this->voter('4');

        $this->assertSame(['4'], array_map('strval', array_keys($this->cards())));
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
        $this->assertSame([], $this->cardsOrNone(['voter_id' => $admin->voter->id]));

        Election::current()->update(['opened_at' => now(), 'closed_at' => now()]);
        $this->asAdmin()->post('/app/token', ['voter_id' => Voter::firstWhere('identity_number', '4')->id])->assertSessionHas('error');
    }

    private function cardsOrNone(array $data): array
    {
        return $this->asAdmin()->post('/app/token', $data)->assertRedirect()->assertSessionHas('error') ? [] : ['ada'];
    }

    public function test_the_two_login_doors_do_not_mix_and_guessing_is_limited(): void
    {
        $this->voter('7', email: 'lama@contoh.test');
        $this->post('/login/panitia', ['email' => 'lama@contoh.test', 'password' => 'sandi-lama'])->assertSessionHasErrors('email');
        $this->loginAs('7', 'sandi-lama')->assertSessionHasErrors('identity_number');
        $this->assertGuest();

        // berganti IP tidak menolong penebak
        for ($i = 1; $i <= 21; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])->post('/login', ['identity_number' => '9', 'token' => 'AAAAAAAA']);
        }
        $response->assertSessionHasErrors(['identity_number' => 'Terlalu banyak percobaan. Tunggu 15 menit, lalu coba lagi.']);
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/login', ['identity_number' => '8', 'token' => 'AAAAAAAA']);
        }
        $response->assertSessionHasErrors(['identity_number' => 'Terlalu banyak percobaan. Tunggu satu menit, lalu coba lagi.']);
    }

    public function test_csv_is_previewed_first_then_saved_as_a_whole(): void
    {
        Election::current()->update(['identity_label' => 'NIM']);
        $old = $this->voter(null, 'Budi', 'budi@contoh.test');
        $csv = "\xEF\xBB\xBFNo;NIM;Nama;Email\r\n1;0012;\"Ani; S.\";\r\n2;a 13;Budi;BUDI@contoh.test\r\n;;;\r\n";

        $this->upload($csv)->assertOk()->assertSee('1 pemilih baru')->assertSee('Ani; S.');
        $this->assertSame(1, Voter::count());

        $this->asAdmin()->post('/app/voter/import', ['csv' => $csv])->assertSessionHas('success', '2 pemilih disimpan.');
        $this->assertSame('0012', Voter::firstWhere('name', 'Ani; S.')->identity_number);
        $this->assertTrue(Voter::firstWhere('name', 'Ani; S.')->user->hasRole('voter'));
        $this->assertSame('A13', $old->fresh()->identity_number);
        $this->loginAs('0012', '!')->assertSessionHasErrors('identity_number');
    }

    public function test_one_bad_row_stops_the_whole_csv(): void
    {
        Election::current()->update(['identity_label' => 'NIM']);
        $this->voter('5');
        $csv = "nim,nama\n1,Ani\n1,Budi\n5,Citra\n,Dedi\n6,\n1.23E+11,Eka\n";

        $this->upload($csv)->assertOk()->assertSee('Belum ada yang disimpan')->assertSee('sama dengan baris 2')
            ->assertSee('Nomor 5 sudah terdaftar')->assertSee('NIM belum diisi')->assertSee('Nama belum diisi')->assertSee('diubah oleh Excel');
        $this->asAdmin()->post('/app/voter/import', ['csv' => $csv])->assertOk()->assertSee('Belum ada yang disimpan');
        $this->assertSame(1, Voter::count());
        $this->upload("a,b\n1,2\n")->assertSee('judul kolom');
    }

    public function test_neighbourhood_elections_get_sequence_numbers_and_refuse_nik(): void
    {
        $this->asAdmin()->post('/app/voter', ['name' => 'Ani'])->assertSessionHas('success');
        $this->post('/app/voter/import', ['csv' => "nomor;nama\n;Budi\n010;Citra\n;Dedi"])->assertSessionHas('success');
        $this->assertSame(['001', '010', '011', '012'], Voter::orderBy('identity_number')->pluck('identity_number')->all());

        $this->post('/app/voter', ['name' => 'Eka', 'identity_number' => '3201010101010001'])->assertSessionHasErrors('identity_number');
        $this->upload("nomor;nama\n3201010101010001;Eka\n")->assertSee('menyerupai NIK');
        $this->post('/app/voter', ['name' => 'Eka', 'identity_number' => '010'])->assertSessionHasErrors('identity_number');

        Election::current()->update(['identity_label' => 'NIM']);
        $this->post('/app/voter', ['name' => 'Eka', 'identity_number' => '3201010101010001'])->assertSessionHas('success');
        $data = ['organization' => 'A', 'name' => 'B', 'identity_label' => 'Nomor Pemilih'];
        $this->put('/app/setting', $data)->assertSessionHasErrors('identity_label');
    }

    public function test_the_identity_label_locks_once_voting_opens(): void
    {
        $this->asAdmin()->put('/app/setting', ['organization' => 'Kampus', 'name' => 'Pemilihan', 'identity_label' => 'NIM'])->assertSessionHas('success');
        Election::current()->update(['opened_at' => now()]);
        $this->voter('9')->forceFill(['token_created_at' => now()])->save();
        $this->put('/app/setting', ['organization' => 'Kampus B', 'name' => 'Pemilihan', 'identity_label' => 'NIS/NISN'])->assertSessionHas('success');

        $this->assertSame(['Kampus B', 'NIM'], [Election::current()->organization, Election::current()->identity_label]);
        $this->put('/app/setting', ['organization' => 'X', 'name' => 'Y'])->assertSessionHas('success');
        $this->actingAs($this->voter('1')->user)->put('/app/setting', ['organization' => 'Z', 'name' => 'Y'])->assertForbidden();
        $this->get('/app/token')->assertForbidden();
        $this->get('/app/password')->assertForbidden();
    }

    public function test_the_committee_can_change_its_own_password(): void
    {
        $this->asAdmin()->put('/app/password', ['current_password' => 'salah', 'password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1'])->assertSessionHasErrors('current_password');
        $this->put('/app/password', ['current_password' => 'password', 'password' => 'sandi-baru-1', 'password_confirmation' => 'beda'])->assertSessionHasErrors('password');
        $this->put('/app/password', ['current_password' => 'password', 'password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1'])->assertSessionHas('success');
        $this->assertTrue(Hash::check('sandi-baru-1', User::firstWhere('email', 'admin@app.com')->password));
        $this->get('/app/dashboard')->assertOk();
    }

    public function test_every_page_renders_for_a_candidate_without_a_deputy(): void
    {
        Candidate::create(['name' => 'Sari', 'image' => 'x.jpg', 'namaKetua' => 'Sari', 'visi' => 'V', 'misi' => 'M', 'sort_order' => 1]);
        $voter = $this->voter('1');
        $this->voter(null);
        $this->cards();

        foreach (['dashboard', 'candidate', 'candidate/create', 'voter', 'voter?status=token', 'voter/create', "voter/{$voter->id}/edit", 'voter/import', 'token', 'setting', 'password', 'user', 'role?peran=baru'] as $page) {
            $this->asAdmin()->get("/app/$page")->assertOk()->assertDontSee('Sari dan');
        }
        $this->actingAs($voter->user->fresh());
        $this->get('/app/vote')->assertOk()->assertSee('Sari')->assertDontSee('Wakil:');
        Election::current()->update(['opened_at' => now()]);
        $this->get('/app/vote')->assertOk()->assertSee('Coblos Nomor 1, Sari"', false)->assertDontSee('Wakil:');
        Election::current()->update(['closed_at' => now()]);
        $this->get('/app/vote')->assertOk()->assertSee('Hasil pemilihan')->assertDontSee('Sari dan');
    }
}
