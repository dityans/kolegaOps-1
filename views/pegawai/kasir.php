
<?php
// views/pegawai/kasir.php
// Tampilan Point of Sales (POS) Kasir KolegaOps

$shiftBerjalan = !empty($shiftBerjalan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kasir POS - KolegaOps Warkop Kolega</title>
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

<body class="bg-brand-bgLight text-slate-800 min-h-screen flex overflow-hidden text-sm">

  <?php require_once BASE_PATH . '/views/layouts/sidebar.php'; ?>

  <main class="flex-1 p-6 overflow-y-auto min-h-screen flex flex-col">

    <div class="bg-white px-6 py-4 rounded-xl shadow-sm border border-slate-200 mb-6 flex justify-between items-center">
      <div class="font-medium">
        <span class="font-bold text-slate-900">
          <?= htmlspecialchars($namaKasirLabel ?? 'Kasir') ?>
          <?php if ($shiftBerjalan): ?>
            Shift <?= htmlspecialchars($namaShift ?? '') ?>
          <?php else: ?>
            POS Kasir
          <?php endif; ?>
        </span>
        <span class="text-slate-400 mx-1">•</span>
        <?= htmlspecialchars($tanggalTeks ?? date('d M Y')) ?>
      </div>

      <?php if ($shiftBerjalan): ?>
        <div class="bg-emerald-50 text-emerald-700 px-3 py-1 rounded-full text-xs font-bold border border-emerald-200">
          Shift Aktif
        </div>
      <?php else: ?>
        <div class="bg-slate-100 text-slate-500 px-3 py-1 rounded-full text-xs font-bold border border-slate-200">
          Shift Belum Aktif
        </div>
      <?php endif; ?>
    </div>

    <?php if (!$shiftBerjalan): ?>
      <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 shadow-sm">
        <p class="font-bold text-sm">Shift belum dibuka</p>
        <p class="text-xs mt-1">
          Silakan buka shift melalui dashboard untuk mulai melakukan transaksi.
        </p>
      </div>
    <?php endif; ?>

    <?php if (!empty($pesanSukses)): ?>
      <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold text-xs shadow-sm">
        <?= htmlspecialchars($pesanSukses) ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($pesanError)): ?>
      <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 font-semibold text-xs shadow-sm">
        <?= htmlspecialchars($pesanError) ?>
      </div>
    <?php endif; ?>

    <div
      id="areaPOS"
      class="flex-1 <?= !$shiftBerjalan ? 'opacity-50 grayscale pointer-events-none select-none' : '' ?>"
      <?= !$shiftBerjalan ? 'inert aria-disabled="true"' : '' ?>>

      <div class="grid grid-cols-12 gap-6 min-h-[calc(100vh-150px)]">

        <!-- Katalog Menu -->
        <section class="col-span-7 flex flex-col space-y-4">

          <div class="relative">
            <input
              type="text"
              id="searchInput"
              oninput="filterMenu()"
              placeholder="Cari nama menu..."
              <?= !$shiftBerjalan ? 'disabled' : '' ?>
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pl-11 text-sm focus:outline-none focus:ring-2 focus:ring-brand-navy shadow-sm">

            <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-slate-400">
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/>
                <path d="m21 21-4.34-4.34"/>
              </svg>
            </span>
          </div>

          <div class="flex gap-2 overflow-x-auto pb-1" id="categoryFilter">
            <button
              type="button"
              onclick="setCategory('Semua', this)"
              class="btn-cat px-4 py-2.5 rounded-lg bg-brand-navy text-white text-xs font-bold shadow shrink-0">
              Semua
            </button>

            <?php if (!empty($daftarKategori)): ?>
              <?php foreach ($daftarKategori as $kat): ?>
                <button
                  type="button"
                  onclick="setCategory('<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>', this)"
                  class="btn-cat px-4 py-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 text-xs font-bold shrink-0">
                  <?= htmlspecialchars($kat) ?>
                </button>
              <?php endforeach; ?>
            <?php else: ?>
              <?php
              $kategoriFallback = [
                  'Varian Kopi',
                  'Milk Based',
                  'Hot/Ice',
                  'Snack',
                  'Nakam'
              ];
              ?>

              <?php foreach ($kategoriFallback as $kat): ?>
                <button
                  type="button"
                  onclick="setCategory('<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>', this)"
                  class="btn-cat px-4 py-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 text-xs font-bold shrink-0">
                  <?= htmlspecialchars($kat) ?>
                </button>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <div
            class="grid grid-cols-3 gap-4 overflow-y-auto max-h-[calc(100vh-250px)] pb-6 pr-1"
            id="menuGrid">
          </div>

        </section>

        <!-- Keranjang dan Pembayaran -->
        <section class="col-span-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col h-[calc(100vh-150px)] min-h-[600px]">

          <div class="flex justify-between items-center pb-3 border-b border-slate-200 shrink-0">
            <div>
              <h3 class="font-extrabold text-slate-900 text-base">Keranjang</h3>
              <p class="text-xs text-slate-400 mt-0.5">
                Sesi <?= htmlspecialchars($namaShift ?? 'Belum Dibuka') ?>
                • <?= htmlspecialchars($namaKasirLabel ?? 'Kasir') ?>
              </p>
            </div>

            <span
              id="cartCount"
              class="bg-slate-100 text-slate-700 font-bold text-xs px-3 py-1 rounded-full">
              0 item
            </span>
          </div>

          <div
            class="mt-3 space-y-3 overflow-y-auto flex-1 min-h-[120px] pr-1"
            id="cartList">
          </div>

          <!-- Informasi Pesanan -->
          <div class="border-t border-slate-200 pt-4 mt-3 space-y-3 shrink-0">

            <div>
              <label for="namaCustomerInput" class="block text-xs font-bold text-slate-700 mb-1.5">
                Nama Pelanggan
                <span class="text-slate-400 font-normal">(Opsional)</span>
              </label>

              <input
                type="text"
                id="namaCustomerInput"
                maxlength="100"
                placeholder="Masukkan nama pelanggan"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-brand-navy">
            </div>

            <div>
              <label for="catatanTransaksiInput" class="block text-xs font-bold text-slate-700 mb-1.5">
                Catatan Pesanan
                <span class="text-slate-400 font-normal">(Opsional)</span>
              </label>

              <textarea
                id="catatanTransaksiInput"
                rows="2"
                maxlength="500"
                placeholder="Catatan untuk seluruh pesanan, misalnya pesanan dibungkus atau dipisah..."
                class="w-full resize-none rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-brand-navy"></textarea>
            </div>

          </div>

          <!-- Total Pembayaran -->
          <div class="border-t border-slate-200 pt-4 mt-3 space-y-3 shrink-0">

            <div class="flex justify-between items-center">
              <span class="text-sm font-bold text-slate-600">
                Total Pembayaran
              </span>

              <span
                class="text-2xl font-extrabold text-brand-navy"
                id="totalBayarText">
                Rp 0
              </span>
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">
                Metode Pembayaran
              </label>

              <div class="grid grid-cols-2 gap-2">
                <button
                  type="button"
                  id="btnCash"
                  onclick="setPaymentMethod('Cash')"
                  class="py-2.5 rounded-xl bg-brand-navy text-white text-xs font-bold shadow">
                  Cash
                </button>

                <button
                  type="button"
                  id="btnQris"
                  onclick="setPaymentMethod('QRIS')"
                  class="py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">
                  QRIS
                </button>
              </div>
            </div>

            <div id="cashInputContainer">
              <label
                for="uangDiterimaInput"
                class="block text-xs font-bold text-slate-700 mb-1.5">
                Uang Diterima (Rp)
              </label>

              <input
                type="number"
                id="uangDiterimaInput"
                min="0"
                step="1"
                oninput="hitungKembalian()"
                placeholder="Masukkan nominal uang"
                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold focus:ring-2 focus:ring-brand-navy outline-none">
            </div>

            <div class="flex justify-between items-center text-sm py-1">
              <span class="text-slate-500 font-medium">Kembalian</span>

              <span
                class="font-extrabold text-emerald-600 text-base"
                id="kembalianText">
                Rp 0
              </span>
            </div>

            <button
              type="button"
              id="btnProsesBayar"
              onclick="prosesBayar()"
              disabled
              class="w-full rounded-xl bg-slate-300 py-3.5 text-sm font-bold text-white cursor-not-allowed">
              Bayar
            </button>

          </div>
        </section>

      </div>
    </div>

    <!-- Form Checkout -->
    <form
      id="formCheckout"
      action="index.php?controller=transaksi&action=prosesCheckout"
      method="POST"
      class="hidden">

      <?= csrf_field() ?>

      <input type="hidden" name="items_json" id="inputItemsJson">
      <input type="hidden" name="metode_pembayaran" id="inputMetodePembayaran">
      <input type="hidden" name="nominal_bayar" id="inputNominalBayar">
      <input type="hidden" name="nama_customer" id="inputNamaCustomer">
      <input type="hidden" name="catatan_transaksi" id="inputCatatanTransaksi">

    </form>

    <!-- Modal Kustomisasi Menu -->
    <div
      id="modalKustomisasi"
      class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">

      <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">

        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
          <div>
            <span id="modalMenuKategori" class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">
              Kategori
            </span>

            <h3 id="modalMenuNama" class="font-extrabold text-slate-900 text-lg leading-tight">
              Nama Menu
            </h3>

            <p id="modalMenuHarga" class="text-xs font-bold text-brand-navy mt-0.5">
              Rp 0
            </p>
          </div>

          <button
            type="button"
            onclick="tutupModalKustomisasi()"
            class="text-slate-400 hover:text-slate-600 text-2xl font-bold p-1"
            aria-label="Tutup modal">
            &times;
          </button>
        </div>

        <div class="p-6 overflow-y-auto space-y-5 flex-1 text-xs">

          <div
            id="modalInfoStandar"
            class="hidden p-3 bg-blue-50 border border-blue-200 rounded-xl text-blue-900 text-xs">
            <strong>Menu Standar</strong>
            <p class="mt-1">
              Menu ini tidak memiliki pilihan varian atau add-on. Kamu tetap dapat menambahkan catatan khusus.
            </p>
          </div>

          <div id="modalOpsiContainer" class="space-y-4"></div>

          <div id="modalAddonContainer" class="space-y-3"></div>

          <div>
            <label
              for="modalCatatanItem"
              class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
              Catatan Khusus Item
              <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
            </label>

            <textarea
              id="modalCatatanItem"
              rows="2"
              maxlength="300"
              placeholder="Contoh: Jangan terlalu manis, es batu dipisah, ekstra panas..."
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-800 font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy"></textarea>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-slate-100">
            <span class="text-xs font-bold text-slate-700">Jumlah Pesanan</span>

            <div class="flex items-center space-x-3">
              <button
                type="button"
                onclick="ubahModalQty(-1)"
                class="h-8 w-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-base">
                -
              </button>

              <span
                id="modalQtyDisplay"
                class="font-extrabold text-base text-slate-900 w-6 text-center">
                1
              </span>

              <button
                type="button"
                onclick="ubahModalQty(1)"
                class="h-8 w-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-base">
                +
              </button>
            </div>
          </div>

        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
          <div>
            <p class="text-[10px] text-slate-400 uppercase tracking-wider font-bold">
              Subtotal
            </p>

            <p
              id="modalSubtotalLive"
              class="text-lg font-extrabold text-brand-navy">
              Rp 0
            </p>
          </div>

          <div class="flex items-center space-x-2">
            <button
              type="button"
              onclick="tutupModalKustomisasi()"
              class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-white">
              Batal
            </button>

            <button
              type="button"
              onclick="konfirmasiTambahKeranjang()"
              class="px-5 py-2.5 rounded-xl bg-brand-navy hover:bg-brand-lightNavy text-white font-bold text-xs shadow">
              Masukkan Keranjang
            </button>
          </div>
        </div>

      </div>
    </div>

  </main>

  <script>
    const shiftBerjalan = <?= $shiftBerjalan ? 'true' : 'false' ?>;

    const menuData = <?= json_encode(
        $daftarMenu ?? [],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const mapOpsiMenu = <?= json_encode(
        $mapOpsiMenu ?? [],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const mapAddonMenu = <?= json_encode(
        $mapAddonMenu ?? [],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    let cart = [];
    let currentCategory = 'Semua';
    let paymentMethod = 'Cash';
    let modalActiveItem = null;
    let modalQty = 1;

    function formatRupiah(num) {
      return 'Rp ' + new Intl.NumberFormat('id-ID').format(num || 0);
    }

    function escapeHtml(text) {
      return String(text ?? '').replace(/[&<>"']/g, function(m) {
        return {
          '&': '&amp;',
          '<': '&lt;',
          '>': '&gt;',
          '"': '&quot;',
          "'": '&#039;'
        }[m];
      });
    }

    function getMenuId(item) {
      return parseInt(item.id || item.id_menu, 10);
    }

    function getMenuNama(item) {
      return item.nama || item.nama_menu || 'Menu';
    }

    function getOpsiGrup(idMenu) {
      const data = mapOpsiMenu[idMenu] || [];

      if (Array.isArray(data)) {
        return data;
      }

      return Object.values(data);
    }

    function getAddonList(idMenu) {
      const data = mapAddonMenu[idMenu] || [];

      if (Array.isArray(data)) {
        return data;
      }

      return Object.values(data);
    }

    function renderMenu() {
      const grid = document.getElementById('menuGrid');
      const search = document.getElementById('searchInput').value.toLowerCase().trim();

      grid.innerHTML = '';

      const filtered = (Array.isArray(menuData) ? menuData : []).filter(item => {
        const itemNama = getMenuNama(item).toLowerCase();
        const itemKat = item.kategori || '';

        const matchCat =
          currentCategory === 'Semua' ||
          itemKat.toLowerCase() === currentCategory.toLowerCase();

        return matchCat && itemNama.includes(search);
      });

      if (filtered.length === 0) {
        grid.innerHTML = `
          <div class="col-span-3 text-center py-12 text-slate-400">
            <p class="text-sm font-semibold">Tidak ada menu yang sesuai</p>
            <p class="text-xs mt-1">Coba gunakan kata kunci atau kategori lain.</p>
          </div>
        `;
        return;
      }

      filtered.forEach(item => {
        const itemId = getMenuId(item);
        const itemNama = getMenuNama(item);
        const itemKat = item.kategori || 'Umum';
        const itemHarga = parseFloat(item.harga) || 0;

        const opsiGrup = getOpsiGrup(itemId);
        const addonList = getAddonList(itemId);
        const hasKustomisasi = opsiGrup.length > 0 || addonList.length > 0;

        const card = document.createElement('div');

        card.className =
          'bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between hover:border-brand-navy hover:shadow-md transition cursor-pointer';

        card.onclick = () => bukaModalKustomisasi(itemId);

        card.innerHTML = `
          <div>
            <div class="flex items-center justify-between gap-1">
              <span class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider">
                ${escapeHtml(itemKat)}
              </span>

              ${hasKustomisasi ? `
                <span class="bg-blue-50 text-brand-navy border border-blue-200 text-[10px] font-bold px-1.5 py-0.5 rounded-md">
                  Varian/Add-on
                </span>
              ` : ''}
            </div>

            <h4 class="font-bold text-slate-900 text-sm mt-1 leading-snug">
              ${escapeHtml(itemNama)}
            </h4>
          </div>

          <div class="mt-4 flex items-center justify-between">
            <span class="text-sm font-extrabold text-brand-navy">
              ${formatRupiah(itemHarga)}
            </span>

            <button
              type="button"
              class="h-8 w-8 rounded-lg bg-slate-100 hover:bg-brand-navy hover:text-white flex items-center justify-center text-lg font-bold transition"
              aria-label="Tambah ${escapeHtml(itemNama)}">
              +
            </button>
          </div>
        `;

        card.querySelector('button').onclick = (event) => {
          event.stopPropagation();
          bukaModalKustomisasi(itemId);
        };

        grid.appendChild(card);
      });
    }

    function setCategory(cat, btn) {
      if (!shiftBerjalan) return;

      currentCategory = cat;

      document.querySelectorAll('.btn-cat').forEach(button => {
        button.className =
          'btn-cat px-4 py-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 text-xs font-bold shrink-0';
      });

      btn.className =
        'btn-cat px-4 py-2.5 rounded-lg bg-brand-navy text-white text-xs font-bold shadow shrink-0';

      renderMenu();
    }

    function filterMenu() {
      if (!shiftBerjalan) return;
      renderMenu();
    }

    // Modal kustomisasi menu.
    function bukaModalKustomisasi(id) {
      if (!shiftBerjalan) return;

      const item = menuData.find(m => getMenuId(m) === id);

      if (!item) return;

      modalActiveItem = item;
      modalQty = 1;

      const itemId = getMenuId(item);
      const opsiGrup = getOpsiGrup(itemId);
      const addonList = getAddonList(itemId);

      document.getElementById('modalMenuKategori').innerText =
        item.kategori || 'Menu';

      document.getElementById('modalMenuNama').innerText =
        getMenuNama(item);

      document.getElementById('modalMenuHarga').innerText =
        formatRupiah(parseFloat(item.harga) || 0) + ' / porsi dasar';

      document.getElementById('modalCatatanItem').value = '';
      document.getElementById('modalQtyDisplay').innerText = '1';

      const infoStandar = document.getElementById('modalInfoStandar');

      infoStandar.classList.toggle(
        'hidden',
        opsiGrup.length > 0 || addonList.length > 0
      );

      // Render pilihan varian.
      const opsiContainer = document.getElementById('modalOpsiContainer');
      opsiContainer.innerHTML = '';

      if (opsiGrup.length > 0) {
        opsiGrup.forEach(grup => {
          const div = document.createElement('div');
          div.className = 'space-y-1.5';

          const label = document.createElement('label');
          label.className = 'block text-xs font-bold text-slate-700';
          label.innerHTML = `
            ${escapeHtml(grup.grup_opsi || 'Varian')}
            <span class="text-slate-400 font-normal text-[11px]">(Pilih 1)</span>
          `;

          const select = document.createElement('select');
          select.className =
            'modal-opsi-select w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy';

          select.setAttribute('data-grup', grup.grup_opsi || 'Varian');
          select.onchange = hitungModalLive;

          let hasDefault = false;

          (grup.opsi || []).forEach(opt => {
            const option = document.createElement('option');

            option.value = opt.id_opsi;
            option.setAttribute('data-nama', opt.nama_opsi);
            option.setAttribute('data-harga', opt.tambahan_harga || 0);

            const hargaTambahan = Number(opt.tambahan_harga) > 0
              ? ` (+${formatRupiah(opt.tambahan_harga)})`
              : '';

            option.textContent = `${opt.nama_opsi}${hargaTambahan}`;

            if (opt.is_default && !hasDefault) {
              option.selected = true;
              hasDefault = true;
            }

            select.appendChild(option);
          });

          div.appendChild(label);
          div.appendChild(select);
          opsiContainer.appendChild(div);
        });

        opsiContainer.classList.remove('hidden');
      } else {
        opsiContainer.classList.add('hidden');
      }

      // Render add-on.
      const addonContainer = document.getElementById('modalAddonContainer');
      addonContainer.innerHTML = '';

      if (addonList.length > 0) {
        const header = document.createElement('div');

        header.className = 'flex justify-between items-center mb-1';
        header.innerHTML = `
          <span class="text-xs font-bold text-slate-700">Add-On / Topping</span>
          <span class="text-[11px] text-slate-400">Bisa pilih lebih dari satu</span>
        `;

        addonContainer.appendChild(header);

        const listDiv = document.createElement('div');
        listDiv.className = 'grid grid-cols-1 gap-2';

        addonList.forEach(addon => {
          const stokCukup = addon.stok_cukup !== false &&
            addon.stok_cukup !== 0 &&
            addon.stok_cukup !== '0';

          const label = document.createElement('label');

          label.className = `
            flex items-center justify-between p-3 rounded-xl border transition
            ${stokCukup
              ? 'bg-slate-50 border-slate-200 hover:border-brand-navy cursor-pointer'
              : 'bg-slate-100 border-slate-200 opacity-60 cursor-not-allowed'}
          `;

          const hargaTeks = Number(addon.harga) > 0
            ? '+' + formatRupiah(addon.harga)
            : 'Gratis';

          const stokBadge = !stokCukup
            ? '<span class="text-[10px] font-bold text-red-500 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full ml-2">Stok Habis</span>'
            : '';

          label.innerHTML = `
            <div class="flex items-center gap-3">
              <input
                type="checkbox"
                class="modal-addon-checkbox h-4 w-4 rounded border-slate-300 text-brand-navy focus:ring-brand-navy"
                value="${escapeHtml(addon.id_addon)}"
                data-nama="${escapeHtml(addon.nama_addon)}"
                data-harga="${Number(addon.harga) || 0}"
                ${!stokCukup ? 'disabled' : ''}
                onchange="hitungModalLive()">

              <span class="text-xs font-bold text-slate-800">
                ${escapeHtml(addon.nama_addon)}
              </span>

              ${stokBadge}
            </div>

            <span class="text-xs font-extrabold text-brand-navy">
              ${hargaTeks}
            </span>
          `;

          listDiv.appendChild(label);
        });

        addonContainer.appendChild(listDiv);
        addonContainer.classList.remove('hidden');
      } else {
        addonContainer.classList.add('hidden');
      }

      hitungModalLive();

      const modal = document.getElementById('modalKustomisasi');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }

    function tutupModalKustomisasi() {
      const modal = document.getElementById('modalKustomisasi');

      modal.classList.remove('flex');
      modal.classList.add('hidden');

      modalActiveItem = null;
    }

    function ubahModalQty(delta) {
      modalQty = Math.max(1, modalQty + delta);

      document.getElementById('modalQtyDisplay').innerText = modalQty;

      hitungModalLive();
    }

    function hitungModalLive() {
      if (!modalActiveItem) return;

      const basePrice = parseFloat(modalActiveItem.harga) || 0;
      let totalTambahan = 0;

      document.querySelectorAll('.modal-opsi-select').forEach(select => {
        const option = select.options[select.selectedIndex];

        if (option) {
          totalTambahan += parseFloat(option.getAttribute('data-harga')) || 0;
        }
      });

      document.querySelectorAll('.modal-addon-checkbox:checked').forEach(checkbox => {
        totalTambahan += parseFloat(checkbox.getAttribute('data-harga')) || 0;
      });

      const subtotal = (basePrice + totalTambahan) * modalQty;

      document.getElementById('modalSubtotalLive').innerText =
        formatRupiah(subtotal);
    }

    function konfirmasiTambahKeranjang() {
      if (!modalActiveItem) return;

      const itemId = getMenuId(modalActiveItem);
      const basePrice = parseFloat(modalActiveItem.harga) || 0;

      let totalTambahan = 0;

      const selectedOpsi = [];
      const opsiIds = [];

      document.querySelectorAll('.modal-opsi-select').forEach(select => {
        const option = select.options[select.selectedIndex];

        if (!option) return;

        const idOpsi = parseInt(option.value, 10);
        const hargaOpsi = parseFloat(option.getAttribute('data-harga')) || 0;
        const namaOpsi = option.getAttribute('data-nama') || option.textContent;
        const grup = select.getAttribute('data-grup') || 'Varian';

        totalTambahan += hargaOpsi;
        opsiIds.push(idOpsi);

        selectedOpsi.push({
          id_opsi: idOpsi,
          grup_opsi: grup,
          nama_opsi: namaOpsi,
          tambahan_harga: hargaOpsi
        });
      });

      const selectedAddons = [];
      const addonIds = [];

      document.querySelectorAll('.modal-addon-checkbox:checked').forEach(checkbox => {
        const idAddon = parseInt(checkbox.value, 10);
        const hargaAddon = parseFloat(checkbox.getAttribute('data-harga')) || 0;
        const namaAddon = checkbox.getAttribute('data-nama') || '';

        totalTambahan += hargaAddon;
        addonIds.push(idAddon);

        selectedAddons.push({
          id_addon: idAddon,
          nama_addon: namaAddon,
          harga: hargaAddon
        });
      });

      const catatan = document.getElementById('modalCatatanItem').value.trim();
      const hargaSatuan = basePrice + totalTambahan;

      // Kunci berdasarkan kombinasi pilihan dan catatan.
      const itemKey = JSON.stringify({
        id: itemId,
        opsi: [...opsiIds].sort((a, b) => a - b),
        addon: [...addonIds].sort((a, b) => a - b),
        catatan: catatan
      });

      const existingItem = cart.find(item => item.key === itemKey);

      if (existingItem) {
        existingItem.qty += modalQty;
      } else {
        cart.push({
          key: itemKey,
          id: itemId,
          id_menu: itemId,
          nama: getMenuNama(modalActiveItem),
          kategori: modalActiveItem.kategori || 'Umum',
          harga_dasar: basePrice,
          harga_satuan: hargaSatuan,
          harga: hargaSatuan,
          qty: modalQty,
          opsi: selectedOpsi,
          opsi_ids: opsiIds,
          addon: selectedAddons,
          addon_ids: addonIds,
          catatan: catatan
        });
      }

      tutupModalKustomisasi();
      renderCart();
    }

    function ubahCartQty(index, delta) {
      if (!shiftBerjalan) return;

      const item = cart[index];

      if (!item) return;

      item.qty += delta;

      if (item.qty <= 0) {
        cart.splice(index, 1);
      }

      renderCart();
    }

    function renderCart() {
      const container = document.getElementById('cartList');
      const cartCount = document.getElementById('cartCount');

      container.innerHTML = '';

      if (cart.length === 0) {
        container.innerHTML = `
          <div class="text-center py-10 text-slate-400">
            <p class="text-sm font-semibold">Keranjang masih kosong</p>
            <p class="text-[11px] mt-1">
              Pilih menu di sebelah kiri untuk menambahkan pesanan.
            </p>
          </div>
        `;

        cartCount.innerText = '0 item';
        updateTotal(0);
        return;
      }

      let totalItems = 0;
      let totalHarga = 0;

      cart.forEach((item, index) => {
        totalItems += item.qty;
        totalHarga += item.harga_satuan * item.qty;

        const element = document.createElement('div');

        element.className =
          'flex justify-between items-start p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs gap-2';

        const opsiRingkasan = (item.opsi || []).map(option => {
          const hargaTeks = option.tambahan_harga > 0
            ? ` (+${formatRupiah(option.tambahan_harga)})`
            : '';

          return `${escapeHtml(option.grup_opsi)}: ${escapeHtml(option.nama_opsi)}${hargaTeks}`;
        }).join(' • ');

        const addonRingkasan = (item.addon || []).map(addon => {
          const hargaTeks = addon.harga > 0
            ? ` (+${formatRupiah(addon.harga)})`
            : '';

          return `${escapeHtml(addon.nama_addon)}${hargaTeks}`;
        }).join(', ');

        element.innerHTML = `
          <div class="flex-1 min-w-0">
            <p class="font-bold text-slate-800 text-sm leading-snug">
              ${escapeHtml(item.nama)}
            </p>

            ${opsiRingkasan ? `
              <p class="text-[11px] text-slate-600 font-medium mt-1">
                <span class="font-bold">Varian:</span> ${opsiRingkasan}
              </p>
            ` : ''}

            ${addonRingkasan ? `
              <p class="text-[11px] text-blue-700 font-medium mt-1">
                <span class="font-bold">Add-on:</span> ${addonRingkasan}
              </p>
            ` : ''}

            ${item.catatan ? `
              <p class="text-[11px] text-amber-700 mt-1 break-words">
                <span class="font-bold">Catatan:</span>
                ${escapeHtml(item.catatan)}
              </p>
            ` : ''}

            <p class="text-[11px] text-slate-400 mt-1">
              ${formatRupiah(item.harga_satuan)} / porsi
            </p>
          </div>

          <div class="flex items-center gap-1.5 shrink-0">
            <button
              type="button"
              data-index="${index}"
              data-delta="-1"
              class="btn-cart-qty h-7 w-7 rounded-md bg-white border border-slate-300 font-bold text-slate-600 hover:bg-slate-100">
              -
            </button>

            <span class="font-bold text-sm text-slate-800 w-5 text-center">
              ${item.qty}
            </span>

            <button
              type="button"
              data-index="${index}"
              data-delta="1"
              class="btn-cart-qty h-7 w-7 rounded-md bg-white border border-slate-300 font-bold text-slate-600 hover:bg-slate-100">
              +
            </button>
          </div>

          <div class="font-extrabold text-xs text-slate-900 min-w-[75px] text-right">
            ${formatRupiah(item.harga_satuan * item.qty)}
          </div>
        `;

        element.querySelectorAll('.btn-cart-qty').forEach(button => {
          button.addEventListener('click', function() {
            ubahCartQty(
              parseInt(this.dataset.index, 10),
              parseInt(this.dataset.delta, 10)
            );
          });
        });

        container.appendChild(element);
      });

      cartCount.innerText = `${totalItems} item`;

      updateTotal(totalHarga);
    }

    function updateTotal(total) {
      document.getElementById('totalBayarText').innerText =
        formatRupiah(total);

      hitungKembalian();
    }

    function setPaymentMethod(method) {
      if (!shiftBerjalan) return;

      paymentMethod = method;

      const btnCash = document.getElementById('btnCash');
      const btnQris = document.getElementById('btnQris');
      const cashContainer = document.getElementById('cashInputContainer');

      if (method === 'Cash') {
        btnCash.className =
          'py-2.5 rounded-xl bg-brand-navy text-white text-xs font-bold shadow';

        btnQris.className =
          'py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold';

        cashContainer.style.display = 'block';
      } else {
        btnQris.className =
          'py-2.5 rounded-xl bg-brand-navy text-white text-xs font-bold shadow';

        btnCash.className =
          'py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold';

        cashContainer.style.display = 'none';
      }

      hitungKembalian();
    }

    function hitungKembalian() {
      const total = cart.reduce(
        (sum, item) => sum + item.harga_satuan * item.qty,
        0
      );

      const buttonBayar = document.getElementById('btnProsesBayar');
      const kembalianText = document.getElementById('kembalianText');

      if (!shiftBerjalan || total <= 0) {
        buttonBayar.disabled = true;

        buttonBayar.className =
          'w-full rounded-xl bg-slate-300 py-3.5 text-sm font-bold text-white cursor-not-allowed';

        buttonBayar.innerText = 'Bayar';
        kembalianText.innerText = 'Rp 0';

        return;
      }

      if (paymentMethod === 'QRIS') {
        buttonBayar.disabled = false;

        buttonBayar.className =
          'w-full rounded-xl bg-brand-navy py-3.5 text-sm font-bold text-white shadow-md hover:bg-brand-lightNavy cursor-pointer';

        buttonBayar.innerText = `Bayar QRIS · ${formatRupiah(total)}`;
        kembalianText.innerText = 'Rp 0 (Nontunai)';

        return;
      }

      const uangDiterima =
        parseInt(document.getElementById('uangDiterimaInput').value, 10) || 0;

      const kembalian = uangDiterima - total;

      if (uangDiterima >= total) {
        buttonBayar.disabled = false;

        buttonBayar.className =
          'w-full rounded-xl bg-brand-navy py-3.5 text-sm font-bold text-white shadow-md hover:bg-brand-lightNavy cursor-pointer';

        buttonBayar.innerText = `Bayar Cash · ${formatRupiah(total)}`;
        kembalianText.innerText = formatRupiah(kembalian);
      } else {
        buttonBayar.disabled = true;

        buttonBayar.className =
          'w-full rounded-xl bg-slate-300 py-3.5 text-sm font-bold text-white cursor-not-allowed';

        buttonBayar.innerText =
          `Uang Kurang ${formatRupiah(Math.abs(kembalian))}`;

        kembalianText.innerText = 'Rp 0';
      }
    }

    function prosesBayar() {
      if (!shiftBerjalan) return;

      if (cart.length === 0) {
        alert('Keranjang masih kosong.');
        return;
      }

      const total = cart.reduce(
        (sum, item) => sum + item.harga_satuan * item.qty,
        0
      );

      const uangDiterima =
        parseInt(document.getElementById('uangDiterimaInput').value, 10) || 0;

      if (paymentMethod === 'Cash' && uangDiterima < total) {
        alert('Uang diterima kurang dari total pembayaran.');
        return;
      }

      // Siapkan data pesanan untuk dikirim ke controller.
      const itemsCheckout = cart.map(item => ({
        id_menu: item.id_menu,
        jumlah: item.qty,
        opsi_ids: item.opsi_ids,
        addon_ids: item.addon_ids,
        catatan: item.catatan
      }));

      document.getElementById('inputItemsJson').value =
        JSON.stringify(itemsCheckout);

      document.getElementById('inputMetodePembayaran').value =
        paymentMethod === 'QRIS' ? 'qris' : 'tunai';

      document.getElementById('inputNominalBayar').value =
        paymentMethod === 'QRIS' ? total : uangDiterima;

      document.getElementById('inputNamaCustomer').value =
        document.getElementById('namaCustomerInput').value.trim();

      document.getElementById('inputCatatanTransaksi').value =
        document.getElementById('catatanTransaksiInput').value.trim();

      document.getElementById('formCheckout').submit();
    }

    // Inisialisasi POS.
    renderMenu();
    renderCart();
  </script>

</body>
</html>
