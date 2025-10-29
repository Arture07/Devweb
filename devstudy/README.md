# DevStudy

Um mini site estilo "Duolingo de código" para praticar HTML, CSS, JavaScript, PHP e SQL. Sem login por enquanto. Guarda progresso no seu navegador (localStorage) e pode gerar exercícios pela IA (opcional).

## Funcionalidades
- Escolha de tópico e dificuldade
- Editor de código (CodeMirror)
- Exercícios de completar código com verificação flexível
- Feedback imediato e estatísticas (tentativas, acertos, streak) por tópico
- CRUD de exercícios personalizados (salvos no localStorage)
- Endpoint PHP para gerar exercícios com IA (Gemini) com fallback determinístico se não houver API key
- Stubs para persistir em MySQL futuramente

## Como rodar (Windows)
Você pode abrir o `index.html` diretamente no navegador, mas para usar o endpoint de IA e preparar o ambiente PHP/MySQL, rode via servidor:

### Opção A) PHP embutido (se tiver PHP instalado)
1. No PowerShell, vá até a pasta do projeto:
   ```powershell
   cd "c:\Users\akmar\Documents\Curso_TI\Estudo_DevWeb\devstudy"
   ```
2. Rode o servidor embutido do PHP:
   ```powershell
   php -S localhost:8000
   ```
3. Acesse http://localhost:8000/ no navegador.

### Opção B) XAMPP
1. Copie a pasta `devstudy` para `C:\xampp\htdocs\devstudy` (ou crie um VirtualHost).
2. Inicie o Apache no XAMPP.
3. Acesse http://localhost/devstudy/

## Ativar IA (opcional - Gemini)
O endpoint `php/api/ai_generate.php` usa a API do Gemini (Google AI Studio). Sem chave, ele devolve um exercício gerado por fallback.

- Crie uma chave no Google AI Studio e defina na variável de ambiente `GEMINI_API_KEY`.
- Opcional: defina `GEMINI_MODEL` (recomendado hoje: `gemini-2.5-flash` ou `gemini-2.5-pro`).

- No Windows PowerShell (sessão atual):
   ```powershell
   $Env:GEMINI_API_KEY = "sua_chave_gemini_aqui"
   # opcional
   $Env:GEMINI_MODEL = "gemini-1.5-flash"
   php -S localhost:8000
   ```
- Com XAMPP, defina a variável no ambiente do Windows e reinicie o Apache, ou adapte o script para ler de um `.env`.

A chamada usa o endpoint REST `v1beta/models/{model}:generateContent` com `generationConfig.response_mime_type = application/json`, pedindo os campos: `id, topic, difficulty, prompt, starterCode, solution, checks`.

### Usando .env (recomendado)
Você pode evitar setar variáveis no PowerShell usando um arquivo `.env` na raiz do projeto.

1) Copie `.env.example` para `.env` e preencha:
```
GEMINI_API_KEY=seu_token_aqui
GEMINI_MODEL=gemini-2.5-flash
GEMINI_API_VERSION=v1
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=devstudy
DB_USER=root
DB_PASS=
```
2) O PHP carrega esse arquivo automaticamente sempre que `php/api/ai_generate.php` ou `php/conexao.php` são chamados.

### Qual modelo escolher?
- gemini-2.5-flash: custo/latência ótimos; cobertura ampla no v1.
- gemini-2.5-pro: melhor qualidade; pode custar mais.
- Alternativas: gemini-2.0-flash (e variantes `-001`, `-lite`).

Nota: O catálogo muda com o tempo; use `http://localhost/.../php/api/ai_generate.php?debug=1&probe=1&list=1` para ver os modelos disponíveis na sua chave.

## Preparar MySQL (futuro)
1. Importe o `db.sql` no seu MySQL:
   ```sql
   SOURCE c:/Users/akmar/Documents/Curso_TI/Estudo_DevWeb/devstudy/db.sql;
   ```
2. Ajuste credenciais no `php/conexao.php` ou via variáveis de ambiente: `DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_PORT`.
3. Os endpoints em `php/api/progress.php` podem ser implementados para salvar/ler progresso.

## Estrutura
- `index.html` – UI com Bootstrap + CodeMirror
- `assets/js/exercises.js` – banco de exercícios embutido
- `assets/js/validator.js` – regras de verificação
- `assets/js/storage.js` – progresso e CRUD de exercícios personalizados (localStorage)
- `assets/js/app.js` – controlador da UI
- `php/api/ai_generate.php` – geração de exercícios com IA (ou fallback)
- `php/api/progress.php` – stub para persistência em MySQL
- `php/conexao.php` – conexão PDO MySQL
- `db.sql` – schema inicial

## Observações
- Não executamos código PHP do usuário por segurança; a verificação é por padrões/regex.
- Para SQL, as checagens são por regex de sintaxe básica.
- Adapte e expanda a lista de exercícios à vontade.

Boas práticas e próximos passos:
- [ ] Implementar salvar progresso no MySQL
- [ ] Adicionar mais exercícios por tópico e níveis
- [ ] Criar modo "aula" com teoria + exercício
- [ ] Mecanismo de dicas progressivas
