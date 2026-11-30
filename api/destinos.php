<?php
// recurso=destinos: os destinos das mensagens da coleção (webhook, e-mail, Web Push, Telegram), os campos de cada um (o motor de
// envio), o que cada um recebe e a prévia de hoje (o texto e os envios como sairiam).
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
    // os envios como sairiam (um por pessoa e por parte do texto), com os campos trocados e o arquivo: o motor monta
    return array_merge(destino_legivel($d), ["previa" => ["manha" => $manha, "noite" => $noite, "manha_foto" => $foto($manha, $r_m), "noite_foto" => $foto($noite, $r_n),
        "manha_envios" => destino_previa_envios($d, $manha, destino_titulo("manha"), $r_m), "noite_envios" => destino_previa_envios($d, $noite, destino_titulo("noite"), $r_n)]]);
}, destinos())),
    "tipos" => array_map(function ($k) { return ["tipo" => $k, "nome" => t(DESTINO_TIPOS[$k])]; }, array_keys(DESTINO_TIPOS)),
    "avisos" => array_map(function ($k, $t) { return ["tipo" => $k, "nome" => $t[0], "quando" => $t[1]]; }, array_keys(tipos_de_aviso()), array_values(tipos_de_aviso())),
    "ancoras" => $ANCORAS, "fusos" => fusos_lista(), "linguas" => array_map(function ($k) { return ["codigo" => $k, "nome" => LINGUAS[$k]["nome"]]; }, array_keys(LINGUAS)),
    "padrao" => ["modelo" => modelo_tradutor(lingua_valida(cfg("idioma")) ?? "pt-BR")(modelo_ler()["mensagens"]["modelo"])],
    // os e-mails da coleção saem pelo SMTP próprio do dono dela (Minha conta), senão pelo do sistema
    "email" => (function () { $c = email_conta(dono_da_colecao()); return ["configurado" => $c["metodo"] !== null, "metodo" => $c["metodo"], "proprio" => $c["proprio"], "remetente" => $c["metodo"] !== null ? $c["remetente"] : null]; })(),
    "push" => ["configurado" => vapid_configurado(), "chave_publica" => vapid_configurado() ? (string)VAPID_PUBLICA : null],
    // quem vê a coleção (Para quem, em todo destino), com o que cada um tem para as âncoras: o e-mail e os contatos preenchidos
    "usuarios" => array_map(function ($u) {
        $email = sem_escopo(function () use ($u) { return valor("SELECT email FROM usuario WHERE id = ?", [(int)$u["id"]]); });
        return ["id" => (int)$u["id"], "login" => $u["login"], "papel" => $u["papel"], "email" => trim((string)$email) !== "", "contatos" => array_keys(contatos_do_usuario((int)$u["id"]))];
    }, membros_da_colecao()),
    // os servidores de e-mail do dono da coleção (cada destino de e-mail escolhe um; vazio: o padrão), sem a senha
    "servidores_email" => array_map(function ($c) { return ["id" => $c["id"], "nome" => $c["nome"], "padrao" => $c["padrao"], "remetente" => $c["remetente"]]; },
        email_servidores_api(dono_da_colecao())),
    // os contatos das pessoas (o cadastro do master): cada um é uma âncora dos campos
    "contatos" => array_map(function ($c) { return ["identificador" => $c["identificador"], "nome" => $c["nome"]]; }, contatos_tipos()),
    // as âncoras dos campos de um destino (e do endereço e do corpo JSON de um pedido HTTP): as do sistema e as dos contatos
    "ancoras_envio" => array_merge(array_map(function ($k) { return ["ancora" => $k, "descricao" => t(ENVIO_ANCORAS[$k])]; }, array_keys(ENVIO_ANCORAS)),
        array_map(function ($c) { return ["ancora" => "{" . $c["identificador"] . "}", "descricao" => t("o contato {1} da pessoa do envio (Minha conta)", [1 => $c["nome"]])]; }, contatos_tipos()))];
