// App principal: UI + lógica

(function () {
  let editor = null;
  let currentExercise = null;
  let currentTopic = "HTML";
  let currentDifficulty = "easy";
  let lastStatus = null; // { time: Date, ok: boolean, details: string[] }
  // Evita disparar IA múltiplas vezes quando não há exercícios locais para um filtro
  const autoAIAttempt = {};
  // CRUD multi-arquivo
  let currentCrudFile = null;
  let crudFileDrafts = {}; // { [fileName]: code }

  const el = (id) => document.getElementById(id);

  function initEditor(mode) {
    if (editor) {
      editor.toTextArea();
      editor = null;
    }
    const cmMode =
      mode === "HTML"
        ? "htmlmixed"
        : mode === "CSS"
        ? "css"
        : mode === "JavaScript"
        ? "javascript"
        : mode === "PHP"
        ? "php"
        : mode === "SQL"
        ? "sql"
        : "javascript";

    editor = CodeMirror.fromTextArea(el("code"), {
      mode: cmMode,
      theme: "eclipse",
      lineNumbers: true,
      tabSize: 2,
      indentUnit: 2,
      viewportMargin: Infinity,
    });
  }

  // CRUD: renderiza tabs e gerencia troca de arquivo
  function renderCrudTabs(files, activeFile) {
    const tabs = el("crudTabs");
    tabs.innerHTML = "";
    Object.keys(files).forEach((fname) => {
      const btn = document.createElement("button");
      btn.className = "crud-tab-btn" + (fname === activeFile ? " active" : "");
      btn.textContent = fname;
      btn.onclick = () => {
        if (fname !== currentCrudFile) {
          saveCrudDraft(currentCrudFile);
          currentCrudFile = fname;
          loadCrudFile(fname);
          renderCrudTabs(files, fname);
        }
      };
      tabs.appendChild(btn);
    });
  }

  function saveCrudDraft(fname) {
    if (!fname || !editor) return;
    crudFileDrafts[fname] = editor.getValue();
    if (currentExercise && currentExercise.id) {
      Storage.setDraft(currentExercise.id + "::" + fname, crudFileDrafts[fname]);
    }
  }

  function loadCrudFile(fname) {
    if (!currentExercise || !currentExercise.files) return;
    const fileObj = currentExercise.files[fname];
    if (!fileObj) return;
    initEditor(currentExercise.topic === "CRUD_LocalStorage" ? "JavaScript" : "PHP");
    // Restaurar draft salvo ou starterCode
    let draft = crudFileDrafts[fname];
    if (!draft && currentExercise.id) {
      draft = Storage.getDraft(currentExercise.id + "::" + fname);
    }
    editor.setValue(draft || fileObj.starterCode || "");
    setTimeout(() => editor && editor.focus && editor.focus(), 0);
    // Auto-save do rascunho com debounce
    let saveTimer = null;
    editor.on("change", () => {
      if (saveTimer) clearTimeout(saveTimer);
      saveTimer = setTimeout(() => {
        saveCrudDraft(fname);
      }, 300);
    });
  }

  function setFeedback(type, messageList) {
    const fb = el("feedback");
    const html = `<div class="alert alert-${type}" role="alert">${messageList
      .map((m) => `<div>${m}</div>`)
      .join("")}</div>`;
    fb.innerHTML = html;
  }

  function setStatus(ok, details) {
    lastStatus = { time: new Date(), ok, details: details || [] };
    const s = el("statusLine");
    if (!s) return;
    const t = lastStatus.time.toLocaleTimeString();
    const label = ok ? "Sucesso" : "Falha";
    s.textContent = `Última verificação: ${label} às ${t}`;
  }

  function refreshStats() {
    const st = Storage.getStats(currentTopic);
    el("statTopic").textContent = currentTopic;
    el("statAttempts").textContent = st.attempts;
    el("statCorrect").textContent = st.correct;
    el("statStreak").textContent = st.streak;
  }

  function renderCustomList() {
    const list = Storage.getCustomExercises();
    const c = el("customList");
    if (list.length === 0) {
      c.innerHTML = '<div class="text-muted">Nenhum exercício personalizado ainda.</div>';
      return;
    }
    c.innerHTML = list
      .map(
        (i) => `<div class="item d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold">${i.topic} • ${i.difficulty}</div>
            <div class="text-muted">${i.prompt}</div>
          </div>
          <div class="d-flex gap-2">
            <button data-id="${i.id}" class="btn btn-sm btn-outline-primary" data-action="try">Praticar</button>
            <button data-id="${i.id}" class="btn btn-sm btn-outline-danger" data-action="remove">Excluir</button>
          </div>
        </div>`
      )
      .join("");

    c.querySelectorAll("button").forEach((btn) => {
      btn.addEventListener("click", () => {
        const id = btn.getAttribute("data-id");
        const action = btn.getAttribute("data-action");
        if (action === "remove") {
          Storage.removeCustom(id);
          renderCustomList();
        } else if (action === "try") {
          const found = Storage.getCustomExercises().find((e) => e.id === id);
          if (found) {
            currentTopic = found.topic;
            el("topicSelect").value = currentTopic;
            loadExercise(found);
          }
        }
      });
    });
  }

  function showLoader(show) {
    const loader = el("loaderCard");
    if (!loader) return;
    loader.style.display = show ? "flex" : "none";
  }

  function loadExercise(ex) {
    showLoader(true);
    setTimeout(() => {
      currentExercise = ex || Exercises.pickRandom(currentTopic, currentDifficulty);
      const isCrud = currentExercise && currentExercise.multiFile && currentExercise.files;
      const crudTabs = el("crudTabs");
      if (!currentExercise) {
        el("prompt").textContent = "Sem exercícios para este filtro. Tente outro.";
        if (crudTabs) crudTabs.style.display = "none";
        initEditor(currentTopic);
        editor.setValue("");
        showLoader(false);
        // Tenta gerar automaticamente via IA para este filtro se ainda não tentamos
        const key = `${currentTopic}|${currentDifficulty}`;
        if (!autoAIAttempt[key]) {
          autoAIAttempt[key] = true;
          setFeedback("info", [
            "Gerando com IA para este filtro…",
          ]);
          // dispara sem bloquear UI
          setTimeout(() => generateWithAI(), 50);
        } else {
          setFeedback("light", ["Clique em 'Gerar com IA' para tentar novamente."]);
        }
        return;
      }
      el("prompt").textContent = currentExercise.prompt;
      Storage.setLastState({ topic: currentTopic, difficulty: currentDifficulty, lastId: currentExercise.id });
      refreshStats();
      if (isCrud) {
        // Multi-arquivo CRUD
        crudTabs.style.display = "flex";
        crudFileDrafts = {};
        const fileNames = Object.keys(currentExercise.files);
        currentCrudFile = fileNames[0];
        renderCrudTabs(currentExercise.files, currentCrudFile);
        loadCrudFile(currentCrudFile);
      } else {
        if (crudTabs) crudTabs.style.display = "none";
        initEditor(currentExercise.topic);
        // Restaurar rascunho salvo (se existir), senão starterCode
        const draft = Storage.getDraft(currentExercise.id);
        editor.setValue(draft || currentExercise.starterCode || "");
        setTimeout(() => editor && editor.focus && editor.focus(), 0);
        // Auto-save do rascunho com debounce
        let saveTimer = null;
        editor.on("change", () => {
          if (saveTimer) clearTimeout(saveTimer);
          saveTimer = setTimeout(() => {
            Storage.setDraft(currentExercise.id, editor.getValue());
          }, 300);
        });
      }
      setFeedback("light", ["Preencha e clique em Verificar."]);
      showLoader(false);
    }, 120);
  }

  function showSolution() {
    if (!currentExercise) return;
    if (currentExercise.multiFile && currentExercise.files) {
      // Mostra solução do arquivo atual
      if (currentCrudFile && currentExercise.files[currentCrudFile]) {
        editor.setValue(currentExercise.files[currentCrudFile].solution || "");
      }
    } else {
      editor.setValue(currentExercise.solution || "");
    }
  }

  async function generateWithAI() {
    showLoader(true);
    try {
      const body = { topic: currentTopic, difficulty: currentDifficulty };
      const resp = await fetch("php/api/ai_generate.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body),
      });
      const data = await resp.json();
      if (data && data.id) {
        loadExercise(data);
        // Detecta se é fallback pelo prefixo do id
        const isFallback = data.id.startsWith("ai_fallback_");
        if (isFallback) {
          setFeedback("warning", ["Exercício gerado com fallback."]);
        } else {
          setFeedback("info", ["Exercício gerado com IA."]);
        }
      } else {
        setFeedback("warning", ["Não foi possível gerar agora. Usando banco local."]);
        showLoader(false);
      }
    } catch (e) {
      setFeedback("warning", ["Falha na IA. Usando banco local."]);
      showLoader(false);
    }
  }

  function checkAnswer() {
    if (!currentExercise || !editor) return;
    let result, st;
    if (currentExercise.multiFile && currentExercise.files) {
      // Coleta códigos de todos os arquivos
      const userFiles = {};
      Object.keys(currentExercise.files).forEach((fname) => {
        if (fname === currentCrudFile) {
          userFiles[fname] = editor.getValue();
        } else {
          // draft salvo ou starterCode
          let draft = crudFileDrafts[fname];
          if (!draft && currentExercise.id) {
            draft = Storage.getDraft(currentExercise.id + "::" + fname);
          }
          userFiles[fname] = draft || currentExercise.files[fname].starterCode || "";
        }
      });
      result = Validator.evaluate(currentExercise, userFiles);
      st = Storage.recordResult(currentExercise.topic, result.pass);
      setFeedback(result.pass ? "success" : "danger", result.messages);
      setStatus(result.pass, result.messages);
      refreshStats();
      if (result.pass) {
        // limpa rascunhos dos arquivos
        Object.keys(currentExercise.files).forEach((fname) => {
          Storage.setDraft(currentExercise.id + "::" + fname, "");
        });
        setTimeout(() => loadExercise(), 400);
      }
    } else {
      const userCode = editor.getValue();
      result = Validator.evaluate(currentExercise, userCode);
      st = Storage.recordResult(currentExercise.topic, result.pass);
      setFeedback(result.pass ? "success" : "danger", result.messages);
      setStatus(result.pass, result.messages);
      refreshStats();
      if (result.pass) {
        // limpa rascunho do exercício concluído
        Storage.setDraft(currentExercise.id, "");
        setTimeout(() => loadExercise(), 400); // próximo
      }
    }
  }

  function bindUI() {
    el("topicSelect").addEventListener("change", () => {
      currentTopic = el("topicSelect").value;
      loadExercise();
    });
    el("difficultySelect").addEventListener("change", () => {
      currentDifficulty = el("difficultySelect").value;
      loadExercise();
    });
    el("btnNew").addEventListener("click", () => loadExercise());
    el("btnShowSolution").addEventListener("click", showSolution);
    el("btnCheck").addEventListener("click", checkAnswer);
    el("btnSkip").addEventListener("click", () => loadExercise());
    el("btnAi").addEventListener("click", generateWithAI);
  const floating = el("btnNewFloating");
  if (floating) floating.addEventListener("click", () => loadExercise());

    // Modal adicionar custom
    const modalEl = document.getElementById("customModal");
    const modal = new bootstrap.Modal(modalEl);
    el("btnAddCustom").addEventListener("click", () => {
      el("customPrompt").value = "";
      el("customStarter").value = "";
      el("customSolution").value = "";
      el("customTopic").value = currentTopic;
      el("customDifficulty").value = currentDifficulty;
      modal.show();
    });
    el("customSave").addEventListener("click", () => {
      const ex = {
        id: `custom_${Date.now()}`,
        topic: el("customTopic").value,
        difficulty: el("customDifficulty").value,
        prompt: el("customPrompt").value,
        starterCode: el("customStarter").value,
        solution: el("customSolution").value,
      };
      Storage.addCustom(ex);
      renderCustomList();
      modal.hide();
    });
  }

  function bootstrapApp() {
    bindUI();
    renderCustomList();

    const last = Storage.getLastState();
    if (last && last.topic) {
      currentTopic = last.topic;
      currentDifficulty = last.difficulty || "easy";
      el("topicSelect").value = currentTopic;
      el("difficultySelect").value = currentDifficulty;
    }
    // Tema inicial
    const theme = Storage.getTheme();
    document.documentElement.setAttribute("data-theme", theme === "neo" ? "neo" : theme === "dark" ? "dark" : "light");
    const btnTheme = el("btnTheme");
    if (btnTheme) {
      btnTheme.addEventListener("click", () => {
        const current = document.documentElement.getAttribute("data-theme") || "light";
        const next = current === "light" ? "dark" : current === "dark" ? "neo" : "light";
        document.documentElement.setAttribute("data-theme", next);
        Storage.setTheme(next);
        const label = btnTheme.querySelector('.theme-label');
        if (label) label.textContent = next === 'light' ? 'Claro' : next === 'dark' ? 'Escuro' : 'Neo';
      });
      const label = btnTheme.querySelector('.theme-label');
      if (label) label.textContent = theme === 'light' ? 'Claro' : theme === 'dark' ? 'Escuro' : 'Neo';
    }
    loadExercise();
  }

  window.addEventListener("DOMContentLoaded", bootstrapApp);
})();
