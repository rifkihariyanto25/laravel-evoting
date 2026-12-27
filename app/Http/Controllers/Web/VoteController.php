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
    public function index()
    {
        $election = Election::current();
        $voter = Auth::user()->voter;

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

        $error = DB::transaction(function () use ($request) {
            // kunci baris pemilihan, supaya suara tidak masuk bersamaan dengan penutupan
            if (! Election::sharedLock()->firstOrFail()->isOpen()) {
                return 'Suara tidak masuk karena pemungutan suara sedang tidak dibuka.';
            }

            // satu perintah update: dua kiriman bersamaan hanya satu yang berhasil
            if (! Voter::where('user_id', Auth::id())->whereNull('voted_at')->update(['voted_at' => now()])) {
                return 'Suara tidak masuk karena akun ini sudah memilih atau bukan pemilih.';
            }

            Vote::create(['candidate_id' => $request->candidate_id]);

            return null;
        });

        return redirect()->route('app.vote')->with($error ? ['error' => $error] : []);
    }
}
