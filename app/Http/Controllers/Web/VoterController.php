<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoterStoreRequest;
use App\Http\Requests\VoterUpdateRequest;
use App\Models\Election;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
                ->orWhereLike('identity_number', "%{$search}%")
                ->orWhereHas('user', fn ($query) => $query->whereLike('email', "%{$search}%"))))
            ->when($status === 'belum', fn ($query) => $query->whereNull('voted_at'))
            ->when($status === 'token', fn ($query) => $query->whereNull('voted_at')->whereNull('token_created_at'))
            ->when($status === 'sudah', fn ($query) => $query->whereNotNull('voted_at'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $label = Election::current()->identity_label;

        return view('pages.app.voter.index', compact('voters', 'search', 'status', 'label'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('pages.app.voter.create', ['label' => Election::current()->identity_label]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(VoterStoreRequest $request)
    {
        try {
            // satu transaksi, supaya akun tidak tertinggal kalau ada langkah yang gagal
            DB::transaction(function () use ($request) {
                // sandi acak yang tidak diketahui siapa pun, diganti begitu tokennya dibuat
                $user = User::create(['password' => Str::random(40)]);

                $user->assignRole(Role::findOrCreate('voter', 'web'));
                $user->voter()->create([
                    'identity_number' => $request->identity_number ?? str_pad(Voter::nextSequence(), 3, '0', STR_PAD_LEFT),
                    'name' => $request->name,
                ]);
            });

            return redirect()->route('app.voter.index')->with('success', 'Pemilih ditambahkan.');
        } catch (\Exception $e) {
            report($e);

            return back()->withInput()->with('error', 'Data belum tersimpan karena ada gangguan. Coba lagi.');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $voter = Voter::findOrFail($id);
        $label = Election::current()->identity_label;

        return view('pages.app.voter.edit', compact('voter', 'label'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(VoterUpdateRequest $request, string $id)
    {
        try {
            Voter::findOrFail($id)->update($request->only('identity_number', 'name'));

            return redirect()->route('app.voter.index')->with('success', 'Perubahan pemilih disimpan.');
        } catch (\Exception $e) {
            report($e);

            return back()->withInput()->with('error', 'Data belum tersimpan karena ada gangguan. Coba lagi.');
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
