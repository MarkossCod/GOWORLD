"use strict";
/* Quadro (Kanban): filtros, arrastar entre colunas, teclado, larguras e formulário do card. */
(() => {
  const board = document.getElementById("board");
  if (!board) return;
  const kanban = document.getElementById("kanban");
  const canEdit = board.dataset.canEdit === "1";
  const csrf = document.querySelector("meta[name=csrf-token]").content;
  const cols = () => [...kanban.querySelectorAll(".kcol")];
  const listOf = tier => kanban.querySelector(`.klist[data-list="${tier}"]`);
  const brl = n => "R$ " + Math.round(n).toLocaleString("pt-BR");

  function toast(msg) {
    const t = document.createElement("div");
    t.className = "toast"; t.setAttribute("role", "status"); t.textContent = msg;
    document.body.append(t); setTimeout(() => t.remove(), 3300);
  }

  /* ---------- contagens, somas e "Nenhum card aqui" ---------- */
  function refreshCounts() {
    let all = 0;
    cols().forEach(col => {
      const tier = col.dataset.tier, cards = [...col.querySelectorAll(".kcard")];
      all += cards.length;
      document.querySelectorAll(`[data-count="${tier}"]`).forEach(el => { el.textContent = cards.length; });
      col.querySelector(`[data-sum]`).textContent = brl(cards.reduce((s, c) => s + Number(c.dataset.brl || 0), 0));
      col.classList.toggle("is-empty", !cards.some(c => !c.classList.contains("hide")));
    });
    document.getElementById("countAll").textContent = `${all} ${all === 1 ? "card" : "cards"}`;
  }

  /* ---------- busca e filtro por tipo ---------- */
  const q = document.getElementById("q"), kf = document.getElementById("kindFilter");
  const plain = s => s.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
  function filter() {
    const t = plain(q.value.trim()), k = kf.value;
    kanban.querySelectorAll(".kcard").forEach(c => {
      c.classList.toggle("hide", (t && !plain(c.dataset.search).includes(t)) || (k && c.dataset.kind !== k));
    });
    refreshCounts();
  }
  q.addEventListener("input", filter);
  kf.addEventListener("change", filter);

  /* ---------- abas do celular ---------- */
  document.querySelectorAll("[data-tab]").forEach(b => b.addEventListener("click", () => {
    document.querySelectorAll("[data-tab]").forEach(x => x.setAttribute("aria-pressed", x === b));
    cols().forEach(c => c.classList.toggle("on", c.dataset.tier === b.dataset.tab));
  }));

  /* ---------- salvar a ordem de uma coluna ---------- */
  async function save(tier) {
    const ids = [...listOf(tier).querySelectorAll(".kcard")].map(c => +c.dataset.id);
    try {
      const r = await fetch(board.dataset.reorder, {
        method: "PATCH",
        headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf },
        body: JSON.stringify({ tier, ids }),
      });
      if (!r.ok) throw new Error(r.status);
    } catch (e) {
      toast("Não deu para salvar a mudança. Recarregando…");
      setTimeout(() => location.reload(), 1200);
    }
  }
  function moved(card, from) {
    const to = card.closest(".klist").dataset.list;
    const data = JSON.parse(card.dataset.item); data.tier = to; card.dataset.item = JSON.stringify(data);
    const sel = card.querySelector("[data-move]"); if (sel) sel.value = to;
    card.classList.remove("moved"); void card.offsetWidth; card.classList.add("moved");
    refreshCounts();
    save(to);
    if (from !== to) save(from);
  }

  if (canEdit) {
    /* ---------- arrastar e soltar ---------- */
    let drag = null, from = null;
    kanban.addEventListener("dragstart", e => {
      drag = e.target.closest(".kcard"); if (!drag) return;
      from = drag.closest(".klist").dataset.list;
      e.dataTransfer.effectAllowed = "move";
      e.dataTransfer.setData("text/plain", drag.dataset.id);
      requestAnimationFrame(() => drag.classList.add("dragging"));
    });
    kanban.addEventListener("dragover", e => {
      const col = e.target.closest(".kcol"); if (!drag || !col) return;
      e.preventDefault();
      cols().forEach(c => c.classList.toggle("drop", c === col));
      const list = col.querySelector(".klist");
      const after = [...list.querySelectorAll(".kcard:not(.dragging)")].find(c => {
        const r = c.getBoundingClientRect(); return e.clientY < r.top + r.height / 2;
      });
      after ? list.insertBefore(drag, after) : list.append(drag);
    });
    kanban.addEventListener("dragend", () => {
      if (!drag) return;
      drag.classList.remove("dragging");
      cols().forEach(c => c.classList.remove("drop"));
      moved(drag, from);
      drag = null;
    });

    /* ---------- teclado: ← → muda de coluna, ↑ ↓ muda a ordem ---------- */
    kanban.addEventListener("keydown", e => {
      const card = e.target.closest(".kcard"); if (!card || e.target !== card) return;
      const list = card.closest(".klist"), from = list.dataset.list;
      const tiers = cols().map(c => c.dataset.tier), i = tiers.indexOf(from);
      if (e.key === "ArrowLeft" || e.key === "ArrowRight") {
        const j = i + (e.key === "ArrowRight" ? 1 : -1); if (j < 0 || j >= tiers.length) return;
        e.preventDefault(); listOf(tiers[j]).prepend(card);
      } else if (e.key === "ArrowUp" && card.previousElementSibling) {
        e.preventDefault(); list.insertBefore(card, card.previousElementSibling);
      } else if (e.key === "ArrowDown" && card.nextElementSibling) {
        e.preventDefault(); card.nextElementSibling.after(card);
      } else return;
      card.focus(); moved(card, from);
    });

    /* ---------- celular: "Mover para" ---------- */
    kanban.addEventListener("change", e => {
      const sel = e.target.closest("[data-move]"); if (!sel) return;
      const card = sel.closest(".kcard"), from = card.closest(".klist").dataset.list;
      listOf(sel.value).append(card);
      moved(card, from);
      toast("Card movido.");
    });
  }

  /* ---------- largura das colunas (salva neste aparelho) ---------- */
  const KEY = "gw-colw-v1";
  const applyW = w => { kanban.style.gridTemplateColumns = w ? w.map(x => x + "px").join(" ") : ""; };
  let widths = null;
  try { widths = JSON.parse(localStorage.getItem(KEY)); } catch (e) {}
  if (!Array.isArray(widths) || widths.length !== cols().length) widths = null;
  applyW(widths);
  const store = () => { try { widths ? localStorage.setItem(KEY, JSON.stringify(widths)) : localStorage.removeItem(KEY); } catch (e) {} };
  const equal = () => { widths = null; applyW(null); store(); };
  document.getElementById("equalW").addEventListener("click", equal);
  kanban.querySelectorAll(".resize").forEach((h, idx) => {
    const start = () => widths || cols().map(c => Math.round(c.getBoundingClientRect().width));
    h.addEventListener("pointerdown", e => {
      e.preventDefault(); widths = start();
      const x0 = e.clientX, w0 = widths[idx];
      h.classList.add("on"); kanban.classList.add("resizing"); h.setPointerCapture(e.pointerId);
      const move = ev => { widths[idx] = Math.max(170, Math.round(w0 + ev.clientX - x0)); applyW(widths); };
      const up = () => { h.removeEventListener("pointermove", move); h.classList.remove("on"); kanban.classList.remove("resizing"); store(); };
      h.addEventListener("pointermove", move);
      h.addEventListener("pointerup", up, { once: true });
    });
    h.addEventListener("dblclick", equal);
    h.addEventListener("keydown", e => {
      if (e.key !== "ArrowLeft" && e.key !== "ArrowRight") return;
      e.preventDefault(); widths = start();
      widths[idx] = Math.max(170, widths[idx] + (e.key === "ArrowRight" ? 16 : -16));
      applyW(widths); store();
    });
  });

  /* ---------- abrir card para editar ---------- */
  kanban.addEventListener("click", e => {
    const card = e.target.closest(".kcard");
    if (card && window.ItemDialog && !e.target.closest("a, select, label, .grip")) ItemDialog.open(JSON.parse(card.dataset.item));
  });
  kanban.addEventListener("keydown", e => {
    const card = e.target.closest(".kcard");
    if (card && e.target === card && e.key === "Enter" && window.ItemDialog) { e.preventDefault(); ItemDialog.open(JSON.parse(card.dataset.item)); }
  });

  refreshCounts();
})();
