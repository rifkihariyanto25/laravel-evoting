const $ = (id) => document.getElementById(id);

// dialog konfirmasi: Escape dan fokus sudah diurus elemen <dialog>
document.addEventListener('click', (e) => {
    const buka = e.target.closest('[data-buka]');
    if (buka && !buka.ariaDisabled) $(buka.dataset.buka).showModal();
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

// kartu token hanya tampil satu kali: ingatkan kalau halamannya ditinggalkan sebelum dicetak
const cetak = document.querySelector('[data-cetak]');
if (cetak) {
    const tahan = (e) => e.preventDefault();
    addEventListener('beforeunload', tahan);
    addEventListener('afterprint', () => removeEventListener('beforeunload', tahan));
    cetak.addEventListener('click', () => print());
}

// contoh surat suara di formulir calon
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
    const lubang = $('lubang');
    const paku = $('paku');
    const gerak = () => !matchMedia('(prefers-reduced-motion: reduce)').matches;
    const terpilih = () => surat.querySelector('[name=candidate_id]:checked');
    const jepit = (nilai, min, maks) => Math.max(min, Math.min(nilai, maks));
    let titik = null;
    let bersihkan;
    let mengirim = false;
    let dibuka = 0;

    // titik sentuh dicatat sebelum change; dari keyboard tidak ada titiknya (detail 0)
    surat.addEventListener('click', (e) => {
        if (e.target.name === 'candidate_id') titik = e.detail ? { x: e.offsetX, y: e.offsetY } : null;
    });

    // sama dengan syarat tombol Coblos di CSS
    const layarSentuh = matchMedia('(pointer: coarse), (max-width: 40em)');

    // laptop: persis di titik klik, asal lubangnya utuh di dalam kotak. Layar sentuh: di foto calon yang tombolnya ditekan.
    const taruh = (kolom, benda, di) => {
        const foto = kolom.querySelector('.foto');
        const lebar = kolom.clientWidth;
        let { x, y } = di ?? { x: lebar / 2 + 56, y: kolom.querySelector('.nomor').offsetHeight / 2 };
        if (layarSentuh.matches) {
            x = foto.offsetLeft + foto.offsetWidth / 2;
            y = foto.offsetTop + foto.offsetHeight * 0.72;
        }
        benda.style.left = `${(jepit(x, 28, lebar - 28) / lebar) * 100}%`;
        benda.style.top = `${(jepit(y, 28, kolom.clientHeight - 28) / kolom.clientHeight) * 100}%`;
    };

    // change hanya terjadi kalau calonnya berbeda, jadi menyentuh calon yang sama tidak menambah lubang
    const coblos = (radio) => {
        const kolom = radio.closest('.kolom');
        kolom.append(lubang, paku);
        for (const benda of [lubang, paku]) {
            taruh(kolom, benda, titik);
            benda.removeAttribute('hidden');
            benda.classList.add('baru');
        }
        clearTimeout(bersihkan);
        bersihkan = setTimeout(() => [lubang, paku].forEach((benda) => benda.classList.remove('baru')), 600);
        titik = null;
    };

    const tampil = () => {
        if (mengirim) return;
        const radio = terpilih();
        const periksa = location.hash === '#periksa' && !!radio;
        $('ringkas').textContent = radio ? `Nomor ${radio.dataset.nomor}: ${radio.dataset.ketua}` : 'Belum mencoblos';
        $('siar').textContent = radio ? `Nomor ${radio.dataset.nomor} dicoblos` : 'Belum mencoblos';
        $('ke-periksa').disabled = !radio;
        if (periksa) {
            const salinan = radio.closest('.kolom').cloneNode(true);
            const kotak = document.createElement('div');
            kotak.className = 'kolom pilih diam';
            salinan.querySelectorAll('.aksi, .paku').forEach((benda) => benda.remove());
            salinan.querySelector('.lubang').removeAttribute('id');
            salinan.querySelector('.lubang').classList.remove('baru');
            kotak.append(...salinan.childNodes);
            $('salinan').replaceChildren(kotak);
            $('yakin-isi').textContent = `Nomor ${radio.dataset.nomor}, ${radio.dataset.ketua}. Sesudah terkirim, pilihan tidak bisa diganti.`;
        }
        if ($('periksa').hidden === periksa) {
            $('periksa').hidden = !periksa;
            $('pilih').hidden = periksa;
            $('gagal').hidden = true;
            // tanpa tombol, kotak salinan lebih pendek, jadi titiknya dihitung ulang
            if (periksa && layarSentuh.matches) taruh($('salinan').firstElementChild, $('salinan').querySelector('.lubang'));
            scrollTo(0, 0);
            (periksa ? $('periksa') : $('pilih')).querySelector('h1').focus();
        }
    };

    const minta = (opsi) => fetch(surat.action, { headers: { Accept: 'application/json' }, cache: 'no-store', signal: AbortSignal.timeout(15000), ...opsi });

    // hanya jawaban server yang menentukan apakah suara masuk
    const kirim = async () => {
        try {
            const jawab = await minta({ method: 'POST', body: new FormData(surat) });
            const isi = await jawab.json();
            if (isi.voted) return { masuk: true, baru: jawab.status === 201 };
            if ([401, 419].includes(jawab.status)) return { pesan: 'Sesi Anda sudah berakhir dan suara belum masuk. Muat ulang halaman ini, masuk lagi, lalu pilih kembali.' };
            if (jawab.status < 500) return { pesan: isi.message };
            throw new Error(jawab.status);
        } catch {
            // jawabannya tidak sampai, padahal suaranya mungkin sudah: tanyakan ke server
            try {
                if ((await (await minta()).json()).voted) return { masuk: true };
            } catch {
                // tetap tidak tersambung
            }
            return { pesan: 'Belum ada kepastian dari server bahwa suara Anda masuk. Periksa internet, lalu tekan Kirim Suara lagi. Aman, karena kiriman kedua tidak akan dihitung.' };
        }
    };

    const lipat = () => {
        const kertas = $('salinan');
        const skala = Math.min(230 / kertas.offsetWidth, 250 / kertas.offsetHeight);
        const terbang = document.querySelector('.terbang');
        terbang.style.width = `${kertas.offsetWidth * skala}px`;
        terbang.style.height = `${kertas.offsetHeight * skala}px`;
        document.querySelectorAll('.cetak').forEach((cetak) => {
            cetak.style.width = `${kertas.offsetWidth}px`;
            cetak.style.transform = `scale(${skala})`;
            const salinan = kertas.cloneNode(true);
            salinan.removeAttribute('id');
            cetak.replaceChildren(salinan);
        });
        $('periksa').hidden = true;
        $('diterima').hidden = false;
        scrollTo(0, 0);
    };

    surat.addEventListener('change', (e) => {
        coblos(e.target);
        tampil();
    });
    surat.addEventListener('submit', async (e) => {
        e.preventDefault();
        // Enter di pilihan juga memicu submit; suara hanya dikirim dari dialog konfirmasi
        // ketukan ganda di Kirim Suara tidak boleh ikut menekan Ya, Kirim yang muncul di tempat yang sama
        if (mengirim || !$('yakin').open || Date.now() - dibuka < 700) return;
        mengirim = true;
        $('yakin').close();
        $('gagal').hidden = true;
        $('kirim').setAttribute('aria-disabled', 'true');
        $('ganti').disabled = true;
        $('kabar').textContent = 'Mengirim suara, tunggu sebentar.';

        const { masuk, baru, pesan } = await kirim();
        if (masuk) {
            // halaman selesai dari server dimuat lewat pewaktu sendiri, jadi tetap muncul walau animasinya gagal
            setTimeout(() => {
                history.replaceState(null, '', location.pathname);
                location.reload();
            }, baru && gerak() ? 1350 : 0);
            if (baru && gerak()) lipat();
            return;
        }
        mengirim = false;
        $('kirim').removeAttribute('aria-disabled');
        $('ganti').disabled = false;
        $('kabar').textContent = '';
        tampil();
        $('gagal').textContent = pesan;
        $('gagal').hidden = false;
        $('gagal').focus();
    });
    surat.addEventListener('click', (e) => {
        if (!e.target.closest('[data-batal]')) return;
        const radio = terpilih();
        radio.checked = false;
        [lubang, paku].forEach((benda) => benda.setAttribute('hidden', ''));
        tampil();
        radio.focus({ preventScroll: true });
    });
    $('kirim').addEventListener('click', () => (dibuka = Date.now()));
    $('ke-periksa').addEventListener('click', () => (location.hash = 'periksa'));
    $('ganti').addEventListener('click', () => history.back());
    addEventListener('hashchange', tampil);
    if (location.hash) history.replaceState(null, '', location.pathname);
    if (terpilih()) coblos(terpilih());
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
