<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TokenController extends Controller
{
    // shortcut: 100 hash kira-kira 6 detik per permintaan, pakai antrean kalau perlu ribuan sekaligus
    private const BATCH = 100;

    public function index()
    {
        return view('pages.app.token.index', [
            'election' => Election::current(),
            'batch' => self::BATCH,
            'waiting' => Voter::canReceiveToken()->whereNull('token_created_at')->count(),
            'ready' => Voter::whereNotNull('token_created_at')->count(),
            'unnumbered' => Voter::whereNull('identity_number')->whereNull('voted_at')->count(),
            'history' => Voter::with('tokenCreator')->whereNotNull('token_created_at')
                ->selectRaw('token_created_at, token_created_by, count(*) as total, sum(case when voted_at is null then 1 else 0 end) as unused')
                ->groupBy('token_created_at', 'token_created_by')
                ->orderByDesc('token_created_at')->limit(20)->get(),
        ]);
    }

    // bergantian, supaya dua admin yang menekan bersamaan tidak saling membatalkan kartu yang baru dicetak
    public function store(Request $request)
    {
        return Cache::lock('token', 60)->block(30, fn () => $this->issue($request));
    }

    // Satu-satunya tempat token terlihat: langsung di kartu, tidak pernah disimpan.
    private function issue(Request $request)
    {
        $request->validate(['voter_id' => 'nullable|integer', 'batch' => 'nullable|date']);

        if (Election::current()->closed_at) {
            return back()->with('error', 'Pemungutan suara sudah ditutup, jadi token tidak bisa dibuat lagi.');
        }

        $voters = Voter::canReceiveToken()
            ->when($request->voter_id, fn ($query, $id) => $query->whereKey($id))
            ->when($request->batch, fn ($query, $batch) => $query->where('token_created_at', $batch))
            ->when(! $request->voter_id && ! $request->batch, fn ($query) => $query->whereNull('token_created_at'))
            ->orderBy('identity_number')->limit(self::BATCH)->get();

        if ($voters->isEmpty()) {
            return back()->with('error', 'Tidak ada pemilih yang bisa dibuatkan token. Pemilih harus punya nomor, belum memilih, dan bukan panitia.');
        }

        $now = now()->startOfSecond();
        $cards = $voters->map(function (Voter $voter) {
            $voter->plainToken = Voter::randomToken();

            return [$voter, Hash::make($voter->plainToken, ['rounds' => 10])];
        });

        DB::transaction(function () use ($cards, $now) {
            foreach ($cards as [$voter, $hash]) {
                User::whereKey($voter->user_id)->toBase()->update(['password' => $hash, 'remember_token' => null]);
                Voter::whereKey($voter->id)->toBase()->update(['token_created_at' => $now, 'token_created_by' => Auth::id()]);
            }
        });

        return view('pages.app.token.cards', ['election' => Election::current(), 'voters' => $voters]);
    }
}
