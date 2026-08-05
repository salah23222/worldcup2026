<?php
/**
 * tools/wrapup-cards.php — بطاقات ختام كأس العالم 2026 (أفضل لاعب + الإحصائيات).
 * محلّي فقط. الإخراج: Downloads/wc2026-*.png (1200×630، جاهزة للتغريد).
 *   php tools/wrapup-cards.php
 */
chdir(dirname(__DIR__));
$_SERVER['HTTP_HOST'] = 'wcup2026.org';
require __DIR__ . '/../includes/bootstrap.php';

$W = 1200; $H = 630;
$fontAr = __DIR__ . '/../assets/fonts/Amiri-Bold.ttf';
$fontEn = __DIR__ . '/../assets/fonts/Cairo-Black.ttf';
$fontNb = __DIR__ . '/../assets/fonts/Cairo-Bold.ttf';
$shape  = fn(string $s): string => class_exists('ArabicText') ? ArabicText::shape($s) : $s;
$out    = getenv('USERPROFILE') . '/Downloads';

/** يجلب صورة من URL كـGD (مع كاش) */
function grab(string $url) {
    if ($url === '') return null;
    $raw = function_exists('http_get') ? http_get($url, ['timeout' => 15, 'ua' => 'wc-card']) : @file_get_contents($url);
    return $raw !== null && $raw !== false ? @imagecreatefromstring($raw) : null;
}
/** يقصّ صورة دائريّة بحلقة ملوّنة */
function circle($src, int $d, array $ring) {
    $sw = imagesx($src); $sh = imagesy($src); $s = min($sw, $sh);
    $dst = imagecreatetruecolor($d, $d);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    $mask = imagecreatetruecolor($d, $d);
    imagecopyresampled($mask, $src, 0, 0, (int)(($sw - $s) / 2), (int)(($sh - $s) / 2) - (int)($s*0.05), $d, $d, $s, $s);
    for ($y = 0; $y < $d; $y++) for ($x = 0; $x < $d; $x++) {
        $dx = $x - $d/2; $dy = $y - $d/2;
        if ($dx*$dx + $dy*$dy <= ($d/2 - 4) * ($d/2 - 4)) imagesetpixel($dst, $x, $y, imagecolorat($mask, $x, $y));
    }
    imagedestroy($mask);
    return $dst;
}
/** نصّ عربي محاذى لليمين عند $rx */
function arR($im, int $size, int $rx, int $y, $col, string $font, string $txt) {
    $bb = imagettfbbox($size, 0, $font, $txt);
    imagettftext($im, $size, 0, (int)($rx - ($bb[2] - $bb[0])), $y, $col, $font, $txt);
    return $bb[2] - $bb[0];
}
/** نصّ متوسّط أفقياً */
function ctr($im, int $size, int $y, $col, string $font, string $txt, int $W) {
    $bb = imagettfbbox($size, 0, $font, $txt);
    imagettftext($im, $size, 0, (int)(($W - ($bb[2] - $bb[0])) / 2), $y, $col, $font, $txt);
}

/** خلفيّة داكنة + إطار ذهبي */
function board(int $W, int $H) {
    $im = imagecreatetruecolor($W, $H);
    // تدرّج بسيط عمودي
    $top = [12, 20, 38]; $bot = [7, 12, 24];
    for ($y = 0; $y < $H; $y++) {
        $t = $y / $H;
        $c = imagecolorallocate($im,
            (int)($top[0] + ($bot[0]-$top[0])*$t),
            (int)($top[1] + ($bot[1]-$top[1])*$t),
            (int)($top[2] + ($bot[2]-$top[2])*$t));
        imageline($im, 0, $y, $W, $y, $c);
    }
    $gold = imagecolorallocate($im, 214, 176, 90);
    imagefilledrectangle($im, 0, 0, $W, 8, $gold);
    imagefilledrectangle($im, 0, $H-8, $W, $H, $gold);
    return [$im, $gold];
}

$white = null; // يُعرّف داخل كل بطاقة

// ═══════════ البطاقة 1: أفضل لاعب — ميسي ═══════════
[$im, $gold] = board($W, $H);
$white = imagecolorallocate($im, 255, 255, 255);
$dim   = imagecolorallocate($im, 150, 170, 200);
$navy  = imagecolorallocate($im, 12, 20, 38);
$goldT = imagecolorallocate($im, 224, 190, 110);

ctr($im, 30, 92, $goldT, $fontAr, $shape('نجم كأس العالم 2026'), $W);

// صورة ميسي (يسار) بحلقة ذهبيّة
$photo = grab(function_exists('player_photo') ? player_photo('Lionel Messi') : '');
$px = 300; $py = 350; $pd = 300;
imagefilledellipse($im, $px, $py, $pd + 22, $pd + 22, $gold);
imagefilledellipse($im, $px, $py, $pd + 8, $pd + 8, $navy);
if ($photo) {
    $c = circle($photo, $pd, [214,176,90]);
    imagecopy($im, $c, $px - $pd/2, $py - $pd/2, 0, 0, $pd, $pd);
    imagedestroy($c); imagedestroy($photo);
} else {
    ctr($im, 40, $py, $dim, $fontEn, 'MESSI', $W);
}

// الاسم + العلم + الإحصائيات (يمين، RTL)
$rx = 1090;
arR($im, 46, $rx, 275, $white, $fontAr, $shape('ليونيل ميسي'));
imagettftext($im, 20, 0, $rx - imagettfbbox(20,0,$fontNb,'LIONEL MESSI')[2] + imagettfbbox(20,0,$fontNb,'LIONEL MESSI')[0]*-0 - (imagettfbbox(20,0,$fontNb,'LIONEL MESSI')[2]-imagettfbbox(20,0,$fontNb,'LIONEL MESSI')[0]), 308, $dim, $fontNb, 'LIONEL MESSI');
$flag = grab(function_exists('flag_url') ? flag_url('Argentina', 'w80') : '');
arR($im, 26, $rx, 356, $goldT, $fontAr, $shape('الأرجنتين'));
if ($flag) { $fw=54;$fh=(int)(imagesy($flag)*$fw/imagesx($flag)); $fr=imagescale($flag,$fw,$fh); imagecopy($im,$fr, $rx-imagettfbbox(26,0,$fontAr,$shape('الأرجنتين'))[2]-66, 335, 0,0,$fw,$fh); imagedestroy($flag);imagedestroy($fr); }

// شارات الإحصائيّات
$pillY = 430;
$pill = function(int $rx, int $y, string $ar, string $num) use ($im, $fontAr, $fontEn, $white, $gold, $navy, $shape) {
    $t = $shape($ar);
    $wA = imagettfbbox(24,0,$fontAr,$t); $wA = $wA[2]-$wA[0];
    $wN = imagettfbbox(30,0,$fontEn,$num); $wN = $wN[2]-$wN[0];
    $w = $wA + $wN + 78; $h = 62;
    $x0 = $rx - $w;
    imagefilledrectangle($im, $x0, $y, $rx, $y+$h, imagecolorallocate($im,22,34,58));
    imagefilledrectangle($im, $rx-6, $y, $rx, $y+$h, $gold);
    imagettftext($im, 24, 0, $rx - 20 - $wA, $y+40, $white, $fontAr, $t);
    imagettftext($im, 30, 0, $x0 + 22, $y+42, $gold, $fontEn, $num);
    return $w;
};
$pill($rx, $pillY, 'جائزة رجل المباراة', '5');
$pill($rx, $pillY + 78, 'أهداف في البطولة', '8');

ctr($im, 20, 600, $dim, $fontAr, $shape('الأعلى تقييماً في البطولة  ·  wcup2026.org'), $W);

$f1 = $out . '/wc2026-best-player-messi.png';
imagepng($im, $f1); imagedestroy($im);

// ═══════════ البطاقة 2: البطل + الإحصائيات ═══════════
[$im2, $gold2] = board($W, $H);
$white2 = imagecolorallocate($im2, 255, 255, 255);
$dim2   = imagecolorallocate($im2, 150, 170, 200);
$goldT2 = imagecolorallocate($im2, 224, 190, 110);

ctr($im2, 34, 96, $goldT2, $fontAr, $shape('إسبانيا بطلة العالم 2026'), $W);
ctr($im2, 20, 138, $dim2, $fontAr, $shape('فازت على الأرجنتين 1 – 0 في النهائي'), $W);

// أربع بطاقات إحصائيّة
$stats = [
    ['308', 'أهداف'],
    ['104', 'مباريات'],
    ['220', 'بطاقة'],
    ['16',  'ركلة جزاء'],
];
$bw = 250; $bh = 190; $gap = 26; $totalW = 4*$bw + 3*$gap; $sx = (int)(($W - $totalW)/2); $sy = 210;
foreach ($stats as $i => $st) {
    $x = $sx + $i*($bw+$gap);
    imagefilledrectangle($im2, $x, $sy, $x+$bw, $sy+$bh, imagecolorallocate($im2,18,28,50));
    imagefilledrectangle($im2, $x, $sy, $x+$bw, $sy+6, $gold2);
    $bb = imagettfbbox(64,0,$fontEn,$st[0]); imagettftext($im2, 64, 0, (int)($x+($bw-($bb[2]-$bb[0]))/2), $sy+95, $white2, $fontEn, $st[0]);
    $t = $shape($st[1]); $bb = imagettfbbox(26,0,$fontAr,$t); imagettftext($im2, 26, 0, (int)($x+($bw-($bb[2]-$bb[0]))/2), $sy+150, $goldT2, $fontAr, $t);
}
ctr($im2, 22, 480, $white2, $fontAr, $shape('معدّل 3.0 هدف لكل مباراة  ·  هدّاف البطولة: مبابي 10 أهداف'), $W);
ctr($im2, 20, 560, $dim2, $fontAr, $shape('شكراً كأس العالم 2026  ·  wcup2026.org'), $W);

$f2 = $out . '/wc2026-stats-recap.png';
imagepng($im2, $f2); imagedestroy($im2);

echo "OK\n$f1\n$f2\n";
