"use strict";
/* Tarefas: marca/desmarca e grava em trips.done; volta atrás se o servidor recusar. */
(() => {
  const D = window.GW_TASKS;
  if (!D) return;
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const badge = { done: "Feita", current: "Agora", late: "Atrasada", future: "Em breve" };

  function refresh(ph) {
    const boxes = ph.querySelectorAll(".task-checkbox"), n = [...boxes].filter(b => b.checked).length;
    const st = n === boxes.length ? "done" : ph.dataset.timing;
    ph.classList.remove("done", "current", "late", "future");
    ph.classList.add(st);
    ph.querySelector("[data-badge]").textContent = badge[st];
    ph.querySelector("[data-bar]").style.width = Math.round(n / boxes.length * 100) + "%";
    const all = document.querySelectorAll(".task-checkbox:checked").length, pct = Math.round(all / D.total * 100);
    document.getElementById("cnt").textContent = all;
    document.getElementById("pct").textContent = pct + "%";
    document.getElementById("ring").style.strokeDashoffset = 100 - pct;
    document.getElementById("tkProg").classList.toggle("full", pct === 100);
  }

  function toast(msg) {
    const t = document.createElement("div");
    t.className = "toast"; t.setAttribute("role", "status"); t.textContent = msg;
    document.body.append(t); setTimeout(() => t.remove(), 3500);
  }

  document.addEventListener("change", async e => {
    const cb = e.target.closest(".task-checkbox");
    if (!cb) return;
    const ph = cb.closest(".ph");
    refresh(ph);
    try {
      const r = await fetch(D.url, {
        method: "PATCH",
        headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf },
        body: JSON.stringify({ key: cb.value, done: cb.checked }),
      });
      if (!r.ok) throw new Error(r.status);
    } catch {
      cb.checked = !cb.checked; refresh(ph);
      toast("Não deu para salvar. Tente de novo.");
    }
  });
})();
