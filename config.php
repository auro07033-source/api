<?php
// config.php — dışarıdan asla erişilemez (PHP çalıştırır, kaynağı görünmez)
if (!defined('AURUM_INTERNAL')) { http_response_code(403); exit; }

return [
    'owner' => 'https://t.me/ittizar',
    'bases' => [
        'ittizar' => 'https://ittizarservice.onrender.com',
        'forex'   => 'https://forexservisi.onrender.com',
    ],
    'services' => [
        ['id'=>'deprem','title'=>'Deprem','icon'=>'🌍','badge'=>'ÜCRETSİZ','badgeType'=>'','desc'=>'son deprem kayıtları','path'=>'ittizar:/deprem.php','proxy'=>false,'fields'=>[
            ['name'=>'limit','label'=>'limit','placeholder'=>'50','default'=>'50','type'=>'number'],
            ['name'=>'min_mag','label'=>'min. büyüklük','placeholder'=>'2.0','default'=>''],
        ]],
        ['id'=>'hava','title'=>'Hava Durumu','icon'=>'🌤','badge'=>'ÜCRETSİZ','badgeType'=>'','desc'=>'','path'=>'ittizar:/hava.php','proxy'=>false,'fields'=>[
            ['name'=>'sehir','label'=>'şehir','placeholder'=>'istanbul','default'=>'istanbul'],
        ]],
        ['id'=>'gpt','title'=>'GPT','icon'=>'🧠','badge'=>'ÜCRETSİZ','badgeType'=>'','desc'=>'','path'=>'ittizar:/gpt.php','proxy'=>false,'fields'=>[
            ['name'=>'q','label'=>'mesaj','placeholder'=>'Merhaba','default'=>'Merhaba'],
        ]],
        ['id'=>'asi','title'=>'Aşı Takvimi','icon'=>'💉','badge'=>'ÜCRETSİZ','badgeType'=>'','desc'=>'çocuk aşı takvimi','path'=>'ittizar:/asi.php','proxy'=>false,'fields'=>[
            ['name'=>'isim','label'=>'isim','placeholder'=>'Ali','default'=>'Ali'],
            ['name'=>'tarih','label'=>'doğum tarihi','placeholder'=>'gg.aa.yyyy','default'=>'03.06.2026'],
        ]],
        ['id'=>'discord','title'=>'Discord Sorgu','icon'=>'💬','badge'=>'KİŞİSEL VERİ','badgeType'=>'warn','desc'=>'id veya e-posta ile eşleştirme','path'=>'ittizar:/discordsxrg.php','proxy'=>true,'fields'=>[
            ['name'=>'q','label'=>'id / e-posta','placeholder'=>'945985471727','default'=>'945985471727'],
        ]],
        ['id'=>'interpol','title'=>'Interpol Bülten','icon'=>'🚨','badge'=>'KİŞİSEL VERİ','badgeType'=>'warn','desc'=>'kırmızı bülten araması','path'=>'forex:/intsorgu.php','proxy'=>true,'fields'=>[
            ['name'=>'name','label'=>'soyad','placeholder'=>'MATTJE','default'=>'MATTJE'],
            ['name'=>'forename','label'=>'ad','placeholder'=>'MIKHAEL FELYPE','default'=>'MIKHAEL FELYPE'],
        ]],
        ['id'=>'iban','title'=>'IBAN Çözümleme','icon'=>'🏦','badge'=>'ÜCRETSİZ','badgeType'=>'','desc'=>'iban geçerlilik ve banka bilgisi','path'=>'forex:/ibanczm.php','proxy'=>true,'fields'=>[
            ['name'=>'iban','label'=>'iban','placeholder'=>'TR33...','default'=>'TR330006100519786457841326'],
        ]],
    ],
    // Proxy'nin izinli olduğu host+path çiftleri
    'proxy_allowed' => [
        'ittizarservice.onrender.com' => ['discordsxrg.php'],
        'forexservisi.onrender.com'   => ['intsorgu.php', 'ibanczm.php'],
    ],
    // İmza için gizli anahtar — kendi rastgele 64 hex karakterle değiştir
    'hmac_secret' => 'DEGISTIR_64_HEX_RASTGELE_ANAHTAR',
    // Rate limit: 60 sn içinde en fazla X istek / IP
    'rate_limit' => ['window' => 60, 'max' => 30],
];