// Servidores de e-mail: cada servidor da pessoa num quadro (o nome, se é o padrão, o SMTP, o teste) e o quadro do servidor
// novo. Lê pela API (recurso=conta: servidores_email) e grava nela (recurso=conta, acao=servidor_salvar, servidor_excluir e
// servidor_testar). O resultado do último teste fica no quadro do servidor até o próximo (TESTE_SERVIDOR)
var recadoServidores = "";
var TESTE_SERVIDOR = null;

aoGravar = function (form, res, dados) {
  TESTE_SERVIDOR = dados.get("acao") === "servidor_testar" ? {id: Number(dados.get("id")), teste: res.teste || null} : null;
  if (!res.ok && dados.get("acao") !== "servidor_testar") { return salvarSemMover(form, res, function () {}); }
  return salvarSemMover(form, res, carregarServidores);
};

// os campos do SMTP de um servidor (no novo, vazios); a senha gravada não volta (vazia: mantém)
function camposServidor(s) {
  return parCampo(t("Nome"), el("input", {"name": "nome", "value": s.nome || "", "required": true, "maxlength": "80", "placeholder": t("Meu Gmail")}))
    + parCampo(t("Padrão"), el("input", {"type": "hidden", "name": "padrao", "value": "0"}) + el("input", {"type": "checkbox", "name": "padrao", "value": "1", "checked": !!s.padrao}), "check",
      ajuda("servidor-padrao", t("O servidor padrão"), t("Os seus e-mails saem pelo padrão: os convites, os pedidos de acesso, o Esqueci a senha e os destinos de e-mail que não escolhem outro. Só um é o padrão; o primeiro que você cadastra já é.")))
    + parCampo(t("Servidor (SMTP)"), el("input", {"name": "host", "value": s.host || "", "required": true, "maxlength": "200", "placeholder": fixo("smtp.gmail.com"), "autocomplete": "off"}))
    + parCampo(t("Porta"), el("input", {"type": "number", "name": "porta", "min": "1", "max": "65535", "value": s.porta || "", "placeholder": fixo("587")}))
    + parCampo(t("Segurança"), el("select", {"name": "seguranca"}, listaFixa("email_seguranca").map(function (x) {
      return el("option", {"value": x.chave, "selected": (s.seguranca || "tls") === x.chave}, h(x.nome));
    }).join("")))
    + parCampo(t("Usuário"), el("input", semPreencher({"name": "usuario", "value": s.usuario || "", "maxlength": "200", "placeholder": t("o e-mail da conta")})))
    + parCampo(t("Senha"), el("input", semPreencher({"type": "password", "name": "senha", "placeholder": s.senha_definida ? t("gravada (vazia: mantém)") : ""})))
    + parCampo(t("Remetente"), el("input", {"type": "email", "name": "remetente", "value": s.remetente || "", "maxlength": "200", "autocomplete": "off", "placeholder": t("vazio: o usuário, se for um e-mail")}));
}

// o resultado de um teste: o SMTP e o e-mail de teste, cada um com o selo, e a conversa com o servidor
function resultadoTeste(r) {
  var partes = [["smtp", t("SMTP")], ["envio", t("E-mail de teste")]].filter(function (p) { return r[p[0]]; });
  return el("h3", {}, t("Resultado do teste"))
    + el("ul", {"class": "teste-email"}, partes.map(function (p) {
      var x = r[p[0]];
      return el("li", {}, el("span", {"class": "estado " + (x.ok ? "estado-uso" : "estado-repouso")}, x.ok ? t("ok") : t("falhou")) + " " + el("strong", {}, p[1]) + (x.erro ? ": " + h(x.erro) : ""));
    }).join(""))
    + (r.registro && r.registro.length > 0 ? el("details", {"class": "registro-cron", "open": true}, el("summary", {}, t("Conversa com os servidores")) + el("pre", {}, h(r.registro.join("\n")))) : "");
}

function quadroServidor(s, d) {
  var teste = TESTE_SERVIDOR && TESTE_SERVIDOR.id === s.id && TESTE_SERVIDOR.teste ? resultadoTeste(TESTE_SERVIDOR.teste) : "";
  return el("section", {"class": "cartao-config", "id": "servidor-" + s.id}, el("h2", {}, h(s.nome) + (s.padrao ? " " + el("span", {"class": "selo"}, t("padrão")) : ""))
    + el("p", {"class": "nota"}, t("Sai por {1}, de {2}.", {1: el("strong", {}, h(s.host + ":" + s.porta)), 2: h(s.remetente)}))
    + el("form", {"data-recurso": "conta", "class": "campos"}, el("input", {"type": "hidden", "name": "acao", "value": "servidor_salvar"}) + el("input", {"type": "hidden", "name": "id", "value": s.id})
      + camposServidor(s) + el("div", {"class": "botoes"}, el("button", {}, t("Salvar"))))
    + el("div", {"class": "botoes"}, formAcao("conta", "servidor_testar", {id: s.id, para: ""}, t("Testar a conexão (sem mandar nada)"), "leve"))
    + el("form", {"data-recurso": "conta", "class": "form-linha"}, el("input", {"type": "hidden", "name": "acao", "value": "servidor_testar"}) + el("input", {"type": "hidden", "name": "id", "value": s.id})
      + el("input", {"type": "email", "name": "para", "required": true, "value": d.usuario.email || "", "placeholder": t("para quem"), "aria-label": t("Para")})
      + el("button", {}, t("Mandar um e-mail de teste")))
    + teste
    + el("div", {"class": "botoes"}, formAcao("conta", "servidor_excluir", {id: s.id}, t("Excluir"), "leve discreto")));
}

function carregarServidores() {
  return api({recurso: "conta"}).then(function (d) {
    var res = abasParaOnde("servidores_email.php");
    if (recadoServidores !== "") {
      res += el("p", {"class": "acao"}, h(recadoServidores));
      recadoServidores = "";
    }
    res += ajudaNota("servidores-email", t("Os seus servidores de e-mail"), t("Os e-mails que você manda saem pelo servidor do sistema. Se preferir, cadastre os seus (o Gmail, o Outlook, o do seu provedor), quantos quiser: o padrão leva os convites, os pedidos de acesso e o Esqueci a senha, e cada destino de e-mail das suas coleções escolhe por qual sai (Destinos, Sai pelo servidor). A senha fica cifrada no banco e não aparece de novo."))
      + (d.servidores_email.length === 0 ? el("p", {"class": d.smtp.sistema_configurado ? "nota" : "alerta-cron"}, d.smtp.sistema_configurado ? t("Nenhum servidor seu: os seus e-mails saem pelo servidor do sistema.")
        : t("Nenhum servidor seu, e o sistema não tem servidor de e-mail: os seus e-mails não saem.")) : "");
    res += d.servidores_email.map(function (s) { return quadroServidor(s, d); }).join("");
    res += el("section", {"class": "cartao-config", "id": "novo"}, el("h2", {}, t("Novo servidor de e-mail"))
      + el("form", {"data-recurso": "conta", "class": "campos"}, el("input", {"type": "hidden", "name": "acao", "value": "servidor_salvar"}) + el("input", {"type": "hidden", "name": "id", "value": "0"})
        + camposServidor({padrao: d.servidores_email.length === 0}) + el("div", {"class": "botoes"}, el("button", {}, t("Criar"))))
      + ajudaNota("gmail", t("Gmail, Outlook e outros"), t("No Gmail: servidor smtp.gmail.com, porta 587, TLS, o seu e-mail como usuário e uma senha de app (Conta do Google › Segurança › Senhas de app; pede a verificação em duas etapas), não a senha normal. No Outlook: smtp-mail.outlook.com, 587, TLS. A senha fica cifrada no banco e não aparece de novo.")));
    document.getElementById("servidores-email").innerHTML = res;
  });
}

carregarServidores().catch(function (e) {
  document.getElementById("servidores-email").innerHTML = el("p", {"class": "acao"}, t("Não consegui ler os servidores de e-mail: {1}", {1: h(e.message)}));
});
