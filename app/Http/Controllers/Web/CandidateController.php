<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CandidateStoreRequest;
use App\Http\Requests\CandidateUpdateRequest;
use App\Models\Candidate;
use App\Models\Election;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware as ControllersMiddleware;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Middleware\PermissionMiddleware;

class CandidateController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new ControllersMiddleware(PermissionMiddleware::using('candidate-view'), only: ['index']),
            new ControllersMiddleware(PermissionMiddleware::using('candidate-create'), only: ['create', 'store']),
            new ControllersMiddleware(PermissionMiddleware::using('candidate-update'), only: ['edit', 'update']),
            new ControllersMiddleware(PermissionMiddleware::using('candidate-delete'), only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $candidates = Candidate::ballot()->get();
        $election = Election::current();

        return view('pages.app.candidate.index', compact('candidates', 'election'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        Election::abortIfStarted();

        return view('pages.app.candidate.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CandidateStoreRequest $request)
    {
        Election::abortIfStarted();

        try {
            Candidate::create([
                'name' => $request->namaKetua . ' dan ' . $request->namaWakilKetua,
                'image' => $request->file('image')->store('candidates', 'public'),
                'namaKetua' => $request->namaKetua,
                'namaWakilKetua' => $request->namaWakilKetua,
                'visi' => $request->visi,
                'misi' => $request->misi,
                'sort_order' => $request->sort_order,
            ]);

            return redirect()->route('app.candidate.index')->with('success', 'Pasangan calon ditambahkan.');
        } catch (\Exception $e) {
            report($e);

            return back()->withInput($request->except('password'))->with('error', 'Data belum tersimpan karena ada gangguan. Coba lagi.');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        Election::abortIfStarted();

        $candidate = Candidate::findOrFail($id);

        return view('pages.app.candidate.edit', compact('candidate'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CandidateUpdateRequest $request, string $id)
    {
        Election::abortIfStarted();

        try {
            $candidate = Candidate::findOrFail($id);
            $old = $candidate->image;
            $candidate->update([
                'image' => $request->file('image') ? $request->file('image')->store('candidates', 'public') : $candidate->image,
                'namaKetua' => $request->namaKetua,
                'namaWakilKetua' => $request->namaWakilKetua,
                'visi' => $request->visi,
                'misi' => $request->misi,
                'sort_order' => $request->sort_order,
            ]);

            if ($candidate->image !== $old) {
                Storage::disk('public')->delete($old);
            }

            return redirect()->route('app.candidate.index')->with('success', 'Perubahan pasangan calon disimpan.');
        } catch (\Exception $e) {
            report($e);

            return back()->withInput($request->except('password'))->with('error', 'Data belum tersimpan karena ada gangguan. Coba lagi.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Election::abortIfStarted();

        try {
            $candidate = Candidate::findOrFail($id);
            $candidate->delete();
            Storage::disk('public')->delete($candidate->image);

            Candidate::where('sort_order', '>', $candidate->sort_order)->decrement('sort_order');

            return redirect()->route('app.candidate.index')->with('success', 'Pasangan calon dihapus.');
        } catch (\Exception $e) {
            report($e);

            return back()->with('error', 'Data belum terhapus karena ada gangguan. Coba lagi.');
        }
    }
}
