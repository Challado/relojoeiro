// O que vai para onde: a tabela dos tipos de mensagem (linhas) pelos destinos e agendas (colunas), montada com o que a API
// diz (recurso=para_onde). Cada casa é um botão: um clique grava o contrário (recurso=destinos ou agendas, acao=marcar) e a
// tabela volta da API; a última linha escolhe a foto de cada destino (recurso=destinos, acao=foto)
var recadoParaOnde = "";

aoGravar = function (form, res, dados) {
  if (!res.ok) { return salvarSemMover(form, res, function () {}); }
  return salvarSemMover(form, res, carregarParaOnde);
};

// uma casa: o formulário de um botão só, que grava o contrário do que está
function casaMarcar(c, linha, vai) {
  var rotulo = vai ? t("{1} vai por {2}: clique para tirar", {1: linha.nome, 2: c.nome}) : t("{1} não vai por {2}: clique para mandar", {1: linha.nome, 2: c.nome});
  return el("form", {"data-recurso": c.alvo === "agenda" ? "agendas" : "destinos", "class": "inline"}, el("input", {"type": "hidden", "name": "acao", "value": "marcar"})
    + el("input", {"type": "hidden", "name": "id", "value": c.id}) + el("input", {"type": "hidden", "name": "tipo", "value": linha.tipo})
    + el("input", {"type": "hidden", "name": "envia", "value": vai ? "0" : "1"})
    + el("button", {"class": "casa-marcar" + (vai ? " vai" : ""), "aria-pressed": vai ? "true" : "false", "aria-label": rotulo, "title": rotulo}, vai ? "✓" : "—"));
}

// a foto de um destino: segue o serviço, vai ou não vai (grava ao mudar)
function casaFoto(c) {
  if (!c.foto) {
    return el("span", {"class": "nota"}, "—");
  }
  return el("form", {"data-recurso": "destinos", "class": "inline"}, el("input", {"type": "hidden", "name": "acao", "value": "foto"}) + el("input", {"type": "hidden", "name": "id", "value": c.id})
    + el("select", {"name": "foto", "aria-label": t("Foto do relógio por {1}", {1: c.nome}), "onchange": "this.form.requestSubmit()"},
      el("option", {"value": "", "selected": c.foto.escolha === null}, c.foto.servico ? t("Segue o serviço (vai)") : t("Segue o serviço (não vai)"))
      + el("option", {"value": "1", "selected": c.foto.escolha === 1}, t("Vai")) + el("option", {"value": "0", "selected": c.foto.escolha === 0}, t("Não vai"))));
}

function carregarParaOnde() {
  return api({recurso: "para_onde"}).then(function (d) {
    var res = abasParaOnde("para_onde.php");
    if (recadoParaOnde !== "") {
      res += el("p", {"class": "acao"}, h(recadoParaOnde));
      recadoParaOnde = "";
    }
    res += ajudaNota("para-onde", t("O que vai para onde"), t("Cada linha é um tipo de mensagem; cada coluna, um destino ou um calendário. Clique numa casa para mandar ou tirar aquele tipo dali; o texto de cada um continua o de cada destino e calendário. A última linha escolhe se a foto do relógio vai por cada destino."));
    if (d.colunas.length === 0) {
      res += el("p", {"class": "alerta-cron"}, t("Nenhum destino nem calendário ainda: cadastre um em {1} ou {2}.", {1: el("a", {"href": "destinos.php"}, t("Destinos")), 2: el("a", {"href": "agendas.php"}, t("Calendários"))}));
    } else {
      res += el("section", {"class": "cartao-config"}, el("div", {"class": "rolagem"}, el("table", {"class": "compacta tabela-dados matriz-para-onde"},
        el("thead", {}, el("tr", {}, el("th", {}, t("Mensagem")) + el("th", {}, t("Quando")) + d.colunas.map(function (c) {
          var link = c.alvo === "agenda" ? "agendas.php#agenda-" + c.id : "destinos.php#destino-" + c.id;
          return el("th", {"class": "centro" + (c.ativo ? "" : " inativo")}, el("a", {"href": link}, h(c.nome)) + el("br", {}) + el("span", {"class": "nota"}, h(c.tipo_nome) + (c.ativo ? "" : t(", desligado"))));
        }).join("")))
        + el("tbody", {}, d.linhas.map(function (l) {
          return el("tr", {}, el("td", {}, h(l.nome)) + el("td", {"class": "nota"}, h(l.quando)) + d.colunas.map(function (c, i) {
            return el("td", {"class": "centro"}, casaMarcar(c, l, l.casas[i]));
          }).join(""));
        }).join("")
          + el("tr", {"class": "linha-foto"}, el("td", {}, t("Foto do relógio")) + el("td", {"class": "nota"}, t("junto da mensagem")) + d.colunas.map(function (c) {
            return el("td", {"class": "centro"}, casaFoto(c));
          }).join(""))))));
    }
    document.getElementById("para-onde").innerHTML = res;
  });
}

carregarParaOnde().catch(function (e) {
  document.getElementById("para-onde").innerHTML = el("p", {"class": "acao"}, t("Não consegui ler o que vai para onde: {1}", {1: h(e.message)}));
});
