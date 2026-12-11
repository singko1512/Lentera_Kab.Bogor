<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('permohonan_layanans', function (Blueprint $table) {
            if (!Schema::hasColumn('permohonan_layanans', 'nomor_surat_pengantar')) {
                $table->string('nomor_surat_pengantar')->nullable()->after('keterangan');
            }
            if (!Schema::hasColumn('permohonan_layanans', 'tanggal_surat_pengantar')) {
                $table->date('tanggal_surat_pengantar')->nullable()->after('nomor_surat_pengantar');
            }
            if (!Schema::hasColumn('permohonan_layanans', 'perihal_surat_pengantar')) {
                $table->string('perihal_surat_pengantar')->nullable()->after('tanggal_surat_pengantar');
            }
            if (!Schema::hasColumn('permohonan_layanans', 'penandatangan_jabatan')) {
                $table->string('penandatangan_jabatan')->nullable()->after('perihal_surat_pengantar');
            }
            if (!Schema::hasColumn('permohonan_layanans', 'penandatangan_nama')) {
                $table->string('penandatangan_nama')->nullable()->after('penandatangan_jabatan');
            }
            if (!Schema::hasColumn('permohonan_layanans', 'tembusan_surat')) {
                $table->text('tembusan_surat')->nullable()->after('penandatangan_nama');
            }
            if (!Schema::hasColumn('permohonan_layanans', 'memperhatikan_tambahan')) {
                $table->text('memperhatikan_tambahan')->nullable()->after('tembusan_surat');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permohonan_layanans', function (Blueprint $table) {
            $columns = [
                'nomor_surat_pengantar',
                'tanggal_surat_pengantar',
                'perihal_surat_pengantar',
                'penandatangan_jabatan',
                'penandatangan_nama',
                'tembusan_surat',
                'memperhatikan_tambahan',
            ];
            foreach ($columns as $col) {
                if (Schema::hasColumn('permohonan_layanans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
