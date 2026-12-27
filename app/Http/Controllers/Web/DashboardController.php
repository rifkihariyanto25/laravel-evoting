<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\Voter;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        if (! Auth::user()->isCommittee()) {
            return redirect()->route('app.vote');
        }

        $election = Election::current();

        return view('pages.app.dashboard', [
            'election' => $election,
            'total' => Voter::count(),
            'voted' => Voter::whereNotNull('voted_at')->count(),
            'tokenless' => Voter::whereNull('voted_at')->whereNull('token_created_at')->count(),
            'pending' => Voter::whereNull('voted_at')->orderBy('name')->limit(5)->get(),
            // perolehan baru dihitung setelah ditutup, panitia pun tidak melihatnya lebih awal
            'candidates' => $election->closed_at ? Candidate::ballot()->withCount('votes')->get() : Candidate::ballot()->get(),
        ]);
    }

    public function open()
    {
        if (! Candidate::exists() || ! Voter::exists()) {
            return back()->with('error', 'Tambahkan calon dan pemilih dulu.');
        }

        Election::whereNull('opened_at')->update(['opened_at' => now()]);

        return redirect()->route('app.dashboard')->with('success', 'Pemungutan suara sudah dibuka.');
    }

    public function close()
    {
        Election::whereNotNull('opened_at')->whereNull('closed_at')->update(['closed_at' => now()]);

        return redirect()->route('app.dashboard')->with('success', 'Pemungutan suara sudah ditutup.');
    }
}
