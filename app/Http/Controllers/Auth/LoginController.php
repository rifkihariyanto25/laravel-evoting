<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginStoreRequest;
use App\Models\Election;
use App\Models\Voter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    // pemilih: nomor identitas dan token
    public function index()
    {
        return view('pages.auth.login', ['election' => Election::current()]);
    }

    public function store(Request $request)
    {
        $request->validate(['identity_number' => 'required|string', 'token' => 'required|string']);

        $voter = Voter::with('user')->where('identity_number', Voter::normalizeIdentity($request->identity_number))->first();
        $token = Voter::normalizeToken($request->token);

        // nomor yang tidak terdaftar tetap menghitung hash, supaya lamanya jawaban tidak membocorkan siapa yang terdaftar
        $valid = $voter?->token_created_at
            ? Hash::check($token, $voter->user->password)
            : Hash::make($token, ['rounds' => 10]) === null;

        if (! $valid || $voter->user->isCommittee()) {
            return back()->withInput($request->only('identity_number'))
                ->withErrors(['identity_number' => Election::current()->identity_label . ' atau token salah. Periksa lagi kartu Anda.']);
        }

        Auth::login($voter->user);
        $request->session()->regenerate();

        return redirect()->route('app.vote');
    }

    // admin dan panitia: email dan kata sandi
    public function committee()
    {
        return view('pages.auth.committee');
    }

    public function storeCommittee(LoginStoreRequest $request)
    {
        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email atau kata sandi salah.']);
        }

        if (! Auth::user()->isCommittee()) {
            Auth::logout();

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun ini bukan panitia. Pemilih masuk dengan nomor dan token dari kartu.']);
        }

        $request->session()->regenerate();

        return redirect()->route('app.dashboard');
    }

    public function destroy(Request $request)
    {
        $route = Auth::user()?->isCommittee() ? 'login.committee' : 'login';

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($route);
    }
}
