// Validações flexíveis para vários tipos de exercícios
// evaluate(exercise, userCode) => { pass: boolean, messages: string[] }

const Validator = (() => {
  function normalize(code) {
    return (code || "")
      .replace(/\r/g, "")
      .replace(/\s+/g, " ")
      .trim();
  }

  function containsCheck(code, needle) {
    return code.includes(needle);
  }

  function regexCheck(code, pattern) {
    try {
      return pattern.test(code);
    } catch (e) {
      return false;
    }
  }

  function evaluate(exercise, userCode) {
    const messages = [];
    const userN = normalize(userCode);
    const solN = normalize(exercise.solution || "");

        // 1) Se houver checks, use-os
        if (exercise.checks && Array.isArray(exercise.checks) && exercise.checks.length > 0) {
          const failures = [];
          const checks = exercise.checks;
          const isMulti = !!exercise.multiFile;
    
          for (const ch of checks) {
            const type = ch.type;
            const targetFile = ch.file;
            const codeUnderTest = isMulti && targetFile ? (userCode[targetFile] || "") : (typeof userCode === "string" ? userCode : "");
    
            if (type === "contains" || type === "fileContains") {
              if (!codeUnderTest.includes(ch.value)) {
                failures.push((targetFile ? `${targetFile}: ` : "") + `deve conter ${ch.value}`);
              }
            } else if (type === "regex") {
              let regex = null;
              try {
                if (ch.value instanceof RegExp) {
                  regex = ch.value;
                } else {
                  regex = new RegExp(ch.value);
                }
              } catch (e) {
                failures.push(`Regex inválida: ${ch.value}`);
                continue;
              }
              if (!regex.test(codeUnderTest)) {
                failures.push((targetFile ? `${targetFile}: ` : "") + `deve corresponder ${ch.value}`);
              }
            } else {
              failures.push(`Check desconhecido: ${type}`);
            }
          }
    
          const pass = failures.length === 0;
          return { pass, messages: pass ? ["Correto! \u2705"] : failures };
        }
    
        // 2) Se não houver checks, compare com a solução normalizada
        if (solN && userN) {
          const pass = userN === solN;
          return { pass, messages: pass ? ["Correto! \u2705"] : ["Resposta diferente da solução."] };
        }
    
        return { pass: false, messages: ["Nenhum código enviado."] };
      }
    
      return { evaluate };
    })();
