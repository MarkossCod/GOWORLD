"use strict";
/* GoWorld — comportamento comum a todas as páginas. */
const $ = id => document.getElementById(id);
const menus = () => document.querySelectorAll("details.switch, details.user");

/* ---------- Nova viagem / Editar viagem ---------- */
(() => {
  const dlg = $("tripD"); if (!dlg) return;
  const form = $("tripF"), cur = JSON.parse(dlg.dataset.currencies || "{}");
  const fields = ["country", "name", "start_date", "end_date", "people", "reserve", "rate", "goal"];
  const input = n => form.elements[n];

  function sync() {
    const code = cur[input("country").value] || "BRL", brl = code === "BRL";
    $("tCur").value = code;
    $("tRate").disabled = brl;
    $("tRateNote").textContent = brl ? "Viagem em reais: não precisa de câmbio."
      : input("rate").value ? `1 ${code} = R$ ${Number(input("rate").value).toLocaleString("pt-BR", { maximumFractionDigits: 4 })}.`
      : `Sem câmbio, os custos em ${code} não entram na meta. Informe quantos reais vale 1 ${code}.`;
    const s = input("start_date").value, e = input("end_date").value;
    const n = s && e ? Math.round((new Date(e) - new Date(s)) / 864e5) : null;
    $("tNights").textContent = n == null ? "Escolha as datas para ver as noites"
      : n < 0 ? "A volta está antes da ida" : `${n + 1} dias · ${n} ${n === 1 ? "noite" : "noites"}`;
    input("end_date").min = s || "";
  }

  function open(trip, keepValues) {
    const edit = !!trip;
    $("tTitle").textContent = edit ? "Editar viagem" : "Nova viagem";
    form.action = edit ? `${form.dataset.update}/${trip.id}` : form.dataset.store;
    $("tMethod").value = edit ? "PUT" : "POST";
    $("tId").value = edit ? trip.id : "";
    if (!keepValues) {
      form.reset();
      if (edit) fields.forEach(f => { input(f).value = trip[f] ?? ""; });
      else { input("people").value = 2; input("reserve").value = 10; input("start_date").value = ""; input("end_date").value = ""; }
    }
    const del = $("tDel");
    del.hidden = !edit;
    if (edit) {
      del.textContent = trip.owner ? "Excluir viagem" : "Sair desta viagem";
      $("tripDel").action = `${form.dataset.update}/${trip.id}`;
      $("tripDel").onsubmit = () => confirm(trip.owner
        ? "Excluir esta viagem? Os cards, o roteiro e os depósitos também serão apagados."
        : "Sair desta viagem? Ela continua para os outros participantes.");
    }
    sync();
    window.GwUI?.refresh(form);
    menus().forEach(d => { d.open = false; });
    dlg.showModal();
  }

  form.addEventListener("input", sync);
  dlg.addEventListener("close", () => window.GwUI?.close());
  dlg.querySelectorAll("[data-close]").forEach(b => b.addEventListener("click", () => dlg.close()));
  dlg.addEventListener("click", e => { if (e.target === dlg) dlg.close(); });   // clique fora fecha
  document.addEventListener("click", e => {
    if (e.target.closest("[data-trip-new]")) open(null);
    const ed = e.target.closest("[data-trip-edit]");
    if (ed) open(JSON.parse(ed.dataset.tripEdit));
  });

  // Voltou com erro de validação: reabre com o que foi digitado
  if (dlg.hasAttribute("data-reopen")) {
    const id = dlg.dataset.reopen;
    const btn = document.querySelector("[data-trip-edit]");
    open(id && btn ? JSON.parse(btn.dataset.tripEdit) : null, true);
  }
})();

/* ---------- menus do topo (viagem e conta): só um aberto; fecham ao clicar fora ou com Esc ---------- */
document.addEventListener("click", e => menus().forEach(d => { if (d.open && !d.contains(e.target)) d.open = false; }));
document.addEventListener("keydown", e => { if (e.key === "Escape") menus().forEach(d => { d.open = false; }); });
menus().forEach(d => d.addEventListener("toggle", () => { if (d.open) menus().forEach(o => { if (o !== d) o.open = false; }); }));

/* ---------- Compartilhar viagem e Entrar com convite ---------- */
(() => {
  const share = $("shareD"), join = $("joinD");
  for (const d of [share, join]) {
    if (!d) continue;
    d.querySelectorAll("[data-close]").forEach(b => b.addEventListener("click", () => d.close()));
    d.addEventListener("click", e => { if (e.target === d) d.close(); });
    if (d.hasAttribute("data-open")) { window.GwUI?.refresh(d); d.showModal(); }
  }
  document.addEventListener("click", async e => {
    const open = e.target.closest("[data-share]") ? share : e.target.closest("[data-join]") ? join : null;
    if (open) { menus().forEach(m => { m.open = false; }); window.GwUI?.refresh(open); open.showModal(); return; }
    const b = e.target.closest("[data-copy]");
    if (!b) return;
    const text = b.dataset.copy;
    try { await navigator.clipboard.writeText(text); }
    catch {   // http (sem HTTPS) não libera a área de transferência: copia pelo campo
      const t = Object.assign(document.createElement("textarea"), { value: text });
      b.after(t); t.select(); document.execCommand("copy"); t.remove();
    }
    const label = b.querySelector("span"), old = label.textContent;
    b.classList.add("done"); label.textContent = "Copiado!";
    setTimeout(() => { b.classList.remove("done"); label.textContent = old; }, 1600);
  });
})();
