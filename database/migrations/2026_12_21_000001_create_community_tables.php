<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v0.3: ekipler ve sohbet, rozetler, sosyal hesaplar, çark ve çekiliş, kasaba. Hepsi panelden aç/kapa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('chat_muted_until')->nullable();
            $t->unsignedInteger('wheel_keys')->default(0);
            $t->unsignedInteger('key_progress')->default(0); // anahtara sayılan onaylı görev
            $t->unsignedInteger('town_coins')->default(0);
            $t->string('avatar', 16)->nullable();
            $t->unsignedBigInteger('castle_id')->nullable();
            $t->timestamp('castle_changed_at')->nullable();
            $t->unsignedBigInteger('pet_item_id')->nullable();
            $t->date('crown_until')->nullable();
            $t->timestamp('referral_bonus_paid_at')->nullable();
        });

        Schema::create('chat_rooms', function (Blueprint $t) {
            $t->id();
            $t->string('name_tr', 80);
            $t->string('name_en', 80)->nullable();
            $t->string('description', 255)->nullable();
            $t->string('kind', 16)->default('team'); // main | platform | team
            $t->foreignId('platform_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('min_level')->default(1);
            $t->boolean('allow_links')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('chat_room_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chat_room_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('last_read_id')->default(0);
            $t->timestamps();
            $t->unique(['chat_room_id', 'user_id']);
        });
        Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chat_room_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('body', 500);
            $t->boolean('is_deleted')->default(false);
            $t->timestamp('created_at')->nullable()->index();
            $t->index(['chat_room_id', 'id']);
        });

        Schema::create('badges', function (Blueprint $t) {
            $t->id();
            $t->string('name_tr', 60);
            $t->string('name_en', 60)->nullable();
            $t->string('icon', 40)->default('bi-award');
            $t->string('color', 7)->default('#f5a524');
            $t->string('metric', 32); // approved_tasks, offers, best_streak, level, referrals, withdrawals, crowns
            $t->unsignedInteger('threshold');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('user_badges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at')->nullable();
            $t->unique(['user_id', 'badge_id']);
        });

        Schema::create('social_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('platform_id')->constrained()->cascadeOnDelete();
            $t->string('handle', 100);
            $t->timestamps();
            $t->unique(['user_id', 'platform_id']);
            $t->unique(['platform_id', 'handle']);
        });
        Schema::table('campaigns', function (Blueprint $t) {
            $t->boolean('requires_account')->default(false);
        });
        Schema::table('task_claims', function (Blueprint $t) {
            $t->string('account_handle', 100)->nullable();
        });

        Schema::table('daily_goals', function (Blueprint $t) {
            $t->string('reward_type', 8)->default('money'); // money | key | ticket
        });
        Schema::create('wheel_segments', function (Blueprint $t) {
            $t->id();
            $t->string('label', 40);
            $t->string('type', 8); // money | key | shield | ticket | none
            $t->decimal('amount', 10, 2)->default(0);
            $t->unsignedInteger('weight')->default(10);
            $t->string('color', 7)->default('#5b3df5');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('wheel_spins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('wheel_segment_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 8);
            $t->decimal('amount', 10, 2)->default(0);
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('lottery_draws', function (Blueprint $t) {
            $t->id();
            $t->timestamp('draw_at')->index();
            $t->decimal('prize', 10, 2);
            $t->string('status', 8)->default('open'); // open | drawn | empty
            $t->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('tickets_total')->default(0);
            $t->timestamps();
        });
        Schema::create('lottery_tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lottery_draw_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('count')->default(0);
            $t->timestamps();
            $t->unique(['lottery_draw_id', 'user_id']);
        });

        Schema::create('castles', function (Blueprint $t) {
            $t->id();
            $t->string('name_tr', 40);
            $t->string('name_en', 40)->nullable();
            $t->string('emoji', 16)->default('🏰');
            $t->string('color', 7)->default('#5b3df5');
            $t->timestamps();
        });
        Schema::create('castle_results', function (Blueprint $t) {
            $t->id();
            $t->string('period', 10)->unique(); // hafta başı Y-m-d
            $t->foreignId('castle_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('score')->default(0);
            $t->unsignedInteger('winners')->default(0);
            $t->timestamps();
        });
        Schema::create('town_items', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 8)->default('pet'); // şimdilik yalnız evcil hayvan
            $t->string('name_tr', 40);
            $t->string('name_en', 40)->nullable();
            $t->string('emoji', 16);
            $t->unsignedInteger('price');
            $t->unsignedSmallInteger('min_level')->default(1);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('user_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('town_item_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at')->nullable();
            $t->unique(['user_id', 'town_item_id']);
        });
        Schema::create('boss_events', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->string('emoji', 16)->default('🐉');
            $t->unsignedInteger('hp');
            $t->unsignedInteger('damage')->default(0);
            $t->decimal('prize_pool', 10, 2);
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->string('status', 10)->default('active'); // active | won | lost
            $t->timestamps();
        });
        Schema::create('boss_hits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('boss_event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('damage')->default(0);
            $t->decimal('reward', 10, 2)->default(0);
            $t->timestamps();
            $t->unique(['boss_event_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['boss_hits', 'boss_events', 'user_items', 'town_items', 'castle_results', 'castles', 'lottery_tickets', 'lottery_draws', 'wheel_spins', 'wheel_segments', 'social_accounts', 'user_badges', 'badges', 'chat_messages', 'chat_room_members', 'chat_rooms'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
        Schema::table('daily_goals', fn (Blueprint $t) => $t->dropColumn('reward_type'));
        Schema::table('task_claims', fn (Blueprint $t) => $t->dropColumn('account_handle'));
        Schema::table('campaigns', fn (Blueprint $t) => $t->dropColumn('requires_account'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['chat_muted_until', 'wheel_keys', 'key_progress', 'town_coins', 'avatar', 'castle_id', 'castle_changed_at', 'pet_item_id', 'crown_until', 'referral_bonus_paid_at']));
    }
};
