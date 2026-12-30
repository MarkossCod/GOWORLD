"use strict";
/*
 * Chat do World. O World pergunta em passos (IA, tipos, lugar e interesses, orçamento, ritmo),
 * reage a cada resposta e depois pede as sugestões ao servidor — o navegador nunca fala com a IA.
 * Tudo que vem da IA entra na tela com textContent; links abrem com noopener noreferrer nofollow.
 */
(() => {
  const D = window.GW_WORLD, dlg = document.getElementById("worldD");
  if (!D || !dlg) return;
  const log = document.getElementById("wlog"), comp = document.getElementById("wcomp");
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const brl = n => "R$ " + Math.round(n || 0).toLocaleString("pt-BR");
  const NAMES = { gemini: "Gemini", openai: "ChatGPT" };
  const INTERESTS = ["História", "Arte e museus", "Natureza", "Gastronomia", "Vida noturna", "Compras", "Praia", "Aventura", "Com crianças", "Fotografia", "Arquitetura", "Relax"];

  function h(tag, attrs = {}, ...kids) {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (v === false || v == null) continue;
      if (k === "class") el.className = v;
      else if (k.startsWith("on")) el.addEventListener(k.slice(2), v);
      else el.setAttribute(k, v === true ? "" : v);
    }
    for (const c of kids.flat()) if (c != null && c !== false) el.append(c.nodeType ? c : document.createTextNode(c));
    return el;
  }
  const icon = id => { const s = document.createElementNS("http://www.w3.org/2000/svg", "svg"); s.setAttribute("class", "i"); s.innerHTML = `<use href="#i-${id}"/>`; return s; };
  const scroll = () => log.scrollTo({ top: log.scrollHeight, behavior: reduce ? "auto" : "smooth" });
  const wait = ms => new Promise(r => setTimeout(r, reduce ? 0 : ms));

  /* ---------- mensagens ---------- */
  function bubble(who, ...content) {
    const row = h("div", { class: "msg " + who }, who === "bot" ? h("span", { class: "wav", "aria-hidden": "true" }) : null, h("div", { class: "bb" }, ...content));
    log.append(row); scroll();
    return row;
  }
  let gen = 0;   // cada "Recomeçar" invalida a conversa anterior
  async function say(text, ...extra) {
    const g = gen;
    const t = bubble("bot", h("span", { class: "typing", "aria-label": "World está digitando" }, h("i"), h("i"), h("i")));
    await wait(450 + Math.min(700, text.length * 8));
    if (g !== gen) return new Promise(() => {});   // conversa antiga: para aqui, em silêncio
    t.querySelector(".bb").replaceChildren(h("p", {}, text), ...extra);
    scroll();
    return t;
  }
  const you = text => bubble("me", h("p", {}, text));

  /* ---------- controles do passo ---------- */
  function chips(options, { multi = false, selected = [] } = {}) {
    const wrap = h("div", { class: "chips", role: multi ? "group" : "radiogroup" });
    for (const o of options) {
      const b = h("button", { type: "button", class: "chip", "aria-pressed": String(selected.includes(o.value)), disabled: o.disabled, "data-v": o.value, style: o.color ? `--c:${o.color}` : null },
        o.color ? h("i", { class: "dot" }) : null, o.label, o.tag ? h("small", {}, o.tag) : null);
      b.addEventListener("click", () => {
        if (!multi) wrap.querySelectorAll(".chip").forEach(x => x.setAttribute("aria-pressed", "false"));
        b.setAttribute("aria-pressed", String(!(b.getAttribute("aria-pressed") === "true")));
        wrap.dispatchEvent(new Event("change"));
      });
      wrap.append(b);
    }
    wrap.value = () => [...wrap.querySelectorAll('[aria-pressed="true"]')].map(b => b.dataset.v);
    return wrap;
  }
  const field = (label, control) => h("label", { class: "wf" }, h("span", {}, label), control);
  function step(title, body, onNext, { next = "Continuar", valid = () => true } = {}) {
    const btn = h("button", { type: "button", class: "btn" }, next, icon("arrow"));
    const check = () => { btn.disabled = !valid(); };
    comp.replaceChildren(h("div", { class: "step" }, h("p", { class: "st" }, title), body, h("div", { class: "acts" }, btn)));
    body.addEventListener("change", check); body.addEventListener("input", check); check();
    btn.addEventListener("click", () => { comp.replaceChildren(); onNext(); });
    comp.querySelector("input,button")?.focus({ preventScroll: true });
  }

  /* ---------- conversa ---------- */
  const A = {};    // respostas
  let ctrl = null, results = [];

  async function start() {
    gen++; ctrl?.abort(); log.replaceChildren(); comp.replaceChildren();
    Object.assign(A, { provider: null, kinds: [], cities: D.cities, interests: [], budget: "", per: "total", pace: "moderado", focus: "equilibrado", count: 8 });
    await say(`Oi! Eu sou o World 🌍 Vou montar ideias para a sua viagem a ${D.country} em 4 passos rápidos. No fim você escolhe o que vira card no quadro.`);
    const any = Object.values(D.providers).some(Boolean);
    if (!any) {
      await say("Ainda não consigo pesquisar: falta a chave da OpenTripMap (ou de uma IA) no arquivo .env do servidor.");
      return;
    }
    // sem escolha na tela: World com dados reais; a IA só entra se faltar a chave da OpenTripMap
    A.provider = D.providers.world ? "world" : D.providers.gemini ? "gemini" : "openai";
    askKinds();
  }

  async function askKinds() {
    await say("Passo 1 de 4: que tipo de coisa você quer que eu sugira? Pode marcar vários.");
    const c = chips(Object.entries(D.kinds).map(([v, [label, color]]) => ({ value: v, label, color })), { multi: true, selected: ["place", "tour", "food"] });
    step("Tipos de sugestão", c, async () => {
      A.kinds = c.value();
      you(A.kinds.map(k => D.kinds[k][0]).join(", "));
      await say(A.kinds.length > 3 ? "Vou variar bastante então." : "Boa, vou focar nisso.");
      askWhere();
    }, { valid: () => c.value().length > 0 });
  }

  async function askWhere() {
    await say("Passo 2 de 4: em quais cidades, e do que vocês gostam?");
    const inp = h("input", { type: "text", maxlength: "200", value: A.cities, placeholder: `Ex.: cidades de ${D.country}` });
    const c = chips(INTERESTS.map(v => ({ value: v, label: v })), { multi: true });
    const world = A.provider === "world";
    const body = h("div", { class: "grid" }, field(world ? "Cidades (separe por vírgula, até 3)" : "Cidades (deixe vazio para o país todo)", inp), field("Interesses", c));
    step("Lugar e interesses", body, async () => {
      A.cities = inp.value.trim(); A.interests = c.value();
      you([A.cities || D.country + " (país todo)", A.interests.join(", ")].filter(Boolean).join(" · "));
      await say(A.interests.length ? `Anotado: ${A.interests.slice(0, 3).join(", ").toLowerCase()}.` : "Sem preferência? Vou misturar um pouco de tudo.");
      askBudget();
    }, { valid: () => !world || inp.value.trim().length > 1 });
  }

  async function askBudget() {
    await say("Passo 3 de 4: tem um orçamento para essas sugestões? Se não tiver, é só pular.");
    const inp = h("input", { type: "number", min: "0", step: "50", inputmode: "decimal", placeholder: "Ex.: 3000", value: A.budget });
    const per = chips([{ value: "total", label: "Total do grupo" }, { value: "pessoa", label: "Por pessoa" }], { selected: [A.per] });
    const body = h("div", { class: "grid two" }, field("Valor em R$", inp), field("Esse valor é", per));
    step("Orçamento", body, async () => {
      A.budget = inp.value; A.per = per.value()[0] || "total";
      you(+A.budget > 0 ? `${brl(+A.budget)} ${A.per === "pessoa" ? "por pessoa" : "no total"}` : "Sem orçamento");
      await say(+A.budget > 0 ? "Vou respeitar esse limite somando tudo." : "Tudo bem, vou mostrar opções de vários preços.");
      askPace();
    }, { next: "Continuar" });
  }

  async function askPace() {
    await say("Passo 4 de 4: qual o ritmo da viagem e quantas ideias você quer?");
    const pace = chips(["tranquilo", "moderado", "intenso"].map(v => ({ value: v, label: v[0].toUpperCase() + v.slice(1) })), { selected: [A.pace] });
    const focus = chips([{ value: "economizar", label: "Economizar" }, { value: "equilibrado", label: "Equilibrado" }, { value: "experiências", label: "Experiências" }], { selected: [A.focus] });
    const count = chips([4, 8, 12].map(v => ({ value: String(v), label: String(v) })), { selected: [String(A.count)] });
    const body = h("div", { class: "grid" }, field("Ritmo", pace), field("Foco do gasto", focus), field("Quantas ideias", count));
    step("Ritmo e quantidade", body, async () => {
      A.pace = pace.value()[0]; A.focus = focus.value()[0]; A.count = +count.value()[0];
      you(`Ritmo ${A.pace} · ${A.focus} · ${A.count} ideias`);
      summary();
    }, { valid: () => pace.value().length && focus.value().length && count.value().length });
  }

  async function summary() {
    const rows = [
      ["Tipos", A.kinds.map(k => D.kinds[k][0]).join(", ")], ["Onde", A.cities || D.country],
      ["Interesses", A.interests.join(", ") || "variados"], ["Orçamento", +A.budget > 0 ? `${brl(+A.budget)} ${A.per === "pessoa" ? "por pessoa" : "total"}` : "sem limite"],
      ["Ritmo", `${A.pace}, foco ${A.focus}`], ["Ideias", String(A.count)],
    ];
    await say("Confere o resumo antes de eu pesquisar:", h("dl", { class: "sum" }, rows.map(([k, v]) => h("div", {}, h("dt", {}, k), h("dd", {}, v)))));
    comp.replaceChildren(h("div", { class: "acts end" },
      h("button", { type: "button", class: "btn ghost", onclick: start }, "Mudar respostas"),
      h("button", { type: "button", class: "btn sun", onclick: ask }, icon("star"), "Pedir sugestões")));
    comp.querySelector(".btn.sun").focus({ preventScroll: true });
  }

  async function ask() {
    comp.replaceChildren();
    you("Pode pesquisar!");
    const t = bubble("bot", h("span", { class: "typing" }, h("i"), h("i"), h("i")), h("p", { class: "hint" }, "Procurando lugares reais para você… numa cidade nova pode levar até 40 segundos."));
    dlg.classList.add("thinking");
    ctrl = new AbortController();
    comp.replaceChildren(h("div", { class: "acts end" }, h("button", { type: "button", class: "btn ghost", onclick: () => ctrl.abort() }, "Cancelar")));
    let data, ok = false;
    try {
      const r = await fetch(D.suggest, {
        method: "POST", signal: ctrl.signal,
        headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf },
        body: JSON.stringify({ provider: A.provider, kinds: A.kinds, interests: A.interests, cities: A.cities, budget: +A.budget || 0, per: A.per, focus: A.focus, pace: A.pace, count: A.count }),
      });
      data = await r.json().catch(() => ({}));
      ok = r.ok;
      if (r.status === 429 && !data.message) data.message = "Você já pediu bastante nesta hora. Tente de novo mais tarde.";
      if (r.status === 422) data.message = "Alguma resposta ficou inválida. Vamos recomeçar?";
    } catch (e) {
      data = { message: e.name === "AbortError" ? "Pesquisa cancelada." : "Sem conexão com o servidor agora." };
    }
    dlg.classList.remove("thinking"); t.remove(); ctrl = null;
    if (!ok) {
      await say(data.message || "Não deu para sugerir agora.");
      comp.replaceChildren(h("div", { class: "acts end" },
        h("button", { type: "button", class: "btn ghost", onclick: start }, "Recomeçar"),
        h("button", { type: "button", class: "btn", onclick: ask }, "Tentar de novo")));
      return;
    }
    results = data.suggestions || [];
    if (!results.length) { await say("Não achei nada que encaixasse. Quer tentar com outras respostas?"); comp.replaceChildren(h("div", { class: "acts end" }, h("button", { type: "button", class: "btn", onclick: start }, "Recomeçar"))); return; }
    showResults();
  }

  async function showResults() {
    const list = h("ul", { class: "sugs" }, results.map((s, i) => {
      const [kl, kc] = D.kinds[s.kind] || ["Outro", "#8a93a8"];
      const links = h("div", { class: "slk" },
        s.link ? h("a", { href: s.link, target: "_blank", rel: "noopener noreferrer nofollow" }, "Saiba mais", icon("out")) : null,
        s.buy ? h("a", { href: s.buy, target: "_blank", rel: "noopener noreferrer nofollow" }, s.kind === "hotel" ? "Reservar" : "Comprar", icon("out")) : null);
      return h("li", {},
        h("label", { class: "sg" },
          h("input", { type: "checkbox", checked: true, "data-i": i }),
          h("span", { class: "ck", "aria-hidden": "true" }, icon("check")),
          h("span", { class: "sgb" },
            h("span", { class: "sgt" }, h("b", {}, s.name), h("span", { class: "tag", style: `--c:${kc}` }, kl)),
            h("small", {}, [s.city, s.free ? "Grátis" : s.cost ? "≈ " + brl(s.cost) : null, s.onsite ? "paga no local" : null].filter(Boolean).join(" · ")),
            s.notes ? h("span", { class: "nt" }, s.notes) : null,
            s.buy_note ? h("span", { class: "nt tip" }, "Dica: " + s.buy_note) : null,
            h("span", { class: "seal " + (s.checked ? "ok" : "") }, s.source ? (s.checked ? `Lugar real · ${s.source}` : `Busca · ${s.source}`) : s.checked ? "Link conferido na pesquisa" : "Link de busca gerado"))),
        links);
    }));
    const credit = results.some(s => s.source) ? h("p", { class: "credit" }, "Dados: © colaboradores do OpenStreetMap, OpenTripMap e Wikipédia. Custos são estimativas.") : null;
    await say(`Encontrei ${results.length} ${results.length === 1 ? "ideia" : "ideias"}! Desmarque o que não quiser e eu coloco o resto na coluna Ideias do quadro.`, list, credit);
    const add = h("button", { type: "button", class: "btn sun" });
    const upd = () => { const n = list.querySelectorAll("input:checked").length; add.textContent = n ? `Adicionar ${n} ao quadro` : "Marque pelo menos uma"; add.disabled = !n; };
    list.addEventListener("change", upd); upd();
    add.addEventListener("click", () => save(list, add));
    comp.replaceChildren(h("div", { class: "acts end" }, h("button", { type: "button", class: "btn ghost", onclick: start }, "Nova busca"), add));
  }

  async function save(list, btn) {
    const items = [...list.querySelectorAll("input:checked")].map(x => {
      const s = results[+x.dataset.i];
      return { name: s.name, kind: s.kind, city: s.city, cost: s.free ? 0 : s.cost, notes: s.notes, link: s.link, buy: s.buy, onsite: s.onsite, buy_note: s.buy_note };
    });
    btn.disabled = true; btn.textContent = "Salvando…";
    try {
      const r = await fetch(D.save, { method: "POST", headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf }, body: JSON.stringify({ items }) });
      if (!r.ok) throw new Error(r.status);
      list.querySelectorAll("input").forEach(x => { x.disabled = true; });
      comp.replaceChildren();
      you(`Adicionar ${items.length}`);
      await say(`Pronto! ${items.length} ${items.length === 1 ? "card novo" : "cards novos"} em Ideias. Vou atualizar o quadro.`);
      setTimeout(() => location.reload(), reduce ? 300 : 1400);
    } catch {
      btn.disabled = false; btn.textContent = "Tentar salvar de novo";
      await say("Não consegui salvar agora. Tente de novo.");
    }
  }

  /* ---------- abrir e fechar ---------- */
  document.querySelectorAll("[data-orb]").forEach(o => window.WorldOrb?.mount(o));
  let started = false;
  document.addEventListener("click", e => {
    if (!e.target.closest("[data-world]")) return;
    dlg.showModal();
    if (!started) { started = true; start(); }
  });
  dlg.querySelector("[data-close]").addEventListener("click", () => dlg.close());
  dlg.addEventListener("click", e => { if (e.target === dlg) dlg.close(); });
  document.getElementById("worldRestart").addEventListener("click", start);
  dlg.addEventListener("close", () => ctrl?.abort());
})();
