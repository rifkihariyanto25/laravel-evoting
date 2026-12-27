<?php

return [
    'array' => ':attribute tidak sesuai.',
    'email' => 'Tulis email yang lengkap, misalnya nama@contoh.id.',
    'exists' => ':attribute yang dipilih tidak ada.',
    'image' => ':attribute harus berupa gambar.',
    'integer' => ':attribute harus berupa angka.',
    'max' => [
        'file' => ':attribute paling besar 2 MB.',
        'numeric' => ':attribute paling besar :max.',
        'string' => ':attribute paling panjang :max karakter.',
    ],
    'mimes' => ':attribute harus JPG atau PNG.',
    'min' => [
        'numeric' => ':attribute paling kecil :min.',
        'string' => ':attribute paling sedikit :min karakter.',
    ],
    'required' => ':attribute belum diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute ini sudah dipakai.',
    'uploaded' => ':attribute gagal diunggah. Coba berkas yang lebih kecil dari 2 MB.',

    'custom' => [
        'candidate_id' => ['required' => 'Pilih satu pasangan calon dulu.'],
    ],

    'attributes' => [
        'candidate_id' => 'Pasangan calon',
        'email' => 'Email',
        'image' => 'Foto berdua',
        'misi' => 'Misi',
        'name' => 'Nama',
        'namaKetua' => 'Nama calon ketua',
        'namaWakilKetua' => 'Nama calon wakil ketua',
        'password' => 'Kata sandi',
        'permission.*' => 'Izin',
        'role' => 'Peran',
        'sort_order' => 'Nomor urut',
        'visi' => 'Visi',
    ],
];
