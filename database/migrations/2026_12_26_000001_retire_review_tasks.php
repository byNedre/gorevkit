<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Ücret karşılığı yorum/puan (Google Haritalar, uygulama mağazası) ve "organik hit" görev türleri
 * platform kurallarına ve tüketici mevzuatına aykırı olabileceği için varsayılan pakette yer almıyor.
 * Kurulu sitelerde bu türler yeni kampanyalara kapatılır; açık kampanyalar etkilenmez.
 * Yönetici isterse Platform ve Görev Türleri sayfasından kendi sorumluluğunda yeniden açabilir.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('task_types')->whereIn('name_tr', ['Google Haritalar yorumu', 'Uygulama yorumu', 'Aramadan site ziyareti (organik hit)'])
            ->update(['is_active' => false]);
    }

    public function down(): void {}
};
