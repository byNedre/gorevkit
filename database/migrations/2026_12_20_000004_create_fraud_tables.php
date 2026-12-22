<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('trust_score')->default(50);
        });

        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('fingerprint', 64);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->unsignedInteger('hits')->default(1);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'fingerprint']);
            $table->index('fingerprint');
        });

        Schema::create('fraud_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32); // same_device, vpn, fast_submit, duplicate_proof, chargeback
            $table->string('detail', 255)->nullable();
            $table->unsignedTinyInteger('weight')->default(10);
            $table->foreignId('related_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('resolved')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fraud_signals');
        Schema::dropIfExists('user_devices');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('trust_score'));
    }
};
