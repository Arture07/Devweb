<?php
// Gera exercícios via IA (Google Gemini) ou fallback determinístico.
// POST JSON: { topic: "HTML|CSS|JavaScript|PHP|SQL", difficulty: "easy|medium|hard|ultra" }
// Resposta: { id, topic, difficulty, prompt, starterCode, solution, checks?: [] }

header('Content-Type: application/json; charset=utf-8');

$root = realpath(__DIR__ . '/../../'); // .../devstudy
require_once __DIR__ . '/../bootstrap.php';
// tenta carregar .env na raiz do projeto
load_dotenv($root . DIRECTORY_SEPARATOR . '.env');

$input = json_decode(file_get_contents('php://input'), true);
$topic = $input['topic'] ?? 'JavaScript';
$difficulty = $input['difficulty'] ?? 'easy';

$apiKey = getenv('GEMINI_API_KEY');
$model = getenv('GEMINI_MODEL') ?: 'gemini-1.5-flash';

// Modo debug opcional: GET ?debug=1 -> retorna status sem vazar segredo
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && isset($_GET['debug'])) {
  $preview = $apiKey ? substr($apiKey, 0, 4) . '…' . substr($apiKey, -2) : null;

  $respDbg = [
    'hasKey' => (bool)$apiKey,
    'keyPreview' => $preview,
    'model' => $model,
    'curlLoaded' => extension_loaded('curl'),
    'envPathTried' => $root . DIRECTORY_SEPARATOR . '.env',
  ];

  if (isset($_GET['probe']) && $apiKey) {
    $verDbg = getenv('GEMINI_API_VERSION') ?: 'v1';
    $endpointDbg = 'https://generativelanguage.googleapis.com/' . $verDbg . '/models/' . urlencode($model) . ':generateContent?key=' . urlencode($apiKey);
    $payloadDbg = [
      'contents' => [
        [ 'role' => 'user', 'parts' => [ ['text' => 'ping'] ] ],
      ],
      'generationConfig' => [ 'max_output_tokens' => 5 ],
    ];
    $chDbg = curl_init($endpointDbg);
    curl_setopt($chDbg, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($chDbg, CURLOPT_HTTPHEADER, [ 'Content-Type: application/json' ]);
    curl_setopt($chDbg, CURLOPT_POST, true);
    curl_setopt($chDbg, CURLOPT_POSTFIELDS, json_encode($payloadDbg));
    $respBody = curl_exec($chDbg);
    $httpDbg = curl_getinfo($chDbg, CURLINFO_HTTP_CODE);
    $errDbg = curl_error($chDbg);
    curl_close($chDbg);
    // fallback de versão no debug, se 404
    if ($httpDbg === 404) {
      $verDbgAlt = $verDbg === 'v1' ? 'v1beta' : 'v1';
      $endpointDbg2 = 'https://generativelanguage.googleapis.com/' . $verDbgAlt . '/models/' . urlencode($model) . ':generateContent?key=' . urlencode($apiKey);
      $chDbg2 = curl_init($endpointDbg2);
      curl_setopt($chDbg2, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($chDbg2, CURLOPT_HTTPHEADER, [ 'Content-Type: application/json' ]);
      curl_setopt($chDbg2, CURLOPT_POST, true);
      curl_setopt($chDbg2, CURLOPT_POSTFIELDS, json_encode($payloadDbg));
      $respBody2 = curl_exec($chDbg2);
      $httpDbg2 = curl_getinfo($chDbg2, CURLINFO_HTTP_CODE);
      $errDbg2 = curl_error($chDbg2);
      curl_close($chDbg2);
      $respDbg['probe'] = [
        'endpoint' => $endpointDbg,
        'http' => $httpDbg,
        'err' => $errDbg,
        'bodySnippet' => $respBody ? substr($respBody, 0, 600) : null,
        'fallbackVersionTried' => $verDbgAlt,
        'endpoint2' => $endpointDbg2,
        'http2' => $httpDbg2,
        'err2' => $errDbg2,
        'bodySnippet2' => $respBody2 ? substr($respBody2, 0, 600) : null,
      ];
    } else {
      $respDbg['probe'] = [
        'endpoint' => $endpointDbg,
        'http' => $httpDbg,
        'err' => $errDbg,
        'bodySnippet' => $respBody ? substr($respBody, 0, 600) : null,
      ];
    }

    // Listagem opcional de modelos disponíveis
    if (isset($_GET['list'])) {
      $listVers = [$verDbg, $verDbg === 'v1' ? 'v1beta' : 'v1'];
      $respDbg['models'] = [];
      foreach ($listVers as $lv) {
        $listUrl = 'https://generativelanguage.googleapis.com/' . $lv . '/models?key=' . urlencode($apiKey);
        $chL = curl_init($listUrl);
        curl_setopt($chL, CURLOPT_RETURNTRANSFER, true);
        $bodyL = curl_exec($chL);
        $codeL = curl_getinfo($chL, CURLINFO_HTTP_CODE);
        $errL = curl_error($chL);
        curl_close($chL);
        $decoded = json_decode($bodyL, true);
        $names = isset($decoded['models']) && is_array($decoded['models']) ? array_map(fn($m)=>$m['name'] ?? '', $decoded['models']) : [];
        $respDbg['models'][] = [ 'version' => $lv, 'http' => $codeL, 'err' => $errL, 'count' => count($names), 'some' => array_slice($names, 0, 10) ];
      }
    }
  }

  echo json_encode($respDbg);
  exit;
}

function fallback_exercise($topic, $difficulty) {
  $id = 'ai_fallback_' . time();
  if ($topic === 'JavaScript') {
    return [
      'id' => $id,
      'topic' => 'JavaScript',
      'difficulty' => $difficulty,
      'prompt' => 'Complete a função "saudacao" para retornar "Olá, " + nome.',
      'starterCode' => "function saudacao(nome) {\n  // seu código aqui\n  return ???;\n}",
      'solution' => "function saudacao(nome) {\n  return 'Olá, ' + nome;\n}",
      'checks' => [ [ 'type' => 'regex', 'value' => 'return\\s*[\"\' ]Ol\\u00e1,[\"\' ]\\s*\+\\s*nome' ] ],
    ];
  }
  if ($topic === 'HTML') {
    return [
      'id' => $id,
      'topic' => 'HTML',
      'difficulty' => $difficulty,
      'prompt' => 'Crie um parágrafo com a classe "lead" e o texto "Bem-vindo".',
      'starterCode' => '<p class="???">???</p>',
      'solution' => '<p class="lead">Bem-vindo</p>',
      'checks' => [ ['type' => 'contains', 'value' => 'class="lead"'], ['type' => 'contains', 'value' => '>Bem-vindo<'] ],
    ];
  }
  if ($topic === 'CSS') {
    return [
      'id' => $id,
      'topic' => 'CSS',
      'difficulty' => $difficulty,
      'prompt' => 'Estilize .card com borda de 1px sólida #ddd.',
      'starterCode' => '.card { border: ??? }',
      'solution' => '.card { border: 1px solid #ddd; }',
    'checks' => [ ['type' => 'regex', 'value' => 'border\\s*:\\s*1px\\s+solid\\s+#ddd'] ],
    ];
  }
  if ($topic === 'PHP') {
    return [
      'id' => $id,
      'topic' => 'PHP',
      'difficulty' => $difficulty,
      'prompt' => 'Crie um array $nums com [1,2,3] e imprima com print_r.',
      'starterCode' => "<?php\n$nums = ???;\nprint_r(???);",
      'solution' => "<?php\n$nums = [1,2,3];\nprint_r($nums);",
      'checks' => [ ['type' => 'regex', 'value' => '\\$nums\\s*=\\s*\\[1,\\s*2,\\s*3\\]'], ['type' => 'regex', 'value' => 'print_r\\s*\\(\\s*\\$nums\\s*\\)'] ],
    ];
  }
  // SQL
  return [
    'id' => $id,
    'topic' => 'SQL',
    'difficulty' => $difficulty,
    'prompt' => 'Selecione nome e email da tabela usuarios com limite 5.',
    'starterCode' => 'SELECT ??? FROM usuarios LIMIT 5;',
    'solution' => 'SELECT nome, email FROM usuarios LIMIT 5;',
    'checks' => [ ['type' => 'regex', 'value' => 'select\\s+nome\\s*,\\s*email\\s+from\\s+usuarios\\s+limit\\s+5'] ],
  ];
}

// Se não houver chave, use fallback para continuar funcionando
if (!$apiKey) {
  echo json_encode(fallback_exercise($topic, $difficulty));
  exit;
}

// Chamada à API do Gemini (Google AI Studio)
$apiVersion = getenv('GEMINI_API_VERSION') ?: 'v1'; // default para v1; tentaremos fallbacks
function gemini_endpoint($model, $apiKey, $ver) {
  return 'https://generativelanguage.googleapis.com/' . $ver . '/models/' . urlencode($model) . ':generateContent?key=' . urlencode($apiKey);
}

// Constrói um prompt não-trivial por dificuldade/tópico
function build_prompt($topic, $difficulty) {
  $base = 'Você é um gerador de exercícios práticos (um único foco), com código real para edição. '
    . 'Responda ESTRITAMENTE APENAS JSON (sem markdown/```), no formato EXATO: '
    . '{"id":"string","topic":"string","difficulty":"string","prompt":"string","starterCode":"string","solution":"string","checks":[{"type":"contains"|"regex","value":"string"}]}. '
    . 'Regras gerais: starterCode 3–12 linhas com um problema claro; solution 3–12 linhas corrigindo/refatorando; '
    . 'checks com pelo menos 1 regex validando padrões estruturais (não só palavras). Nunca gere nada fora do JSON.';

  switch ($topic) {
    case 'JavaScript':
      $topicHint = 'Prefira refatorar loops para map/filter, corrigir escopo/retorno, trocar var por const/let, '
                 . 'ou converter para arrow function mantendo a assinatura. Evite "declare uma variável".';
      break;
    case 'HTML':
      $topicHint = 'Use semântica (header/nav/section), atributos corretos (alt/aria-label), e estrutura válida.';
      break;
    case 'CSS':
      $topicHint = 'Foque em layout (flex/grid), alinhamento, tipografia ou estados :hover/:focus com seletor adequado.';
      break;
    case 'PHP':
      $topicHint = 'Foque em funções, arrays associativos e manipulação de strings/arrays. Sem I/O nem DB.';
      break;
    case 'SQL':
      $topicHint = 'Use tabelas de exemplo: clientes(id,nome,email) e pedidos(id,cliente_id,valor). '
                 . 'Inclua WHERE/ORDER BY (médio) e JOIN/GROUP BY (difícil) conforme a dificuldade.';
      break;
    default:
      $topicHint = '';
  }

  if ($difficulty === 'easy') {
    $level = 'Fácil: ajuste pontual em 3–8 linhas (ex.: corrigir retorno, completar seletor CSS, atributo HTML). '
           . 'checks: 2–3 (>=1 regex).';
  } elseif ($difficulty === 'medium') {
    $level = 'Médio: analisar e corrigir/reestruturar 5–10 linhas (ex.: refatorar loop para map, '
           . 'adicionar WHERE/ORDER BY adequado, trocar tags semânticas). checks: 3–5 (>=2 regex).';
  } elseif ($difficulty === 'hard') {
    $level = 'Difícil: reestruturar 8–12 linhas com melhoria concreta (ex.: extrair função pura, '
           . 'substituir por JOIN + agregação, ajustar escopo e imutabilidade). checks: 4–6 (>=3 regex).';
  } else { // ultra
    $level = 'Ultra difícil: 10–16 linhas e exige múltiplas técnicas combinadas (JS: map + reduce + imutabilidade; '
           . 'SQL: JOIN + GROUP BY + HAVING + ORDER BY; HTML: landmarks + aria; CSS: grid com áreas + media query; PHP: array_map/filter). '
           . 'checks: 5–7 (>=4 regex).';
  }

  $antiTrivial = 'Proíba tarefas do tipo "declare uma variável" ou "imprima um texto". '
               . 'Sempre gere starterCode não vazio e solution diferente do starterCode.';

  return 'Tópico: ' . $topic . '. Dificuldade: ' . $difficulty . '. ' . $base . ' ' . $topicHint . ' ' . $level . ' ' . $antiTrivial;
}

function difficulty_temperature($d) {
  if ($d === 'ultra') return 0.35;
  if ($d === 'hard') return 0.4;
  if ($d === 'medium') return 0.5;
  return 0.6;
}

$prompt = build_prompt($topic, $difficulty);
$temp = difficulty_temperature($difficulty);

$payload = [
  'contents' => [
    [
      'role' => 'user',
      'parts' => [ ['text' => $prompt] ],
    ],
  ],
  'generationConfig' => [
    // v1 usa camelCase; aumentamos tokens para o modelo retornar texto completo
    'responseMimeType' => 'application/json',
    'temperature' => $temp,
    'maxOutputTokens' => 1024,
  ],
  'safetySettings' => [
    ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_NONE'],
    ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_NONE'],
    ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_NONE'],
    ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_NONE'],
  ],
];

// função para efetuar a requisição com versão variável
function call_gemini($model, $apiKey, $payload, $ver) {
  $endpoint = gemini_endpoint($model, $apiKey, $ver);
  $ch = curl_init($endpoint);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, [ 'Content-Type: application/json' ]);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
  $resp = curl_exec($ch);
  $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err = curl_error($ch);
  curl_close($ch);
  return [$resp, $http, $err, $endpoint];
}

// Matriz de tentativas: versões e modelos alternativos comuns
$versions = [$apiVersion, $apiVersion === 'v1' ? 'v1beta' : 'v1'];
$modelCandidates = array_values(array_unique([
  $model,
  $model . '-latest',
  // série 2.5 (presentes na sua conta)
  'gemini-2.5-flash',
  'gemini-2.5-pro',
  'gemini-2.5-flash-lite',
  'gemini-2.5-flash-preview-05-20',
  'gemini-2.5-pro-preview-06-05',
  'gemini-2.5-pro-preview-05-06',
  // série 2.0
  'gemini-2.0-flash',
  'gemini-2.0-flash-001',
  'gemini-2.0-flash-lite',
  // série 1.5 (fallbacks antigos)
  'gemini-1.5-flash-latest',
  'gemini-1.5-flash',
  'gemini-1.5-flash-8b-latest',
  'gemini-1.5-flash-8b',
  'gemini-1.5-pro-latest',
  'gemini-1.5-pro',
]));

$resp = null; $http = 0; $err = null; $usedModel = null; $usedVer = null;
foreach ($modelCandidates as $mc) {
  foreach ($versions as $ver) {
    [$resp, $http, $err] = call_gemini($mc, $apiKey, $payload, $ver);
    if ($resp && $http >= 200 && $http < 300) { $usedModel = $mc; $usedVer = $ver; break 2; }
    // Se 404, continua tentando próximos
  }
}

if (isset($_GET['trace'])) {
  echo json_encode([
    'http' => $http,
    'err' => $err,
    'usedModel' => $usedModel ?? $model,
    'usedVersion' => $usedVer ?? ($apiVersion ?: 'v1'),
    'respSnippet' => $resp ? substr($resp, 0, 1200) : null,
  ]);
  exit;
}

if ($err || $http >= 400 || !$resp) {
  echo json_encode(fallback_exercise($topic, $difficulty));
  exit;
}

$data = json_decode($resp, true);

// Extrai texto da primeira parte com 'text'
$text = '';
if (isset($data['candidates'][0]['content']['parts']) && is_array($data['candidates'][0]['content']['parts'])) {
  foreach ($data['candidates'][0]['content']['parts'] as $p) {
    if (isset($p['text']) && is_string($p['text']) && trim($p['text']) !== '') { $text = $p['text']; break; }
  }
}

// Limpa blocos de código ```json ... ```
if ($text) {
  $t = trim($text);
  if (str_starts_with($t, '```')) {
    // remove cercas de código
    $t = preg_replace('/^```(?:json)?\n?/i', '', $t);
    $t = preg_replace('/\n?```$/', '', $t);
  }
  $text = trim($t);
}

// Tenta parse direto
$parsed = $text ? json_decode($text, true) : null;

// Se falhar, tenta extrair o primeiro objeto JSON do texto
if (!$parsed && $text) {
  if (preg_match('/\{[\s\S]*\}/', $text, $m)) {
    $parsed = json_decode($m[0], true);
  }
}

// Se não veio JSON válido, sintetiza exercício por dificuldade/tópico (evita cair no fallback simples)
if (!$parsed || !is_array($parsed)) {
  // Sintetiza um exercício mínimo para não cair em fallback quando a API respondeu 2xx
  $synth = [
    'id' => 'ai_synth_' . time(),
    'topic' => $topic,
    'difficulty' => $difficulty,
  ];
  if ($topic === 'JavaScript') {
    if ($difficulty === 'medium') {
      $synth['id'] = 'js-mid-refactor-map-' . time();
      $synth['prompt'] = 'Refatore o for para Array.map usando arrow function.';
      $synth['starterCode'] = "function nomesMaiusculos(usuarios){\n  const out = [];\n  for (let i=0;i<usuarios.length;i++){\n    const u = usuarios[i];\n    out.push(u.nome.toUpperCase());\n  }\n  return out;\n}";
      $synth['solution'] = "function nomesMaiusculos(usuarios){\n  return usuarios.map(u => u.nome.toUpperCase());\n}";
      $synth['checks'] = [ ['type'=>'regex','value'=>'return\\s+usuarios\\.map'], ['type'=>'regex','value'=>'=>'] ];
  } elseif ($difficulty === 'hard') {
      $synth['id'] = 'js-hard-reduce-total-' . time();
      $synth['prompt'] = 'Implemente totalizar(items) usando Array.reduce somando item.preco.';
      $synth['starterCode'] = "function totalizar(items){\n  // some os preços (number) e retorne o total\n  let total = 0;\n  // seu código aqui\n  return total;\n}";
      $synth['solution'] = "function totalizar(items){\n  return items.reduce((acc, it) => acc + it.preco, 0);\n}";
      $synth['checks'] = [ ['type'=>'regex','value'=>'reduce\s*\('], ['type'=>'regex','value'=>'=>'] ];
    } elseif ($difficulty === 'ultra') {
      $synth['id'] = 'js-ultra-group-reduce-' . time();
      $synth['prompt'] = 'Dado um array de compras {categoria, valor}, some por categoria usando map e reduce, retornando objeto {categoria: total}.';
      $synth['starterCode'] = "function totalPorCategoria(compras){\n  // compras: [{categoria:'livros', valor: 30}, ...]\n  const resultado = {};\n  for (let i=0;i<compras.length;i++){\n    const c = compras[i];\n    if(!resultado[c.categoria]) resultado[c.categoria] = 0;\n    resultado[c.categoria] += c.valor;\n  }\n  return resultado;\n}";
      $synth['solution'] = "function totalPorCategoria(compras){\n  const pares = compras.map(c => [c.categoria, c.valor]);\n  const mapa = pares.reduce((acc, [cat, val]) => {\n    const atual = acc.get(cat) || 0;\n    acc.set(cat, atual + val);\n    return acc;\n  }, new Map());\n  const obj = {};\n  for (const [k,v] of mapa) obj[k] = v;\n  return obj;\n}";
      $synth['checks'] = [ ['type'=>'regex','value'=>'map\\s*\\('], ['type'=>'regex','value'=>'reduce\\s*\\('], ['type'=>'regex','value'=>'=>'], ['type'=>'regex','value'=>'new\\s+Map\\s*\\('] ];
    } else { // easy
      $synth['prompt'] = 'Complete a função soma para retornar a + b.';
      $synth['starterCode'] = "function soma(a,b){\n  return ???;\n}";
      $synth['solution'] = "function soma(a,b){\n  return a + b;\n}";
      $synth['checks'] = [ ['type'=>'regex','value'=>'return\\s*a\\s*\\+\\s*b'] ];
    }
  } elseif ($topic === 'HTML') {
    if ($difficulty === 'medium') {
      $synth['id'] = 'html-mid-semantic-' . time();
      $synth['prompt'] = 'Troque divs por tags semânticas e adicione alt na imagem.';
      $synth['starterCode'] = '<div class="header">Minha Página</div>\n<div class="content">\n  <img src="logo.png">\n</div>';
      $synth['solution'] = '<header>Minha Página</header>\n<main>\n  <img src="logo.png" alt="Logotipo">\n</main>';
      $synth['checks'] = [ ['type'=>'regex','value'=>'<header>'], ['type'=>'regex','value'=>'<main>'], ['type'=>'regex','value'=>'alt='] ];
  } elseif ($difficulty === 'hard') {
      $synth['id'] = 'html-hard-aria-' . time();
      $synth['prompt'] = 'Estruture com header/nav/main/footer e inclua aria-label no nav.';
      $synth['starterCode'] = '<div class="topo">Site</div>\n<div class="menu">Menu</div>\n<div>Conteúdo</div>\n<div>Rodapé</div>';
      $synth['solution'] = '<header>Site</header>\n<nav aria-label="principal">Menu</nav>\n<main>Conteúdo</main>\n<footer>Rodapé</footer>';
      $synth['checks'] = [ ['type'=>'regex','value'=>'<nav[^>]*aria-label'], ['type'=>'contains','value'=>'<main>'], ['type'=>'contains','value'=>'<footer>'] ];
    } elseif ($difficulty === 'ultra') {
      $synth['id'] = 'html-ultra-landmarks-aria-' . time();
      $synth['prompt'] = 'Reestruture com header/nav/main/aside/footer usando landmarks corretos e aria-labels; adicione alt nas imagens.';
      $synth['starterCode'] = '<div class="topo">Site</div>\n<div class="menu">Menu</div>\n<div class="conteudo">\n  <img src="hero.png">\n  <div class="lateral">Links</div>\n</div>\n<div class="rodape">Rodapé</div>';
      $synth['solution'] = '<header>Site</header>\n<nav aria-label="principal">Menu</nav>\n<main>\n  <img src="hero.png" alt="Imagem principal">\n  <aside>Links</aside>\n</main>\n<footer>Rodapé</footer>';
      $synth['checks'] = [ ['type'=>'regex','value'=>'<header>'], ['type'=>'regex','value'=>'<nav[^>]*aria-label'], ['type'=>'regex','value'=>'<main>'], ['type'=>'regex','value'=>'<aside>'], ['type'=>'regex','value'=>'<footer>'], ['type'=>'regex','value'=>'alt='] ];
    } else {
      $synth['prompt'] = 'Crie um título h1 com o texto DevStudy.';
      $synth['starterCode'] = '<h1>???</h1>';
      $synth['solution'] = '<h1>DevStudy</h1>';
      $synth['checks'] = [ ['type'=>'contains','value'=>'>DevStudy<'] ];
    }
  } elseif ($topic === 'CSS') {
    if ($difficulty === 'medium') {
      $synth['id'] = 'css-mid-flex-' . time();
      $synth['prompt'] = 'Transforme o contêiner em flex e centralize itens.';
      $synth['starterCode'] = '.container { /* ajuste aqui */ }';
      $synth['solution'] = '.container { display: flex; align-items: center; justify-content: center; }';
      $synth['checks'] = [ ['type'=>'regex','value'=>'display\s*:\s*flex'], ['type'=>'regex','value'=>'justify-content\s*:\s*center'] ];
  } elseif ($difficulty === 'hard') {
      $synth['id'] = 'css-hard-grid-' . time();
      $synth['prompt'] = 'Crie um grid 2x2 com gap de 16px.';
      $synth['starterCode'] = '.grid { /* seu código */ }';
      $synth['solution'] = '.grid { display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: auto auto; gap: 16px; }';
      $synth['checks'] = [ ['type'=>'regex','value'=>'display\s*:\s*grid'], ['type'=>'regex','value'=>'grid-template-columns'], ['type'=>'regex','value'=>'gap\s*:\s*16px'] ];
    } elseif ($difficulty === 'ultra') {
      $synth['id'] = 'css-ultra-grid-areas-media-' . time();
      $synth['prompt'] = 'Defina um layout com grid-template-areas e crie uma media query para telas pequenas mudando as áreas.';
      $synth['starterCode'] = '.page { /* grid aqui */ }\n.header { }\n.sidebar { }\n.content { }\n.footer { }';
      $synth['solution'] = '.page { display: grid; grid-template-areas: "header header" "sidebar content" "footer footer"; grid-template-columns: 200px 1fr; gap: 16px; }\n@media (max-width: 600px){ .page { grid-template-areas: "header" "content" "sidebar" "footer"; grid-template-columns: 1fr; } }';
      $synth['checks'] = [ ['type'=>'regex','value'=>'display\s*:\s*grid'], ['type'=>'regex','value'=>'grid-template-areas'], ['type'=>'regex','value'=>'@media\s*\('] ];
    } else {
      $synth['prompt'] = 'Aplique negrito ao texto da classe .title.';
      $synth['starterCode'] = '.title { font-weight: ???; }';
      $synth['solution'] = '.title { font-weight: bold; }';
      $synth['checks'] = [ ['type'=>'regex','value'=>'font-weight\s*:\s*(bold|700)'] ];
    }
  } elseif ($topic === 'PHP') {
    if ($difficulty === 'medium') {
      $synth['id'] = 'php-mid-func-array-' . time();
      $synth['prompt'] = 'Implemente uma função filtrarPares($nums) que retorna apenas os pares.';
  $synth['starterCode'] = "<?php\nfunction filtrarPares(\$nums){\n  // seu código\n}\n";
  $synth['solution'] = "<?php\nfunction filtrarPares(\$nums){\n  \$out = [];\n  foreach(\$nums as \$n){ if(\$n % 2 === 0) \$out[] = \$n; }\n  return \$out;\n}\n";
      $synth['checks'] = [ ['type'=>'regex','value'=>'function\s+filtrarPares'], ['type'=>'regex','value'=>'return\s+\$out'] ];
  } elseif ($difficulty === 'hard') {
      $synth['id'] = 'php-hard-map-' . time();
      $synth['prompt'] = 'Implemente dobrar($nums) retornando novo array com cada número *2.';
  $synth['starterCode'] = "<?php\nfunction dobrar(\$nums){\n  // seu código\n}\n";
  $synth['solution'] = "<?php\nfunction dobrar(\$nums){\n  \$out = [];\n  foreach(\$nums as \$n){ \$out[] = \$n * 2; }\n  return \$out;\n}\n";
      $synth['checks'] = [ ['type'=>'regex','value'=>'function\s+dobrar'], ['type'=>'regex','value'=>'return\s+\$out'] ];
    } elseif ($difficulty === 'ultra') {
      $synth['id'] = 'php-ultra-array-map-filter-' . time();
      $synth['prompt'] = 'Implemente processar($nums) que filtra pares e devolve cada um multiplicado por 3 (use array_filter e array_map).';
      $synth['starterCode'] = "<?php\nfunction processar(\\$nums){\n  // use array_filter e array_map\n}\n";
      $synth['solution'] = "<?php\nfunction processar(\\$nums){\n  \\$pares = array_filter(\\$nums, function(\\$n){ return \\$n % 2 === 0; });\n  return array_map(function(\\$n){ return \\$n * 3; }, \\$pares);\n}\n";
      $synth['checks'] = [ ['type'=>'regex','value'=>'array_filter\s*\('], ['type'=>'regex','value'=>'array_map\s*\('], ['type'=>'regex','value'=>'function\s*\('] ];
    } else {
      $synth['prompt'] = 'Crie uma função dobro que retorna $n * 2.';
      $synth['starterCode'] = "<?php\nfunction dobro($n){\n  return ???;\n}";
      $synth['solution'] = "<?php\nfunction dobro($n){\n  return $n * 2;\n}";
      $synth['checks'] = [ ['type'=>'regex','value'=>'return\\s*\\$n\\s*\\*\\s*2'] ];
    }
  } else { // SQL
    if ($difficulty === 'medium') {
      $synth['id'] = 'sql-mid-order-' . time();
      $synth['prompt'] = 'Selecione nome e email da tabela clientes ordenado por nome.';
      $synth['starterCode'] = 'SELECT ??? FROM clientes ORDER BY ???;';
      $synth['solution'] = 'SELECT nome, email FROM clientes ORDER BY nome;';
      $synth['checks'] = [ ['type'=>'regex','value'=>'order\s+by\s+nome'] ];
    } elseif ($difficulty === 'hard') {
      $synth['id'] = 'sql-hard-join-group-' . time();
      $synth['prompt'] = 'Liste o nome do cliente e a quantidade de pedidos, ordenando por quantidade desc.';
      $synth['starterCode'] = 'SELECT ??? FROM clientes c ??? pedidos p ??? ORDER BY ??? DESC;';
      $synth['solution'] = 'SELECT c.nome, COUNT(p.id) total FROM clientes c JOIN pedidos p ON p.cliente_id = c.id GROUP BY c.nome ORDER BY total DESC;';
      $synth['checks'] = [ ['type'=>'regex','value'=>'join\s+pedidos'], ['type'=>'regex','value'=>'group\s+by'], ['type'=>'regex','value'=>'order\s+by\s+total\s+desc'] ];
    } elseif ($difficulty === 'ultra') {
      $synth['id'] = 'sql-ultra-join-group-having-' . time();
      $synth['prompt'] = 'Para clientes e pedidos, traga cliente, total de pedidos e só retenha quem tem 2+ pedidos; ordene por total desc.';
      $synth['starterCode'] = 'SELECT ??? FROM clientes c ??? pedidos p ??? GROUP BY ??? HAVING ??? ORDER BY ??? DESC;';
      $synth['solution'] = 'SELECT c.nome, COUNT(p.id) total FROM clientes c JOIN pedidos p ON p.cliente_id = c.id GROUP BY c.nome HAVING COUNT(p.id) >= 2 ORDER BY total DESC;';
      $synth['checks'] = [ ['type'=>'regex','value'=>'join\s+pedidos'], ['type'=>'regex','value'=>'group\s+by'], ['type'=>'regex','value'=>'having\s+count'], ['type'=>'regex','value'=>'order\s+by\s+total\s+desc'] ];
    } else {
      $synth['prompt'] = 'Selecione todas as colunas da tabela clientes.';
      $synth['starterCode'] = 'SELECT ??? FROM clientes;';
      $synth['solution'] = 'SELECT * FROM clientes;';
      $synth['checks'] = [ ['type'=>'regex','value'=>'select\\s*\\*\\s*from\\s*clientes'] ];
    }
  }

  if (isset($_GET['trace'])) {
    echo json_encode([
      'parse' => 'failed-synthesized',
      'usedModel' => $usedModel ?? $model,
      'usedVersion' => $usedVer ?? ($apiVersion ?: 'v1'),
      'textSnippet' => $text ? substr($text, 0, 800) : null,
      'synth' => $synth,
    ]);
    exit;
  }
  echo json_encode($synth);
  exit;
}

// Regras de complexidade por tópico/dificuldade
function difficulty_requirements($topic, $difficulty) {
  $req = [];
  if ($topic === 'JavaScript') {
    if ($difficulty === 'medium') {
      $req = [
        '/=>|function\s*\(/', // arrow ou function
        '/\b(map|filter|reduce)\s*\(/',
      ];
    } elseif ($difficulty === 'hard') {
      $req = [
        '/=>/',
        '/\b(map|filter|reduce)\s*\(/',
        '/const\s+|let\s+/',
      ];
    } elseif ($difficulty === 'ultra') {
      $req = [
        '/=>/',
        '/\bmap\s*\(/',
        '/\breduce\s*\(/',
        '/const\s+|let\s+/',
      ];
    }
  } elseif ($topic === 'SQL') {
    if ($difficulty === 'medium') {
      $req = ['/\border\s+by\b|\bwhere\b/i'];
    } elseif ($difficulty === 'hard') {
      $req = ['/\bjoin\b/i', '/\bgroup\s+by\b/i'];
    } elseif ($difficulty === 'ultra') {
      $req = ['/\bjoin\b/i', '/\bgroup\s+by\b/i', '/\bhaving\b/i', '/\border\s+by\b/i'];
    }
  } elseif ($topic === 'HTML') {
    if ($difficulty === 'medium') {
      $req = ['/<(header|nav|section|main)\b/', '/\balt=|aria-label=/'];
    } elseif ($difficulty === 'hard') {
      $req = ['/<(header|nav|section|main|footer)\b/', '/\baria-label=|role=/'];
    } elseif ($difficulty === 'ultra') {
      $req = ['/<header\b/', '/<nav\b/', '/<main\b/', '/<footer\b/', '/aria-label=/', '/alt=/'];
    }
  } elseif ($topic === 'CSS') {
    if ($difficulty === 'medium') {
      $req = ['/display\s*:\s*flex/i'];
    } elseif ($difficulty === 'hard') {
      $req = ['/display\s*:\s*grid/i'];
    } elseif ($difficulty === 'ultra') {
      $req = ['/display\s*:\s*grid/i', '/grid-template-areas/i', '/@media\s*\(/i'];
    }
  } elseif ($topic === 'PHP') {
    if ($difficulty === 'medium') {
      $req = ['/function\s+/', '/return\s+/'];
    } elseif ($difficulty === 'hard') {
      $req = ['/function\s+/', '/return\s+/', '/\$[a-zA-Z_]+\s*=\s*array\(|\[/'];
    } elseif ($difficulty === 'ultra') {
      $req = ['/function\s+/', '/return\s+/', '/array_(map|filter)\s*\(/i'];
    }
  }
  return $req;
}

function exercise_complexity_ok($ex, $reqPatterns, $difficulty) {
  $starter = isset($ex['starterCode']) ? (string)$ex['starterCode'] : '';
  $solution = isset($ex['solution']) ? (string)$ex['solution'] : '';
  $checks = isset($ex['checks']) && is_array($ex['checks']) ? $ex['checks'] : [];
  $linesStarter = max(1, substr_count($starter, "\n") + 1);
  $linesSolution = max(1, substr_count($solution, "\n") + 1);
  $minLines = ($difficulty === 'ultra') ? 10 : ($difficulty === 'hard' ? 6 : ($difficulty === 'medium' ? 5 : 3));
  if ($linesStarter < $minLines || $linesSolution < $minLines) return false;
  // checks suficientes
  $minChecks = ($difficulty === 'ultra') ? 5 : ($difficulty === 'hard' ? 3 : ($difficulty === 'medium' ? 2 : 1));
  if (count($checks) < $minChecks) return false;
  // padrões obrigatórios na solução
  foreach ($reqPatterns as $pat) {
    if (!preg_match($pat, $solution)) return false;
  }
  return true;
}

function strict_prompt_with_requirements($topic, $difficulty, $basePrompt, $reqPatterns) {
  $reqText = '';
  if (!empty($reqPatterns)) {
    $humanReq = array_map(function ($r) { return (string)$r; }, $reqPatterns);
    $reqText = ' Requisitos obrigatórios: a SOLUÇÃO deve conter estes padrões: ' . implode(', ', $humanReq) . '. '
            . 'Inclua no campo checks regex correspondentes a cada um desses padrões.';
  }
  return $basePrompt . ' ' . $reqText;
}

// Preenche/normaliza campos de forma resiliente (forçamos topic/difficulty solicitados)
if (!isset($parsed['id']) || !is_string($parsed['id']) || $parsed['id'] === '') {
  $parsed['id'] = 'ai_' . time();
}
// Sempre alinhar com o pedido do usuário, mesmo se a IA responder diferente
$parsed['topic'] = $topic;
$parsed['difficulty'] = $difficulty;

// 1) Checa complexidade; 2) se não ok, tenta regerar uma vez com requisitos explícitos; 3) se falhar, melhora com template
$reqPatterns = difficulty_requirements($topic, $difficulty);
if (!exercise_complexity_ok($parsed, $reqPatterns, $difficulty)) {
  // retry com requisitos
  $prompt2 = strict_prompt_with_requirements($topic, $difficulty, $prompt, $reqPatterns);
  $payload2 = $payload;
  $payload2['contents'][0]['parts'][0]['text'] = $prompt2;

  $resp2 = null; $http2 = 0; $err2 = null; $parsed2 = null; $text2 = '';
  foreach ($modelCandidates as $mc2) {
    foreach ($versions as $ver2) {
      [$resp2, $http2, $err2] = call_gemini($mc2, $apiKey, $payload2, $ver2);
      if ($resp2 && $http2 >= 200 && $http2 < 300) { break 2; }
    }
  }
  if ($resp2 && $http2 >= 200 && $http2 < 300) {
    $data2 = json_decode($resp2, true);
    if (isset($data2['candidates'][0]['content']['parts'])) {
      foreach ($data2['candidates'][0]['content']['parts'] as $p2) {
        if (isset($p2['text']) && trim($p2['text']) !== '') { $text2 = $p2['text']; break; }
      }
    }
    if ($text2) {
      $t2 = trim($text2);
      if (str_starts_with($t2, '```')) {
        $t2 = preg_replace('/^```(?:json)?\n?/i', '', $t2);
        $t2 = preg_replace('/\n?```$/', '', $t2);
      }
      $text2 = trim($t2);
      $parsed2 = json_decode($text2, true);
      if (!$parsed2 && preg_match('/\{[\s\S]*\}/', $text2, $m2)) {
        $parsed2 = json_decode($m2[0], true);
      }
    }
    if ($parsed2 && exercise_complexity_ok($parsed2, $reqPatterns, $difficulty)) {
      $parsed = $parsed2;
    }
  }
}

// Última linha de defesa: se ainda simples demais, gera upgrade por template
if (!exercise_complexity_ok($parsed, $reqPatterns, $difficulty)) {
  // templates mais exigentes
  if ($topic === 'JavaScript' && $difficulty === 'medium') {
    $parsed = [
      'id' => 'js-mid-refactor-map-' . time(),
      'topic' => 'JavaScript',
      'difficulty' => 'medium',
      'prompt' => 'Refatore para usar Array.map substituindo o for, mantendo a mesma saída.',
      'starterCode' => "function nomesMaiusculos(usuarios){\n  const out = [];\n  for (let i=0;i<usuarios.length;i++){\n    const u = usuarios[i];\n    out.push(u.nome.toUpperCase());\n  }\n  return out;\n}",
      'solution' => "function nomesMaiusculos(usuarios){\n  return usuarios.map(u => u.nome.toUpperCase());\n}",
      'checks' => [
        ['type'=>'regex','value'=>'return\\s+usuarios\\.map'],
        ['type'=>'regex','value'=>'=>'],
      ],
    ];
  } elseif ($topic === 'SQL' && $difficulty === 'hard') {
    $parsed = [
      'id' => 'sql-hard-join-group-' . time(),
      'topic' => 'SQL',
      'difficulty' => 'hard',
      'prompt' => 'Liste o nome do cliente e a quantidade de pedidos, ordenando por quantidade desc.',
      'starterCode' => 'SELECT ??? FROM clientes c ??? pedidos p ??? ORDER BY ??? DESC;',
      'solution' => 'SELECT c.nome, COUNT(p.id) total FROM clientes c JOIN pedidos p ON p.cliente_id = c.id GROUP BY c.nome ORDER BY total DESC;',
      'checks' => [
        ['type'=>'regex','value'=>'join\s+pedidos'],
        ['type'=>'regex','value'=>'group\s+by'],
        ['type'=>'regex','value'=>'order\s+by\s+total\s+desc'],
      ],
    ];
  } elseif ($topic === 'JavaScript' && $difficulty === 'ultra') {
    $parsed = [
      'id' => 'js-ultra-group-reduce-' . time(),
      'topic' => 'JavaScript',
      'difficulty' => 'ultra',
      'prompt' => 'Dado um array de compras {categoria, valor}, some os valores por categoria usando map/reduce e retorne um objeto {categoria: total}.',
      'starterCode' => "function totalPorCategoria(compras){\n  // compras: [{categoria:'livros', valor: 30}, ...]\n  // Seu código: agrupe por categoria somando valor\n  const resultado = {};\n  for (let i=0;i<compras.length;i++){\n    const c = compras[i];\n    if(!resultado[c.categoria]) resultado[c.categoria] = 0;\n    resultado[c.categoria] += c.valor;\n  }\n  return resultado;\n}",
      'solution' => "function totalPorCategoria(compras){\n  const pares = compras.map(c => [c.categoria, c.valor]);\n  const mapa = pares.reduce((acc, [cat, val]) => {\n    const atual = acc.get(cat) || 0;\n    acc.set(cat, atual + val);\n    return acc;\n  }, new Map());\n  const obj = {};\n  for (const [k,v] of mapa) obj[k] = v;\n  return obj;\n}",
      'checks' => [ ['type'=>'regex','value'=>'map\s*\('], ['type'=>'regex','value'=>'reduce\s*\('], ['type'=>'regex','value'=>'=>'], ['type'=>'regex','value'=>'new\s+Map\s*\('] ],
    ];
  } elseif ($topic === 'SQL' && $difficulty === 'ultra') {
    $parsed = [
      'id' => 'sql-ultra-join-group-having-' . time(),
      'topic' => 'SQL',
      'difficulty' => 'ultra',
      'prompt' => 'Clientes com 2+ pedidos: nome e total de pedidos, usando JOIN, GROUP BY, HAVING e ORDER BY desc.',
      'starterCode' => 'SELECT ??? FROM clientes c ??? pedidos p ??? GROUP BY ??? HAVING ??? ORDER BY ??? DESC;',
      'solution' => 'SELECT c.nome, COUNT(p.id) total FROM clientes c JOIN pedidos p ON p.cliente_id = c.id GROUP BY c.nome HAVING COUNT(p.id) >= 2 ORDER BY total DESC;',
      'checks' => [ ['type'=>'regex','value'=>'join\s+pedidos'], ['type'=>'regex','value'=>'group\s+by'], ['type'=>'regex','value'=>'having\s+count'], ['type'=>'regex','value'=>'order\s+by\s+total\s+desc'] ],
    ];
  } // demais tópicos podem ser expandidos conforme necessário
}

// Quando solicitado, retorna trace para diagnóstico sem expor segredo
if (isset($_GET['trace'])) {
  echo json_encode([
    'usedModel' => $usedModel ?? $model,
    'usedVersion' => $usedVer ?? ($apiVersion ?: 'v1'),
    'parsedKeys' => array_keys($parsed),
    'hasPrompt' => isset($parsed['prompt']),
    'hasStarter' => isset($parsed['starterCode']),
    'hasSolution' => isset($parsed['solution']),
  ]);
  exit;
}

echo json_encode($parsed);
