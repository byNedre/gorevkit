<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * v0.5.1: Script yalnız CPX Research ile gelir. Hazır gelen diğer duvarlar
 * (hiç kullanılmamışlarsa) silinir; oyun/teklif günlük hedefi kapatılır.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('offerwall_networks')->whereIn('slug', ['lootably', 'bitlabs', 'adgem'])->pluck('id');
        foreach ($ids as $id) {
            if (! DB::table('offerwall_conversions')->where('offerwall_network_id', $id)->exists()) {
                DB::table('offerwall_networks')->where('id', $id)->delete();
            }
        }
        DB::table('daily_goals')->where('metric', 'offers_count')->update(['is_active' => false]);
    }

    public function down(): void {}
};
