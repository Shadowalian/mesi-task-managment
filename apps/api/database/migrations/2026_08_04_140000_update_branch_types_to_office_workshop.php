<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('branches')->where('type', 'head_office')->update(['type' => 'office']);
        DB::table('branches')->where('type', 'branch')->update(['type' => 'workshop']);
    }

    public function down(): void
    {
        DB::table('branches')->where('type', 'office')->update(['type' => 'head_office']);
        DB::table('branches')->where('type', 'workshop')->update(['type' => 'branch']);
    }
};
