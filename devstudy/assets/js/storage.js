// Storage: progresso e exercícios customizados (CRUD via localStorage)

const Storage = (() => {
  const KEYS = {
    progress: "devstudy_progress_v1",
    custom: "devstudy_custom_v1",
    last: "devstudy_last_v1",
    drafts: "devstudy_drafts_v1",
    theme: "devstudy_theme_v1",
  };

  function getProgress() {
    const raw = localStorage.getItem(KEYS.progress);
    return raw ? JSON.parse(raw) : {};
  }
  function setProgress(data) {
    localStorage.setItem(KEYS.progress, JSON.stringify(data));
  }

  function recordResult(topic, correct) {
    const p = getProgress();
    const cur = p[topic] || { attempts: 0, correct: 0, streak: 0 };
    cur.attempts += 1;
    if (correct) {
      cur.correct += 1;
      cur.streak += 1;
    } else {
      cur.streak = 0;
    }
    p[topic] = cur;
    setProgress(p);
    return cur;
  }

  function getStats(topic) {
    const p = getProgress();
    return p[topic] || { attempts: 0, correct: 0, streak: 0 };
  }

  function getCustomExercises() {
    const raw = localStorage.getItem(KEYS.custom);
    return raw ? JSON.parse(raw) : [];
  }
  function saveCustomExercises(list) {
    localStorage.setItem(KEYS.custom, JSON.stringify(list));
  }
  function addCustom(ex) {
    const list = getCustomExercises();
    const exists = list.some((i) => i.id === ex.id);
    if (!exists) list.push(ex);
    saveCustomExercises(list);
  }
  function removeCustom(id) {
    const list = getCustomExercises().filter((i) => i.id !== id);
    saveCustomExercises(list);
  }

  function setLastState(state) {
    localStorage.setItem(KEYS.last, JSON.stringify(state));
  }
  function getLastState() {
    const raw = localStorage.getItem(KEYS.last);
    return raw ? JSON.parse(raw) : null;
  }

  // Drafts (rascunhos do editor por exercício)
  function getDrafts() {
    const raw = localStorage.getItem(KEYS.drafts);
    return raw ? JSON.parse(raw) : {};
  }
  function setDraft(exerciseId, code) {
    const all = getDrafts();
    if (!exerciseId) return;
    if (code && code.trim().length > 0) {
      all[exerciseId] = code;
    } else {
      delete all[exerciseId];
    }
    localStorage.setItem(KEYS.drafts, JSON.stringify(all));
  }
  function getDraft(exerciseId) {
    const all = getDrafts();
    return all[exerciseId] || "";
  }

  // Tema
  function setTheme(theme) {
    localStorage.setItem(KEYS.theme, theme);
  }
  function getTheme() {
    return localStorage.getItem(KEYS.theme) || "light";
  }

  return {
    recordResult,
    getStats,
    getCustomExercises,
    addCustom,
    removeCustom,
    setLastState,
    getLastState,
    setDraft,
    getDraft,
    setTheme,
    getTheme,
  };
})();
