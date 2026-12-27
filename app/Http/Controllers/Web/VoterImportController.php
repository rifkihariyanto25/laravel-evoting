<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Support\VoterCsv;
use Illuminate\Http\Request;

class VoterImportController extends Controller
{
    public function create()
    {
        return view('pages.app.voter.import', ['election' => Election::current(), 'csv' => null]);
    }

    // berkas diperiksa dulu; isinya ikut di halaman pratinjau dan diperiksa lagi sebelum disimpan, jadi tidak ada salinan di server
    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required_without:csv|file|mimes:csv,txt|max:2048',
            'csv' => 'nullable|string|max:3000000',
        ]);

        $csv = new VoterCsv($request->file('file')?->get() ?? $request->csv);

        if ($request->has('csv') && ! $csv->errors) {
            return redirect()->route('app.voter.index')->with('success', $csv->save() . ' pemilih disimpan.');
        }

        return view('pages.app.voter.import', ['election' => Election::current(), 'csv' => $csv]);
    }
}
