<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Election;
use App\Models\User;
use App\Models\Vote;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VotingTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): User
    {
        return User::firstWhere('email', 'admin@app.com');
    }

    private function voter(int $i = 1): User
    {
        $user = User::create(['email' => "pemilih$i@contoh.test", 'password' => 'password']);
        $user->assignRole('voter');
        $user->voter()->create(['name' => "Pemilih $i"]);

        return $user;
    }

    private function candidate(int $i = 1): Candidate
    {
        return Candidate::create(['name' => "P$i", 'image' => 'x.jpg', 'namaKetua' => "Ketua $i", 'namaWakilKetua' => "Wakil $i", 'visi' => 'Visi', 'misi' => 'Misi', 'sort_order' => $i]);
    }

    private function open(): void
    {
        Election::current()->update(['opened_at' => now()]);
    }

    public function test_a_voter_can_vote_only_once(): void
    {
        $candidate = $this->candidate();
        $user = $this->voter();
        $this->open();

        $this->actingAs($user)->post('/app/vote', ['candidate_id' => $candidate->id]);
        $this->actingAs($user)->post('/app/vote', ['candidate_id' => $candidate->id])->assertSessionHas('error');

        $this->assertSame(1, Vote::count());
        $this->actingAs($user)->get('/app/vote')->assertOk()->assertSee('Suara Anda sudah masuk')->assertDontSee('Ketua 1');
    }

    public function test_votes_are_refused_unless_the_election_is_open(): void
    {
        $candidate = $this->candidate();
        $user = $this->voter();

        $this->actingAs($user)->post('/app/vote', ['candidate_id' => $candidate->id])->assertSessionHas('error');
        Election::current()->update(['opened_at' => now(), 'closed_at' => now()]);
        $this->actingAs($user)->post('/app/vote', ['candidate_id' => $candidate->id])->assertSessionHas('error');

        $this->assertSame(0, Vote::count());
        $this->assertNull($user->voter->fresh()->voted_at);
    }

    public function test_opening_a_link_or_a_non_voter_never_votes(): void
    {
        $candidate = $this->candidate();
        $this->open();

        $this->actingAs($this->voter())->get("/app/vote/{$candidate->id}")->assertNotFound();
        $this->actingAs($this->admin())->post('/app/vote', ['candidate_id' => $candidate->id])->assertSessionHas('error');

        $this->assertSame(0, Vote::count());
    }

    public function test_a_stored_vote_reveals_neither_voter_nor_time(): void
    {
        $this->assertEqualsCanonicalizing(['id', 'candidate_id'], Schema::getColumnListing('votes'));
    }

    public function test_results_stay_hidden_from_everyone_until_closed(): void
    {
        $candidate = $this->candidate();
        $voter = $this->voter();
        $this->open();
        $this->actingAs($voter)->post('/app/vote', ['candidate_id' => $candidate->id]);

        $this->actingAs($this->admin())->get('/app/dashboard')->assertOk()->assertSee('Hasil terkunci sampai ditutup')->assertDontSee('Hasil pemilihan');
        $this->actingAs($this->admin())->post('/app/election/close');
        $this->actingAs($this->admin())->get('/app/dashboard')->assertOk()->assertSee('Hasil pemilihan')->assertSee('Suara terbanyak');
        $this->actingAs($voter)->get('/app/vote')->assertOk()->assertSee('Hasil pemilihan');
    }

    public function test_only_the_committee_can_open_or_close(): void
    {
        $this->candidate();
        $user = $this->voter();

        $this->actingAs($user)->post('/app/election/open')->assertForbidden();
        $this->actingAs($this->admin())->post('/app/election/open');
        $this->assertTrue(Election::current()->isOpen());
        $this->actingAs($user)->post('/app/election/close')->assertForbidden();
        $this->actingAs($user)->get('/app/dashboard')->assertRedirect('/app/vote');
    }

    public function test_an_election_without_candidates_or_voters_cannot_open(): void
    {
        $this->actingAs($this->admin())->post('/app/election/open')->assertSessionHas('error');
        $this->assertNull(Election::current()->opened_at);
    }

    public function test_candidates_can_change_only_before_opening(): void
    {
        Storage::fake('public');
        $data = ['sort_order' => 1, 'namaKetua' => 'A', 'namaWakilKetua' => 'B', 'visi' => str_repeat('v', 400), 'misi' => str_repeat('m', 1500)];
        // berkas PNG 1x1, supaya tes tidak butuh ekstensi GD
        $photo = UploadedFile::fake()->createWithContent('f.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        $this->actingAs($this->admin())->post('/app/candidate', $data + ['image' => $photo])->assertSessionHas('success');
        $candidate = Candidate::sole();
        $this->put("/app/candidate/{$candidate->id}", ['namaKetua' => 'C'] + $data)->assertSessionHas('success');
        $this->assertSame('C', $candidate->fresh()->namaKetua);

        $this->open();
        $this->put("/app/candidate/{$candidate->id}", $data)->assertForbidden();
        $this->delete("/app/candidate/{$candidate->id}")->assertForbidden();
        $this->post('/app/candidate', ['sort_order' => 2] + $data + ['image' => $photo])->assertForbidden();
    }

    public function test_the_committee_can_add_edit_and_delete_voters(): void
    {
        $this->actingAs($this->admin());
        $this->post('/app/voter', ['name' => 'Ani', 'email' => 'ani@contoh.test', 'password' => 'rahasia123'])->assertSessionHas('success');
        $voter = Voter::sole();

        $this->put("/app/voter/{$voter->id}", ['name' => 'Ani B', 'email' => 'ani@contoh.test'])->assertSessionHasNoErrors();
        $this->assertSame('Ani B', $voter->fresh()->name);

        $voter->forceFill(['voted_at' => now()])->save();
        $this->delete("/app/voter/{$voter->id}")->assertSessionHas('error');
        $this->delete("/app/user/{$voter->user_id}")->assertSessionHas('error');
        $this->assertModelExists($voter);

        $voter->forceFill(['voted_at' => null])->save();
        $this->delete("/app/voter/{$voter->id}")->assertSessionHas('success');
        $this->assertNull(User::firstWhere('email', 'ani@contoh.test'));
    }

    public function test_built_in_roles_are_protected_and_custom_roles_limit_access(): void
    {
        $this->actingAs($this->admin());
        $this->delete('/app/role/' . $this->admin()->roles->first()->id)->assertSessionHas('error');
        $this->post('/app/role', ['name' => 'panitia', 'permission' => ['voter-view']])->assertSessionHas('success');
        $this->post('/app/user', ['email' => 'p@contoh.test', 'password' => 'rahasia123', 'role' => 'panitia'])->assertSessionHas('success');

        $this->actingAs(User::firstWhere('email', 'p@contoh.test'));
        $this->get('/app/voter')->assertOk();
        $this->get('/app/voter/create')->assertForbidden();
        $this->get('/app/candidate')->assertForbidden();
        $this->post('/app/election/open')->assertForbidden();
    }

    public function test_login_is_limited_per_email_and_logout_ends_the_session(): void
    {
        $this->voter();
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/login', ['email' => 'pemilih1@contoh.test', 'password' => 'salah']);
        }
        $response->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan. Tunggu satu menit, lalu coba lagi.']);

        $this->post('/login', ['email' => 'admin@app.com', 'password' => 'password'])->assertRedirect('/app/dashboard');
        $this->post('/logout');
        $this->assertGuest();
    }

    public function test_the_election_and_organization_names_come_from_config(): void
    {
        config(['election.organization' => 'Organisasi Uji', 'election.name' => 'Pemilihan Uji']);
        $this->get('/login')->assertOk()->assertSee('Organisasi Uji')->assertSee('| Pemilihan Uji</title>', false);

        config(['election.organization' => null, 'election.name' => null]);
        $this->get('/login')->assertOk()->assertSee('| E-Voting</title>', false);
    }

    public function test_every_candidate_is_drawn_the_same_way_in_large_results(): void
    {
        $winner = $this->candidate(1);
        $other = $this->candidate(2);
        Election::current()->update(['opened_at' => now(), 'closed_at' => now()]);
        for ($i = 0; $i < 63; $i++) {
            Vote::create(['candidate_id' => $i < 53 ? $winner->id : $other->id]);
        }

        $html = $this->actingAs($this->voter())->get('/app/vote')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'class="meter"'));
        $this->assertStringNotContainsString('class="turus"', $html);
    }

    public function test_the_server_answers_whether_a_vote_was_recorded(): void
    {
        $candidate = $this->candidate();
        $user = $this->voter();
        $data = ['candidate_id' => $candidate->id];
        $this->actingAs($user)->postJson('/app/vote', $data)->assertStatus(423)->assertJson(['voted' => false]);
        $this->open();

        $this->getJson('/app/vote')->assertOk()->assertExactJson(['voted' => false]);
        $this->postJson('/app/vote', ['candidate_id' => 999])->assertStatus(422);
        $this->postJson('/app/vote', $data)->assertCreated()->assertJson(['voted' => true]);
        $this->postJson('/app/vote', $data)->assertStatus(409)->assertJson(['voted' => true]);
        $this->actingAs($user->fresh())->getJson('/app/vote')->assertExactJson(['voted' => true]);
        $this->actingAs($this->admin())->postJson('/app/vote', $data)->assertForbidden()->assertJson(['voted' => false]);

        $this->assertSame(1, Vote::count());
    }
}
