// Destinos: cada destino da coleção (webhook, e-mail, Web Push, Telegram) num quadro, com a mensagem padrão, o que recebe e a prévia
// de hoje; e o quadro do destino novo. Lê e grava pela API (recurso=destinos).
var recadoDestinos = "";

aoGravar = function (form, res, dados) {
  if (!res.ok) { return salvarSemMover(form, res, function () {}); }
  recadoDestinos = "";
  return salvarSemMover(form, res, carregarDestinos);
};

// o webhook vai para quem (pessoa_id[]: um pedido por pessoa, com o {telegram} dela; nenhuma: o dono da coleção)
function paraQuemWebhook(w, d) {
  return el("div", {"class": "sub-bloco"}, el("h4", {}, t("Para quem"))
    + el("p", {"class": "nota"}, t("Sai um pedido para cada pessoa marcada, com o {telegram} dela (o de Minha conta). Nenhuma marcada: vai para o dono da coleção."))
    + el("input", {"type": "hidden", "name": "pessoa_id[]", "value": ""})
    + el("div", {"class": "rolagem"}, el("table", {"class": "compacta tabela-dados tabela-esquerda"}, el("thead", {}, el("tr", {}, el("th", {}, t("Vai")) + el("th", {}, t("Pessoa")) + el("th", {}, t("Telegram"))))
      + el("tbody", {}, d.usuarios.map(function (u) {
        return el("tr", {}, el("td", {"class": "centro"}, el("input", {"type": "checkbox", "name": "pessoa_id[]", "value": u.id, "checked": w.pessoas.indexOf(u.id) >= 0, "aria-label": u.login}))
          + el("td", {}, h(u.login) + (u.papel === "dono" ? " " + el("span", {"class": "nota"}, t("(dono)")) : ""))
          + el("td", {"class": u.telegram ? "" : "nota"}, u.telegram ? t("cadastrado") : t("sem o Telegram em Minha conta")));
      }).join("")))));
}

// os tipos de arquivo: cada família (imagem, documento, vídeo, áudio) vai ou não, e o que o {arquivo_tipo} vira com ela
function tiposArquivoWebhook(w, d) {
  return el("div", {"class": "sub-bloco"}, el("h4", {}, t("Tipos de arquivo"))
    + el("p", {"class": "nota"}, t("Para cada tipo de arquivo: se ele vai e o que o {arquivo_tipo} vira (o que a sua ponte espera, como foto ou documento). Hoje vai só a foto do relógio, uma imagem; os outros ficam prontos para os próximos arquivos."))
    + el("div", {"class": "rolagem"}, el("table", {"class": "compacta tabela-dados tabela-esquerda"}, el("thead", {}, el("tr", {}, el("th", {}, t("Tipo")) + el("th", {}, t("Envia")) + el("th", {"class": "sem-caixa-alta"}, fixo("{arquivo_tipo}"))))
      + el("tbody", {}, w.tipos.map(function (x) {
        var nome = (d.tipos_arquivo.filter(function (f) { return f.familia === x.familia; })[0] || {nome: x.familia}).nome;
        return el("tr", {}, el("td", {}, h(nome))
          + el("td", {"class": "centro"}, el("input", {"type": "hidden", "name": "tipo_envia[" + x.familia + "]", "value": "0"})
            + el("input", {"type": "checkbox", "name": "tipo_envia[" + x.familia + "]", "value": "1", "checked": x.envia, "aria-label": t("Envia {1}", {1: nome})}))
          + el("td", {}, el("input", {"name": "tipo_valor[" + x.familia + "]", "value": x.valor, "maxlength": "80", "aria-label": t("{arquivo_tipo} de {1}", {1: nome})})));
      }).join("")))));
}

// a prévia do pedido (a API monta): para cada pessoa, o método, o endereço, os campos já trocados e o arquivo
function previaPedidos(pedidos) {
  if (!pedidos || pedidos.length === 0) {
    return "";
  }
  return pedidos.map(function (p) {
    var cabeca = el("p", {"class": "nota"}, (p.pessoa ? el("strong", {}, h(p.pessoa)) + " · " : "") + (p.metodo ? h(p.metodo) + " " + el("code", {}, h(p.url)) : ""));
    if (p.erro) {
      return el("div", {"class": "previa-pedido"}, cabeca + el("p", {"class": "alerta-cron"}, h(p.erro)));
    }
    return el("div", {"class": "previa-pedido"}, cabeca + el("div", {"class": "rolagem"}, el("table", {"class": "compacta tabela-dados tabela-esquerda"},
      el("thead", {}, el("tr", {}, el("th", {}, t("Campo")) + el("th", {}, t("Valor do campo"))))
      + el("tbody", {}, p.campos.map(function (c) { return el("tr", {}, el("td", {}, el("code", {}, h(c.nome))) + el("td", {}, el("pre", {}, h(c.valor)))); }).join("")
        + (p.arquivo ? el("tr", {}, el("td", {}, el("code", {}, h(p.arquivo.campo))) + el("td", {}, t("arquivo {1} ({2}, {3} KB)", {1: h(p.arquivo.nome), 2: h(p.arquivo.tipo), 3: num(p.arquivo.tamanho / 1024, 0)}))) : ""))))
      + (p.cabecalhos.length > 0 ? el("p", {"class": "nota"}, t("Cabeçalhos: {1} (o valor não aparece).", {1: h(p.cabecalhos.join(", "))})) : ""));
  }).join("");
}

function camposWebhook(w, id) {
  var linhaCampo = function (n, v, q) {
    return el("tr", {}, el("td", {}, el("input", {"name": "campo_nome[]", "value": n, "placeholder": t("nome"), "aria-label": t("Nome do campo")}))
      + el("td", {}, el("input", {"name": "campo_valor[]", "value": v, "placeholder": fixo("{mensagem}"), "aria-label": t("Valor do campo")}))
      + el("td", {}, el("select", {"name": "campo_quando[]", "aria-label": t("Quando o campo vai")}, opcoesDaLista("destino_campo_quando", q || "sempre"))));
  };
  var linhaCab = function (c) {
    return el("tr", {}, el("td", {}, el("input", {"name": "cabecalho_nome[]", "value": c ? c.nome : "", "placeholder": fixo("Authorization"), "aria-label": t("Nome do cabeçalho")}))
      + el("td", {}, el("input", {"type": "password", "name": "cabecalho_valor[]", "value": "", "autocomplete": "off", "aria-label": t("Valor do cabeçalho"),
        "placeholder": c && c.preenchido ? t("(guardado; vazio mantém)") : fixo("Bearer ...")})));
  };
  return parCampo(t("Método"), el("select", {"name": "metodo"}, opcoesDaLista("destino_metodo", w.metodo)))
    + parCampo(t("Endereço"), el("input", {"type": "url", "name": "url", "value": w.url, "required": true, "placeholder": fixo("https://api.telegram.org/bot.../sendMessage")}), "largo")
    + parCampo(t("A mensagem vai"), el("select", {"name": "formato"}, opcoesDaLista("destino_formato", w.formato)))
    + el("div", {"class": "sub-bloco"}, el("h4", {}, t("Campos")) + el("p", {"class": "nota"}, t("Cada valor (e o endereço) pode usar {titulo}, {mensagem} (a mensagem já montada pelo modelo), {imagem} (o link da foto do relógio, com a foto ligada; senão, vazio), {telegram} (o da pessoa, em Para quem) e {arquivo_tipo} (o tipo do arquivo que vai junto, da tabela Tipos de arquivo).")) + el("table", {"class": "compacta"}, el("tbody", {},
      w.campos.map(function (c) { return linhaCampo(c.nome, c.valor, c.quando); }).join("") + linhaCampo("", "") + linhaCampo("", ""))))
    // o arquivo (formato multipart): a foto do relógio vai nesse campo, com a imagem_webhook ligada (Ajustes dos avisos)
    + el("div", {"class": "sub-bloco"}, el("h4", {}, t("Arquivo (formato multipart)"))
      + el("p", {"class": "nota"}, t("Com a foto ligada nos Ajustes dos avisos, a foto do relógio vai como arquivo neste campo (vazio: nenhum arquivo). Maior que o tamanho máximo, a mensagem vai sem ela. Em cada campo acima, escolha quando ele vai: sempre, só com o arquivo (o tipo do anexo, a legenda) ou só sem ele (o texto de sempre)."))
      + el("div", {"class": "campos"}, parCampo(t("Campo do arquivo"), el("input", {"name": "arquivo_campo", "value": w.arquivo_campo || "", "maxlength": "80", "placeholder": fixo("anexo")}))
        + parCampo(t("Tamanho máximo do arquivo (KB; 0: sem limite)"), el("input", {"type": "number", "name": "arquivo_max_kb", "min": "0", "max": "102400", "value": String(w.arquivo_max_kb || 0)}))))
    + el("div", {"class": "sub-bloco"}, el("label", {"for": "cj-" + id}, el("h4", {}, t("Corpo JSON (opcional, só no formato JSON)")))
      + el("textarea", {"id": "cj-" + id, "name": "corpo_json", "rows": "3"}, h(w.corpo_json || ""))
      // o exemplo em código (um JSON não é texto da tela: não se traduz)
      + el("p", {"class": "nota"}, t("Vazio: os campos acima viram o objeto JSON. Os marcadores {titulo}, {mensagem}, {imagem}, {telegram} e {arquivo_tipo} vão dentro das aspas.")
        + " " + el("code", {}, h(fixo("{\"chat_id\": \"123\", \"text\": \"{mensagem}\"}")))))
    + el("div", {"class": "sub-bloco"}, el("h4", {}, t("Cabeçalhos")) + el("p", {"class": "nota"}, t("Guardados cifrados (podem ter um token); nunca voltam para a tela.")) + el("table", {"class": "compacta"}, el("tbody", {},
      w.cabecalhos.map(linhaCab).join("") + linhaCab(null))));
}

function quadroDestino(x, d) {
  var id = x.id;
  var tipoCampos = "";
  if (x.tipo === "webhook") {
    tipoCampos = camposWebhook(x.webhook, id) + paraQuemWebhook(x.webhook, d) + tiposArquivoWebhook(x.webhook, d);
  } else if (x.tipo === "email") {
    tipoCampos = parCampo(t("Para (um ou mais, separados por vírgula)"), el("input", {"name": "para", "value": x.email.para, "required": true}), "largo")
      + parCampo(t("Sai pelo servidor"), el("select", {"name": "servidor_id"}, el("option", {"value": "", "selected": x.email.servidor_id === null}, t("O padrão do dono da coleção"))
        + d.servidores_email.map(function (sv) {
          return el("option", {"value": sv.id, "selected": x.email.servidor_id === sv.id}, h(sv.nome) + " (" + h(sv.remetente) + ")" + (sv.padrao ? " · " + t("padrão") : ""));
        }).join("")))
      + (d.email.configurado ? el("p", {"class": "nota"}, d.email.proprio ? t("Os e-mails desta coleção saem pelo servidor de e-mail próprio do dono dela (Minha conta), de {1}.", {1: h(d.email.remetente)})
        : t("Os e-mails desta coleção saem pelo servidor do sistema, de {1}. O dono dela pode usar o servidor dele (o Gmail, o Outlook) em Minha conta.", {1: h(d.email.remetente)}))
        : el("p", {"class": "alerta-cron"}, t("O envio de e-mail não está configurado no servidor (EMAIL_METODO no config.php) nem o dono desta coleção tem um servidor próprio (Minha conta): nada sai por aqui até lá.")));
  } else if (x.tipo === "telegram") {
    tipoCampos = parCampo(t("Chat (o número ou o @canal)"), el("input", {"name": "chat_id", "value": x.telegram.chat_id, "required": true, "maxlength": "64", "placeholder": fixo("123456789")}))
      + parCampo(t("Token do bot"), el("input", {"type": "password", "name": "token", "value": "", "autocomplete": "off",
        "placeholder": x.telegram.token_preenchido ? t("(guardado; vazio mantém)") : fixo("123456789:AAH...")}), "largo")
      + el("p", {"class": "nota"}, t("O token é o que o @BotFather dá ao criar o bot; fica guardado cifrado e nunca volta para a tela. O chat: o número da conversa com o bot, do grupo (começa com -100) ou o @ do canal (com o bot como administrador)."));
  } else {
    tipoCampos = parCampo(t("Para os aparelhos de"), el("select", {"name": "usuario_id"}, d.usuarios.map(function (u) {
      return el("option", {"value": u.id, "selected": x.webpush.usuario_id === u.id}, h(u.login));
    }).join("")))
      + el("p", {"class": "nota"}, t("{1} aparelho(s) inscrito(s). Para inscrever este navegador, entre como esse usuário e ligue as notificações em {2}.", {1: x.webpush.aparelhos, 2: el("a", {"href": "conta.php#push"}, t("Minha conta"))}))
      + (d.push.configurado ? "" : el("p", {"class": "alerta-cron"}, t("O Web Push não está configurado no servidor (VAPID_PUBLICA e VAPID_PRIVADA no config.php).")));
  }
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
      + tipoCampos)
    + el("div", {"class": "campo-modelo"}, el("div", {"class": "rotulo-modelo"}, el("label", {"for": idm}, el("h3", {}, t("Mensagem padrão"))) + listaAncoras(d.ancoras, idm, t("Inserir âncora na mensagem padrão")))
      + el("textarea", {"id": idm, "name": "modelo", "rows": "4", "required": true}, h(x.modelo))
      + ajudaNota("texto", t("O texto da mensagem"), t("Cada item vira uma mensagem com este texto (ou com o personalizado dele, abaixo); os do mesmo horário vão juntos, separados por uma linha em branco.")))
    + el("h3", {}, t("O que recebe")) + tabelaRecebe("d" + id, x.recebe, d.ancoras, true)
    + el("div", {"class": "botoes"}, el("button", {}, t("Salvar"))));
  var acoes = el("div", {"class": "botoes"}, ["texto", "manha", "noite"].map(function (q) {
    return el("form", {"data-recurso": "destinos", "class": "inline"}, el("input", {"type": "hidden", "name": "acao", "value": "testar"}) + el("input", {"type": "hidden", "name": "id", "value": id})
      + el("input", {"type": "hidden", "name": "qual", "value": q}) + el("button", {"class": "leve"}, {"texto": t("Mandar um teste"), "manha": t("Mandar a da manhã agora"), "noite": t("Mandar a da noite agora")}[q]));
  }).join(" ") + " " + el("form", {"data-recurso": "destinos", "class": "inline"},
    el("input", {"type": "hidden", "name": "acao", "value": "excluir"}) + el("input", {"type": "hidden", "name": "id", "value": id}) + el("button", {"class": "leve discreto"}, t("Excluir"))));
  // a foto que vai junto (a opção do tipo do destino, nos Ajustes dos avisos): a API diz de qual relógio
  var comFoto = function (f) { return f ? el("p", {"class": "nota"}, t("Com a foto de {1}.", {1: h(f.relogio)})) : ""; };
  // no webhook, a prévia do pedido: o que a ponte recebe (os campos trocados, o arquivo), pessoa a pessoa
  var pedidos = function (lista) { return lista && lista.length > 0 ? el("details", {}, el("summary", {}, t("Prévia do pedido")) + previaPedidos(lista)) : ""; };
  var previa = el("div", {"class": "config-grade"}, el("div", {"class": "previa-msg"}, el("h4", {}, t("De manhã, hoje")) + el("pre", {}, x.previa.manha !== "" ? h(x.previa.manha) : t("(nada a enviar)")) + comFoto(x.previa.manha_foto) + pedidos(x.previa.manha_pedidos))
    + el("div", {"class": "previa-msg"}, el("h4", {}, t("À noite, hoje")) + el("pre", {}, x.previa.noite !== "" ? h(x.previa.noite) : t("(nada a enviar)")) + comFoto(x.previa.noite_foto) + pedidos(x.previa.noite_pedidos)));
  var notaFoto = el("p", {"class": "nota"}, (x.foto.ligada ? t("A foto do relógio vai junto com as mensagens deste destino.") : t("A foto do relógio não vai com as mensagens deste destino."))
    + " " + (x.foto.escolha === null ? t("Segue a opção do serviço:") + " " + el("a", {"href": "avisos.php#ajustes-avisos"}, t("Mudar nos Ajustes dos avisos")) : t("Escolhido neste destino (Foto do relógio, acima).")));
  return el("section", {"class": "cartao-config" + (x.ativo ? "" : " inativo"), "id": "destino-" + id}, el("h2", {}, h(x.nome) + " " + el("span", {"class": "nota"}, h(x.tipo_nome)))
    + form + el("h3", {}, t("Como sai hoje")) + notaFoto + previa + acoes);
}

function carregarDestinos() {
  return api({recurso: "destinos"}).then(function (d) {
    var res = abasParaOnde("destinos.php");
    if (recadoDestinos !== "") {
      res += el("p", {"class": "acao"}, h(recadoDestinos));
      recadoDestinos = "";
    }
    res += ajudaNota("o-que-vai", t("O que vai para os destinos"), t("As mensagens da manhã (o relógio do dia e os avisos) e da noite (preparar o de amanhã), os avisos na hora e os eventos saem por cada destino ligado, com o que ele recebe. As âncoras entre chaves, como {relogio}, viram os valores na hora de enviar."));
    res += d.destinos.map(function (x) { return quadroDestino(x, d); }).join("");
    if (d.destinos.length === 0) {
      res += el("p", {"class": "alerta-cron"}, t("Nenhum destino ainda: as mensagens não saem para lugar nenhum."));
    }
    // o destino novo: o tipo e o essencial; depois de criado, o quadro dele tem o resto
    res += el("section", {"class": "cartao-config", "id": "novo"}, el("h2", {}, t("Novo destino"))
      + el("form", {"data-recurso": "destinos", "class": "form-grade"}, el("input", {"type": "hidden", "name": "acao", "value": "salvar"}) + el("input", {"type": "hidden", "name": "id", "value": "0"})
        + el("label", {}, t("Tipo {1}", {1: el("select", {"name": "tipo", "id": "novo-tipo"}, d.tipos.map(function (x) { return el("option", {"value": x.tipo}, h(x.nome)); }).join(""))}))
        + el("label", {}, t("Nome {1}", {1: el("input", {"name": "nome", "required": true, "maxlength": "80", "placeholder": fixo("Telegram")})}))
        + el("label", {"data-sub": "webhook"}, t("Endereço do webhook {1}", {1: el("input", {"type": "url", "name": "url", "placeholder": fixo("https://...")})}))
        + el("label", {"data-sub": "email", "hidden": true}, t("Para {1}", {1: el("input", {"name": "para", "placeholder": t("voce@exemplo.com")})}))
        + el("label", {"data-sub": "telegram", "hidden": true}, t("Chat {1}", {1: el("input", {"name": "chat_id", "maxlength": "64", "placeholder": fixo("123456789")})}))
        + el("label", {"data-sub": "telegram", "hidden": true}, t("Token do bot {1}", {1: el("input", {"type": "password", "name": "token", "autocomplete": "off", "placeholder": fixo("123456789:AAH...")})}))
        + el("div", {"class": "botoes"}, el("button", {}, t("Criar")))));
    document.getElementById("destinos").innerHTML = res;
  });
}

document.addEventListener("change", function (ev) {
  if (ev.target.id === "novo-tipo") {
    document.querySelectorAll("#novo [data-sub]").forEach(function (e) { e.hidden = e.dataset.sub !== ev.target.value; });
  }
});

carregarDestinos().catch(function (e) {
  document.getElementById("destinos").innerHTML = el("p", {"class": "acao"}, t("Não consegui ler os destinos: {1}", {1: h(e.message)}));
});
