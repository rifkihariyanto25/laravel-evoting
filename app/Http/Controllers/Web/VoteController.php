<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\Vote;
use App\Models\Voter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VoteController extends Controller
{
    public function index(Request $request)
    {
        $election = Election::current();
        $voter = Auth::user()->voter;

        // dipakai halaman untuk memastikan nasib kiriman yang jawabannya tidak sampai
        if ($request->expectsJson()) {
            return response()->json(['voted' => (bool) $voter?->voted_at]);
        }

        return view('pages.app.vote', [
            'election' => $election,
            'voter' => $voter,
            'candidates' => $election->closed_at ? Candidate::ballot()->withCount('votes')->get() : Candidate::ballot()->get(),
            'total' => Voter::count(),
            'voted' => Voter::whereNotNull('voted_at')->count(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['candidate_id' => 'required|exists:candidates,id']);

        [$status, $error] = DB::transaction(function () use ($request) {
            // kunci baris pemilihan, supaya suara tidak masuk bersamaan dengan penutupan
            if (! Election::sharedLock()->firstOrFail()->isOpen()) {
                return [423, 'Suara tidak masuk karena pemungutan suara sedang tidak dibuka.'];
            }

            // satu perintah update: dua kiriman bersamaan hanya satu yang berhasil
            if (! Voter::where('user_id', Auth::id())->whereNull('voted_at')->update(['voted_at' => now()])) {
                return Auth::user()->voter
                    ? [409, 'Akun ini sudah memilih. Kiriman kedua tidak dihitung.']
                    : [403, 'Suara tidak masuk karena akun ini bukan pemilih.'];
            }

            Vote::create(['candidate_id' => $request->candidate_id]);

            return [201, null];
        });

        if ($request->expectsJson()) {
            // halaman selesai menjelaskan kenapa kiriman ini tidak dihitung
            if ($status === 409) {
                $request->session()->flash('error', $error);
            }

            return response()->json(['voted' => $status === 201 || $status === 409, 'message' => $error], $status);
        }

        return redirect()->route('app.vote')->with($error ? ['error' => $error] : []);
    }
}
