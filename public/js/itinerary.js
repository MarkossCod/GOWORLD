"use strict";
/* Roteiro (calendário): visões Mês, Semana, Dia e Lista; arrastar para dia/horário; "Sem dia"; filtros. */
(() => {
  const D = window.GW_ITIN;
  if (!D) return;
  const $ = id => document.getElementById(id);
  const main = $("calMain"), csrf = document.querySelector("meta[name=csrf-token]").content;
  const H0 = 6, H1 = 24, ROW = 48;                       // grade das 6h às 23h, 48px por hora
  const MONTHS = ["janeiro", "fevereiro", "março", "abril", "maio", "junho", "julho", "agosto", "setembro", "outubro", "novembro", "dezembro"];
  const WD = ["dom", "seg", "ter", "qua", "qui", "sex", "sáb"];
  const WDL = ["domingo", "segunda", "terça", "quarta", "quinta", "sexta", "sábado"];
  const pad = n => String(n).padStart(2, "0");
  const iso = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const parse = s => { const [y, m, d] = s.split("-").map(Number); return new Date(y, m - 1, d); };
  const addDays = (d, n) => new Date(d.getFullYear(), d.getMonth(), d.getDate() + n);
  const today = () => { const n = new Date(); return new Date(n.getFullYear(), n.getMonth(), n.getDate()); };
  const sameDay = (a, b) => +a === +b;
  const mins = t => { const [h, m] = t.split(":").map(Number); return h * 60 + m; };
  const hhmm = m => `${pad(Math.floor(m / 60) % 24)}:${pad(m % 60)}`;
  const brl = n => "R$ " + Math.round(n).toLocaleString("pt-BR");
  const isMobile = () => matchMedia("(max-width: 760px)").matches;

  /* elemento com texto seguro: h("div", {class:"x"}, "texto", filho) */
  function h(tag, attrs = {}, ...kids) {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (v == null || v === false) continue;
      if (k === "style") el.style.cssText = v; else if (k.startsWith("on")) el.addEventListener(k.slice(2), v); else el.setAttribute(k, v === true ? "" : v);
    }
    kids.flat().forEach(k => k != null && el.append(k instanceof Node ? k : String(k)));
    return el;
  }

  /* ---------- dias da viagem ---------- */
  const start = D.start ? parse(D.start) : null;
  const dateOf = n => start ? addDays(start, n - 1) : null;
  const dayOf = d => { if (!start) return null; const n = Math.round((d - start) / 864e5) + 1; return n >= 1 && n <= D.days ? n : null; };

  /* ---------- estado ---------- */
  let items = D.items;
  const filters = { q: "", kinds: new Set(), tier: "*" };
  let view = (() => { try { return localStorage.getItem("gw-itin-view"); } catch (e) { return null; } })() || (isMobile() ? "list" : "month");
  if (!start) view = "list";
  let cursor = start ? (dayOf(today()) ? today() : start) : today();

  const plain = s => (s || "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
  const visible = it => (!filters.q || plain(`${it.name} ${it.city} ${it.notes}`).includes(plain(filters.q)))
    && (!filters.kinds.size || filters.kinds.has(it.kind)) && (filters.tier === "*" || it.tier === filters.tier);
  const byTime = (a, b) => (a.time || "").localeCompare(b.time || "") || a.name.localeCompare(b.name);
  const onDay = n => items.filter(it => it.day === n && visible(it)).sort(byTime);
  const kindOf = it => D.kinds[it.kind] || D.kinds.other;

  /* ---------- evento (bloquinho) ---------- */
  function ev(it, extra = "") {
    const [label, color] = kindOf(it);
    const time = it.time ? it.time + (it.end_time && !extra.includes("mini") ? "–" + it.end_time : "") : "";
    const el = h("div", { class: "ev " + extra, draggable: D.canEdit ? "true" : null, tabindex: "0", "data-id": it.id, style: `--k:${color}`, "aria-label": `${it.name}${time ? ", " + time : ""}` },
      time && h("span", { class: "t" }, time), h("b", {}, it.name), it.city && h("span", { class: "c" }, it.city));
    if (it.ok) el.classList.add("is-ok");
    return el;
  }

  /* ---------- resumo ao passar o mouse ---------- */
  const tip = $("tip");
  function showTip(el) {
    const it = items.find(i => i.id == el.dataset.id); if (!it) return;
    const [label, color] = kindOf(it), tier = D.tiers[it.tier || ""][0];
    tip.replaceChildren(
      h("div", { class: "tip-top" }, h("span", { class: "kind", style: `--k:${color}` }, label), h("span", { class: "tier" }, tier), it.ok && h("span", { class: "pill ok" }, "Reservado")),
      h("b", {}, it.name),
      h("div", { class: "tip-meta" },
        it.day && h("span", {}, `Dia ${it.day}${dateOf(it.day) ? " · " + WD[dateOf(it.day).getDay()] + " " + pad(dateOf(it.day).getDate()) + "/" + pad(dateOf(it.day).getMonth() + 1) : ""}`),
        it.time && h("span", {}, it.time + (it.end_time ? "–" + it.end_time : "")),
        it.city && h("span", {}, it.city),
        it.cost && h("span", {}, it.cur === "LOCAL" ? `${D.cur} ${Number(it.cost).toLocaleString("pt-BR")} · ${brl(it.brl)}` : brl(it.brl))),
      it.notes && h("p", {}, it.notes),
      h("small", {}, D.canEdit ? "Clique para editar" : ""));
    tip.hidden = false;
    const r = el.getBoundingClientRect(), w = tip.offsetWidth, th = tip.offsetHeight;
    tip.style.left = Math.min(innerWidth - w - 8, Math.max(8, r.left)) + "px";
    tip.style.top = (r.bottom + th + 10 < innerHeight ? r.bottom + 6 : Math.max(8, r.top - th - 6)) + "px";
  }
  document.addEventListener("pointerover", e => { const el = e.target.closest(".ev"); if (el && e.pointerType === "mouse") showTip(el); });
  document.addEventListener("pointerout", e => { if (e.target.closest(".ev")) tip.hidden = true; });
  document.addEventListener("focusin", e => { const el = e.target.closest(".ev"); el ? showTip(el) : (tip.hidden = true); });
  document.addEventListener("scroll", () => { tip.hidden = true; }, true);

  /* ---------- Mês ---------- */
  function renderMonth() {
    const y = cursor.getFullYear(), m = cursor.getMonth();
    const first = new Date(y, m, 1), gridStart = addDays(first, -first.getDay());
    const weeks = Math.ceil((first.getDay() + new Date(y, m + 1, 0).getDate()) / 7);
    const grid = h("div", { class: "month" }, WD.map(w => h("div", { class: "wd" }, w)));
    for (let i = 0; i < weeks * 7; i++) {
      const d = addDays(gridStart, i), n = dayOf(d), list = n ? onDay(n) : [];
      const cell = h("div", { class: `mcell${d.getMonth() !== m ? " out" : ""}${n ? " trip" : ""}${sameDay(d, today()) ? " now" : ""}`, "data-date": iso(d), "data-drop": "month" },
        h("div", { class: "mhead" },
          h("button", { type: "button", class: "dnum", "data-open-day": iso(d), "aria-label": `Ver ${d.getDate()} de ${MONTHS[d.getMonth()]}` }, d.getDate()),
          n && h("span", { class: "dtag" }, `Dia ${n}`)));
      const max = 3;
      list.slice(0, max).forEach(it => cell.append(ev(it, "mini")));
      if (list.length > max) cell.append(h("button", { type: "button", class: "more", "data-open-day": iso(d) }, `+${list.length - max} mais`));
      grid.append(cell);
    }
    return grid;
  }

  /* ---------- Semana / Dia (grade de horas) ---------- */
  function lanes(list) {   // eventos que se sobrepõem ficam lado a lado
    const out = [], ends = [];
    let cluster = [], clusterEnd = -1;
    const flush = () => { const n = Math.max(...cluster.map(c => c.lane)) + 1; cluster.forEach(c => { c.of = n; }); cluster = []; };
    list.forEach(it => {
      const s = mins(it.time), e = it.end_time ? mins(it.end_time) : s + 60;
      if (s >= clusterEnd && cluster.length) { flush(); ends.length = 0; }
      let lane = ends.findIndex(x => x <= s); if (lane < 0) lane = ends.length;
      ends[lane] = e;
      const o = { it, s, e, lane }; out.push(o); cluster.push(o);
      clusterEnd = Math.max(clusterEnd, e);
    });
    if (cluster.length) flush();
    return out;
  }
  function renderGrid(dates) {
    const wrap = h("div", { class: "tgrid", style: `--cols:${dates.length};--row:${ROW}px` });
    const head = h("div", { class: "thead" }, h("div", { class: "gutter" }));
    const allday = h("div", { class: "tallday" }, h("div", { class: "gutter" }, "Dia", h("br"), "todo"));
    const body = h("div", { class: "tbody" });
    const hours = h("div", { class: "hours" });
    for (let hr = H0; hr < H1; hr++) hours.append(h("div", { class: "hr" }, `${pad(hr)}h`));
    body.append(hours);
    dates.forEach(d => {
      const n = dayOf(d), list = n ? onDay(n) : [];
      head.append(h("div", { class: `th${n ? " trip" : ""}${sameDay(d, today()) ? " now" : ""}` },
        h("button", { type: "button", class: "th-btn", "data-open-day": iso(d) }, h("span", {}, WD[d.getDay()]), h("b", {}, d.getDate())),
        h("small", {}, n ? `Dia ${n}` : "fora da viagem")));
      const ad = h("div", { class: `adcell${n ? "" : " off"}`, "data-date": iso(d), "data-drop": "allday" });
      list.filter(it => !it.time).forEach(it => ad.append(ev(it, "mini")));
      allday.append(ad);
      const col = h("div", { class: `tcol${n ? "" : " off"}`, "data-date": iso(d), "data-drop": "time" });
      lanes(list.filter(it => it.time)).forEach(({ it, s, e, lane, of }) => {
        const top = (Math.max(s, H0 * 60) - H0 * 60) / 60 * ROW;
        const height = Math.max(22, (Math.min(e, H1 * 60) - Math.max(s, H0 * 60)) / 60 * ROW - 2);
        const el = ev(it, "block");
        col.append(el);
        el.style.top = (top + 1) + "px"; el.style.height = (height - 1) + "px";
        if (height < 60) el.classList.add("short");
        el.style.left = `calc(${lane / of * 100}% + 2px)`; el.style.width = `calc(${100 / of}% - 4px)`;
      });
      if (sameDay(d, today())) {
        const nowM = new Date().getHours() * 60 + new Date().getMinutes();
        if (nowM >= H0 * 60) col.append(h("div", { class: "nowline", style: `top:${(nowM - H0 * 60) / 60 * ROW}px` }));
      }
      body.append(col);
    });
    wrap.append(head, allday, body);
    requestAnimationFrame(() => { const first = body.querySelector(".ev.block"); body.scrollTop = first ? Math.max(0, parseFloat(first.style.top) - ROW) : 2 * ROW; });
    return wrap;
  }

  /* ---------- Lista ---------- */
  function renderList() {
    const box = h("div", { class: "agenda" });
    for (let n = 1; n <= D.days; n++) {
      const d = dateOf(n), list = onDay(n);
      if (!list.length && (filters.q || filters.kinds.size || filters.tier !== "*")) continue;   // com filtro, esconde dias vazios
      const sec = h("section", { class: `aday${d && sameDay(d, today()) ? " now" : ""}`, "data-day": n, "data-drop": "list" },
        h("header", {}, h("b", {}, `Dia ${n}`), d && h("span", {}, `${WDL[d.getDay()][0].toUpperCase() + WDL[d.getDay()].slice(1)}, ${d.getDate()} de ${MONTHS[d.getMonth()]}`), h("small", {}, `${list.length} ${list.length === 1 ? "evento" : "eventos"}`)));
      if (list.length) list.forEach(it => sec.append(ev(it, "row")));
      else sec.append(h("p", { class: "free" }, "Dia livre", D.canEdit && h("button", { type: "button", "data-new-day": n }, "+ Adicionar")));
      box.append(sec);
    }
    if (!box.children.length) box.append(h("p", { class: "hint", style: "padding:20px" }, "Nada encontrado com esses filtros."));
    return box;
  }

  /* ---------- Sem dia ---------- */
  function renderUnscheduled() {
    const list = items.filter(it => !it.day && visible(it)).sort((a, b) => a.name.localeCompare(b.name));
    $("unN").textContent = list.length;
    $("unList").replaceChildren(...(list.length ? list.map(it => ev(it, "row")) : [h("p", { class: "un-empty" }, "Todos os cards já estão no roteiro.")]));
  }

  /* ---------- desenhar ---------- */
  function render() {
    tip.hidden = true;
    document.querySelectorAll("[data-view]").forEach(b => {
      b.setAttribute("aria-pressed", b.dataset.view === view);
      b.disabled = !start && b.dataset.view !== "list";
      b.title = b.disabled ? "Defina a data de ida em Editar viagem" : "";
    });
    $("navs").hidden = view === "list";
    let label = "";
    if (view === "month") { label = `${MONTHS[cursor.getMonth()]} de ${cursor.getFullYear()}`; main.replaceChildren(renderMonth()); }
    else if (view === "week") {
      const s = addDays(cursor, -cursor.getDay()), e = addDays(s, 6);
      label = `${s.getDate()} ${MONTHS[s.getMonth()].slice(0, 3)} – ${e.getDate()} ${MONTHS[e.getMonth()].slice(0, 3)} ${e.getFullYear()}`;
      main.replaceChildren(renderGrid(Array.from({ length: 7 }, (_, i) => addDays(s, i))));
    } else if (view === "day") {
      const n = dayOf(cursor);
      label = `${WDL[cursor.getDay()]}, ${cursor.getDate()} de ${MONTHS[cursor.getMonth()]}${n ? ` · Dia ${n}` : ""}`;
      main.replaceChildren(renderGrid([cursor]));
    } else { label = `${D.days} dias de viagem`; main.replaceChildren(renderList()); }
    $("period").textContent = label.charAt(0).toUpperCase() + label.slice(1);
    main.dataset.view = view;
    renderUnscheduled();
    renderActive();
  }

  /* ---------- filtros + etiquetas removíveis ---------- */
  function renderActive() {
    const chips = [];
    if (filters.q) chips.push([`“${filters.q}”`, () => { filters.q = ""; $("fq").value = ""; }]);
    filters.kinds.forEach(k => chips.push([D.kinds[k][0], () => { filters.kinds.delete(k); document.querySelector(`[data-kind="${k}"]`).setAttribute("aria-pressed", "false"); }]));
    if (filters.tier !== "*") chips.push([D.tiers[filters.tier][0], () => { filters.tier = "*"; $("ftier").value = "*"; window.GwUI?.refresh(); }]);
    const box = $("active");
    box.hidden = !chips.length;
    box.replaceChildren(h("span", { class: "hint" }, "Filtros:"), ...chips.map(([t, rm]) => h("button", { type: "button", class: "fchip", onclick: () => { rm(); render(); }, "aria-label": `Remover filtro ${t}` }, t, h("span", { "aria-hidden": "true" }, "×"))),
      h("button", { type: "button", class: "fclear", onclick: () => { filters.q = ""; $("fq").value = ""; filters.kinds.clear(); document.querySelectorAll("[data-kind]").forEach(b => b.setAttribute("aria-pressed", "false")); filters.tier = "*"; $("ftier").value = "*"; window.GwUI?.refresh(); render(); } }, "Limpar"));
  }
  $("fq").addEventListener("input", e => { filters.q = e.target.value.trim(); render(); });
  $("fkinds").addEventListener("click", e => {
    const b = e.target.closest("[data-kind]"); if (!b) return;
    const on = b.getAttribute("aria-pressed") !== "true";
    b.setAttribute("aria-pressed", on); on ? filters.kinds.add(b.dataset.kind) : filters.kinds.delete(b.dataset.kind);
    render();
  });
  $("ftier").addEventListener("change", e => { filters.tier = e.target.value; render(); });

  /* ---------- navegação ---------- */
  $("views").addEventListener("click", e => {
    const b = e.target.closest("[data-view]"); if (!b || b.disabled) return;
    view = b.dataset.view; try { localStorage.setItem("gw-itin-view", view); } catch (err) {}
    render();
  });
  $("navs").addEventListener("click", e => {
    const nb = e.target.closest("[data-nav]"), gb = e.target.closest("[data-go]");
    if (nb) {
      const k = +nb.dataset.nav;
      cursor = view === "month" ? new Date(cursor.getFullYear(), cursor.getMonth() + k, 1) : addDays(cursor, view === "week" ? 7 * k : k);
    } else if (gb) cursor = gb.dataset.go === "start" && start ? start : today();
    else return;
    render();
  });
  const openDay = d => { cursor = d; view = "day"; render(); };

  /* ---------- cliques: abrir dia, editar, criar ---------- */
  main.addEventListener("click", e => {
    const od = e.target.closest("[data-open-day]");
    if (od) return openDay(parse(od.dataset.openDay));
    const evEl = e.target.closest(".ev");
    if (evEl) { if (D.canEdit && window.ItemDialog) ItemDialog.open(items.find(i => i.id == evEl.dataset.id)); return; }
    const nd = e.target.closest("[data-new-day]");
    if (nd && window.ItemDialog) return ItemDialog.open(null, { day: nd.dataset.newDay });
    const cell = e.target.closest(".mcell");
    if (cell) {
      const d = parse(cell.dataset.date), n = dayOf(d);
      if (isMobile()) return openDay(d);                               // celular: tocar no dia abre a visão Dia
      if (n && D.canEdit && window.ItemDialog) ItemDialog.open(null, { day: n });   // PC: clique no espaço vazio cria evento
      return;
    }
    const col = e.target.closest(".tcol");
    if (col && D.canEdit && window.ItemDialog) {
      const n = dayOf(parse(col.dataset.date)); if (!n) return;
      ItemDialog.open(null, { day: n, time: hhmm(slotMinutes(col, e.clientY)) });
    }
  });
  document.addEventListener("click", e => {
    const evEl = e.target.closest("#unList .ev");
    if (evEl && D.canEdit && window.ItemDialog) ItemDialog.open(items.find(i => i.id == evEl.dataset.id));
  });
  document.addEventListener("keydown", e => {
    const evEl = e.target.closest?.(".ev");
    if (evEl && e.key === "Enter") evEl.click();
  });

  /* ---------- arrastar ---------- */
  function slotMinutes(col, y) {
    const r = col.getBoundingClientRect();
    const m = H0 * 60 + Math.round(((y - r.top) / ROW * 60) / 30) * 30;   // encaixa de 30 em 30 min
    return Math.min(H1 * 60 - 30, Math.max(H0 * 60, m));
  }
  function toast(msg) {
    const t = h("div", { class: "toast", role: "status" }, msg);
    document.body.append(t); setTimeout(() => t.remove(), 3300);
  }
  async function schedule(it, day, time, end) {
    const before = { day: it.day, time: it.time, end_time: it.end_time };
    Object.assign(it, { day, time, end_time: end });
    render();
    try {
      const r = await fetch(`${D.schedule}/${it.id}/agenda`, {
        method: "PATCH", headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf },
        body: JSON.stringify({ day, time, end_time: end }),
      });
      if (!r.ok) throw new Error(r.status);
      Object.assign(it, (await r.json()).item);
      render();
    } catch (err) {
      Object.assign(it, before); render();
      toast("Não deu para salvar. Tente de novo.");
    }
  }

  if (D.canEdit) {
    let dragId = null, marked = null, target = null, done = false;
    const mark = el => { if (marked !== el) { marked?.classList.remove("drop"); el?.classList.add("drop"); marked = el; } };
    function apply() {
      if (done || dragId == null || !target) return;
      done = true;
      const { z, y } = target, it = items.find(i => i.id === dragId); if (!it) return;
      if (z.id === "unsched") return it.day ? schedule(it, null, null, null) : null;
      const n = z.dataset.drop === "list" ? +z.dataset.day : dayOf(parse(z.dataset.date));
      if (!n) return toast("Esse dia está fora do período da viagem. Nada foi salvo.");
      const dur = it.time && it.end_time ? mins(it.end_time) - mins(it.time) : null;
      if (z.dataset.drop === "time") {
        const s = slotMinutes(z, y);
        return schedule(it, n, hhmm(s), dur ? hhmm(Math.min(s + dur, 23 * 60 + 59)) : null);
      }
      if (z.dataset.drop === "allday") return it.day === n && !it.time ? null : schedule(it, n, null, null);
      if (it.day !== n) schedule(it, n, it.time, it.end_time);   // mês e lista: mantém o horário
    }
    document.addEventListener("dragstart", e => {
      const el = e.target.closest?.(".ev"); if (!el) return;
      dragId = +el.dataset.id; target = null; done = false; tip.hidden = true;
      e.dataTransfer.effectAllowed = "move"; e.dataTransfer.setData("text/plain", dragId);
      requestAnimationFrame(() => el.classList.add("dragging"));
    });
    document.addEventListener("dragover", e => {
      if (dragId == null) return;
      const z = e.target.closest("[data-drop], #unsched");
      if (!z) { mark(null); target = null; return; }
      e.preventDefault(); mark(z); target = { z, y: e.clientY };
      if (z.dataset.drop === "time") z.style.setProperty("--slot", ((slotMinutes(z, e.clientY) - H0 * 60) / 60 * ROW) + "px");
    });
    document.addEventListener("drop", e => {
      if (dragId == null) return;
      const z = e.target.closest("[data-drop], #unsched");   // usa o ponto exato onde soltou
      if (z) target = { z, y: e.clientY };
      if (target) { e.preventDefault(); apply(); }
    });
    document.addEventListener("dragend", e => {
      e.target.closest?.(".ev")?.classList.remove("dragging"); mark(null);
      apply(); dragId = null; target = null;
    });
  }

  /* ---------- Exportar PDF ---------- */
  const pdfD = $("pdfD");
  if (pdfD) {
    const form = $("pdfF"), boxes = [...form.querySelectorAll('input[name="show[]"]')];
    const PRESETS = {
      full: ["cover", "time", "city", "cost", "totals", "status", "notes", "links", "free", "unscheduled"],
      short: ["cover", "time", "city", "cost", "status"],
      pocket: ["time", "city"],
    };
    const describe = () => {
      const parts = [];
      if (filters.q) parts.push(`“${filters.q}”`);
      filters.kinds.forEach(k => parts.push(D.kinds[k][0]));
      if (filters.tier !== "*") parts.push(D.tiers[filters.tier][0]);
      return parts.join(", ");
    };
    $("pdfOpen").addEventListener("click", () => {
      const info = describe();
      $("pdfUseFilters").checked = !!info; $("pdfUseFilters").disabled = !info;
      $("pdfFilterInfo").textContent = info ? `(${info})` : "(nenhum filtro ativo)";
      window.GwUI?.refresh(form);
      pdfD.showModal();
    });
    form.addEventListener("click", e => {
      const p = e.target.closest("[data-preset]"); if (!p) return;
      boxes.forEach(b => { b.checked = PRESETS[p.dataset.preset].includes(b.value); });
    });
    // "até o dia" nunca antes do "do dia"
    form.from.addEventListener("change", () => { if (+form.to.value < +form.from.value) { form.to.value = form.from.value; window.GwUI?.refresh(form); } });
    form.to.addEventListener("change", () => { if (+form.to.value < +form.from.value) { form.from.value = form.to.value; window.GwUI?.refresh(form); } });
    form.addEventListener("submit", () => {
      const box = $("pdfFilterFields"); box.textContent = "";
      if ($("pdfUseFilters").checked) {
        const add = (n, v) => box.append(h("input", { type: "hidden", name: n, value: v }));
        if (filters.q) add("q", filters.q);
        filters.kinds.forEach(k => add("kinds[]", k));
        if (filters.tier !== "*") add("tier", filters.tier === "" ? "-" : filters.tier);   // "-" = coluna Ideias
      }
      setTimeout(() => pdfD.close(), 100);
    });
    pdfD.querySelectorAll("[data-close]").forEach(b => b.addEventListener("click", () => pdfD.close()));
    pdfD.addEventListener("click", e => { if (e.target === pdfD) pdfD.close(); });
    pdfD.addEventListener("close", () => window.GwUI?.close());
  }

  render();
})();
