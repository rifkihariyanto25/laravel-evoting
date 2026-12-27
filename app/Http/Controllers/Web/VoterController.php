<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoterStoreRequest;
use App\Http\Requests\VoterUpdateRequest;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Models\Role;

class VoterController extends Controller implements HasMiddleware
{

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('voter-view'), only: ['index']),
            new Middleware(PermissionMiddleware::using('voter-create'), only: ['create', 'store']),
            new Middleware(PermissionMiddleware::using('voter-update'), only: ['edit', 'update']),
            new Middleware(PermissionMiddleware::using('voter-delete'), only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->string('cari')->trim()->value();
        $status = $request->string('status')->value();

        $voters = Voter::with('user')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('name', "%{$search}%")
                ->orWhereHas('user', fn ($query) => $query->whereLike('email', "%{$search}%"))))
            ->when($status === 'belum', fn ($query) => $query->whereNull('voted_at'))
            ->when($status === 'sudah', fn ($query) => $query->whereNotNull('voted_at'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('pages.app.voter.index', compact('voters', 'search', 'status'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('pages.app.voter.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(VoterStoreRequest $request)
    {
        try {
            // satu transaksi, supaya akun tidak tertinggal kalau ada langkah yang gagal
            DB::transaction(function () use ($request) {
                $user = User::create([
                    'email' => $request->email,
                    'password' => $request->password,
                ]);

                $user->assignRole(Role::findOrCreate('voter', 'web'));
                $user->voter()->create([
                    'name' => $request->name,
                ]);
            });

            return redirect()->route('app.voter.index')->with('success', 'Pemilih ditambahkan.');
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
        $voter = Voter::findOrFail($id);
        return view('pages.app.voter.edit', compact('voter'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(VoterUpdateRequest $request, string $id)
    {
        try {
            // cari voter mana yg mau diupdate
            $voter = Voter::findOrFail($id);
            // cari relasi user nya
            $voter->user->update([
                'email' => $request->email,
                'password' => $request->password ? bcrypt($request->password) : $voter->user->password,
            ]);

            // update untuk namanya
            $voter->update([
                'name' => $request->name
            ]);

            return redirect()->route('app.voter.index')->with('success', 'Perubahan pemilih disimpan.');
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
        try {
            // cari voter mana yg mau dihapus
            $voter = Voter::findOrFail($id);

            if ($voter->voted_at) {
                return back()->with('error', 'Pemilih yang sudah memilih tidak bisa dihapus.');
            }

            // akunnya ikut dihapus, kecuali juga dipakai panitia
            $voter->user->roles->contains(fn ($role) => $role->name !== 'voter') ? $voter->delete() : $voter->user->delete();

            return redirect()->route('app.voter.index')->with('success', 'Pemilih dihapus.');
        } catch (\Exception $e) {
            report($e);

            return back()->with('error', 'Data belum terhapus karena ada gangguan. Coba lagi.');
        }
    }
}
