<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoleStoreRequest;
use App\Http\Requests\RoleUpdateRequest;
use App\Models\User;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Models\Role;

class RoleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('role-view'), only: ['index']),
            new Middleware(PermissionMiddleware::using('role-create'), only: ['store']),
            new Middleware(PermissionMiddleware::using('role-update'), only: ['update']),
            new Middleware(PermissionMiddleware::using('role-delete'), only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return self::accessPage();
    }

    // pengguna dan peran tampil di satu halaman Akses
    public static function accessPage()
    {
        $roles = Role::with('permissions')->orderBy('id')->get();
        $users = User::with('roles')
            ->where(fn ($query) => $query->whereDoesntHave('voter')
                ->orWhereHas('roles', fn ($query) => $query->where('name', '!=', 'voter')))
            ->orderBy('email')
            ->get();
        $new = request('peran') === 'baru';
        $role = $new ? new Role : ($roles->firstWhere('id', request('peran')) ?? $roles->first());

        return view('pages.app.access', compact('roles', 'users', 'role', 'new'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RoleStoreRequest $request)
    {
        try {
            $role = Role::create([
                'name' => $request->name,
            ]);

            $role->syncPermissions($request->permission ?? []);

            return redirect()->route('app.role.index', ['peran' => $role->id])->with('success', 'Peran ditambahkan.');
        } catch (\Exception $e) {
            report($e);

            return back()->withInput($request->except('password'))->with('error', 'Data belum tersimpan karena ada gangguan. Coba lagi.');
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RoleUpdateRequest $request, string $id)
    {
        try {
            $role = Role::findOrFail($id);

            // izin admin yang terhapus bisa mengunci semua orang di luar, dan 'voter' dipakai kode
            if ($role->name === 'admin' || ($role->name === 'voter' && $request->name !== 'voter')) {
                return back()->with('error', 'Peran bawaan ini tidak bisa diubah.');
            }

            $role->update([
                'name' => $request->name,
            ]);

            $role->syncPermissions($request->permission ?? []);

            return redirect()->route('app.role.index', ['peran' => $role->id])->with('success', 'Perubahan peran disimpan.');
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
            $role = Role::findOrFail($id);

            if (in_array($role->name, ['admin', 'voter'])) {
                return back()->with('error', 'Peran bawaan ini tidak bisa dihapus.');
            }

            if ($role->users()->exists()) {
                return back()->with('error', 'Peran ini masih dipakai. Pindahkan dulu penggunanya ke peran lain.');
            }

            $role->delete();

            return redirect()->route('app.role.index')->with('success', 'Peran dihapus.');
        } catch (\Exception $e) {
            report($e);

            return back()->with('error', 'Data belum terhapus karena ada gangguan. Coba lagi.');
        }
    }
}
