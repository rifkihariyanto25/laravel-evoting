<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Models\Role;

class UserController extends Controller implements HasMiddleware
{

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('user-view'), only: ['index']),
            new Middleware(PermissionMiddleware::using('user-create'), only: ['create', 'store']),
            new Middleware(PermissionMiddleware::using('user-update'), only: ['edit', 'update']),
            new Middleware(PermissionMiddleware::using('user-delete'), only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return RoleController::accessPage();
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $roles = Role::all();

        return view('pages.app.user.create', compact('roles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserStoreRequest $request)
    {
        try {
            $user = User::create([
                'email' => $request->email,
                'password' => bcrypt($request->password),
            ]);

            $user->assignRole($request->role);

            return redirect()->route('app.user.index')->with('success', 'Pengguna ditambahkan.');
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
        $user = User::findOrFail($id);

        $roles = Role::all();

        return view('pages.app.user.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserUpdateRequest $request, string $id)
    {
        try {
            $user = User::findOrFail($id);

            if ($user->id === Auth::user()->id) {
                return back()->with('error', 'Akun sendiri tidak bisa diubah dari sini.');
            }

            $user->update([
                'email' => $request->email,
                'password' => $request->password ? bcrypt($request->password) : $user->password,
            ]);

            $user->syncRoles($request->role);

            return redirect()->route('app.user.index')->with('success', 'Perubahan pengguna disimpan.');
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
            $user = User::findOrFail($id);

            if ($user->id === Auth::user()->id) {
                return back()->with('error', 'Akun sendiri tidak bisa dihapus.');
            }

            if ($user->voter?->voted_at) {
                return back()->with('error', 'Akun ini sudah memilih, jadi tidak bisa dihapus.');
            }

            $user->delete();

            return redirect()->route('app.user.index')->with('success', 'Pengguna dihapus.');
        } catch (\Exception $e) {
            report($e);

            return back()->with('error', 'Data belum terhapus karena ada gangguan. Coba lagi.');
        }
    }
}
