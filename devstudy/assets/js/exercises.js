// Exercises: banco embutido + utilitários
// Cada exercício: { id, topic, difficulty, prompt, starterCode, solution, checks? }

const Exercises = (() => {
  const topics = ["HTML", "CSS", "JavaScript", "PHP", "SQL", "CRUD_DB", "CRUD_LocalStorage"];

  // Alguns exercícios prontos; você pode adicionar mais no futuro
  const bank = [
    // --- CRUD com banco de dados ---
    {
      id: "crud_db_hard_1",
      topic: "CRUD_DB",
      difficulty: "hard",
      prompt: "Implemente as rotas PHP para um CRUD de usuários (listar, criar, editar, deletar) usando PDO e MySQL. Separe cada rota em um arquivo: list.php, create.php, update.php, delete.php.",
      multiFile: true,
      files: {
        "list.php": {
          starterCode: "<?php\n// listar usuários\n// ...",
          solution: "<?php\nrequire 'conexao.php';\n$stmt = $pdo->query('SELECT * FROM usuarios');\necho json_encode($stmt->fetchAll());"
        },
        "create.php": {
          starterCode: "<?php\n// criar usuário\n// ...",
          solution: "<?php\nrequire 'conexao.php';\n$nome = $_POST['nome'];\n$stmt = $pdo->prepare('INSERT INTO usuarios (nome) VALUES (?)');\n$stmt->execute([$nome]);\necho 'ok';"
        },
        "update.php": {
          starterCode: "<?php\n// atualizar usuário\n// ...",
          solution: "<?php\nrequire 'conexao.php';\n$id = $_POST['id'];\n$nome = $_POST['nome'];\n$stmt = $pdo->prepare('UPDATE usuarios SET nome=? WHERE id=?');\n$stmt->execute([$nome, $id]);\necho 'ok';"
        },
        "delete.php": {
          starterCode: "<?php\n// deletar usuário\n// ...",
          solution: "<?php\nrequire 'conexao.php';\n$id = $_POST['id'];\n$stmt = $pdo->prepare('DELETE FROM usuarios WHERE id=?');\n$stmt->execute([$id]);\necho 'ok';"
        }
      },
      checks: [
        { type: "fileContains", file: "list.php", value: "SELECT * FROM usuarios" },
        { type: "fileContains", file: "create.php", value: "INSERT INTO usuarios" },
        { type: "fileContains", file: "update.php", value: "UPDATE usuarios" },
        { type: "fileContains", file: "delete.php", value: "DELETE FROM usuarios" }
      ]
    },
    {
      id: "crud_db_ultra_1",
      topic: "CRUD_DB",
      difficulty: "ultra",
      prompt: "Implemente um CRUD completo de produtos (produtos: id, nome, preco) em PHP, com arquivos separados para cada rota (list, create, update, delete), usando prepared statements e validação básica.",
      multiFile: true,
      files: {
        "list.php": {
          starterCode: "<?php\n// listar produtos\n// ...",
          solution: "<?php\nrequire 'conexao.php';\n$stmt = $pdo->query('SELECT * FROM produtos');\necho json_encode($stmt->fetchAll());"
        },
        "create.php": {
          starterCode: "<?php\n// criar produto\n// ...",
          solution: "<?php\nrequire 'conexao.php';\n$nome = $_POST['nome'];\n$preco = floatval($_POST['preco']);\nif(!$nome || $preco<=0) die('erro');\n$stmt = $pdo->prepare('INSERT INTO produtos (nome, preco) VALUES (?, ?)');\n$stmt->execute([$nome, $preco]);\necho 'ok';"
        },
        "update.php": {
          starterCode: "<?php\n// atualizar produto\n// ...",
          solution: "<?php\nrequire 'conexao.php';\n$id = $_POST['id'];\n$nome = $_POST['nome'];\n$preco = floatval($_POST['preco']);\nif(!$nome || $preco<=0) die('erro');\n$stmt = $pdo->prepare('UPDATE produtos SET nome=?, preco=? WHERE id=?');\n$stmt->execute([$nome, $preco, $id]);\necho 'ok';"
        },
        "delete.php": {
          starterCode: "<?php\n// deletar produto\n// ...",
          solution: "<?php\nrequire 'conexao.php';\n$id = $_POST['id'];\n$stmt = $pdo->prepare('DELETE FROM produtos WHERE id=?');\n$stmt->execute([$id]);\necho 'ok';"
        }
      },
      checks: [
        { type: "fileContains", file: "list.php", value: "SELECT * FROM produtos" },
        { type: "fileContains", file: "create.php", value: "INSERT INTO produtos" },
        { type: "fileContains", file: "update.php", value: "UPDATE produtos" },
        { type: "fileContains", file: "delete.php", value: "DELETE FROM produtos" },
        { type: "fileContains", file: "create.php", value: "prepared" }
      ]
    },
    // --- CRUD com LocalStorage ---
    {
      id: "crud_local_hard_1",
      topic: "CRUD_LocalStorage",
      difficulty: "hard",
      prompt: "Implemente um CRUD de tarefas em JavaScript, salvando no localStorage. Separe cada função em um arquivo: list.js, create.js, update.js, delete.js.",
      multiFile: true,
      files: {
        "list.js": {
          starterCode: "// listar tarefas\n// ...",
          solution: "function listarTarefas(){\n  return JSON.parse(localStorage.getItem('tarefas')||'[]');\n}"
        },
        "create.js": {
          starterCode: "// criar tarefa\n// ...",
          solution: "function criarTarefa(t){\n  const arr = listarTarefas();\n  arr.push(t);\n  localStorage.setItem('tarefas', JSON.stringify(arr));\n}"
        },
        "update.js": {
          starterCode: "// atualizar tarefa\n// ...",
          solution: "function atualizarTarefa(idx, t){\n  const arr = listarTarefas();\n  arr[idx] = t;\n  localStorage.setItem('tarefas', JSON.stringify(arr));\n}"
        },
        "delete.js": {
          starterCode: "// deletar tarefa\n// ...",
          solution: "function deletarTarefa(idx){\n  const arr = listarTarefas();\n  arr.splice(idx,1);\n  localStorage.setItem('tarefas', JSON.stringify(arr));\n}"
        }
      },
      checks: [
        { type: "fileContains", file: "list.js", value: "localStorage.getItem" },
        { type: "fileContains", file: "create.js", value: "localStorage.setItem" },
        { type: "fileContains", file: "update.js", value: "arr[idx]" },
        { type: "fileContains", file: "delete.js", value: "splice" }
      ]
    },
    {
      id: "crud_local_ultra_1",
      topic: "CRUD_LocalStorage",
      difficulty: "ultra",
      prompt: "Implemente um CRUD de notas (notas: id, texto, data) em JavaScript, cada operação em um arquivo (list, create, update, delete), persistindo no localStorage e validando id único.",
      multiFile: true,
      files: {
        "list.js": {
          starterCode: "// listar notas\n// ...",
          solution: "function listarNotas(){\n  return JSON.parse(localStorage.getItem('notas')||'[]');\n}"
        },
        "create.js": {
          starterCode: "// criar nota\n// ...",
          solution: "function criarNota(nota){\n  const arr = listarNotas();\n  if(arr.some(n=>n.id===nota.id)) throw new Error('id duplicado');\n  arr.push(nota);\n  localStorage.setItem('notas', JSON.stringify(arr));\n}"
        },
        "update.js": {
          starterCode: "// atualizar nota\n// ...",
          solution: "function atualizarNota(id, texto, data){\n  const arr = listarNotas();\n  const idx = arr.findIndex(n=>n.id===id);\n  if(idx<0) throw new Error('não existe');\n  arr[idx].texto = texto;\n  arr[idx].data = data;\n  localStorage.setItem('notas', JSON.stringify(arr));\n}"
        },
        "delete.js": {
          starterCode: "// deletar nota\n// ...",
          solution: "function deletarNota(id){\n  const arr = listarNotas();\n  const idx = arr.findIndex(n=>n.id===id);\n  if(idx<0) throw new Error('não existe');\n  arr.splice(idx,1);\n  localStorage.setItem('notas', JSON.stringify(arr));\n}"
        }
      },
      checks: [
        { type: "fileContains", file: "list.js", value: "localStorage.getItem" },
        { type: "fileContains", file: "create.js", value: "id duplicado" },
        { type: "fileContains", file: "update.js", value: "findIndex" },
        { type: "fileContains", file: "delete.js", value: "splice" }
      ]
    },
    // --- HTML ---
    {
      id: "html_3",
      topic: "HTML",
      difficulty: "hard",
      prompt: "Reestruture o layout usando header, nav, main e footer (landmarks semânticos).",
      starterCode: '<div class="topo">Topo</div>\n<div class="menu">Menu</div>\n<div>Conteúdo</div>\n<div>Rodapé</div>',
      solution: '<header>Topo</header>\n<nav>Menu</nav>\n<main>Conteúdo</main>\n<footer>Rodapé</footer>',
      checks: [
        { type: "contains", value: "<header>" },
        { type: "contains", value: "<nav>" },
        { type: "contains", value: "<main>" },
        { type: "contains", value: "<footer>" }
      ]
    },
    {
      id: "html_4",
      topic: "HTML",
      difficulty: "ultra",
      prompt: "Inclua header, nav (com aria-label), main, aside, footer e alt em todas as imagens.",
      starterCode: '<div class="topo">Topo</div>\n<div class="menu">Menu</div>\n<div><img src=logo.png></div>\n<div class="lateral">Links</div>\n<div>Rodapé</div>',
      solution: '<header>Topo</header>\n<nav aria-label="principal">Menu</nav>\n<main><img src=logo.png alt="Logo principal"></main>\n<aside>Links</aside>\n<footer>Rodapé</footer>',
      checks: [
        { type: "regex", value: /<header>/ },
        { type: "regex", value: /<nav[^>]*aria-label/ },
        { type: "regex", value: /<main>/ },
        { type: "regex", value: /<aside>/ },
        { type: "regex", value: /<footer>/ },
        { type: "regex", value: /alt=/ }
      ]
    },
  // --- CSS ---
    {
      id: "css_3",
      topic: "CSS",
      difficulty: "hard",
      prompt: "Implemente um layout grid 2x2 com gap de 16px.",
      starterCode: ".grid { /* seu código */ }",
      solution: ".grid { display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: auto auto; gap: 16px; }",
      checks: [
        { type: "regex", value: /display\s*:\s*grid/ },
        { type: "regex", value: /grid-template-columns/ },
        { type: "regex", value: /gap\s*:\s*16px/ }
      ]
    },
    {
      id: "css_4",
      topic: "CSS",
      difficulty: "ultra",
      prompt: "Defina grid-template-areas e uma media query para telas pequenas.",
      starterCode: ".page { /* grid aqui */ }\n.header { }\n.sidebar { }\n.content { }\n.footer { }",
      solution: ".page { display: grid; grid-template-areas: 'header header' 'sidebar content' 'footer footer'; grid-template-columns: 200px 1fr; gap: 16px; }\n@media (max-width: 600px){ .page { grid-template-areas: 'header' 'content' 'sidebar' 'footer'; grid-template-columns: 1fr; } }",
      checks: [
        { type: "regex", value: /display\s*:\s*grid/ },
        { type: "regex", value: /grid-template-areas/ },
        { type: "regex", value: /@media\s*\(/ }
      ]
    },
  // --- JavaScript ---
    {
      id: "js_3",
      topic: "JavaScript",
      difficulty: "hard",
      prompt: "Refatore para usar Array.reduce e somar todos os valores do array.",
      starterCode: "function somaArray(arr){\n  let total = 0;\n  for(let i=0;i<arr.length;i++){\n    total += arr[i];\n  }\n  return total;\n}",
      solution: "function somaArray(arr){\n  return arr.reduce((acc, n) => acc + n, 0);\n}",
      checks: [
        { type: "regex", value: /reduce\s*\(/ },
        { type: "regex", value: /=>/ }
      ]
    },
    {
      id: "js_4",
      topic: "JavaScript",
      difficulty: "ultra",
      prompt: "Agrupe compras por categoria usando map e reduce, retornando objeto {categoria: total}.",
      starterCode: "function totalPorCategoria(compras){\n  // compras: [{categoria:'livros', valor: 30}, ...]\n  const resultado = {};\n  for (let i=0;i<compras.length;i++){\n    const c = compras[i];\n    if(!resultado[c.categoria]) resultado[c.categoria] = 0;\n    resultado[c.categoria] += c.valor;\n  }\n  return resultado;\n}",
      solution: "function totalPorCategoria(compras){\n  const pares = compras.map(c => [c.categoria, c.valor]);\n  const mapa = pares.reduce((acc, [cat, val]) => {\n    const atual = acc.get(cat) || 0;\n    acc.set(cat, atual + val);\n    return acc;\n  }, new Map());\n  const obj = {};\n  for (const [k,v] of mapa) obj[k] = v;\n  return obj;\n}",
      checks: [
        { type: "regex", value: /map\s*\(/ },
        { type: "regex", value: /reduce\s*\(/ },
        { type: "regex", value: /=>/ },
        { type: "regex", value: /new\s+Map\s*\(/ }
      ]
    },
  // --- PHP ---
    {
      id: "php_3",
      topic: "PHP",
      difficulty: "hard",
      prompt: "Implemente uma função que retorna apenas os números pares de um array.",
      starterCode: "<?php\nfunction filtrarPares($nums){\n  // seu código\n}\n",
      solution: "<?php\nfunction filtrarPares($nums){\n  $out = [];\n  foreach($nums as $n){ if($n % 2 === 0) $out[] = $n; }\n  return $out;\n}\n",
      checks: [
        { type: "regex", value: /function\s+filtrarPares/ },
        { type: "regex", value: /return\s+\$out/ }
      ]
    },
    {
      id: "php_4",
      topic: "PHP",
      difficulty: "ultra",
      prompt: "Implemente processar($nums) que filtra pares e devolve cada um multiplicado por 3 (use array_filter e array_map).",
      starterCode: "<?php\nfunction processar($nums){\n  // use array_filter e array_map\n}\n",
      solution: "<?php\nfunction processar($nums){\n  $pares = array_filter($nums, function($n){ return $n % 2 === 0; });\n  return array_map(function($n){ return $n * 3; }, $pares);\n}\n",
      checks: [
        { type: "regex", value: /array_filter\s*\(/ },
        { type: "regex", value: /array_map\s*\(/ },
        { type: "regex", value: /function\s*\(/ }
      ]
    },
  // --- SQL ---
    {
      id: "sql_3",
      topic: "SQL",
      difficulty: "hard",
      prompt: "Liste o nome do cliente e a quantidade de pedidos, ordenando por quantidade desc.",
      starterCode: 'SELECT ??? FROM clientes c ??? pedidos p ??? ORDER BY ??? DESC;',
      solution: 'SELECT c.nome, COUNT(p.id) total FROM clientes c JOIN pedidos p ON p.cliente_id = c.id GROUP BY c.nome ORDER BY total DESC;',
      checks: [
        { type: "regex", value: /join\s+pedidos/ },
        { type: "regex", value: /group\s+by/ },
        { type: "regex", value: /order\s+by\s+total\s+desc/ }
      ]
    },
    {
      id: "sql_4",
      topic: "SQL",
      difficulty: "ultra",
      prompt: "Para clientes e pedidos, traga cliente, total de pedidos e só retenha quem tem 2+ pedidos; ordene por total desc.",
      starterCode: 'SELECT ??? FROM clientes c ??? pedidos p ??? GROUP BY ??? HAVING ??? ORDER BY ??? DESC;',
      solution: 'SELECT c.nome, COUNT(p.id) total FROM clientes c JOIN pedidos p ON p.cliente_id = c.id GROUP BY c.nome HAVING COUNT(p.id) >= 2 ORDER BY total DESC;',
      checks: [
        { type: "regex", value: /join\s+pedidos/ },
        { type: "regex", value: /group\s+by/ },
        { type: "regex", value: /having\s+count/ },
        { type: "regex", value: /order\s+by\s+total\s+desc/ }
      ]
    },
    {
      id: "html_1",
      topic: "HTML",
      difficulty: "easy",
      prompt: "Complete a tag de link para carregar o Bootstrap CSS (rel='stylesheet').",
      starterCode:
        '<link ???="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">',
      solution:
        '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">',
      checks: [{ type: "contains", value: 'rel="stylesheet"' }],
    },
    {
      id: "html_2",
      topic: "HTML",
      difficulty: "medium",
      prompt: "Crie um input de e-mail com placeholder 'seu@email.com' e classe 'form-control'.",
      starterCode: '<input type="email" class="???" placeholder="???">',
      solution: '<input type="email" class="form-control" placeholder="seu@email.com">',
      checks: [
        { type: "contains", value: 'type="email"' },
        { type: "contains", value: 'class="form-control"' },
        { type: "contains", value: 'placeholder="seu@email.com"' },
      ],
    },
    {
      id: "css_1",
      topic: "CSS",
      difficulty: "easy",
      prompt: "Aplique cor de fundo azul (#0d6efd) ao botão com classe .btn-primary.",
      starterCode: ".btn-primary { background-color: ???; }",
      solution: ".btn-primary { background-color: #0d6efd; }",
      checks: [{ type: "regex", value: /background-color\s*:\s*#0d6efd\s*;?/i }],
    },
    {
      id: "css_2",
      topic: "CSS",
      difficulty: "medium",
      prompt: "Deixe o texto do elemento .title em negrito e centralizado.",
      starterCode: ".title { font-weight: ???; text-align: ???; }",
      solution: ".title { font-weight: bold; text-align: center; }",
      checks: [
        { type: "regex", value: /font-weight\s*:\s*(bold|700)\s*;?/i },
        { type: "regex", value: /text-align\s*:\s*center\s*;?/i },
      ],
    },
    {
      id: "js_1",
      topic: "JavaScript",
      difficulty: "easy",
      prompt: "Complete a função para retornar a soma de a e b.",
      starterCode: "function soma(a, b) {\n  // retorne a soma\n  return ???;\n}",
      solution: "function soma(a, b) {\n  return a + b;\n}",
      checks: [{ type: "regex", value: /return\s+a\s*\+\s*b\s*;?/ }],
    },
    {
      id: "js_2",
      topic: "JavaScript",
      difficulty: "medium",
      prompt: "Declare uma constante chamada baseUrl com o valor 'https://api.exemplo.com'.",
      starterCode: "const ??? = 'https://api.exemplo.com';",
      solution: "const baseUrl = 'https://api.exemplo.com';",
      checks: [{ type: "regex", value: /const\s+baseUrl\s*=\s*['\"]https:\/\/api\.exemplo\.com['\"]/ }],
    },
    {
      id: "php_1",
      topic: "PHP",
      difficulty: "easy",
      prompt: "Defina uma variável $nome com o valor 'Maria' e faça um echo dela.",
      starterCode: "<?php\n// seu código aqui\n$??? = 'Maria';\necho ???;",
      solution: "<?php\n$nome = 'Maria';\necho $nome;",
      checks: [
        { type: "contains", value: "$nome" },
        { type: "regex", value: /\$nome\s*=\s*['\"]Maria['\"]/ },
        { type: "regex", value: /echo\s*\$nome\s*;?/ },
      ],
    },
    {
      id: "php_2",
      topic: "PHP",
      difficulty: "medium",
      prompt: "Crie uma função PHP 'dobro' que retorne o dobro de um número.",
      starterCode: "<?php\nfunction dobro($n) {\n  // seu código\n  return ???;\n}",
      solution: "<?php\nfunction dobro($n) {\n  return $n * 2;\n}",
      checks: [{ type: "regex", value: /return\s*\$n\s*\*\s*2\s*;?/ }],
    },
    {
      id: "sql_1",
      topic: "SQL",
      difficulty: "easy",
      prompt: "Escreva um SELECT para buscar todas as colunas da tabela clientes.",
      starterCode: "SELECT ??? FROM clientes;",
      solution: "SELECT * FROM clientes;",
      checks: [{ type: "regex", value: /select\s*\*\s*from\s*clientes\s*;?/i }],
    },
    {
      id: "sql_2",
      topic: "SQL",
      difficulty: "medium",
      prompt: "Escreva um SELECT das colunas id e nome da tabela clientes, ordenado por nome.",
      starterCode: "SELECT id, nome FROM clientes ORDER BY ???;",
      solution: "SELECT id, nome FROM clientes ORDER BY nome;",
      checks: [{ type: "regex", value: /order\s+by\s+nome\s*;?/i }],
    },
  ];

  function pickRandom(topic, difficulty = "easy") {
    const pool = bank.filter((e) => e.topic === topic && (!difficulty || e.difficulty === difficulty));
    if (pool.length === 0) return null;
    return pool[Math.floor(Math.random() * pool.length)];
  }

  function byId(id) {
    return bank.find((e) => e.id === id) || null;
  }

  return { topics, bank, pickRandom, byId };
})();
