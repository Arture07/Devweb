<?php
// bootstrap.php - Carrega variáveis de ambiente a partir de um arquivo .env opcional
// Uso:
//   require_once __DIR__ . '/bootstrap.php';
//   load_dotenv($pathParaEnv); // se existir, carrega

if (!function_exists('load_dotenv')) {
  function load_dotenv($path)
  {
    if (!$path) return [];
    $real = realpath($path);
    if ($real === false || !is_file($real)) {
      return [];
    }

    $vars = [];
    $lines = file($real, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
      // Ignora comentários
      if (strpos(ltrim($line), '#') === 0) continue;
      // Suporta KEY=VALUE (com ou sem aspas)
      $pos = strpos($line, '=');
      if ($pos === false) continue;
      $key = trim(substr($line, 0, $pos));
      $val = trim(substr($line, $pos + 1));

      // remove aspas simples/duplas no início/fim
      if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
        $val = substr($val, 1, -1);
      }

      // remove comentários inline (#) se existirem (comum em .env) e espaços extras
      $hashPos = strpos($val, '#');
      if ($hashPos !== false) {
        $val = rtrim(substr($val, 0, $hashPos));
      }
      // remove ponto-e-vírgula terminal acidental
      if (substr($val, -1) === ';') {
        $val = rtrim(substr($val, 0, -1));
      }

      $vars[$key] = $val;
      // define no ambiente atual
      putenv($key . '=' . $val);
      $_ENV[$key] = $val;
      $_SERVER[$key] = $val;
    }
    return $vars;
  }
}
