"use strict";
/* GoWorld UI — lista de opções (select) e calendário (date) no estilo do sistema.
   O campo original continua no formulário (escondido) e recebe o valor escolhido,
   então validação, envio e o JS que já existe funcionam igual.
   Use data-native num campo para manter o controle do navegador. */
(() => {
  const MONTHS = ["janeiro", "fevereiro", "março", "abril", "maio", "junho", "julho", "agosto", "setembro", "outubro", "novembro", "dezembro"];
  const WEEK = ["D", "S", "T", "Q", "Q", "S", "S"];
  const pad = n => String(n).padStart(2, "0");
  const iso = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const parse = s => { if (!/^\d{4}-\d{2}-\d{2}$/.test(s || "")) return null; const [y, m, d] = s.split("-").map(Number); return new Date(y, m - 1, d); };
  const today = () => { const n = new Date(); return new Date(n.getFullYear(), n.getMonth(), n.getDate()); };
  const fmt = d => `${pad(d.getDate())} ${MONTHS[d.getMonth()].slice(0, 3)}. ${d.getFullYear()}`;
  const svg = p => `<svg class="i" viewBox="0 0 24 24" aria-hidden="true">${p}</svg>`;
  const CHEV = svg('<path d="M6 9l6 6 6-6"/>'), CAL = svg('<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>');
  const fire = el => { el.dispatchEvent(new Event("input", { bubbles: true })); el.dispatchEvent(new Event("change", { bubbles: true })); };

  /* ---------- painel flutuante compartilhado ---------- */
  let open = null;   // { pop, btn, close }
  function popover(btn, cls) {
    closeAll();
    const pop = document.createElement("div");
    pop.className = "gw-pop " + cls;
    (btn.closest("dialog") || document.body).append(pop);   // dentro do dialog para não ficar atrás dele
    const place = () => {
      const r = btn.getBoundingClientRect(), h = pop.offsetHeight, w = Math.max(r.width, pop.offsetWidth);
      const spaceBelow = innerHeight - r.bottom - 12, spaceAbove = r.top - 12;
      let top = spaceBelow >= h || spaceBelow >= spaceAbove ? r.bottom + 6 : r.top - h - 6;
      top = Math.max(8, Math.min(top, innerHeight - h - 8));   // nunca sai da tela
      pop.style.top = top + "px";
      pop.style.left = Math.min(r.left, innerWidth - w - 8) + "px";
      pop.style.minWidth = r.width + "px";
    };
    const close = (focus = true) => { pop.remove(); btn.setAttribute("aria-expanded", "false"); open = null; if (focus) btn.focus(); };
    btn.setAttribute("aria-expanded", "true");
    open = { pop, btn, close, place };
    return open;
  }
  function closeAll() { open?.close(false); }
  document.addEventListener("pointerdown", e => { if (open && !open.pop.contains(e.target) && !open.btn.contains(e.target)) closeAll(); });
  document.addEventListener("scroll", e => { if (open && !open.pop.contains(e.target)) closeAll(); }, true);
  addEventListener("resize", closeAll);

  /* ---------- lista de opções ---------- */
  function enhanceSelect(sel) {
    const btn = document.createElement("button");
    btn.type = "button"; btn.className = "gw-field gw-sel";
    btn.setAttribute("aria-haspopup", "listbox");
    sel.classList.add("gw-hide"); sel.tabIndex = -1;
    sel.after(btn);
    const render = () => {
      const o = sel.selectedOptions[0];
      btn.innerHTML = `<span class="v ${o && o.value !== "" ? "" : "ph"}">${o ? o.textContent : "Selecione"}</span>${CHEV}`;
      btn.disabled = sel.disabled;
    };
    sel.gwRender = render; render();
    sel.addEventListener("change", render);

    btn.addEventListener("click", () => {
      if (open?.btn === btn) return closeAll();
      const p = popover(btn, "gw-list");
      const opts = [...sel.options];
      const search = opts.length > 8;
      p.pop.innerHTML = (search ? `<div class="gw-search">${svg('<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/>')}<input type="text" placeholder="Buscar..." aria-label="Buscar opção"></div>` : "")
        + `<ul role="listbox" tabindex="-1">${opts.map((o, i) => `<li role="option" data-i="${i}" aria-selected="${o.selected}" ${o.disabled ? 'aria-disabled="true"' : ""}><span></span>${svg('<path d="M5 12.5l4.5 4.5L19 7"/>')}</li>`).join("")}</ul>`;
      const items = [...p.pop.querySelectorAll("li")];
      items.forEach((li, i) => { li.firstChild.textContent = opts[i].textContent; });   // texto via textContent (seguro)
      const list = p.pop.querySelector("ul"), q = p.pop.querySelector("input");
      let cur = Math.max(0, sel.selectedIndex);
      const visible = () => items.filter(li => !li.hidden && !li.hasAttribute("aria-disabled"));
      const mark = li => { items.forEach(x => x.classList.toggle("on", x === li)); li?.scrollIntoView({ block: "nearest" }); cur = li ? +li.dataset.i : cur; };
      const pick = li => { sel.selectedIndex = +li.dataset.i; fire(sel); render(); p.close(); };
      const plain = s => s.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
      q?.addEventListener("input", () => {
        const t = plain(q.value);
        items.forEach(li => { li.hidden = !plain(li.textContent).includes(t); });
        mark(visible()[0]);
      });
      list.addEventListener("click", e => { const li = e.target.closest("li"); if (li && !li.hasAttribute("aria-disabled")) pick(li); });
      list.addEventListener("pointermove", e => { const li = e.target.closest("li"); if (li && !li.classList.contains("on")) mark(li); });
      p.pop.addEventListener("keydown", e => {
        const v = visible(), at = v.indexOf(items[cur]);
        if (e.key === "ArrowDown" || e.key === "ArrowUp") { e.preventDefault(); mark(v[Math.min(v.length - 1, Math.max(0, at + (e.key === "ArrowDown" ? 1 : -1)))]); }
        else if (e.key === "Enter") { e.preventDefault(); if (items[cur] && !items[cur].hidden) pick(items[cur]); }
        else if (e.key === "Escape") { e.preventDefault(); e.stopPropagation(); p.close(); }
        else if (e.key === "Tab") p.close(false);
      });
      p.place(); mark(items[cur]);
      (q || list).focus();
    });
    btn.addEventListener("keydown", e => { if (["ArrowDown", "ArrowUp"].includes(e.key)) { e.preventDefault(); btn.click(); } });
  }

  /* ---------- calendário ---------- */
  function enhanceDate(inp) {
    const btn = document.createElement("button");
    btn.type = "button"; btn.className = "gw-field gw-date";
    btn.setAttribute("aria-haspopup", "dialog");
    inp.type = "hidden";                 // continua no formulário com o valor AAAA-MM-DD
    inp.after(btn);
    const render = () => {
      const d = parse(inp.value);
      btn.innerHTML = `<span class="v ${d ? "" : "ph"}">${d ? fmt(d) : "dd/mm/aaaa"}</span>${CAL}`;
    };
    inp.gwRender = render; render();
    new MutationObserver(render).observe(inp, { attributes: true, attributeFilter: ["value"] });

    btn.addEventListener("click", () => {
      if (open?.btn === btn) return closeAll();
      const p = popover(btn, "gw-cal");
      p.pop.setAttribute("role", "dialog"); p.pop.setAttribute("aria-label", "Escolher data");
      const min = parse(inp.min), max = parse(inp.max);
      let sel = parse(inp.value), view = new Date((sel || min || today()).getFullYear(), (sel || min || today()).getMonth(), 1);
      let focus = sel || (min && min > today() ? min : today()), mode = "days";
      const off = d => (min && d < min) || (max && d > max);
      const set = d => { inp.value = d ? iso(d) : ""; fire(inp); render(); p.close(); };

      const draw = () => {
        const y = view.getFullYear(), m = view.getMonth();
        let body;
        if (mode === "days") {
          const start = new Date(y, m, 1 - new Date(y, m, 1).getDay());
          body = `<div class="gw-week">${WEEK.map(w => `<span>${w}</span>`).join("")}</div><div class="gw-days" role="grid">` +
            Array.from({ length: 42 }, (_, i) => {
              const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
              const c = [d.getMonth() !== m && "out", sel && +d === +sel && "sel", +d === +today() && "now", +d === +focus && "foc"].filter(Boolean).join(" ");
              return `<button type="button" class="${c}" data-d="${iso(d)}" ${off(d) ? "disabled" : ""} tabindex="${+d === +focus ? 0 : -1}" aria-label="${d.getDate()} de ${MONTHS[d.getMonth()]} de ${d.getFullYear()}">${d.getDate()}</button>`;
            }).join("") + "</div>";
        } else {
          body = `<div class="gw-months">${MONTHS.map((n, i) => `<button type="button" data-m="${i}" class="${i === m ? "sel" : ""}">${n.slice(0, 3)}</button>`).join("")}</div>`;
        }
        p.pop.innerHTML = `<div class="gw-cal-h">
            <button type="button" class="gw-title" data-act="mode" aria-label="Escolher mês e ano">${mode === "days" ? `${MONTHS[m][0].toUpperCase() + MONTHS[m].slice(1)} de ${y}` : y} ${CHEV}</button>
            <span>
              <button type="button" class="gw-nav" data-act="prev" aria-label="${mode === "days" ? "Mês anterior" : "Ano anterior"}">${svg('<path d="M15 6l-6 6 6 6"/>')}</button>
              <button type="button" class="gw-nav" data-act="next" aria-label="${mode === "days" ? "Próximo mês" : "Próximo ano"}">${svg('<path d="M9 6l6 6-6 6"/>')}</button>
            </span>
          </div>${body}
          <div class="gw-cal-f"><button type="button" data-act="clear">Limpar</button><button type="button" data-act="today" ${off(today()) ? "disabled" : ""}>Hoje</button></div>`;
        p.place();
      };
      const focusDay = () => p.pop.querySelector(".gw-days .foc")?.focus();

      p.pop.addEventListener("click", e => {
        const b = e.target.closest("button"); if (!b || b.disabled) return;
        const a = b.dataset.act, y = view.getFullYear(), m = view.getMonth();
        if (b.dataset.d) return set(parse(b.dataset.d));
        if (b.dataset.m) { view = new Date(y, +b.dataset.m, 1); mode = "days"; return draw(); }
        if (a === "mode") { mode = mode === "days" ? "months" : "days"; return draw(); }
        if (a === "prev" || a === "next") { const k = a === "next" ? 1 : -1; view = mode === "days" ? new Date(y, m + k, 1) : new Date(y + k, m, 1); return draw(); }
        if (a === "clear") return set(null);
        if (a === "today") return set(today());
      });
      p.pop.addEventListener("keydown", e => {
        if (e.key === "Escape") { e.preventDefault(); e.stopPropagation(); return p.close(); }
        if (mode !== "days" || !e.target.closest(".gw-days")) return;
        const step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
        if (step) {
          e.preventDefault();
          focus = new Date(focus.getFullYear(), focus.getMonth(), focus.getDate() + step);
          if (focus.getMonth() !== view.getMonth() || focus.getFullYear() !== view.getFullYear()) view = new Date(focus.getFullYear(), focus.getMonth(), 1);
          draw(); focusDay();
        }
      });
      draw(); focusDay();
    });
    btn.addEventListener("keydown", e => { if (e.key === "ArrowDown") { e.preventDefault(); btn.click(); } });
  }

  function init(root = document) {
    root.querySelectorAll("select:not([data-native]):not(.gw-hide)").forEach(enhanceSelect);
    root.querySelectorAll('input[type=date]:not([data-native])').forEach(enhanceDate);
  }
  // Depois de mudar valores pelo JS (ex.: abrir "Editar viagem"), redesenha os botões
  const refresh = (root = document) => root.querySelectorAll("select.gw-hide, input[type=hidden]").forEach(el => el.gwRender?.());

  window.GwUI = { init, refresh, close: closeAll };
  init();
})();
