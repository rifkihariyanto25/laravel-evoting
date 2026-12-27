<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\Voter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit()
    {
        return view('pages.app.setting', ['election' => Election::current()]);
    }

    public function update(Request $request)
    {
        $election = Election::current();

        $locked = $election->labelLocked();

        $data = $request->validate([
            'organization' => 'required|string|max:100',
            'name' => 'required|string|max:100',
            'identity_label' => [Rule::requiredIf(! $locked), Rule::in(Election::LABELS)],
        ]);

        if ($locked) {
            unset($data['identity_label']);
        } elseif ($data['identity_label'] === Election::GENERIC_LABEL
            && Voter::pluck('identity_number')->contains(fn ($number) => preg_match('/^\d{16}$/', (string) $number))) {
            return back()->withInput()->withErrors(['identity_label' => 'Masih ada pemilih dengan nomor 16 angka. Ganti dulu nomornya, karena menyerupai NIK atau nomor KK.']);
        }

        $election->update($data);

        return redirect()->route('app.setting.edit')->with('success', 'Pengaturan disimpan.');
    }
}
