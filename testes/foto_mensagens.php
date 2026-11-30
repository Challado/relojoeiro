<?php
// O motor de envio (v73) e a foto do relógio nas mensagens, pelo caminho normal (a API num php -S), numa base SQLite nova e
// descartável, com um servidor HTTP falso (o Telegram e os webhooks) e um servidor de e-mail falso (os dois na máquina, que
// gravam o que recebem):
//   - o destino Telegram, que é só cadastro (um pedido HTTP com os campos do modelo.json): o token recusado fora do formato,
//     guardado cifrado e nunca devolvido (nem na prévia, nem no erro), o chat; sem a foto, o sendMessage; com ela, o sendPhoto
//     com a foto do relógio do dia (os bytes iguais) e o texto na legenda; o texto que passa do limite da legenda continua
//     pelo sendMessage; o cron (alertas_enviar) também manda a foto;
//   - as opções imagem_telegram, imagem_email, imagem_push e imagem_webhook nos três níveis, e a escolha de cada destino;
//   - o e-mail: com a foto, multipart com a foto anexada (os bytes iguais); sem ela, só o texto; os campos CC, CCO e
//     Responder a (o CCO só no envelope); pelo servidor que o destino escolhe;
//   - o webhook: a âncora {imagem} com o link público da foto; o multipart com arquivo, como o intermediário do Telegram
//     (o token no cabeçalho, a foto no campo do arquivo, os campos conforme o quando, o limite do arquivo);
//   - os campos como cadastro: criar, mudar, mover e excluir um campo; o limite que corta e o que continua em outro envio;
//     a variável (não é enviada e vira âncora); o campo no endereço e no cabeçalho; o segredo cifrado e mascarado; o corpo
//     JSON com os tipos (número, sim ou não, JSON pronto) e os nomes com ponto; as recusas;
//   - Para quem em todo destino: um envio por pessoa, com as âncoras dela ({telegram}, {email} e um contato cadastrado pelo
//     master); quem não tem o contato fica de fora, e o erro diz quem;
//   - as regras do arquivo: se o arquivo vai e o que o {arquivo_tipo} vira;
//   - o Web Push: o link da foto no conteúdo cifrado (só com a opção ligada) e o sw.js que a mostra.
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}
$raiz = dirname(__DIR__);
$pasta = sys_get_temp_dir() . "/relojoeiro-foto-mensagens-" . bin2hex(random_bytes(5));
mkdir($pasta, 0700);
$porta_api = 18100 + random_int(0, 299);
$porta_tg = $porta_api + 300;
$porta_smtp = $porta_api + 600;
putenv("RELOGIOS_CONFIG=" . __DIR__ . "/config.teste.php");
putenv("RELOGIOS_TESTE_PASTA=" . $pasta);
putenv("RELOGIOS_DB=sqlite");
putenv("TESTE_TELEGRAM_URL=http://127.0.0.1:" . $porta_tg);
require $raiz . "/lib.php";

function exigir_foto($ok, $mensagem)
{
    if (!$ok) {
        throw new RuntimeException($mensagem);
    }
}

// o Telegram falso (e o destino do webhook): grava cada pedido (o caminho, o tipo e o corpo) numa linha JSON e responde ok
file_put_contents($pasta . "/telegram.php", '<?php
$corpo = file_get_contents("php://input");
file_put_contents(' . var_export($pasta . "/telegram.log", true) . ', json_encode(["metodo" => $_SERVER["REQUEST_METHOD"], "uri" => $_SERVER["REQUEST_URI"], "tipo" => $_SERVER["CONTENT_TYPE"] ?? "", "token" => $_SERVER["HTTP_X_ALERTA_TOKEN"] ?? null,
    "cabecalhos" => array_filter($_SERVER, function ($k) { return strpos($k, "HTTP_X_") === 0; }, ARRAY_FILTER_USE_KEY),
    "corpo" => base64_encode($corpo), "post" => $_POST, "arquivos" => array_map(function ($f) { return ["nome" => $f["name"], "tipo" => $f["type"], "dados" => base64_encode(file_get_contents($f["tmp_name"]))]; }, $_FILES)]) . "\n", FILE_APPEND);
header("Content-Type: application/json");
// o caminho /recusa responde como um serviço que não aceitou (o erro do envio leva o que ele disse)
if (strpos($_SERVER["REQUEST_URI"], "/recusa") === 0) {
    http_response_code(400);
    echo json_encode(["ok" => false, "description" => "chat not found"]);
    exit;
}
echo json_encode(["ok" => true, "result" => ["message_id" => 1]]);
');
// o servidor de e-mail falso: aceita tudo e grava cada mensagem (o DATA) num arquivo
file_put_contents($pasta . "/smtp.php", '<?php
$s = stream_socket_server("tcp://127.0.0.1:' . $porta_smtp . '");
while ($c = @stream_socket_accept($s, 600)) {
    fwrite($c, "220 falso\r\n");
    $envelope = "";
    while (($l = fgets($c)) !== false) {
        $cmd = strtoupper(substr(trim($l), 0, 4));
        if ($cmd === "RCPT") {
            $envelope .= "X-Envelope: " . trim(substr(trim($l), 8)) . "\r\n";
            fwrite($c, "250 ok\r\n");
        } elseif ($cmd === "DATA") {
            fwrite($c, "354 vai\r\n");
            $msg = $envelope;
            while (($m = fgets($c)) !== false && rtrim($m, "\r\n") !== ".") {
                $msg .= $m;
            }
            file_put_contents(' . var_export($pasta . "/smtp_", true) . ' . microtime(true) . ".eml", $msg);
            fwrite($c, "250 ok\r\n");
        } elseif ($cmd === "QUIT") {
            fwrite($c, "221 tchau\r\n");
            break;
        } else {
            fwrite($c, "250 ok\r\n");
        }
    }
    fclose($c);
}
');

$processos = [];
$saida = 1;
try {
    exigir_foto(instalar_banco()["ok"], "Não instalou a base descartável.");
    $master = op_usuarios("salvar", ["login" => "dono", "senha" => "Senha@123", "senha_confirmacao" => "Senha@123"], null);
    exigir_foto($master["ok"], "Não criou o master.");
    usuario_definir(sem_escopo(function () use ($master) { return linha("SELECT * FROM usuario WHERE id = ?", [$master["usuario_id"]]); }));
    banco_escopo($master["colecao_id"]);
    exigir_foto(op_config("salvar", ["pulso_auto_fim" => "0", "pulso_auto_inicio" => "0"])["ok"], "Não desligou o pôr e o tirar sozinho.");
    // o relógio do dia, com foto (um PNG de verdade, pequeno)
    $png = base64_decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==");
    $g = (int)valor("SELECT id FROM no WHERE nome = 'Automático'");
    $r = op_relogio("salvar", ["nome" => "Seiko Ação 5", "no_id" => $g, "disponivel" => 1]);
    exigir_foto($r["ok"], "Não criou o relógio: " . json_encode($r["erros"] ?? null));
    $rid = (int)$r["id"];
    $f = op_relogio("foto", ["id" => $rid, "foto_base64" => base64_encode($png)]);
    exigir_foto($f["ok"], "Não gravou a foto: " . json_encode($f["erros"] ?? null));
    $png = (string)valor("SELECT dados FROM foto WHERE relogio_id = ?", [$rid]);
    $hoje = hoje_da_colecao();
    garantir_plano($hoje);
    sql("DELETE FROM plano WHERE data = ?", [$hoje->format("Y-m-d")]);
    plano_gravar($hoje->format("Y-m-d"), $rid, null, "manual", "teste");

    // ---- os servidores: a API, o Telegram falso e o e-mail falso
    $env = ["RELOGIOS_CONFIG" => __DIR__ . "/config.teste.php", "RELOGIOS_TESTE_PASTA" => $pasta, "RELOGIOS_DB" => "sqlite", "PATH" => getenv("PATH"),
        "TESTE_TELEGRAM_URL" => "http://127.0.0.1:" . $porta_tg];
    $log = ["file", $pasta . "/servidor.log", "a"];
    $processos[] = proc_open([PHP_BINARY, "-S", "127.0.0.1:" . $porta_api, "-t", $raiz], [0 => ["pipe", "r"], 1 => $log, 2 => $log], $tubos1, $raiz, $env);
    $processos[] = proc_open([PHP_BINARY, "-S", "127.0.0.1:" . $porta_tg, $pasta . "/telegram.php"], [0 => ["pipe", "r"], 1 => $log, 2 => $log], $tubos2, $pasta);
    $processos[] = proc_open([PHP_BINARY, $pasta . "/smtp.php"], [0 => ["pipe", "r"], 1 => $log, 2 => $log], $tubos3, $pasta);
    foreach ([$porta_api, $porta_tg, $porta_smtp] as $p) {
        for ($i = 0; $i < 100 && @fsockopen("127.0.0.1", $p) === false; $i++) {
            usleep(100000);
        }
    }
    $base = "http://127.0.0.1:" . $porta_api;
    $api = function ($campos, $post = false) use ($base) {
        $c = curl_init($base . "/api.php?formato=json" . ($post ? "" : "&" . http_build_query($campos)));
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_USERPWD => "dono:Senha@123", CURLOPT_TIMEOUT => 120]
            + ($post ? [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($campos)] : []));
        $r = curl_exec($c);
        curl_close($c);
        return json_decode((string)$r, true) ?? ["erro" => "resposta inválida: " . substr((string)$r, 0, 300)];
    };
    $sem_login = function ($url) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
        $r = curl_exec($c);
        $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
        $tipo = (string)curl_getinfo($c, CURLINFO_CONTENT_TYPE);
        curl_close($c);
        return [$codigo, (string)$r, $tipo];
    };
    $pedidos_tg = function () use ($pasta) {
        $l = is_file($pasta . "/telegram.log") ? file($pasta . "/telegram.log", FILE_IGNORE_NEW_LINES) : [];
        @unlink($pasta . "/telegram.log");
        return array_map(function ($x) { return json_decode($x, true); }, $l);
    };
    $emails = function () use ($pasta) {
        $l = glob($pasta . "/smtp_*.eml");
        sort($l);
        $res = array_map("file_get_contents", $l);
        array_map("unlink", $l);
        return $res;
    };
    $destino = function ($nome) use ($api) {
        foreach ($api(["recurso" => "destinos"])["destinos"] ?? [] as $d) {
            if ($d["nome"] === $nome) {
                return $d;
            }
        }
        return null;
    };
    $token = "123456789:AAH-teste_do_relojoeiro_0123456789abcdef";

    // ---- o destino Telegram: o token fora do formato e o chat inválido são recusados; o certo grava, cifrado
    $mal = $api(["recurso" => "destinos", "acao" => "salvar", "id" => 0, "tipo" => "telegram", "nome" => "Telegram", "chat_id" => "123", "token" => "nao-e-token"], true);
    exigir_foto(empty($mal["ok"]), "Aceitou o token fora do formato: " . json_encode($mal));
    $mal = $api(["recurso" => "destinos", "acao" => "salvar", "id" => 0, "tipo" => "telegram", "nome" => "Telegram", "chat_id" => "chat errado", "token" => $token], true);
    exigir_foto(empty($mal["ok"]), "Aceitou o chat inválido: " . json_encode($mal));
    $mal = $api(["recurso" => "destinos", "acao" => "salvar", "id" => 0, "tipo" => "telegram", "nome" => "Telegram", "chat_id" => "123"], true);
    exigir_foto(empty($mal["ok"]), "Aceitou o Telegram sem token: " . json_encode($mal));
    // só o tipo e o nome (como a tela cria): nasce com os campos de fábrica, o chat_id com o {telegram} da pessoa e o token
    // por preencher; enquanto falta o segredo, nada sai, e o erro diz qual campo
    $novo = $api(["recurso" => "destinos", "acao" => "salvar", "id" => 0, "tipo" => "telegram", "nome" => "Telegram de fábrica"], true);
    exigir_foto(!empty($novo["ok"]), "Não criou o Telegram só com o tipo e o nome: " . json_encode($novo));
    $de_fabrica = array_column(array_column($api(["recurso" => "destinos"])["destinos"], null, "id")[(int)$novo["id"]]["campos"] ?? [], null, "nome");
    exigir_foto(($de_fabrica["chat_id"]["valor"] ?? "") === "{telegram}" && ($de_fabrica["token"]["preenchido"] ?? null) === false && ($de_fabrica["caption"]["limite"] ?? 0) === 1024
        && ($de_fabrica["text"]["limite"] ?? 0) === 4096 && ($de_fabrica["photo"]["tipo"] ?? "") === "arquivo", "Os campos de fábrica do Telegram: " . json_encode($de_fabrica, JSON_UNESCAPED_UNICODE));
    $sem_token = $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$novo["id"]], true);
    exigir_foto(empty($sem_token["ok"]) && strpos(json_encode($sem_token, JSON_UNESCAPED_UNICODE), "falta preencher o campo token") !== false, "Sem o token, o teste devia dizer o campo que falta: " . json_encode($sem_token, JSON_UNESCAPED_UNICODE));
    exigir_foto(!empty($api(["recurso" => "destinos", "acao" => "excluir", "id" => (int)$novo["id"], "confirmar" => "1"], true)["ok"]), "Não excluiu o Telegram de fábrica.");
    $tg = $api(["recurso" => "destinos", "acao" => "salvar", "id" => 0, "tipo" => "telegram", "nome" => "Telegram", "chat_id" => "-1001234567890", "token" => $token], true);
    exigir_foto(!empty($tg["ok"]), "Não criou o destino Telegram: " . json_encode($tg));
    $tg_id = (int)$tg["id"];
    $leitura = json_encode($api(["recurso" => "destinos"]));
    exigir_foto(strpos($leitura, "AAH-teste") === false, "O token do bot saiu na leitura dos destinos.");
    $guardado = sem_escopo(function () { return linha("SELECT valor, valor_cifrado FROM destino_campo WHERE nome = 'token'"); });
    exigir_foto($guardado["valor"] === null && (string)$guardado["valor_cifrado"] !== "" && strpos((string)$guardado["valor_cifrado"], "AAH-teste") === false, "O token foi guardado aberto.");
    // o campo de um destino pelo nome (e pelo quando, quando há dois com o mesmo nome)
    $campo = function ($d, $nome, $quando = null) {
        foreach ($d["campos"] ?? [] as $c) {
            if ($c["nome"] === $nome && ($quando === null || $c["quando"] === $quando)) {
                return $c;
            }
        }
        return null;
    };
    $d = $destino("Telegram");
    // o Telegram é um pedido HTTP com os campos do modelo: nada dele está no código
    exigir_foto($d !== null && $d["tipo"] === "telegram" && $d["transporte"] === "http" && $d["webhook"]["metodo"] === "POST" && $d["webhook"]["formato"] === "multipart"
        && $d["webhook"]["url"] === "http://127.0.0.1:" . $porta_tg . "/bot{token}/{metodo}"
        && $campo($d, "chat_id")["valor"] === "-1001234567890" && $campo($d, "token")["tipo"] === "segredo" && $campo($d, "token")["valor"] === null && $campo($d, "token")["preenchido"] === true
        && $campo($d, "token")["lugar"] === "variavel" && $campo($d, "caption")["limite"] === 1024 && $campo($d, "caption")["excedente"] === "continuar" && $campo($d, "text")["limite"] === 4096
        && $campo($d, "photo")["tipo"] === "arquivo" && $campo($d, "metodo", "com_arquivo")["valor"] === "sendPhoto" && $campo($d, "metodo", "sem_arquivo")["valor"] === "sendMessage"
        && $d["foto"]["opcao"] === "imagem_telegram" && $d["foto"]["ligada"] === false && $d["previa"]["manha"] !== "" && $d["previa"]["manha_foto"] === null,
        "O destino Telegram lido: " . json_encode($d));
    // a prévia do envio: o endereço com o método e o token mascarado, os campos trocados
    $pv = $d["previa"]["manha_envios"];
    exigir_foto(count($pv) === 1 && $pv[0]["metodo"] === "POST" && $pv[0]["url"] === "http://127.0.0.1:" . $porta_tg . "/bot••••••/sendMessage"
        && array_column($pv[0]["linhas"], "valor", "nome")["chat_id"] === "-1001234567890" && strpos(array_column($pv[0]["linhas"], "valor", "nome")["text"], "Seiko Ação 5") !== false
        && !isset(array_column($pv[0]["linhas"], "valor", "nome")["caption"]), "A prévia do envio do Telegram: " . json_encode($pv));
    // salvar de novo sem o token mantém o guardado
    $ok = $api(["recurso" => "destinos", "acao" => "salvar", "id" => $tg_id, "chat_id" => "@meu_canal", "token" => ""], true);
    exigir_foto(!empty($ok["ok"]) && $campo($destino("Telegram"), "token")["preenchido"] === true && $campo($destino("Telegram"), "chat_id")["valor"] === "@meu_canal",
        "Salvar sem o token não manteve o guardado: " . json_encode($ok));

    // ---- de fábrica, sem foto: o sendMessage, com o título e o texto (o nome do relógio escapado no HTML)
    $pedidos_tg();
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => $tg_id, "qual" => "manha"], true);
    exigir_foto(!empty($t["ok"]), "O teste da manhã pelo Telegram falhou: " . json_encode($t));
    $p = $pedidos_tg();
    exigir_foto(count($p) === 1 && $p[0]["uri"] === "/bot" . $token . "/sendMessage" && $p[0]["post"]["chat_id"] === "@meu_canal" && $p[0]["arquivos"] === []
        && strpos($p[0]["post"]["text"], "Relógios") === 0 && strpos($p[0]["post"]["text"], "Seiko Ação 5") !== false && !isset($p[0]["post"]["caption"])
        && ($p[0]["post"]["disable_web_page_preview"] ?? "") === "true", "Sem a foto, devia ir o sendMessage: " . json_encode(array_map(function ($x) { unset($x["corpo"]); return $x; }, $p)));

    // ---- os três níveis: o sistema liga, o dono desliga por cima, a coleção liga por cima de novo
    $nivel = function ($campos, $esperado, $quem) use ($api, $destino) {
        $s = $api(["recurso" => "config", "acao" => "salvar"] + $campos, true);
        exigir_foto(!empty($s["ok"]), $quem . ": não salvou: " . json_encode($s));
        $d = $destino("Telegram");
        exigir_foto($d["foto"]["ligada"] === $esperado && ($d["previa"]["manha_foto"] !== null) === $esperado
            && ($esperado ? $d["previa"]["manha_foto"]["relogio"] === "Seiko Ação 5" : true), $quem . ": a foto devia estar " . ($esperado ? "ligada" : "desligada") . ": " . json_encode($d["foto"] + ["previa" => $d["previa"]["manha_foto"]]));
    };
    $nivel(["padroes[imagem_telegram]" => "1"], true, "o sistema");
    $cfg = $api(["recurso" => "opcoes", "grupo" => "avisos"]);
    $o = array_column($cfg["colecao"]["opcoes"], null, "chave")["imagem_telegram"] ?? null;
    exigir_foto($o !== null && $o["escolha"] === "" && $o["origem"] === "sistema" && $o["efetivo"] === "1", "A coleção devia herdar a foto do sistema: " . json_encode($o));
    $nivel(["dono[imagem_telegram]" => "0"], false, "o dono");
    $nivel(["imagem_telegram" => "1"], true, "a coleção");
    // as outras opções continuam desligadas (cada serviço é uma)
    foreach (["imagem_email", "imagem_push", "imagem_webhook"] as $k) {
        exigir_foto(cfg($k) === "0", $k . " devia continuar desligada.");
    }

    // ---- com a foto: o sendPhoto, com a foto do relógio (os mesmos bytes) e o texto na legenda
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => $tg_id, "qual" => "manha"], true);
    exigir_foto(!empty($t["ok"]), "O teste com a foto falhou: " . json_encode($t));
    $p = $pedidos_tg();
    exigir_foto(count($p) === 1 && $p[0]["uri"] === "/bot" . $token . "/sendPhoto" && strpos($p[0]["tipo"], "multipart/form-data") === 0
        && ($p[0]["post"]["chat_id"] ?? "") === "@meu_canal" && strpos($p[0]["post"]["caption"] ?? "", "Seiko Ação 5") !== false && !isset($p[0]["post"]["text"])
        && base64_decode($p[0]["arquivos"]["photo"]["dados"] ?? "") === $png && ($p[0]["arquivos"]["photo"]["tipo"] ?? "") === "image/png"
        && ($p[0]["arquivos"]["photo"]["nome"] ?? "") === "Seiko-Acao-5.png", "Com a foto, devia ir o sendPhoto com ela: " . json_encode(array_map(function ($x) { unset($x["corpo"]); return $x; }, $p)));
    // o texto longo: a legenda da foto leva o que cabe no limite dela (1024, o do campo) e o resto continua pelo sendMessage
    $longo = str_repeat("Texto comprido do relógio {relogio}. ", 60);
    exigir_foto(!empty($api(["recurso" => "destinos", "acao" => "salvar", "id" => $tg_id, "modelo_dia" => $longo], true)["ok"]), "Não salvou o modelo longo.");
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => $tg_id, "qual" => "manha"], true);
    $p = $pedidos_tg();
    $inteiro = preg_replace('/\s+/', " ", implode(" ", array_map(function ($x) { return preg_replace('/^Relógios\s*/u', "", $x["post"]["caption"] ?? $x["post"]["text"]); }, $p)));
    exigir_foto(!empty($t["ok"]) && count($p) === 2 && substr($p[0]["uri"], -10) === "/sendPhoto" && substr($p[1]["uri"], -12) === "/sendMessage"
        && mb_strlen($p[0]["post"]["caption"] ?? "") <= 1024 && mb_strlen($p[0]["post"]["caption"] ?? "") > 700 && count($p[0]["arquivos"]) === 1 && $p[1]["arquivos"] === []
        && substr_count($inteiro, "Texto comprido do relógio Seiko Ação 5.") === 60,
        "O texto longo devia continuar depois da foto, inteiro: " . json_encode([$t, array_column($p, "uri"), mb_strlen($p[0]["post"]["caption"] ?? ""), substr_count($inteiro, "Texto comprido")]));
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => $tg_id, "modelo_dia" => ""], true);
    // o cron (a rodada da manhã manda pelo alertas_enviar): a foto também vai
    destinos(true);
    $GLOBALS["OPCOES_VERSAO"] = ($GLOBALS["OPCOES_VERSAO"] ?? 0) + 1;
    cfg(null);
    $rc = alertas_enviar(function () use ($hoje) { return itens_manha($hoje); }, $hoje, "Relógios", "alerta da manhã");
    $p = $pedidos_tg();
    exigir_foto($rc["enviados"] === 1 && count($p) === 1 && substr($p[0]["uri"], -10) === "/sendPhoto" && base64_decode($p[0]["arquivos"]["photo"]["dados"] ?? "") === $png,
        "O alerta da manhã do cron devia mandar a foto: " . json_encode([$rc, array_column($p, "uri")]));

    // ---- o e-mail, pelo servidor próprio do dono (o falso): com a foto anexada e sem ela
    $sm = $api(["recurso" => "conta", "acao" => "smtp_salvar", "proprio" => 1, "host" => "127.0.0.1", "porta" => $porta_smtp, "seguranca" => "nada", "usuario" => "", "senha" => "",
        "remetente" => "relogios@exemplo.com"], true);
    exigir_foto(!empty($sm["ok"]), "Não salvou o servidor de e-mail falso: " . json_encode($sm));
    $em = $api(["recurso" => "destinos", "acao" => "salvar", "id" => 0, "tipo" => "email", "nome" => "E-mail", "para" => "voce@exemplo.com"], true);
    exigir_foto(!empty($em["ok"]), "Não criou o destino de e-mail: " . json_encode($em));
    $emails();
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$em["id"], "qual" => "manha"], true);
    $m = $emails();
    exigir_foto(!empty($t["ok"]) && count($m) === 1 && stripos($m[0], "Content-Type: text/plain") !== false && stripos($m[0], "multipart") === false,
        "Sem a imagem_email, o e-mail devia ir só com o texto: " . json_encode([$t, substr($m[0] ?? "", 0, 400)]));
    $api(["recurso" => "config", "acao" => "salvar", "imagem_email" => "1"], true);
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$em["id"], "qual" => "manha"], true);
    $m = $emails();
    exigir_foto(!empty($t["ok"]) && count($m) === 1, "O e-mail com a foto não saiu: " . json_encode($t));
    $partes = preg_match('/boundary="([^"]+)"/', $m[0], $b) === 1 ? explode("--" . $b[1], $m[0]) : [];
    $anexo = null;
    foreach ($partes as $parte) {
        if (stripos($parte, "Content-Type: image/png") !== false) {
            $anexo = base64_decode(preg_replace('/\s+/', "", substr($parte, strpos($parte, "\r\n\r\n") + 4)));
        }
    }
    exigir_foto(stripos($m[0], "multipart/mixed") !== false && $anexo === $png && stripos($m[0], "Content-Disposition: inline; filename=") !== false,
        "O e-mail devia levar a foto anexada (os mesmos bytes): " . substr($m[0], 0, 600));

    // ---- o webhook: a âncora {imagem} com o link público da foto
    $wh = $api(["recurso" => "destinos", "acao" => "salvar", "id" => 0, "tipo" => "webhook", "nome" => "Webhook", "url" => "http://127.0.0.1:" . $porta_tg . "/gancho",
        "metodo" => "GET", "formato" => "query", "campo_nome" => ["texto", "foto"], "campo_valor" => ["{mensagem}", "{imagem}"]], true);
    exigir_foto(!empty($wh["ok"]), "Não criou o webhook: " . json_encode($wh));
    $pedidos_tg();
    $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$wh["id"], "qual" => "manha"], true);
    $p = $pedidos_tg();
    parse_str((string)parse_url($p[0]["uri"] ?? "", PHP_URL_QUERY), $q);
    exigir_foto(count($p) === 1 && ($q["foto"] ?? null) === "" && strpos($q["texto"] ?? "", "Seiko") !== false, "Desligada, a âncora {imagem} devia ficar vazia: " . json_encode($q));
    $api(["recurso" => "config", "acao" => "salvar", "imagem_webhook" => "1"], true);
    $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$wh["id"], "qual" => "manha"], true);
    $p = $pedidos_tg();
    parse_str((string)parse_url($p[0]["uri"] ?? "", PHP_URL_QUERY), $q);
    $link = (string)($q["foto"] ?? "");
    exigir_foto(strpos($link, $base . "/api.php?recurso=imagem&relogio=" . $rid . "&ate=") === 0, "A âncora {imagem} devia ter o link da foto: " . $link);
    [$codigo, $corpo, $tipo] = $sem_login($link);
    exigir_foto($codigo === 200 && $corpo === $png && $tipo === "image/png", "O link da foto devia abrir sem login: " . json_encode([$codigo, $tipo, strlen($corpo)]));
    [$codigo] = $sem_login(preg_replace('/chave=[0-9a-f]+/', "chave=" . str_repeat("0", 32), $link));
    exigir_foto($codigo === 404, "O link com a chave errada abriu: " . $codigo);
    $ate_velho = time() - 60;
    [$codigo] = $sem_login($base . "/api.php?recurso=imagem&relogio=" . $rid . "&ate=" . $ate_velho . "&chave=" . foto_link_chave($rid, $ate_velho));
    exigir_foto($codigo === 404, "O link vencido abriu: " . $codigo);
    [$codigo] = $sem_login($base . "/api.php?recurso=foto&relogio=" . $rid);
    exigir_foto($codigo === 401, "A foto sem o link assinado devia continuar pedindo login: " . $codigo);

    // ---- o webhook com arquivo (multipart), como o intermediário do Telegram (o alerta.php): o token no cabeçalho, a foto no
    // campo anexo e os campos conforme o quando (com a foto: conteudo e tipo_anexo; sem ela: mensagem)
    $alerta = ["recurso" => "destinos", "acao" => "salvar", "id" => 0, "tipo" => "webhook", "nome" => "Alerta", "url" => "http://127.0.0.1:" . $porta_tg . "/alerta.php",
        "metodo" => "POST", "formato" => "multipart", "campo_nome" => ["destinatario", "mensagem", "conteudo", "tipo_anexo"], "campo_valor" => ["@usuario", "{mensagem}", "{mensagem}", "foto"],
        "campo_quando" => ["sempre", "sem_arquivo", "com_arquivo", "com_arquivo"], "arquivo_campo" => "anexo", "arquivo_max_kb" => "2048",
        "cabecalho_nome" => ["X-ALERTA-TOKEN"], "cabecalho_valor" => ["token-do-alerta-123"]];
    foreach ([["metodo" => "GET"], ["arquivo_campo" => "anexo errado"], ["campo_quando" => ["sempre", "talvez", "sempre", "sempre"]], ["arquivo_max_kb" => "-1"]] as $ruim) {
        $mal = $api(array_merge($alerta, $ruim), true);
        exigir_foto(empty($mal["ok"]), "Aceitou o webhook com " . json_encode($ruim) . ": " . json_encode($mal));
    }
    $al = $api($alerta, true);
    exigir_foto(!empty($al["ok"]), "Não criou o webhook com arquivo: " . json_encode($al));
    $d = $destino("Alerta");
    // os parâmetros de antes da v73 viraram campos: os de texto, o do arquivo (com o limite em KB) e o cabeçalho, segredo
    exigir_foto($d["webhook"]["formato"] === "multipart" && $campo($d, "anexo")["tipo"] === "arquivo" && $campo($d, "anexo")["limite"] === 2048 && $campo($d, "anexo")["valor"] === "foto"
        && array_column(array_values(array_filter($d["campos"], function ($c) { return $c["lugar"] === "corpo" && $c["tipo"] === "texto"; })), "quando", "nome")
            === ["destinatario" => "sempre", "mensagem" => "sem_arquivo", "conteudo" => "com_arquivo", "tipo_anexo" => "com_arquivo"]
        && $campo($d, "mensagem")["limite"] === 3000 && $campo($d, "mensagem")["excedente"] === "continuar"
        && $campo($d, "X-ALERTA-TOKEN")["lugar"] === "cabecalho" && $campo($d, "X-ALERTA-TOKEN")["tipo"] === "segredo" && $campo($d, "X-ALERTA-TOKEN")["preenchido"] === true
        && strpos(json_encode($api(["recurso" => "destinos"])), "token-do-alerta-123") === false, "O webhook com arquivo lido: " . json_encode($d["campos"]));
    $pedidos_tg();
    $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$al["id"], "qual" => "manha"], true);
    $p = $pedidos_tg();
    exigir_foto(count($p) === 1 && $p[0]["uri"] === "/alerta.php" && strpos($p[0]["tipo"], "multipart/form-data") === 0 && $p[0]["token"] === "token-do-alerta-123"
        && array_keys($p[0]["post"]) === ["destinatario", "conteudo", "tipo_anexo"] && $p[0]["post"]["destinatario"] === "@usuario" && $p[0]["post"]["tipo_anexo"] === "foto"
        && strpos($p[0]["post"]["conteudo"], "Seiko Ação 5") !== false && base64_decode($p[0]["arquivos"]["anexo"]["dados"] ?? "") === $png
        && ($p[0]["arquivos"]["anexo"]["nome"] ?? "") === "Seiko-Acao-5.png", "Com a foto, o multipart devia levar o anexo e os campos com_arquivo: " . json_encode(array_map(function ($x) { unset($x["corpo"]); return $x; }, $p)));
    // maior que o limite: vai sem o arquivo, com os campos sem_arquivo
    sem_escopo(function () use ($rid) { sql("UPDATE foto SET dados = ? WHERE relogio_id = ?", [str_repeat("x", 3000), $rid]); });
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => (int)$al["id"], "arquivo_max_kb" => "2"], true);
    $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$al["id"], "qual" => "manha"], true);
    $p = $pedidos_tg();
    sem_escopo(function () use ($rid, $png) { sql("UPDATE foto SET dados = ? WHERE relogio_id = ?", [$png, $rid]); });
    exigir_foto(count($p) === 1 && $p[0]["arquivos"] === [] && array_keys($p[0]["post"]) === ["destinatario", "mensagem"],
        "Maior que o limite, o multipart devia ir sem o arquivo e com os campos sem_arquivo: " . json_encode(array_map(function ($x) { unset($x["corpo"]); return $x; }, $p)));
    // com a imagem_webhook desligada: sem o arquivo
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => (int)$al["id"], "arquivo_max_kb" => "2048"], true);
    $api(["recurso" => "config", "acao" => "salvar", "imagem_webhook" => "0"], true);
    $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$al["id"], "qual" => "manha"], true);
    $p = $pedidos_tg();
    exigir_foto(count($p) === 1 && $p[0]["arquivos"] === [] && array_keys($p[0]["post"]) === ["destinatario", "mensagem"] && strpos($p[0]["post"]["mensagem"], "Seiko") !== false,
        "Com a imagem_webhook desligada, o multipart devia ir só com o texto: " . json_encode(array_map(function ($x) { unset($x["corpo"]); return $x; }, $p)));

    // ---- Para quem e o {telegram} (v72): um pedido por pessoa, com o Telegram de Minha conta; quem não o tem fica de fora
    // (e entra no erro); o {arquivo_tipo} é o valor da família do arquivo (Tipos de arquivo); a família que não vai, vai sem
    $mal = $api(["recurso" => "conta", "acao" => "alterar", "contatos" => ["sinal_de_fumaca" => "x"]], true);
    exigir_foto(empty($mal["ok"]), "Aceitou um contato que não está cadastrado: " . json_encode($mal));
    // (o telegram solto, de antes da v73, vale como contatos[telegram])
    exigir_foto(!empty($api(["recurso" => "conta", "acao" => "alterar", "telegram" => "@dono_teste"], true)["ok"]), "Não gravou o Telegram do dono.");
    $meus = array_column($api(["recurso" => "conta"])["contatos"] ?? [], null, "identificador");
    exigir_foto(($meus["telegram"]["valor"] ?? null) === "@dono_teste" && $meus["telegram"]["ancora"] === "{telegram}", "O contato Telegram lido na conta: " . json_encode($meus));
    $ma = $api(["recurso" => "usuarios", "acao" => "salvar", "login" => "maria", "senha" => "Senha@123", "senha_confirmacao" => "Senha@123", "colecao_nova" => "nenhuma"], true);
    exigir_foto(!empty($ma["ok"]), "Não criou a maria: " . json_encode($ma));
    $maria = (int)sem_escopo(function () { return valor("SELECT id FROM usuario WHERE login = 'maria'"); });
    exigir_foto(!empty($api(["recurso" => "usuarios", "acao" => "dar_acesso", "login" => "maria", "colecao_id" => $master["colecao_id"]], true)["ok"]), "A maria não ganhou acesso à coleção.");
    $dono_id = (int)$master["usuario_id"];
    $mal = $api(["recurso" => "destinos", "acao" => "salvar", "id" => (int)$al["id"], "pessoa_id" => [999999]], true);
    exigir_foto(empty($mal["ok"]), "Aceitou para quem não vê a coleção: " . json_encode($mal));
    $mal = $api(["recurso" => "destinos", "acao" => "salvar", "id" => (int)$al["id"], "tipo_envia" => ["planilha" => "1"]], true);
    exigir_foto(empty($mal["ok"]), "Aceitou um tipo de arquivo desconhecido: " . json_encode($mal));
    $ok = $api(["recurso" => "destinos", "acao" => "salvar", "id" => (int)$al["id"], "pessoa_id" => ["", $dono_id, $maria], "tipo_valor" => ["imagem" => "foto_x"],
        "campo_nome" => ["destinatario", "mensagem", "conteudo", "tipo_anexo"], "campo_valor" => ["{telegram}", "{mensagem}", "{mensagem}", "{arquivo_tipo}"],
        "campo_quando" => ["sempre", "sem_arquivo", "com_arquivo", "com_arquivo"]], true);
    exigir_foto(!empty($ok["ok"]), "Não salvou o Para quem e os tipos: " . json_encode($ok));
    $api(["recurso" => "config", "acao" => "salvar", "imagem_webhook" => "1"], true);
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$al["id"], "qual" => "manha"], true);
    $p = $pedidos_tg();
    exigir_foto(empty($t["ok"]) && strpos(json_encode($t, JSON_UNESCAPED_UNICODE), "maria") !== false && count($p) === 1 && $p[0]["post"]["destinatario"] === "@dono_teste"
        && $p[0]["post"]["tipo_anexo"] === "foto_x" && base64_decode($p[0]["arquivos"]["anexo"]["dados"] ?? "") === $png,
        "Sem o Telegram da maria, só o pedido do dono devia sair (e o erro falar dela): " . json_encode([$t, array_map(function ($x) { unset($x["corpo"]); return $x; }, $p)], JSON_UNESCAPED_UNICODE));
    // a prévia do pedido (a API monta): as duas pessoas, os campos trocados, o arquivo e o erro da maria
    $d = $destino("Alerta");
    $pv = $d["previa"]["manha_envios"] ?? [];
    $linhas = array_column($pv[0]["linhas"] ?? [], null, "nome");
    exigir_foto(count($pv) === 2 && $pv[0]["pessoa"] === "dono" && $pv[0]["metodo"] === "POST" && $linhas["destinatario"]["valor"] === "@dono_teste"
        && $linhas["tipo_anexo"]["valor"] === "foto_x" && ($linhas["anexo"]["arquivo"]["nome"] ?? "") === "Seiko-Acao-5.png" && $linhas["anexo"]["arquivo"]["tamanho"] === strlen($png)
        && $linhas["X-ALERTA-TOKEN"]["valor"] === "••••••" && $linhas["X-ALERTA-TOKEN"]["lugar"] === "cabecalho" && $pv[1]["pessoa"] === "maria" && $pv[1]["erro"] !== null
        && strpos($pv[1]["erro"], "Telegram") !== false && $d["pessoas"] === [$dono_id, $maria]
        && strpos(json_encode($d), "token-do-alerta-123") === false, "A prévia do envio: " . json_encode([$pv, $d["pessoas"]], JSON_UNESCAPED_UNICODE));
    sem_escopo(function () use ($maria) {
        sql("INSERT INTO usuario_contato (usuario_id, contato_tipo_id, valor) VALUES (?, ?, '123456789')", [$maria, (int)valor("SELECT id FROM contato_tipo WHERE identificador = 'telegram'")]);
    });
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$al["id"], "qual" => "manha"], true);
    $p = $pedidos_tg();
    exigir_foto(!empty($t["ok"]) && count($p) === 2 && $p[0]["post"]["destinatario"] === "@dono_teste" && $p[1]["post"]["destinatario"] === "123456789",
        "Com o Telegram das duas, um pedido para cada: " . json_encode([$t, array_column(array_column($p, "post"), "destinatario")]));
    // a imagem que não vai (Tipos de arquivo): os pedidos sem o arquivo, com os campos sem_arquivo
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => (int)$al["id"], "pessoa_id" => [""], "tipo_envia" => ["imagem" => "0"]], true);
    $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$al["id"], "qual" => "manha"], true);
    $p = $pedidos_tg();
    exigir_foto(count($p) === 1 && $p[0]["arquivos"] === [] && array_keys($p[0]["post"]) === ["destinatario", "mensagem"] && $p[0]["post"]["destinatario"] === "@dono_teste",
        "Com a imagem que não vai (e Para quem vazio: o dono), o pedido sem o arquivo: " . json_encode(array_map(function ($x) { unset($x["corpo"]); return $x; }, $p)));
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => (int)$al["id"], "tipo_envia" => ["imagem" => "1"]], true);
    // a foto por destino: 0 vence a opção ligada; 1 vence a desligada
    $api(["recurso" => "destinos", "acao" => "foto", "id" => (int)$al["id"], "foto" => "0"], true);
    $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$al["id"], "qual" => "manha"], true);
    $p = $pedidos_tg();
    exigir_foto(count($p) === 1 && $p[0]["arquivos"] === [] && $destino("Alerta")["foto"]["ligada"] === false, "A foto desligada no destino devia vencer a opção ligada: " . json_encode(array_column($p, "arquivos")));
    $api(["recurso" => "config", "acao" => "salvar", "imagem_webhook" => "0"], true);
    $api(["recurso" => "destinos", "acao" => "foto", "id" => (int)$al["id"], "foto" => "1"], true);
    $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$al["id"], "qual" => "manha"], true);
    $p = $pedidos_tg();
    $d = $destino("Alerta");
    exigir_foto(count($p) === 1 && base64_decode($p[0]["arquivos"]["anexo"]["dados"] ?? "") === $png && $d["foto"] === ["opcao" => "imagem_webhook", "servico" => false, "escolha" => 1, "ligada" => true],
        "A foto ligada no destino devia vencer a opção desligada: " . json_encode([$d["foto"], array_keys($p[0]["arquivos"] ?? [])]));
    $api(["recurso" => "destinos", "acao" => "foto", "id" => (int)$al["id"], "foto" => ""], true);

    // ---- os servidores de e-mail (v72): o smtp_salvar virou o padrão (Meu servidor); outro servidor, e o destino de e-mail
    // escolhe por qual sai (o remetente diz qual); o padrão excluído: outro vira o padrão e o destino volta a ele
    $cv = $api(["recurso" => "conta"]);
    exigir_foto(count($cv["servidores_email"]) === 1 && $cv["servidores_email"][0]["nome"] === "Meu servidor" && $cv["servidores_email"][0]["padrao"] === true,
        "O servidor do smtp_salvar devia ser o padrão, Meu servidor: " . json_encode($cv["servidores_email"]));
    $padrao_id = $cv["servidores_email"][0]["id"];
    $out = $api(["recurso" => "conta", "acao" => "servidor_salvar", "id" => 0, "nome" => "Outro", "host" => "127.0.0.1", "porta" => $porta_smtp, "seguranca" => "nada",
        "remetente" => "outro@exemplo.com"], true);
    exigir_foto(!empty($out["ok"]) && count($out["servidores_email"]) === 2 && $out["servidores_email"][0]["id"] === $padrao_id, "Não criou o segundo servidor: " . json_encode($out));
    $mal = $api(["recurso" => "destinos", "acao" => "salvar", "id" => (int)$em["id"], "servidor_id" => 999999], true);
    exigir_foto(empty($mal["ok"]), "Aceitou um servidor que não é do dono: " . json_encode($mal));
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => (int)$em["id"], "servidor_id" => (int)$out["id"]], true);
    $emails();
    $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$em["id"], "qual" => "texto"], true);
    $m = $emails();
    exigir_foto(count($m) === 1 && stripos($m[0], "From:") !== false && strpos($m[0], "outro@exemplo.com") !== false && strpos($m[0], "relogios@exemplo.com") === false,
        "O e-mail devia sair pelo servidor escolhido (Outro): " . substr($m[0] ?? "", 0, 500));
    $te = $api(["recurso" => "conta", "acao" => "servidor_testar", "id" => (int)$out["id"], "para" => "voce@exemplo.com"], true);
    $m = $emails();
    exigir_foto(!empty($te["ok"]) && $te["teste"]["envio"]["ok"] === true && count($m) === 1 && strpos($m[0], "outro@exemplo.com") !== false, "O teste do servidor Outro: " . json_encode($te));
    $ex = $api(["recurso" => "conta", "acao" => "servidor_excluir", "id" => (int)$out["id"]], true);
    exigir_foto(!empty($ex["ok"]) && count($ex["servidores_email"]) === 1 && $destino("E-mail")["email"]["servidor_id"] === null, "Excluído, o destino devia voltar ao padrão: " . json_encode($ex));
    $api(["recurso" => "destinos", "acao" => "testar", "id" => (int)$em["id"], "qual" => "texto"], true);
    $m = $emails();
    exigir_foto(count($m) === 1 && strpos($m[0], "relogios@exemplo.com") !== false, "Sem servidor escolhido, o e-mail devia sair pelo padrão: " . substr($m[0] ?? "", 0, 400));

    // ---- os campos como cadastro: um webhook JSON montado campo a campo (nada dele está no código)
    $jw = $api(["recurso" => "destinos", "acao" => "salvar", "id" => 0, "tipo" => "webhook", "nome" => "API JSON", "metodo" => "POST", "formato" => "json",
        "url" => "http://127.0.0.1:" . $porta_tg . "/api/{canal}", "campo_nome" => ["canal", "content"], "campo_lugar" => ["variavel", "corpo"], "campo_tipo" => ["texto", "texto"],
        "campo_valor" => ["geral", "{titulo}: {mensagem}"], "campo_quando" => ["sempre", "sempre"], "campo_limite" => ["0", "60"], "campo_excedente" => ["cortar", "cortar"]], true);
    exigir_foto(!empty($jw["ok"]), "Não criou o webhook JSON pela lista de campos: " . json_encode($jw));
    $jid = (int)$jw["id"];
    $novo = function ($campos) use ($api, $jid) { return $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $jid, "campo_id" => 0] + $campos, true); };
    // as recusas: o lugar que não é do transporte, o tipo que não é do lugar, o arquivo fora do multipart, a variável com nome de âncora do sistema, o limite
    foreach ([["nome" => "x", "lugar" => "assunto"], ["nome" => "x", "lugar" => "cabecalho", "tipo" => "numero"], ["nome" => "x", "lugar" => "corpo", "tipo" => "arquivo"],
        ["nome" => "titulo", "lugar" => "variavel"], ["nome" => "x", "lugar" => "corpo", "limite" => "-1"], ["nome" => "x", "lugar" => "corpo", "excedente" => "some"],
        ["nome" => "", "lugar" => "corpo"], ["nome" => "com espaço", "lugar" => "cabecalho"]] as $ruim) {
        $mal = $novo($ruim);
        exigir_foto(empty($mal["ok"]), "Aceitou o campo " . json_encode($ruim) . ": " . json_encode($mal));
    }
    foreach ([["nome" => "tts", "lugar" => "corpo", "tipo" => "sim_nao", "valor" => "não"], ["nome" => "prioridade", "lugar" => "corpo", "tipo" => "numero", "valor" => "3"],
        ["nome" => "embeds.0.image.url", "lugar" => "corpo", "valor" => "{imagem}"], ["nome" => "extra", "lugar" => "corpo", "tipo" => "json", "valor" => "{\"a\": [1, 2]}"],
        ["nome" => "wait", "lugar" => "endereco", "valor" => "true"], ["nome" => "X-Chave", "lugar" => "cabecalho", "tipo" => "segredo", "valor" => "segredo-da-api-456"],
        ["nome" => "X-Canal", "lugar" => "cabecalho", "valor" => "{canal}"], ["nome" => "apagar", "lugar" => "corpo", "valor" => "some"]] as $bom) {
        $r = $novo($bom);
        exigir_foto(!empty($r["ok"]) && $r["campo_id"] > 0, "Não criou o campo " . json_encode($bom) . ": " . json_encode($r));
    }
    $d = $destino("API JSON");
    exigir_foto(array_column($d["campos"], "nome") === ["canal", "content", "tts", "prioridade", "embeds.0.image.url", "extra", "wait", "X-Chave", "X-Canal", "apagar"]
        && $campo($d, "X-Chave")["valor"] === null && $campo($d, "X-Chave")["preenchido"] === true && strpos(json_encode($d), "segredo-da-api-456") === false
        && in_array("numero", array_column($d["campo_opcoes"]["lugares"], "tipos", "chave")["corpo"], true)
        && array_column($d["campo_opcoes"]["lugares"], "tipos", "chave")["cabecalho"] === ["texto", "segredo"], "Os campos do webhook JSON: " . json_encode($d["campos"]));
    // excluir e mover: o campo sai, e o tts sobe para antes do content
    exigir_foto(!empty($api(["recurso" => "destinos", "acao" => "campo_excluir", "id" => $jid, "campo_id" => $campo($d, "apagar")["id"]], true)["ok"]), "Não excluiu o campo.");
    exigir_foto(empty($api(["recurso" => "destinos", "acao" => "campo_excluir", "id" => $jid, "campo_id" => 999999], true)["ok"]), "Excluiu um campo que não existe.");
    exigir_foto(!empty($api(["recurso" => "destinos", "acao" => "campo_mover", "id" => $jid, "campo_id" => $campo($d, "tts")["id"], "para" => "cima"], true)["ok"]), "Não moveu o campo.");
    // mudar um campo: só o que vem muda; o segredo com o valor vazio mantém o guardado
    $r = $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $jid, "campo_id" => $campo($d, "X-Chave")["id"], "valor" => ""], true);
    $r2 = $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $jid, "campo_id" => $campo($d, "prioridade")["id"], "valor" => "5"], true);
    $d = $destino("API JSON");
    exigir_foto(!empty($r["ok"]) && !empty($r2["ok"]) && array_column($d["campos"], "nome") === ["canal", "tts", "content", "prioridade", "embeds.0.image.url", "extra", "wait", "X-Chave", "X-Canal"]
        && $campo($d, "X-Chave")["preenchido"] === true && $campo($d, "prioridade")["valor"] === "5" && $campo($d, "prioridade")["tipo"] === "numero",
        "Depois de excluir, mover e mudar: " . json_encode($d["campos"]));
    $api(["recurso" => "config", "acao" => "salvar", "imagem_webhook" => "1"], true);
    $pedidos_tg();
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => $jid, "qual" => "manha"], true);
    $p = $pedidos_tg();
    $j = json_decode(base64_decode($p[0]["corpo"] ?? ""), true);
    // o pedido: a variável no endereço e num cabeçalho (e não no corpo), o campo do endereço na query, o segredo no cabeçalho,
    // o corpo JSON com os tipos e o nome com ponto, e o content cortado no limite (60)
    exigir_foto(!empty($t["ok"]) && count($p) === 1 && $p[0]["metodo"] === "POST" && $p[0]["uri"] === "/api/geral?wait=true" && $p[0]["tipo"] === "application/json"
        && ($p[0]["cabecalhos"]["HTTP_X_CHAVE"] ?? "") === "segredo-da-api-456" && ($p[0]["cabecalhos"]["HTTP_X_CANAL"] ?? "") === "geral"
        && $j["tts"] === false && $j["prioridade"] === 5 && $j["extra"] === ["a" => [1, 2]] && strpos($j["embeds"][0]["image"]["url"], "recurso=imagem") !== false
        && mb_strlen($j["content"]) === 60 && strpos($j["content"], "Relógios: ") === 0 && !array_key_exists("canal", $j) && !array_key_exists("wait", $j) && array_keys($j)[0] === "tts",
        "O pedido do webhook JSON: " . json_encode([$t, array_map(function ($x) { unset($x["corpo"]); return $x; }, $p), $j], JSON_UNESCAPED_UNICODE));
    // a prévia mostra o segredo mascarado e o endereço montado
    $pv = $d["previa"]["manha_envios"];
    exigir_foto(count($pv) === 1 && substr($pv[0]["url"], -20) === "/api/geral?wait=true" && array_column($pv[0]["linhas"], "valor", "nome")["X-Chave"] === "••••••"
        && strpos(json_encode($pv), "segredo-da-api-456") === false, "A prévia do webhook JSON: " . json_encode($pv, JSON_UNESCAPED_UNICODE));
    // o limite que continua em outro envio: a mensagem longa vai em partes de até 300 caracteres no campo (o título em cada uma)
    $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $jid, "campo_id" => $campo($d, "content")["id"], "limite" => "300", "excedente" => "continuar"], true);
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => $jid, "modelo_dia" => $longo], true);
    $pedidos_tg();
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => $jid, "qual" => "manha"], true);
    $p = $pedidos_tg();
    $partes = array_map(function ($x) { return json_decode(base64_decode($x["corpo"]), true)["content"]; }, $p);
    exigir_foto(!empty($t["ok"]) && count($p) >= 8 && max(array_map("mb_strlen", $partes)) <= 300 && min(array_map("mb_strlen", array_slice($partes, 0, -1))) > 200
        && substr_count(implode(" ", array_map(function ($x) { return substr($x, strlen("Relógios: ")); }, $partes)), "Texto comprido do relógio Seiko Ação 5.") === 60,
        "A mensagem longa devia continuar em outros envios, inteira: " . json_encode([$t, array_map("mb_strlen", $partes)]));
    // o limite que não deixa espaço para a mensagem é um erro (e não um laço)
    $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $jid, "campo_id" => $campo($d, "content")["id"], "limite" => "5"], true);
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => $jid, "qual" => "manha"], true);
    exigir_foto(empty($t["ok"]) && strpos(json_encode($t, JSON_UNESCAPED_UNICODE), "content") !== false && $pedidos_tg() === [], "O limite sem espaço devia ser um erro: " . json_encode($t, JSON_UNESCAPED_UNICODE));
    $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $jid, "campo_id" => $campo($d, "content")["id"], "limite" => "0"], true);
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => $jid, "modelo_dia" => ""], true);
    // o serviço que recusa: o erro leva o que ele disse, sem o segredo
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => $jid, "url" => "http://127.0.0.1:" . $porta_tg . "/recusa/{canal}"], true);
    $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $jid, "campo_id" => 0, "nome" => "chave", "lugar" => "endereco", "tipo" => "segredo", "valor" => "segredo-da-url-789"], true);
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => $jid, "qual" => "texto"], true);
    $pedidos_tg();
    exigir_foto(empty($t["ok"]) && strpos(json_encode($t), "chat not found") !== false && strpos(json_encode($t), "400") !== false && strpos(json_encode($t), "segredo-da-url-789") === false,
        "O erro do serviço devia vir no erro do envio, sem o segredo: " . json_encode($t));
    exigir_foto(!empty($api(["recurso" => "destinos", "acao" => "excluir", "id" => $jid, "confirmar" => 1], true)["ok"]), "Não excluiu o webhook JSON.");

    // ---- as regras do arquivo: quantas quiser; a mais específica vale (image/png antes de image/*)
    $aid = (int)$al["id"];
    $mal = $api(["recurso" => "destinos", "acao" => "regra_salvar", "id" => $aid, "regra_id" => 0, "padrao" => "imagens"], true);
    exigir_foto(empty($mal["ok"]), "Aceitou um padrão de arquivo inválido: " . json_encode($mal));
    $mal = $api(["recurso" => "destinos", "acao" => "regra_salvar", "id" => $aid, "regra_id" => 0, "padrao" => "image/*"], true);
    exigir_foto(empty($mal["ok"]), "Aceitou duas regras para o mesmo padrão: " . json_encode($mal));
    $rg = $api(["recurso" => "destinos", "acao" => "regra_salvar", "id" => $aid, "regra_id" => 0, "padrao" => "image/png", "envia" => "1", "valor" => "figura_png"], true);
    exigir_foto(!empty($rg["ok"]) && $rg["regra_id"] > 0 && array_column($destino("Alerta")["regras"], "padrao")[0] === "image/png", "Não criou a regra do PNG: " . json_encode([$rg, $destino("Alerta")["regras"]]));
    $api(["recurso" => "config", "acao" => "salvar", "imagem_webhook" => "1"], true);
    $pedidos_tg();
    $api(["recurso" => "destinos", "acao" => "testar", "id" => $aid, "qual" => "manha"], true);
    $p = $pedidos_tg();
    exigir_foto(count($p) === 1 && ($p[0]["post"]["tipo_anexo"] ?? "") === "figura_png", "A regra mais específica devia valer: " . json_encode(array_column($p, "post")));
    exigir_foto(!empty($api(["recurso" => "destinos", "acao" => "regra_excluir", "id" => $aid, "regra_id" => (int)$rg["regra_id"]], true)["ok"]), "Não excluiu a regra.");
    $api(["recurso" => "destinos", "acao" => "testar", "id" => $aid, "qual" => "manha"], true);
    $p = $pedidos_tg();
    exigir_foto(count($p) === 1 && ($p[0]["post"]["tipo_anexo"] ?? "") === "foto_x", "Sem a regra do PNG, vale a da família: " . json_encode(array_column($p, "post")));
    $api(["recurso" => "config", "acao" => "salvar", "imagem_webhook" => "0"], true);

    // ---- os contatos das pessoas são cadastro (o master): um contato novo vira âncora de qualquer destino
    foreach ([["identificador" => "9zap", "nome" => "WhatsApp"], ["identificador" => "email", "nome" => "E-mail"], ["identificador" => "whatsapp", "nome" => ""], ["identificador" => "telegram", "nome" => "Outro"]] as $ruim) {
        $mal = $api(["recurso" => "conta", "acao" => "contato_salvar", "contato_id" => 0] + $ruim, true);
        exigir_foto(empty($mal["ok"]), "Aceitou o contato " . json_encode($ruim) . ": " . json_encode($mal));
    }
    $ct = $api(["recurso" => "conta", "acao" => "contato_salvar", "contato_id" => 0, "identificador" => "whatsapp", "nome" => "WhatsApp"], true);
    exigir_foto(!empty($ct["ok"]) && $ct["contato_id"] > 0 && count($ct["contatos"]) === 2, "Não criou o contato WhatsApp: " . json_encode($ct));
    exigir_foto(!empty($api(["recurso" => "conta", "acao" => "alterar", "contatos" => ["whatsapp" => "+55 54 99999-0000"]], true)["ok"]), "Não gravou o WhatsApp do dono.");
    exigir_foto(in_array("{whatsapp}", array_column($api(["recurso" => "destinos"])["ancoras_envio"], "ancora"), true), "O contato novo devia ser uma âncora dos destinos.");

    // ---- o e-mail pelos campos: Para com a âncora {email} de cada pessoa, CC, CCO (só no envelope), Responder a e o assunto
    sem_escopo(function () use ($dono_id, $maria) {
        sql("UPDATE usuario SET email = 'dono@exemplo.com' WHERE id = ?", [$dono_id]);
        sql("UPDATE usuario SET email = 'maria@exemplo.com' WHERE id = ?", [$maria]);
    });
    $eid = (int)$em["id"];
    $d = $destino("E-mail");
    exigir_foto(array_column($d["campos"], "lugar") === ["para", "assunto", "corpo", "anexo"] && $campo($d, "para")["valor"] === "voce@exemplo.com" && $campo($d, "anexo")["tipo"] === "arquivo",
        "Os campos do destino de e-mail: " . json_encode($d["campos"]));
    $mal = $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $eid, "campo_id" => 0, "nome" => "x", "lugar" => "cabecalho"], true);
    exigir_foto(empty($mal["ok"]), "Aceitou no e-mail um lugar que é do pedido HTTP: " . json_encode($mal));
    $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $eid, "campo_id" => $campo($d, "para")["id"], "valor" => "{email}"], true);
    $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $eid, "campo_id" => $campo($d, "assunto")["id"], "valor" => "[{login}] {titulo}"], true);
    $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $eid, "campo_id" => $campo($d, "corpo")["id"], "valor" => "{mensagem}\n\nWhatsApp: {whatsapp}"], true);
    foreach ([["nome" => "copia", "lugar" => "cc", "valor" => "oficina@exemplo.com, outra@exemplo.com"], ["nome" => "oculta", "lugar" => "cco", "valor" => "arquivo@exemplo.com"],
        ["nome" => "resposta", "lugar" => "responder", "valor" => "responda@exemplo.com"]] as $c) {
        exigir_foto(!empty($api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $eid, "campo_id" => 0] + $c, true)["ok"]), "Não criou o campo " . $c["nome"] . " do e-mail.");
    }
    // a maria não tem o WhatsApp: fica de fora, e o erro diz o que falta; o dono recebe
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => $eid, "pessoa_id" => ["", $dono_id, $maria]], true);
    $emails();
    $t = $api(["recurso" => "destinos", "acao" => "testar", "id" => $eid, "qual" => "texto"], true);
    $m = $emails();
    $assunto = preg_match('/^Subject: =\?UTF-8\?B\?([^?]+)\?=/m', $m[0] ?? "", $x) === 1 ? base64_decode($x[1]) : "";
    $partes_m = preg_match('/boundary="([^"]+)"/', $m[0] ?? "", $b) === 1 ? explode("--" . $b[1], $m[0]) : [$m[0] ?? ""];
    $texto_m = "";
    foreach ($partes_m as $parte) {
        if (stripos($parte, "Content-Type: text/plain") !== false) {
            $texto_m = base64_decode(preg_replace('/\s+/', "", substr($parte, strpos($parte, "\r\n\r\n") + 4)));
        }
    }
    preg_match_all('/^X-Envelope: <([^>]+)>/m', $m[0] ?? "", $env);
    exigir_foto(empty($t["ok"]) && strpos(json_encode($t, JSON_UNESCAPED_UNICODE), "maria") !== false && strpos(json_encode($t, JSON_UNESCAPED_UNICODE), "WhatsApp") !== false && count($m) === 1
        && preg_match('/^To: dono@exemplo\.com\r?$/m', $m[0]) === 1 && preg_match('/^Cc: oficina@exemplo\.com, outra@exemplo\.com\r?$/m', $m[0]) === 1
        && preg_match('/^Reply-To: responda@exemplo\.com\r?$/m', $m[0]) === 1 && stripos($m[0], "Bcc:") === false && preg_match('/^(To|Cc|Reply-To):.*arquivo@exemplo\.com/m', $m[0]) !== 1
        && $env[1] === ["dono@exemplo.com", "oficina@exemplo.com", "outra@exemplo.com", "arquivo@exemplo.com"] && $assunto === "[dono] Relógios"
        && strpos($texto_m, "WhatsApp: +55 54 99999-0000") !== false,
        "O e-mail pelos campos (Para de cada pessoa, CC, CCO no envelope, Responder a): " . json_encode([$t, $env[1], $assunto, $texto_m, substr($m[0] ?? "", 0, 700)], JSON_UNESCAPED_UNICODE));
    // de volta ao de antes (o Para fixo, sem pessoas), para o resto do teste
    foreach (["copia", "oculta", "resposta"] as $n) {
        $api(["recurso" => "destinos", "acao" => "campo_excluir", "id" => $eid, "campo_id" => $campo($destino("E-mail"), $n)["id"]], true);
    }
    $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $eid, "campo_id" => $campo($d, "corpo")["id"], "valor" => "{mensagem}"], true);
    $api(["recurso" => "destinos", "acao" => "campo_salvar", "id" => $eid, "campo_id" => $campo($d, "assunto")["id"], "valor" => "{titulo}"], true);
    $api(["recurso" => "destinos", "acao" => "salvar", "id" => $eid, "pessoa_id" => [""], "para" => "voce@exemplo.com"], true);
    // o contato sai: o valor das pessoas vai junto, e a âncora deixa de existir
    $ex = $api(["recurso" => "conta", "acao" => "contato_excluir", "contato_id" => (int)$ct["contato_id"]], true);
    exigir_foto(!empty($ex["ok"]) && count($ex["contatos"]) === 1 && (int)sem_escopo(function () { return valor("SELECT COUNT(*) FROM usuario_contato c JOIN contato_tipo t ON t.id = c.contato_tipo_id WHERE t.identificador = 'whatsapp'"); }) === 0,
        "Não excluiu o contato WhatsApp: " . json_encode($ex));

    // ---- o Web Push: o link da foto no conteúdo, só com a imagem_push ligada; e o sw.js mostra a imagem
    $wp = $api(["recurso" => "destinos", "acao" => "salvar", "id" => 0, "tipo" => "webpush", "nome" => "Push"], true);
    exigir_foto(!empty($wp["ok"]), "Não criou o Web Push: " . json_encode($wp));
    destinos(true);
    $dp = destinos()[(int)$wp["id"]];
    cfg(null);
    exigir_foto(destino_foto($dp, $rid) === null, "Com a imagem_push desligada, o Web Push não devia levar a foto.");
    $api(["recurso" => "config", "acao" => "salvar", "imagem_push" => "1"], true);
    $GLOBALS["OPCOES_VERSAO"] = ($GLOBALS["OPCOES_VERSAO"] ?? 0) + 1;
    cfg(null);
    // sem o endereço do sistema (o cron, fora de um pedido), não há link; com ele, há
    exigir_foto(foto_link($rid) === null, "Sem o endereço do sistema, o link da foto devia ser null.");
    sis_set("url_sistema", $base);
    $fp = destino_foto($dp, $rid);
    $c = webpush_conteudo("Relógios", "Hoje: Seiko", $fp["link"] ?? null);
    exigir_foto($fp !== null && strpos((string)$c["imagem"], "recurso=imagem&relogio=" . $rid) !== false && !array_key_exists("imagem", webpush_conteudo("Relógios", "x")),
        "O conteúdo do Web Push devia ter o link da foto: " . json_encode($c));
    exigir_foto(strpos((string)file_get_contents($raiz . "/sw.js"), "opcoes.image = d.imagem") !== false, "O sw.js devia mostrar a imagem da notificação.");

    $log = (string)@file_get_contents($pasta . "/servidor.log");
    exigir_foto(!preg_match('/PHP (Fatal|Warning|Notice|Deprecated)/', $log), "O servidor registrou erro de PHP:\n" . $log);
    $saida = 0;
} catch (Throwable $e) {
    fwrite(STDERR, "FALHOU: " . $e->getMessage() . " (" . basename($e->getFile()) . ":" . $e->getLine() . ")\n");
} finally {
    foreach ($processos as $pr) {
        proc_terminate($pr);
        proc_close($pr);
    }
    apagar_pasta($pasta);
}
if ($saida === 0) {
    echo "A foto do relógio nas mensagens: o destino Telegram (o token cifrado, nunca devolvido) manda a foto pelo sendPhoto; o e-mail, anexada; o webhook, o link público e assinado (que vence) e, no multipart, a foto como arquivo (com o token, os campos de cada caso e o limite); o Web Push, o link; nos três níveis, cada serviço com a sua opção, ou a escolha de cada destino. O motor de envio: o Telegram só por cadastro; os campos criados, mudados, movidos e excluídos; o limite que corta e o que continua em outro envio; a variável, o endereço, o cabeçalho, o segredo mascarado e o JSON com os tipos; um envio por pessoa de Para quem com as âncoras dela (o Telegram e um contato cadastrado); as regras do arquivo; o e-mail com CC, CCO e Responder a, pelo servidor que o destino escolhe.\n";
}
exit($saida);
