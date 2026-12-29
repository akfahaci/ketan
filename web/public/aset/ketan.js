(() => {
  'use strict';
  const $$ = (s, a = document) => [...a.querySelectorAll(s)];
  const format = (n, d = 2) => n.toLocaleString('id-ID', { maximumFractionDigits: d });

  // Aturannya sama dengan bacaAngka() di server.
  const baca = (s) => {
    s = s.replace(/[\sRp]/g, '');
    if (/^[1-9]\d{0,2}(\.\d{3})+(,\d+)?$/.test(s) || /^\d+,\d+$/.test(s)) s = s.replace(/\./g, '').replace(',', '.');
    return /^\d+(\.\d+)?$/.test(s) ? Number(s) : null;
  };
  const satuan = {
    ha: (n) => `${format(n, 4)} ha = ${format(n * 10000, 0)} m²`,
    kg: (n) => (n >= 1000 ? `${format(n)} kg = ${format(n / 1000)} ton` : `${format(n)} kg`),
    rp: (n) => `Rp${format(n, 0)}`,
  };
  const bacakan = (el) => {
    const n = baca(el.value);
    el.nextElementSibling.textContent = el.value.trim() === '' ? '' : n === null ? 'Angka belum terbaca. Contoh: 1.500 atau 0,75' : satuan[el.dataset.angka](n);
  };
  $$('[data-angka]').forEach((el) => { el.addEventListener('input', () => bacakan(el)); bacakan(el); });

  $$('[data-hitung]').forEach((g) => {
    const isi = $$('[data-angka=rp]', g), hitung = () => { g.querySelector('[data-total]').textContent = satuan.rp(isi.reduce((n, el) => n + (baca(el.value) || 0), 0)); };
    g.addEventListener('input', hitung); hitung();
  });

  $$('[data-kirim]').forEach((el) => el.addEventListener('change', () => el.form.submit()));

  // Kelompok menu yang ditutup tetap tertutup di halaman berikutnya, kecuali berisi halaman yang sedang dibuka.
  const tutup = () => { try { return JSON.parse(localStorage.getItem('ketan-grup')) || []; } catch { return []; } };
  $$('.nav-grup').forEach((g) => {
    if (tutup().includes(g.dataset.grup) && !g.querySelector('[aria-current]')) g.open = false;
    g.addEventListener('toggle', () => {
      const lain = tutup().filter((n) => n !== g.dataset.grup);
      try { localStorage.setItem('ketan-grup', JSON.stringify(g.open ? lain : [...lain, g.dataset.grup])); } catch { /* penyimpanan dimatikan */ }
    });
  });

  $$('form[data-tunggu]').forEach((f) => f.addEventListener('submit', () => { f.querySelector('button').textContent = f.dataset.tunggu; }));

  // Tombol berisiko perlu ditekan dua kali. Tanpa kotak dialog, jadi sama di browser dan di aplikasi Android.
  $$('form[data-yakin]').forEach((f) => f.addEventListener('submit', (e) => {
    if (f.dataset.siap) return;
    e.preventDefault();
    const b = f.querySelector('button[type=submit]'), lama = [...b.childNodes];
    f.dataset.siap = '1';
    b.classList.add('btn-danger');
    b.textContent = `${f.dataset.yakin} Tekan lagi`;
    setTimeout(() => { delete f.dataset.siap; b.classList.remove('btn-danger'); b.replaceChildren(...lama); }, 5000);
  }));

  // Mencegah kiriman ganda karena tombol ditekan berulang di sinyal lambat.
  $$('form[method=post]').forEach((f) => f.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    if (f.dataset.terkirim) { e.preventDefault(); return; }
    f.dataset.terkirim = '1';
  }));
  window.addEventListener('pageshow', () => $$('form[data-terkirim]').forEach((f) => delete f.dataset.terkirim));

  if (window.TomSelect) $$('select[data-cari]').forEach((el) => {
    const ikut = el.dataset.ikut && document.getElementById(el.dataset.ikut);
    const ts = new TomSelect(el, {
      valueField: 'value', labelField: 'text', searchField: [], maxOptions: 20, preload: 'focus',
      load(q, cb) {
        const u = new URL(el.dataset.cari);
        u.searchParams.set('q', q);
        if (ikut) u.searchParams.set('petani_id', ikut.value);
        fetch(u, { headers: { Accept: 'application/json' } }).then((r) => r.json()).then((d) => { ts.clearOptions(); cb(d); }).catch(() => cb());
      },
      render: { no_results: () => '<div class="no-results">Tidak ditemukan</div>', loading: () => '<div class="no-results">Mencari...</div>' },
      onChange(v) {
        // Memilih lahan ikut mengisi luas panen dan komoditas.
        const o = this.options[v], luas = document.getElementById('luas_panen_ha'), k = document.getElementById('komoditas_id');
        if (o && o.luas && luas) { luas.value = o.luas; bacakan(luas); }
        if (o && o.komoditas_id && k) k.value = o.komoditas_id;
      },
    });
    if (ikut) ikut.addEventListener('change', () => { ts.clear(); ts.clearOptions(); ts.load(''); });
  });

  // Foto dikecilkan di sini, supaya hemat kuota dan server tidak butuh pengolah gambar.
  const pilihFoto = document.querySelector('[data-foto]');
  if (pilihFoto && window.createImageBitmap && window.DataTransfer) pilihFoto.addEventListener('change', async () => {
    const pesan = document.getElementById('foto-pesan'), pratinjau = document.getElementById('foto-pratinjau');
    const kirim = pilihFoto.form.querySelectorAll('button[type=submit]'), maks = Number(pilihFoto.dataset.foto);
    const semua = [...pilihFoto.files], hasil = new DataTransfer(), gagal = [];
    kirim.forEach((k) => { k.disabled = true; });
    pratinjau.replaceChildren();
    for (const [i, f] of semua.slice(0, maks).entries()) {
      pesan.textContent = `Menyiapkan foto ${i + 1} dari ${Math.min(semua.length, maks)}...`;
      try {
        const g = await createImageBitmap(f), skala = Math.min(1, 1280 / Math.max(g.width, g.height)), k = document.createElement('canvas');
        k.width = Math.round(g.width * skala); k.height = Math.round(g.height * skala);
        const c = k.getContext('2d');
        c.fillStyle = '#fff'; c.fillRect(0, 0, k.width, k.height); c.drawImage(g, 0, 0, k.width, k.height); g.close();
        const b = await new Promise((ok) => k.toBlob(ok, 'image/jpeg', 0.78));
        hasil.items.add(new File([b], `foto-${i + 1}.jpg`, { type: 'image/jpeg' }));
        pratinjau.append(k);
      } catch { gagal.push(f.name); }
    }
    pilihFoto.files = hasil.files;
    kirim.forEach((k) => { k.disabled = false; });
    pesan.textContent = `${hasil.files.length} foto siap dikirim.` + (semua.length > maks ? ` Hanya ${maks} foto pertama yang dipakai.` : '') + (gagal.length ? ` Tidak bisa dibaca: ${gagal.join(', ')}. Pakai foto JPG atau PNG.` : '');
  });

  const tombol = document.querySelector('[data-lokasi]');
  if (tombol && navigator.geolocation && window.isSecureContext) {
    const pesan = document.querySelector('[data-lokasi-pesan]');
    tombol.hidden = false;
    tombol.addEventListener('click', () => {
      pesan.textContent = 'Mencari lokasi...';
      navigator.geolocation.getCurrentPosition((p) => {
        document.getElementById('latitude').value = p.coords.latitude.toFixed(7).replace('.', ',');
        document.getElementById('longitude').value = p.coords.longitude.toFixed(7).replace('.', ',');
        document.getElementById('longitude').dispatchEvent(new Event('input'));
        pesan.textContent = `Lokasi terisi, ketelitian sekitar ${Math.round(p.coords.accuracy)} meter.`;
      }, () => { pesan.textContent = 'Lokasi tidak didapat. Nyalakan GPS dan izinkan akses lokasi.'; }, { enableHighAccuracy: true, timeout: 20000 });
    });
  }

  const g = document.getElementById('grafik');
  if (g && window.Chart) {
    Chart.defaults.font.family = 'Jakarta, system-ui, sans-serif';
    const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    new Chart(g, {
      type: 'bar',
      data: { labels: bulan, datasets: [{ data: JSON.parse(g.dataset.nilai), backgroundColor: '#47730f', borderRadius: { topLeft: 4, topRight: 4 }, maxBarThickness: 28 }] },
      options: {
        maintainAspectRatio: false, animation: false, interaction: { mode: 'index', intersect: false },
        plugins: { legend: { display: false }, tooltip: { displayColors: false, callbacks: { label: (c) => `${format(c.parsed.y)} ton` } } },
        scales: { x: { ticks: { maxRotation: 0 }, grid: { display: false }, border: { color: '#cfd6c4' } }, y: { beginAtZero: true, border: { display: false }, grid: { color: '#eceff0' }, ticks: { maxTicksLimit: 5, callback: (v) => format(v) } } },
      },
    });
  }
})();
