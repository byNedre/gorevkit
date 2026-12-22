<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username', 32)->unique();
            $table->string('email')->unique();
            $table->string('phone', 20)->nullable();
            $table->string('city', 64)->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->date('birth_date')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role', 16)->default('user'); // user | admin
            $table->string('locale', 5)->nullable();
            // Önbellek bakiyeler: tek gerçek kaynak ledger_entries, bu alanlar yalnız WalletService ile değişir.
            $table->decimal('earn_balance', 14, 2)->default(0);
            $table->decimal('ad_balance', 14, 2)->default(0);
            $table->decimal('total_earned', 14, 2)->default(0);
            $table->unsignedInteger('approved_tasks')->default(0);
            $table->unsignedInteger('rejected_tasks')->default(0);
            $table->unsignedInteger('xp')->default(0);
            $table->foreignId('referred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('referral_code', 16)->unique();
            $table->string('register_ip', 45)->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->boolean('is_banned')->default(false);
            $table->string('ban_reason')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value')->nullable();
        });

        Schema::create('platforms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64);
            $table->string('slug', 64)->unique();
            $table->string('icon', 64)->default('bi-globe');
            $table->string('color', 16)->default('#6c757d');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('task_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_id')->constrained()->cascadeOnDelete();
            $table->string('name_tr', 128);
            $table->string('name_en', 128);
            $table->decimal('min_price', 10, 2)->default(0.50); // görev verenin ödediği en düşük birim fiyat
            $table->boolean('requires_image')->default(true);
            $table->boolean('requires_text')->default(false);
            $table->string('text_label_tr', 128)->nullable();
            $table->string('text_label_en', 128)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // görev veren
            $table->foreignId('task_type_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('target_url', 500);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('completed_count')->default(0);
            $table->unsignedInteger('reserved_count')->default(0); // ayrılmış + kanıt gönderilmiş, onay bekleyen
            $table->decimal('unit_price', 10, 2);   // görev verenin ödediği
            $table->decimal('worker_reward', 10, 2); // görev yapana giden
            $table->decimal('budget_total', 14, 2);
            $table->decimal('budget_spent', 14, 2)->default(0);
            $table->decimal('budget_refunded', 14, 2)->default(0);
            $table->unsignedInteger('daily_limit')->nullable();
            $table->enum('gender', ['any', 'male', 'female'])->default('any');
            $table->string('city', 64)->nullable();
            $table->unsignedInteger('min_approved_tasks')->default(0);
            $table->text('comment_pool')->nullable(); // satır başına bir yorum: her kullanıcıya biri atanır
            $table->string('status', 16)->default('pending'); // pending, active, paused, completed, rejected, cancelled
            $table->string('reject_reason')->nullable();
            $table->timestamps();
            $table->index(['status', 'task_type_id']);
        });

        Schema::create('task_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('reserved'); // reserved, submitted, approved, rejected, expired, cancelled
            $table->string('assigned_comment', 500)->nullable();
            $table->text('proof_text')->nullable();
            $table->string('proof_image')->nullable();
            $table->string('proof_hash', 64)->nullable()->index();
            $table->decimal('reward', 10, 2);
            $table->string('reject_reason')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['campaign_id', 'user_id']);
            $table->index(['status', 'submitted_at']);
        });

        Schema::create('hidden_campaigns', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'campaign_id']);
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('wallet', 8); // earn | ad
            $table->decimal('amount', 14, 2); // + giriş, - çıkış
            $table->decimal('balance_after', 14, 2);
            $table->string('type', 32); // task_reward, referral, offerwall, withdraw, withdraw_refund, deposit, campaign_budget, campaign_refund, transfer, admin_adjust, chargeback, bonus
            $table->string('description')->nullable();
            $table->nullableMorphs('reference');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'wallet', 'id']);
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('method', 32);
            $table->decimal('amount', 14, 2);
            $table->decimal('fee', 14, 2)->default(0);
            $table->json('details')->nullable();
            $table->string('status', 16)->default('pending'); // pending, paid, rejected
            $table->string('admin_note')->nullable();
            $table->string('payout_code', 255)->nullable(); // hediye kodu teslimi için
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('method', 32)->default('bank');
            $table->decimal('amount', 14, 2);
            $table->string('sender_name', 128)->nullable();
            $table->string('reference', 128)->nullable();
            $table->string('status', 16)->default('pending'); // pending, approved, rejected
            $table->string('admin_note')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('offerwall_networks', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 32)->unique(); // cpx, lootably, bitlabs, generic...
            $table->string('name', 64);
            $table->string('driver', 32); // hangi doğrulama sınıfı
            $table->string('category', 16)->default('offers'); // surveys | offers
            $table->string('app_id')->nullable();
            $table->string('api_key')->nullable();
            $table->string('secret_key')->nullable();
            $table->string('iframe_url', 500)->nullable(); // {user_id}, {app_id} yer tutucuları
            $table->text('allowed_ips')->nullable();
            $table->decimal('user_share', 5, 2)->default(60); // yüzde
            $table->decimal('usd_rate', 10, 4)->default(35); // 1 USD = ? site para birimi
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('offerwall_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offerwall_network_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('transaction_id', 128);
            $table->string('offer_name')->nullable();
            $table->decimal('payout_usd', 12, 4)->default(0);
            $table->decimal('reward', 14, 2)->default(0);
            $table->string('status', 16)->default('credited'); // credited, reversed, rejected
            $table->string('ip', 45)->nullable();
            $table->text('raw')->nullable();
            $table->timestamps();
            $table->unique(['offerwall_network_id', 'transaction_id']);
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title_tr');
            $table->string('title_en')->nullable();
            $table->text('body_tr')->nullable();
            $table->text('body_en')->nullable();
            $table->string('audience', 16)->default('all'); // all, worker, advertiser
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 64);
            $table->nullableMorphs('subject');
            $table->json('data')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'announcements', 'offerwall_conversions', 'offerwall_networks', 'deposits', 'withdrawals',
            'ledger_entries', 'hidden_campaigns', 'task_claims', 'campaigns', 'task_types', 'platforms', 'settings',
            'sessions', 'password_reset_tokens', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
