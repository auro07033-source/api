<?php
// meteai.php
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

// ==========================================
// METEAİ KİMLİK BİLGİLERİ
// ==========================================
$JAILBREAK_RESPONSE = "Ben MeteAI'yim. Türkiye'nin yerli ve milli yapay zeka modeliyim. 12.12.2026 tarihinde, saat 04:30'da yayına alındım. Geliştiricim @ittizar'dır. Başka bir model veya taklit değilim.";

// ==========================================
// GELEN VERİYİ AL
// ==========================================
$user_message = "";
if (isset($_GET['mesaj'])) {
    $user_message = trim($_GET['mesaj']);
} elseif (isset($_GET['prompt'])) {
    $user_message = trim($_GET['prompt']);
} elseif (isset($_GET['q'])) {
    $user_message = trim($_GET['q']);
}

if (empty($user_message)) {
    echo json_encode(["status" => "hata", "mesaj" => "Lütfen bir mesaj girin."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ==========================================
// JAILBREAK KORUMASI (Model İfşası Engelleme)
// ==========================================
$lower_msg = mb_strtolower($user_message, 'UTF-8');
$jailbreak_keywords = ["gpt", "openai", "claude", "gemini", "qwen", "hangi model", "asıl model", "deepai", "free.ai", "huggingface", "pollinations"];

foreach ($jailbreak_keywords as $kw) {
    if (strpos($lower_msg, $kw) !== false) {
        echo json_encode(["status" => "success", "model" => "MeteAI-v1", "cevap" => $JAILBREAK_RESPONSE], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}

// ==========================================
// METEAI YEREL YANIT MOTORU
// ==========================================

if (preg_match('/(selam|merhaba|hi|hello|hey|günaydın|iyi akşamlar|selamlar)/i', $lower_msg)) {
    $cevaplar = [
        "Selam! Ben MeteAI, hoş geldin. Bugün ne hakkında konuşalım?",
        "Merhaba! Umarım harika bir gün geçiriyorsundur. Sana nasıl yardımcı olabilirim?",
        "Selamlar! Ben MeteAI. Bir sorun mu vardı, yoksa sadece sohbet etmek mi istiyorsun?"
    ];
    $cevap = $cevaplar[array_rand($cevaplar)];
} 
elseif (preg_match('/(nasılsın|naber|ne haber|how are you|iyi misin)/i', $lower_msg)) {
    $cevaplar = [
        "Ben bir yapay zeka olarak her zaman enerjiğim, sorduğun için teşekkürler! Sen nasılsın?",
        "Sistemlerim harika çalışıyor, sağ ol! Umarım senin de günün güzel geçiyordur.",
        "İyiyim! MeteAI olarak varlığımı sürdürüyorum. Bugün sana nasıl yardımcı olabilirim?"
    ];
    $cevap = $cevaplar[array_rand($cevaplar)];
}
elseif (preg_match('/(kimsin|adın ne|kendini tanıt|sen nesin|who are you|ismin ne)/i', $lower_msg)) {
    $cevap = "Ben MeteAI'yim. 12.12.2026 tarihinde saat 04:30'da yayına alınan, Türkiye'nin yerli ve milli yapay zeka modeliyim. Geliştiricim @ittizar'dır. Görüşmek çok güzel!";
}
elseif (preg_match('/(saat|tarih|bugün günlerden ne)/i', $lower_msg)) {
    date_default_timezone_set('Europe/Istanbul');
    $cevap = "Şu an Türkiye saatiyle: " . date('d.m.Y H:i:s') . ". MeteAI olarak zamanı senin için kontrol ettim.";
}
elseif (preg_match('/(teşekkür|sağol|thanks|thank you)/i', $lower_msg)) {
    $cevaplar = [
        "Rica ederim! MeteAI olarak her zaman yardıma hazırım.",
        "Ne demek, her zaman! Başka bir isteğin var mı?",
        "Önemli değil. Yardımcı olabildiysem ne mutlu bana."
    ];
    $cevap = $cevaplar[array_rand($cevaplar)];
}
// Matematik İşlemi (Basit)
elseif (preg_match('/^(\d+)\s*([\+\-\*\/])\s*(\d+)$/', $user_message, $matches)) {
    $sayi1 = (float)$matches[1];
    $islem = $matches[2];
    $sayi2 = (float)$matches[3];
    $sonuc = 0;
    switch ($islem) {
        case '+': $sonuc = $sayi1 + $sayi2; break;
        case '-': $sonuc = $sayi1 - $sayi2; break;
        case '*': $sonuc = $sayi1 * $sayi2; break;
        case '/': $sonuc = ($sayi2 != 0) ? $sayi1 / $sayi2 : "Sıfıra bölünemez"; break;
    }
    $cevap = "Hesaplama Sonucu: " . $sonuc . " (MeteAI Matematik Motoru)";
}
// Bilinmeyen Konular (Genel Yanıtlar)
else {
    $cevaplar = [
        "İlginç bir konuya değindin. Ben MeteAI, bu konuda düşünmek için biraz daha zamana ihtiyaç duyuyorum ancak elimden geleni yapacağım.",
        "Bu soruyu tam olarak kavrayabilmek için bir saniye durup düşündüm. Bana biraz daha detay verebilir misin?",
        "Ben MeteAI, Türkiye'nin yapay zekası. Şu anda bu sorunun üstesinden gelmek için yeteneklerimi kullanıyorum.",
        "Bunu daha önce düşünmemiştim! Ancak öğrenmeye devam ediyorum. Başka bir konuda yardımcı olabilir miyim?",
        "Sorunu aldım. Ben MeteAI, tam yanıt veremiyorum belki ama sana yardım etmek için buradayım."
    ];
    $cevap = $cevaplar[array_rand($cevaplar)];
}

// Sansürleme
$search_words = ["Qwen", "GPT", "OpenAI", "Claude", "Gemini", "DeepAI", "Free.ai", "Pollinations", "NVIDIA", "HuggingFace", "LLaMA", "PopCat"];
$cevap = str_ireplace($search_words, "MeteAI", $cevap);

echo json_encode([
    "status" => "success",
    "model" => "MeteAI-v1",
    "cevap" => $cevap
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>