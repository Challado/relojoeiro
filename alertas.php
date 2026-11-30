<?php
// Os alertas: os destinos das mensagens de cada coleção (um webhook HTTP, um e-mail, o Web Push, o Telegram), as agendas (Google,
// CalDAV, Outlook e o link ICS), o envio de e-mail (SMTP ou o mail() do PHP, com o IMAP/POP para testar e guardar a cópia
// em Enviados) e o Web Push (com as chaves VAPID). Parte do lib.php (o lib.php inclui este arquivo).
// Cada destino e cada agenda tem a sua mensagem padrão (o modelo, com as âncoras {relogio}, {acao}, {motivo}...), escolhe
// o que recebe (o relógio do dia, a véspera, cada aviso pelo identificador, cada evento) e pode ter um modelo próprio para
// cada um. O idioma: o do destino, senão o da coleção (o Web Push: o do dono do aparelho).
if (!function_exists("cfg")) {
    http_response_code(404);
    exit;
}

const DESTINO_TIPOS = ["webhook" => "Webhook (HTTP)", "email" => "E-mail", "webpush" => "Web Push", "telegram" => "Telegram"];
// a opção da foto do relógio de cada tipo de destino (opcoes.php: em três níveis)
const DESTINO_OPCAO_FOTO = ["webhook" => "imagem_webhook", "email" => "imagem_email", "webpush" => "imagem_push", "telegram" => "imagem_telegram"];
const AGENDA_TIPOS = ["google" => "Google Agenda", "caldav" => "CalDAV (Nextcloud, iCloud, Fastmail...)", "outlook" => "Outlook (Microsoft 365)",
    "ics" => "Link ICS (assinar em qualquer app)"];
// (os nomes saem traduzidos no uso, t(DESTINO_TIPOS[...]); aqui, a marca para a conferência dos dicionários)
tk("Webhook (HTTP)");
tk("E-mail");
tk("Web Push");
tk("Telegram");
tk("Google Agenda");
tk("CalDAV (Nextcloud, iCloud, Fastmail...)");
tk("Outlook (Microsoft 365)");
tk("Link ICS (assinar em qualquer app)");

// Os endereços de fora (o config.php pode trocar, para testes)
foreach (["GOOGLE_TOKEN_URL" => "https://oauth2.googleapis.com/token", "GOOGLE_API_URL" => "https://www.googleapis.com/calendar/v3",
    "OUTLOOK_LOGIN_URL" => "https://login.microsoftonline.com/common/oauth2/v2.0", "OUTLOOK_GRAPH_URL" => "https://graph.microsoft.com/v1.0",
    "TELEGRAM_API_URL" => "https://api.telegram.org"] as $k => $v) {
    if (!defined($k)) {
        define($k, $v);
    }
}

// ---------------------------------------------------------------------------------------------------------------------
// Um pedido HTTP (curl): [código, corpo, cabeçalhos da resposta]
// ---------------------------------------------------------------------------------------------------------------------
function http_pedido($metodo, $url, $cabecalhos = [], $corpo = null, $usuario = null, $senha = null, $externo = false)
{
    // o endereço que o usuário escreveu (webhook, CalDAV, Web Push), fora das coleções do master: só na internet, nunca na rede
    // do servidor (o endereço fica preso ao IP conferido, para o nome não mudar de IP no meio)
    $fixo = null;
    if ($externo) {
        [$erro_url, $fixo] = url_externa($url);
        if ($erro_url !== "") {
            return [0, "", [], $erro_url];
        }
    }
    $ch = curl_init($url);
    $resp_cab = [];
    $op = [CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => "Relojoeiro/1.0", CURLOPT_HTTPHEADER => $cabecalhos,
        CURLOPT_HEADERFUNCTION => function ($c, $l) use (&$resp_cab) {
            $p = explode(":", $l, 2);
            if (count($p) === 2) {
                $resp_cab[strtolower(trim($p[0]))] = trim($p[1]);
            }
            return strlen($l);
        }];
    if ($corpo !== null) {
        $op[CURLOPT_POSTFIELDS] = $corpo;
    }
    if ($usuario !== null) {
        $op[CURLOPT_USERPWD] = $usuario . ":" . (string)$senha;
        $op[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
    }
    if ($fixo !== null) {
        $op[CURLOPT_RESOLVE] = [$fixo];
        $op[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
    }
    curl_setopt_array($ch, $op);
    $resp = curl_exec($ch);
    $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erro = $resp === false ? curl_error($ch) : "";
    return [$codigo, $resp === false ? "" : (string)$resp, $resp_cab, $erro];
}

// Confere um endereço de fora: http ou https, e o nome resolve só para IPs da internet (nada de 127.0.0.1, 10.x, 192.168.x,
// 169.254.x, ::1...). Devolve [erro (vazio: serve), "host:porta:ip" para prender o nome ao IP conferido]
function url_externa($url)
{
    $p = parse_url((string)$url);
    $host = strtolower(trim((string)($p["host"] ?? ""), "[]"));
    if (!in_array(strtolower((string)($p["scheme"] ?? "")), ["http", "https"], true) || $host === "") {
        return [t("endereço inválido: use http:// ou https://"), null];
    }
    $porta = (int)($p["port"] ?? (strtolower($p["scheme"]) === "https" ? 443 : 80));
    [$erro, $ip] = host_externo($host);
    return $erro !== "" ? [$erro, null] : ["", $host . ":" . $porta . ":" . (strpos($ip, ":") !== false ? "[" . $ip . "]" : $ip)];
}

// Confere um nome de servidor: resolve só para IPs da internet. [erro (vazio: serve), o primeiro IP]
function host_externo($host)
{
    $host = strtolower(trim((string)$host, "[] "));
    $ips = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : array_merge(@gethostbynamel($host) ?: [],
        array_column(@dns_get_record($host, DNS_AAAA) ?: [], "ipv6"));
    if (count($ips) === 0) {
        return [t("o endereço {1} não existe (o nome não resolve)", [1 => $host]), null];
    }
    foreach ($ips as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return [t("o endereço {1} é da rede interna do servidor: só o master usa endereços assim", [1 => $host]), null];
        }
    }
    return ["", $ips[0]];
}

// Se a coleção do pedido é de um master (os endereços da rede interna valem nela)
function colecao_do_master()
{
    $c = colecao_atual();
    return $c !== null && sem_escopo(function () use ($c) { return valor("SELECT u.papel FROM colecao c JOIN usuario u ON u.id = c.dono_id WHERE c.id = ?", [(int)$c]); }) === "master";
}

// O endereço do sistema (para os links das mensagens, do ICS e do retorno do Outlook): o da Configuração do master
// (url_sistema), senão o do pedido de agora
function url_do_sistema()
{
    $u = rtrim(sis("url_sistema"), "/");
    if ($u === "" && isset($_SERVER["HTTP_HOST"])) {
        $https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https";
        $u = ($https ? "https" : "http") . "://" . $_SERVER["HTTP_HOST"] . rtrim(str_replace("\\", "/", dirname((string)($_SERVER["SCRIPT_NAME"] ?? "/"))), "/");
    }
    return $u;
}

// ---------------------------------------------------------------------------------------------------------------------
// Os destinos da coleção
// ---------------------------------------------------------------------------------------------------------------------

// Os destinos da coleção do pedido, cada um com o que é do tipo dele e o que recebe: [id => destino]
function destinos($recarregar = false)
{
    static $cache = [];
    $c = (int)colecao_atual();
    if ($recarregar || !isset($cache[$c])) {
        $res = [];
        foreach (linhas("SELECT * FROM destino ORDER BY nome, id") as $d) {
            $id = (int)$d["id"];
            $x = ["id" => $id, "nome" => $d["nome"], "tipo" => $d["tipo"], "ativo" => (int)$d["ativo"] === 1, "modelo" => $d["modelo"], "fuso" => $d["fuso"] ?? null, "idioma" => $d["idioma"],
                "foto_escolha" => ($d["foto"] ?? null) === null ? null : (int)$d["foto"], "avisos" => [], "eventos" => []];
            foreach (linhas("SELECT tipo_aviso, envia, modelo_proprio FROM destino_aviso WHERE destino_id = ?", [$id]) as $a) {
                $x["avisos"][$a["tipo_aviso"]] = ["envia" => (int)$a["envia"] === 1, "modelo" => $a["modelo_proprio"]];
            }
            foreach (linhas("SELECT evento_id, envia, modelo_proprio FROM destino_evento WHERE destino_id = ?", [$id]) as $a) {
                $x["avisos"]["ev" . (int)$a["evento_id"]] = ["envia" => (int)$a["envia"] === 1, "modelo" => $a["modelo_proprio"]];
            }
            if ($d["tipo"] === "webhook") {
                $w = linha("SELECT * FROM destino_webhook WHERE destino_id = ?", [$id]);
                $x["webhook"] = ["metodo" => $w["metodo"] ?? "GET", "url" => $w["url"] ?? "", "formato" => $w["formato"] ?? "query", "corpo_json" => $w["corpo_json"] ?? null,
                    "arquivo_campo" => trim((string)($w["arquivo_campo"] ?? "")) !== "" ? (string)$w["arquivo_campo"] : null, "arquivo_max_kb" => (int)($w["arquivo_max_kb"] ?? 0),
                    "campos" => array_map(function ($c) { return ["nome" => $c["nome"], "valor" => $c["valor"], "quando" => $c["quando"] ?? "sempre"]; },
                        linhas("SELECT nome, valor, quando FROM destino_webhook_campo WHERE destino_id = ? ORDER BY ordem, nome", [$id])),
                    "cabecalhos" => array_map(function ($c) { return ["nome" => $c["nome"], "valor_cifrado" => $c["valor_cifrado"]]; },
                        linhas("SELECT nome, valor_cifrado FROM destino_webhook_cabecalho WHERE destino_id = ? ORDER BY nome", [$id])),
                    "tipos" => webhook_tipos(linhas("SELECT familia, envia, valor FROM destino_webhook_tipo WHERE destino_id = ?", [$id])),
                    "pessoas" => array_map("intval", array_column(linhas("SELECT usuario_id FROM destino_pessoa WHERE destino_id = ? ORDER BY usuario_id", [$id]), "usuario_id"))];
            } elseif ($d["tipo"] === "email") {
                $e = linha("SELECT para, servidor_id FROM destino_email WHERE destino_id = ?", [$id]);
                $x["email"] = ["para" => (string)($e["para"] ?? ""), "servidor_id" => ($e["servidor_id"] ?? null) === null ? null : (int)$e["servidor_id"]];
            } elseif ($d["tipo"] === "telegram") {
                $t = linha("SELECT chat_id, token_cifrado FROM destino_telegram WHERE destino_id = ?", [$id]);
                $x["telegram"] = ["chat_id" => (string)($t["chat_id"] ?? ""), "token_cifrado" => (string)($t["token_cifrado"] ?? "")];
            } else {
                $u = valor("SELECT usuario_id FROM destino_webpush WHERE destino_id = ?", [$id]);
                $x["webpush"] = ["usuario_id" => $u === null ? null : (int)$u];
            }
            $res[$id] = $x;
        }
        $cache[$c] = $res;
    }
    return $cache[$c];
}

// O que um destino (ou uma agenda) recebe de um tipo (dia, vespera, o identificador de um aviso, ev<id>)
function alvo_envia($alvo, $tipo)
{
    return !empty($alvo["avisos"][$tipo]["envia"]);
}

// O modelo de um tipo num destino ou numa agenda: o próprio, se tem; senão a mensagem padrão dele
function alvo_modelo($alvo, $tipo)
{
    $p = $alvo["avisos"][$tipo]["modelo"] ?? null;
    return $p !== null && trim((string)$p) !== "" ? (string)$p : (string)$alvo["modelo"];
}

// O idioma de um destino ou de uma agenda: o dele, senão o da coleção
function alvo_idioma($alvo)
{
    return lingua_valida($alvo["idioma"] ?? null) ?? (lingua_valida(cfg("idioma")) ?? "pt-BR");
}

// o fuso de um destino ou de uma agenda (as horas no texto): o dele, senão o da coleção
function alvo_fuso($alvo)
{
    return fuso_valido($alvo["fuso"] ?? null) ?? fuso_da_colecao();
}

// Roda $f no idioma e no fuso de um destino ou de uma agenda (o texto das mensagens e dos eventos), e volta ao de antes
function no_idioma_e_fuso_de($alvo, $f)
{
    $antes = lingua_atual();
    $antes_f = [fuso_atual(), fuso_origem()];
    lingua_definir(alvo_idioma($alvo));
    fuso_definir(alvo_fuso($alvo), "destino");
    try {
        return $f();
    } finally {
        lingua_definir($antes);
        fuso_definir($antes_f[0], $antes_f[1]);
    }
}

// Os itens de uma mensagem viram o texto: cada um pelo modelo do tipo, separados por linha em branco (sem itens, vazio).
// $relogio: o relógio do primeiro item que entrou no texto (o da foto; 0: nenhum)
function mensagem_itens($alvo, $itens, $hoje, &$relogio = null)
{
    $blocos = [];
    $relogio = 0;
    foreach ($itens as $it) {
        if (alvo_envia($alvo, $it["tipo"])) {
            $b = aplicar_modelo(alvo_modelo($alvo, $it["tipo"]), contexto_mensagem($it["id"], ["acao" => $it["fazer"], "motivo" => $it["motivo"],
                "ate" => $it["ate"], "tipo_aviso" => $it["tipo"], "quantidade" => (string)count($itens)], $hoje));
            if ($b !== "") {
                $blocos[] = $b;
                $relogio = $relogio > 0 ? $relogio : (int)$it["id"];
            }
        }
    }
    return implode("\n\n", $blocos);
}

// Os itens da manhã: o relógio do dia e os avisos atrasados ou em breve (cada destino escolhe quais recebe)
function itens_manha($hoje)
{
    $itens = [];
    $dia = plano_do_dia($hoje->format("Y-m-d"));
    if ($dia) {
        $ate = texto_ate($dia["data"], "hoje");
        $itens[] = ["tipo" => "dia", "id" => (int)$dia["relogio_id"], "fazer" => t("Usar hoje"), "motivo" => $ate, "ate" => $ate];
    }
    foreach (avisos_de_hoje() as $x) {
        $itens[] = ["tipo" => $x[1]["identificador"], "id" => (int)$x[0]["id"], "fazer" => $x[1]["nome"], "motivo" => $x[1]["texto"], "ate" => ""];
    }
    return $itens;
}

// Os itens da noite: se amanhã entra outro relógio, o que fazer hoje para ele estar pronto (nenhum: "É só usar.")
function itens_noite($hoje)
{
    $d = plano_do_dia($hoje->modify("+1 day")->format("Y-m-d"));
    $h = plano_do_dia($hoje->format("Y-m-d"));
    if (!$d || ($h && (int)$h["relogio_id"] === (int)$d["relogio_id"])) {
        return [];
    }
    $preparo = preparo_do_dia(linha("SELECT * FROM relogio WHERE id = ?", [(int)$d["relogio_id"]]), $d["data"]);
    return [["tipo" => "vespera", "id" => (int)$d["relogio_id"], "fazer" => t("Preparar para amanhã"),
        "motivo" => count($preparo) > 0 ? implode("\n", $preparo) : t("É só usar."), "ate" => texto_ate($d["data"], t("amanhã"))]];
}

// A mensagem de um destino para os itens que $construir monta (chamado no idioma do destino). Devolve o texto; $relogio: o
// relógio do primeiro item do texto (o da foto)
function mensagem_do_destino($dest, $construir, $hoje, &$relogio = null)
{
    $relogio = 0;
    return no_idioma_e_fuso_de($dest, function () use ($dest, $construir, $hoje, &$relogio) {
        return mensagem_itens($dest, $construir(), $hoje, $relogio);
    });
}

// A foto que vai com a mensagem de um destino: a do relógio da mensagem, se a opção da foto do tipo dele (imagem_telegram,
// imagem_email, imagem_push, imagem_webhook: em três níveis) está ligada na coleção e o relógio tem foto. {relogio_id,
// relogio (o nome), tipo, dados, arquivo (o nome do arquivo), link (o endereço público e com validade, para o Web Push e o
// webhook; null sem o endereço do sistema)}, ou null
function destino_foto($dest, $relogio_id)
{
    if (destino_foto_relogio($dest, $relogio_id) === null) {
        return null;
    }
    $f = linha("SELECT f.tipo, f.dados, r.nome FROM foto f JOIN relogio r ON r.id = f.relogio_id WHERE f.relogio_id = ?", [(int)$relogio_id]);
    if (!$f) {
        return null;
    }
    $ext = ["image/jpeg" => "jpg", "image/png" => "png", "image/gif" => "gif", "image/webp" => "webp"][$f["tipo"]] ?? "img";
    // o nome do arquivo: o do relógio sem acentos (uma tabela fixa: o iconv com TRANSLIT depende do locale do servidor)
    $sem_acento = strtr((string)$f["nome"], ["á" => "a", "à" => "a", "â" => "a", "ã" => "a", "ä" => "a", "å" => "a", "é" => "e", "è" => "e", "ê" => "e", "ë" => "e",
        "í" => "i", "ì" => "i", "î" => "i", "ï" => "i", "ó" => "o", "ò" => "o", "ô" => "o", "õ" => "o", "ö" => "o", "ø" => "o", "ú" => "u", "ù" => "u", "û" => "u",
        "ü" => "u", "ç" => "c", "ñ" => "n", "ý" => "y", "ÿ" => "y", "Á" => "A", "À" => "A", "Â" => "A", "Ã" => "A", "Ä" => "A", "Å" => "A", "É" => "E", "È" => "E",
        "Ê" => "E", "Ë" => "E", "Í" => "I", "Ì" => "I", "Î" => "I", "Ï" => "I", "Ó" => "O", "Ò" => "O", "Ô" => "O", "Õ" => "O", "Ö" => "O", "Ø" => "O", "Ú" => "U",
        "Ù" => "U", "Û" => "U", "Ü" => "U", "Ç" => "C", "Ñ" => "N", "Ý" => "Y", "ß" => "ss"]);
    $base = trim((string)preg_replace("/[^A-Za-z0-9._-]+/", "-", $sem_acento), "-.");
    return ["relogio_id" => (int)$relogio_id, "relogio" => (string)$f["nome"], "tipo" => (string)$f["tipo"], "dados" => (string)$f["dados"],
        "arquivo" => ($base !== "" ? $base : "relogio-" . (int)$relogio_id) . "." . $ext, "link" => foto_link((int)$relogio_id)];
}

// Se a foto do relógio vai com as mensagens de um destino: a escolha dele (foto: 1 sim, 0 não), senão a opção do tipo dele
// (imagem_telegram, imagem_email, imagem_push, imagem_webhook: nos três níveis)
function destino_foto_ligada($dest)
{
    if (($dest["foto_escolha"] ?? null) !== null) {
        return (int)$dest["foto_escolha"] === 1;
    }
    $opcao = DESTINO_OPCAO_FOTO[$dest["tipo"]] ?? null;
    return $opcao !== null && cfg($opcao) === "1";
}

// O relógio cuja foto iria com a mensagem de um destino, sem a foto (a prévia da página Destinos): {relogio_id, relogio}, ou null
function destino_foto_relogio($dest, $relogio_id)
{
    if (!destino_foto_ligada($dest) || (int)$relogio_id <= 0) {
        return null;
    }
    $r = linha("SELECT r.id, r.nome FROM foto f JOIN relogio r ON r.id = f.relogio_id WHERE f.relogio_id = ?", [(int)$relogio_id]);
    return $r ? ["relogio_id" => (int)$r["id"], "relogio" => (string)$r["nome"]] : null;
}

// O endereço público da foto de um relógio, para quem recebe a mensagem (o Web Push e o webhook levam o link, não a foto):
// sem login, assinado (a chave dos segredos) e com validade de 7 dias. null sem o endereço do sistema (url_sistema)
function foto_link($relogio_id, $agora = null)
{
    $base = url_do_sistema();
    if ($base === "") {
        return null;
    }
    $ate = (int)($agora ?? time()) + 7 * 86400;
    return $base . "/api.php?recurso=imagem&relogio=" . (int)$relogio_id . "&ate=" . $ate . "&chave=" . foto_link_chave((int)$relogio_id, $ate);
}

function foto_link_chave($relogio_id, $ate)
{
    return substr(hash_hmac("sha256", "imagem|" . (int)$relogio_id . "|" . (int)$ate, segredo_chave()), 0, 32);
}

// A foto do link público (recurso=imagem, sem login): [tipo, dados], ou null (a chave não confere, venceu, ou sem foto)
function foto_do_link($relogio_id, $ate, $chave)
{
    $ate = (int)$ate;
    if ((int)$relogio_id <= 0 || $ate < time() || $ate > time() + 8 * 86400 || !hash_equals(foto_link_chave((int)$relogio_id, $ate), (string)$chave)) {
        return null;
    }
    $f = sem_escopo(function () use ($relogio_id) { return linha("SELECT tipo, dados FROM foto WHERE relogio_id = ?", [(int)$relogio_id]); });
    return $f ? [(string)$f["tipo"], (string)$f["dados"]] : null;
}

// Manda os itens para todos os destinos ativos da coleção (cada um com os itens que escolheu, no idioma dele). $titulo: o
// título da mensagem (o assunto do e-mail, o título da notificação). Devolve {enviados, falhas, linhas (o registro)}
function alertas_enviar($construir, $hoje, $titulo, $o_que)
{
    $res = ["enviados" => 0, "falhas" => 0, "linhas" => []];
    foreach (destinos() as $dest) {
        if (!$dest["ativo"]) {
            continue;
        }
        $relogio = 0;
        $texto = mensagem_do_destino($dest, $construir, $hoje, $relogio);
        if ($texto === "") {
            continue;
        }
        [$ok, $erro] = destino_enviar($dest, $texto, $titulo, $relogio);
        if ($ok) {
            $res["enviados"]++;
            $res["linhas"][] = t("{1} enviado para {2}", [1 => $o_que, 2 => $dest["nome"]]);
        } else {
            $res["falhas"]++;
            $res["linhas"][] = registro_erro(t("erro: {1} não chegou a {2}: {3}", [1 => $o_que, 2 => $dest["nome"], 3 => $erro]));
        }
    }
    return $res;
}

// Manda um texto por um destino: [ok, o erro]. $relogio_id: o relógio da mensagem (com a foto ligada para o tipo do destino, a
// foto dele vai junto: anexada no e-mail, na foto do Telegram, o link no Web Push e na âncora {imagem} do webhook)
// O título das mensagens: a da manhã (o MSG_TITULO do config.php, senão Relógios) e a da noite (Relógio de amanhã)
function destino_titulo($qual)
{
    return $qual === "noite" ? t("Relógio de amanhã") : (defined("MSG_TITULO") ? (string)constant("MSG_TITULO") : t("Relógios"));
}

// A prévia do pedido de um webhook (Prévia do pedido na tela Destinos): os pedidos que sairiam com o texto e a foto do
// relógio (como no envio, um por pessoa), com os campos já trocados e o arquivo (o nome, o tipo e o tamanho, sem os bytes)
function destino_previa_pedidos($dest, $texto, $titulo, $relogio_id)
{
    if ($dest["tipo"] !== "webhook" || $texto === "") {
        return [];
    }
    $foto = destino_foto($dest, $relogio_id);
    return webhook_previa($dest["webhook"], $texto, $titulo, $foto["link"] ?? "", $foto);
}

function destino_enviar($dest, $texto, $titulo, $relogio_id = 0)
{
    $foto = destino_foto($dest, $relogio_id);
    if ($dest["tipo"] === "webhook") {
        return webhook_enviar($dest["webhook"], $texto, $titulo, $foto["link"] ?? "", $foto);
    }
    if ($dest["tipo"] === "email") {
        return email_enviar($dest["email"]["para"], $titulo, $texto, dono_da_colecao(), $foto, destino_email_conta($dest));
    }
    if ($dest["tipo"] === "telegram") {
        return telegram_enviar($dest["telegram"], $texto, $titulo, $foto);
    }
    return webpush_enviar_usuario($dest["webpush"]["usuario_id"], $titulo, $texto, $foto["link"] ?? null);
}

// O Telegram, pelo bot: o título em negrito e o texto (HTML do Telegram, com o texto escapado). Sem foto, o sendMessage (a
// mensagem longa em partes de até 3.500 caracteres, entre um bloco e outro); com a foto, o sendPhoto, com o texto na legenda
// quando cabe (1.024 caracteres), senão só o título nela e o texto em seguida, pelo sendMessage. O token nunca sai no erro
function telegram_enviar($t, $texto, $titulo, $foto = null)
{
    $token = segredo_abrir($t["token_cifrado"] ?? "");
    if ($token === null || trim($token) === "") {
        return [false, t("o token do bot não abre (a chave dos segredos mudou?): grave o token de novo no destino")];
    }
    $esc = function ($x) { return htmlspecialchars((string)$x, ENT_NOQUOTES, "UTF-8"); };
    $cabeca = trim((string)$titulo) !== "" ? "<b>" . $esc($titulo) . "</b>" : "";
    $base = rtrim(TELEGRAM_API_URL, "/") . "/bot" . trim($token) . "/";
    $pedir = function ($metodo, $corpo, $cab) use ($base) {
        [$codigo, $resp, , $erro] = http_pedido("POST", $base . $metodo, $cab, $corpo);
        $j = json_decode($resp, true);
        if ($codigo === 200 && !empty($j["ok"])) {
            return "";
        }
        return is_array($j) && isset($j["description"]) ? t("o Telegram recusou: {1}", [1 => (string)$j["description"]])
            : ($erro !== "" ? $erro : t("o Telegram respondeu {1}", [1 => $codigo]));
    };
    $mensagem = function ($html) use ($t, $pedir) {
        return $pedir("sendMessage", json_encode(["chat_id" => $t["chat_id"], "text" => $html, "parse_mode" => "HTML", "disable_web_page_preview" => true], JSON_UNESCAPED_UNICODE),
            ["Content-Type: application/json"]);
    };
    // o texto em partes (escapado), cada uma com até 3.500 caracteres
    $partes = [];
    $atual = "";
    foreach (explode("\n\n", (string)$texto) as $bloco) {
        $bloco = $esc($bloco);
        if ($atual !== "" && mb_strlen($atual) + 2 + mb_strlen($bloco) > 3500) {
            $partes[] = $atual;
            $atual = "";
        }
        $atual = $atual === "" ? $bloco : $atual . "\n\n" . $bloco;
    }
    if ($atual !== "") {
        $partes[] = $atual;
    }
    if ($foto !== null) {
        $inteira = $cabeca !== "" ? $cabeca . "\n\n" . implode("\n\n", $partes) : implode("\n\n", $partes);
        $cabe = count($partes) <= 1 && mb_strlen($inteira) <= 1024;
        $legenda = $cabe ? $inteira : $cabeca;
        [$corpo, $tipo] = multipart_corpo(["chat_id" => (string)$t["chat_id"]] + ($legenda !== "" ? ["caption" => $legenda, "parse_mode" => "HTML"] : []), "photo", $foto);
        $erro = $pedir("sendPhoto", $corpo, ["Content-Type: " . $tipo]);
        if ($erro !== "") {
            return [false, $erro];
        }
        if ($cabe) {
            return [true, ""];
        }
        $cabeca = "";
    }
    foreach ($partes as $i => $parte) {
        $erro = $mensagem($i === 0 && $cabeca !== "" ? $cabeca . "\n\n" . $parte : $parte);
        if ($erro !== "") {
            return [false, $erro];
        }
    }
    return [true, ""];
}

// O corpo de um formulário com arquivo (multipart/form-data): os campos (nome => valor) e, com $arquivo_campo e a foto
// (destino_foto), o arquivo nesse campo. [o corpo, o Content-Type com o separador]
function multipart_corpo($campos, $arquivo_campo = null, $foto = null)
{
    $limite = "----relojoeiro" . bin2hex(random_bytes(8));
    $corpo = "";
    foreach ($campos as $nome => $valor) {
        $corpo .= "--" . $limite . "\r\nContent-Disposition: form-data; name=\"" . str_replace(["\"", "\r", "\n"], "", (string)$nome) . "\"\r\n\r\n" . $valor . "\r\n";
    }
    if ($arquivo_campo !== null && $arquivo_campo !== "" && $foto !== null) {
        $corpo .= "--" . $limite . "\r\nContent-Disposition: form-data; name=\"" . str_replace(["\"", "\r", "\n"], "", (string)$arquivo_campo) . "\"; filename=\"" . $foto["arquivo"] . "\"\r\n"
            . "Content-Type: " . $foto["tipo"] . "\r\n\r\n" . $foto["dados"] . "\r\n";
    }
    return [$corpo . "--" . $limite . "--\r\n", "multipart/form-data; boundary=" . $limite];
}

// Os tipos de arquivo de um webhook: para cada família, se vai e o valor da âncora {arquivo_tipo}. As famílias sem linha no
// banco valem o de fábrica (vai, com o valor de WEBHOOK_TIPOS)
const WEBHOOK_TIPOS = ["imagem" => "foto", "documento" => "documento", "video" => "video", "audio" => "audio"];
// o nome de cada família (a tabela Tipos de arquivo da tela Destinos)
const WEBHOOK_FAMILIAS = ["imagem" => "Imagem", "documento" => "Documento", "video" => "Vídeo", "audio" => "Áudio"];
tk("Imagem");
tk("Documento");
tk("Vídeo");
tk("Áudio");
// as âncoras dos campos, do corpo JSON e da URL de um webhook, e o que cada uma vira
const WEBHOOK_ANCORAS = [
    "{titulo}" => "o título da mensagem",
    "{mensagem}" => "o texto da mensagem",
    "{imagem}" => "o link da foto do relógio (com a foto ligada)",
    "{telegram}" => "o Telegram da pessoa (Minha conta), um pedido para cada pessoa de Para quem",
    "{arquivo_tipo}" => "o tipo do arquivo que vai junto (o valor da família na tabela Tipos de arquivo); sem arquivo, vazio",
];
tk("o título da mensagem");
tk("o texto da mensagem");
tk("o link da foto do relógio (com a foto ligada)");
tk("o Telegram da pessoa (Minha conta), um pedido para cada pessoa de Para quem");
tk("o tipo do arquivo que vai junto (o valor da família na tabela Tipos de arquivo); sem arquivo, vazio");

function webhook_tipos($linhas)
{
    $res = [];
    foreach (WEBHOOK_TIPOS as $f => $valor) {
        $res[$f] = ["envia" => true, "valor" => $valor];
    }
    foreach ($linhas as $l) {
        if (isset($res[$l["familia"]])) {
            // o valor vazio: o padrão da família (foto, documento, video, audio)
            $res[$l["familia"]] = ["envia" => (int)$l["envia"] === 1, "valor" => trim((string)$l["valor"]) !== "" ? (string)$l["valor"] : $res[$l["familia"]]["valor"]];
        }
    }
    return $res;
}

// A família de um arquivo pelo tipo (MIME): imagem, video, audio ou documento (o resto: PDF, XML...)
function arquivo_familia($tipo)
{
    $tipo = strtolower((string)$tipo);
    foreach (["image/" => "imagem", "video/" => "video", "audio/" => "audio"] as $prefixo => $f) {
        if (strpos($tipo, $prefixo) === 0) {
            return $f;
        }
    }
    return "documento";
}

// O arquivo que o webhook manda: só no formato multipart, com o campo do arquivo, se a família dele vai (os tipos de arquivo)
// e dentro do tamanho máximo que a ponte aceita (arquivo_max_kb; 0: sem limite). null: a mensagem vai sem arquivo (os
// campos sem_arquivo no lugar dos com_arquivo)
function webhook_arquivo($w, $foto)
{
    if ($foto === null || ($w["formato"] ?? "") !== "multipart" || trim((string)($w["arquivo_campo"] ?? "")) === "") {
        return null;
    }
    $tipos = $w["tipos"] ?? webhook_tipos([]);
    if (empty($tipos[arquivo_familia($foto["tipo"])]["envia"])) {
        return null;
    }
    $max = (int)($w["arquivo_max_kb"] ?? 0);
    return $max > 0 && strlen((string)$foto["dados"]) > $max * 1024 ? null : $foto;
}

// Para quem vai um webhook: as pessoas escolhidas (cada uma com o Telegram dela, de Minha conta); sem nenhuma, o dono da
// coleção. [{id, login, telegram}]
function webhook_pessoas($w)
{
    $ids = $w["pessoas"] ?? [];
    if (count($ids) === 0) {
        $ids = [dono_da_colecao()];
    }
    return sem_escopo(function () use ($ids) {
        $res = [];
        foreach ($ids as $id) {
            $u = linha("SELECT id, login, telegram FROM usuario WHERE id = ?", [(int)$id]);
            if ($u) {
                $res[] = ["id" => (int)$u["id"], "login" => (string)$u["login"], "telegram" => trim((string)($u["telegram"] ?? ""))];
            }
        }
        return $res;
    });
}

// Se o webhook usa uma âncora em algum lugar (o endereço, os campos, o corpo JSON)
function webhook_usa($w, $ancora)
{
    $tudo = (string)$w["url"] . "\n" . (string)($w["corpo_json"] ?? "");
    foreach ($w["campos"] as $c) {
        $tudo .= "\n" . $c["valor"];
    }
    return strpos($tudo, $ancora) !== false;
}

// Os pedidos que o webhook faz para uma mensagem (a prévia da página e o envio usam os mesmos): para cada pessoa (o Telegram
// dela em {telegram}) e cada parte do texto (o longo vai em partes de até 3.000 caracteres, entre um bloco e outro). Cada
// pedido: {pessoa (o login), metodo, url, formato, campos (nome => valor, já com as âncoras e o quando de cada campo),
// arquivo (a foto, só na primeira parte; null: nenhum), arquivo_campo, corpo (o corpo do pedido; null no GET), tipo (o
// Content-Type), erro (a pessoa sem o Telegram, quando o webhook usa {telegram}: o pedido não vai)}
function webhook_pedidos($w, $texto, $titulo, $imagem = "", $foto = null)
{
    $arquivo = webhook_arquivo($w, $foto);
    $arquivo_tipo = $arquivo !== null ? (string)(($w["tipos"] ?? webhook_tipos([]))[arquivo_familia($arquivo["tipo"])]["valor"] ?? "") : "";
    $partes = [];
    $atual = "";
    foreach (explode("\n\n", $texto) as $bloco) {
        if ($atual !== "" && strlen($atual) + 2 + strlen($bloco) > 3000) {
            $partes[] = $atual;
            $atual = "";
        }
        $atual = $atual === "" ? $bloco : $atual . "\n\n" . $bloco;
    }
    if ($atual !== "") {
        $partes[] = $atual;
    }
    $usa_telegram = webhook_usa($w, "{telegram}");
    $pedidos = [];
    foreach (webhook_pessoas($w) as $pessoa) {
        if ($usa_telegram && $pessoa["telegram"] === "") {
            $pedidos[] = ["pessoa" => $pessoa["login"], "erro" => t("{1} não tem o Telegram em Minha conta", [1 => $pessoa["login"]])];
            continue;
        }
        foreach ($partes as $i => $parte) {
            $com_arquivo = $arquivo !== null && $i === 0;
            $troca = ["{titulo}" => $titulo, "{mensagem}" => $parte, "{imagem}" => (string)$imagem, "{telegram}" => $pessoa["telegram"],
                "{arquivo_tipo}" => $com_arquivo ? $arquivo_tipo : ""];
            $campos = [];
            foreach ($w["campos"] as $c) {
                $quando = $c["quando"] ?? "sempre";
                if ($quando === "sempre" || ($quando === "com_arquivo") === $com_arquivo) {
                    $campos[$c["nome"]] = strtr((string)$c["valor"], $troca);
                }
            }
            $url = strtr((string)$w["url"], array_map("rawurlencode", $troca));
            $corpo = null;
            $tipo = null;
            if ($w["formato"] === "query") {
                $url .= count($campos) > 0 ? (strpos($url, "?") === false ? "?" : "&") . http_build_query($campos) : "";
            } elseif ($w["formato"] === "form") {
                $corpo = http_build_query($campos);
                $tipo = "application/x-www-form-urlencoded";
            } elseif ($w["formato"] === "multipart") {
                [$corpo, $tipo] = multipart_corpo($campos, $com_arquivo ? $w["arquivo_campo"] : null, $com_arquivo ? $arquivo : null);
            } else {
                if (trim((string)$w["corpo_json"]) !== "") {
                    // dentro do JSON, o texto entra já escapado (sem as aspas: o modelo tem as aspas)
                    $corpo = strtr((string)$w["corpo_json"], array_map(function ($v) {
                        return substr((string)json_encode((string)$v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1);
                    }, $troca));
                } else {
                    $corpo = json_encode($campos, JSON_UNESCAPED_UNICODE);
                }
                $tipo = "application/json";
            }
            $pedidos[] = ["pessoa" => $pessoa["login"], "metodo" => $w["metodo"], "url" => $url, "formato" => $w["formato"], "campos" => $campos,
                "arquivo" => $com_arquivo ? $arquivo : null, "arquivo_campo" => $com_arquivo ? $w["arquivo_campo"] : null, "corpo" => $corpo, "tipo" => $tipo, "erro" => null];
        }
    }
    return $pedidos;
}

// A prévia dos pedidos de um webhook para a tela (sem segredos nem a foto): {pessoa, metodo, url, campos [{nome, valor}],
// arquivo ({campo, nome, tipo, tamanho}; null), cabecalhos (os nomes), erro}
function webhook_previa($w, $texto, $titulo, $imagem = "", $foto = null)
{
    return array_map(function ($p) use ($w) {
        if ($p["erro"] !== null) {
            return ["pessoa" => $p["pessoa"], "metodo" => null, "url" => null, "campos" => [], "arquivo" => null, "cabecalhos" => [], "erro" => $p["erro"]];
        }
        return ["pessoa" => $p["pessoa"], "metodo" => $p["metodo"], "url" => $p["url"],
            "campos" => array_map(function ($n, $v) { return ["nome" => (string)$n, "valor" => (string)$v]; }, array_keys($p["campos"]), array_values($p["campos"])),
            "arquivo" => $p["arquivo"] === null ? null : ["campo" => $p["arquivo_campo"], "nome" => $p["arquivo"]["arquivo"], "tipo" => $p["arquivo"]["tipo"], "tamanho" => strlen((string)$p["arquivo"]["dados"])],
            "cabecalhos" => array_column($w["cabecalhos"], "nome"), "erro" => null];
    }, webhook_pedidos($w, $texto, $titulo, $imagem, $foto));
}

// O webhook: manda os pedidos de webhook_pedidos (uma pessoa por vez, cada parte do texto, a foto como arquivo na primeira no
// multipart), com os cabeçalhos guardados (o valor fica cifrado no banco). Vale como enviado com todos os pedidos aceitos (2xx);
// a pessoa sem o Telegram, quando o webhook usa {telegram}, fica de fora e entra no erro
function webhook_enviar($w, $texto, $titulo, $imagem = "", $foto = null)
{
    $cab = [];
    foreach ($w["cabecalhos"] as $c) {
        $cab[] = $c["nome"] . ": " . (string)segredo_abrir($c["valor_cifrado"]);
    }
    $erros = [];
    $enviados = 0;
    foreach (webhook_pedidos($w, $texto, $titulo, $imagem, $foto) as $p) {
        if ($p["erro"] !== null) {
            $erros[] = $p["erro"];
            continue;
        }
        [$codigo, , , $erro] = http_pedido($p["metodo"], $p["url"], $p["tipo"] !== null ? array_merge($cab, ["Content-Type: " . $p["tipo"]]) : $cab, $p["corpo"], null, null, !colecao_do_master());
        if ($codigo < 200 || $codigo >= 300) {
            $erros[] = ($p["pessoa"] !== "" ? $p["pessoa"] . ": " : "") . ($erro !== "" ? $erro : t("o endereço respondeu {1}", [1 => $codigo]));
        } else {
            $enviados++;
        }
    }
    return [count($erros) === 0 && $enviados > 0, implode("; ", array_unique($erros))];
}

// ---------------------------------------------------------------------------------------------------------------------
// O e-mail, só para enviar: SMTP (EMAIL_METODO = "smtp", com SMTP_HOST, SMTP_PORTA, SMTP_SEGURANCA (ssl, tls ou nada),
// SMTP_USUARIO e SMTP_SENHA) ou o mail() do PHP ("mail"). EMAIL_REMETENTE é o From. Com IMAP_HOST (e IMAP_PORTA,
// IMAP_SEGURANCA, IMAP_USUARIO, IMAP_SENHA, IMAP_PASTA_ENVIADOS), cada e-mail enviado ganha uma cópia na pasta Enviados.
// POP3 (POP_HOST, POP_PORTA, POP_SEGURANCA, POP_USUARIO, POP_SENHA) só serve para testar a conta.
// ---------------------------------------------------------------------------------------------------------------------
function cfg_php($nome, $padrao = "")
{
    return defined($nome) ? constant($nome) : $padrao;
}

function email_metodo()
{
    $m = strtolower(trim((string)cfg_php("EMAIL_METODO", "")));
    if ($m === "" && trim((string)cfg_php("SMTP_HOST", "")) !== "") {
        $m = "smtp";
    }
    return in_array($m, ["smtp", "mail"], true) ? $m : null;
}

function email_remetente()
{
    $r = trim((string)cfg_php("EMAIL_REMETENTE", ""));
    return $r !== "" ? $r : trim((string)cfg_php("SMTP_USUARIO", ""));
}

// A conta de envio: por onde um e-mail sai. A do sistema (o config.php) ou a de uma pessoa (o SMTP próprio dela, em Minha
// conta). {proprio, metodo (smtp, mail ou null: desligado), host, porta, seguranca, usuario, senha, remetente}
function email_conta_sistema()
{
    $seg = strtolower(trim((string)cfg_php("SMTP_SEGURANCA", "tls")));
    $seg = $seg === "" ? "nada" : $seg;
    return ["proprio" => false, "metodo" => email_metodo(), "host" => trim((string)cfg_php("SMTP_HOST", "")), "porta" => (int)cfg_php("SMTP_PORTA", $seg === "ssl" ? 465 : 587),
        "seguranca" => $seg, "usuario" => (string)cfg_php("SMTP_USUARIO", ""), "senha" => (string)cfg_php("SMTP_SENHA", ""), "remetente" => email_remetente()];
}

// Uma linha de email_servidor vira a conta de envio (com a senha aberta). interno: se vale um servidor da rede interna (só o
// do master)
function email_servidor_conta($x)
{
    $papel = sem_escopo(function () use ($x) { return valor("SELECT papel FROM usuario WHERE id = ?", [(int)$x["usuario_id"]]); });
    return ["proprio" => true, "metodo" => "smtp", "id" => (int)$x["id"], "nome" => (string)$x["nome"], "padrao" => (int)$x["padrao"] === 1,
        "host" => $x["host"], "porta" => (int)$x["porta"], "seguranca" => $x["seguranca"], "usuario" => (string)($x["usuario"] ?? ""),
        "senha" => $x["senha_cifrada"] !== null && $x["senha_cifrada"] !== "" ? (string)segredo_abrir($x["senha_cifrada"]) : "",
        "remetente" => $x["remetente"], "interno" => $papel === "master"];
}

// Os servidores de e-mail de uma pessoa, o padrão primeiro (as linhas de email_servidor)
function email_servidores($uid)
{
    if (!$uid || !banco_tem_tabela("email_servidor")) {
        return [];
    }
    return sem_escopo(function () use ($uid) { return linhas("SELECT * FROM email_servidor WHERE usuario_id = ? ORDER BY padrao DESC, nome, id", [(int)$uid]); });
}

// O servidor de e-mail padrão de uma pessoa (a conta de envio, com a senha aberta), ou null: os e-mails dela (os convites, o
// Esqueci a senha, os destinos de e-mail das coleções dela que não escolheram outro) saem por ele, senão pelo do sistema
function email_conta_usuario($uid)
{
    $l = email_servidores($uid);
    return count($l) > 0 ? email_servidor_conta($l[0]) : null;
}

// Um servidor de e-mail de uma pessoa pelo número (a conta de envio), ou null (não existe, ou é de outra pessoa)
function email_servidor_de($uid, $id)
{
    foreach (email_servidores($uid) as $x) {
        if ((int)$x["id"] === (int)$id) {
            return email_servidor_conta($x);
        }
    }
    return null;
}

// Por onde sai um destino de e-mail: o servidor que ele escolheu (um do dono da coleção), senão null (o padrão do dono)
function destino_email_conta($dest)
{
    $id = $dest["email"]["servidor_id"] ?? null;
    return $id === null ? null : email_servidor_de(dono_da_colecao(), $id);
}

// Se alguém manda e-mail: o servidor do sistema, ou o servidor de alguma conta (o Esqueci a senha usa o da pessoa)
function email_algum()
{
    return email_metodo() !== null || (banco_tem_tabela("email_servidor") && (int)sem_escopo(function () { return valor("SELECT COUNT(*) FROM email_servidor"); }) > 0);
}

// Uma pessoa com servidores de e-mail tem sempre um padrão (um só): sem nenhum marcado, o primeiro (pelo nome) vira
function email_servidor_padrao_garantir($uid)
{
    sem_escopo(function () use ($uid) {
        if ((int)valor("SELECT COUNT(*) FROM email_servidor WHERE usuario_id = ? AND padrao = 1", [(int)$uid]) === 0) {
            $primeiro = valor("SELECT id FROM email_servidor WHERE usuario_id = ? ORDER BY nome, id LIMIT 1", [(int)$uid]);
            if ($primeiro !== null) {
                sql("UPDATE email_servidor SET padrao = 1 WHERE id = ?", [(int)$primeiro]);
            }
        }
    });
}

// Um servidor de e-mail para a tela (sem a senha): {id, nome, padrao, host, porta, seguranca, usuario, senha_definida, remetente}
function email_servidor_api($c)
{
    return ["id" => $c["id"], "nome" => $c["nome"], "padrao" => $c["padrao"], "host" => $c["host"], "porta" => $c["porta"], "seguranca" => $c["seguranca"],
        "usuario" => $c["usuario"] !== "" ? $c["usuario"] : null, "senha_definida" => $c["senha"] !== "", "remetente" => $c["remetente"]];
}

// Os servidores de e-mail de uma pessoa para a tela, o padrão primeiro
function email_servidores_api($uid)
{
    return array_map(function ($x) { return email_servidor_api(email_servidor_conta($x)); }, email_servidores($uid));
}

// O servidor padrão para a tela (recurso=conta, smtp: o formato de antes da v72, um só): {proprio, host, porta, seguranca,
// usuario, senha_definida, remetente, sistema_configurado} (sem nenhum: proprio falso e o resto null)
function smtp_proprio_api($uid)
{
    $c = email_conta_usuario($uid);
    return ["proprio" => $c !== null, "host" => $c["host"] ?? null, "porta" => $c["porta"] ?? null, "seguranca" => $c["seguranca"] ?? null,
        "usuario" => $c !== null ? $c["usuario"] : null, "senha_definida" => $c !== null ? $c["senha"] !== "" : null, "remetente" => $c["remetente"] ?? null,
        "sistema_configurado" => email_metodo() !== null];
}

// Abre a conexão do SMTP de uma conta de envio (a própria de quem não é master só vai a servidores da internet)
function smtp_abrir($c)
{
    if (!empty($c["proprio"]) && empty($c["interno"])) {
        [$erro] = host_externo($c["host"]);
        if ($erro !== "") {
            email_registro($erro);
            throw new RuntimeException($erro);
        }
    }
    return socket_abrir($c["host"], $c["porta"], $c["seguranca"]);
}

// Por onde sai o e-mail de uma pessoa: o SMTP próprio dela, senão o do sistema
function email_conta($uid = null)
{
    return email_conta_usuario($uid) ?? email_conta_sistema();
}

// O dono da coleção de agora (os destinos de e-mail dela saem pelo SMTP dele, quando ele tem um)
function dono_da_colecao()
{
    $c = (int)colecao_atual();
    return $c > 0 ? (int)sem_escopo(function () use ($c) { return valor("SELECT dono_id FROM colecao WHERE id = ?", [$c]); }) : 0;
}

// A mensagem MIME (texto, UTF-8, em base64), de $de (vazio: o remetente do sistema): [cabeçalhos para o mail(), a mensagem inteira].
// $foto (destino_foto): a foto do relógio anexada, numa mensagem multipart/mixed (o texto e a foto)
function email_mensagem($para, $assunto, $texto, $de = "", $foto = null)
{
    $de = $de !== "" ? $de : email_remetente();
    $dominio = strpos($de, "@") !== false ? substr($de, strpos($de, "@") + 1) : "relojoeiro";
    $cab = ["From: " . $de, "MIME-Version: 1.0", "Content-Type: text/plain; charset=UTF-8", "Content-Transfer-Encoding: base64",
        "Date: " . date("r"), "Message-ID: <" . bin2hex(random_bytes(12)) . "@" . $dominio . ">"];
    $assunto_c = "=?UTF-8?B?" . base64_encode($assunto) . "?=";
    $corpo = rtrim(chunk_split(base64_encode(str_replace("\n", "\r\n", str_replace("\r\n", "\n", $texto))), 76, "\r\n"));
    if ($foto !== null) {
        $limite = "relojoeiro-" . bin2hex(random_bytes(10));
        $cab[2] = "Content-Type: multipart/mixed; boundary=\"" . $limite . "\"";
        unset($cab[3]);
        $cab = array_values($cab);
        $nome = "=?UTF-8?B?" . base64_encode($foto["arquivo"]) . "?=";
        $corpo = "--" . $limite . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $corpo . "\r\n"
            . "--" . $limite . "\r\nContent-Type: " . $foto["tipo"] . "; name=\"" . $nome . "\"\r\nContent-Transfer-Encoding: base64\r\n"
            . "Content-Disposition: inline; filename=\"" . $nome . "\"\r\n\r\n" . rtrim(chunk_split(base64_encode($foto["dados"]), 76, "\r\n")) . "\r\n"
            . "--" . $limite . "--";
    }
    $inteira = implode("\r\n", array_merge(["To: " . $para, "Subject: " . $assunto_c], $cab)) . "\r\n\r\n" . $corpo . "\r\n";
    return [$cab, $assunto_c, $corpo, $inteira];
}

// Manda um e-mail (para: um ou mais endereços, separados por vírgula), pela conta de envio $conta (um servidor escolhido:
// email_servidor_de) ou, sem ela, pela de $uid (o servidor padrão dele, senão o do sistema; sem $uid, o do sistema): [ok, o
// erro]. $foto (destino_foto): a foto do relógio, anexada
function email_enviar($para, $assunto, $texto, $uid = null, $foto = null, $conta = null)
{
    $c = $conta ?? email_conta($uid);
    $metodo = $c["metodo"];
    if ($metodo === null) {
        return [false, t("o envio de e-mail não está configurado (EMAIL_METODO no config.php, ou o servidor próprio em Minha conta)")];
    }
    $lista = array_values(array_filter(array_map("trim", explode(",", (string)$para)), function ($x) { return filter_var($x, FILTER_VALIDATE_EMAIL) !== false; }));
    if (count($lista) === 0 || $c["remetente"] === "") {
        return [false, count($lista) === 0 ? t("nenhum endereço válido em {1}", [1 => $para]) : t("falta o remetente (EMAIL_REMETENTE)")];
    }
    [$cab, $assunto_c, $corpo, $inteira] = email_mensagem(implode(", ", $lista), $assunto, $texto, $c["remetente"], $foto);
    if ($metodo === "mail") {
        $ok = @mail(implode(", ", $lista), $assunto_c, $corpo, implode("\r\n", $cab));
        $res = [$ok, $ok ? "" : t("o mail() do PHP recusou (confira o sendmail do servidor)")];
    } else {
        $res = smtp_enviar($lista, $inteira, $c);
    }
    // a cópia em Enviados (o IMAP do config.php) só vale para o servidor do sistema
    if ($res[0] && !$c["proprio"] && trim((string)cfg_php("IMAP_HOST", "")) !== "") {
        // a cópia em Enviados não muda o resultado do envio
        imap_guardar($inteira);
    }
    return $res;
}

// O registro da conversa com os servidores de e-mail, só durante o teste (email_testar liga): cada linha que vai ("> ") e
// que volta ("< "), sem a senha nem o usuário em base64 (no lugar deles, a descrição)
function email_registro($linha)
{
    if (is_array($GLOBALS["EMAIL_REGISTRO"] ?? null)) {
        foreach (preg_split("/\r?\n/", rtrim((string)$linha)) as $l) {
            $GLOBALS["EMAIL_REGISTRO"][] = $l;
        }
    }
}

// Uma conversa de linha em linha com um servidor (SMTP, IMAP, POP): abre a conexão (ssl: TLS desde o começo)
function socket_abrir($host, $porta, $seguranca)
{
    $erro = "";
    $n = 0;
    email_registro(t("Conectando em {1}:{2} ({3})...", [1 => $host, 2 => (int)$porta, 3 => $seguranca === "ssl" ? t("SSL desde o começo") : ($seguranca === "tls" ? t("STARTTLS depois de conectar") : t("sem criptografia"))]));
    if (trim((string)$host) === "") {
        throw new RuntimeException(t("falta o endereço do servidor (o *_HOST do config.php)"));
    }
    if ($seguranca !== "" && $seguranca !== "nada" && !extension_loaded("openssl")) {
        throw new RuntimeException(t("o PHP do servidor não tem a extensão openssl, que o SSL e o TLS precisam"));
    }
    $s = @stream_socket_client(($seguranca === "ssl" ? "ssl://" : "tcp://") . $host . ":" . (int)$porta, $n, $erro, 15);
    if (!$s) {
        email_registro(t("Não conectou: {1}", [1 => $erro !== "" ? $erro : t("sem resposta")]));
        throw new RuntimeException(t("não conectou em {1}:{2} ({3})", [1 => $host, 2 => $porta, 3 => $erro]));
    }
    email_registro(t("Conectou."));
    stream_set_timeout($s, 20);
    return $s;
}

// A resposta SMTP (as linhas até a que não tem hífen depois do código): [código, texto]
function smtp_ler($s)
{
    $texto = "";
    while (($l = fgets($s, 2048)) !== false) {
        $texto .= $l;
        if (strlen($l) < 4 || $l[3] !== "-") {
            break;
        }
    }
    return [(int)substr($texto, 0, 3), trim($texto)];
}

// $mostrar: o que vai para o registro no lugar do comando (o usuário e a senha em base64 não aparecem)
function smtp_comando($s, $cmd, $espera, $mostrar = null)
{
    if ($cmd !== null) {
        email_registro("> " . ($mostrar ?? $cmd));
        fwrite($s, $cmd . "\r\n");
    }
    [$c, $t] = smtp_ler($s);
    email_registro($t !== "" ? preg_replace("/^/m", "< ", $t) : "< " . t("(sem resposta)"));
    if (!in_array($c, (array)$espera, true)) {
        throw new RuntimeException(t("o servidor de e-mail recusou ({1})", [1 => $t !== "" ? $t : t("sem resposta")]));
    }
    return $t;
}

// O SMTP: EHLO, STARTTLS (tls), AUTH LOGIN (com usuário), MAIL FROM, RCPT TO, DATA
function smtp_enviar($para, $mensagem, $c = null)
{
    $c = $c ?? email_conta_sistema();
    $seg = $c["seguranca"];
    try {
        $s = smtp_abrir($c);
        smtp_comando($s, null, 220);
        $eu = gethostname() ?: "relojoeiro";
        smtp_comando($s, "EHLO " . $eu, 250);
        if ($seg === "tls") {
            smtp_comando($s, "STARTTLS", 220);
            if (!@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException(t("o TLS do servidor de e-mail falhou"));
            }
            email_registro(t("TLS ligado."));
            smtp_comando($s, "EHLO " . $eu, 250);
        }
        $u = $c["usuario"];
        if ($u !== "") {
            smtp_comando($s, "AUTH LOGIN", 334);
            smtp_comando($s, base64_encode($u), 334, t("(o usuário {1}, em base64)", [1 => $u]));
            smtp_comando($s, base64_encode($c["senha"]), 235, t("(a senha, em base64)"));
        }
        smtp_comando($s, "MAIL FROM:<" . $c["remetente"] . ">", 250);
        foreach ($para as $p) {
            smtp_comando($s, "RCPT TO:<" . $p . ">", [250, 251]);
        }
        smtp_comando($s, "DATA", 354);
        // as linhas que começam com ponto ganham outro (o fim do DATA é uma linha só com o ponto)
        email_registro("> " . t("(a mensagem, {1} bytes)", [1 => strlen($mensagem)]));
        fwrite($s, preg_replace("/^\\./m", "..", $mensagem) . "\r\n.\r\n");
        smtp_comando($s, null, 250);
        fwrite($s, "QUIT\r\n");
        fclose($s);
        return [true, ""];
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    }
}

// O IMAP: guarda uma cópia na pasta Enviados (IMAP_PASTA_ENVIADOS, padrão "Sent"); sem erro para quem chama: [ok, erro]
function imap_guardar($mensagem, $so_testar = false)
{
    $seg = strtolower((string)cfg_php("IMAP_SEGURANCA", "ssl"));
    try {
        $s = socket_abrir((string)cfg_php("IMAP_HOST", ""), (int)cfg_php("IMAP_PORTA", $seg === "ssl" ? 993 : 143), $seg);
        $ler = function ($tag) use ($s) {
            $tudo = "";
            while (($l = fgets($s, 4096)) !== false) {
                $tudo .= $l;
                if ($tag === null || strpos($l, $tag . " ") === 0 || ($tag === "+" && $l[0] === "+")) {
                    break;
                }
            }
            email_registro($tudo !== "" ? preg_replace("/^/m", "< ", rtrim($tudo)) : "< " . t("(sem resposta)"));
            return $tudo;
        };
        $ler(null);
        if ($seg === "tls") {
            email_registro("> a0 STARTTLS");
            fwrite($s, "a0 STARTTLS\r\n");
            $ler("a0");
            if (!@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException(t("o TLS do IMAP falhou"));
            }
            email_registro(t("TLS ligado."));
        }
        $q = function ($x) { return "\"" . addcslashes((string)$x, "\"\\") . "\""; };
        email_registro("> a1 LOGIN " . $q(cfg_php("IMAP_USUARIO", cfg_php("SMTP_USUARIO", ""))) . " " . t("(a senha)"));
        fwrite($s, "a1 LOGIN " . $q(cfg_php("IMAP_USUARIO", cfg_php("SMTP_USUARIO", ""))) . " " . $q(cfg_php("IMAP_SENHA", cfg_php("SMTP_SENHA", ""))) . "\r\n");
        if (strpos($ler("a1"), "a1 OK") === false) {
            throw new RuntimeException(t("o IMAP recusou o login"));
        }
        if ($so_testar) {
            // o teste confere também que a pasta Enviados existe (sem guardar nada)
            email_registro("> a2 STATUS " . $q(cfg_php("IMAP_PASTA_ENVIADOS", "Sent")) . " (MESSAGES)");
            fwrite($s, "a2 STATUS " . $q(cfg_php("IMAP_PASTA_ENVIADOS", "Sent")) . " (MESSAGES)\r\n");
            if (strpos($ler("a2"), "a2 OK") === false) {
                throw new RuntimeException(t("o IMAP não achou a pasta {1} (IMAP_PASTA_ENVIADOS)", [1 => cfg_php("IMAP_PASTA_ENVIADOS", "Sent")]));
            }
        } else {
            email_registro("> a2 APPEND " . $q(cfg_php("IMAP_PASTA_ENVIADOS", "Sent")) . " " . t("(a mensagem, {1} bytes)", [1 => strlen($mensagem)]));
            fwrite($s, "a2 APPEND " . $q(cfg_php("IMAP_PASTA_ENVIADOS", "Sent")) . " (\\Seen) {" . strlen($mensagem) . "}\r\n");
            if (strpos($ler("+"), "+") !== 0) {
                throw new RuntimeException(t("o IMAP não aceitou a cópia em Enviados"));
            }
            fwrite($s, $mensagem . "\r\n");
            if (strpos($ler("a2"), "a2 OK") === false) {
                throw new RuntimeException(t("o IMAP não guardou a cópia em Enviados"));
            }
        }
        email_registro("> a3 LOGOUT");
        fwrite($s, "a3 LOGOUT\r\n");
        fclose($s);
        return [true, ""];
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    }
}

// O POP3: só o teste da conta (USER e PASS)
function pop_testar()
{
    $seg = strtolower((string)cfg_php("POP_SEGURANCA", "ssl"));
    try {
        $s = socket_abrir((string)cfg_php("POP_HOST", ""), (int)cfg_php("POP_PORTA", $seg === "ssl" ? 995 : 110), $seg);
        $ok = function () use ($s) {
            $l = (string)fgets($s, 2048);
            email_registro("< " . ($l !== "" ? rtrim($l) : t("(sem resposta)")));
            if (strpos($l, "+OK") !== 0) {
                throw new RuntimeException(t("o POP recusou ({1})", [1 => trim($l)]));
            }
        };
        $ok();
        email_registro("> USER " . cfg_php("POP_USUARIO", ""));
        fwrite($s, "USER " . cfg_php("POP_USUARIO", "") . "\r\n");
        $ok();
        email_registro("> PASS " . t("(a senha)"));
        fwrite($s, "PASS " . cfg_php("POP_SENHA", "") . "\r\n");
        $ok();
        email_registro("> QUIT");
        fwrite($s, "QUIT\r\n");
        fclose($s);
        return [true, ""];
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    }
}

// A configuração do e-mail como o sistema a lê do config.php (o master, em Minha conta › Servidor de e-mail): o método, o
// remetente, o SMTP, o IMAP e o POP (as senhas só como "definida" ou não) e os problemas achados sem conectar em nada
function email_config_resumo()
{
    $seg = function ($c, $padrao) {
        $v = strtolower(trim((string)cfg_php($c, $padrao)));
        return $v === "" ? "nada" : $v;
    };
    $metodo_cfg = trim((string)cfg_php("EMAIL_METODO", ""));
    $smtp_seg = $seg("SMTP_SEGURANCA", "tls");
    $r = ["metodo" => email_metodo(), "email_metodo" => defined("EMAIL_METODO") ? $metodo_cfg : null, "remetente" => email_remetente(),
        "smtp" => ["host" => trim((string)cfg_php("SMTP_HOST", "")), "porta" => (int)cfg_php("SMTP_PORTA", $smtp_seg === "ssl" ? 465 : 587), "seguranca" => $smtp_seg,
            "usuario" => (string)cfg_php("SMTP_USUARIO", ""), "senha" => (string)cfg_php("SMTP_SENHA", "") !== ""],
        "imap" => null, "pop" => null, "openssl" => extension_loaded("openssl"), "mail" => function_exists("mail"), "problemas" => []];
    if (trim((string)cfg_php("IMAP_HOST", "")) !== "") {
        $s = $seg("IMAP_SEGURANCA", "ssl");
        $r["imap"] = ["host" => trim((string)cfg_php("IMAP_HOST", "")), "porta" => (int)cfg_php("IMAP_PORTA", $s === "ssl" ? 993 : 143), "seguranca" => $s,
            "usuario" => (string)cfg_php("IMAP_USUARIO", cfg_php("SMTP_USUARIO", "")), "senha" => (string)cfg_php("IMAP_SENHA", cfg_php("SMTP_SENHA", "")) !== "",
            "pasta" => (string)cfg_php("IMAP_PASTA_ENVIADOS", "Sent")];
    }
    if (trim((string)cfg_php("POP_HOST", "")) !== "") {
        $s = $seg("POP_SEGURANCA", "ssl");
        $r["pop"] = ["host" => trim((string)cfg_php("POP_HOST", "")), "porta" => (int)cfg_php("POP_PORTA", $s === "ssl" ? 995 : 110), "seguranca" => $s,
            "usuario" => (string)cfg_php("POP_USUARIO", ""), "senha" => (string)cfg_php("POP_SENHA", "") !== ""];
    }
    $p = [];
    if ($metodo_cfg !== "" && !in_array(strtolower($metodo_cfg), ["smtp", "mail"], true)) {
        $p[] = t("EMAIL_METODO = \"{1}\" não vale: use \"smtp\" ou \"mail\".", [1 => $metodo_cfg]);
    } elseif ($r["metodo"] === null) {
        $p[] = t("O envio de e-mail está desligado: falta o EMAIL_METODO (\"smtp\" ou \"mail\") no config.php.");
    }
    if ($r["metodo"] !== null) {
        if ($r["remetente"] === "") {
            $p[] = t("Falta o remetente: o EMAIL_REMETENTE (ou o SMTP_USUARIO, se for um e-mail).");
        } elseif (filter_var($r["remetente"], FILTER_VALIDATE_EMAIL) === false) {
            $p[] = t("O remetente \"{1}\" não é um e-mail: ponha um EMAIL_REMETENTE.", [1 => $r["remetente"]]);
        }
    }
    if ($r["metodo"] === "smtp") {
        if ($r["smtp"]["host"] === "") {
            $p[] = t("Falta o SMTP_HOST (o servidor de envio, como smtp.gmail.com).");
        }
        if (!lista_fixa_tem("email_seguranca", $smtp_seg)) {
            $p[] = t("SMTP_SEGURANCA = \"{1}\" não vale: use \"ssl\" (porta 465), \"tls\" (porta 587) ou \"\" (sem criptografia).", [1 => $smtp_seg]);
        } elseif ($smtp_seg === "ssl" && $r["smtp"]["porta"] === 587) {
            $p[] = t("A porta 587 costuma ser a do \"tls\" (STARTTLS); com \"ssl\", a porta costuma ser a 465.");
        } elseif ($smtp_seg === "tls" && $r["smtp"]["porta"] === 465) {
            $p[] = t("A porta 465 costuma ser a do \"ssl\"; com \"tls\" (STARTTLS), a porta costuma ser a 587.");
        }
        if ($r["smtp"]["usuario"] !== "" && !$r["smtp"]["senha"]) {
            $p[] = t("O SMTP_USUARIO está definido, mas a SMTP_SENHA está vazia.");
        }
        if ($smtp_seg !== "nada" && !$r["openssl"]) {
            $p[] = t("O PHP do servidor não tem a extensão openssl, que o SSL e o TLS precisam.");
        }
    }
    if ($r["metodo"] === "mail" && !$r["mail"]) {
        $p[] = t("O mail() do PHP está desligado neste servidor (disable_functions): use o EMAIL_METODO \"smtp\".");
    }
    $r["problemas"] = $p;
    return $r;
}

// O teste da configuração do e-mail (o master, em Minha conta › Servidor de e-mail): conecta e entra no SMTP (sem mandar
// nada), no IMAP (e confere a pasta Enviados) e no POP, e, com $para, manda um e-mail de teste. {metodo, remetente, smtp,
// imap, pop, envio (cada um null ou {ok, erro}), registro (a conversa com os servidores, sem as senhas), config}
function email_testar($para = "", $uid = null, $conta = null)
{
    $GLOBALS["EMAIL_REGISTRO"] = [];
    // com $conta, aquele servidor; com $uid, o padrão da pessoa (só ele e o envio; o IMAP e o POP são do sistema)
    $c = $conta ?? (($uid ? email_conta_usuario($uid) : null) ?? email_conta_sistema());
    $res = ["metodo" => $c["metodo"], "remetente" => $c["remetente"], "smtp" => null, "imap" => null, "pop" => null, "envio" => null];
    if ($res["metodo"] === "smtp") {
        // só a conexão e o login, sem mandar nada
        email_registro("— SMTP —");
        try {
            $seg = $c["seguranca"];
            $s = smtp_abrir($c);
            smtp_comando($s, null, 220);
            smtp_comando($s, "EHLO relojoeiro", 250);
            if ($seg === "tls") {
                smtp_comando($s, "STARTTLS", 220);
                if (!@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException(t("o TLS do servidor de e-mail falhou (o certificado do servidor, ou a porta errada)"));
                }
                email_registro(t("TLS ligado."));
                smtp_comando($s, "EHLO relojoeiro", 250);
            }
            if ($c["usuario"] !== "") {
                smtp_comando($s, "AUTH LOGIN", 334);
                smtp_comando($s, base64_encode($c["usuario"]), 334, t("(o usuário {1}, em base64)", [1 => $c["usuario"]]));
                smtp_comando($s, base64_encode($c["senha"]), 235, t("(a senha, em base64)"));
            }
            email_registro("> QUIT");
            fwrite($s, "QUIT\r\n");
            fclose($s);
            $res["smtp"] = ["ok" => true, "erro" => null];
        } catch (Throwable $e) {
            $res["smtp"] = ["ok" => false, "erro" => $e->getMessage()];
        }
    }
    if (!$c["proprio"] && trim((string)cfg_php("IMAP_HOST", "")) !== "") {
        email_registro("— IMAP —");
        [$ok, $erro] = imap_guardar("", true);
        $res["imap"] = ["ok" => $ok, "erro" => $erro !== "" ? $erro : null];
    }
    if (!$c["proprio"] && trim((string)cfg_php("POP_HOST", "")) !== "") {
        email_registro("— POP —");
        [$ok, $erro] = pop_testar();
        $res["pop"] = ["ok" => $ok, "erro" => $erro !== "" ? $erro : null];
    }
    if ($para !== "") {
        email_registro("— " . t("envio para {1}", [1 => $para]) . " —");
        if ($res["metodo"] === "mail") {
            email_registro(t("Pelo mail() do PHP (o sendmail do servidor): o PHP só diz se aceitou a mensagem, não se ela chegou."));
        }
        [$ok, $erro] = email_enviar($para, t("Relojoeiro: teste do e-mail"), t("Este é um e-mail de teste do Relojoeiro, enviado em {1} pelo método {2}, de {3}. Se chegou, o envio está funcionando.",
            [1 => date("d/m/Y H:i:s"), 2 => $res["metodo"], 3 => $c["remetente"]]), $uid, null, $c);
        $res["envio"] = ["ok" => $ok, "erro" => $erro !== "" ? $erro : null];
        email_registro($ok ? t("O servidor aceitou a mensagem. Confira a caixa de entrada (e a de spam) de {1}.", [1 => $para]) : t("Não foi: {1}", [1 => $erro]));
    }
    $res["registro"] = $GLOBALS["EMAIL_REGISTRO"];
    $GLOBALS["EMAIL_REGISTRO"] = null;
    $res["config"] = $c["proprio"] ? null : email_config_resumo();
    return $res;
}

// ---------------------------------------------------------------------------------------------------------------------
// O Web Push (RFC 8030, 8291 e 8292): as chaves VAPID do config.php (VAPID_PUBLICA e VAPID_PRIVADA, em base64url; o
// recurso=conta, acao=vapid_gerar, gera um par) e VAPID_ASSUNTO (mailto: ou o endereço do sistema). A mensagem vai cifrada
// (aes128gcm) para cada aparelho inscrito do usuário; o aparelho que o serviço disser que não existe mais sai da lista.
// ---------------------------------------------------------------------------------------------------------------------
function b64url($x)
{
    return rtrim(strtr(base64_encode($x), "+/", "-_"), "=");
}

function b64url_ler($x)
{
    return (string)base64_decode(strtr((string)$x, "-_", "+/") . str_repeat("=", (4 - strlen((string)$x) % 4) % 4));
}

function vapid_configurado()
{
    return strlen(b64url_ler(cfg_php("VAPID_PUBLICA", ""))) === 65 && strlen(b64url_ler(cfg_php("VAPID_PRIVADA", ""))) === 32;
}

// Um par novo de chaves VAPID (P-256): {publica, privada}, em base64url
function vapid_gerar()
{
    $k = openssl_pkey_new(["curve_name" => "prime256v1", "private_key_type" => OPENSSL_KEYTYPE_EC]);
    $d = openssl_pkey_get_details($k)["ec"];
    return ["publica" => b64url("\x04" . str_pad($d["x"], 32, "\0", STR_PAD_LEFT) . str_pad($d["y"], 32, "\0", STR_PAD_LEFT)),
        "privada" => b64url(str_pad($d["d"], 32, "\0", STR_PAD_LEFT))];
}

// A chave privada P-256 (d e o ponto público) em PEM, para o openssl
function ec_pem_privada($d, $publica)
{
    $der = "\x30\x77\x02\x01\x01\x04\x20" . $d . "\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07\xa1\x44\x03\x42\x00" . $publica;
    return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
}

// A chave pública P-256 (o ponto, 65 bytes) em PEM
function ec_pem_publica($publica)
{
    $der = "\x30\x59\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07\x03\x42\x00" . $publica;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

// A assinatura ES256 (o JWT do VAPID): a do openssl vem em DER; o JWT quer r||s, 32 bytes cada
function es256_assinar($texto)
{
    $chave = openssl_pkey_get_private(ec_pem_privada(b64url_ler(VAPID_PRIVADA), b64url_ler(VAPID_PUBLICA)));
    $der = "";
    openssl_sign($texto, $der, $chave, OPENSSL_ALGO_SHA256);
    $p = 3 + (ord($der[1]) & 0x80 ? (ord($der[1]) & 0x7f) : 0);
    $len_r = ord($der[$p]);
    $r = substr($der, $p + 1, $len_r);
    $p += 1 + $len_r + 1;
    $s = substr($der, $p + 1, ord($der[$p]));
    $pad = function ($x) { return str_pad(ltrim($x, "\0"), 32, "\0", STR_PAD_LEFT); };
    return $pad($r) . $pad($s);
}

// Cifra a mensagem para um aparelho (aes128gcm, RFC 8291): o corpo do pedido
function webpush_cifrar($texto, $p256dh, $auth)
{
    $ua = b64url_ler($p256dh);
    $segredo = b64url_ler($auth);
    $k = openssl_pkey_new(["curve_name" => "prime256v1", "private_key_type" => OPENSSL_KEYTYPE_EC]);
    $det = openssl_pkey_get_details($k)["ec"];
    $as = "\x04" . str_pad($det["x"], 32, "\0", STR_PAD_LEFT) . str_pad($det["y"], 32, "\0", STR_PAD_LEFT);
    $compartilhado = openssl_pkey_derive(openssl_pkey_get_public(ec_pem_publica($ua)), $k, 32);
    $ikm = hash_hkdf("sha256", (string)$compartilhado, 32, "WebPush: info\0" . $ua . $as, $segredo);
    $sal = random_bytes(16);
    $cek = hash_hkdf("sha256", $ikm, 16, "Content-Encoding: aes128gcm\0", $sal);
    $nonce = hash_hkdf("sha256", $ikm, 12, "Content-Encoding: nonce\0", $sal);
    $tag = "";
    $cifrado = openssl_encrypt($texto . "\x02", "aes-128-gcm", $cek, OPENSSL_RAW_DATA, $nonce, $tag);
    return $sal . pack("N", 4096) . chr(65) . $as . $cifrado . $tag;
}

// Manda uma notificação para um aparelho: o código da resposta do serviço de push. $imagem: o link público da foto do relógio
// (a notificação mostra a imagem grande, onde o aparelho sabe mostrar)
function webpush_mandar($inscricao, $titulo, $texto, $imagem = null)
{
    $partes = parse_url($inscricao["endpoint"]);
    $aud = ($partes["scheme"] ?? "https") . "://" . ($partes["host"] ?? "") . (isset($partes["port"]) ? ":" . $partes["port"] : "");
    $assunto = trim((string)cfg_php("VAPID_ASSUNTO", ""));
    $jwt_cab = b64url(json_encode(["typ" => "JWT", "alg" => "ES256"]));
    $jwt_corpo = b64url(json_encode(["aud" => $aud, "exp" => time() + 12 * 3600, "sub" => $assunto !== "" ? $assunto : "mailto:relojoeiro@localhost"]));
    $jwt = $jwt_cab . "." . $jwt_corpo . "." . b64url(es256_assinar($jwt_cab . "." . $jwt_corpo));
    $corpo = webpush_cifrar(json_encode(webpush_conteudo($titulo, $texto, $imagem), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $inscricao["p256dh"], $inscricao["auth"]);
    [$codigo] = http_pedido("POST", $inscricao["endpoint"], ["TTL: 86400", "Urgency: normal", "Content-Encoding: aes128gcm", "Content-Type: application/octet-stream",
        "Authorization: vapid t=" . $jwt . ", k=" . VAPID_PUBLICA], $corpo, null, null, true);
    return $codigo;
}

// O que vai cifrado para o aparelho (o sw.js mostra): {titulo, texto, link (o que abre no clique), imagem (o link da foto; só
// quando há)}
function webpush_conteudo($titulo, $texto, $imagem = null)
{
    $c = ["titulo" => $titulo, "texto" => $texto, "link" => url_do_sistema() !== "" ? url_do_sistema() . "/index.php" : ""];
    if ($imagem !== null && $imagem !== "") {
        $c["imagem"] = $imagem;
    }
    return $c;
}

// Manda para todos os aparelhos de um usuário: [ok (algum chegou), o erro]. $imagem: o link da foto do relógio (ou null)
function webpush_enviar_usuario($usuario_id, $titulo, $texto, $imagem = null)
{
    if (!vapid_configurado()) {
        return [false, t("o Web Push não está configurado (VAPID_PUBLICA e VAPID_PRIVADA no config.php)")];
    }
    $aparelhos = sem_escopo(function () use ($usuario_id) { return linhas("SELECT * FROM push_inscricao WHERE usuario_id = ?", [(int)$usuario_id]); });
    if (count($aparelhos) === 0) {
        return [false, t("nenhum aparelho inscrito (ligue as notificações em Minha conta)")];
    }
    $chegou = 0;
    $erro = "";
    foreach ($aparelhos as $a) {
        $codigo = webpush_mandar($a, $titulo, mb_substr($texto, 0, 3000), $imagem);
        if ($codigo >= 200 && $codigo < 300) {
            $chegou++;
        } elseif ($codigo === 404 || $codigo === 410) {
            // o aparelho saiu (desinstalou, cancelou): sai da lista
            sem_escopo(function () use ($a) { sql("DELETE FROM push_inscricao WHERE id = ?", [(int)$a["id"]]); });
        } else {
            $erro = t("o serviço de push respondeu {1}", [1 => $codigo]);
        }
    }
    return [$chegou > 0, $chegou > 0 ? "" : ($erro !== "" ? $erro : t("nenhum aparelho recebeu"))];
}

// ---------------------------------------------------------------------------------------------------------------------
// As agendas da coleção
// ---------------------------------------------------------------------------------------------------------------------
function agendas($recarregar = false)
{
    static $cache = [];
    $c = (int)colecao_atual();
    if ($recarregar || !isset($cache[$c])) {
        $res = [];
        foreach (linhas("SELECT * FROM agenda ORDER BY nome, id") as $a) {
            $id = (int)$a["id"];
            $x = ["id" => $id, "nome" => $a["nome"], "tipo" => $a["tipo"], "ativa" => (int)$a["ativa"] === 1, "janela_dias" => (int)$a["janela_dias"],
                "modelo" => $a["modelo"], "idioma" => $a["idioma"], "fuso" => $a["fuso"] ?? null, "teste_id" => $a["teste_id"], "avisos" => []];
            foreach (linhas("SELECT tipo_aviso, envia, modelo_proprio FROM agenda_aviso WHERE agenda_id = ?", [$id]) as $t) {
                $x["avisos"][$t["tipo_aviso"]] = ["envia" => (int)$t["envia"] === 1, "modelo" => $t["modelo_proprio"]];
            }
            foreach (linhas("SELECT evento_id, envia FROM agenda_evento WHERE agenda_id = ?", [$id]) as $t) {
                $x["avisos"]["ev" . (int)$t["evento_id"]] = ["envia" => (int)$t["envia"] === 1, "modelo" => null];
            }
            $sub = ["google" => "agenda_google", "caldav" => "agenda_caldav", "outlook" => "agenda_outlook", "ics" => "agenda_ics"][$a["tipo"]];
            $x[$a["tipo"]] = linha("SELECT * FROM " . $sub . " WHERE agenda_id = ?", [$id]) ?? [];
            $x["sincronizados"] = (int)valor("SELECT COUNT(*) FROM agenda_sincronizado WHERE agenda_id = ?", [$id]);
            $res[$id] = $x;
        }
        $cache[$c] = $res;
    }
    return $cache[$c];
}

// O que tem de estar numa agenda, de hoje até o fim da janela dela (janela_dias), só os tipos que ela recebe: os avisos
// dos relógios disponíveis que não estão com uma sessão aberta à mão (carregando: a data andaria a cada conta; volta quando
// a sessão fechar), no horário da manhã do dia previsto (vencido: hoje) — a rotina (agenda "janela" no aviso) só dentro
// da janela, a manutenção ("sempre") em qualquer data; o relógio do dia e a véspera, a partir do plano; e as ocorrências
// dos eventos personalizados. Cada item: chave (a mesma enquanto nada mudar), data, hora, momento (o instante previsto),
// tipo, relogio_id, relogio, fazer e motivo.
function agenda_desejada($hoje, $ag)
{
    $lista = [];
    $quer = function ($tipo) use ($ag) { return alvo_envia($ag, $tipo); };
    $janela = max(0, (int)$ag["janela_dias"]);
    $limite = $hoje->modify("+" . $janela . " days")->format("Y-m-d");
    $manha = cfg("horario_manha") !== "" ? cfg("horario_manha") : "06:30";
    foreach (linhas("SELECT * FROM relogio WHERE disponivel = 1 ORDER BY nome") as $r) {
        if (valor("SELECT l.id FROM lancamento l JOIN lancamento_tipo t ON t.id = l.tipo_id WHERE l.relogio_id = ? AND t.formato = 'sessao' AND l.fim IS NULL LIMIT 1", [(int)$r["id"]]) === null) {
            foreach (avisos_do_relogio($r, time()) as $a) {
                $data = max($hoje->format("Y-m-d"), substr($a["data"], 0, 10));
                if ($quer($a["identificador"]) && ($a["agenda"] === "sempre" || $data <= $limite)) {
                    // o motivo: o texto do aviso, com o "quando" contado do começo do evento (não muda a cada sincronização)
                    $falta = (strtotime($a["data"]) - strtotime($data . " " . $manha)) / 86400;
                    $quando = duracao_texto($falta) === "" ? t("agora") : ($falta >= 0 ? t("em {1}", [1 => duracao_texto($falta)]) : t("há {1}", [1 => duracao_texto($falta)]));
                    $lista[] = ["chave" => $a["identificador"] . ":" . $r["id"] . ":" . $data, "data" => $data, "hora" => $manha, "momento" => $a["data"],
                        "tipo" => $a["identificador"], "relogio_id" => (int)$r["id"], "relogio" => $r["nome"], "fazer" => $a["nome"],
                        "motivo" => str_replace(["{relogio}", "{data}", "{quando}"], [$r["nome"], data_txt(strtotime($a["data"]), true), $quando], $a["modelo"])];
                }
            }
        }
    }
    // o relógio do dia (o primeiro dia de cada vez que ele entra) e a véspera, a partir do plano
    $anterior = 0;
    foreach (rodizio_ativo() ? linhas("SELECT p.data, p.relogio_id, r.* FROM plano p JOIN relogio r ON r.id = p.relogio_id WHERE p.data BETWEEN ? AND ? ORDER BY p.data",
        [$hoje->modify("-1 day")->format("Y-m-d"), $limite]) : [] as $p) {
        if ($anterior !== (int)$p["relogio_id"] && $p["data"] >= $hoje->format("Y-m-d")) {
            if ($quer("dia")) {
                $lista[] = ["chave" => "dia:" . $p["relogio_id"] . ":" . $p["data"], "data" => $p["data"], "hora" => $manha, "momento" => $p["data"] . " " . $manha . ":00",
                    "tipo" => "dia", "relogio_id" => (int)$p["relogio_id"], "relogio" => $p["nome"], "fazer" => t("Usar hoje"),
                    "motivo" => t("Usar {1}.", [1 => texto_ate($p["data"], t("neste dia"))])];
            }
            $vespera = date("Y-m-d", strtotime($p["data"] . " -1 day"));
            if ($quer("vespera") && $vespera >= $hoje->format("Y-m-d")) {
                $r_v = $p;
                $r_v["id"] = $p["relogio_id"];
                $preparo = preparo_do_dia($r_v, $p["data"]);
                $lista[] = ["chave" => "vespera:" . $p["relogio_id"] . ":" . $vespera, "data" => $vespera, "hora" => cfg("horario_noite"),
                    "momento" => $vespera . " " . cfg("horario_noite") . ":00", "tipo" => "vespera", "relogio_id" => (int)$p["relogio_id"], "relogio" => $p["nome"],
                    "fazer" => t("Preparar para amanhã"), "motivo" => count($preparo) > 0 ? implode("\n", $preparo) : t("É só usar.")];
            }
        }
        $anterior = (int)$p["relogio_id"];
    }
    $fim = strtotime($limite . " 23:59:59");
    foreach (eventos_com_dias(linhas("SELECT * FROM evento_personalizado WHERE ativo = 1")) as $ev) {
        if ($quer("ev" . $ev["id"])) {
            foreach (ocorrencias($ev, max(time(), strtotime($ev["criado"])), $fim) as $ts) {
                $lista[] = ["chave" => "ev" . $ev["id"] . ":" . (int)$ev["relogio_id"] . ":" . date("Y-m-d-H-i", $ts), "data" => date("Y-m-d", $ts), "hora" => date("H:i", $ts),
                    "momento" => date("Y-m-d H:i:s", $ts), "tipo" => "ev" . $ev["id"], "relogio_id" => (int)$ev["relogio_id"],
                    "relogio" => $ev["relogio_id"] !== null ? (string)valor("SELECT nome FROM relogio WHERE id = ?", [(int)$ev["relogio_id"]]) : "",
                    "fazer" => $ev["nome"], "motivo" => ""];
            }
        }
    }
    // Vários avisos podem cair na mesma hora da agenda: a chave dá uma ordem independente da precisão da previsão.
    usort($lista, function ($a, $b) { return [$a["data"], $a["hora"], $a["chave"]] <=> [$b["data"], $b["hora"], $b["chave"]]; });
    return $lista;
}

// Um evento da agenda pelo modelo dela (o próprio do tipo, ou a mensagem padrão): a primeira linha é o título, o resto a
// descrição
function evento_formatado($m, $ag)
{
    $dias = ["", t("segunda"), t("terça"), t("quarta"), t("quinta"), t("sexta"), t("sábado"), t("domingo")];
    $ctx = contexto_mensagem((int)$m["relogio_id"], ["acao" => $m["fazer"], "motivo" => $m["motivo"], "ate" => $m["tipo"] === "dia" ? $m["motivo"] : "",
        "tipo_aviso" => $m["tipo"], "data" => data_txt(strtotime($m["data"])), "hora" => $m["hora"], "dia_semana" => $dias[(int)date("N", strtotime($m["data"]))]],
        hoje_da_colecao());
    $partes = explode("\n", aplicar_modelo(alvo_modelo($ag, $m["tipo"]), $ctx), 2);
    return ["titulo" => trim($partes[0]) !== "" ? trim($partes[0]) : $m["fazer"], "descricao" => isset($partes[1]) ? trim($partes[1]) : ""];
}

// O jeito de falar com cada tipo de agenda: [erro (null: pronto), criar(item, formatado) => [ok, id de fora], atualizar(id de
// fora, item, formatado) => ok, apagar(id de fora) => ok]
function agenda_provedor($ag)
{
    $evento_de = function ($m) {
        $ini = new DateTimeImmutable($m["data"] . " " . $m["hora"], fuso_colecao_tz());
        return [$ini, $ini->modify("+15 minutes")];
    };
    if ($ag["tipo"] === "google") {
        $g = $ag["google"];
        $token = google_token($ag);
        if (trim((string)($g["calendario_id"] ?? "")) === "") {
            return [t("Informe o ID da agenda do Google.")];
        }
        if (!$token) {
            return [t("Não autenticou no Google: confira a chave JSON da conta de serviço e se a Calendar API está ativa no projeto.")];
        }
        $cal = rawurlencode($g["calendario_id"]);
        $fuso = date_default_timezone_get();
        return [null,
            function ($m, $f) use ($cal, $token, $evento_de, $fuso) {
                [$ini, $fim] = $evento_de($m);
                $r = google_api($token, "POST", "/calendars/" . $cal . "/events", ["summary" => $f["titulo"], "description" => $f["descricao"],
                    "start" => ["dateTime" => $ini->format("Y-m-d\\TH:i:s"), "timeZone" => $fuso], "end" => ["dateTime" => $fim->format("Y-m-d\\TH:i:s"), "timeZone" => $fuso],
                    "reminders" => ["useDefault" => false, "overrides" => [["method" => "popup", "minutes" => 0]]],
                    "extendedProperties" => ["private" => ["relogios_chave" => $m["chave"]]]]);
                return [$r[0] >= 200 && $r[0] < 300 && !empty($r[1]["id"]), $r[1]["id"] ?? ""];
            },
            function ($ext, $m, $f) use ($cal, $token) {
                $r = google_api($token, "PATCH", "/calendars/" . $cal . "/events/" . rawurlencode($ext), ["summary" => $f["titulo"], "description" => $f["descricao"]]);
                return $r[0] >= 200 && $r[0] < 300;
            },
            function ($ext) use ($cal, $token) {
                $r = google_api($token, "DELETE", "/calendars/" . $cal . "/events/" . rawurlencode($ext), null);
                return in_array($r[0], [200, 204, 404, 410], true);
            }];
    }
    if ($ag["tipo"] === "caldav") {
        $c = $ag["caldav"];
        $url = rtrim((string)($c["url"] ?? ""), "/") . "/";
        $senha = segredo_abrir($c["senha_cifrada"] ?? "");
        if (trim((string)($c["url"] ?? "")) === "" || $senha === null) {
            return [t("Informe o endereço do calendário CalDAV, o usuário e a senha (no iCloud, uma senha de app).")];
        }
        $put = function ($uid, $m, $f) use ($url, $c, $senha, $evento_de) {
            [$ini, $fim] = $evento_de($m);
            $r = http_pedido("PUT", $url . rawurlencode($uid) . ".ics", ["Content-Type: text/calendar; charset=utf-8"],
                ics_calendario([ics_evento($uid, $ini, $fim, $f["titulo"], $f["descricao"])]), $c["usuario"], $senha, !colecao_do_master());
            return $r[0] >= 200 && $r[0] < 300;
        };
        return [null,
            function ($m, $f) use ($put) {
                $uid = "relojoeiro-" . md5($m["chave"] . "|" . colecao_atual()) . "@relojoeiro";
                return [$put($uid, $m, $f), $uid];
            },
            function ($ext, $m, $f) use ($put) {
                return $put($ext, $m, $f);
            },
            function ($ext) use ($url, $c, $senha) {
                $r = http_pedido("DELETE", $url . rawurlencode($ext) . ".ics", [], null, $c["usuario"], $senha, !colecao_do_master());
                return in_array($r[0], [200, 204, 404, 410], true);
            }];
    }
    if ($ag["tipo"] === "outlook") {
        $token = outlook_token($ag);
        if ($token === null) {
            return [trim((string)cfg_php("OUTLOOK_CLIENTE_ID", "")) === "" ? t("O Outlook não está configurado no servidor (OUTLOOK_CLIENTE_ID e OUTLOOK_CLIENTE_SEGREDO no config.php): use o link ICS.")
                : t("Conecte a conta Microsoft (botão Conectar ao Outlook).")];
        }
        $cal = trim((string)($ag["outlook"]["calendario_id"] ?? ""));
        $base = OUTLOOK_GRAPH_URL . ($cal !== "" ? "/me/calendars/" . rawurlencode($cal) : "/me");
        $fuso = date_default_timezone_get();
        $corpo = function ($m, $f) use ($evento_de, $fuso) {
            [$ini, $fim] = $evento_de($m);
            return json_encode(["subject" => $f["titulo"], "body" => ["contentType" => "text", "content" => $f["descricao"]],
                "start" => ["dateTime" => $ini->format("Y-m-d\\TH:i:s"), "timeZone" => $fuso], "end" => ["dateTime" => $fim->format("Y-m-d\\TH:i:s"), "timeZone" => $fuso],
                "isReminderOn" => true, "reminderMinutesBeforeStart" => 0], JSON_UNESCAPED_UNICODE);
        };
        $cab = ["Authorization: Bearer " . $token, "Content-Type: application/json"];
        return [null,
            function ($m, $f) use ($base, $cab, $corpo) {
                $r = http_pedido("POST", $base . "/events", $cab, $corpo($m, $f));
                $j = json_decode($r[1], true);
                return [$r[0] >= 200 && $r[0] < 300 && !empty($j["id"]), $j["id"] ?? ""];
            },
            function ($ext, $m, $f) use ($cab, $corpo) {
                $r = http_pedido("PATCH", OUTLOOK_GRAPH_URL . "/me/events/" . rawurlencode($ext), $cab, $corpo($m, $f));
                return $r[0] >= 200 && $r[0] < 300;
            },
            function ($ext) use ($cab) {
                $r = http_pedido("DELETE", OUTLOOK_GRAPH_URL . "/me/events/" . rawurlencode($ext), $cab);
                return in_array($r[0], [200, 204, 404, 410], true);
            }];
    }
    return [t("O link ICS não é sincronizado: o app de agenda lê o link quando quiser.")];
}

// Deixa uma agenda igual ao que tem de estar nela (agenda_desejada): cria o que falta, atualiza o que mudou de título ou de
// descrição, e apaga o que deixou de valer. Os eventos que já passaram ficam na agenda, como histórico.
// Devolve {criados, atualizados, removidos, erros, mensagem}
function agenda_sincronizar($ag, $hoje)
{
    $res = ["criados" => 0, "atualizados" => 0, "removidos" => 0, "erros" => 0, "mensagem" => ""];
    return no_idioma_e_fuso_de($ag, function () use ($ag, $hoje, &$res) {
        $p = agenda_provedor($ag);
        if ($p[0] !== null) {
            $res["mensagem"] = $p[0];
            return $res;
        }
        [, $criar, $atualizar, $apagar] = $p;
        $desejados = [];
        foreach (agenda_desejada($hoje, $ag) as $m) {
            $desejados[$m["chave"]] = $m;
        }
        $existentes = [];
        foreach (linhas("SELECT * FROM agenda_sincronizado WHERE agenda_id = ?", [$ag["id"]]) as $ev) {
            $existentes[$ev["chave"]] = $ev;
            if (!isset($desejados[$ev["chave"]])) {
                if ($ev["data"] < $hoje->format("Y-m-d") || $apagar($ev["externo_id"])) {
                    sql("DELETE FROM agenda_sincronizado WHERE agenda_id = ? AND chave = ?", [$ag["id"], $ev["chave"]]);
                    $res["removidos"] += $ev["data"] < $hoje->format("Y-m-d") ? 0 : 1;
                } else {
                    $res["erros"]++;
                }
            }
        }
        foreach ($desejados as $chave => $m) {
            $f = evento_formatado($m, $ag);
            $assinatura = md5($f["titulo"] . "\n" . $f["descricao"]);
            if (isset($existentes[$chave])) {
                if ($existentes[$chave]["assinatura"] !== $assinatura) {
                    if ($atualizar($existentes[$chave]["externo_id"], $m, $f)) {
                        sql("UPDATE agenda_sincronizado SET titulo = ?, assinatura = ? WHERE agenda_id = ? AND chave = ?", [corta_texto($f["titulo"], 255), $assinatura, $ag["id"], $chave]);
                        $res["atualizados"]++;
                    } else {
                        $res["erros"]++;
                    }
                }
            } else {
                [$ok, $ext] = $criar($m, $f);
                if ($ok) {
                    sql("INSERT INTO agenda_sincronizado (agenda_id, chave, externo_id, data, titulo, assinatura, criado) VALUES (?, ?, ?, ?, ?, ?, NOW())",
                        [$ag["id"], $chave, $ext, $m["data"], corta_texto($f["titulo"], 255), $assinatura]);
                    $res["criados"]++;
                } else {
                    $res["erros"]++;
                }
            }
        }
        return $res;
    });
}

// Todas as agendas ativas da coleção que se sincronizam (o link ICS não): as linhas do registro do cron
function agendas_sincronizar($hoje)
{
    $linhas = [];
    foreach (agendas() as $ag) {
        if (!$ag["ativa"] || $ag["tipo"] === "ics") {
            continue;
        }
        $r = agenda_sincronizar($ag, $hoje);
        $p = [1 => $ag["nome"], 2 => $r["criados"], 3 => $r["atualizados"], 4 => $r["removidos"], 5 => $r["erros"], 6 => $r["mensagem"]];
        $linhas[] = $r["mensagem"] !== "" || $r["erros"] > 0
            ? registro_erro(t("erro na agenda {1}: {2} criados, {3} atualizados, {4} removidos, {5} recusados {6}", $p))
            : t("agenda {1}: {2} criados, {3} atualizados, {4} removidos, {5} recusados {6}", $p);
    }
    return $linhas;
}

// O Google: o token de acesso pela conta de serviço (a chave JSON guardada na agenda: o conteúdo do arquivo, ou o caminho
// dele no servidor; vazio: google-conta-servico.json na pasta do sistema), um por agenda a cada pedido; false se não houver
// chave ou o Google recusar
function google_token($ag)
{
    static $tokens = [];
    $id = (int)$ag["id"];
    if (!isset($tokens[$id])) {
        $tokens[$id] = false;
        $chave_txt = (string)segredo_abrir($ag["google"]["chave_json_cifrada"] ?? "");
        // sem o JSON: o caminho gravado (só o master grava um caminho) ou, sem nada, o google-conta-servico.json da pasta do
        // sistema, só nas coleções do master (a chave do servidor não serve às coleções dos outros)
        if (ltrim($chave_txt) === "" || ltrim($chave_txt)[0] !== "{") {
            $dono_master = sem_escopo(function () { return valor("SELECT u.papel FROM colecao c JOIN usuario u ON u.id = c.dono_id WHERE c.id = ?", [(int)colecao_atual()]); }) === "master";
            $caminho = trim($chave_txt) !== "" ? trim($chave_txt) : ($dono_master ? __DIR__ . "/google-conta-servico.json" : "");
            $chave_txt = $caminho !== "" && is_file($caminho) && is_readable($caminho) ? (string)file_get_contents($caminho) : "";
        }
        $chave = json_decode($chave_txt, true);
        if (is_array($chave) && !empty($chave["private_key"]) && !empty($chave["client_email"])) {
            $agora = time();
            $cabeca = b64url(json_encode(["alg" => "RS256", "typ" => "JWT"]));
            $corpo = b64url(json_encode(["iss" => $chave["client_email"], "scope" => "https://www.googleapis.com/auth/calendar", "aud" => GOOGLE_TOKEN_URL,
                "iat" => $agora, "exp" => $agora + 3600]));
            $assinatura = "";
            if (@openssl_sign($cabeca . "." . $corpo, $assinatura, $chave["private_key"], "sha256WithRSAEncryption")) {
                $r = http_pedido("POST", GOOGLE_TOKEN_URL, ["Content-Type: application/x-www-form-urlencoded"],
                    http_build_query(["grant_type" => "urn:ietf:params:oauth:grant-type:jwt-bearer", "assertion" => $cabeca . "." . $corpo . "." . b64url($assinatura)]));
                $resp = json_decode($r[1], true);
                if (!empty($resp["access_token"])) {
                    $tokens[$id] = $resp["access_token"];
                }
            }
        }
    }
    return $tokens[$id];
}

// Um pedido à API do Google Agenda: [código HTTP, resposta decodificada]
function google_api($token, $metodo, $caminho, $corpo)
{
    $cab = ["Authorization: Bearer " . $token];
    if ($corpo !== null) {
        $cab[] = "Content-Type: application/json";
    }
    $r = http_pedido($metodo, GOOGLE_API_URL . $caminho, $cab, $corpo !== null ? json_encode($corpo) : null);
    return [$r[0], json_decode($r[1], true)];
}

// O Outlook (Microsoft Graph): a conexão é pelo OAuth (o aplicativo registrado na Microsoft: OUTLOOK_CLIENTE_ID e
// OUTLOOK_CLIENTE_SEGREDO no config.php). Conectar leva a pessoa à página da Microsoft; ela volta para
// api.php?recurso=outlook_retorno com o código, que vira o token de renovação (guardado cifrado na agenda)
function outlook_retorno_url()
{
    return url_do_sistema() . "/api.php?recurso=outlook_retorno";
}

function outlook_estado($agenda_id)
{
    return (int)$agenda_id . "." . substr(hash_hmac("sha256", "outlook|" . (int)$agenda_id, segredo_chave()), 0, 32);
}

function outlook_autorizar_url($agenda_id)
{
    return OUTLOOK_LOGIN_URL . "/authorize?" . http_build_query(["client_id" => (string)cfg_php("OUTLOOK_CLIENTE_ID", ""), "response_type" => "code",
        "redirect_uri" => outlook_retorno_url(), "response_mode" => "query", "scope" => "offline_access Calendars.ReadWrite User.Read", "state" => outlook_estado($agenda_id)]);
}

// O token de acesso de uma agenda do Outlook (renova pelo token de renovação, e guarda o novo), ou null
function outlook_token($ag)
{
    static $tokens = [];
    $id = (int)$ag["id"];
    if (array_key_exists($id, $tokens)) {
        return $tokens[$id];
    }
    $tokens[$id] = null;
    $renova = segredo_abrir($ag["outlook"]["refresh_token_cifrado"] ?? "");
    if ($renova === null || trim((string)cfg_php("OUTLOOK_CLIENTE_ID", "")) === "") {
        return null;
    }
    $r = outlook_pedir_token(["grant_type" => "refresh_token", "refresh_token" => $renova]);
    if ($r !== null) {
        $tokens[$id] = $r["access_token"];
        if (!empty($r["refresh_token"]) && $r["refresh_token"] !== $renova) {
            sql("UPDATE agenda_outlook SET refresh_token_cifrado = ? WHERE agenda_id = ?", [segredo_cifrar($r["refresh_token"]), $id]);
        }
    }
    return $tokens[$id];
}

function outlook_pedir_token($dados)
{
    $r = http_pedido("POST", OUTLOOK_LOGIN_URL . "/token", ["Content-Type: application/x-www-form-urlencoded"], http_build_query(array_merge([
        "client_id" => (string)cfg_php("OUTLOOK_CLIENTE_ID", ""), "client_secret" => (string)cfg_php("OUTLOOK_CLIENTE_SEGREDO", ""),
        "redirect_uri" => outlook_retorno_url(), "scope" => "offline_access Calendars.ReadWrite User.Read"], $dados)));
    $j = json_decode($r[1], true);
    return is_array($j) && !empty($j["access_token"]) ? $j : null;
}

// O retorno da Microsoft (recurso=outlook_retorno, code e state): guarda a conexão na agenda. Devolve [ok, mensagem]
function outlook_conectar_retorno($codigo, $estado)
{
    $id = (int)explode(".", (string)$estado)[0];
    if (!hash_equals(outlook_estado($id), (string)$estado)) {
        return [false, t("O retorno da Microsoft não confere (tente conectar de novo).")];
    }
    $ag = agendas(true)[$id] ?? null;
    if ($ag === null || $ag["tipo"] !== "outlook") {
        return [false, t("Agenda não encontrada.")];
    }
    $r = outlook_pedir_token(["grant_type" => "authorization_code", "code" => (string)$codigo]);
    if ($r === null || empty($r["refresh_token"])) {
        return [false, t("A Microsoft não deu o acesso (confira o aplicativo registrado e o endereço de retorno: {1}).", [1 => outlook_retorno_url()])];
    }
    $eu = json_decode(http_pedido("GET", OUTLOOK_GRAPH_URL . "/me", ["Authorization: Bearer " . $r["access_token"]])[1], true);
    $conta = is_array($eu) ? (string)($eu["mail"] ?? ($eu["userPrincipalName"] ?? "")) : "";
    sql("UPDATE agenda_outlook SET conta = ?, refresh_token_cifrado = ? WHERE agenda_id = ?", [$conta !== "" ? corta_texto($conta, 200) : null, segredo_cifrar($r["refresh_token"]), $id]);
    agendas(true);
    return [true, t("Outlook conectado{1}.", [1 => $conta !== "" ? ": " . $conta : ""])];
}

// ---------------------------------------------------------------------------------------------------------------------
// O iCalendar (o link ICS e os eventos do CalDAV)
// ---------------------------------------------------------------------------------------------------------------------
function ics_texto($s)
{
    return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], (string)$s);
}

// Quebra as linhas longas do iCalendar (75 bytes, a continuação começa com espaço), sem cortar um caractere ao meio
function ics_dobrar($linha)
{
    $saida = "";
    while (strlen($linha) > 75) {
        $corte = 75;
        while ($corte > 0 && (ord($linha[$corte]) & 0xC0) === 0x80) {
            $corte--;
        }
        $saida .= substr($linha, 0, $corte) . "\r\n ";
        $linha = substr($linha, $corte);
    }
    return $saida . $linha;
}

function ics_evento($uid, $ini, $fim, $titulo, $descricao)
{
    $utc = function ($d) { return $d->setTimezone(new DateTimeZone("UTC"))->format("Ymd\\THis\\Z"); };
    return ["BEGIN:VEVENT", "UID:" . $uid, "DTSTAMP:" . gmdate("Ymd\\THis\\Z"), "DTSTART:" . $utc($ini), "DTEND:" . $utc($fim),
        "SUMMARY:" . ics_texto($titulo), "DESCRIPTION:" . ics_texto($descricao),
        "BEGIN:VALARM", "ACTION:DISPLAY", "DESCRIPTION:" . ics_texto($titulo), "TRIGGER:PT0M", "END:VALARM", "END:VEVENT"];
}

function ics_calendario($eventos, $nome = null)
{
    $l = ["BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//Relojoeiro//PT", "CALSCALE:GREGORIAN"];
    if ($nome !== null) {
        $l[] = "X-WR-CALNAME:" . ics_texto($nome);
    }
    foreach ($eventos as $e) {
        $l = array_merge($l, $e);
    }
    $l[] = "END:VCALENDAR";
    return implode("\r\n", array_map("ics_dobrar", $l)) . "\r\n";
}

// O link ICS de uma agenda (quem tem o link vê os eventos)
function ics_link($ag)
{
    $t = segredo_abrir($ag["ics"]["token_cifrado"] ?? "");
    return $t === null ? null : url_do_sistema() . "/api.php?recurso=ics&chave=" . rawurlencode($t);
}

// O conteúdo do link ICS (recurso=ics, sem login, pelo token): os eventos da agenda daqui até o fim da janela. A coleção
// vem da própria agenda
function ics_feed($token)
{
    $a = sem_escopo(function () use ($token) {
        return linha("SELECT a.id, a.colecao_id FROM agenda_ics i JOIN agenda a ON a.id = i.agenda_id WHERE i.token_hash = ?", [hash("sha256", (string)$token)]);
    });
    if (!$a) {
        return null;
    }
    banco_escopo((int)$a["colecao_id"]);
    $ag = agendas(true)[(int)$a["id"]] ?? null;
    if ($ag === null || !$ag["ativa"]) {
        return ics_calendario([], $ag["nome"] ?? null);
    }
    return no_idioma_e_fuso_de($ag, function () use ($ag) {
    $evs = [];
    foreach (agenda_desejada(hoje_da_colecao(), $ag) as $m) {
        $f = evento_formatado($m, $ag);
        $ini = new DateTimeImmutable($m["data"] . " " . $m["hora"], fuso_colecao_tz());
        $evs[] = ics_evento("relojoeiro-" . md5($m["chave"] . "|" . $a["colecao_id"]) . "@relojoeiro", $ini, $ini->modify("+15 minutes"), $f["titulo"], $f["descricao"]);
    }
    return ics_calendario($evs, $ag["nome"]);
    });
}
