<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->string('jenis_inventaris', 30)->default('Non Habis Pakai')->after('ukuran');
            $table->string('kategori_barang')->nullable()->after('jenis_inventaris');
            $table->string('satuan', 50)->nullable()->after('kategori_barang');
            $table->decimal('stok_minimum', 15, 2)->default(0)->after('satuan');
            $table->string('lokasi')->nullable()->after('stok_minimum');
            $table->date('tanggal_perolehan')->nullable()->after('lokasi');
            $table->decimal('harga_perolehan', 18, 2)->nullable()->after('tanggal_perolehan');
            $table->boolean('dapat_dipinjam')->default(false)->after('harga_perolehan');
            $table->text('keterangan')->nullable()->after('dapat_dipinjam');
        });

        Schema::table('mon_peralatan', function (Blueprint $table) {
            $table->date('tanggal_maintenance_terakhir')->nullable()->after('tanggal_berakhir_kalibrasi');
            $table->unsignedInteger('interval_maintenance_hari')->nullable()->after('tanggal_maintenance_terakhir');
            $table->date('tanggal_maintenance_berikutnya')->nullable()->after('interval_maintenance_hari');
            $table->text('catatan_maintenance')->nullable()->after('tanggal_maintenance_berikutnya');
        });

        Schema::create('stok_barang', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barang_id');
            $table->string('kode_batch')->nullable();
            $table->date('tanggal_masuk');
            $table->date('tanggal_expired')->nullable();
            $table->decimal('qty_awal', 15, 2);
            $table->decimal('qty_sisa', 15, 2);
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->string('referensi')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('barang_id')->references('id_barang')->on('barang')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['barang_id', 'tanggal_masuk']);
            $table->index('tanggal_expired');
        });

        Schema::create('transaksi_stok', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barang_id');
            $table->enum('tipe', ['MASUK', 'KELUAR']);
            $table->char('unit_id', 3)->nullable();
            $table->date('tanggal_transaksi');
            $table->decimal('qty', 15, 2);
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->decimal('nilai_total', 18, 2)->default(0);
            $table->string('referensi')->nullable();
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('barang_id')->references('id_barang')->on('barang')->cascadeOnDelete();
            $table->foreign('unit_id')->references('unit_id')->on('unit_kerja_pemilik')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['barang_id', 'tipe', 'tanggal_transaksi']);
            $table->index(['unit_id', 'tanggal_transaksi']);
        });

        Schema::create('transaksi_stok_detail', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaksi_stok_id');
            $table->unsignedBigInteger('stok_barang_id');
            $table->decimal('qty', 15, 2);
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->timestamps();

            $table->foreign('transaksi_stok_id')->references('id')->on('transaksi_stok')->cascadeOnDelete();
            $table->foreign('stok_barang_id')->references('id')->on('stok_barang')->cascadeOnDelete();
        });

        Schema::create('anggaran_divisi', function (Blueprint $table) {
            $table->id();
            $table->char('unit_id', 3);
            $table->unsignedSmallInteger('tahun');
            $table->decimal('anggaran', 18, 2);
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('unit_id')->references('unit_id')->on('unit_kerja_pemilik')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['unit_id', 'tahun']);
        });

        Schema::create('peminjaman_alat', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barang_id');
            $table->string('nama_peminjam');
            $table->char('unit_id', 3)->nullable();
            $table->unsignedInteger('jumlah')->default(1);
            $table->date('tanggal_pinjam');
            $table->date('rencana_kembali')->nullable();
            $table->date('tanggal_kembali')->nullable();
            $table->enum('status', ['Dipinjam', 'Dikembalikan'])->default('Dipinjam');
            $table->string('kondisi_keluar')->nullable();
            $table->string('kondisi_masuk')->nullable();
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('barang_id')->references('id_barang')->on('barang')->cascadeOnDelete();
            $table->foreign('unit_id')->references('unit_id')->on('unit_kerja_pemilik')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['status', 'rencana_kembali']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 30);
            $table->string('entity_type');
            $table->string('entity_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('url')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['entity_type', 'entity_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('inventory_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barang_id')->nullable();
            $table->string('jenis', 40);
            $table->string('judul');
            $table->text('pesan');
            $table->string('fingerprint')->unique();
            $table->enum('status', ['Belum Dibaca', 'Dibaca'])->default('Belum Dibaca');
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->foreign('barang_id')->references('id_barang')->on('barang')->nullOnDelete();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_notifications');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('peminjaman_alat');
        Schema::dropIfExists('anggaran_divisi');
        Schema::dropIfExists('transaksi_stok_detail');
        Schema::dropIfExists('transaksi_stok');
        Schema::dropIfExists('stok_barang');

        Schema::table('mon_peralatan', function (Blueprint $table) {
            $table->dropColumn([
                'tanggal_maintenance_terakhir',
                'interval_maintenance_hari',
                'tanggal_maintenance_berikutnya',
                'catatan_maintenance',
            ]);
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn([
                'jenis_inventaris',
                'kategori_barang',
                'satuan',
                'stok_minimum',
                'lokasi',
                'tanggal_perolehan',
                'harga_perolehan',
                'dapat_dipinjam',
                'keterangan',
            ]);
        });
    }
};
