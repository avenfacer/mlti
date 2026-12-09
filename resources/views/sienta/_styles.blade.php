{{-- SIENTA memakai gaya dasar Ruang Jambi (tab, ringkasan, timeline, kode) + tambahan khusus persediaan. --}}
@include('ruang-jambi._styles')
{{-- Dropdown, kalender & pemilih bulan bergaya tema (menggantikan popup bawaan browser) --}}
<link href="{{ asset('assets/css/form-controls.css') }}" rel="stylesheet">
<script src="{{ asset('assets/js/form-controls.js') }}" defer></script>
<style>
    /* Kartu statistik: vertikal agar label & nilai tidak terlipat di kolom sempit */
    .card.se-stat { padding: 16px 18px !important; margin-bottom: 0 !important; height: 100%; display: flex; flex-direction: column; gap: 10px; }
    .se-stat-icon { width: 40px; height: 40px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; }
    .se-stat small { color: var(--text-secondary); font-size: .78rem; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .se-stat strong { font-size: 1.35rem; color: var(--text-primary); line-height: 1.2; white-space: nowrap; }
    .se-stat-top { display: flex; justify-content: space-between; align-items: flex-start; }
    .se-stat-top .se-period { font-size: .68rem; color: #b59fa8; }
    .se-tone-primary { background: var(--rj-soft); color: var(--color-primary); }
    .se-tone-info { background: var(--rj-soft-2); color: #5b8fd9; }
    .se-tone-danger { background: #fdecee; color: #dc3545; }
    .se-tone-success { background: #e9f7ef; color: #198754; }
    .se-tone-warning { background: #fff7e0; color: #c99400; }
    .se-tone-secondary { background: #f3eef1; color: var(--text-secondary); }

    /* Judul kartu: tema memaksa .card-title margin 0, jadi jarak diberi lewat pembungkus */
    .se-card-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; flex-wrap: wrap; }
    .se-card-head .card-title small { font-size: .8rem; font-weight: 400; color: #b59fa8; }

    .form-select-sm, .form-control-sm { padding-top: 6px !important; padding-bottom: 6px !important; }
    .se-month { width: 210px !important; }
    .se-period-chip { display: inline-flex; align-items: center; gap: 6px; font-size: .75rem; font-weight: 500; padding: 4px 10px; border-radius: 999px; background: var(--rj-soft); color: var(--color-primary); white-space: nowrap; }

    /* Baris total tabel: pakai td agar tidak ikut gaya th (huruf kapital) */
    .table tfoot td { background: #fff9fc !important; font-weight: 600; color: var(--text-primary); border-top: 1px solid var(--border-color) !important; border-bottom: 0 !important; }

    /* Input angka tanpa panah spinner */
    .se-num { -moz-appearance: textfield; }
    .se-num::-webkit-outer-spin-button, .se-num::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

    /* Tema memaksa .table-responsive overflow:hidden → tabel lebar terpotong; di SIENTA digeser horizontal */
    .table-responsive { overflow-x: auto !important; overflow-y: hidden !important; }
    .rj-actions .btn { white-space: nowrap; display: inline-flex; align-items: center; gap: 4px; }
    .se-empty { text-align: center; color: #b59fa8; padding: 28px 0; }
    .se-empty i { font-size: 1.8rem; display: block; margin-bottom: 4px; }

    /* Daftar usulan pengadaan: kolom isian rata */
    .se-propose { display: grid; grid-template-columns: auto 1fr 150px; gap: 12px; align-items: center; padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 10px; margin-bottom: 8px; cursor: pointer; }
    .se-propose:has(input[type=checkbox]:checked) { border-color: var(--rj-line); background: #fffafd; }
    .se-propose input[type=checkbox] { width: 17px; height: 17px; accent-color: var(--color-primary); }
    .se-propose .input-group-text { min-width: 58px; justify-content: center; font-size: .78rem; background: #fff9fc; border-color: var(--border-color); color: var(--text-secondary); }
    .se-propose .form-control { text-align: right; }
    @media (max-width: 576px) { .se-propose { grid-template-columns: auto 1fr; } .se-propose .input-group { grid-column: 2; } }

    /* Bar sederhana (grafik horizontal & indikator stok) */
    .se-bar { height: 8px; border-radius: 999px; background: #f6eef2; overflow: hidden; }
    .se-bar > span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--color-primary), var(--color-secondary)); }
    .se-bar.low > span { background: #f0a04b; }
    .se-bar.empty > span { background: #dc3545; }
    .se-rank { display: grid; grid-template-columns: 1fr auto; gap: 4px 12px; margin-bottom: 12px; font-size: .85rem; }
    .se-rank .se-bar { grid-column: 1 / -1; }

    /* Katalog barang */
    .se-filter { display: flex; flex-wrap: wrap; gap: 6px; }
    .se-filter .btn { border-radius: 999px !important; font-size: .8rem; padding: 4px 12px; }
    .se-filter .btn-check:checked + .btn { background: var(--color-primary); border-color: var(--color-primary); color: #fff; }
    .se-item { border: 1px solid var(--border-color); border-radius: 12px; padding: 14px; height: 100%; display: flex; flex-direction: column; gap: 8px; transition: border-color .15s, box-shadow .15s; background: #fff; }
    .se-item:hover { border-color: var(--rj-line); }
    .se-item.in-cart { border-color: var(--color-primary); box-shadow: 0 0 0 1px var(--color-primary); background: #fffafd; }
    .se-item.out { opacity: .6; }
    .se-item-icon { width: 38px; height: 38px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; background: var(--rj-soft-2); color: #5b8fd9; font-size: 1.1rem; flex-shrink: 0; }
    .se-item h6 { font-size: .9rem; margin: 0; line-height: 1.3; }
    .se-item .se-meta { font-size: .75rem; color: var(--text-secondary); }

    /* Pengatur jumlah */
    .se-qty { display: inline-flex; align-items: center; border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; }
    .se-qty button { border: 0; background: var(--rj-soft); color: var(--color-primary); width: 30px; height: 30px; font-weight: 600; }
    .se-qty button:hover { background: var(--rj-line); }
    .se-qty input { width: 48px; border: 0; text-align: center; font-weight: 600; height: 30px; -moz-appearance: textfield; }
    .se-qty input::-webkit-outer-spin-button, .se-qty input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

    /* Keranjang */
    .se-cart-line { display: flex; gap: 10px; align-items: center; padding: 10px 0; border-bottom: 1px dashed var(--border-color); }
    .se-cart-line:last-child { border-bottom: 0; }
    .se-cart-empty { text-align: center; color: #c9b8c0; padding: 24px 0; }

    /* Langkah persetujuan (horizontal) */
    .se-steps { display: flex; gap: 0; counter-reset: step; }
    .se-steps li { flex: 1; list-style: none; text-align: center; position: relative; font-size: .78rem; color: var(--text-secondary); }
    .se-steps li::before { content: ''; position: absolute; top: 15px; left: -50%; width: 100%; height: 2px; background: var(--border-color); z-index: 0; }
    .se-steps li:first-child::before { display: none; }
    .se-steps .rj-dot { position: relative; z-index: 1; background: #e9dfe4; margin-bottom: 6px; }
    .se-steps li.done .rj-dot { background: linear-gradient(135deg, var(--color-primary), var(--color-secondary)); }
    .se-steps li.done::before { background: var(--color-primary); }
    .se-steps li.fail .rj-dot { background: #dc3545; }
    .se-steps li.current .rj-dot { background: #ffc107; }
    .se-steps li strong { display: block; color: var(--text-primary); font-weight: 600; }

    .se-input-sm { max-width: 90px; }
    @media print {
        #sidebar, .header, .footer, .back-to-top, .se-no-print, .breadcrumb { display: none !important; }
        #main { margin: 0 !important; padding: 0 !important; }
        .card { box-shadow: none !important; border: 0 !important; }
    }
</style>
<style>
    .min-w-0 { min-width: 0; }
    .card-title small { font-size: .8rem !important; font-weight: 400; color: #b59fa8; }
</style>
