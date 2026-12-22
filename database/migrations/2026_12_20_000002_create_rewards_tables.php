<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('streak')->default(0);
            $table->unsignedInteger('best_streak')->default(0);
            $table->date('last_checkin_on')->nullable();
            $table->unsignedTinyInteger('streak_shields')->default(0);
            $table->string('shield_month', 7)->nullable();
            $table->timestamp('onboarding_claimed_at')->nullable();
        });

        Schema::create('daily_goals', function (Blueprint $table) {
            $table->id();
            $table->string('title_tr', 150);
            $table->string('title_en', 150)->nullable();
            $table->string('metric', 32); // tasks_submitted, tasks_approved, offerwall_count, surveys_count, offers_count, earned_amount
            $table->decimal('target', 10, 2);
            $table->decimal('reward', 10, 2);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('reward_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16); // checkin, goal, chest, onboarding, leaderboard
            $table->unsignedBigInteger('ref_id')->default(0);
            $table->date('day');
            $table->decimal('amount', 10, 2);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['user_id', 'kind', 'ref_id', 'day']);
        });

        Schema::create('leaderboard_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('period', 16); // 2026-W51
            $table->unsignedSmallInteger('rank');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('score');
            $table->decimal('amount', 10, 2);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['period', 'rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_payouts');
        Schema::dropIfExists('reward_claims');
        Schema::dropIfExists('daily_goals');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['streak', 'best_streak', 'last_checkin_on', 'streak_shields', 'shield_month', 'onboarding_claimed_at']);
        });
    }
};
