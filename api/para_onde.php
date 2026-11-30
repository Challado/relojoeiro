<?php
// recurso=para_onde: Avisos › O que vai para onde: cada tipo de mensagem (o relógio do dia, a véspera, os avisos, os
// eventos) nas linhas e cada destino e cada agenda da coleção nas colunas, com o que vai por cada um (a casa; muda pela
// acao=marcar do recurso=destinos ou do recurso=agendas) e a foto de cada destino.
// Parte do api.php: roda dentro dele (o require no lugar deste bloco), com as mesmas variáveis ($recurso, $acao, $d,
// $saida, $codigo...); aberto direto, não faz nada.
if (!defined("RELOJOEIRO_API")) {
    http_response_code(404);
    exit;
}

$colunas = [];
foreach (destinos() as $x) {
    $colunas[] = ["alvo" => "destino", "id" => $x["id"], "nome" => $x["nome"], "tipo" => $x["tipo"], "tipo_nome" => t(DESTINO_TIPOS[$x["tipo"]]), "ativo" => $x["ativo"],
        "foto" => destino_legivel($x)["foto"], "item" => $x];
}
foreach (agendas() as $x) {
    $colunas[] = ["alvo" => "agenda", "id" => $x["id"], "nome" => $x["nome"], "tipo" => $x["tipo"], "tipo_nome" => t(AGENDA_TIPOS[$x["tipo"]]), "ativo" => $x["ativa"],
        "foto" => null, "item" => $x];
}
$saida = ["linhas" => array_map(function ($k, $t) use ($colunas) {
    return ["tipo" => $k, "nome" => $t[0], "quando" => $t[1], "casas" => array_map(function ($c) use ($k) { return alvo_envia($c["item"], $k); }, $colunas)];
}, array_keys(tipos_de_aviso()), array_values(tipos_de_aviso())),
    "colunas" => array_map(function ($c) { unset($c["item"]); return $c; }, $colunas)];
