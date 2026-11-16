<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tenant = universitas. Unit akademik user menentukan cakupan data di panel
 * admin/pimpinan: kosong = seluruh universitas, fakultas_id = satu fakultas,
 * program_studi_id = satu prodi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'fakultas_id')) {
                $table->foreignId('fakultas_id')->nullable()->after('tenant_id')->constrained('fakultas')->nullOnDelete();
            }

            if (! Schema::hasColumn('users', 'program_studi_id')) {
                $table->foreignId('program_studi_id')->nullable()->after('fakultas_id')->constrained('program_studis')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'program_studi_id')) {
                $table->dropConstrainedForeignId('program_studi_id');
            }

            if (Schema::hasColumn('users', 'fakultas_id')) {
                $table->dropConstrainedForeignId('fakultas_id');
            }
        });
    }
};
