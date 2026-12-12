<?php
// views/pegawai/kasir.php
// Tampilan Point of Sales (POS) Kasir KolegaOps
// Alur: Keranjang → Modal Checkout/Pembayaran → Modal Struk Visual + Cetak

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

  <style>
    /* =====================================================
       PRINT STYLES — Hanya area struk yang tercetak
    ===================================================== */
    @media print {
      body > *:not(#printArea) { display: none !important; }
      #printArea {
        display: block !important;
        position: fixed;
        inset: 0;
        background: white;
        z-index: 9999;
        padding: 16px;
        font-family: 'Courier New', Courier, monospace;
        font-size: 11px;
        color: #000;
      }
      #printArea * { color: #000 !important; border-color: #000 !important; }
      .no-print { display: none !important; }
    }

    @media screen {
      #printArea { display: none; }
    }
  </style>
</head>

<body class="bg-brand-bgLight text-slate-800 min-h-screen flex overflow-hidden text-sm">

  <?php require_once BASE_PATH . '/views/layouts/sidebar.php'; ?>

  <main class="flex-1 p-6 overflow-y-auto min-h-screen flex flex-col">

    <!-- Header POS -->
    <div class="bg-white px-6 py-4 rounded-xl shadow-sm border border-slate-200 mb-6 flex justify-between items-center text-sm">
      <div class="font-medium">
        <span class="font-bold text-slate-900">
          <?= htmlspecialchars($namaKasirLabel ?? 'Kasir') ?>
          <?php if ($shiftBerjalan): ?>
            Shift <?= htmlspecialchars($namaShift) ?>
          <?php else: ?>
            POS Kasir
          <?php endif; ?>
        </span>
        • <?= htmlspecialchars($tanggalTeks ?? date('d M Y')) ?>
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

    <!-- Notifikasi Shift Belum Dibuka -->
    <?php if (!$shiftBerjalan): ?>
      <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 flex items-start gap-3 shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-triangle-exclamation-point preview-icon">
          <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>
        </svg>
        <div>
          <p class="font-bold text-sm">Shift belum dibuka</p>
          <p class="text-xs mt-1">
            Silakan buka shift melalui dashboard untuk mulai melakukan transaksi.
          </p>
        </div>
      </div>
    <?php endif; ?>

    <!-- Flash messages (fallback dari redirect) -->
    <?php if (!empty($pesanSukses)): ?>
      <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold text-xs flex items-center gap-3 shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-circle-check preview-icon">
          <circle cx="12" cy="12" r="10"/><path d="m16 9-5.5 5.5L8 12"/>
        </svg>
        <span><?= htmlspecialchars($pesanSukses) ?></span>
      </div>
    <?php endif; ?>

    <?php if (!empty($pesanError)): ?>
      <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 font-semibold text-xs flex items-center gap-3 shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-triangle-exclamation-point preview-icon">
          <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>
        </svg>
        <span><?= htmlspecialchars($pesanError) ?></span>
      </div>
    <?php endif; ?>

    <!-- =====================================================
         AREA UTAMA POS
    ===================================================== -->
    <div
      id="areaPOS"
      class="flex-1 <?= !$shiftBerjalan ? 'opacity-50 grayscale pointer-events-none select-none' : '' ?>"
      <?= !$shiftBerjalan ? 'inert aria-disabled="true"' : '' ?>>

      <div class="grid grid-cols-12 gap-6 h-full">

        <!-- ============================================
             KOLOM KIRI: Katalog Menu
        ============================================ -->
        <div class="col-span-7 space-y-4 flex flex-col">

          <!-- Search -->
          <div class="relative">
            <input
              type="text"
              id="searchInput"
              onkeyup="filterMenu()"
              placeholder="Cari nama menu..."
              <?= !$shiftBerjalan ? 'disabled' : '' ?>
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm pl-11 focus:outline-none focus:ring-2 focus:ring-brand-navy shadow-sm">

            <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-slate-400 text-base">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m21 21-4.34-4.34"/>
                <circle cx="11" cy="11" r="8"/>
              </svg>
            </span>
          </div>

          <!-- Filter Kategori -->
          <div class="flex space-x-2 overflow-x-auto pb-1" id="categoryFilter">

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
              <?php foreach (['Varian Kopi', 'Milk Based', 'Hot/Ice', 'Snack', 'Nakam'] as $kat): ?>
                <button
                  type="button"
                  onclick="setCategory('<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>', this)"
                  class="btn-cat px-4 py-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 text-xs font-bold shrink-0">
                  <?= htmlspecialchars($kat) ?>
                </button>
              <?php endforeach; ?>
            <?php endif; ?>

          </div>

          <!-- Grid Menu -->
          <div
            class="grid grid-cols-3 gap-4 overflow-y-auto max-h-[calc(100vh-250px)] pb-6 pr-1"
            id="menuGrid">
          </div>

        </div>

        <!-- ============================================
              KOLOM KANAN: Panel Keranjang
        ============================================ -->
        <div class="col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col h-[calc(100vh-140px)]">

          <!-- Header Keranjang -->
          <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center shrink-0">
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

          <!-- Daftar Item Keranjang (Scrollable) -->
          <div
            class="flex-1 overflow-y-auto px-4 py-3 space-y-2.5 min-h-0"
            id="cartList">

            <div class="text-center py-16 text-slate-400" id="cartEmpty">
              <p class="text-xs font-semibold mt-2">Keranjang masih kosong</p>
              <p class="text-[11px] text-slate-400 mt-1">Pilih menu di sebelah kiri untuk menambahkan pesanan</p>
            </div>

          </div>

          <!-- Footer: Ringkasan & Tombol Checkout -->
          <div class="px-5 py-4 border-t border-slate-200 bg-white shrink-0 space-y-3">

            <!-- Ringkasan Total -->
            <div class="flex justify-between items-center">
              <div>
                <p class="text-[11px] text-slate-400 font-medium">Jumlah item</p>
                <p id="cartSummaryItems" class="text-xs font-bold text-slate-700">0 item</p>
              </div>
              <div class="text-right">
                <p class="text-[11px] text-slate-400 font-medium">Total Pembayaran</p>
                <p id="totalBayarText" class="text-2xl font-extrabold text-brand-navy">Rp 0</p>
              </div>
            </div>

            <!-- Tombol Checkout -->
            <button
              type="button"
              id="btnCheckout"
              onclick="bukaModalCheckout()"
              disabled
              class="w-full rounded-xl bg-slate-300 py-3.5 text-sm font-bold text-white cursor-not-allowed transition-all duration-200 flex items-center justify-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-cart-plus preview-icon">
                <path d="M16 5h6"/><path d="M19 2v6"/><path d="m2.05 2.05 1.099-.028a1 1 0 011.008.815l2.69 14.347A1 1 0 007.83 18H18"/><path d="M4.564 5H12"/><path d="M6.25 14h12.712a2 2 0 001.991-1.57l.172-1.041"/><circle cx="18" cy="20" r="2"/><circle cx="8" cy="20" r="2"/>
              </svg>
              <span>Checkout</span>
            </button>

          </div>
        </div>

      </div>
    </div>

    <!-- =====================================================
         CSRF TOKEN (untuk AJAX)
    ===================================================== -->
    <input type="hidden" id="csrfToken" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- =====================================================
         MODAL 1: KUSTOMISASI PESANAN (Opsi, Add-On, Catatan)
    ===================================================== -->
    <div id="modalKustomisasi" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
      <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">

        <!-- Header -->
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
          <div>
            <span id="modalMenuKategori" class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Kategori</span>
            <h3 id="modalMenuNama" class="font-extrabold text-slate-900 text-lg leading-tight">Nama Menu</h3>
            <p id="modalMenuHarga" class="text-xs font-bold text-brand-navy mt-0.5">Rp 0</p>
          </div>
          <button type="button" onclick="tutupModalKustomisasi()" class="text-slate-400 hover:text-slate-600 text-2xl font-bold cursor-pointer p-1">&times;</button>
        </div>

        <!-- Body Scrollable -->
        <div class="p-6 overflow-y-auto space-y-5 flex-1 text-xs">
          <div id="modalInfoStandar" class="hidden p-3 bg-blue-50 border border-blue-200 rounded-xl text-blue-900 text-xs">
            Menu ini tidak memiliki pilihan varian atau add-on. Anda dapat menambahkan catatan khusus bila diperlukan.
          </div>

          <div id="modalOpsiContainer" class="space-y-4"></div>
          <div id="modalAddonContainer" class="space-y-3"></div>

          <!-- Catatan Item -->
          <div>
            <label for="modalCatatanItem" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
              Catatan Khusus Item (Opsional)
            </label>
            <textarea id="modalCatatanItem" rows="2"
                      placeholder="Contoh: Jangan terlalu manis, es batu dipisah, ekstra panas..."
                      class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-800 font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy"></textarea>
          </div>

          <!-- Qty Selector -->
          <div class="flex items-center justify-between pt-3 border-t border-slate-100">
            <span class="text-xs font-bold text-slate-700">Jumlah Pesanan</span>
            <div class="flex items-center space-x-3">
              <button type="button" onclick="ubahModalQty(-1)"
                      class="h-8 w-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-base flex items-center justify-center cursor-pointer transition">-</button>
              <span id="modalQtyDisplay" class="font-extrabold text-base text-slate-900 w-6 text-center">1</span>
              <button type="button" onclick="ubahModalQty(1)"
                      class="h-8 w-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-base flex items-center justify-center cursor-pointer transition">+</button>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
          <div>
            <p class="text-[10px] text-slate-400 uppercase tracking-wider font-bold">Subtotal</p>
            <p id="modalSubtotalLive" class="text-lg font-extrabold text-brand-navy">Rp 0</p>
          </div>
          <div class="flex items-center space-x-2">
            <button type="button" onclick="tutupModalKustomisasi()"
                    class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-white transition cursor-pointer">
              Batal
            </button>
            <button type="button" onclick="konfirmasiTambahKeranjang()"
                    class="px-5 py-2.5 rounded-xl bg-brand-navy hover:bg-brand-lightNavy text-white font-bold text-xs shadow transition cursor-pointer flex items-center gap-1.5">
              <span>+ Masukkan Keranjang</span>
            </button>
          </div>
        </div>

      </div>
    </div>

    <!-- =====================================================
         MODAL 2: CHECKOUT / PEMBAYARAN
    ===================================================== -->
    <div id="modalCheckout" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
      <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[95vh]">

        <!-- Header -->
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
          <div>
            <h3 class="font-extrabold text-slate-900 text-base">Checkout & Pembayaran</h3>
            <p class="text-xs text-slate-400 mt-0.5">Konfirmasi pesanan sebelum diproses</p>
          </div>
          <button type="button" onclick="tutupModalCheckout()"
                  class="text-slate-400 hover:text-slate-600 text-2xl font-bold cursor-pointer p-1">&times;</button>
        </div>

        <!-- Body Scrollable -->
        <div class="overflow-y-auto flex-1 p-6 space-y-5">

          <!-- Error banner (muncul jika gagal) -->
          <div id="checkoutErrorBanner" class="hidden bg-red-50 border border-red-200 rounded-xl p-3.5 text-xs text-red-700 font-medium flex items-start gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-triangle-exclamation-point preview-icon">
              <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>
            </svg>
            <span id="checkoutErrorText"></span>
          </div>

          <!-- Nama Pelanggan -->
          <div>
            <label for="inputNamaCustomer" class="block text-xs font-bold text-slate-700 mb-1.5">
              Nama Pelanggan <span class="text-slate-400 font-normal">(opsional)</span>
            </label>
            <input
              type="text"
              id="inputNamaCustomer"
              placeholder="Pelanggan Umum"
              maxlength="100"
              class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-brand-navy">
          </div>

          <!-- Ringkasan Tagihan -->
          <div class="bg-slate-50 rounded-xl p-4 space-y-2 text-xs border border-slate-200">
            <p class="font-bold text-slate-700 text-[11px] uppercase tracking-wider mb-1">Ringkasan Tagihan</p>
            <div id="checkoutItemSummary" class="space-y-1 max-h-32 overflow-y-auto pr-1"></div>
            <div class="border-t border-slate-200 pt-2 space-y-1">
              <div class="flex justify-between text-slate-500">
                <span>Subtotal (<span id="checkoutJumlahItem">0</span> item)</span>
                <span id="checkoutSubtotal">Rp 0</span>
              </div>
              <div id="checkoutDiskonRow" class="hidden flex justify-between text-emerald-600">
                <span>Diskon</span>
                <span id="checkoutDiskon">- Rp 0</span>
              </div>
              <div class="flex justify-between font-extrabold text-slate-900 text-sm pt-1 border-t border-slate-200">
                <span>Total</span>
                <span id="checkoutTotal" class="text-brand-navy">Rp 0</span>
              </div>
            </div>
          </div>

          <!-- Metode Pembayaran -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Metode Pembayaran</label>
            <div class="grid grid-cols-2 gap-2">
              <button type="button" id="checkoutBtnCash" onclick="setCheckoutMethod('tunai')"
                      class="py-2.5 rounded-xl bg-brand-navy text-white text-xs font-bold shadow flex items-center justify-center gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-banknote preview-icon">
                  <rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>
                </svg> Cash
              </button>
              <button type="button" id="checkoutBtnQris" onclick="setCheckoutMethod('qris')"
                      class="py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-qr-code preview-icon">
                  <rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M21 21v.01"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M3 12h.01"/><path d="M12 3h.01"/><path d="M12 16v.01"/><path d="M16 12h1"/><path d="M21 12v.01"/><path d="M12 21v-1"/>
                </svg> QRIS
              </button>
            </div>
          </div>

          <!-- Input Cash -->
          <div id="checkoutCashSection">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Uang Diterima (Rp)</label>
            <input
              type="number"
              id="checkoutUangDiterima"
              oninput="hitungCheckoutKembalian()"
              placeholder="0"
              min="0"
              class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold focus:ring-2 focus:ring-brand-navy outline-none">

            <!-- Nominal Cepat -->
            <div class="flex flex-wrap gap-1.5 mt-2" id="nominalCepat">
              <button type="button" onclick="setNominalCepat('pas')"
                      class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition">
                Uang Pas
              </button>
              <button type="button" onclick="setNominalCepat(10000)"
                      class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition">
                Rp 10.000
              </button>
              <button type="button" onclick="setNominalCepat(20000)"
                      class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition">
                Rp 20.000
              </button>
              <button type="button" onclick="setNominalCepat(50000)"
                      class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition">
                Rp 50.000
              </button>
              <button type="button" onclick="setNominalCepat(100000)"
                      class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition">
                Rp 100.000
              </button>
            </div>

            <div class="flex justify-between items-center mt-3 py-2.5 px-4 bg-emerald-50 rounded-xl border border-emerald-200">
              <span class="text-xs text-emerald-700 font-semibold">Kembalian</span>
              <span id="checkoutKembalian" class="font-extrabold text-emerald-700 text-sm">Rp 0</span>
            </div>
          </div>

          <!-- QRIS info -->
          <div id="checkoutQrisSection" class="hidden bg-blue-50 border border-blue-200 rounded-xl p-4 text-xs text-blue-800">
            <div class="flex items-center gap-2 font-bold mb-1">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-qr-code preview-icon">
                <rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M21 21v.01"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M3 12h.01"/><path d="M12 3h.01"/><path d="M12 16v.01"/><path d="M16 12h1"/><path d="M21 12v.01"/><path d="M12 21v-1"/>
              </svg>
              <span>Pembayaran QRIS</span>
            </div>
            <p>Nominal bayar otomatis disesuaikan dengan total tagihan.</p>
          </div>

        </div>

        <!-- Footer Tombol Aksi -->
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex gap-2.5">
          <button type="button" onclick="tutupModalCheckout()"
                  class="flex-1 py-3 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-white transition cursor-pointer">
            ← Kembali
          </button>
          <button type="button" id="btnBayar" onclick="prosesBayar()"
                  disabled
                  class="flex-2 basis-2/3 py-3 rounded-xl bg-slate-300 text-white font-bold text-xs cursor-not-allowed transition-all duration-200 flex items-center justify-center gap-1.5">
            <span id="btnBayarLabel">Bayar</span>
          </button>
        </div>

      </div>
    </div>

    <!-- =====================================================
         MODAL 3: STRUK VISUAL + CETAK
    ===================================================== -->
    <div id="modalStruk" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
      <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[95vh]">

        <!-- Header Struk Modal -->
        <div class="bg-brand-darkNavy text-white px-6 py-4 flex justify-between items-center shrink-0">
          <div>
            <h3 class="font-extrabold text-base">Struk Transaksi</h3>
            <p id="strukKode" class="text-xs text-blue-300 font-mono mt-0.5">-</p>
          </div>
          <button type="button" onclick="tutupModalStruk()"
                  class="text-slate-300 hover:text-white font-bold text-2xl leading-none cursor-pointer focus:outline-none">&times;</button>
        </div>

        <!-- Isi Struk (Scrollable) -->
        <div class="flex-1 overflow-y-auto p-5 space-y-3 font-mono text-xs" id="strukBody">

          <!-- Header struk -->
          <div class="text-center pb-3 border-b border-dashed border-slate-300">
            <h4 class="font-extrabold text-sm text-slate-900">WARKOP KOLEGA</h4>
            <p class="text-[10px] text-slate-500">KolegaOps POS System</p>
          </div>

          <!-- Info Transaksi -->
          <div class="border-b border-dashed border-slate-300 pb-3 text-[11px] text-slate-600 space-y-1">
            <div class="flex justify-between">
              <span>No:</span>
              <span id="strukNoTrx" class="font-bold text-slate-800">-</span>
            </div>
            <div class="flex justify-between">
              <span>Waktu:</span>
              <span id="strukWaktu">-</span>
            </div>
            <div class="flex justify-between">
              <span>Kasir / Shift:</span>
              <span id="strukKasirShift">-</span>
            </div>
            <div class="flex justify-between">
              <span>Pelanggan:</span>
              <span id="strukPelanggan">Umum</span>
            </div>
            <div class="flex justify-between">
              <span>Metode:</span>
              <span id="strukMetode" class="font-bold">-</span>
            </div>
          </div>

          <!-- Daftar Item -->
          <div id="strukItems" class="space-y-2 border-b border-dashed border-slate-300 pb-3 text-[11px]"></div>

          <!-- Ringkasan Pembayaran -->
          <div class="space-y-1 text-xs">
            <div id="strukSubtotalRow" class="hidden flex justify-between text-slate-600">
              <span>Subtotal:</span>
              <span id="strukSubtotal">Rp 0</span>
            </div>
            <div id="strukDiskonRow" class="hidden flex justify-between text-emerald-600">
              <span>Diskon:</span>
              <span id="strukDiskon">- Rp 0</span>
            </div>
            <div class="flex justify-between font-bold text-slate-900">
              <span>TOTAL:</span>
              <span id="strukTotal">Rp 0</span>
            </div>
            <div class="flex justify-between text-slate-600">
              <span>Diterima:</span>
              <span id="strukDiterima">Rp 0</span>
            </div>
            <div class="flex justify-between text-emerald-700 font-bold">
              <span>Kembalian:</span>
              <span id="strukKembalian">Rp 0</span>
            </div>
          </div>

          <!-- Footer Struk -->
          <div class="text-center pt-3 text-[10px] text-slate-400 border-t border-dashed border-slate-200">
            Terima kasih atas kunjungan Anda di Warkop Kolega!
          </div>

        </div>

        <!-- Tombol Aksi Struk -->
        <div class="px-5 py-4 bg-slate-50 border-t border-slate-100 flex gap-2.5 shrink-0">
          <button type="button" onclick="cetakStruk()"
                  class="flex-1 bg-brand-navy hover:bg-brand-lightNavy text-white px-4 py-2.5 rounded-xl font-bold text-xs transition cursor-pointer flex items-center justify-center gap-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-printer preview-icon">
              <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/>
            </svg>
            <span>Cetak Struk</span>
          </button>
          <button type="button" onclick="selesaiTransaksi()"
                  class="flex-1 border border-slate-300 hover:bg-white text-slate-700 px-4 py-2.5 rounded-xl font-bold text-xs transition cursor-pointer">
            Transaksi Baru
          </button>
        </div>

      </div>
    </div>

  </main>

  <!-- =====================================================
       PRINT AREA (hanya tampil saat window.print())
  ===================================================== -->
  <div id="printArea" aria-hidden="true"></div>

  <!-- =====================================================
       JAVASCRIPT
  ===================================================== -->
  <script>
    // ─── Data PHP → JS ──────────────────────────────────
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

    const namaKasirLabel = <?= json_encode(htmlspecialchars($namaKasirLabel ?? 'Kasir', ENT_QUOTES, 'UTF-8')) ?>;
    const namaShift      = <?= json_encode(htmlspecialchars($namaShift ?? '-', ENT_QUOTES, 'UTF-8')) ?>;

    // ─── State Aplikasi ──────────────────────────────────
    let cart            = [];
    let currentCategory = 'Semua';
    let checkoutMethod  = 'tunai'; // 'tunai' | 'qris'
    let checkoutTotal   = 0;

    // State modal kustomisasi
    let modalActiveItem = null;
    let modalQty        = 1;

    // ─── Helpers ─────────────────────────────────────────
    function formatRupiah(num) {
      return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num));
    }

    function escapeHtml(text) {
      return String(text || '').replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
      }[m]));
    }

    function formatWaktuStruk(waktuStr, tanggalStr) {
      // waktuStr: "HH:MM", tanggalStr: "YYYY-MM-DD"
      if (!waktuStr) return '-';
      let result = waktuStr + ' WIB';
      if (tanggalStr) {
        const d = new Date(tanggalStr);
        const opts = { day: '2-digit', month: 'short', year: 'numeric' };
        const tglFmt = d.toLocaleDateString('id-ID', opts);
        result += ' • ' + tglFmt;
      }
      return result;
    }

    // ─── RENDER KATALOG MENU ─────────────────────────────
    function menuStokCukup(item) {
  const statusStok = item.stok_cukup;

  // Jika field tidak tersedia, jangan langsung menganggap menu habis.
  if (statusStok === undefined || statusStok === null) {
    return true;
  }

  return !(
    statusStok === false ||
    statusStok === 0 ||
    statusStok === '0' ||
    statusStok === 'f' ||
    statusStok === 'false'
  );
}
    // Render katalog menu
function renderMenu() {
  const grid = document.getElementById('menuGrid');
  const search = document.getElementById('searchInput').value.toLowerCase().trim();

  grid.innerHTML = '';

  const filtered = menuData.filter(item => {
    const nama = (item.nama || item.nama_menu || '').toLowerCase();
    const kat = item.kategori || '';

    const matchCat = currentCategory === 'Semua' ||
      kat.toLowerCase() === currentCategory.toLowerCase();

    const matchSearch = nama.includes(search);

    return matchCat && matchSearch;
  });

  if (filtered.length === 0) {
    grid.innerHTML = `
      <div class="col-span-3 text-center py-12 text-slate-400">
        <span class="text-4xl">☕</span>
        <p class="text-xs font-semibold mt-2">Tidak ada menu yang sesuai</p>
      </div>`;
    return;
  }

  filtered.forEach(item => {
    const itemId = parseInt(item.id || item.id_menu, 10);
    const itemNama = item.nama || item.nama_menu;
    const itemKat = item.kategori || 'Umum';
    const itemHarga = parseFloat(item.harga) || 0;

    const tersedia = menuStokCukup(item);

    const hasKustomisasi =
      (mapOpsiMenu[itemId]?.length > 0) ||
      (mapAddonMenu[itemId]?.length > 0);

    const card = document.createElement('div');

    card.className = tersedia
      ? 'bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between hover:border-brand-navy hover:shadow-md transition cursor-pointer relative'
      : 'bg-slate-100 p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between relative opacity-75 cursor-not-allowed';

    if (tersedia) {
      card.onclick = () => bukaModalKustomisasi(itemId);
    }

    card.innerHTML = `
      <div>
        <div class="flex items-center justify-between gap-1">
          <span class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider">
            ${escapeHtml(itemKat)}
          </span>

          ${
            !tersedia
              ? `<span class="bg-red-100 text-red-600 border border-red-200 text-[10px] font-extrabold px-2 py-1 rounded-md">
                   SOLD OUT
                 </span>`
              : hasKustomisasi
                ? `<span class="bg-blue-50 text-brand-navy border border-blue-200 text-[10px] font-bold px-1.5 py-0.5 rounded-md">
                     Varian/Add-on
                   </span>`
                : ''
          }
        </div>

        <h4 class="font-bold ${tersedia ? 'text-slate-900' : 'text-slate-500'} text-sm mt-1 leading-snug">
          ${escapeHtml(itemNama)}
        </h4>
      </div>

      <div class="mt-4 flex items-center justify-between">
        <span class="text-sm font-extrabold ${tersedia ? 'text-brand-navy' : 'text-slate-400'}">
          ${formatRupiah(itemHarga)}
        </span>

        <button
          type="button"
          ${tersedia ? `onclick="event.stopPropagation(); bukaModalKustomisasi(${itemId})"` : 'disabled'}
          class="h-8 w-8 rounded-lg flex items-center justify-center text-sm font-bold transition ${
            tersedia
              ? 'bg-slate-100 hover:bg-brand-navy hover:text-white text-slate-700 cursor-pointer'
              : 'bg-slate-200 text-slate-400 cursor-not-allowed'
          }">
          ＋
        </button>
      </div>`;

    grid.appendChild(card);
  });
}

    function setCategory(cat, btn) {
      if (!shiftBerjalan) return;
      currentCategory = cat;
      document.querySelectorAll('.btn-cat').forEach(b => {
        b.className = 'btn-cat px-4 py-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 text-xs font-bold shrink-0';
      });
      btn.className = 'btn-cat px-4 py-2.5 rounded-lg bg-brand-navy text-white text-xs font-bold shadow shrink-0';
      renderMenu();
    }

    function filterMenu() {
      if (!shiftBerjalan) return;
      renderMenu();
    }

    // ─── MODAL KUSTOMISASI ────────────────────────────────
    function bukaModalKustomisasi(id) {
  if (!shiftBerjalan) return;

  const item = menuData.find(m => parseInt(m.id || m.id_menu, 10) === id);
  if (!item) return;

  if (!menuStokCukup(item)) {
    alert('Menu sedang habis karena stok bahan baku tidak mencukupi.');
    return;
  }

      modalActiveItem = item;
      modalQty        = 1;

      const itemId    = parseInt(item.id || item.id_menu, 10);
      const opsiGrup  = mapOpsiMenu[itemId]  || [];
      const addonList = mapAddonMenu[itemId] || [];

      document.getElementById('modalMenuKategori').innerText = item.kategori || 'Menu';
      document.getElementById('modalMenuNama').innerText     = item.nama || item.nama_menu;
      document.getElementById('modalMenuHarga').innerText    = formatRupiah(parseFloat(item.harga) || 0) + ' / porsi dasar';
      document.getElementById('modalCatatanItem').value      = '';
      document.getElementById('modalQtyDisplay').innerText   = '1';

      const infoStandar = document.getElementById('modalInfoStandar');
      (opsiGrup.length === 0 && addonList.length === 0)
        ? infoStandar.classList.remove('hidden')
        : infoStandar.classList.add('hidden');

      // Render Opsi Radio Button per Grup
      const opsiContainer = document.getElementById('modalOpsiContainer');
      opsiContainer.innerHTML = '';

      if (opsiGrup.length > 0) {
        opsiGrup.forEach((grup, grupIdx) => {
          const div = document.createElement('div');
          div.className = 'space-y-2';

          const header = document.createElement('div');
          header.className = 'flex justify-between items-center';
          header.innerHTML = `<span class="text-xs font-bold text-slate-700">${escapeHtml(grup.grup_opsi)}</span><span class="text-[11px] text-slate-400">(Pilih 1)</span>`;
          div.appendChild(header);

          const listDiv = document.createElement('div');
          listDiv.className = 'grid grid-cols-1 gap-2';

          const opts = grup.opsi || [];
          const hasDefaultInGroup = opts.some(o => Boolean(o.is_default));
          let hasSelected = false;
          const radioName = `opsi_grup_${grupIdx}`;

          opts.forEach((opt, optIdx) => {
            const isChecked = (opt.is_default && !hasSelected) || (!hasDefaultInGroup && optIdx === 0);
            if (isChecked) hasSelected = true;

            const tambahanHarga = Number(opt.tambahan_harga) || 0;
            const hargaTeks = tambahanHarga > 0 ? `+ ${formatRupiah(tambahanHarga)}` : 'Gratis';

            const label = document.createElement('label');
            label.className = 'flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50 hover:border-brand-navy has-[:checked]:bg-blue-50/60 has-[:checked]:border-brand-navy cursor-pointer transition';

            label.innerHTML = `
              <div class="flex items-center space-x-3">
                <input type="radio"
                       name="${radioName}"
                       class="modal-opsi-radio h-4 w-4 border-slate-300 text-brand-navy focus:ring-brand-navy accent-[#122B70] cursor-pointer"
                       value="${opt.id_opsi}"
                       data-grup="${escapeHtml(grup.grup_opsi)}"
                       data-nama="${escapeHtml(opt.nama_opsi)}"
                       data-harga="${opt.tambahan_harga || 0}"
                       ${isChecked ? 'checked' : ''}
                       onchange="hitungModalLive()">
                <span class="text-xs font-bold text-slate-800">${escapeHtml(opt.nama_opsi)}</span>
              </div>
              <span class="text-xs font-extrabold ${tambahanHarga > 0 ? 'text-brand-navy' : 'text-slate-500'}">${hargaTeks}</span>`;

            listDiv.appendChild(label);
          });

          div.appendChild(listDiv);
          opsiContainer.appendChild(div);
        });
        opsiContainer.classList.remove('hidden');
      } else {
        opsiContainer.classList.add('hidden');
      }

      // Render Add-On Checklist
      const addonContainer = document.getElementById('modalAddonContainer');
      addonContainer.innerHTML = '';

      if (addonList.length > 0) {
        const header = document.createElement('div');
        header.className = 'flex justify-between items-center mb-1';
        header.innerHTML = `<span class="text-xs font-bold text-slate-700">Add-On / Topping Tambahan</span><span class="text-[11px] text-slate-400">(Bisa pilih lebih dari 1)</span>`;
        addonContainer.appendChild(header);

        const listDiv = document.createElement('div');
        listDiv.className = 'grid grid-cols-1 gap-2';

        addonList.forEach(addon => {
          const isStokCukup = addon.stok_cukup !== false;
          const label = document.createElement('label');
          label.className = `flex items-center justify-between p-3 rounded-xl border transition ${
            isStokCukup
              ? 'bg-slate-50 border-slate-200 hover:border-brand-navy cursor-pointer'
              : 'bg-slate-100 border-slate-200 opacity-60 cursor-not-allowed'
          }`;
          const hargaTeks  = Number(addon.harga) > 0 ? `+${formatRupiah(addon.harga)}` : 'Gratis';
          const stokBadge  = !isStokCukup
            ? '<span class="text-[10px] font-bold text-red-500 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full ml-2">Stok Habis</span>'
            : '';
          label.innerHTML = `
            <div class="flex items-center space-x-3">
              <input type="checkbox"
                     class="modal-addon-checkbox h-4 w-4 rounded border-slate-300 text-brand-navy focus:ring-brand-navy"
                     value="${addon.id_addon}"
                     data-nama="${escapeHtml(addon.nama_addon)}"
                     data-harga="${addon.harga || 0}"
                     ${!isStokCukup ? 'disabled' : ''}
                     onchange="hitungModalLive()">
              <span class="text-xs font-bold text-slate-800">${escapeHtml(addon.nama_addon)}</span>
              ${stokBadge}
            </div>
            <span class="text-xs font-extrabold text-brand-navy">${hargaTeks}</span>`;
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

      document.querySelectorAll('.modal-opsi-radio:checked').forEach(radio => {
        totalTambahan += parseFloat(radio.getAttribute('data-harga')) || 0;
      });
      document.querySelectorAll('.modal-addon-checkbox:checked').forEach(cb => {
        totalTambahan += parseFloat(cb.getAttribute('data-harga')) || 0;
      });

      document.getElementById('modalSubtotalLive').innerText = formatRupiah((basePrice + totalTambahan) * modalQty);
    }

    function konfirmasiTambahKeranjang() {
      if (!modalActiveItem) return;
        if (!menuStokCukup(modalActiveItem)) {
    alert('Stok bahan baku menu ini sudah tidak mencukupi. Silakan pilih menu lain.');
    tutupModalKustomisasi();
    renderMenu();
    return;
  }

      const itemId    = parseInt(modalActiveItem.id || modalActiveItem.id_menu, 10);
      const basePrice = parseFloat(modalActiveItem.harga) || 0;
      let totalTambahan = 0;

      const selectedOpsi = [];
      const opsiIds      = [];

      document.querySelectorAll('.modal-opsi-radio:checked').forEach(radio => {
        const oId    = parseInt(radio.value, 10);
        const oHarga = parseFloat(radio.getAttribute('data-harga')) || 0;
        const oNama  = radio.getAttribute('data-nama') || '';
        const grup   = radio.getAttribute('data-grup') || 'Varian';
        totalTambahan += oHarga;
        opsiIds.push(oId);
        selectedOpsi.push({ id_opsi: oId, grup_opsi: grup, nama_opsi: oNama, tambahan_harga: oHarga });
      });

      const selectedAddons = [];
      const addonIds       = [];

      document.querySelectorAll('.modal-addon-checkbox:checked').forEach(cb => {
        const aId    = parseInt(cb.value, 10);
        const aHarga = parseFloat(cb.getAttribute('data-harga')) || 0;
        const aNama  = cb.getAttribute('data-nama') || '';
        totalTambahan += aHarga;
        addonIds.push(aId);
        selectedAddons.push({ id_addon: aId, nama_addon: aNama, harga: aHarga });
      });

      const catatan     = document.getElementById('modalCatatanItem').value.trim();
      const hargaSatuan = basePrice + totalTambahan;

      const sortedOpsiKey  = [...opsiIds].sort((a, b) => a - b).join('-');
      const sortedAddonKey = [...addonIds].sort((a, b) => a - b).join('-');
      const itemKey = `${itemId}_opsi[${sortedOpsiKey}]_addon[${sortedAddonKey}]_note[${catatan}]`;

      const exist = cart.find(c => c.key === itemKey);
      if (exist) {
        exist.qty += modalQty;
      } else {
        cart.push({
          key:          itemKey,
          id:           itemId,
          id_menu:      itemId,
          nama:         modalActiveItem.nama || modalActiveItem.nama_menu,
          kategori:     modalActiveItem.kategori || 'Umum',
          harga_dasar:  basePrice,
          harga_satuan: hargaSatuan,
          harga:        hargaSatuan,
          qty:          modalQty,
          opsi:         selectedOpsi,
          opsi_ids:     opsiIds,
          addon:        selectedAddons,
          addon_ids:    addonIds,
          catatan:      catatan
        });
      }

      tutupModalKustomisasi();
      renderCart();
    }

    // ─── KERANJANG ────────────────────────────────────────
    function ubahCartQty(key, delta) {
      if (!shiftBerjalan) return;
      const item = cart.find(c => c.key === key);
      if (item) {
        item.qty += delta;
        if (item.qty <= 0) cart = cart.filter(c => c.key !== key);
      }
      renderCart();
    }

    function hapusCartItem(key) {
      cart = cart.filter(c => c.key !== key);
      renderCart();
    }

    function renderCart() {
      const container   = document.getElementById('cartList');
      const cartCount   = document.getElementById('cartCount');
      const cartEmpty   = document.getElementById('cartEmpty');
      const btnCheckout = document.getElementById('btnCheckout');

      // Hapus semua item (bukan empty state)
      Array.from(container.children).forEach(el => {
        if (el.id !== 'cartEmpty') el.remove();
      });

      if (cart.length === 0) {
        cartEmpty.classList.remove('hidden');
        cartCount.innerText = '0 item';
        updateCartSummary(0, 0);
        btnCheckout.disabled = true;
        btnCheckout.className = 'w-full rounded-xl bg-slate-300 py-3.5 text-sm font-bold text-white cursor-not-allowed transition-all duration-200 flex items-center justify-center gap-2';
        return;
      }

      cartEmpty.classList.add('hidden');

      let totalItems = 0;
      let totalHarga = 0;

      cart.forEach(item => {
        totalItems += item.qty;
        const subtotalItem = item.harga_satuan * item.qty;
        totalHarga += subtotalItem;

        const opsiRingkasan  = (item.opsi || []).map(o =>
          `${escapeHtml(o.grup_opsi)}: ${escapeHtml(o.nama_opsi)}${o.tambahan_harga > 0 ? ` (+${formatRupiah(o.tambahan_harga)})` : ''}`
        ).join(' • ');

        const addonRingkasan = (item.addon || []).map(a =>
          `${escapeHtml(a.nama_addon)}${a.harga > 0 ? ` (+${formatRupiah(a.harga)})` : ''}`
        ).join(', ');

        const el = document.createElement('div');
        el.className = 'flex items-start gap-2 p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs';
        el.innerHTML = `
          <div class="flex-1 min-w-0">
            <p class="font-bold text-slate-800 text-sm leading-snug truncate">${escapeHtml(item.nama)}</p>
            ${opsiRingkasan ? `<p class="text-[11px] text-slate-600 mt-0.5"> • ${opsiRingkasan}</p>` : ''}
            ${addonRingkasan ? `<p class="text-[11px] text-blue-600 mt-0.5"> + ${addonRingkasan}</p>` : ''}
            ${item.catatan ? `<p class="text-[11px] text-amber-700 italic mt-0.5">📝 "${escapeHtml(item.catatan)}"</p>` : ''}
            <p class="text-[11px] text-slate-400 mt-1">${formatRupiah(item.harga_satuan)} / porsi</p>
          </div>
          <div class="flex flex-col items-end gap-1.5 shrink-0">
            <div class="flex items-center space-x-1.5">
              <button type="button" onclick="ubahCartQty('${item.key}', -1)"
                      class="h-6 w-6 rounded-md bg-white border border-slate-300 font-bold text-slate-600 hover:bg-slate-100 transition text-xs flex items-center justify-center">−</button>
              <span class="font-bold text-sm text-slate-800 w-5 text-center">${item.qty}</span>
              <button type="button" onclick="ubahCartQty('${item.key}', 1)"
                      class="h-6 w-6 rounded-md bg-white border border-slate-300 font-bold text-slate-600 hover:bg-slate-100 transition text-xs flex items-center justify-center">+</button>
            </div>
            <span class="font-extrabold text-sm text-slate-900">${formatRupiah(subtotalItem)}</span>
            <button type="button" onclick="hapusCartItem('${item.key}')"
                    class="text-[10px] text-red-400 hover:text-red-600 font-semibold transition">Hapus</button>
          </div>`;

        container.appendChild(el);
      });

      cartCount.innerText = `${totalItems} item`;
      updateCartSummary(totalItems, totalHarga);

      btnCheckout.disabled = false;
      btnCheckout.className = 'w-full rounded-xl bg-brand-navy hover:bg-brand-lightNavy py-3.5 text-sm font-bold text-white shadow-md cursor-pointer transition-all duration-200 flex items-center justify-center gap-2';
    }

    function updateCartSummary(totalItems, totalHarga) {
      document.getElementById('cartSummaryItems').innerText = `${totalItems} item`;
      document.getElementById('totalBayarText').innerText   = formatRupiah(totalHarga);
    }

    // ─── MODAL CHECKOUT ───────────────────────────────────
    function bukaModalCheckout() {
      if (!shiftBerjalan || cart.length === 0) return;

      // Reset error banner
      document.getElementById('checkoutErrorBanner').classList.add('hidden');

      // Hitung total dari cart
      checkoutTotal = cart.reduce((s, i) => s + i.harga_satuan * i.qty, 0);

      // Render ringkasan item
      const summaryEl = document.getElementById('checkoutItemSummary');
      summaryEl.innerHTML = '';
      cart.forEach(item => {
        const div = document.createElement('div');
        div.className = 'flex justify-between text-[11px]';
        div.innerHTML = `
          <span class="text-slate-600 truncate pr-2">${item.qty}x ${escapeHtml(item.nama)}
            ${item.opsi.length > 0 ? `<span class="text-slate-400">(${item.opsi.map(o=>escapeHtml(o.nama_opsi)).join(', ')})</span>` : ''}
          </span>
          <span class="font-bold text-slate-800 shrink-0">${formatRupiah(item.harga_satuan * item.qty)}</span>`;
        summaryEl.appendChild(div);
      });

      // Set jumlah item & subtotal (tanpa diskon untuk sekarang)
      const totalItems = cart.reduce((s, i) => s + i.qty, 0);
      document.getElementById('checkoutJumlahItem').innerText = totalItems;
      document.getElementById('checkoutSubtotal').innerText   = formatRupiah(checkoutTotal);
      document.getElementById('checkoutTotal').innerText      = formatRupiah(checkoutTotal);

      // Reset input
      document.getElementById('inputNamaCustomer').value      = '';
      document.getElementById('checkoutUangDiterima').value   = '';
      document.getElementById('checkoutKembalian').innerText  = 'Rp 0';

      // Set metode default
      checkoutMethod = 'tunai';
      setCheckoutMethod('tunai');

      const modal = document.getElementById('modalCheckout');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }

    function tutupModalCheckout() {
      const modal = document.getElementById('modalCheckout');
      modal.classList.remove('flex');
      modal.classList.add('hidden');
    }

    function setCheckoutMethod(method) {
      checkoutMethod = method;
      const cashSection = document.getElementById('checkoutCashSection');
      const qrisSection = document.getElementById('checkoutQrisSection');
      const btnCash     = document.getElementById('checkoutBtnCash');
      const btnQris     = document.getElementById('checkoutBtnQris');

      if (method === 'tunai') {
        cashSection.classList.remove('hidden');
        qrisSection.classList.add('hidden');
        btnCash.className = 'py-2.5 rounded-xl bg-brand-navy text-white text-xs font-bold shadow flex items-center justify-center gap-1.5';
        btnQris.className = 'py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5';
        document.getElementById('checkoutUangDiterima').value = '';
        document.getElementById('checkoutKembalian').innerText = 'Rp 0';
      } else {
        cashSection.classList.add('hidden');
        qrisSection.classList.remove('hidden');
        btnQris.className = 'py-2.5 rounded-xl bg-brand-navy text-white text-xs font-bold shadow flex items-center justify-center gap-1.5';
        btnCash.className = 'py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5';
      }

      validasiBtnBayar();
    }

    function setNominalCepat(nilai) {
      const total = checkoutTotal;
      let nominal = nilai;
      if (nilai === 'pas') nominal = total;
      document.getElementById('checkoutUangDiterima').value = nominal;
      hitungCheckoutKembalian();
    }

    function hitungCheckoutKembalian() {
      const uang      = parseInt(document.getElementById('checkoutUangDiterima').value, 10) || 0;
      const kembalian = uang - checkoutTotal;
      document.getElementById('checkoutKembalian').innerText = kembalian >= 0 ? formatRupiah(kembalian) : 'Rp 0';
      validasiBtnBayar();
    }

    function validasiBtnBayar() {
      const btn      = document.getElementById('btnBayar');
      const label    = document.getElementById('btnBayarLabel');
      let   bisa     = false;

      if (checkoutMethod === 'qris') {
        bisa  = true;
        label.innerText = `Bayar QRIS · ${formatRupiah(checkoutTotal)}`;
      } else {
        const uang = parseInt(document.getElementById('checkoutUangDiterima').value, 10) || 0;
        bisa = uang >= checkoutTotal && checkoutTotal > 0;
        if (bisa) {
          label.innerText = `Bayar Cash · ${formatRupiah(checkoutTotal)}`;
        } else if (uang > 0 && uang < checkoutTotal) {
          label.innerText = `Kurang ${formatRupiah(checkoutTotal - uang)}`;
        } else {
          label.innerText = 'Bayar';
        }
      }

      if (bisa) {
        btn.disabled  = false;
        btn.className = 'flex-2 basis-2/3 py-3 rounded-xl bg-brand-navy hover:bg-brand-lightNavy text-white font-bold text-xs cursor-pointer transition-all duration-200 flex items-center justify-center gap-1.5 shadow-md';
      } else {
        btn.disabled  = true;
        btn.className = 'flex-2 basis-2/3 py-3 rounded-xl bg-slate-300 text-white font-bold text-xs cursor-not-allowed transition-all duration-200 flex items-center justify-center gap-1.5';
      }
    }

    // ─── PROSES BAYAR (AJAX) ──────────────────────────────
    async function prosesBayar() {
      if (!shiftBerjalan || cart.length === 0) return;

      const btn   = document.getElementById('btnBayar');
      const label = document.getElementById('btnBayarLabel');

      // Anti double-submit
      btn.disabled  = true;
      btn.className = 'flex-2 basis-2/3 py-3 rounded-xl bg-slate-400 text-white font-bold text-xs cursor-not-allowed transition-all duration-200 flex items-center justify-center gap-1.5';
      label.innerText = '⏳ Memproses…';

      // Sembunyikan error lama
      document.getElementById('checkoutErrorBanner').classList.add('hidden');

      // Hitung nominal bayar
      const uangDiterima = checkoutMethod === 'qris'
        ? checkoutTotal
        : (parseInt(document.getElementById('checkoutUangDiterima').value, 10) || 0);

      const namaCustomer = document.getElementById('inputNamaCustomer').value.trim();

      // Siapkan FormData
      const fd = new FormData();
      fd.append('csrf_token',         document.getElementById('csrfToken').value);
      fd.append('items_json',         JSON.stringify(cart));
      fd.append('metode_pembayaran',  checkoutMethod);
      fd.append('nominal_bayar',      uangDiterima);
      fd.append('diskon',             0);
      fd.append('nama_customer',      namaCustomer);
      fd.append('catatan_transaksi',  '');

      try {
        const resp = await fetch(
          'index.php?controller=transaksi&action=prosesCheckoutAjax',
          { method: 'POST', body: fd }
        );

        if (!resp.ok) {
          throw new Error(`Server error: HTTP ${resp.status}`);
        }

        const data = await resp.json();

        if (data.success) {
          // ✅ Berhasil — tutup modal checkout, buka modal struk
          tutupModalCheckout();
          tampilkanStruk(data.transaksi, uangDiterima, namaCustomer);
          // Reset keranjang
          cart = [];
          renderCart();
        } else {
          // ❌ Gagal — tampilkan error, pertahankan cart
          tampilkanCheckoutError(data.error || 'Terjadi kesalahan. Silakan coba lagi.');
          validasiBtnBayar(); // restore tombol
        }

      } catch (err) {
        tampilkanCheckoutError('Gagal menghubungi server: ' + err.message);
        validasiBtnBayar();
      }
    }

    function tampilkanCheckoutError(pesan) {
      const banner = document.getElementById('checkoutErrorBanner');
      document.getElementById('checkoutErrorText').innerText = pesan;
      banner.classList.remove('hidden');
      // Scroll ke atas modal body
      banner.closest('.overflow-y-auto')?.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // ─── MODAL STRUK VISUAL ───────────────────────────────
    function tampilkanStruk(trx, nominalBayar, namaCustomer) {
      if (!trx) return;

      const isTunai  = ['tunai', 'cash'].includes((trx.metode_pembayaran || '').toLowerCase());
      const metodeLabel = isTunai ? 'Cash' : 'QRIS';

      const total      = parseFloat(trx.total || 0);
      const diskon     = parseFloat(trx.diskon || 0);
      const subtotal   = parseFloat(trx.subtotal || total);
      const kembalian  = parseFloat(trx.kembalian || 0);
      const pelanggan  = (trx.nama_customer || namaCustomer || '').trim() || 'Umum';

      // Header info
      document.getElementById('strukKode').innerText    = trx.kode_transaksi || '-';
      document.getElementById('strukNoTrx').innerText   = trx.kode_transaksi || '-';
      document.getElementById('strukWaktu').innerText   = formatWaktuStruk(trx.waktu, trx.tanggal);
      document.getElementById('strukKasirShift').innerText = `${namaKasirLabel} (${namaShift})`;
      document.getElementById('strukPelanggan').innerText  = pelanggan;
      document.getElementById('strukMetode').innerText     = metodeLabel;

      // Daftar item
      const itemsEl = document.getElementById('strukItems');
      itemsEl.innerHTML = '';
      (trx.items || []).forEach(it => {
        const hargaSatuan = parseFloat(it.harga_satuan || 0);
        const qty         = parseInt(it.qty || 1);
        const subtotalIt  = parseFloat(it.subtotal || hargaSatuan * qty);

        const div = document.createElement('div');
        // Ringkasan opsi, addon, dan catatan khusus item
        let keterangan = '';
        if (it.opsi_addon && it.opsi_addon.length > 0) {
          const opsiList  = it.opsi_addon.filter(x => x.jenis === 'opsi').map(x => escapeHtml(x.nama_pilihan));
          const addonList = it.opsi_addon.filter(x => x.jenis === 'addon').map(x => escapeHtml(x.nama_pilihan));
          if (opsiList.length)  keterangan += ` • ${opsiList.join(' • ')}<br>`;
          if (addonList.length) keterangan += ` + ${addonList.join(', ')}<br>`;
        }
        const catatanKhusus = (it.catatan || '').trim();
        if (catatanKhusus !== '') {
          keterangan += `<span class="text-slate-600 italic">Catatan: ${escapeHtml(catatanKhusus)}</span><br>`;
        } else if ((!it.opsi_addon || it.opsi_addon.length === 0) && it.catatan_item) {
          keterangan += `<span class="text-slate-500 italic">${escapeHtml(it.catatan_item)}</span><br>`;
        }

        div.innerHTML = `
          <div class="flex justify-between items-start">
            <span class="font-semibold">${escapeHtml(it.nama || it.nama_menu || '-')} x${qty}</span>
            <span class="font-bold ml-2 shrink-0">${formatRupiah(subtotalIt)}</span>
          </div>
          ${keterangan ? `<div class="text-[10px] text-slate-500 pl-2 mt-0.5">${keterangan}</div>` : ''}
          <div class="text-[10px] text-slate-400">${formatRupiah(hargaSatuan)} / porsi</div>`;
        itemsEl.appendChild(div);
      });

      // Ringkasan pembayaran
      if (diskon > 0) {
        document.getElementById('strukSubtotalRow').classList.remove('hidden');
        document.getElementById('strukSubtotal').innerText = formatRupiah(subtotal);
        document.getElementById('strukDiskonRow').classList.remove('hidden');
        document.getElementById('strukDiskon').innerText   = '- ' + formatRupiah(diskon);
      } else {
        document.getElementById('strukSubtotalRow').classList.add('hidden');
        document.getElementById('strukDiskonRow').classList.add('hidden');
      }

      document.getElementById('strukTotal').innerText    = formatRupiah(total);
      document.getElementById('strukDiterima').innerText = formatRupiah(nominalBayar);
      document.getElementById('strukKembalian').innerText = formatRupiah(kembalian);

      const modal = document.getElementById('modalStruk');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }

    function tutupModalStruk() {
      const modal = document.getElementById('modalStruk');
      modal.classList.remove('flex');
      modal.classList.add('hidden');
    }

    function selesaiTransaksi() {
      tutupModalStruk();
      // Keranjang sudah di-reset saat prosesBayar berhasil
    }

    // ─── CETAK STRUK ─────────────────────────────────────
    function cetakStruk() {
      // Clone isi struk ke printArea (#strukBody sudah memuat header WARKOP KOLEGA)
      const strukturBody  = document.getElementById('strukBody').innerHTML;
      const printArea     = document.getElementById('printArea');

      printArea.innerHTML = strukturBody;

      window.print();
    }

    // ─── KEYBOARD ESC ─────────────────────────────────────
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') {
        tutupModalStruk();
        tutupModalCheckout();
        tutupModalKustomisasi();
      }
    });

    // Tutup modal saat klik backdrop
    document.getElementById('modalKustomisasi').addEventListener('click', function(e) {
      if (e.target === this) tutupModalKustomisasi();
    });
    document.getElementById('modalCheckout').addEventListener('click', function(e) {
      if (e.target === this) tutupModalCheckout();
    });
    document.getElementById('modalStruk').addEventListener('click', function(e) {
      if (e.target === this) tutupModalStruk();
    });

    // ─── INIT ─────────────────────────────────────────────
    renderMenu();
    renderCart();
  </script>

</body>
</html>