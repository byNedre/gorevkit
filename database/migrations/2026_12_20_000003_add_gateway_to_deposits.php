<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->string('merchant_oid', 64)->nullable()->unique()->after('method');
            $table->decimal('fee', 14, 2)->default(0)->after('amount');
            $table->text('gateway_response')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->dropColumn(['merchant_oid', 'fee', 'gateway_response']);
        });
    }
};
