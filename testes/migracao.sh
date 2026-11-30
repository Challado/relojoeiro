#!/usr/bin/env bash
# O teste da atualização: um banco instalado por uma versão anterior do sistema (com dados) passa para o código de agora
# pelas migrações, como no servidor de quem usa (git pull e Configuração › Aplicar). Para cada banco: um banco vazio, a
# instalação e o usuário de teste com o código da versão anterior (uma cópia dela numa pasta temporária, pelo git
# worktree), dados pela API dela (um relógio com valores, leituras de carga, uma sessão no pulso, um documento e um
# acessório), e então o código de agora: as migrações pendentes, aplicar, e a conferência (nenhuma pendente depois, o
# relógio e os dados de antes lidos pela API de agora, a ficha, a página Hoje, tudo sem recurso e nenhum aviso do PHP).
#
#   testes/migracao.sh                      os quatro: sqlite pgsql mysql firebird, a partir do commit anterior (HEAD~1)
#   testes/migracao.sh sqlite firebird      só esses
#   MIGRACAO_BASE=origin/main testes/migracao.sh    a partir de outra versão (um commit, uma tag, um ramo); no CI, o main de
#                                           antes do push: o mesmo caminho do servidor de quem usa ao fazer o git pull
#
# Os bancos e o acesso são os do teste de paridade (testes/config.teste.php), com outro nome de banco (TESTE_BANCO, padrão
# relogios_mig_teste; o arquivo do Firebird ganha "_mig"), APAGADO e recriado; as portas a partir de TESTE_PORTA_MIG (padrão
# 8150, duas por banco). Sem migração nova entre as duas versões, confere do mesmo jeito (o banco já fica em dia).
# Termina com 0 se tudo passou.
set -u
cd "$(dirname "$0")/.." || exit 2
RAIZ=$(pwd)

BANCOS=()
for a in "$@"; do
  case "$a" in
    sqlite|pgsql|mysql|firebird) BANCOS+=("$a") ;;
    *) echo "Não conheço \"$a\". Uso: testes/migracao.sh [sqlite] [pgsql] [mysql] [firebird]" >&2; exit 2 ;;
  esac
done
[ ${#BANCOS[@]} -eq 0 ] && BANCOS=(sqlite pgsql mysql firebird)

BASE="${MIGRACAO_BASE:-HEAD~1}"
# no CI, a base é o main de antes do push (github.event.before); num ramo novo ele vem só com zeros: o commit anterior
case "$BASE" in
  ""|0000000000000000000000000000000000000000) BASE="HEAD~1" ;;
esac
if ! git rev-parse --verify -q "$BASE^{commit}" > /dev/null; then
  echo "A versão anterior ($BASE) não está no git desta cópia (no CI: fetch-depth 0)." >&2
  exit 2
fi
export TESTE_BANCO="${TESTE_BANCO_MIG:-relogios_mig_teste}"
FB_BASE="${TESTE_FB_ARQUIVO:-/var/lib/firebird/3.0/data/relogios_teste.fdb}"
export TESTE_FB_ARQUIVO="${FB_BASE%.fdb}_mig.fdb"
case "$TESTE_BANCO$TESTE_FB_ARQUIVO" in
  *teste*teste*) ;;
  *) echo "O banco do teste precisa ter \"teste\" no nome: ele é apagado e recriado." >&2; exit 2 ;;
esac
PASTA=$(mktemp -d "${TMPDIR:-/tmp}/relojoeiro-migracao.XXXXXX")
VELHO="$PASTA/versao-anterior"
git worktree add -q --detach "$VELHO" "$BASE" || exit 2
SERVIDOR=""
limpar() {
  [ -n "$SERVIDOR" ] && kill "$SERVIDOR" 2>/dev/null
  git -C "$RAIZ" worktree remove --force "$VELHO" 2>/dev/null
}
trap limpar EXIT
trap 'exit 130' INT TERM
PORTA0="${TESTE_PORTA_MIG:-8150}"
TOKEN="X-Api-Token: token-de-teste-123"
echo "Da versão $(git log --oneline -1 "$BASE" | cut -c1-70) para a de agora ($(git log --oneline -1 HEAD | cut -c1-70))"

# o banco vazio (como no paridade.sh)
preparar() {
  case $1 in
    sqlite) rm -f "$RELOGIOS_TESTE_PASTA/sqlite.sqlite"* ;;
    pgsql)
      PGOPTIONS="--client-min-messages=warning" PGPASSWORD="${TESTE_PG_SENHA:-teste}" psql -h "${TESTE_PG_HOST:-127.0.0.1}" -p "${TESTE_PG_PORTA:-5432}" \
        -U "${TESTE_PG_USUARIO:-postgres}" -q -d postgres -c "DROP DATABASE IF EXISTS $TESTE_BANCO" -c "CREATE DATABASE $TESTE_BANCO" ;;
    mysql)
      mysql -h "${TESTE_MYSQL_HOST:-127.0.0.1}" -P "${TESTE_MYSQL_PORTA:-3306}" -u "${TESTE_MYSQL_USUARIO:-teste}" -p"${TESTE_MYSQL_SENHA:-teste}" \
        -e "DROP DATABASE IF EXISTS $TESTE_BANCO; CREATE DATABASE $TESTE_BANCO COLLATE utf8mb4_general_ci" ;;
    firebird)
      local u="${TESTE_FB_USUARIO:-SYSDBA}" s="${TESTE_FB_SENHA:-masterkey}" h="${TESTE_FB_HOST:-localhost}"
      echo "CONNECT '$h:$TESTE_FB_ARQUIVO' USER '$u' PASSWORD '$s'; DROP DATABASE; QUIT;" | isql-fb -q >/dev/null 2>&1
      echo "CREATE DATABASE '$h:$TESTE_FB_ARQUIVO' USER '$u' PASSWORD '$s' PAGE_SIZE 16384 DEFAULT CHARACTER SET UTF8; QUIT;" | isql-fb -q ;;
  esac
}

# um servidor com o código de uma pasta, na porta; espera ele responder
subir() {
  php -S "127.0.0.1:$2" -t "$1" >> "$3" 2>&1 &
  SERVIDOR=$!
  local n=0
  until curl -s -o /dev/null "http://127.0.0.1:$2/api.php"; do
    n=$((n + 1)); [ $n -gt 100 ] && return 1
    sleep 0.1
  done
}
descer() {
  kill "$SERVIDOR" 2>/dev/null; wait "$SERVIDOR" 2>/dev/null; SERVIDOR=""
}
# um valor de uma resposta JSON pelo caminho (a.b.0.c); vazio se não tem
json() {
  php -r '$j = json_decode(stream_get_contents(STDIN), true); foreach (explode(".", $argv[1]) as $k) { $j = is_array($j) && array_key_exists($k, $j) ? $j[$k] : null; } echo is_array($j) ? json_encode($j) : (is_bool($j) ? ($j ? "true" : "false") : (string)$j);' "$1"
}

FALHOU=0
i=0
for b in "${BANCOS[@]}"; do
  export RELOGIOS_DB=$b RELOGIOS_TESTE_PASTA="$PASTA/$b"
  mkdir -p "$RELOGIOS_TESTE_PASTA"
  LOG="$PASTA/$b.servidor.log"
  pv=$((PORTA0 + 2 * i)); pn=$((pv + 1)); i=$((i + 1))
  erros=()
  # a versão anterior: a instalação, o usuário e os dados
  export RELOGIOS_CONFIG="$VELHO/testes/config.teste.php"
  if ! { preparar "$b" && (cd "$VELHO" && php instalar.php); } > "$PASTA/$b.log" 2>&1; then
    echo "$b: a instalação da versão anterior falhou:"; tail -3 "$PASTA/$b.log" | sed 's/^/    /'; FALHOU=1; continue
  fi
  subir "$VELHO" $pv "$LOG" || { echo "$b: o servidor da versão anterior não subiu"; FALHOU=1; continue; }
  A="http://127.0.0.1:$pv/api.php"
  # o primeiro usuário pela API, com o token (o jeito de qualquer versão)
  curl -s -H "$TOKEN" --data-urlencode recurso=usuarios --data-urlencode acao=salvar --data-urlencode login=teste --data-urlencode senha=Senha@123 \
    --data-urlencode senha_confirmacao=Senha@123 "$A" >> "$PASTA/$b.log" 2>&1
  R=$(curl -s -H "$TOKEN" -d recurso=relogio -d acao=salvar -d id=0 -d "nome=Relógio de antes" -d no_id=0 -d disponivel=1 \
    -d "valores[valor_compra]=1500.50" -d "valores[observacao]=Gravado pela versão anterior" "$A" | json id)
  [ -z "$R" ] && erros+=("não gravou o relógio na versão anterior")
  # a marca em texto (o campo marca, até a v52): numa versão que já tem o cadastro das marcas, é recusada, e nada muda
  curl -s -H "$TOKEN" -d recurso=relogio -d acao=salvar -d id="$R" -d "valores[marca]=  Seiko " "$A" > /dev/null
  curl -s -H "$TOKEN" -d recurso=lancamento -d acao=lancar -d relogio_id="$R" -d tipo=carga -d valor=90 -d "quando=$(date -d '-2 days' '+%Y-%m-%d %H:%M')" "$A" > /dev/null
  curl -s -H "$TOKEN" -d recurso=lancamento -d acao=lancar -d relogio_id="$R" -d tipo=carga -d valor=70 "$A" > /dev/null
  curl -s -H "$TOKEN" -d recurso=lancamento -d acao=periodo -d relogio_id="$R" -d tipo=pulso -d "inicio=$(date -d '-1 day' '+%Y-%m-%d') 09:00" -d "fim=$(date -d '-1 day' '+%Y-%m-%d') 18:00" "$A" > /dev/null
  CAT=$(curl -s -H "$TOKEN" "$A?recurso=documentos" | json categorias.0.id)
  curl -s -H "$TOKEN" -d recurso=documentos -d acao=enviar -d relogio_id="$R" -d categoria_id="$CAT" -d "titulo=Documento de antes" -d arquivo_nome=antes.txt \
    --data-urlencode "arquivo_base64=$(printf 'conteudo de antes' | base64)" "$A" > /dev/null
  curl -s -H "$TOKEN" -d recurso=acessorios -d acao=salvar -d "nome=Pulseira de antes" -d tipo=pulseira -d relogio_id="$R" "$A" > /dev/null
  # dois serviços: um com quem fez (vira uma oficina) e um sem (vai para a "Eu mesmo (em casa)")
  curl -s -H "$TOKEN" -d recurso=servicos -d acao=salvar -d relogio_id="$R" -d tipo=revisao -d "data=$(date -d '-30 days' '+%Y-%m-%d')" \
    -d "responsavel=Relojoaria de antes" -d mao_de_obra=300 "$A" > /dev/null
  curl -s -H "$TOKEN" -d recurso=servicos -d acao=salvar -d relogio_id="$R" -d tipo=pilha -d "data=$(date -d '-10 days' '+%Y-%m-%d')" "$A" > /dev/null
  # um relógio vendido e um emprestado pela versão anterior (a situação na coleção existe desde a v48): a v64 abre a saída de cada um
  RV=$(curl -s -H "$TOKEN" -d recurso=relogio -d acao=salvar -d id=0 --data-urlencode "nome=Vendido de antes" -d no_id=0 -d posse=vendido "$A" | json id)
  RE=$(curl -s -H "$TOKEN" -d recurso=relogio -d acao=salvar -d id=0 --data-urlencode "nome=Emprestado de antes" -d no_id=0 -d posse=emprestado "$A" | json id)
  SRV_ANTES=$(curl -s -H "$TOKEN" "$A?recurso=servicos&relogio=$R" | php -r 'echo count(json_decode(stream_get_contents(STDIN), true)["servicos"] ?? []);')
  LANC_ANTES=$(curl -s -H "$TOKEN" "$A?recurso=historico&relogio=$R" | json total)
  # o servidor de e-mail próprio pela versão anterior (um só, o usuario_smtp): a v72 o copia como o primeiro servidor, o padrão
  SMTP_ANTES=$(curl -s -H "$TOKEN" -d recurso=conta -d acao=smtp_salvar -d proprio=1 -d host=smtp.antes.invalid -d porta=2525 -d seguranca=tls \
    -d usuario=antes@exemplo.com -d senha=senha-de-antes "$A" | json ok)
  # os destinos pela versão anterior (um de cada tipo, desligados) e o Telegram da pessoa: a v73 (o motor de envio) converte
  # tudo em campos (os de texto, o arquivo, o cabeçalho, o Para, o chat e o token, o usuário do Web Push) e em contato
  curl -s -H "$TOKEN" -d recurso=conta -d acao=alterar --data-urlencode "telegram=@antes" "$A" > /dev/null
  curl -s -H "$TOKEN" -d recurso=destinos -d acao=salvar -d id=0 -d tipo=webhook --data-urlencode "nome=Ponte de antes" -d ativo=0 -d metodo=POST -d formato=multipart \
    --data-urlencode "url=https://exemplo.invalid/alerta" -d "campo_nome[]=destinatario" --data-urlencode "campo_valor[]={telegram}" -d "campo_quando[]=sempre" \
    -d "campo_nome[]=conteudo" --data-urlencode "campo_valor[]={mensagem}" -d "campo_quando[]=com_arquivo" -d arquivo_campo=anexo -d arquivo_max_kb=2048 \
    -d "cabecalho_nome[]=X-Token" -d "cabecalho_valor[]=segredo-de-antes" -d "tipo_valor[imagem]=foto_antes" "$A" > /dev/null
  curl -s -H "$TOKEN" -d recurso=destinos -d acao=salvar -d id=0 -d tipo=email --data-urlencode "nome=E-mail de antes" -d ativo=0 -d para=antes@exemplo.com "$A" > /dev/null
  curl -s -H "$TOKEN" -d recurso=destinos -d acao=salvar -d id=0 -d tipo=telegram --data-urlencode "nome=Telegram de antes" -d ativo=0 -d chat_id=123456 \
    -d "token=123456789:AAH-antes_0123456789abcdefghij" "$A" > /dev/null
  curl -s -H "$TOKEN" -d recurso=destinos -d acao=salvar -d id=0 -d tipo=webpush --data-urlencode "nome=Push de antes" -d ativo=0 "$A" > /dev/null
  descer
  # a versão de agora: as pendentes, aplicar e conferir
  export RELOGIOS_CONFIG="$RAIZ/testes/config.teste.php"
  subir "$RAIZ" $pn "$LOG" || { echo "$b: o servidor de agora não subiu"; FALHOU=1; continue; }
  A="http://127.0.0.1:$pn/api.php"
  PEND=$(curl -s -H "$TOKEN" "$A?recurso=migracoes" | php -r 'echo implode(", ", array_column(json_decode(stream_get_contents(STDIN), true)["pendentes"] ?? [], "versao"));')
  APL=$(curl -s -H "$TOKEN" -d recurso=migracoes -d acao=aplicar "$A")
  [ "$(echo "$APL" | json ok)" != "true" ] && erros+=("aplicar falhou: $(echo "$APL" | json erros)")
  [ -n "$(curl -s -H "$TOKEN" "$A?recurso=migracoes" | json pendentes.0.versao)" ] && erros+=("ainda há migração pendente depois de aplicar")
  FICHA=$(curl -s -H "$TOKEN" "$A?recurso=ficha&relogio=$R")
  [ "$(echo "$FICHA" | json relogio.nome)" != "Relógio de antes" ] && erros+=("a ficha não traz o relógio de antes: $(echo "$FICHA" | head -c 200)")
  [ "$(echo "$FICHA" | json relogio.documentos.total)" != "1" ] && erros+=("o documento de antes sumiu")
  # a v52 aplicada agora: o texto da marca virou a marca Seiko do cadastro, e o relógio aponta para ela
  if case ", $PEND," in *", v52,"*) true ;; *) false ;; esac; then
    [ "$(echo "$FICHA" | json relogio.marca.nome)" != "Seiko" ] && erros+=("a marca de antes não virou a marca do cadastro: $(echo "$FICHA" | json relogio.marca)")
    [ "$(curl -s -H "$TOKEN" "$A?recurso=marcas" | json marcas.0.relogios.0.nome)" != "Relógio de antes" ] && erros+=("a marca Seiko não tem o relógio de antes")
  fi
  # a v53 aplicada agora: a regra da coluna aceita a Marca, e a árvore ganhou o total Por marca nela
  if case ", $PEND," in *", v53,"*) true ;; *) false ;; esac; then
    [ "$(curl -s -H "$TOKEN" "$A?recurso=totais" | php -r '$j = json_decode(stream_get_contents(STDIN), true); echo count(array_filter($j["totais"] ?? [], function ($x) { return ($x["coluna"] ?? null) === "marca"; }));')" != "1" ] \
      && erros+=("a v53 não pôs o total Por marca na coluna Marca")
    [ "$(curl -s -H "$TOKEN" --data-urlencode recurso=totais --data-urlencode acao=salvar -d id=0 -d coluna=marca --data-urlencode "nome=Marcas distintas" --data-urlencode "expressao=DISTINTOS(marca)" -d rodape=1 -d pagina=0 "$A" | json ok)" != "true" ] \
      && erros+=("a regra da coluna dos totais não aceita a Marca depois da v53")
  fi
  # a v54 aplicada agora: a tabela dos relatórios cadastrados existe; um relatório grava e sai com o relógio de antes
  if case ", $PEND," in *", v54,"*) true ;; *) false ;; esac; then
    RC=$(curl -s -H "$TOKEN" -d recurso=relatorios -d acao=salvar -d id=0 --data-urlencode "nome=Depois da v54" \
      --data-urlencode 'colunas=[{"titulo":"Relógio","expressao":"nome","total":"conta"},{"titulo":"Valor","expressao":"valor_compra","formato":"moeda","total":"soma"}]' "$A" | json tipo)
    [ -z "$RC" ] && erros+=("a v54 não deixou gravar um relatório")
    [ -n "$RC" ] && [ "$(curl -s -H "$TOKEN" "$A?recurso=relatorios&tipo=$RC" | json secoes.0.linhas.0.0)" != "Relógio de antes" ] \
      && erros+=("o relatório gravado depois da v54 não trouxe o relógio de antes")
  fi
  # a v55 aplicada agora: o SQL pela API lê o relógio de antes, e a execução fica no registro
  if case ", $PEND," in *", v55,"*) true ;; *) false ;; esac; then
    [ "$(curl -s -H "$TOKEN" -d recurso=sql -d acao=executar --data-urlencode "comando=SELECT nome FROM relogio WHERE id = $R" "$A" | json resultado.linhas.0.0)" != "Relógio de antes" ] \
      && erros+=("o SQL pela API não leu o relógio de antes depois da v55")
    [ "$(curl -s -H "$TOKEN" "$A?recurso=sql" | json execucoes.0.ok)" != "true" ] && erros+=("o registro do SQL não tem a execução depois da v55")
  fi
  # a v64 aplicada agora: o vendido e o emprestado de antes ganharam a saída aberta, sem data; a aba de cada um existe; e a saída
  # se corrige (a data e o valor) e fecha quando o emprestado volta
  if case ", $PEND," in *", v64,"*) true ;; *) false ;; esac && [ -n "$RV" ] && [ -n "$RE" ]; then
    SAI=$(curl -s -H "$TOKEN" "$A?recurso=saidas" | php -r '$j = json_decode(stream_get_contents(STDIN), true); $s = $j["saidas"] ?? [];
      usort($s, function ($a, $b) { return strcmp($a["situacao"], $b["situacao"]); });
      echo ($j["disponivel"] ?? false) ? "sim" : "nao", "|", implode(",", array_map(function ($x) { return $x["situacao"] . ":" . ($x["aberta"] ? "aberta" : "fechada") . ":" . ($x["data"] ?? "sem-data"); }, $s));')
    [ "$SAI" != "sim|emprestado:aberta:sem-data,vendido:aberta:sem-data" ] && erros+=("a v64 não abriu as saídas do vendido e do emprestado de antes: $SAI")
    ABAS=$(curl -s -H "$TOKEN" "$A?recurso=hoje" | php -r '$j = json_decode(stream_get_contents(STDIN), true); echo implode(",", array_map(function ($a) { return $a["chave"] . ":" . $a["quantos"]; }, $j["abas"] ?? []));')
    case ",$ABAS," in *",vendido:1,"*) ;; *) erros+=("a aba dos vendidos não apareceu depois da v64: $ABAS") ;; esac
    case ",$ABAS," in *",emprestado:1,"*) ;; *) erros+=("a aba dos emprestados não apareceu depois da v64: $ABAS") ;; esac
    [ "$(curl -s -H "$TOKEN" -d recurso=relogio -d acao=salvar -d id="$RV" -d "saida_data=$(date -d '-5 days' '+%Y-%m-%d')" -d saida_valor=800 "$A" | json ok)" != "true" ] \
      && erros+=("a saída do vendido de antes não aceitou a data e o valor depois da v64")
    [ "$(curl -s -H "$TOKEN" -d recurso=relogio -d acao=salvar -d id="$RE" -d posse=colecao "$A" | json ok)" != "true" ] && erros+=("o emprestado de antes não voltou para a coleção depois da v64")
    [ "$(curl -s -H "$TOKEN" "$A?recurso=saidas&relogio=$RE" | json saidas.0.aberta)" != "false" ] && erros+=("a saída do emprestado de antes não fechou na volta")
    [ "$(curl -s -H "$TOKEN" "$A?recurso=saidas&relogio=$RV" | json saidas.0.valor)" != "800" ] && erros+=("o valor recebido do vendido de antes não ficou gravado")
  fi
  # a v72 aplicada agora: o servidor de e-mail de antes virou o primeiro (Meu servidor, o padrão), com a senha, e a tabela velha saiu
  if case ", $PEND," in *", v72,"*) true ;; *) false ;; esac; then
    [ "$SMTP_ANTES" != "true" ] && erros+=("a versão anterior não gravou o servidor de e-mail próprio")
    SV=$(curl -s -H "$TOKEN" "$A?recurso=conta" | php -r '$j = json_decode(stream_get_contents(STDIN), true); $s = $j["servidores_email"] ?? [];
      echo count($s), "|", implode(",", array_map(function ($x) { return $x["nome"] . ":" . $x["host"] . ":" . $x["porta"] . ":" . ($x["padrao"] ? "padrao" : "-") . ":" . ($x["senha_definida"] ? "senha" : "-") . ":" . $x["remetente"]; }, $s));')
    [ "$SV" != "1|Meu servidor:smtp.antes.invalid:2525:padrao:senha:antes@exemplo.com" ] && erros+=("a v72 não copiou o servidor de e-mail de antes: $SV")
    [ "$(curl -s -H "$TOKEN" -d recurso=sql -d acao=executar --data-urlencode "comando=SELECT COUNT(*) FROM usuario_smtp" "$A" | json ok)" = "true" ] \
      && erros+=("a tabela usuario_smtp continuou depois da v72")
  fi
  # a v73 aplicada agora (o motor de envio): cada destino de antes com os campos dele, e o Telegram da pessoa como contato
  if case ", $PEND," in *", v73,"*) true ;; *) false ;; esac; then
    DEST=$(curl -s -H "$TOKEN" "$A?recurso=destinos" | php -r '$j = json_decode(stream_get_contents(STDIN), true); $d = array_column($j["destinos"] ?? [], null, "nome");
      $campo = function ($x, $nome) { foreach ($x["campos"] ?? [] as $c) { if ($c["nome"] === $nome) { return $c; } } return []; };
      $w = $d["Ponte de antes"] ?? []; $e = $d["E-mail de antes"] ?? []; $t = $d["Telegram de antes"] ?? []; $p = $d["Push de antes"] ?? [];
      $ok = [
        "webhook" => ($campo($w, "destinatario")["valor"] ?? "") === "{telegram}" && ($campo($w, "conteudo")["quando"] ?? "") === "com_arquivo" && ($campo($w, "conteudo")["limite"] ?? 0) === 3000
          && ($campo($w, "anexo")["tipo"] ?? "") === "arquivo" && ($campo($w, "anexo")["limite"] ?? 0) === 2048 && ($campo($w, "X-Token")["lugar"] ?? "") === "cabecalho"
          && ($campo($w, "X-Token")["preenchido"] ?? false) === true && (array_column($w["regras"] ?? [], "valor", "padrao")["image/*"] ?? "") === "foto_antes",
        "email" => ($campo($e, "para")["valor"] ?? "") === "antes@exemplo.com" && ($campo($e, "assunto")["valor"] ?? "") === "{titulo}" && ($campo($e, "anexo")["tipo"] ?? "") === "arquivo",
        "telegram" => ($t["transporte"] ?? "") === "http" && strpos($t["webhook"]["url"] ?? "", "/bot{token}/{metodo}") !== false && ($campo($t, "chat_id")["valor"] ?? "") === "123456"
          && ($campo($t, "token")["preenchido"] ?? false) === true && ($campo($t, "caption")["limite"] ?? 0) === 1024,
        "webpush" => count($p["pessoas"] ?? []) === 1 && ($campo($p, "texto")["valor"] ?? "") === "{mensagem}",
        "segredos" => strpos(json_encode($j), "segredo-de-antes") === false && strpos(json_encode($j), "AAH-antes") === false,
      ];
      echo implode(",", array_keys(array_filter($ok, function ($x) { return !$x; })));')
    [ -n "$DEST" ] && erros+=("a v73 não converteu os destinos de antes em campos: $DEST")
    [ "$(curl -s -H "$TOKEN" "$A?recurso=conta" | php -r '$j = json_decode(stream_get_contents(STDIN), true); echo array_column($j["contatos"] ?? [], "valor", "identificador")["telegram"] ?? "";')" != "@antes" ] \
      && erros+=("a v73 não levou o Telegram da pessoa para os contatos")
    for T in destino_telegram destino_webpush destino_webhook_campo destino_webhook_cabecalho destino_webhook_tipo; do
      [ "$(curl -s -H "$TOKEN" -d recurso=sql -d acao=executar --data-urlencode "comando=SELECT COUNT(*) FROM $T" "$A" | json ok)" = "true" ] && erros+=("a tabela $T continuou depois da v73")
    done
  fi
  [ "$(echo "$FICHA" | json relogio.acessorios.0.nome)" != "Pulseira de antes" ] && erros+=("o acessório de antes sumiu")
  [ "$(curl -s -H "$TOKEN" "$A?recurso=historico&relogio=$R" | json total)" != "$LANC_ANTES" ] && erros+=("o histórico mudou de tamanho")
  # os serviços de antes continuam, cada um a volta de uma manutenção encerrada; quem fez virou a oficina (sem ele, a sua)
  [ "$(curl -s -H "$TOKEN" "$A?recurso=servicos&relogio=$R" | php -r 'echo count(json_decode(stream_get_contents(STDIN), true)["servicos"] ?? []);')" != "$SRV_ANTES" ] \
    && erros+=("os serviços de antes mudaram de número")
  MAN=$(curl -s -H "$TOKEN" "$A?recurso=manutencao&relogio=$R" | php -r '$j = json_decode(stream_get_contents(STDIN), true); $m = $j["manutencoes"] ?? [];
    $of = array_column($j["oficinas"] ?? [], "nome"); sort($of);
    echo count($m), "|", count(array_filter($m, function ($x) { return ($x["situacao_comportamento"] ?? "") === "encerra" && !$x["aberta"]; })), "|",
      implode(",", array_unique(array_column($m, "oficina"))), "|", count(array_filter($j["oficinas"] ?? [], function ($o) { return $o["propria"]; }));')
  [ "${MAN%%|*}" != "$SRV_ANTES" ] && erros+=("as manutenções dos serviços de antes: $MAN (serviços: $SRV_ANTES)")
  [ "$(echo "$MAN" | cut -d'|' -f2)" != "$SRV_ANTES" ] && erros+=("uma manutenção dos serviços de antes não ficou encerrada: $MAN")
  [ "$(echo "$MAN" | cut -d'|' -f4)" != "1" ] && erros+=("a coleção não tem a sua oficina (Eu mesmo): $MAN")
  # o "quem fez" só existe antes da v48: só quando ela é aplicada agora ele vira a oficina
  if [ "$SRV_ANTES" = "2" ] && case ", $PEND," in *", v48,"*) true ;; *) false ;; esac; then
    case ",$(echo "$MAN" | cut -d'|' -f3)," in *",Relojoaria de antes,"*) ;; *) erros+=("quem fez o serviço de antes não virou a oficina: $MAN") ;; esac
  fi
  for q in "recurso=hoje" "foto=nao" "recurso=passaporte&relogio=$R" "recurso=documentos&relogio=$R" "recurso=listas" "recurso=oficinas" "recurso=saidas" "recurso=galeria&aba=todos" "recurso=relatorios&tipo=saidas" "recurso=sugestao"; do
    c=$(curl -s -o /dev/null -w '%{http_code}' -H "$TOKEN" "$A?$q")
    [ "$c" != "200" ] && erros+=("$q respondeu $c")
  done
  descer
  avisos=$(grep -i 'warning\|fatal\|notice\|deprecated' "$LOG" | head -3)
  [ -n "$avisos" ] && erros+=("o PHP deu aviso: $avisos")
  if [ ${#erros[@]} -eq 0 ]; then
    echo "$b: atualizou (pendentes: ${PEND:-nenhuma}) e os dados de antes continuam"
  else
    echo "$b: a atualização falhou (pendentes: ${PEND:-nenhuma}):"
    printf '    %s\n' "${erros[@]}"
    FALHOU=1
  fi
done
[ $FALHOU -eq 0 ] && echo "A atualização confere." || echo "A atualização falhou."
exit $FALHOU
