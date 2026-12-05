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
        Schema::table('stock_transactions', function (Blueprint $table): void {
            $table->foreignId('supplier_id')
                ->nullable()
                ->after('product_id')
                ->constrained()
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('corrected_transaction_id')
                ->nullable()
                ->after('supplier_id')
                ->constrained('stock_transactions')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->string('reference_number', 100)
                ->nullable()
                ->after('quantity')
                ->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table): void {
            $table->dropIndex(['reference_number']);
            $table->dropConstrainedForeignId('corrected_transaction_id');
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropColumn('reference_number');
        });
    }
};
