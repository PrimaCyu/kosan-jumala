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
        Schema::table('tamus', function (Blueprint $table) {
            $table->string('access_token', 64)->nullable()->unique()->after('status');
        });

        // Backfill existing records with tokens using Query Builder to remain independent of model SoftDeletes
        $tamus = \Illuminate\Support\Facades\DB::table('tamus')
            ->whereNull('access_token')
            ->get(['id']);
        foreach ($tamus as $tamu) {
            \Illuminate\Support\Facades\DB::table('tamus')
                ->where('id', $tamu->id)
                ->update(['access_token' => bin2hex(random_bytes(32))]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tamus', function (Blueprint $table) {
            $table->dropColumn('access_token');
        });
    }
};
