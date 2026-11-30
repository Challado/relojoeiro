<?php
// O motor de envio (v73). Um destino é: como sai (o transporte: um pedido HTTP, um e-mail por SMTP, o Web Push) e os campos
// dele (destino_campo), que são cadastro. O motor monta os envios de uma mensagem a partir dos campos, e o transporte só os
// leva: nada do que vai dentro de um envio está no código. Parte do lib.php (o lib.php inclui este arquivo).
//   - Para quem: um envio para cada pessoa do destino (sem nenhuma, um só, com as âncoras do dono da coleção).
//   - Âncoras: {titulo}, {mensagem}, {imagem} (o link da foto), {arquivo_tipo} e {arquivo_nome} (do arquivo que vai junto),
//     as da pessoa ({login}, {email} e os contatos cadastrados: {telegram}...) e as variáveis do destino (um campo com o
//     lugar "variavel" não é enviado: vira a âncora {nome} dos campos seguintes e do endereço).
//   - Quando: cada campo vai sempre, só no envio que leva arquivo, ou só no que não leva.
//   - Limite: 0 é sem limite. No texto, o máximo de caracteres: o que passa é cortado ("cortar") ou continua em outro envio,
//     sem o arquivo ("continuar": a {mensagem} é partida entre um bloco e outro). No arquivo, o máximo em KB: maior, o envio
//     vai sem ele.
//   - Segredo: o valor fica cifrado, nunca volta para a tela e sai mascarado da prévia e dos erros.
if (!function_exists("cfg")) {
    http_response_code(404);
    exit;
}

// como sai cada tipo de destino
const ENVIO_TRANSPORTE = ["webhook" => "http", "telegram" => "http", "email" => "email", "webpush" => "webpush"];
// onde um campo pode ir, em cada transporte (o nome sai traduzido no uso)
const ENVIO_LUGARES = [
    "http" => ["corpo" => "corpo do pedido", "endereco" => "endereço (query)", "cabecalho" => "cabeçalho", "variavel" => "variável (não é enviada)"],
    "email" => ["para" => "Para", "cc" => "CC", "cco" => "CCO", "responder" => "Responder a", "assunto" => "Assunto", "corpo" => "Corpo", "anexo" => "Anexo",
        "variavel" => "variável (não é enviada)"],
    "webpush" => ["titulo" => "Título", "texto" => "Texto", "imagem" => "Imagem", "link" => "Link", "variavel" => "variável (não é enviada)"],
];
const ENVIO_TIPOS = ["texto" => "Texto", "numero" => "Número", "sim_nao" => "Sim ou não", "json" => "JSON pronto", "arquivo" => "Arquivo", "segredo" => "Segredo (cifrado)"];
// os arquivos que um campo do tipo arquivo pode levar (o valor do campo)
const ENVIO_ARQUIVOS = ["foto" => "Foto do relógio"];
const ENVIO_EXCEDENTE = ["cortar" => "é cortado", "continuar" => "continua em outro envio"];
// as âncoras do sistema (os contatos e as variáveis do destino somam-se a elas) e o que cada uma vira
const ENVIO_ANCORAS = [
    "{titulo}" => "o título da mensagem",
    "{mensagem}" => "o texto da mensagem",
    "{imagem}" => "o link da foto do relógio (com a foto ligada)",
    "{arquivo_tipo}" => "o tipo do arquivo que vai junto (o valor da regra do arquivo); sem arquivo, vazio",
    "{arquivo_nome}" => "o nome do arquivo que vai junto; sem arquivo, vazio",
    "{login}" => "o login da pessoa do envio",
    "{email}" => "o e-mail da pessoa do envio",
];
// (os nomes saem traduzidos no uso; aqui, a marca para a conferência dos dicionários)
tk("corpo do pedido");
tk("endereço (query)");
tk("cabeçalho");
tk("variável (não é enviada)");
tk("Para");
tk("CC");
tk("CCO");
tk("Responder a");
tk("Assunto");
tk("Corpo");
tk("Anexo");
tk("Título");
tk("Texto");
tk("Imagem");
tk("Link");
tk("Número");
tk("Sim ou não");
tk("JSON pronto");
tk("Arquivo");
tk("Segredo (cifrado)");
tk("Foto do relógio");
tk("é cortado");
tk("continua em outro envio");
tk("o título da mensagem");
tk("o texto da mensagem");
tk("o link da foto do relógio (com a foto ligada)");
tk("o tipo do arquivo que vai junto (o valor da regra do arquivo); sem arquivo, vazio");
tk("o nome do arquivo que vai junto; sem arquivo, vazio");
tk("o login da pessoa do envio");
tk("o e-mail da pessoa do envio");

// O transporte de um destino: http, email ou webpush
function envio_transporte($dest)
{
    return ENVIO_TRANSPORTE[$dest["tipo"]] ?? "http";
}

// Os tipos que um campo pode ter num lugar: depende do transporte e, no corpo de um pedido HTTP, do formato
function envio_tipos_do_lugar($transporte, $lugar, $formato = "")
{
    if ($lugar === "variavel" || $lugar === "endereco" || $lugar === "cabecalho") {
        return ["texto", "segredo"];
    }
    if ($transporte === "http") {
        return $formato === "json" ? ["texto", "numero", "sim_nao", "json", "segredo"] : ($formato === "multipart" ? ["texto", "arquivo", "segredo"] : ["texto", "segredo"]);
    }
    return $lugar === "anexo" ? ["arquivo"] : ["texto"];
}

// O que a tela precisa para montar o formulário de um campo de um destino: os lugares (cada um com os tipos que aceita), os
// tipos, os arquivos, o quando e o que fazer com o que passa do limite, tudo com o nome no idioma
function envio_opcoes($dest)
{
    $transporte = envio_transporte($dest);
    $formato = (string)($dest["webhook"]["formato"] ?? "");
    $lista = function ($l) { return array_map(function ($k, $n) { return ["chave" => $k, "nome" => t($n)]; }, array_keys($l), array_values($l)); };
    return ["lugares" => array_map(function ($k, $n) use ($transporte, $formato) {
        return ["chave" => $k, "nome" => t($n), "tipos" => envio_tipos_do_lugar($transporte, $k, $formato)];
    }, array_keys(ENVIO_LUGARES[$transporte]), array_values(ENVIO_LUGARES[$transporte])),
        "tipos" => $lista(ENVIO_TIPOS), "arquivos" => $lista(ENVIO_ARQUIVOS)];
}

// Os campos de um destino, em ordem
function destino_campos_ler($id)
{
    return array_map(function ($c) {
        return ["id" => (int)$c["id"], "ordem" => (int)$c["ordem"], "nome" => (string)$c["nome"], "lugar" => rtrim((string)$c["lugar"]), "tipo" => rtrim((string)$c["tipo"]),
            // o segredo fica cifrado na própria coluna valor (uma coluna de texto só: duas não cabem num registro do Firebird)
            "valor" => rtrim((string)$c["tipo"]) === "segredo" ? "" : (string)($c["valor"] ?? ""), // (um banco que aplicou a v73 no primeiro dia tem ainda a coluna valor_cifrado: vale ela enquanto a valor estiver vazia)
            "valor_cifrado" => rtrim((string)$c["tipo"]) === "segredo" ? ((string)($c["valor"] ?? "") !== "" ? $c["valor"] : ($c["valor_cifrado"] ?? null)) : null, "quando" => rtrim((string)$c["quando"]), "limite" => (int)$c["limite"],
            "excedente" => rtrim((string)$c["excedente"])];
    }, linhas("SELECT * FROM destino_campo WHERE destino_id = ? ORDER BY ordem, id", [(int)$id]));
}

// As regras do arquivo de um destino, da mais específica para a mais geral (um tipo exato, como application/pdf; uma
// família, como image/*; qualquer um, *): vale a primeira que casa
function destino_regras_ler($id)
{
    $regras = array_map(function ($r) {
        return ["id" => (int)$r["id"], "ordem" => (int)$r["ordem"], "padrao" => (string)$r["padrao"], "envia" => (int)$r["envia"] === 1, "valor" => (string)($r["valor"] ?? "")];
    }, linhas("SELECT * FROM destino_arquivo_regra WHERE destino_id = ? ORDER BY ordem, id", [(int)$id]));
    $geral = function ($p) { return $p === "*" || $p === "*/*" ? 2 : (substr($p, -2) === "/*" ? 1 : 0); };
    usort($regras, function ($a, $b) use ($geral) { return [$geral($a["padrao"]), $a["ordem"], $a["id"]] <=> [$geral($b["padrao"]), $b["ordem"], $b["id"]]; });
    return $regras;
}

// A regra que vale para um arquivo (a primeira em que o tipo dele casa com o padrão: image/*, application/pdf, *); null: nenhuma
function envio_regra_do_arquivo($regras, $mime)
{
    $mime = strtolower(trim((string)$mime));
    foreach ($regras as $r) {
        $p = strtolower(trim((string)$r["padrao"]));
        if ($p === "*" || $p === "*/*" || $p === $mime || (substr($p, -2) === "/*" && strpos($mime, substr($p, 0, -1)) === 0)) {
            return $r;
        }
    }
    return null;
}

// Os tipos de contato cadastrados (o master cadastra: Telegram, WhatsApp...): [{id, identificador, nome}], em ordem
function contatos_tipos($recarregar = false)
{
    static $cache = null;
    if ($cache === null || $recarregar) {
        $cache = !banco_tem_tabela("contato_tipo") ? [] : array_map(function ($c) {
            return ["id" => (int)$c["id"], "identificador" => (string)$c["identificador"], "nome" => (string)$c["nome"], "ordem" => (int)$c["ordem"]];
        }, sem_escopo(function () { return linhas("SELECT * FROM contato_tipo ORDER BY ordem, nome, id"); }));
    }
    return $cache;
}

// Os contatos de uma pessoa: [identificador => valor] (só os preenchidos)
function contatos_do_usuario($uid)
{
    $res = [];
    foreach (sem_escopo(function () use ($uid) {
        return linhas("SELECT t.identificador, c.valor FROM usuario_contato c JOIN contato_tipo t ON t.id = c.contato_tipo_id WHERE c.usuario_id = ?", [(int)$uid]);
    }) as $c) {
        $res[(string)$c["identificador"]] = (string)$c["valor"];
    }
    return $res;
}

// As pessoas de um destino (Para quem; sem nenhuma, o dono da coleção), cada uma com as âncoras dela: [{id, login, ancoras}]
function envio_pessoas($dest)
{
    $ids = $dest["pessoas"] ?? [];
    if (count($ids) === 0) {
        $ids = [dono_da_colecao()];
    }
    $res = [];
    foreach ($ids as $id) {
        $u = sem_escopo(function () use ($id) { return linha("SELECT id, login, email FROM usuario WHERE id = ?", [(int)$id]); });
        if (!$u) {
            continue;
        }
        $ancoras = ["{login}" => (string)$u["login"], "{email}" => trim((string)($u["email"] ?? ""))];
        $meus = contatos_do_usuario((int)$u["id"]);
        foreach (contatos_tipos() as $c) {
            $ancoras["{" . $c["identificador"] . "}"] = trim((string)($meus[$c["identificador"]] ?? ""));
        }
        $res[] = ["id" => (int)$u["id"], "login" => (string)$u["login"], "ancoras" => $ancoras];
    }
    return $res;
}

// Os arquivos que um envio leva: para cada campo do tipo arquivo (no pedido HTTP, só no formato multipart), o arquivo que ele
// pede (foto: a foto do relógio da mensagem), se a regra do tipo dele deixa e se cabe no limite do campo (KB; 0: sem limite).
// [{campo, arquivo (destino_foto), regra}]
function envio_arquivos($dest, $foto)
{
    $transporte = envio_transporte($dest);
    if ($transporte === "webpush" || ($transporte === "http" && ($dest["webhook"]["formato"] ?? "") !== "multipart")) {
        return [];
    }
    $res = [];
    foreach ($dest["campos"] as $c) {
        if ($c["tipo"] !== "arquivo" || $c["lugar"] !== ($transporte === "email" ? "anexo" : "corpo")) {
            continue;
        }
        $arquivo = trim($c["valor"]) === "foto" || trim($c["valor"]) === "" ? $foto : null;
        if ($arquivo === null) {
            continue;
        }
        $regra = envio_regra_do_arquivo($dest["regras"] ?? [], $arquivo["tipo"]);
        if (($regra !== null && !$regra["envia"]) || ($c["limite"] > 0 && strlen((string)$arquivo["dados"]) > $c["limite"] * 1024)) {
            continue;
        }
        $res[] = ["campo" => $c, "arquivo" => $arquivo, "regra" => $regra];
    }
    return $res;
}

// Um pedaço do texto que cabe em $cabe caracteres, entre um bloco e outro (senão entre uma linha e outra, uma palavra e
// outra, ou no meio): [o pedaço, o resto]
function envio_pedaco($texto, $cabe)
{
    if ($cabe <= 0 || mb_strlen($texto, "UTF-8") <= $cabe) {
        return [$texto, ""];
    }
    $pedaco = "";
    foreach (explode("\n\n", $texto) as $bloco) {
        $novo = $pedaco === "" ? $bloco : $pedaco . "\n\n" . $bloco;
        if (mb_strlen($novo, "UTF-8") > $cabe) {
            break;
        }
        $pedaco = $novo;
    }
    if ($pedaco === "") {
        // o primeiro bloco sozinho já não cabe: corta na última quebra de linha ou no último espaço que couber
        $pedaco = mb_substr($texto, 0, $cabe, "UTF-8");
        foreach (["\n", " "] as $sep) {
            $i = mb_strrpos($pedaco, $sep, 0, "UTF-8");
            if ($i !== false && $i > $cabe / 2) {
                $pedaco = mb_substr($pedaco, 0, $i, "UTF-8");
                break;
            }
        }
    }
    return [$pedaco, ltrim(mb_substr($texto, mb_strlen($pedaco, "UTF-8"), null, "UTF-8"))];
}

// O valor de um campo, com as âncoras trocadas e dentro do limite dele (o que passa é cortado)
function envio_valor($campo, $ancoras)
{
    $v = trim(strtr($campo["tipo"] === "segredo" ? (string)segredo_abrir($campo["valor_cifrado"] ?? "") : (string)$campo["valor"], $ancoras));
    return $campo["limite"] > 0 && mb_strlen($v, "UTF-8") > $campo["limite"] ? mb_substr($v, 0, $campo["limite"], "UTF-8") : $v;
}

// Os envios de uma mensagem por um destino (a prévia da página e o envio usam os mesmos): para cada pessoa e cada parte do
// texto. Cada envio: {pessoa (o login), pessoa_id, campos [{nome, lugar, tipo, valor}] (os que vão neste envio, já com as
// âncoras e o limite), arquivos [{nome (o do campo), lugar, arquivo}], ancoras (para o endereço e o corpo JSON próprio),
// segredos (os valores que não podem aparecer), erro (null: o envio sai)}
function envio_montar($dest, $texto, $titulo, $foto = null)
{
    $campos = $dest["campos"] ?? [];
    $envios = [];
    // o que o destino usa em qualquer campo, no endereço e no corpo JSON próprio (para saber se falta um contato da pessoa)
    $tudo = (string)($dest["webhook"]["url"] ?? "") . "\n" . (string)($dest["webhook"]["corpo_json"] ?? "");
    foreach ($campos as $c) {
        $tudo .= "\n" . $c["valor"];
    }
    // um segredo sem valor (o token que ainda não foi posto): nada sai até alguém preencher o campo
    $sem_valor = array_values(array_filter($campos, function ($c) { return $c["tipo"] === "segredo" && (string)segredo_abrir($c["valor_cifrado"] ?? "") === ""; }));
    if (count($sem_valor) > 0) {
        return [["pessoa" => "", "pessoa_id" => 0, "campos" => [], "arquivos" => [], "ancoras" => [], "segredos" => [],
            "erro" => t("falta preencher o campo {1} (um segredo do destino, em Campos)", [1 => implode(", ", array_unique(array_column($sem_valor, "nome")))])]];
    }
    foreach (envio_pessoas($dest) as $pessoa) {
        $falta = array_values(array_filter(array_keys($pessoa["ancoras"]), function ($a) use ($pessoa, $tudo) { return $pessoa["ancoras"][$a] === "" && strpos($tudo, $a) !== false; }));
        if (count($falta) > 0) {
            $envios[] = ["pessoa" => $pessoa["login"], "pessoa_id" => $pessoa["id"], "campos" => [], "arquivos" => [], "ancoras" => [], "segredos" => [],
                "erro" => t("{1} não tem {2} em Minha conta", [1 => $pessoa["login"], 2 => implode(", ", array_map(function ($a) { return envio_ancora_nome($a); }, $falta))])];
            continue;
        }
        $resto = (string)$texto;
        for ($parte = 0; $parte < 60; $parte++) {
            $arquivos = $parte === 0 ? envio_arquivos($dest, $foto) : [];
            $com = count($arquivos) > 0;
            $ativos = array_values(array_filter($campos, function ($c) use ($com) { return $c["tipo"] !== "arquivo" && ($c["quando"] === "sempre" || ($c["quando"] === "com_arquivo") === $com); }));
            $base = array_merge(["{titulo}" => (string)$titulo, "{imagem}" => (string)($foto["link"] ?? ""), "{arquivo_tipo}" => $com ? (string)($arquivos[0]["regra"]["valor"] ?? "") : "",
                "{arquivo_nome}" => $com ? (string)$arquivos[0]["arquivo"]["arquivo"] : ""], $pessoa["ancoras"]);
            // quanto da mensagem cabe neste envio: o menor espaço entre os campos com limite que continuam em outro envio
            // (as variáveis primeiro, na ordem: os outros campos e o endereço usam a âncora de cada uma)
            $variaveis = array_values(array_filter($ativos, function ($c) { return $c["lugar"] === "variavel"; }));
            $outros = array_values(array_filter($ativos, function ($c) { return $c["lugar"] !== "variavel"; }));
            $vazio = $base + ["{mensagem}" => ""];
            foreach ($variaveis as $c) {
                $vazio["{" . $c["nome"] . "}"] = trim(strtr($c["tipo"] === "segredo" ? (string)segredo_abrir($c["valor_cifrado"] ?? "") : $c["valor"], $vazio));
            }
            $cabe = 0;
            $apertado = null;
            foreach ($ativos as $c) {
                if ($c["limite"] > 0 && $c["excedente"] === "continuar" && strpos($c["valor"], "{mensagem}") !== false) {
                    $espaco = $c["limite"] - mb_strlen(trim(strtr($c["valor"], $vazio)), "UTF-8");
                    if ($apertado === null || $espaco < $cabe) {
                        $cabe = $espaco;
                        $apertado = $c["nome"];
                    }
                }
            }
            if ($apertado !== null && $cabe < 1) {
                $envios[] = ["pessoa" => $pessoa["login"], "pessoa_id" => $pessoa["id"], "campos" => [], "arquivos" => [], "ancoras" => [], "segredos" => [],
                    "erro" => t("o limite do campo {1} não deixa espaço para a mensagem", [1 => $apertado])];
                break;
            }
            [$pedaco, $resto] = envio_pedaco($resto, $apertado !== null ? $cabe : 0);
            $ancoras = $base + ["{mensagem}" => $pedaco];
            $segredos = [];
            $prontos = [];
            foreach (array_merge($variaveis, $outros) as $c) {
                $v = envio_valor($c, $ancoras);
                if ($c["tipo"] === "segredo" && $v !== "") {
                    $segredos[] = $v;
                }
                if ($c["lugar"] === "variavel") {
                    $ancoras["{" . $c["nome"] . "}"] = $v;
                } else {
                    $prontos[] = ["nome" => $c["nome"], "lugar" => $c["lugar"], "tipo" => $c["tipo"], "valor" => $v];
                }
            }
            $envios[] = ["pessoa" => $pessoa["login"], "pessoa_id" => $pessoa["id"], "campos" => $prontos,
                "arquivos" => array_map(function ($a) { return ["nome" => $a["campo"]["nome"], "lugar" => $a["campo"]["lugar"], "arquivo" => $a["arquivo"]]; }, $arquivos),
                "ancoras" => $ancoras, "segredos" => $segredos, "erro" => null];
            if ($resto === "") {
                break;
            }
        }
    }
    return $envios;
}

// O nome de uma âncora de pessoa para a mensagem de erro: o do contato (Telegram), senão o e-mail ou a própria âncora
function envio_ancora_nome($ancora)
{
    foreach (contatos_tipos() as $c) {
        if ("{" . $c["identificador"] . "}" === $ancora) {
            return $c["nome"];
        }
    }
    return $ancora === "{email}" ? t("o e-mail") : $ancora;
}

// Um texto sem os segredos de um envio (a prévia e os erros): cada valor secreto vira ••••••
function envio_mascarar($texto, $segredos)
{
    foreach ($segredos as $s) {
        if (strlen($s) >= 4) {
            $texto = str_replace([$s, rawurlencode($s)], "••••••", (string)$texto);
        }
    }
    return (string)$texto;
}

// Um valor dentro de um objeto pelo nome com pontos (embeds.0.image.url monta {"embeds": [{"image": {"url": ...}}]})
function envio_json_por($objeto, $nome, $valor)
{
    $ref = &$objeto;
    foreach (explode(".", $nome) as $parte) {
        if (!is_array($ref)) {
            $ref = [];
        }
        $chave = ctype_digit($parte) ? (int)$parte : $parte;
        if (!array_key_exists($chave, $ref)) {
            $ref[$chave] = null;
        }
        $ref = &$ref[$chave];
    }
    $ref = $valor;
    return $objeto;
}

// O valor de um campo no corpo JSON, com o tipo dele: número, sim ou não, JSON pronto ou texto
function envio_json_valor($campo)
{
    $v = $campo["valor"];
    if ($campo["tipo"] === "numero" && is_numeric(str_replace(",", ".", $v))) {
        return str_replace(",", ".", $v) + 0;
    }
    if ($campo["tipo"] === "sim_nao") {
        return in_array(mb_strtolower($v, "UTF-8"), ["1", "sim", "true", "yes", "s", "y", "verdadeiro"], true);
    }
    if ($campo["tipo"] === "json") {
        $j = json_decode($v, true);
        return $j !== null || trim($v) === "null" ? $j : $v;
    }
    return $v;
}

// O pedido HTTP de um envio: {metodo, url, cabecalhos (as linhas), corpo (null no GET), tipo (o Content-Type)}. Os campos do
// lugar "endereco" vão na query da URL; os do "cabecalho", nos cabeçalhos; os do "corpo", conforme o formato (na URL, como
// formulário, como JSON (com os tipos e os nomes com ponto) ou como formulário com arquivo)
function envio_http_pedido($dest, $envio)
{
    $w = $dest["webhook"];
    // na URL as âncoras entram codificadas (os dois-pontos e a arroba ficam: o token de um bot é 123:AAH...)
    $url = strtr((string)$w["url"], array_map(function ($v) { return str_replace(["%3A", "%40"], [":", "@"], rawurlencode((string)$v)); }, $envio["ancoras"]));
    $corpo_campos = [];
    $query = [];
    $cab = [];
    foreach ($envio["campos"] as $c) {
        if ($c["lugar"] === "endereco") {
            $query[$c["nome"]] = $c["valor"];
        } elseif ($c["lugar"] === "cabecalho") {
            $cab[] = str_replace(["\r", "\n", ":"], "", $c["nome"]) . ": " . str_replace(["\r", "\n"], " ", $c["valor"]);
        } elseif ($c["lugar"] === "corpo") {
            $corpo_campos[] = $c;
        }
    }
    $simples = [];
    foreach ($corpo_campos as $c) {
        $simples[$c["nome"]] = $c["valor"];
    }
    $corpo = null;
    $tipo = null;
    if ($w["formato"] === "query") {
        $query = $query + $simples;
    } elseif ($w["formato"] === "form") {
        $corpo = http_build_query($simples);
        $tipo = "application/x-www-form-urlencoded";
    } elseif ($w["formato"] === "multipart") {
        [$corpo, $tipo] = multipart_corpo($simples, $envio["arquivos"]);
    } else {
        if (trim((string)$w["corpo_json"]) !== "") {
            // dentro do JSON, o texto entra já escapado (sem as aspas: o modelo tem as aspas)
            $corpo = strtr((string)$w["corpo_json"], array_map(function ($v) {
                return substr((string)json_encode((string)$v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1);
            }, $envio["ancoras"]));
        } else {
            $objeto = [];
            foreach ($corpo_campos as $c) {
                $objeto = envio_json_por($objeto, $c["nome"], envio_json_valor($c));
            }
            $corpo = json_encode(count($objeto) > 0 ? $objeto : new stdClass(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $tipo = "application/json";
    }
    if (count($query) > 0) {
        $url .= (strpos($url, "?") === false ? "?" : "&") . http_build_query($query);
    }
    if ($tipo !== null) {
        $cab[] = "Content-Type: " . $tipo;
    }
    return ["metodo" => $w["metodo"], "url" => $url, "cabecalhos" => $cab, "corpo" => $w["metodo"] === "GET" ? null : $corpo, "tipo" => $tipo];
}

// O corpo de um formulário com arquivo (multipart/form-data): os campos (nome => valor) e os arquivos ([{nome (o do campo),
// arquivo (destino_foto)}]). [o corpo, o Content-Type com o separador]
function multipart_corpo($campos, $arquivos = [])
{
    $limite = "----relojoeiro" . bin2hex(random_bytes(8));
    $limpo = function ($x) { return str_replace(["\"", "\r", "\n"], "", (string)$x); };
    $corpo = "";
    foreach ($campos as $nome => $valor) {
        $corpo .= "--" . $limite . "\r\nContent-Disposition: form-data; name=\"" . $limpo($nome) . "\"\r\n\r\n" . $valor . "\r\n";
    }
    foreach ($arquivos as $a) {
        $corpo .= "--" . $limite . "\r\nContent-Disposition: form-data; name=\"" . $limpo($a["nome"]) . "\"; filename=\"" . $limpo($a["arquivo"]["arquivo"]) . "\"\r\n"
            . "Content-Type: " . $a["arquivo"]["tipo"] . "\r\n\r\n" . $a["arquivo"]["dados"] . "\r\n";
    }
    return [$corpo . "--" . $limite . "--\r\n", "multipart/form-data; boundary=" . $limite];
}

// Leva um envio pelo pedido HTTP: [ok, o erro]. Vale como enviado com a resposta 2xx; no erro vai o começo da resposta do
// serviço (é ele quem diz o que recusou), sem os segredos
function envio_http($dest, $envio)
{
    $p = envio_http_pedido($dest, $envio);
    [$codigo, $resposta, , $erro] = http_pedido($p["metodo"], $p["url"], $p["cabecalhos"], $p["corpo"], null, null, !colecao_do_master());
    if ($codigo >= 200 && $codigo < 300) {
        return [true, ""];
    }
    $dito = trim((string)preg_replace("/\\s+/", " ", strip_tags((string)$resposta)));
    $j = json_decode((string)$resposta, true);
    if (is_array($j)) {
        foreach (["description", "message", "error", "erro", "detail"] as $k) {
            if (isset($j[$k]) && is_string($j[$k]) && $j[$k] !== "") {
                $dito = $j[$k];
                break;
            }
        }
    }
    return [false, $erro !== "" ? $erro : ($dito !== "" ? t("o endereço respondeu {1}: {2}", [1 => $codigo, 2 => mb_substr($dito, 0, 200, "UTF-8")]) : t("o endereço respondeu {1}", [1 => $codigo]))];
}

// Os valores dos campos de um lugar num envio (cada endereço de uma lista separada por vírgula conta: os lugares do e-mail)
function envio_valores($envio, $lugar)
{
    $res = [];
    foreach ($envio["campos"] as $c) {
        if ($c["lugar"] === $lugar && $c["valor"] !== "") {
            $res[] = $c["valor"];
        }
    }
    return $res;
}

// Leva um envio por e-mail: os campos Para, CC, CCO, Responder a, Assunto, Corpo e os anexos, pelo servidor do destino
function envio_email($dest, $envio)
{
    $enderecos = function ($lugar) use ($envio) {
        return array_values(array_unique(array_filter(array_map("trim", explode(",", implode(",", envio_valores($envio, $lugar)))), function ($x) { return $x !== ""; })));
    };
    return email_enviar(implode(", ", $enderecos("para")), implode(" ", envio_valores($envio, "assunto")), implode("\n\n", envio_valores($envio, "corpo")), dono_da_colecao(),
        array_column($envio["arquivos"], "arquivo"), destino_email_conta($dest), ["cc" => $enderecos("cc"), "cco" => $enderecos("cco"), "responder" => $enderecos("responder")]);
}

// Leva um envio pelo Web Push, para os aparelhos da pessoa dele
function envio_webpush($dest, $envio)
{
    $link = implode("", array_slice(envio_valores($envio, "link"), 0, 1));
    $imagem = implode("", array_slice(envio_valores($envio, "imagem"), 0, 1));
    return webpush_enviar_usuario($envio["pessoa_id"], implode(" ", envio_valores($envio, "titulo")), implode("\n\n", envio_valores($envio, "texto")),
        $imagem !== "" ? $imagem : null, $link !== "" ? $link : null);
}

// Manda uma mensagem por um destino: monta os envios e leva cada um pelo transporte dele. [ok (todos saíram), os erros]
function envio_enviar($dest, $texto, $titulo, $foto = null)
{
    $transporte = envio_transporte($dest);
    $erros = [];
    $enviados = 0;
    foreach (envio_montar($dest, $texto, $titulo, $foto) as $envio) {
        if ($envio["erro"] !== null) {
            $erros[] = $envio["erro"];
            continue;
        }
        [$ok, $erro] = $transporte === "email" ? envio_email($dest, $envio) : ($transporte === "webpush" ? envio_webpush($dest, $envio) : envio_http($dest, $envio));
        if ($ok) {
            $enviados++;
        } else {
            $erros[] = (count($dest["pessoas"] ?? []) > 0 ? $envio["pessoa"] . ": " : "") . envio_mascarar($erro, $envio["segredos"]);
        }
    }
    return [count($erros) === 0 && $enviados > 0, count($erros) === 0 && $enviados === 0 ? t("o destino não tem campos para enviar") : implode("; ", array_unique($erros))];
}

// A prévia dos envios de uma mensagem para a tela (sem os segredos nem os bytes do arquivo): para cada envio, {pessoa, erro,
// metodo e url (só no pedido HTTP), linhas [{lugar, lugar_nome, nome, valor, arquivo ({nome, tipo, tamanho}; null)}]}
function envio_previa($dest, $texto, $titulo, $foto = null)
{
    if ($texto === "") {
        return [];
    }
    $transporte = envio_transporte($dest);
    $nomes = ENVIO_LUGARES[$transporte];
    return array_map(function ($e) use ($dest, $transporte, $nomes) {
        if ($e["erro"] !== null) {
            return ["pessoa" => $e["pessoa"], "erro" => $e["erro"], "metodo" => null, "url" => null, "linhas" => []];
        }
        $linhas = [];
        foreach ($e["campos"] as $c) {
            $linhas[] = ["lugar" => $c["lugar"], "lugar_nome" => t($nomes[$c["lugar"]] ?? $c["lugar"]), "nome" => $c["nome"],
                "valor" => $c["tipo"] === "segredo" ? "••••••" : envio_mascarar($c["valor"], $e["segredos"]), "arquivo" => null];
        }
        foreach ($e["arquivos"] as $a) {
            $linhas[] = ["lugar" => $a["lugar"], "lugar_nome" => t($nomes[$a["lugar"]] ?? $a["lugar"]), "nome" => $a["nome"], "valor" => "",
                "arquivo" => ["nome" => $a["arquivo"]["arquivo"], "tipo" => $a["arquivo"]["tipo"], "tamanho" => strlen((string)$a["arquivo"]["dados"])]];
        }
        $p = $transporte === "http" ? envio_http_pedido($dest, $e) : null;
        return ["pessoa" => $e["pessoa"], "erro" => null, "metodo" => $p["metodo"] ?? null, "url" => $p !== null ? envio_mascarar($p["url"], $e["segredos"]) : null, "linhas" => $linhas];
    }, envio_montar($dest, $texto, $titulo, $foto));
}

// Os campos com que um destino novo de um tipo nasce (modelo.json, envio): {metodo, url, formato (só no pedido HTTP), campos}.
// O endereço do Telegram é o do config.php (TELEGRAM_API_URL, que os testes trocam)
function envio_modelo($tipo)
{
    $m = modelo_ler()["envio"][$tipo] ?? ["campos" => []];
    if (isset($m["url"])) {
        $m["url"] = str_replace("https://api.telegram.org", rtrim((string)TELEGRAM_API_URL, "/"), (string)$m["url"]);
    }
    return $m;
}

// Grava os campos de um destino a partir de uma lista ([{nome, lugar, tipo, valor, cifrado, quando, limite, excedente}]), em
// ordem (de 10 em 10). Sem escopo de quem chama: o destino já foi conferido
function destino_campos_gravar($destino_id, $campos)
{
    $ordem = (int)valor("SELECT COALESCE(MAX(ordem), 0) FROM destino_campo WHERE destino_id = ?", [(int)$destino_id]);
    foreach ($campos as $c) {
        $ordem += 10;
        $segredo = ($c["tipo"] ?? "texto") === "segredo";
        sql("INSERT INTO destino_campo (destino_id, ordem, nome, lugar, tipo, valor, quando, limite, excedente) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [(int)$destino_id, $ordem, (string)$c["nome"], (string)$c["lugar"], (string)($c["tipo"] ?? "texto"),
                $segredo ? ($c["cifrado"] ?? (trim((string)($c["valor"] ?? "")) !== "" ? segredo_cifrar((string)$c["valor"]) : null)) : (string)($c["valor"] ?? ""),
                (string)($c["quando"] ?? "sempre"), (int)($c["limite"] ?? 0), (string)($c["excedente"] ?? "cortar")]);
    }
}
