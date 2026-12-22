<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_types', function (Blueprint $t) {
            $t->string('auto_verify', 32)->nullable(); // youtube_subscribe | youtube_like | telegram_join
        });
        Schema::table('task_claims', function (Blueprint $t) {
            $t->boolean('auto_verified')->default(false);
        });
        Schema::table('campaigns', function (Blueprint $t) {
            $t->string('verify_target', 128)->nullable(); // çözülmüş kanal/video kimliği
        });
        Schema::create('oauth_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('provider', 16); // google | telegram
            $t->string('provider_user_id', 64);
            $t->string('display_name', 128)->nullable();
            $t->text('access_token')->nullable();
            $t->text('refresh_token')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'provider']);
            $t->unique(['provider', 'provider_user_id']); // bir YouTube/Telegram hesabı tek üyeye bağlanır
        });

        // Hazır görev türlerine otomatik kontrol ata (kurulu sitelerde de)
        $map = ['youtube' => ['Abone ol' => 'youtube_subscribe', 'Video beğen' => 'youtube_like'], 'telegram' => ['Kanala katıl' => 'telegram_join']];
        foreach ($map as $slug => $types) {
            $pid = DB::table('platforms')->where('slug', $slug)->value('id');
            if ($pid) {
                foreach ($types as $name => $v) {
                    DB::table('task_types')->where('platform_id', $pid)->where('name_tr', $name)->update(['auto_verify' => $v]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('oauth_links');
        Schema::table('campaigns', fn (Blueprint $t) => $t->dropColumn('verify_target'));
        Schema::table('task_claims', fn (Blueprint $t) => $t->dropColumn('auto_verified'));
        Schema::table('task_types', fn (Blueprint $t) => $t->dropColumn('auto_verify'));
    }
};
