<?php

namespace App\Offerwalls;

use App\Models\OfferwallNetwork;
use Illuminate\Http\Request;

/**
 * Her offerwall ağı bir sürücüdür. Yeni ağ eklemek için bu arayüzü uygulayan bir sınıf yazıp
 * OfferwallManager::DRIVERS listesine eklemek yeterli.
 */
interface Driver
{
    /** İmzayı doğrular ve postback'i ortak biçime çevirir. Geçersizse InvalidPostback fırlatır. */
    public function parse(Request $request, OfferwallNetwork $network): PostbackResult;

    /** Ağa dönülecek başarılı yanıt gövdesi. */
    public function successResponse(): string;

    /** Yönetim panelinde gösterilecek postback adresi şablonu. */
    public function postbackTemplate(OfferwallNetwork $network): string;
}
