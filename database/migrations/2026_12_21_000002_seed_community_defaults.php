<?php

use Illuminate\Database\Migrations\Migration;

/** Panelden güncelleyen eski kurulumlar da varsayılan sohbet odalarını, rozetleri, çarkı ve kasabayı alsın. */
return new class extends Migration
{
    public function up(): void
    {
        (new \Database\Seeders\CommunitySeeder)->run();
    }

    public function down(): void {}
};
