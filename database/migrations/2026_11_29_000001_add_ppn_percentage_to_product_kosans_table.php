<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('product_kosans', 'ppn_percentage')) {
            Schema::table('product_kosans', function (Blueprint $table) {
                $table->decimal('ppn_percentage', 5, 2)->default(12.00)->after('tersedia');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('product_kosans', 'ppn_percentage')) {
            Schema::table('product_kosans', function (Blueprint $table) {
                $table->dropColumn('ppn_percentage');
            });
        }
    }
};
