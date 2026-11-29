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
    return array_merge(destino_legivel($d), ["previa" => ["manha" => $manha, "noite" => $noite, "manha_foto" => $foto($manha, $r_m), "noite_foto" => $foto($noite, $r_n)]]);
}, destinos())),
    "tipos" => array_map(function ($k) { return ["tipo" => $k, "nome" => t(DESTINO_TIPOS[$k])]; }, array_keys(DESTINO_TIPOS)),
    "avisos" => array_map(function ($k, $t) { return ["tipo" => $k, "nome" => $t[0], "quando" => $t[1]]; }, array_keys(tipos_de_aviso()), array_values(tipos_de_aviso())),
    "ancoras" => $ANCORAS, "fusos" => fusos_lista(), "linguas" => array_map(function ($k) { return ["codigo" => $k, "nome" => LINGUAS[$k]["nome"]]; }, array_keys(LINGUAS)),
    "padrao" => ["modelo" => modelo_tradutor(lingua_valida(cfg("idioma")) ?? "pt-BR")(modelo_ler()["mensagens"]["modelo"])],
    // os e-mails da coleção saem pelo SMTP próprio do dono dela (Minha conta), senão pelo do sistema
    "email" => (function () { $c = email_conta(dono_da_colecao()); return ["configurado" => $c["metodo"] !== null, "metodo" => $c["metodo"], "proprio" => $c["proprio"], "remetente" => $c["metodo"] !== null ? $c["remetente"] : null]; })(),
    "push" => ["configurado" => vapid_configurado(), "chave_publica" => vapid_configurado() ? (string)VAPID_PUBLICA : null],
    "usuarios" => array_map(function ($u) { return ["id" => (int)$u["id"], "login" => $u["login"]]; }, membros_da_colecao())];
