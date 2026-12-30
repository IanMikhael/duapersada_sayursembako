<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('units')) {
            Schema::create('units', function (Blueprint $table) {
                $table->id();
                $table->string('name', 30)->unique();
                $table->timestamps();
            });
        }

        // Masukkan satuan default + semua satuan yang sudah dipakai di tabel products
        $existingUnits = DB::table('products')
            ->whereNotNull('unit')
            ->where('unit', '!=', '')
            ->distinct()
            ->pluck('unit')
            ->all();

        $allUnits = array_values(array_unique(array_merge(['kg', 'ikat', 'liter'], $existingUnits)));
        $now = now();

        foreach ($allUnits as $unitName) {
            DB::table('units')->updateOrInsert(
                ['name' => trim($unitName)],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
