<?php
// recurso=destinos: os destinos das mensagens da coleção (webhook, e-mail, Web Push, Telegram), o que cada um recebe e a prévia de hoje.
// Parte do api.php: roda dentro dele (o require no lugar deste bloco), com as mesmas variáveis ($recurso, $acao, $d,
// $saida, $codigo...); aberto direto, não faz nada.
if (!defined("RELOJOEIRO_API")) {
    http_response_code(404);
    exit;
}

$hoje = hoje_da_colecao();
garantir_plano($hoje);
$saida = ["destinos" => array_values(array_map(function ($d) use ($hoje) {
    // a prévia: o que sairia hoje de manhã e à noite por ele (vazio: nada) e a foto que iria junto (o relógio; null: nenhuma)
    $r_m = 0;
    $r_n = 0;
    $manha = mensagem_do_destino($d, function () use ($hoje) { return itens_manha($hoje); }, $hoje, $r_m);
    $noite = mensagem_do_destino($d, function () use ($hoje) { return itens_noite($hoje); }, $hoje, $r_n);
    $foto = function ($texto, $r) use ($d) {
        return $texto !== "" ? destino_foto_relogio($d, $r) : null;
    };
    // no webhook, os pedidos como sairiam (um por pessoa, com os campos trocados e o arquivo)
    return array_merge(destino_legivel($d), ["previa" => ["manha" => $manha, "noite" => $noite, "manha_foto" => $foto($manha, $r_m), "noite_foto" => $foto($noite, $r_n),
        "manha_pedidos" => destino_previa_pedidos($d, $manha, destino_titulo("manha"), $r_m), "noite_pedidos" => destino_previa_pedidos($d, $noite, destino_titulo("noite"), $r_n)]]);
}, destinos())),
    "tipos" => array_map(function ($k) { return ["tipo" => $k, "nome" => t(DESTINO_TIPOS[$k])]; }, array_keys(DESTINO_TIPOS)),
    "avisos" => array_map(function ($k, $t) { return ["tipo" => $k, "nome" => $t[0], "quando" => $t[1]]; }, array_keys(tipos_de_aviso()), array_values(tipos_de_aviso())),
    "ancoras" => $ANCORAS, "fusos" => fusos_lista(), "linguas" => array_map(function ($k) { return ["codigo" => $k, "nome" => LINGUAS[$k]["nome"]]; }, array_keys(LINGUAS)),
    "padrao" => ["modelo" => modelo_tradutor(lingua_valida(cfg("idioma")) ?? "pt-BR")(modelo_ler()["mensagens"]["modelo"])],
    // os e-mails da coleção saem pelo SMTP próprio do dono dela (Minha conta), senão pelo do sistema
    "email" => (function () { $c = email_conta(dono_da_colecao()); return ["configurado" => $c["metodo"] !== null, "metodo" => $c["metodo"], "proprio" => $c["proprio"], "remetente" => $c["metodo"] !== null ? $c["remetente"] : null]; })(),
    "push" => ["configurado" => vapid_configurado(), "chave_publica" => vapid_configurado() ? (string)VAPID_PUBLICA : null],
    // quem vê a coleção (o Web Push vai para um deles; o webhook, para os escolhidos em Para quem) e se tem o Telegram em Minha conta
    "usuarios" => array_map(function ($u) {
        $tg = sem_escopo(function () use ($u) { return valor("SELECT telegram FROM usuario WHERE id = ?", [(int)$u["id"]]); });
        return ["id" => (int)$u["id"], "login" => $u["login"], "papel" => $u["papel"], "telegram" => trim((string)$tg) !== ""];
    }, membros_da_colecao()),
    // os servidores de e-mail do dono da coleção (cada destino de e-mail escolhe um; vazio: o padrão), sem a senha
    "servidores_email" => array_map(function ($c) { return ["id" => $c["id"], "nome" => $c["nome"], "padrao" => $c["padrao"], "remetente" => $c["remetente"]]; },
        email_servidores_api(dono_da_colecao())),
    // os tipos de arquivo do webhook: a família, o nome e o valor de fábrica do {arquivo_tipo}
    "tipos_arquivo" => array_map(function ($f) { return ["familia" => $f, "nome" => t(WEBHOOK_FAMILIAS[$f]), "padrao" => WEBHOOK_TIPOS[$f]]; }, array_keys(WEBHOOK_TIPOS)),
    // as âncoras do webhook (nos campos, no corpo JSON e na URL)
    "ancoras_webhook" => array_map(function ($k) { return ["ancora" => $k, "descricao" => t(WEBHOOK_ANCORAS[$k])]; }, array_keys(WEBHOOK_ANCORAS))];
