<?php
// views/admin/addon.php
// Tampilan Manajemen Master Add-On & Topping KolegaOps
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Master Add-On - KolegaOps Warkop Kolega</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              navy: '#122B70',
              darkNavy: '#0A1B46',
              lightNavy: '#1D3B8A',
              skyBlue: '#38BDF8',
              bgLight: '#F8FAFC'
            }
          }
        }
      }
    }
  </script>
</head>
<body class="bg-brand-bgLight text-slate-800 min-h-screen flex text-base">

  <!-- Sidebar Navigasi KolegaOps -->
  <?php include BASE_PATH . '/views/layouts/sidebar.php'; ?>

  <!-- Area Konten Utama -->
  <main class="flex-1 p-8 overflow-y-auto min-h-screen">

    <!-- Header Halaman -->
    <header class="flex items-center justify-between pb-6 border-b border-slate-200 mb-6 bg-white px-8 py-6 rounded-2xl shadow-sm">
      <div>
        <h2 class="text-3xl font-extrabold text-slate-900">Master Add-On</h2>
        <p class="text-sm text-slate-500 mt-1">Kelola add-on &amp; topping tambahan untuk menu warkop &bull; <?= (int) $totalAktif ?> aktif</p>
      </div>
      <div class="flex items-center space-x-3">
        <a href="index.php?controller=menu&action=index" 
           class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-5 py-3 rounded-xl font-bold text-sm transition flex items-center space-x-1.5 no-underline">
          <span>&larr; Kembali ke Produk</span>
        </a>
        <button type="button" onclick="bukaModalTambah()" 
                class="bg-brand-navy hover:bg-brand-lightNavy text-white px-6 py-3 rounded-xl font-bold text-sm shadow transition flex items-center space-x-2 cursor-pointer">
          <span>+ Tambah Add-On</span>
        </button>
      </div>
    </header>

    <!-- Notifikasi Flash Sukses / Error -->
    <?php if (!empty($pesanSukses)): ?>
      <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold text-sm flex items-center space-x-3">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-circle-check preview-icon">
          <circle cx="12" cy="12" r="10"/><path d="m16 9-5.5 5.5L8 12"/>
        </svg>
        <span><?= htmlspecialchars($pesanSukses) ?></span>
      </div>
    <?php endif; ?>

    <?php if (!empty($pesanError)): ?>
      <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 font-semibold text-sm flex items-center space-x-3">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-triangle-exclamation-point preview-icon">
          <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>
        </svg>
        <span><?= htmlspecialchars($pesanError) ?></span>
      </div>
    <?php endif; ?>

    <!-- Kartu Statistik -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
      
      <!-- Kartu 1: Total Add-On -->
      <div class="bg-brand-navy text-white p-6 rounded-2xl shadow-sm flex flex-col justify-between">
        <p class="text-xs font-bold text-blue-200 uppercase tracking-wider">TOTAL MASTER ADD-ON</p>
        <div class="my-3">
          <h3 class="text-4xl font-extrabold"><?= (int) $totalAddon ?> item</h3>
        </div>
        <p class="text-xs text-blue-200">Seluruh add-on terdaftar</p>
      </div>

      <!-- Kartu 2: Add-On Aktif -->
      <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">ADD-ON AKTIF</p>
        <div class="my-3">
          <h3 class="text-4xl font-extrabold text-emerald-600"><?= (int) $totalAktif ?> aktif</h3>
        </div>
        <p class="text-xs text-slate-500">Tersedia dipetakan ke menu</p>
      </div>

      <!-- Kartu 3: Add-On Nonaktif -->
      <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">ADD-ON NONAKTIF</p>
        <div class="my-3">
          <h3 class="text-4xl font-extrabold text-slate-500"><?= (int) $totalNonaktif ?> nonaktif</h3>
        </div>
        <p class="text-xs text-slate-500">Tidak tampil di kasir POS</p>
      </div>

    </div>

    <!-- Filter & Pencarian Dinamis -->
    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-6">
      <div class="md:col-span-8 relative">
        <input type="text" id="searchAddon" placeholder="Cari nama add-on atau bahan baku..." onkeyup="filterAddonTable()" 
               class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:border-brand-skyBlue shadow-sm">
      </div>
      <div class="md:col-span-4">
        <select id="filterStatus" onchange="filterAddonTable()" 
                class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3.5 text-sm text-slate-700 font-medium focus:outline-none focus:border-brand-skyBlue shadow-sm">
          <option value="all">Semua Status</option>
          <option value="aktif">Aktif</option>
          <option value="nonaktif">Nonaktif</option>
        </select>
      </div>
    </div>

    <!-- Tabel Master Add-On -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse" id="addonTable">
          <thead>
            <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
              <th class="py-4 px-6">Nama Add-On</th>
              <th class="py-4 px-6 text-right">Harga Tambahan</th>
              <th class="py-4 px-6">Bahan Baku Terkait</th>
              <th class="py-4 px-6 text-right">Takaran / Porsi</th>
              <th class="py-4 px-6 text-center">Status</th>
              <th class="py-4 px-6 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-sm">
            <?php if (empty($daftarAddon)): ?>
              <tr id="emptyRow">
                <td colspan="6" class="py-12 text-center text-slate-400">
                  <span class="text-4xl block mb-2">✨</span>
                  <p class="font-bold text-slate-600">Belum ada Master Add-On</p>
                  <p class="text-xs text-slate-400 mt-1">Klik tombol "+ Tambah Add-On" untuk menambahkan topping / varian ekstra.</p>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarAddon as $a): 
                $isAktif = strtolower($a['status'] ?? 'aktif') === 'aktif';
                $hasBahan = !empty($a['id_bahan']);
              ?>
                <tr class="hover:bg-slate-50/80 transition addon-row"
                    data-nama="<?= htmlspecialchars(strtolower($a['nama_addon'] . ' ' . ($a['nama_bahan'] ?? ''))) ?>"
                    data-status="<?= $isAktif ? 'aktif' : 'nonaktif' ?>">
                  
                  <td class="py-4 px-6">
                    <span class="font-bold text-slate-900"><?= htmlspecialchars($a['nama_addon']) ?></span>
                  </td>

                  <td class="py-4 px-6 text-right font-extrabold text-brand-navy">
                    Rp <?= number_format((float) $a['harga'], 0, ',', '.') ?>
                  </td>

                  <td class="py-4 px-6">
                    <?php if ($hasBahan): ?>
                      <div class="flex items-center space-x-2">
                        <span class="bg-blue-50 text-blue-700 font-semibold px-2.5 py-1 rounded-lg text-xs border border-blue-200">
                          📦 <?= htmlspecialchars($a['nama_bahan']) ?>
                        </span>
                        <?php if (isset($a['stok_bahan'])): ?>
                          <span class="text-xs text-slate-400">
                            (Stok: <?= (float) $a['stok_bahan'] ?> <?= htmlspecialchars($a['satuan'] ?? '') ?>)
                          </span>
                        <?php endif; ?>
                      </div>
                    <?php else: ?>
                      <span class="text-xs text-slate-400 italic">Tanpa Bahan Baku</span>
                    <?php endif; ?>
                  </td>

                  <td class="py-4 px-6 text-right">
                    <?php if ($hasBahan && (float) $a['jumlah_pemakaian'] > 0): ?>
                      <span class="font-bold text-slate-700"><?= (float) $a['jumlah_pemakaian'] ?></span>
                      <span class="text-xs text-slate-500"><?= htmlspecialchars($a['satuan'] ?? '') ?></span>
                    <?php else: ?>
                      <span class="text-xs text-slate-400">-</span>
                    <?php endif; ?>
                  </td>

                  <td class="py-4 px-6 text-center">
                    <?php if ($isAktif): ?>
                      <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        ● Aktif
                      </span>
                    <?php else: ?>
                      <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500 border border-slate-200">
                        ○ Nonaktif
                      </span>
                    <?php endif; ?>
                  </td>

                  <td class="py-4 px-6 text-center">
                    <div class="flex items-center justify-center space-x-2">
                      <button type="button" 
                              onclick='bukaModalEdit(<?= json_encode($a, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                              class="text-blue-600 hover:text-blue-800 font-bold text-xs bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Edit
                      </button>
                      <button type="button" 
                              onclick="bukaModalHapus(<?= (int) $a['id_addon'] ?>, '<?= htmlspecialchars(addslashes($a['nama_addon'])) ?>')"
                              class="text-red-600 hover:text-red-800 font-bold text-xs bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Hapus
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>

  <!-- MODAL FORM TAMBAH / EDIT ADD-ON -->
  <div id="modalAddon" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
        <h3 id="modalTitle" class="font-extrabold text-slate-900 text-base">Tambah Master Add-On</h3>
        <button type="button" onclick="tutupModalAddon()" class="text-slate-400 hover:text-slate-600 text-xl font-bold cursor-pointer">&times;</button>
      </div>

      <form action="index.php?controller=addon&action=simpan" method="POST" class="p-6 space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="id_addon" id="inputIdAddon" value="">

        <!-- Nama Add-On -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
            Nama Add-On / Topping <span class="text-red-500">*</span>
          </label>
          <input type="text" name="nama_addon" id="inputNamaAddon" required placeholder="Contoh: Extra Espresso Shot, Cincau, Boba"
                 class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy">
        </div>

        <!-- Harga Tambahan -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
            Harga Tambahan (Rp) <span class="text-red-500">*</span>
          </label>
          <input type="number" name="harga" id="inputHarga" required min="0" step="500" placeholder="0"
                 class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy">
          <p class="text-[11px] text-slate-400 mt-1">Masukkan 0 jika add-on ini gratis.</p>
        </div>

        <!-- Bahan Baku Terkait (Opsional) -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
            Bahan Baku Terkait (Opsional)
          </label>
          <select name="id_bahan" id="inputIdBahan" onchange="toggleTakaranBahan()"
                  class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy">
            <option value="">-- Tanpa Bahan Baku --</option>
            <?php foreach ($daftarBahan as $b): ?>
              <option value="<?= (int) $b['id_bahan'] ?>" data-satuan="<?= htmlspecialchars($b['satuan']) ?>">
                <?= htmlspecialchars($b['nama_bahan']) ?> (Satuan: <?= htmlspecialchars($b['satuan']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <p class="text-[11px] text-slate-400 mt-1">Jika dipilih, stok bahan baku akan otomatis terpotong saat add-on ini dipesan di kasir.</p>
        </div>

        <!-- Takaran Pemakaian per Porsi -->
        <div id="containerTakaran" class="hidden">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
            Takaran Pemakaian per Porsi (<span id="labelSatuan">Satuan</span>) <span class="text-red-500">*</span>
          </label>
          <input type="number" name="jumlah_pemakaian" id="inputJumlahPemakaian" min="0" step="0.001" placeholder="0"
                 class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy">
        </div>

        <!-- Status -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
            Status Ketersediaan
          </label>
          <select name="status" id="inputStatus"
                  class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy">
            <option value="aktif">Aktif (Tersedia)</option>
            <option value="nonaktif">Nonaktif (Sembunyikan)</option>
          </select>
        </div>

        <!-- Tombol Aksi -->
        <div class="pt-4 border-t border-slate-200 flex justify-end space-x-3">
          <button type="button" onclick="tutupModalAddon()"
                  class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition cursor-pointer">
            Batal
          </button>
          <button type="submit"
                  class="px-6 py-2.5 rounded-xl bg-brand-navy hover:bg-brand-lightNavy text-white font-bold text-xs shadow transition cursor-pointer">
            Simpan Add-On
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL HAPUS ADD-ON -->
  <div id="modalHapus" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl border border-slate-200 p-6 text-center">
      <div class="h-12 w-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-4 text-xl">
        🗑️
      </div>
      <h3 class="font-extrabold text-slate-900 text-base mb-1">Hapus Master Add-On?</h3>
      <p class="text-xs text-slate-500 mb-6">
        Apakah Anda yakin ingin menghapus add-on <span id="hapusNamaAddon" class="font-bold text-slate-800"></span>? Pemetaan add-on pada menu juga akan dihapus.
      </p>

      <form action="index.php?controller=addon&action=hapus" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="hapusIdAddon" value="">

        <div class="flex space-x-3 justify-center">
          <button type="button" onclick="tutupModalHapus()"
                  class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition cursor-pointer">
            Batal
          </button>
          <button type="submit"
                  class="px-6 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs shadow transition cursor-pointer">
            Ya, Hapus
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function filterAddonTable() {
      const q = document.getElementById('searchAddon').value.toLowerCase().trim();
      const st = document.getElementById('filterStatus').value;
      const rows = document.querySelectorAll('.addon-row');

      rows.forEach(r => {
        const rowNama = r.getAttribute('data-nama') || '';
        const rowStatus = r.getAttribute('data-status') || '';

        const matchSearch = rowNama.includes(q);
        const matchStatus = st === 'all' || rowStatus === st;

        r.style.display = (matchSearch && matchStatus) ? '' : 'none';
      });
    }

    function toggleTakaranBahan() {
      const select = document.getElementById('inputIdBahan');
      const selected = select.options[select.selectedIndex];
      const container = document.getElementById('containerTakaran');
      const labelSatuan = document.getElementById('labelSatuan');
      const inputJumlah = document.getElementById('inputJumlahPemakaian');

      if (select.value && select.value !== '') {
        container.classList.remove('hidden');
        labelSatuan.innerText = selected.getAttribute('data-satuan') || 'Satuan';
        inputJumlah.required = true;
      } else {
        container.classList.add('hidden');
        inputJumlah.required = false;
        inputJumlah.value = '0';
      }
    }

    function bukaModalTambah() {
      document.getElementById('modalTitle').innerText = 'Tambah Master Add-On';
      document.getElementById('inputIdAddon').value = '';
      document.getElementById('inputNamaAddon').value = '';
      document.getElementById('inputHarga').value = '';
      document.getElementById('inputIdBahan').value = '';
      document.getElementById('inputJumlahPemakaian').value = '';
      document.getElementById('inputStatus').value = 'aktif';

      toggleTakaranBahan();

      const modal = document.getElementById('modalAddon');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }

    function bukaModalEdit(data) {
      document.getElementById('modalTitle').innerText = 'Edit Master Add-On';
      document.getElementById('inputIdAddon').value = data.id_addon || '';
      document.getElementById('inputNamaAddon').value = data.nama_addon || '';
      document.getElementById('inputHarga').value = data.harga || 0;
      document.getElementById('inputIdBahan').value = data.id_bahan || '';
      document.getElementById('inputJumlahPemakaian').value = data.jumlah_pemakaian || 0;
      document.getElementById('inputStatus').value = (data.status || 'aktif').toLowerCase();

      toggleTakaranBahan();

      const modal = document.getElementById('modalAddon');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }

    function tutupModalAddon() {
      const modal = document.getElementById('modalAddon');
      modal.classList.remove('flex');
      modal.classList.add('hidden');
    }

    function bukaModalHapus(id, nama) {
      document.getElementById('hapusIdAddon').value = id;
      document.getElementById('hapusNamaAddon').innerText = nama;

      const modal = document.getElementById('modalHapus');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }

    function tutupModalHapus() {
      const modal = document.getElementById('modalHapus');
      modal.classList.remove('flex');
      modal.classList.add('hidden');
    }
  </script>

</body>
</html>
