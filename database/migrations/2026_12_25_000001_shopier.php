<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('deposits', 'gateway_ref')) {
            Schema::table('deposits', function (Blueprint $table) {
                // Shopier: ödeme için açılan tek seferlik ürünün kimliği
                $table->string('gateway_ref', 64)->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->dropColumn('gateway_ref');
        });
    }
};
