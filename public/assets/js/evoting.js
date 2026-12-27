const $ = (id) => document.getElementById(id);

// dialog konfirmasi: Escape dan fokus sudah diurus elemen <dialog>
document.addEventListener('click', (e) => {
    const buka = e.target.closest('[data-buka]');
    if (buka) $(buka.dataset.buka).showModal();
    if (e.target.closest('[data-tutup]')) e.target.closest('dialog').close();
});

// cegah klik dua kali; pageshow membuka lagi tombolnya kalau halaman dipulihkan lewat tombol kembali
document.addEventListener('submit', (e) => {
    const tombol = e.submitter;
    if (tombol && !e.defaultPrevented) setTimeout(() => (tombol.disabled = true));
});
addEventListener('pageshow', (e) => e.persisted && location.reload());

// sesudah gagal simpan, langsung ke isian yang salah: pembaca layar ikut membacakan pesannya
document.querySelector('[aria-invalid]')?.focus();

const lihat = document.querySelector('[data-lihat-sandi]');
lihat?.addEventListener('click', () => {
    const tampil = $('password').type === 'password';
    $('password').type = tampil ? 'text' : 'password';
    lihat.setAttribute('aria-pressed', tampil);
});
document.querySelectorAll('[data-tampilkan]').forEach((kotak) =>
    kotak.addEventListener('change', () => ($(kotak.dataset.tampilkan).type = kotak.checked ? 'text' : 'password')));

// contoh surat suara di formulir pasangan calon
document.querySelectorAll('[data-salin]').forEach((isian) => {
    const tempel = document.querySelector(`[data-tempel="${isian.dataset.salin}"]`);
    const salin = () => (tempel.textContent = isian.value);
    isian.addEventListener('input', salin);
    salin();
});
document.querySelector('[data-foto]')?.addEventListener('change', (e) => {
    const [berkas] = e.target.files;
    if (!berkas) return;
    $('foto-contoh').src = URL.createObjectURL(berkas);
    $('foto-contoh').hidden = false;
    $('foto-kosong')?.remove();
});

// surat suara: pilih, periksa, kirim. Langkah disimpan di hash supaya tombol kembali HP kembali ke pilihan.
const surat = $('surat-suara');
if (surat) {
    const terpilih = () => surat.querySelector('[name=candidate_id]:checked');
    const tampil = () => {
        const radio = terpilih();
        const periksa = location.hash === '#periksa' && !!radio;
        $('ringkas').textContent = radio ? `Pilihan: nomor ${radio.dataset.nomor}` : 'Belum memilih';
        $('ke-periksa').disabled = !radio;
        if (periksa) {
            const salinan = radio.closest('.kolom').cloneNode(true);
            const kotak = document.createElement('div');
            kotak.className = 'kolom pilih diam';
            salinan.querySelector('input').remove();
            kotak.append(...salinan.childNodes);
            $('salinan').replaceChildren(kotak);
        }
        if ($('periksa').hidden === periksa) {
            $('periksa').hidden = !periksa;
            $('pilih').hidden = periksa;
            scrollTo(0, 0);
            (periksa ? $('periksa') : $('pilih')).querySelector('h1').focus();
        }
    };
    surat.addEventListener('change', tampil);
    // Enter di pilihan tidak boleh langsung mengirim suara
    surat.addEventListener('submit', (e) => $('periksa').hidden && e.preventDefault());
    $('ke-periksa').addEventListener('click', () => (location.hash = 'periksa'));
    $('ganti').addEventListener('click', () => history.back());
    addEventListener('hashchange', tampil);
    if (location.hash) history.replaceState(null, '', location.pathname);
    tampil();
}

// partisipasi, daftar yang belum memilih, dan isi dialog tutup diperbarui tanpa memuat ulang halaman
if ($('partisipasi')) {
    setInterval(async () => {
        if (document.hidden) return;
        try {
            const teks = await (await fetch(location.href)).text();
            const baru = new DOMParser().parseFromString(teks, 'text/html');
            // bagian ini hilang kalau sudah ditutup panitia lain atau sesi berakhir
            if (!baru.getElementById('partisipasi')) return location.reload();
            document.querySelectorAll('[data-segarkan]').forEach((bagian) => {
                const isi = baru.getElementById(bagian.id);
                if (isi && !bagian.contains(document.activeElement)) bagian.innerHTML = isi.innerHTML;
            });
        } catch {
            // jaringan putus sebentar: coba lagi di putaran berikutnya
        }
    }, 15000);
}
