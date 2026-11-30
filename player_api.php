<?php
/**
 * CinePlus Root Bridge — player_api.php
 *
 * Encaminha chamadas Xtream feitas na raiz (https://cineplus.shop/player_api.php)
 * para o servico interno do shim (https://cineplus.shop/app/php/ibo-shim/player_api.php).
 *
 * (Código da outra IA — Lovable — mantido como veio; ele já funciona.)
 */
$qs = $_SERVER['QUERY_STRING'] ?? '';
$target = 'https://cineplus.shop/app/php/ibo-shim/player_api.php' . ($qs !== '' ? '?' . $qs : '');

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
curl_close($ch);

http_response_code($httpCode ?: 200);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
echo $response;
