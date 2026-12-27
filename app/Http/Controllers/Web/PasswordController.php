<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    public function edit(Request $request)
    {
        $this->committeeOnly($request);

        return view('pages.app.password');
    }

    public function update(Request $request)
    {
        $this->committeeOnly($request);

        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ]);

        // auth.session mengeluarkan perangkat lain yang masih memakai kata sandi lama
        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('app.dashboard')->with('success', 'Kata sandi diganti. Perangkat lain harus masuk lagi.');
    }

    // kata sandi pemilih adalah token, dan itu hanya dibuat oleh panitia
    private function committeeOnly(Request $request): void
    {
        abort_unless($request->user()->isCommittee(), 403);
    }
}
