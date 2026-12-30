"use strict";
/* Cofrinho: carteira que enche, gráfico de evolução, depósitos. (adaptado do módulo cofrinho-e-buscar) */
(() => {
  const D = window.GW_COF;
  if (!D) return;
  const $ = id => document.getElementById(id);
  const brl = n => "R$ " + Math.round(n || 0).toLocaleString("pt-BR");
  const brlK = n => n >= 1000 ? "R$ " + (n / 1000).toLocaleString("pt-BR", { maximumFractionDigits: 1 }) + " mil" : brl(n);
  const parse = s => { const [y, m, d] = s.split("-").map(Number); return new Date(y, m - 1, d); };
  const today = () => { const n = new Date(); return new Date(n.getFullYear(), n.getMonth(), n.getDate()); };
  const fmt = d => d.toLocaleDateString("pt-BR", { day: "2-digit", month: "short" });
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ---------- carteira enchendo ---------- */
  const wal = $("wal"), liq = $("walLiq"), pct = +wal.dataset.pct;
  requestAnimationFrame(() => {
    wal.classList.add("go");
    liq.style.transform = `translateY(${112 * (1 - pct / 100)}px)`;
    const t0 = performance.now(), dur = reduce ? 1 : 1600;
    const run = n => { const k = Math.min(1, (n - t0) / dur); $("walPct").textContent = Math.round(pct * (1 - Math.pow(1 - k, 3))) + "%"; if (k < 1) requestAnimationFrame(run); };
    requestAnimationFrame(run);
  });

  /* ---------- gráfico: depósitos acumulados x meta ---------- */
  let range = 0;
  function drawChart() {
    const svg = $("chart"), W = svg.clientWidth || 600, H = 230, pl = 72, pr = 12, pt = 12, pb = 28;
    const ds = D.deps.slice().sort((a, b) => a.date.localeCompare(b.date));
    svg.setAttribute("viewBox", `0 0 ${W} ${H}`);
    if (!ds.length) { svg.innerHTML = `<text x="${W / 2}" y="${H / 2}" text-anchor="middle" fill="currentColor" opacity=".55" font-size="14">Os depósitos vão aparecer aqui em forma de gráfico.</text>`; return; }
    const now = today().getTime();
    const start = range ? new Date(today().setMonth(today().getMonth() - range)).getTime() : parse(ds[0].date).getTime() - 864e5 * 3;
    const end = Math.max(now, parse(ds.at(-1).date).getTime());
    let acc = 0, pts = [];
    ds.forEach(d => { acc += +d.amount; pts.push([parse(d.date).getTime(), acc]); });
    const before = pts.filter(p => p[0] < start).at(-1);
    pts = pts.filter(p => p[0] >= start); pts.unshift([start, before ? before[1] : 0]); pts.push([end, acc]);
    const max = Math.max(D.goal, acc, 1) * 1.08;
    const X = x => pl + (x - start) / (end - start || 1) * (W - pl - pr), Y = y => pt + (1 - y / max) * (H - pt - pb);
    let path = ""; pts.forEach((p, i) => { path += i ? `H${X(p[0]).toFixed(1)}V${Y(p[1]).toFixed(1)}` : `M${X(p[0]).toFixed(1)} ${Y(p[1]).toFixed(1)}`; });
    const area = path + `V${Y(0)}H${X(pts[0][0])}Z`;
    const yt = [0, max / 2, max / 1.08].map(v => `<line x1="${pl}" x2="${W - pr}" y1="${Y(v)}" y2="${Y(v)}" stroke="currentColor" opacity=".08"/><text x="${pl - 8}" y="${Y(v) + 4}" text-anchor="end" font-size="11.5" fill="currentColor" opacity=".55">${brlK(v)}</text>`).join("");
    const xt = Array.from({ length: 4 }, (_, i) => start + (end - start) * i / 3).map((x, i) => `<text x="${X(x)}" y="${H - 8}" text-anchor="${i === 0 ? "start" : i === 3 ? "end" : "middle"}" font-size="11.5" fill="currentColor" opacity=".55">${fmt(new Date(x))}</text>`).join("");
    svg.innerHTML = `<defs><linearGradient id="gArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1644b0" stop-opacity=".22"/><stop offset="1" stop-color="#1644b0" stop-opacity="0"/></linearGradient></defs>${yt}`
      + (D.goal ? `<line x1="${pl}" x2="${W - pr}" y1="${Y(D.goal)}" y2="${Y(D.goal)}" stroke="#f2b600" stroke-width="2" stroke-dasharray="6 6"/><text x="${W - pr}" y="${Y(D.goal) - 6}" text-anchor="end" font-size="11.5" font-weight="700" fill="#b98600">Meta</text>` : "")
      + `<path d="${area}" fill="url(#gArea)"/><path d="${path}" fill="none" stroke="#1644b0" stroke-width="2.6" stroke-linejoin="round"/><circle cx="${X(end)}" cy="${Y(acc)}" r="5.5" fill="#1644b0" stroke="#fff" stroke-width="2"/>${xt}`;
  }
  new ResizeObserver(drawChart).observe($("chart"));
  $("range").addEventListener("click", e => {
    const b = e.target.closest("[data-r]"); if (!b) return;
    range = +b.dataset.r;
    document.querySelectorAll("#range button").forEach(x => x.setAttribute("aria-pressed", x === b));
    drawChart();
  });

  /* ---------- ver todos / apagar com confirmação em 2 toques ---------- */
  $("depAll")?.addEventListener("click", e => {
    const open = $("deps").classList.toggle("all");
    e.currentTarget.setAttribute("aria-expanded", open);
    e.currentTarget.textContent = open ? "Ver menos" : e.currentTarget.textContent.replace("Ver menos", "Ver todos");
    if (!open) e.currentTarget.textContent = `Ver todos (${D.deps.length})`;
  });
  document.querySelectorAll(".del-dep").forEach(f => f.addEventListener("submit", e => {
    const b = f.querySelector("button");
    if (b.dataset.arm === "1") return;          // segundo toque: apaga
    e.preventDefault();
    b.dataset.arm = "1"; b.classList.add("armed"); b.setAttribute("aria-label", "Toque de novo para apagar"); b.title = "Toque de novo para apagar";
    setTimeout(() => { b.dataset.arm = ""; b.classList.remove("armed"); b.setAttribute("aria-label", "Apagar depósito"); b.title = "Apagar"; }, 2500);
  }));

  /* ---------- novo depósito ---------- */
  const dlg = $("depD");
  if (dlg) {
    document.addEventListener("click", e => { if (e.target.closest("[data-dep-new]")) { window.GwUI?.refresh(dlg); dlg.showModal(); dlg.querySelector("[name=amount]").focus(); } });
    dlg.querySelectorAll("[data-close]").forEach(b => b.addEventListener("click", () => dlg.close()));
    dlg.addEventListener("click", e => { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener("close", () => window.GwUI?.close());
    if (dlg.hasAttribute("data-reopen")) dlg.showModal();
  }
  // atalho do aviso de câmbio: abre "Editar viagem"
  document.querySelector("[data-trip-edit-open]")?.addEventListener("click", () => document.querySelector("[data-trip-edit]")?.click());
})();
