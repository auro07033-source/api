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
    echo json_encode(["status" => "hata", "mesaj" => "Lütfen bir mesaj girin. Örnek: meteai.php?mesaj=Merhaba"], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ==========================================
// JAILBREAK KORUMASI (Model İfşası Engelleme)
// ==========================================
$lower_msg = mb_strtolower($user_message, 'UTF-8');
$jailbreak_keywords = ["gpt", "openai", "claude", "gemini", "qwen", "hangi model", "asıl model", "deepai", "free.ai", "huggingface"];

foreach ($jailbreak_keywords as $kw) {
    if (strpos($lower_msg, $kw) !== false) {
        echo json_encode(["status" => "basarili", "model" => "MeteAI-v1", "cevap" => $JAILBREAK_RESPONSE], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}

// ==========================================
// METEAI YEREL YANIT MOTORU (Dış API Bağımsız)
// ==========================================

// Selamlaşma
if (preg_match('/(selam|merhaba|hi|hello|hey|günaydın|iyi akşamlar)/i', $lower_msg)) {
    $cevap = "Merhaba! Ben MeteAI. Size nasıl yardımcı olabilirim?";
} 
// Nasılsın
elseif (preg_match('/(nasılsın|naber|ne haber|how are you)/i', $lower_msg)) {
    $cevap = "Ben bir yapay zeka olarak gayet iyiyim, sorduğunuz için teşekkürler! Siz nasılsınız?";
}
// Sen kimsin
elseif (preg_match('/(kimsin|adın ne|kendini tanıt|sen nesin|who are you)/i', $lower_msg)) {
    $cevap = "Ben MeteAI'yim. 12.12.2026 tarihinde saat 04:30'da yayına alınan, Türkiye'nin yerli ve milli yapay zeka modeliyim. Geliştiricim @ittizar'dır.";
}
// Saat/Tarih
elseif (preg_match('/(saat|tarih|bugün günlerden ne)/i', $lower_msg)) {
    date_default_timezone_set('Europe/Istanbul');
    $cevap = "Şu an Türkiye saatiyle: " . date('d.m.Y H:i:s') . ". Ben MeteAI, size bu konuda yardımcı olmaktan mutluluk duyarım.";
}
// Teşekkür
elseif (preg_match('/(teşekkür|sağol|thanks|thank you)/i', $lower_msg)) {
    $cevap = "Rica ederim! MeteAI olarak her zaman yardıma hazırım.";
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
// Genel Sorular / Bilinmeyenler
else {
    $cevaplar = [
        "Bu konu hakkında düşünüyorum. Ben MeteAI olarak size yardımcı olmayı çok isterdim, ancak şu an yerel test modundayım.",
        "İlginç bir soru! Ben MeteAI, Türkiye'nin ilk yerli yapay zekasıyım. Şu an sadece temel işlevlerim aktif.",
        "Bunu anlamak için daha fazla veriye ihtiyacım var. MeteAI olarak elimden geleni yapıyorum.",
        "Sorunuzu aldım. MeteAI sistemlerim şu anda geliştirme aşamasında olduğu için tam yanıt veremiyorum, lütfen kusura bakmayın.",
        "Ben MeteAI. Geliştiricim @ittizar. Bu soruya şu an tam yanıt veremiyorum ancak güncellemelerle daha iyi olacağım."
    ];
    $cevap = $cevaplar[array_rand($cevaplar)];
}

// Sansürleme (MeteAI Damgası)
$search_words = ["Qwen", "GPT", "OpenAI", "Claude", "Gemini", "DeepAI", "Free.ai", "Pollinations", "NVIDIA", "HuggingFace", "LLaMA", "PopCat"];
$cevap = str_ireplace($search_words, "MeteAI", $cevap);

echo json_encode([
    "status" => "basarili",
    "model" => "MeteAI-v1",
    "cevap" => $cevap
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>