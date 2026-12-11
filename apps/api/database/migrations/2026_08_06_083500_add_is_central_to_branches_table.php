<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->boolean('is_central')->default(false)->after('is_active');
        });

        DB::table('branches')
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereRaw('UPPER(code) = ?', ['HO'])
                    ->orWhereRaw('LOWER(name) = ?', ['head office']);
            })
            ->update(['is_central' => true]);
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn('is_central');
        });
    }
};
