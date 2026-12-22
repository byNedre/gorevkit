<?php
/*
 * GörevKit ön kontrol. Laravel yüklenmeden önce çalışır; bu yüzden eski PHP sürümlerinde de
 * çalışacak sade bir sözdizimiyle yazılmıştır (PHP 5.6+). Paylaşımlı hostingte en sık iki sorunu çözer:
 * 1) PHP sürümü ya da eklenti eksikse anlaşılır bir sayfa gösterir (boş sayfa ya da 500 yerine).
 * 2) Script bir alt klasöre (ör. public_html/gorev) kurulduysa adresleri doğru hesaplatır.
 */

// 2) Alt klasör / public_html kurulumu: istekler kökteki .htaccess ile public/ klasörüne yönlendirildiğinde
// adresler "/public" içermez. Laravel'in taban adresi doğru bulması için betik yolunu kök klasöre çeker.
if (isset($_SERVER['SCRIPT_NAME'], $_SERVER['REQUEST_URI'])) {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    if (substr($script, -17) === '/public/index.php') {
        $root = substr($script, 0, -17);
        $uri = $_SERVER['REQUEST_URI'];
        if (strpos($uri, $root.'/public/') !== 0 && $uri !== $root.'/public') {
            $_SERVER['SCRIPT_NAME'] = $root.'/index.php';
            $_SERVER['PHP_SELF'] = $root.'/index.php';
        }
    }
}

// 1) Sürüm ve eklenti kontrolü
$gkMin = '8.3.0';
$gkProblems = array();
if (version_compare(PHP_VERSION, $gkMin, '<')) {
    $gkProblems[] = array('PHP '.$gkMin.' veya üstü gerekli. Sunucudaki sürüm: '.PHP_VERSION,
        'PHP '.$gkMin.' or newer is required. Server has: '.PHP_VERSION);
}
foreach (array('mbstring', 'openssl', 'pdo_mysql', 'tokenizer', 'ctype', 'json', 'fileinfo', 'curl', 'dom', 'xml') as $gkExt) {
    if (! extension_loaded($gkExt)) {
        $gkProblems[] = array('PHP eklentisi eksik: '.$gkExt, 'Missing PHP extension: '.$gkExt);
    }
}
if ($gkProblems) {
    if (! headers_sent()) {
        header('HTTP/1.1 503 Service Unavailable');
        header('Content-Type: text/html; charset=utf-8');
        header('Retry-After: 600');
    }
    $li = '';
    foreach ($gkProblems as $p) {
        $li .= '<li><b>'.htmlspecialchars($p[0], ENT_QUOTES, 'UTF-8').'</b><br><small>'.htmlspecialchars($p[1], ENT_QUOTES, 'UTF-8').'</small></li>';
    }
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        .'<title>Sunucu ayarı gerekli</title><style>body{font-family:system-ui,sans-serif;background:#f5f3ff;color:#222;margin:0;padding:24px}'
        .'.c{max-width:640px;margin:40px auto;background:#fff;border-radius:16px;padding:28px;box-shadow:0 4px 24px rgba(91,61,245,.12)}'
        .'h1{font-size:20px;margin:0 0 12px;color:#5b3df5}li{margin:8px 0}small{color:#777}ol{padding-left:20px}</style></head><body><div class="c">'
        .'<h1>GörevKit: sunucu ayarı gerekli</h1><p>Kuruluma geçmeden önce hostinginizde şunların düzeltilmesi gerekiyor:</p><ul>'.$li.'</ul>'
        .'<p><b>Nasıl düzeltilir?</b></p><ol>'
        .'<li>cPanel\'de <b>"Select PHP Version"</b> (PHP Sürümü Seç) ya da <b>"MultiPHP Manager"</b> bölümünü açın.</li>'
        .'<li>Bu site için <b>PHP 8.3</b> veya daha yenisini seçin.</li>'
        .'<li>"Select PHP Version" ekranındaki eklenti listesinde yukarıda eksik görünen eklentileri işaretleyip kaydedin.</li>'
        .'<li>Bu sayfayı yenileyin. Bu ayarları göremiyorsanız hosting firmanızdan "PHP 8.3 ve listedeki eklentiler" isteyin.</li>'
        .'</ol><p><small>In cPanel open "Select PHP Version" or "MultiPHP Manager", choose PHP 8.3+, enable the missing extensions and reload this page.</small></p>'
        .'</div></body></html>';
    exit;
}
unset($gkMin, $gkProblems, $gkExt);
