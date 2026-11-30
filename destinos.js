// Destinos: cada destino da coleção (pedido HTTP, Telegram, e-mail, Web Push) num quadro. O envio é um motor só: o tipo dá o
// transporte e o resto é cadastro, o mesmo em todo destino: os campos (o nome, onde vai, o tipo, o valor, quando, o limite e o
// que acontece com o que passa dele), as regras do arquivo e para quem vai. Lê e grava pela API (recurso=destinos: salvar,
// campo_salvar, campo_excluir, campo_mover, regra_salvar, regra_excluir, testar, excluir); a API monta a prévia de cada envio.
var recadoDestinos = "";

aoGravar = function (form, res, dados) {
  if (!res.ok) { return salvarSemMover(form, res, function () {}); }
  recadoDestinos = "";
  return salvarSemMover(form, res, carregarDestinos);
};

// as âncoras dos campos de um destino: as do sistema, as dos contatos das pessoas e as variáveis que o próprio destino tem
function ancorasDoDestino(x, d) {
  var a = {};
  d.ancoras_envio.forEach(function (k) { a[k.ancora.replace(/[{}]/g, "")] = k.descricao; });
  x.campos.forEach(function (c) {
    if (c.lugar === "variavel") { a[c.nome] = t("a variável {1} deste destino", {1: c.nome}); }
  });
  return a;
}

// para quem vai (pessoa_id[]: um envio para cada pessoa marcada, com as âncoras dela; nenhuma: o dono da coleção)
function paraQuem(x, d) {
  return el("div", {"class": "sub-bloco"}, el("h4", {}, t("Para quem"))
    + el("p", {"class": "nota"}, t("Sai um envio para cada pessoa marcada, com as âncoras dela: {login}, {email} e os contatos de Minha conta (como {telegram}). Nenhuma marcada: vai para o dono da coleção."))
    + el("input", {"type": "hidden", "name": "pessoa_id[]", "value": ""})
    + el("div", {"class": "rolagem"}, el("table", {"class": "compacta tabela-dados tabela-esquerda"}, el("thead", {}, el("tr", {}, el("th", {}, t("Vai")) + el("th", {}, t("Pessoa")) + el("th", {}, t("E-mail"))
      + d.contatos.map(function (c) { return el("th", {}, h(c.nome)); }).join("")))
      + el("tbody", {}, d.usuarios.map(function (u) {
        var tem = function (sim) { return el("td", {"class": sim ? "" : "nota"}, sim ? t("cadastrado") : t("não tem")); };
        return el("tr", {}, el("td", {"class": "centro"}, el("input", {"type": "checkbox", "name": "pessoa_id[]", "value": u.id, "checked": x.pessoas.indexOf(u.id) >= 0, "aria-label": u.login}))
          + el("td", {}, h(u.login) + (u.papel === "dono" ? " " + el("span", {"class": "nota"}, t("(dono)")) : ""))
          + tem(u.email) + d.contatos.map(function (c) { return tem(u.contatos.indexOf(c.identificador) >= 0); }).join(""));
      }).join("")))));
}

// o que é do transporte (o que o código sabe fazer): no pedido HTTP, o método, o endereço e como os campos do corpo vão; no
// e-mail, o servidor por que sai; no Web Push, os aparelhos inscritos
function transporteDoDestino(x, d) {
  if (x.transporte === "http") {
    var w = x.webhook;
    return parCampo(t("Método"), el("select", {"name": "metodo"}, opcoesDaLista("destino_metodo", w.metodo)))
      + parCampo(t("Endereço"), el("input", {"name": "url", "value": w.url, "required": true, "maxlength": "1000", "placeholder": fixo("https://...")}), "largo")
      + parCampo(t("Os campos do corpo vão"), el("select", {"name": "formato"}, opcoesDaLista("destino_formato", w.formato)))
      + el("div", {"class": "sub-bloco"}, el("label", {"for": "cj-" + x.id}, el("h4", {}, t("Corpo JSON (opcional, só no formato JSON)")))
        + el("textarea", {"id": "cj-" + x.id, "name": "corpo_json", "rows": "3"}, h(w.corpo_json || ""))
        // o exemplo em código (um JSON não é texto da tela: não se traduz)
        + el("p", {"class": "nota"}, t("Vazio: os campos do corpo viram o objeto JSON, cada um com o tipo dele. Preenchido: vai este texto, com as âncoras (as do sistema e a de cada campo, pelo nome) dentro das aspas.")
          + " " + el("code", {}, h(fixo("{\"chat_id\": \"{telegram}\", \"text\": \"{mensagem}\"}")))));
  }
  if (x.transporte === "email") {
    return parCampo(t("Sai pelo servidor"), el("select", {"name": "servidor_id"}, el("option", {"value": "", "selected": x.email.servidor_id === null}, t("O padrão do dono da coleção"))
      + d.servidores_email.map(function (sv) {
        return el("option", {"value": sv.id, "selected": x.email.servidor_id === sv.id}, h(sv.nome) + " (" + h(sv.remetente) + ")" + (sv.padrao ? " · " + t("padrão") : ""));
      }).join("")))
      + (d.email.configurado ? el("p", {"class": "nota"}, d.email.proprio ? t("Os e-mails desta coleção saem pelo servidor de e-mail próprio do dono dela (Minha conta), de {1}.", {1: h(d.email.remetente)})
        : t("Os e-mails desta coleção saem pelo servidor do sistema, de {1}. O dono dela pode usar o servidor dele (o Gmail, o Outlook) em Minha conta.", {1: h(d.email.remetente)}))
        : el("p", {"class": "alerta-cron"}, t("O envio de e-mail não está configurado no servidor (EMAIL_METODO no config.php) nem o dono desta coleção tem um servidor próprio (Minha conta): nada sai por aqui até lá.")));
  }
  return el("p", {"class": "nota"}, t("{1} aparelho(s) inscrito(s) das pessoas de Para quem. Para inscrever um navegador, a pessoa entra e liga as notificações em {2}.", {1: x.webpush.aparelhos, 2: el("a", {"href": "conta.php#push"}, t("Minha conta"))}))
    + (d.push.configurado ? "" : el("p", {"class": "alerta-cron"}, t("O Web Push não está configurado no servidor (VAPID_PUBLICA e VAPID_PRIVADA no config.php).")));
}

// o formulário de um campo (c: o campo; null: um novo). O valor muda com o tipo: um texto com âncoras, um segredo (que não
// volta: vazio mantém) ou o arquivo que vai; os tipos que cada lugar aceita vêm da API (campo_opcoes)
function formCampo(x, d, c) {
  var o = x.campo_opcoes;
  var chave = x.id + "-" + (c ? c.id : "novo");
  var lugar = c ? c.lugar : o.lugares[0].chave;
  var tipo = c ? c.tipo : "texto";
  var idv = "cv-" + chave;
  return el("form", {"data-recurso": "destinos", "class": "campos form-campo"}, el("input", {"type": "hidden", "name": "acao", "value": "campo_salvar"})
    + el("input", {"type": "hidden", "name": "id", "value": x.id}) + el("input", {"type": "hidden", "name": "campo_id", "value": c ? c.id : 0})
    + parCampo(t("Nome do campo"), el("input", {"name": "nome", "value": c ? c.nome : "", "required": true, "maxlength": "80", "autocomplete": "off"}))
    + parCampo(t("Onde vai"), el("select", {"name": "lugar"}, o.lugares.map(function (l) {
      return el("option", {"value": l.chave, "selected": l.chave === lugar, "data-tipos": l.tipos.join(",")}, h(l.nome));
    }).join("")))
    + parCampo(t("Tipo do campo"), el("select", {"name": "tipo"}, o.tipos.map(function (k) { return el("option", {"value": k.chave, "selected": k.chave === tipo}, h(k.nome)); }).join("")))
    + el("div", {"class": "campo-modelo", "data-valor": "texto"}, el("div", {"class": "rotulo-modelo"}, el("label", {"for": idv}, t("Valor")) + listaAncoras(ancorasDoDestino(x, d), idv, t("Inserir âncora no valor")))
      + el("textarea", {"id": idv, "name": "valor", "rows": "2"}, h(c && c.valor !== null && c.tipo !== "arquivo" ? c.valor : "")))
    + el("div", {"data-valor": "segredo"}, parCampo(t("Valor (guardado cifrado; não volta para a tela)"), el("input", {"type": "password", "name": "valor", "value": "", "autocomplete": "off",
      "placeholder": c && c.preenchido ? t("(guardado; vazio mantém)") : ""})))
    + el("div", {"data-valor": "arquivo"}, parCampo(t("Arquivo que vai"), el("select", {"name": "valor"}, o.arquivos.map(function (a) {
      return el("option", {"value": a.chave, "selected": !!c && c.tipo === "arquivo" && c.valor === a.chave}, h(a.nome));
    }).join(""))))
    + parCampo(t("Quando vai"), el("select", {"name": "quando"}, opcoesDaLista("destino_campo_quando", c ? c.quando : "sempre")))
    + parCampo(t("Limite (0: sem limite)"), el("input", {"type": "number", "name": "limite", "min": "0", "max": "1000000", "value": String(c ? c.limite : 0)}))
    + parCampo(t("O que passa do limite"), el("select", {"name": "excedente"}, opcoesDaLista("destino_campo_excedente", c ? c.excedente : "cortar")))
    + el("div", {"class": "botoes"}, el("button", {}, c ? t("Salvar o campo") : t("Adicionar o campo"))));
}

// num formulário de campo: só os tipos que o lugar aceita, e o valor do jeito do tipo (texto, segredo ou arquivo)
function ajustarFormCampo(form) {
  var lugar = form.elements.lugar;
  var tipo = form.elements.tipo;
  var aceitos = (lugar.options[lugar.selectedIndex].getAttribute("data-tipos") || "").split(",");
  Array.prototype.forEach.call(tipo.options, function (op) {
    op.disabled = aceitos.indexOf(op.value) < 0;
    op.hidden = op.disabled;
  });
  if (aceitos.indexOf(tipo.value) < 0) { tipo.value = aceitos[0]; }
  var jeito = tipo.value === "arquivo" || tipo.value === "segredo" ? tipo.value : "texto";
  form.querySelectorAll("[data-valor]").forEach(function (bloco) {
    bloco.hidden = bloco.getAttribute("data-valor") !== jeito;
    bloco.querySelectorAll("[name=valor]").forEach(function (c) { c.disabled = bloco.hidden; });
  });
}

// o cadastro dos campos de um destino: a tabela (o que cada campo é) e, em cada um, editar, subir, descer e excluir
function camposDoDestino(x, d) {
  var valor = function (c) {
    if (c.tipo === "segredo") {
      return c.preenchido ? el("span", {"class": "nota"}, t("guardado (não aparece)")) : el("span", {"class": "estado estado-repouso"}, t("falta preencher"));
    }
    if (c.tipo === "arquivo") { return h(c.valor_nome); }
    return c.valor === "" ? el("span", {"class": "nota"}, t("(vazio)")) : el("code", {}, h(c.valor));
  };
  var limite = function (c) {
    if (c.limite === 0) { return el("span", {"class": "nota"}, t("sem limite")); }
    return c.tipo === "arquivo" ? t("{1} KB (maior, não vai)", {1: c.limite}) : t("{1} caracteres; o que passa {2}", {1: c.limite, 2: h(c.excedente_nome)});
  };
  var linhas = x.campos.map(function (c, i) {
    var mover = function (para, rotulo, sinal, fora) {
      return el("form", {"data-recurso": "destinos", "class": "form-linha"}, el("input", {"type": "hidden", "name": "acao", "value": "campo_mover"}) + el("input", {"type": "hidden", "name": "id", "value": x.id})
        + el("input", {"type": "hidden", "name": "campo_id", "value": c.id}) + el("input", {"type": "hidden", "name": "para", "value": para})
        + el("button", {"class": "leve", "aria-label": rotulo, "title": rotulo, "disabled": fora}, fixo(sinal)));
    };
    return el("tr", {}, el("td", {}, el("strong", {}, el("code", {}, h(c.nome)))) + el("td", {}, h(c.lugar_nome)) + el("td", {}, h(c.tipo_nome)) + el("td", {"class": "valor-campo"}, valor(c))
      + el("td", {}, h(c.quando_nome)) + el("td", {}, limite(c)))
      + el("tr", {"class": "linha-acoes"}, el("td", {"colspan": "6"}, el("div", {"class": "acoes-campo"},
        el("details", {"data-aberto": "campo-" + c.id}, el("summary", {}, t("Editar {1}", {1: el("code", {}, h(c.nome))})) + formCampo(x, d, c))
        + mover("cima", t("Subir"), "▲", i === 0) + mover("baixo", t("Descer"), "▼", i === x.campos.length - 1)
        + formAcao("destinos", "campo_excluir", {id: x.id, campo_id: c.id}, t("Excluir"), "leve discreto"))));
  }).join("");
  return el("h3", {}, t("Campos")) + ajudaNota("campos-" + x.id, t("Os campos do envio"), t("Tudo o que este destino manda é campo cadastrado aqui: o nome, onde ele vai, o tipo e o valor, que pode ter âncoras ({titulo}, {mensagem}, {imagem}, as da pessoa de Para quem e a de cada campo do tipo variável, pelo nome). O limite é do campo: 0 é sem limite; acima disso, um texto é cortado ali ou continua em outro envio, e um arquivo maior (em KB) não vai."))
    + (x.campos.length === 0 ? el("p", {"class": "alerta-cron"}, t("Nenhum campo: este destino não tem o que enviar."))
      : el("div", {"class": "rolagem"}, el("table", {"class": "compacta tabela-dados tabela-esquerda tabela-campos"}, el("thead", {}, el("tr", {}, el("th", {}, t("Campo")) + el("th", {}, t("Onde vai")) + el("th", {}, t("Tipo"))
        + el("th", {}, t("Valor")) + el("th", {}, t("Quando")) + el("th", {}, t("Limite")))) + el("tbody", {}, linhas))))
    + el("details", {"class": "novo-campo", "data-aberto": "novo-campo-" + x.id}, el("summary", {}, t("Adicionar um campo")) + formCampo(x, d, null));
}

// as regras do arquivo: por tipo de arquivo (image/*, application/pdf, *: qualquer um), se ele vai e o que o {arquivo_tipo} vira
function regrasDoDestino(x) {
  var linha = function (r) {
    var f = "regra-" + x.id + "-" + (r ? r.id : "nova");
    return el("tr", {}, el("td", {}, el("input", {"form": f, "name": "padrao", "value": r ? r.padrao : "", "required": true, "maxlength": "80", "placeholder": fixo("image/*"), "aria-label": t("Tipo do arquivo")}))
      + el("td", {"class": "centro"}, el("input", {"form": f, "type": "hidden", "name": "envia", "value": "0"}) + el("input", {"form": f, "type": "checkbox", "name": "envia", "value": "1", "checked": r ? r.envia : true, "aria-label": t("O arquivo vai")}))
      + el("td", {}, el("input", {"form": f, "name": "valor", "value": r ? r.valor : "", "maxlength": "80", "aria-label": fixo("{arquivo_tipo}")}))
      + el("td", {}, el("div", {"class": "acoes-campo"}, el("form", {"data-recurso": "destinos", "class": "form-linha", "id": f}, el("input", {"type": "hidden", "name": "acao", "value": "regra_salvar"})
        + el("input", {"type": "hidden", "name": "id", "value": x.id}) + el("input", {"type": "hidden", "name": "regra_id", "value": r ? r.id : 0}) + el("button", {"class": "leve"}, r ? t("Salvar") : t("Adicionar")))
        + (r ? formAcao("destinos", "regra_excluir", {id: x.id, regra_id: r.id}, t("Excluir"), "leve discreto") : ""))));
  };
  return el("h3", {}, t("Regras do arquivo")) + el("p", {"class": "nota"}, t("Para cada tipo de arquivo (image/*, application/pdf; *: qualquer um): se ele vai por este destino e o que a âncora {arquivo_tipo} vira (o que o outro lado espera, como foto ou documento). Vale a regra mais específica; sem regra, o arquivo vai e a âncora fica vazia."))
    + el("div", {"class": "rolagem"}, el("table", {"class": "compacta tabela-dados tabela-esquerda tabela-regras"}, el("thead", {}, el("tr", {}, el("th", {}, t("Tipo do arquivo")) + el("th", {}, t("Vai"))
      + el("th", {"class": "sem-caixa-alta"}, fixo("{arquivo_tipo}")) + el("th", {}, ""))) + el("tbody", {}, x.regras.map(linha).join("") + linha(null))));
}

// a prévia do envio (a API monta): para cada pessoa e cada parte do texto, o que sai em cada campo, já com as âncoras trocadas
// (os segredos mascarados) e o arquivo; ou por que não sai
function previaEnvios(envios, chave) {
  if (!envios || envios.length === 0) {
    return "";
  }
  return el("details", {"data-aberto": chave}, el("summary", {}, t("Prévia do envio")) + envios.map(function (p, i) {
    var cabeca = el("p", {"class": "nota"}, t("Envio {1}", {1: i + 1}) + (p.pessoa ? " · " + el("strong", {}, h(p.pessoa)) : "") + (p.metodo ? " · " + h(p.metodo) + " " + el("code", {}, h(p.url)) : ""));
    if (p.erro) {
      return el("div", {"class": "previa-pedido"}, cabeca + el("p", {"class": "alerta-cron"}, t("Não sai: {1}", {1: h(p.erro)})));
    }
    return el("div", {"class": "previa-pedido"}, cabeca + el("div", {"class": "rolagem"}, el("table", {"class": "compacta tabela-dados tabela-esquerda"},
      el("thead", {}, el("tr", {}, el("th", {}, t("Onde vai")) + el("th", {}, t("Campo")) + el("th", {}, t("Valor"))))
      + el("tbody", {}, p.linhas.map(function (c) {
        return el("tr", {}, el("td", {}, h(c.lugar_nome)) + el("td", {}, el("code", {}, h(c.nome)))
          + el("td", {}, c.arquivo ? t("arquivo {1} ({2}, {3} KB)", {1: h(c.arquivo.nome), 2: h(c.arquivo.tipo), 3: num(c.arquivo.tamanho / 1024, 0)}) : el("pre", {}, h(c.valor))));
      }).join("")))));
  }).join(""));
}

function quadroDestino(x, d) {
  var id = x.id;
  var idm = "modelo-" + id;
  var form = el("form", {"data-recurso": "destinos", "class": "form-destino"}, el("input", {"type": "hidden", "name": "acao", "value": "salvar"}) + el("input", {"type": "hidden", "name": "id", "value": id})
    + el("div", {"class": "campos"}, parCampo(t("Nome"), el("input", {"name": "nome", "value": x.nome, "required": true, "maxlength": "80"}))
      + parCampo(t("Ligado"), el("input", {"type": "hidden", "name": "ativo", "value": "0"}) + el("input", {"type": "checkbox", "name": "ativo", "value": "1", "checked": x.ativo}), "check")
      + parCampo(t("Idioma"), el("select", {"name": "idioma"}, el("option", {"value": "", "selected": !x.idioma}, t("O da coleção")) + d.linguas.map(function (l) {
        return el("option", {"value": l.codigo, "selected": x.idioma === l.codigo}, h(l.nome));
      }).join("")))
      + parCampo(t("Fuso horário (das horas no texto)"), el("select", {"name": "fuso"}, opcoesFuso(d.fusos, x.fuso, t("O da coleção"))))
      + parCampo(t("Foto do relógio"), el("select", {"name": "foto"}, el("option", {"value": "", "selected": x.foto.escolha === null},
        x.foto.servico ? t("Segue o serviço (vai)") : t("Segue o serviço (não vai)"))
        + el("option", {"value": "1", "selected": x.foto.escolha === 1}, t("Vai")) + el("option", {"value": "0", "selected": x.foto.escolha === 0}, t("Não vai"))))
      + transporteDoDestino(x, d) + paraQuem(x, d))
    + el("div", {"class": "campo-modelo"}, el("div", {"class": "rotulo-modelo"}, el("label", {"for": idm}, el("h3", {}, t("Mensagem padrão"))) + listaAncoras(d.ancoras, idm, t("Inserir âncora na mensagem padrão")))
      + el("textarea", {"id": idm, "name": "modelo", "rows": "4", "required": true}, h(x.modelo))
      + ajudaNota("texto", t("O texto da mensagem"), t("Cada item vira uma mensagem com este texto (ou com o personalizado dele, abaixo); os do mesmo horário vão juntos, separados por uma linha em branco. Esse texto pronto é a âncora {mensagem} dos campos.")))
    + el("h3", {}, t("O que recebe")) + tabelaRecebe("d" + id, x.recebe, d.ancoras, true)
    + el("div", {"class": "botoes"}, el("button", {}, t("Salvar"))));
  var acoes = el("div", {"class": "botoes"}, ["texto", "manha", "noite"].map(function (q) {
    return el("form", {"data-recurso": "destinos", "class": "inline"}, el("input", {"type": "hidden", "name": "acao", "value": "testar"}) + el("input", {"type": "hidden", "name": "id", "value": id})
      + el("input", {"type": "hidden", "name": "qual", "value": q}) + el("button", {"class": "leve"}, {"texto": t("Mandar um teste"), "manha": t("Mandar a da manhã agora"), "noite": t("Mandar a da noite agora")}[q]));
  }).join(" ") + " " + el("form", {"data-recurso": "destinos", "class": "inline"},
    el("input", {"type": "hidden", "name": "acao", "value": "excluir"}) + el("input", {"type": "hidden", "name": "id", "value": id}) + el("button", {"class": "leve discreto"}, t("Excluir"))));
  // a foto que vai junto (a opção do tipo do destino, nos Ajustes dos avisos): a API diz de qual relógio
  var comFoto = function (f) { return f ? el("p", {"class": "nota"}, t("Com a foto de {1}.", {1: h(f.relogio)})) : ""; };
  var previa = el("div", {"class": "config-grade"}, el("div", {"class": "previa-msg"}, el("h4", {}, t("De manhã, hoje")) + el("pre", {}, x.previa.manha !== "" ? h(x.previa.manha) : t("(nada a enviar)")) + comFoto(x.previa.manha_foto) + previaEnvios(x.previa.manha_envios, "previa-manha-" + id))
    + el("div", {"class": "previa-msg"}, el("h4", {}, t("À noite, hoje")) + el("pre", {}, x.previa.noite !== "" ? h(x.previa.noite) : t("(nada a enviar)")) + comFoto(x.previa.noite_foto) + previaEnvios(x.previa.noite_envios, "previa-noite-" + id)));
  var notaFoto = el("p", {"class": "nota"}, (x.foto.ligada ? t("A foto do relógio vai junto com as mensagens deste destino, nos campos do tipo arquivo e na âncora {imagem}.") : t("A foto do relógio não vai com as mensagens deste destino."))
    + " " + (x.foto.escolha === null ? t("Segue a opção do serviço:") + " " + el("a", {"href": "avisos.php#ajustes-avisos"}, t("Mudar nos Ajustes dos avisos")) : t("Escolhido neste destino (Foto do relógio, acima).")));
  return el("section", {"class": "cartao-config" + (x.ativo ? "" : " inativo"), "id": "destino-" + id}, el("h2", {}, h(x.nome) + " " + el("span", {"class": "nota"}, h(x.tipo_nome)))
    + form + camposDoDestino(x, d) + regrasDoDestino(x) + el("h3", {}, t("Como sai hoje")) + notaFoto + previa + acoes);
}

function carregarDestinos() {
  // o que estava aberto (Adicionar um campo, a prévia do envio) continua aberto depois de gravar; o Editar de um campo fecha
  var abertos = Array.prototype.map.call(document.querySelectorAll("#destinos details[open][data-aberto]"), function (e) { return e.getAttribute("data-aberto"); })
    .filter(function (k) { return k.indexOf("campo-") !== 0; });
  return api({recurso: "destinos"}).then(function (d) {
    var res = abasParaOnde("destinos.php");
    if (recadoDestinos !== "") {
      res += el("p", {"class": "acao"}, h(recadoDestinos));
      recadoDestinos = "";
    }
    res += ajudaNota("o-que-vai", t("O que vai para os destinos"), t("As mensagens da manhã (o relógio do dia e os avisos) e da noite (preparar o de amanhã), os avisos na hora e os eventos saem por cada destino ligado, com o que ele recebe. Cada destino é um jeito de enviar (um pedido HTTP, um e-mail, um Web Push) mais os campos cadastrados nele: o que vai em cada campo, com que limite e para quem."));
    res += d.destinos.map(function (x) { return quadroDestino(x, d); }).join("");
    if (d.destinos.length === 0) {
      res += el("p", {"class": "alerta-cron"}, t("Nenhum destino ainda: as mensagens não saem para lugar nenhum."));
    }
    // o destino novo: o tipo e o nome; ele nasce com os campos de fábrica do tipo, e o resto se muda no cadastro dele
    res += el("section", {"class": "cartao-config", "id": "novo"}, el("h2", {}, t("Novo destino"))
      + el("form", {"data-recurso": "destinos", "class": "form-grade"}, el("input", {"type": "hidden", "name": "acao", "value": "salvar"}) + el("input", {"type": "hidden", "name": "id", "value": "0"})
        + el("label", {}, t("Tipo {1}", {1: el("select", {"name": "tipo", "id": "novo-tipo"}, d.tipos.map(function (x) { return el("option", {"value": x.tipo}, h(x.nome)); }).join(""))}))
        + el("label", {}, t("Nome {1}", {1: el("input", {"name": "nome", "required": true, "maxlength": "80", "placeholder": fixo("Telegram")})}))
        + el("label", {"data-sub": "webhook"}, t("Endereço {1}", {1: el("input", {"name": "url", "placeholder": fixo("https://...")})}))
        + el("div", {"class": "botoes"}, el("button", {}, t("Criar"))))
      + el("p", {"class": "nota"}, t("O destino nasce com os campos de fábrica do tipo (o Telegram, com o pedido ao bot já montado: falta pôr o token no campo token; o e-mail, com Para, Assunto, Corpo e Anexo) e vai para o dono da coleção. Depois, os campos, os limites e para quem vai se mudam no quadro dele.")));
    document.getElementById("destinos").innerHTML = res;
    document.querySelectorAll("#destinos form.form-campo").forEach(ajustarFormCampo);
    document.querySelectorAll("#destinos details[data-aberto]").forEach(function (e) { e.open = abertos.indexOf(e.getAttribute("data-aberto")) >= 0; });
  });
}

document.addEventListener("change", function (ev) {
  if (ev.target.id === "novo-tipo") {
    document.querySelectorAll("#novo [data-sub]").forEach(function (e) {
      e.hidden = e.dataset.sub !== ev.target.value;
      e.querySelectorAll("input").forEach(function (c) { c.disabled = e.hidden; });
    });
  }
  var form = ev.target.closest ? ev.target.closest("form.form-campo") : null;
  if (form && (ev.target.name === "lugar" || ev.target.name === "tipo")) {
    ajustarFormCampo(form);
  }
});

carregarDestinos().catch(function (e) {
  document.getElementById("destinos").innerHTML = el("p", {"class": "acao"}, t("Não consegui ler os destinos: {1}", {1: h(e.message)}));
});
