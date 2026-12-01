<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tamus', function (Blueprint $table) {
            $table->decimal('base_price', 15, 2)->nullable()->after('total_price');
            $table->decimal('discount_amount', 15, 2)->nullable()->after('base_price');
            $table->decimal('ppn_percentage', 5, 2)->nullable()->after('discount_amount');
            $table->decimal('ppn_amount', 15, 2)->nullable()->after('ppn_percentage');
            $table->timestamp('checked_out_at')->nullable()->after('processed_at');
            $table->softDeletes();
        });

        Schema::create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tamu_id')->constrained('tamus')->cascadeOnDelete();
            $table->string('type', 32)->default('initial');
            $table->string('payment_method', 64);
            $table->decimal('amount', 15, 2);
            $table->decimal('base_amount', 15, 2)->nullable();
            $table->decimal('discount_amount', 15, 2)->nullable();
            $table->decimal('ppn_percentage', 5, 2)->nullable();
            $table->decimal('ppn_amount', 15, 2)->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('proof_of_transfer')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['tamu_id', 'paid_at']);
            $table->index(['paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_payments');

        Schema::table('tamus', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'base_price',
                'discount_amount',
                'ppn_percentage',
                'ppn_amount',
                'checked_out_at',
            ]);
        });
    }
};
