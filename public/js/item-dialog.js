"use strict";
/* Formulário do card (Novo / Editar), usado no Quadro e no Roteiro.
   window.ItemDialog.open(item | null, { tier, day, time }) */
(() => {
  const dlg = document.getElementById("itemD");
  if (!dlg) return;
  const form = document.getElementById("itemF"), F = n => form.elements[n];
  const fields = ["name", "kind", "tier", "city", "day", "time", "end_time", "cost", "cur", "link", "buy", "notes"];
  const E = encodeURIComponent;
  const brl = n => "R$ " + Math.round(n).toLocaleString("pt-BR");

  function quick() {
    const name = F("name").value.trim(), city = F("city").value.trim(), country = dlg.dataset.country;
    const where = [name, city, country].filter(Boolean).join(", "), place = [city, country].filter(Boolean).join(", ");
    const p = dlg.dataset.people || 1, s = dlg.dataset.start, e = dlg.dataset.end;
    const dates = (a, b) => (s ? `&${a}=${s}` : "") + (e ? `&${b}=${e}` : "");
    const q = name ? `${name} ${place}` : place;
    const links = [["Ver no mapa", `https://www.google.com/maps/search/?api=1&query=${E(where)}`]];
    const kind = F("kind").value;
    if (kind === "hotel") links.push(["Airbnb", `https://www.airbnb.com.br/s/${E(place)}/homes?adults=${p}${dates("checkin", "checkout")}`], ["Booking", `https://www.booking.com/searchresults.pt-br.html?ss=${E(name ? name + ", " + place : place)}&group_adults=${p}&no_rooms=1${dates("checkin", "checkout")}`]);
    if (kind === "tour" || kind === "place") links.push(["GetYourGuide", `https://www.getyourguide.com.br/s/?q=${E(q)}`], ["Tripadvisor", `https://www.tripadvisor.com.br/Search?q=${E(q)}`]);
    if (kind === "food") links.push(["Tripadvisor", `https://www.tripadvisor.com.br/Search?q=${E(q)}`]);
    const box = document.getElementById("iQuick"); box.textContent = "";
    links.forEach(([label, url]) => {
      const a = document.createElement("a");
      a.href = url; a.target = "_blank"; a.rel = "noopener noreferrer nofollow";
      a.innerHTML = '<svg class="i"><use href="#i-out"/></svg>'; a.prepend(label + " ");
      box.append(a);
    });
    // conversão para reais
    const conv = document.getElementById("iConv"), t = window.GW_TRIP || {};
    if (F("cur").value === "LOCAL" && F("cost").value) {
      conv.hidden = false;
      conv.textContent = t.rate ? `≈ ${brl(F("cost").value * t.rate)} (1 ${t.cur} = R$ ${Number(t.rate).toLocaleString("pt-BR")})` : "Sem câmbio, este valor conta R$ 0 no cofrinho. Informe o câmbio em Editar viagem.";
    } else conv.hidden = true;
  }

  function open(item, preset = {}, keep = false) {
    const edit = !!item;
    document.getElementById("iTitle").textContent = edit ? "Editar card" : "Novo card";
    form.action = edit ? `${dlg.dataset.update}/${item.id}` : dlg.dataset.store;
    document.getElementById("iMethod").value = edit ? "PUT" : "POST";
    document.getElementById("iId").value = edit ? item.id : "";
    if (!keep) {
      form.reset();
      if (edit) {
        fields.forEach(f => { F(f).value = item[f] ?? ""; });
        F("ok").checked = !!item.ok; F("onsite").checked = !!item.onsite;
      } else {
        ["name", "city", "cost", "link", "buy", "notes", "end_time"].forEach(f => { F(f).value = ""; });
        F("kind").value = "place"; F("cur").value = "BRL";
        F("tier").value = preset.tier ?? ""; F("day").value = preset.day ?? ""; F("time").value = preset.time ?? "";
        F("ok").checked = false; F("onsite").checked = false;
      }
    }
    const del = document.getElementById("iDel");
    del.hidden = !edit;
    if (edit) document.getElementById("itemDel").action = `${dlg.dataset.update}/${item.id}`;
    window.GwUI?.refresh(form);
    quick();
    dlg.showModal();
    if (!edit) F("name").focus();
  }

  form.addEventListener("input", quick);
  form.addEventListener("change", quick);
  dlg.querySelectorAll("[data-close]").forEach(b => b.addEventListener("click", () => dlg.close()));
  dlg.addEventListener("click", e => { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener("close", () => window.GwUI?.close());
  // qualquer botão com data-item-new abre um card novo (valor = coluna)
  document.addEventListener("click", e => {
    const nb = e.target.closest("[data-item-new]");
    if (nb) open(null, { tier: nb.dataset.itemNew || "" });
  });

  window.ItemDialog = { open };

  // Voltou com erro de validação: reabre com o que foi digitado
  if (dlg.hasAttribute("data-reopen")) {
    const id = dlg.dataset.reopen;
    open(id ? { id } : null, {}, true);
  }
})();
