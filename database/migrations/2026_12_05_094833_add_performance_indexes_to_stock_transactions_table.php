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
            $table->index(['transaction_date', 'id'], 'stock_transactions_date_id_index');
            $table->index(['type', 'transaction_date', 'id'], 'stock_transactions_type_date_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table): void {
            $table->dropIndex('stock_transactions_type_date_id_index');
            $table->dropIndex('stock_transactions_date_id_index');
        });
    }
};
