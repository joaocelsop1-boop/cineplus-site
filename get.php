<?php
/**
 * CinePlus Root Bridge — get.php
 *
 * Encaminha a playlist M3U pedida na raiz (https://cineplus.shop/get.php)
 * para o servico interno do shim (https://cineplus.shop/app/php/ibo-shim/get.php).
 * O shim valida o usuario CinePlus, busca a M3U no painel do fornecedor,
 * tira a TV ao vivo e reescreve os streams para stream.php.
 * (Mesmo padrao do player_api.php da ponte.)
 */
$qs = $_SERVER['QUERY_STRING'] ?? '';
$target = 'https://cineplus.shop/app/php/ibo-shim/get.php' . ($qs !== '' ? '?' . $qs : '');

$ch = curl_init($target);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
curl_setopt($ch, CURLOPT_TIMEOUT, 60);
curl_setopt($ch, CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT'] ?? 'CinePlus-Bridge/1.0');

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if ($response === false) {
    http_response_code(502);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Playlist indisponivel.';
    exit;
}

http_response_code($httpCode ?: 200);
header('Content-Type: ' . ($contentType ?: 'application/x-mpegurl; charset=utf-8'));
header('Cache-Control: no-cache');
echo $response;
