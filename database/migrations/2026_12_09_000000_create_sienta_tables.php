<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SIENTA: persediaan barang habis pakai (ATK) — konsep dari aplikasi SIENTA.
 *
 * Stok barang hanya berubah lewat App\Services\SientaStock yang sekaligus menulis
 * `sienta_stock_movements`; tabel itulah sumber kartu kendali dan laporan stok.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sienta_items', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->string('kategori', 50)->index();
            $table->string('satuan', 30);
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedInteger('stok_min')->default(0);
            $table->unsignedBigInteger('harga')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('sienta_requests', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->bigInteger('user_nip');
            $table->unsignedBigInteger('team_id')->nullable();
            $table->text('catatan')->nullable();
            $table->string('status', 20)->default('menunggu')->index();
            $table->bigInteger('handled_by')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->foreign('user_nip')->references('nip_lama')->on('users')->cascadeOnDelete();
            $table->foreign('handled_by')->references('nip_lama')->on('users')->nullOnDelete();
            $table->foreign('team_id')->references('id')->on('teams')->nullOnDelete();
        });

        Schema::create('sienta_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sienta_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sienta_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('disetujui')->nullable();
        });

        Schema::create('sienta_procurements', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->foreignId('sienta_request_id')->nullable()->constrained()->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->string('status', 20)->default('menunggu')->index();
            $table->text('decision_note')->nullable();
            $table->bigInteger('created_by')->nullable();
            $table->timestamps();
            $table->foreign('created_by')->references('nip_lama')->on('users')->nullOnDelete();
        });

        Schema::create('sienta_procurement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sienta_procurement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sienta_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->unsignedBigInteger('harga');
        });

        Schema::create('sienta_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('no_kuitansi', 60);
            $table->date('tanggal');
            $table->string('sumber');
            $table->foreignId('sienta_procurement_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('created_by')->nullable();
            $table->timestamps();
            $table->foreign('created_by')->references('nip_lama')->on('users')->nullOnDelete();
        });

        Schema::create('sienta_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sienta_receipt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sienta_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->unsignedBigInteger('harga');
        });

        Schema::create('sienta_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sienta_item_id')->constrained()->cascadeOnDelete();
            $table->dateTime('tanggal');
            $table->unsignedInteger('masuk')->default(0);
            $table->unsignedInteger('keluar')->default(0);
            $table->unsignedInteger('saldo');
            $table->string('uraian');
            $table->bigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['sienta_item_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sienta_stock_movements');
        Schema::dropIfExists('sienta_receipt_items');
        Schema::dropIfExists('sienta_receipts');
        Schema::dropIfExists('sienta_procurement_items');
        Schema::dropIfExists('sienta_procurements');
        Schema::dropIfExists('sienta_request_items');
        Schema::dropIfExists('sienta_requests');
        Schema::dropIfExists('sienta_items');
    }
};
