<?php
/**
 * CinePlus Root Bridge — stream-bridge.php
 *
 * Encaminha streams Xtream feitos na raiz do site
 *   https://cineplus.shop/movie/<e-mail>/<senha>/<id>.mp4
 *   https://cineplus.shop/series/<e-mail>/<senha>/<id>.mp4
 *   https://cineplus.shop/stream.php?seg=... / ?pl=...
 * para o shim:
 *   https://cineplus.shop/app/php/ibo-shim/...
 *
 * Repasse em blocos com suporte a Range (206) — o player pede os bytes que
 * quer e a ponte só repassa status, cabeçalhos e corpo, sem guardar o vídeo
 * em memória.
 *
 * Detalhe importante (HLS): a playlist .m3u8 que volta do shim traz os
 * segmentos como URLs RELATIVAS ("stream.php?seg=..."). Se a ponte
 * devolvesse isso sem tocar, o player resolveria os segmentos contra a URL
 * curta e quebraria. Por isso, quando a resposta é .m3u8, a ponte reescreve
 * essas URLs para o endereço absoluto do shim — os segmentos passam a ser
 * buscados direto de lá (mesmo host, mesma credencial na URL, funciona).
 *
 * Detalhe 2 (painel sem HLS): o painel devolve o VÍDEO (video/mp4, ~1,9 GB)
 * quando pedem .m3u8 de filme — não uma playlist. A ponte NÃO pode guardar
 * isso em memória (morreria igual ao shim). Por isso a leitura da playlist
 * tem teto de 2 MB: se passar disso, é vídeo — aborta e cai para o repasse
 * em blocos abaixo.
 *
 * O .htaccess da raiz precisa encaminhar /movie/, /series/ e /stream.php
 * para cá (ver LEIA-ME.txt).
 */
set_time_limit(0);

$SHIM = 'https://cineplus.shop/app/php/ibo-shim';

$uri = $_SERVER['REQUEST_URI'] ?? '';
$qpos = strpos($uri, '?');
$qs = ($qpos !== false) ? substr($uri, $qpos + 1) : '';
$path = ($qpos !== false) ? substr($uri, 0, $qpos) : $uri;

// ---- valida o caminho ----
$isStreamPhp = ($path === '/stream.php');
$isMedia = (bool)preg_match('#^/(movie|series)/[^/]+/[^/]+/.+$#', $path);
if (!$isStreamPhp && !$isMedia) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'nao-encontrado';
    exit;
}
if (strpos($path, '..') !== false || preg_match('/%2e%2e/i', $path)) {
    http_response_code(400);
    exit;
}

$target = $SHIM . $path . ($qs !== '' ? '?' . $qs : '');

// Playlist (.m3u8) é pequena: dá para guardar e reescrever. Vídeo (.mp4/.ts)
// é grande: tem que ir em blocos, sem guardar.
$isPlaylist = (bool)preg_match('/\.m3u8($|\?)/i', $path . ($qs !== '' ? '?' . $qs : ''));

$headers = [];
foreach (['Range', 'If-Range', 'If-Modified-Since', 'If-None-Match'] as $h) {
    $k = 'HTTP_' . strtoupper(str_replace('-', '_', $h));
    if (!empty($_SERVER[$k])) $headers[] = $h . ': ' . $_SERVER[$k];
}
$headers[] = 'User-Agent: ' . ($_SERVER['HTTP_USER_AGENT'] ?? 'CinePlus-Bridge/1.0');

function bridge_handle($target, $headers) {
    $ch = curl_init($target);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 0);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        curl_setopt($ch, CURLOPT_NOBODY, true);
    }
    return $ch;
}

if ($isPlaylist) {
    // ---- .m3u8: baixa (com teto), reescreve os segmentos, devolve ----
    $ch = bridge_handle($target, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $tooBig = false;
    curl_setopt($ch, CURLOPT_NOPROGRESS, false);
    curl_setopt($ch, CURLOPT_PROGRESSFUNCTION, function ($ch, $dlTotal, $dlNow) use (&$tooBig) {
        if ($dlNow > 2097152) { $tooBig = true; return 1; }
        return 0;
    });
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $ctype = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    if (!$tooBig) {
        $body = ($raw === false) ? '' : substr($raw, $headerSize);
        // "stream.php?seg=" / "stream.php?pl=" -> endereço absoluto do shim.
        $body = str_replace('stream.php?', $SHIM . '/stream.php?', $body);

        http_response_code($code > 0 ? $code : 502);
        header('Content-Type: ' . ($ctype !== '' ? $ctype : 'application/vnd.apple.mpegurl'));
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: no-cache');
        echo $body;
        exit;
    }
    // Passou de 2 MB: não é playlist, é o vídeo — cai para o repasse em
    // blocos abaixo (novo GET, sem guardar nada).
}

// ---- vídeo/segmento: repassa em blocos ----
$ch = bridge_handle($target, $headers);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
curl_setopt($ch, CURLOPT_HEADER, false);
curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $header) {
    $len = strlen($header);
    if (preg_match('/^HTTP\/\d+(?:\.\d+)?\s+(\d+)/i', $header, $m)) {
        http_response_code((int)$m[1]);
        return $len;
    }
    if (preg_match('/^(Content-Type|Content-Length|Content-Range|Accept-Ranges|Cache-Control|Expires|ETag|Last-Modified):/i', $header)) {
        header(trim($header));
    }
    return $len;
});
curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $data) {
    echo $data;
    flush();
    return strlen($data);
});
curl_exec($ch);
curl_close($ch);
