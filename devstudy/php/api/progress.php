<?php
// Futuro: persistir o progresso no MySQL.
// Por agora, apenas um stub que retorna 501 para qualquer método.
header('Content-Type: application/json; charset=utf-8');
http_response_code(501);
echo json_encode(['message' => 'Não implementado ainda. Use localStorage.']);
