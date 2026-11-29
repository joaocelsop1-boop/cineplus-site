<?php
// Endpoint DESATIVADO (tudo51, 2026-11-29): nada no site chama api/lead.php
// (o quiz não envia leads; verificado por grep — só este arquivo inseria
// na tabela `leads`). A tabela `leads` foi mantida para o admin continuar
// exibindo/exportando os contatos antigos. Se um formulário de captura
// voltar a existir, reativar este endpoint com validação + anti-spam.
header('Content-Type: application/json; charset=utf-8');
http_response_code(410);
echo json_encode(['ok' => false, 'error' => 'Endpoint desativado']);
