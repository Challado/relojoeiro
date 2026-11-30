-- Relojoeiro: o banco. O código só tem mecanismos; o conteúdo é cadastro.
-- Instala no banco do config.php (vazio), seja ele MySQL/MariaDB, PostgreSQL, SQLite ou Firebird: pela API
-- (recurso=instalacao, acao=instalar) ou php instalar.php. Um arquivo só para os quatro bancos: a estrutura no dialeto do
-- MySQL, que o banco.php traduz. Aqui só há a estrutura: o conjunto inicial de cada coleção (a árvore de grupos, os campos,
-- as fórmulas, os avisos, os critérios, os modos) está no modelo.json, que o sistema aplica ao criar cada coleção.
--
-- Várias pessoas, cada uma com as suas coleções (desde a migração v25). As regras:
--   - tudo amarrado por chave primária e chave estrangeira, e toda chave estrangeira apaga em cascata: apagou o usuário, vão
--     as coleções e as árvores dele, e tudo abaixo; nada fica solto (a referência opcional que só desfaz o vínculo, quando o
--     outro lado sai, é uma tabela de ligação: acessorio_relogio, evento_relogio, modo_bloco_relogio, plano_bloco,
--     lancamento_winder, winder_posicao_programa, winder_lugar);
--   - 3ª forma normal: o que dá para deduzir subindo uma chave estrangeira não se repete (o lançamento chega à coleção pelo
--     relógio; o campo chega ao dono pela árvore; o subgrupo não guarda a raiz nem o dono);
--   - o dono de uma árvore fica só na raiz dela (o grupo sem pai); a coleção aponta para a raiz da árvore que usa, e uma
--     árvore serve a várias coleções do mesmo dono. O cadastro (campos, tipos de lançamento, fórmulas, avisos, critérios de
--     grupo, categorias de documento, as listas) fica pendurado na árvore; os relógios, o uso, o plano, as oficinas e a
--     configuração, na coleção;
--   - o que pode ser cadastro é cadastro: as listas de escolha (lista_item: a situação na coleção, os tipos de acessório e de
--     serviço, a estanqueidade, a reserva, a manutenção, as oficinas, os contatos) são itens da árvore, e o código só guarda o
--     que cada item faz (o comportamento). As colunas que guardam um item pelo identificador dele (relogio.posse, relogio_saida.situacao,
--     acessorio.tipo, campo.acessorio_tipo, servico.tipo e estanqueidade, reserva_teste.tipo e protocolo) são as de antes:
--     o identificador não muda, e o item em uso não sai.
SET NAMES utf8mb4;

-- =====================================================================================================================
-- Contas e acesso
-- =====================================================================================================================

-- quem entra no sistema: o login e o hash da senha (HTTP Basic; a API confere com password_verify). O papel master vê e
-- faz tudo; o comum vê as coleções dele e as que abriram para ele. expira_em: a conta demo (o cadastro aberto) vence nesse
-- momento e o cron a apaga; vazio = conta oficial
CREATE TABLE usuario (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    login          VARCHAR(60) NOT NULL UNIQUE,
    email          VARCHAR(200) NULL UNIQUE,
    senha_hash     VARCHAR(255) NOT NULL,
    papel          ENUM('master','comum') NOT NULL DEFAULT 'comum',
    idioma         VARCHAR(10) NULL,                    -- vazio: o da coleção
    fuso           VARCHAR(60) NULL,                    -- o fuso horário da pessoa ("America/Sao_Paulo"); vazio: o da coleção, senão o do sistema
    nivel          VARCHAR(10) NOT NULL DEFAULT 'avancado', -- o modo da interface: basico (o dia a dia) ou avancado (também as fórmulas, os roteiros...)
    expira_em      DATETIME NULL,
    bloqueado      TINYINT NOT NULL DEFAULT 0,
    criado         DATETIME NOT NULL,
    ultimo_acesso  DATETIME NULL,
    CONSTRAINT ck_usuario_textos CHECK (TRIM(login) <> '' AND senha_hash <> ''),
    CONSTRAINT ck_usuario_email CHECK (email IS NULL OR email LIKE '%_@_%'),
    CONSTRAINT ck_usuario_bloqueado CHECK (bloqueado IN (0, 1)),
    CONSTRAINT ck_usuario_nivel CHECK (nivel IN ('basico', 'avancado')),
    CONSTRAINT ck_usuario_aparados CHECK (login = TRIM(login) AND (email IS NULL OR email = TRIM(email)))
) ENGINE=InnoDB;

-- a árvore de grupos: cada relógio fica num grupo; cada grupo pode ter campos, tipos de lançamento, fórmulas e avisos. A raiz
-- (sem pai) é a árvore inteira e guarda o dono; os subgrupos apontam sempre para o pai
CREATE TABLE no (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    pai_id   INT NULL,
    dono_id  INT NULL,
    nome     VARCHAR(80) NOT NULL,
    ordem    INT NOT NULL DEFAULT 0,
    INDEX (pai_id),
    FOREIGN KEY (pai_id) REFERENCES no(id) ON DELETE CASCADE,
    FOREIGN KEY (dono_id) REFERENCES usuario(id) ON DELETE CASCADE,
    CONSTRAINT ck_no_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_no_raiz CHECK ((pai_id IS NULL AND dono_id IS NOT NULL) OR (pai_id IS NOT NULL AND dono_id IS NULL))
) ENGINE=InnoDB;

-- a coleção: um dono, um nome e a raiz da árvore que ela usa (uma árvore do mesmo dono: a API confere)
CREATE TABLE colecao (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    dono_id  INT NOT NULL,
    no_id    INT NOT NULL,
    nome     VARCHAR(120) NOT NULL,
    criada   DATETIME NOT NULL,
    UNIQUE (dono_id, nome),
    FOREIGN KEY (dono_id) REFERENCES usuario(id) ON DELETE CASCADE,
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_colecao_nome CHECK (TRIM(nome) <> '')
) ENGINE=InnoDB;

-- os membros de uma coleção (o dono não entra aqui: é o colecao.dono_id)
CREATE TABLE colecao_usuario (
    colecao_id  INT NOT NULL,
    usuario_id  INT NOT NULL,
    desde       DATETIME NOT NULL,
    PRIMARY KEY (colecao_id, usuario_id),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- o acesso a todas as coleções de um dono, também as que ele criar depois
CREATE TABLE acesso_dono (
    dono_id     INT NOT NULL,
    usuario_id  INT NOT NULL,
    desde       DATETIME NOT NULL,
    PRIMARY KEY (dono_id, usuario_id),
    FOREIGN KEY (dono_id) REFERENCES usuario(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE,
    CONSTRAINT ck_acesso_dono_outro CHECK (dono_id <> usuario_id)
) ENGINE=InnoDB;

-- o convite para uma coleção ou para tudo de um dono (um ou outro). O do dono nasce aprovado; o de um membro fica pendente
-- até o dono aprovar. O convidado aceita pelo link (o token só existe no e-mail; aqui, o hash). Vencido, o cron apaga
CREATE TABLE convite (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    email          VARCHAR(200) NOT NULL,
    convidado_por  INT NOT NULL,
    colecao_id     INT NULL,
    dono_id        INT NULL,
    estado         ENUM('pendente','aprovado') NOT NULL,
    token_hash     CHAR(64) NOT NULL UNIQUE,
    criado         DATETIME NOT NULL,
    expira         DATETIME NOT NULL,
    FOREIGN KEY (convidado_por) REFERENCES usuario(id) ON DELETE CASCADE,
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    FOREIGN KEY (dono_id) REFERENCES usuario(id) ON DELETE CASCADE,
    CONSTRAINT ck_convite_alvo CHECK ((colecao_id IS NULL AND dono_id IS NOT NULL) OR (colecao_id IS NOT NULL AND dono_id IS NULL)),
    CONSTRAINT ck_convite_email CHECK (email LIKE '%_@_%'),
    CONSTRAINT ck_convite_prazo CHECK (expira > criado)
) ENGINE=InnoDB;

-- o pedido de acesso de um usuário a uma coleção ou a tudo de um dono (um ou outro); o dono (ou o master) aprova
CREATE TABLE pedido (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    colecao_id  INT NULL,
    dono_id     INT NULL,
    mensagem    VARCHAR(500) NULL,
    criado      DATETIME NOT NULL,
    expira      DATETIME NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE,
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    FOREIGN KEY (dono_id) REFERENCES usuario(id) ON DELETE CASCADE,
    CONSTRAINT ck_pedido_alvo CHECK ((colecao_id IS NULL AND dono_id IS NOT NULL) OR (colecao_id IS NOT NULL AND dono_id IS NULL)),
    CONSTRAINT ck_pedido_prazo CHECK (expira > criado)
) ENGINE=InnoDB;

-- os tokens de API de cada usuário (o token só aparece quando é criado; aqui, o hash)
CREATE TABLE api_token (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    nome        VARCHAR(80) NOT NULL,
    token_hash  CHAR(64) NOT NULL UNIQUE,
    criado      DATETIME NOT NULL,
    ultimo_uso  DATETIME NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE,
    CONSTRAINT ck_api_token_nome CHECK (TRIM(nome) <> '')
) ENGINE=InnoDB;

-- o link de "esqueci a senha" (vale pouco tempo; aqui, o hash do token)
CREATE TABLE usuario_token (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    token_hash  CHAR(64) NOT NULL UNIQUE,
    criado      DATETIME NOT NULL,
    expira      DATETIME NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE,
    CONSTRAINT ck_usuario_token_prazo CHECK (expira > criado)
) ENGINE=InnoDB;

-- os aparelhos lembrados de um usuário (o aplicativo no celular): a chave gravada no aparelho (um cookie) entra sem a senha
CREATE TABLE usuario_aparelho (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    nome        VARCHAR(200) NULL,
    chave_hash  CHAR(64) NOT NULL UNIQUE,
    criado      DATETIME NOT NULL,
    ultimo_uso  DATETIME NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- as opções que um usuário escolheu como padrão das coleções de que é dono (Minha conta; v58): uma linha por opção; sem a
-- linha, ele herda o padrão do sistema. A coleção que escolheu a dela (o config) prevalece
CREATE TABLE usuario_opcao (
    usuario_id  INT NOT NULL,
    chave       VARCHAR(40) NOT NULL,
    valor       VARCHAR(100) NOT NULL,
    PRIMARY KEY (usuario_id, chave),
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE,
    CONSTRAINT ck_usuario_opcao_chave CHECK (TRIM(chave) <> '')
) ENGINE=InnoDB;

-- os servidores de e-mail de um usuário (Avisos › Servidores de e-mail): vários, um padrão; os e-mails dele saem pelo padrão
-- (os convites, o Esqueci a senha), e cada destino de e-mail pode escolher outro; sem nenhum, pelo do sistema (v72; antes,
-- um só por usuário, desde a v37)
CREATE TABLE email_servidor (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id     INT NOT NULL,
    nome           VARCHAR(80) NOT NULL,
    padrao         TINYINT NOT NULL DEFAULT 0,
    host           VARCHAR(200) NOT NULL,
    porta          INT NOT NULL,
    seguranca      VARCHAR(5) NOT NULL DEFAULT 'tls',
    usuario        VARCHAR(200) NULL,
    senha_cifrada  TEXT NULL,
    remetente      VARCHAR(200) NOT NULL,
    criado         DATETIME NOT NULL,
    UNIQUE (usuario_id, nome),
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE,
    CONSTRAINT ck_email_servidor_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_email_servidor_padrao CHECK (padrao IN (0, 1)),
    CONSTRAINT ck_email_servidor_seguranca CHECK (seguranca IN ('tls', 'ssl', 'nada')),
    CONSTRAINT ck_email_servidor_porta CHECK (porta BETWEEN 1 AND 65535),
    CONSTRAINT ck_email_servidor_remetente CHECK (remetente LIKE '%_@_%')
) ENGINE=InnoDB;

-- os contatos das pessoas (v73), um cadastro do sistema (o master): cada tipo (Telegram, WhatsApp...) tem um identificador,
-- que vira a âncora {identificador} dos campos de um destino, com o valor de cada pessoa (usuario_contato, em Minha conta)
CREATE TABLE contato_tipo (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    identificador  VARCHAR(40) NOT NULL UNIQUE,
    nome           VARCHAR(80) NOT NULL,
    ordem          INT NOT NULL DEFAULT 0,
    CONSTRAINT ck_contato_tipo_identificador CHECK (TRIM(identificador) <> ''),
    CONSTRAINT ck_contato_tipo_nome CHECK (TRIM(nome) <> '')
) ENGINE=InnoDB;

CREATE TABLE usuario_contato (
    usuario_id       INT NOT NULL,
    contato_tipo_id  INT NOT NULL,
    valor            VARCHAR(200) NOT NULL,
    PRIMARY KEY (usuario_id, contato_tipo_id),
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE,
    FOREIGN KEY (contato_tipo_id) REFERENCES contato_tipo(id) ON DELETE CASCADE,
    CONSTRAINT ck_usuario_contato_valor CHECK (TRIM(valor) <> '')
) ENGINE=InnoDB;

-- os aparelhos (navegadores) de um usuário inscritos no Web Push
CREATE TABLE push_inscricao (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id     INT NOT NULL,
    endpoint       VARCHAR(1000) NOT NULL,
    endpoint_hash  CHAR(64) NOT NULL UNIQUE,
    p256dh         VARCHAR(200) NOT NULL,
    auth           VARCHAR(100) NOT NULL,
    aparelho       VARCHAR(200) NULL,
    criada         DATETIME NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE,
    CONSTRAINT ck_push_inscricao_textos CHECK (TRIM(endpoint) <> '' AND TRIM(p256dh) <> '' AND TRIM(auth) <> '')
) ENGINE=InnoDB;

-- os valores do sistema inteiro (as marcas do cron, da cópia de segurança, do aleatório e das migrações)
CREATE TABLE sistema (
    chave  VARCHAR(80) PRIMARY KEY,
    valor  TEXT NOT NULL,
    CONSTRAINT ck_sistema_chave CHECK (TRIM(chave) <> '')
) ENGINE=InnoDB;

-- =====================================================================================================================
-- O cadastro da árvore (vale para todas as coleções que usam a árvore)
-- =====================================================================================================================

-- as divisórias da ficha (as seções dos campos: Identificação, Compra, Construção, Energia...), por árvore (presas à raiz):
-- o nome e a ordem. Cada campo fica numa delas, ou em nenhuma (no fim, sem divisória)
CREATE TABLE campo_secao (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    no_id  INT NOT NULL,
    nome   VARCHAR(80) NOT NULL,
    ordem  INT NOT NULL DEFAULT 0,
    UNIQUE (no_id, nome),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_campo_secao_nome CHECK (TRIM(nome) <> '')
) ENGINE=InnoDB;

-- os campos do cadastro de um relógio, por grupo (a raiz: todos). O identificador não se repete na árvore (a API confere).
-- alvo: de quem é o campo: do relógio, do acessório (de um tipo dele: acessorio_tipo), do winder ou da posição do winder
CREATE TABLE campo (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    identificador  VARCHAR(40) NOT NULL,
    nome           VARCHAR(120) NOT NULL,
    tipo           ENUM('inteiro','decimal','sim_nao','data','lista','texto') NOT NULL,
    unidade        VARCHAR(20) NOT NULL DEFAULT '',
    padrao         VARCHAR(200) NULL,
    no_id          INT NOT NULL,
    ordem          INT NOT NULL DEFAULT 0,
    so_desejado    TINYINT NOT NULL DEFAULT 0,
    calibre        TINYINT NOT NULL DEFAULT 0,
    secao_id       INT NULL,
    minimo         DECIMAL(18,6) NULL,
    maximo         DECIMAL(18,6) NULL,
    multiplo       TINYINT NOT NULL DEFAULT 0,
    alvo           VARCHAR(10) NOT NULL DEFAULT 'relogio',
    acessorio_tipo VARCHAR(20) NULL,
    serve_campo_id INT NULL,
    INDEX (no_id),
    INDEX campo_secao (secao_id),
    INDEX campo_serve (serve_campo_id),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    FOREIGN KEY (secao_id) REFERENCES campo_secao(id) ON DELETE SET NULL,
    FOREIGN KEY (serve_campo_id) REFERENCES campo(id) ON DELETE SET NULL,
    CONSTRAINT ck_campo_textos CHECK (TRIM(identificador) <> '' AND TRIM(nome) <> ''),
    CONSTRAINT ck_campo_so_desejado CHECK (so_desejado IN (0, 1)),
    CONSTRAINT ck_campo_calibre CHECK (calibre IN (0, 1)),
    CONSTRAINT ck_campo_multiplo CHECK (multiplo IN (0, 1)),
    CONSTRAINT ck_campo_faixa CHECK (minimo IS NULL OR maximo IS NULL OR minimo <= maximo),
    CONSTRAINT ck_campo_alvo CHECK (alvo IN ('relogio', 'acessorio', 'winder', 'posicao')),
    CONSTRAINT ck_campo_acessorio CHECK (alvo = 'acessorio' OR acessorio_tipo IS NULL)
) ENGINE=InnoDB;

-- os valores possíveis de um campo (a lista; no texto e no número, quando tem: o valor tem de ser um deles)
CREATE TABLE campo_opcao (
    campo_id  INT NOT NULL,
    ordem     INT NOT NULL,
    valor     VARCHAR(120) NOT NULL,
    PRIMARY KEY (campo_id, ordem),
    UNIQUE (campo_id, valor),
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE,
    CONSTRAINT ck_campo_opcao_ordem CHECK (ordem >= 1),
    CONSTRAINT ck_campo_opcao_valor CHECK (TRIM(valor) <> '')
) ENGINE=InnoDB;

-- as unidades de uma árvore (presas à raiz dela, como os totais): o símbolo (o que vai depois do número: mm, h, dias,
-- R$; a chave da unidade na árvore, e o que o campo, o tipo de lançamento e a fórmula guardam), o nome por extenso e a
-- conversão: a unidade base, a da mesma grandeza em que esta se converte (a polegada, em milímetros), com o fator (1 desta
-- = fator da base, a partir do zero: na base = (valor - zero) × fator; o zero só existe no °F, 32) e a unidade em que o
-- valor também aparece (mostrar_em: o milímetro também em polegadas). A base não tem base: a conversão é de um nível só
CREATE TABLE unidade (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    no_id          INT NOT NULL,
    simbolo        VARCHAR(20) NOT NULL,
    nome           VARCHAR(80) NOT NULL,
    base_id        INT NULL,
    fator          DECIMAL(18,9) NULL,
    zero           DECIMAL(18,9) NOT NULL DEFAULT 0,
    mostrar_em_id  INT NULL,
    UNIQUE (no_id, simbolo),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    FOREIGN KEY (base_id) REFERENCES unidade(id) ON DELETE CASCADE,
    FOREIGN KEY (mostrar_em_id) REFERENCES unidade(id) ON DELETE SET NULL,
    CONSTRAINT ck_unidade_textos CHECK (TRIM(simbolo) <> '' AND TRIM(nome) <> ''),
    CONSTRAINT ck_unidade_base CHECK ((base_id IS NULL AND fator IS NULL AND zero = 0) OR (base_id IS NOT NULL AND fator IS NOT NULL AND fator <> 0))
) ENGINE=InnoDB;

-- os tipos de lançamento (pulso, carga, corda, winder, sol...), por grupo. winder: a sessão é numa posição de um winder (o
-- Pôr no winder pede a posição, gravada no lancamento_winder)
CREATE TABLE lancamento_tipo (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    identificador  VARCHAR(40) NOT NULL,
    nome           VARCHAR(120) NOT NULL,
    formato        ENUM('instantaneo','valor','sessao') NOT NULL,
    unidade        VARCHAR(20) NOT NULL DEFAULT '',
    fecha_as       TIME NULL,
    no_id          INT NOT NULL,
    ordem          INT NOT NULL DEFAULT 0,
    exclusiva      TINYINT NOT NULL DEFAULT 0,
    mede_gasto     TINYINT NOT NULL DEFAULT 0,
    marcha         VARCHAR(10) NULL,
    winder         TINYINT NOT NULL DEFAULT 0,
    condicao       VARCHAR(500) NULL,
    INDEX (no_id),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_lancamento_tipo_textos CHECK (TRIM(identificador) <> '' AND TRIM(nome) <> ''),
    CONSTRAINT ck_lancamento_tipo_exclusiva CHECK (exclusiva IN (0, 1) AND (exclusiva = 0 OR formato = 'sessao')),
    CONSTRAINT ck_lancamento_tipo_mede_gasto CHECK (mede_gasto IN (0, 1) AND (mede_gasto = 0 OR formato = 'valor')),
    CONSTRAINT ck_lancamento_tipo_fecha_as CHECK (fecha_as IS NULL OR formato = 'sessao'),
    CONSTRAINT ck_lancamento_tipo_marcha CHECK (marcha IS NULL OR (marcha = 'desvio' AND formato = 'valor') OR (marcha = 'acerto' AND formato = 'instantaneo')),
    CONSTRAINT ck_lancamento_tipo_winder CHECK (winder IN (0, 1) AND (winder = 0 OR formato = 'sessao'))
) ENGINE=InnoDB;

-- as fórmulas: uma versão por grupo (vale a do grupo mais perto do relógio)
CREATE TABLE formula (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    identificador  VARCHAR(40) NOT NULL,
    nome           VARCHAR(120) NOT NULL,
    expressao      TEXT NOT NULL,
    unidade        VARCHAR(20) NOT NULL DEFAULT '',
    no_id          INT NOT NULL,
    UNIQUE (identificador, no_id),
    INDEX (no_id),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_formula_textos CHECK (TRIM(identificador) <> '' AND TRIM(nome) <> '' AND TRIM(expressao) <> '')
) ENGINE=InnoDB;

-- os totais (da árvore, presos à raiz dela, como o cadastro): cada um é uma expressão do motor que olha para os relógios
-- mostrados de uma vez (CONTA, SOMA, MEDIA, AGRUPADO, FAIXAS...); vai para o rodapé da tabela da página Hoje, embaixo da
-- coluna dele (rodape: só com coluna), e/ou para a página de totais (pagina), num quadro estreito ou largo
CREATE TABLE total (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    no_id      INT NOT NULL,
    coluna     VARCHAR(20) NULL,
    nome       VARCHAR(120) NOT NULL,
    expressao  TEXT NOT NULL,
    rodape     TINYINT NOT NULL DEFAULT 0,
    pagina     TINYINT NOT NULL DEFAULT 1,
    largura    ENUM('estreito','largo') NOT NULL DEFAULT 'estreito',
    formato    ENUM('numero','inteiro','decimal','moeda','porcentagem','data','dias','duracao') NOT NULL DEFAULT 'numero',
    ordem      INT NOT NULL DEFAULT 0,
    INDEX (no_id),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_total_textos CHECK (TRIM(nome) <> '' AND TRIM(expressao) <> ''),
    CONSTRAINT ck_total_lugares CHECK (rodape IN (0, 1) AND pagina IN (0, 1) AND (rodape = 0 OR coluna IS NOT NULL)),
    CONSTRAINT ck_total_coluna CHECK (coluna IS NULL OR TRIM(coluna) <> '')
) ENGINE=InnoDB;

-- os avisos: uma versão por grupo, como as fórmulas; o tipo de lançamento que resolve o aviso é opcional (saindo o tipo,
-- o aviso fica, sem ele)
CREATE TABLE aviso (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    identificador      VARCHAR(40) NOT NULL,
    nome               VARCHAR(120) NOT NULL,
    expressao          TEXT NOT NULL,
    antecedencia_dias  DECIMAL(8,2) NOT NULL DEFAULT 0,
    texto              VARCHAR(300) NOT NULL,
    ativo              TINYINT NOT NULL DEFAULT 1,
    no_id              INT NOT NULL,
    escala             ENUM('nao','uso','sempre') NOT NULL DEFAULT 'nao',
    simula_valor       DECIMAL(12,2) NULL,
    simula_horas       DECIMAL(6,2) NULL,
    agenda             ENUM('janela','sempre') NOT NULL DEFAULT 'janela',
    condicao           VARCHAR(500) NULL,
    resolve_tipo_id    INT NULL,
    na_hora            TINYINT NOT NULL DEFAULT 0,
    UNIQUE (identificador, no_id),
    INDEX (no_id),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    FOREIGN KEY (resolve_tipo_id) REFERENCES lancamento_tipo(id) ON DELETE SET NULL,
    CONSTRAINT ck_aviso_textos CHECK (TRIM(identificador) <> '' AND TRIM(nome) <> '' AND TRIM(texto) <> '' AND TRIM(expressao) <> ''),
    CONSTRAINT ck_aviso_antecedencia CHECK (antecedencia_dias BETWEEN 0 AND 3650),
    CONSTRAINT ck_aviso_ativo CHECK (ativo IN (0, 1)),
    CONSTRAINT ck_aviso_simula_horas CHECK (simula_horas IS NULL OR simula_horas BETWEEN 0 AND 48),
    CONSTRAINT ck_aviso_na_hora CHECK (na_hora IN (0, 1))
) ENGINE=InnoDB;

-- as categorias dos documentos (manual, nota fiscal...), da árvore
CREATE TABLE documento_categoria (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    identificador  VARCHAR(40) NOT NULL,
    nome           VARCHAR(120) NOT NULL,
    ordem          INT NOT NULL DEFAULT 0,
    no_id          INT NOT NULL,
    INDEX (no_id),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_documento_categoria_textos CHECK (TRIM(identificador) <> '' AND TRIM(nome) <> '')
) ENGINE=InnoDB;

-- as famílias de arquivo que uma categoria aceita (nenhuma: todas)
CREATE TABLE documento_categoria_aceita (
    categoria_id  INT NOT NULL,
    familia       ENUM('imagem','video','audio','pdf','xml') NOT NULL,
    PRIMARY KEY (categoria_id, familia),
    FOREIGN KEY (categoria_id) REFERENCES documento_categoria(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================================================================
-- A coleção: os relógios e o uso
-- =====================================================================================================================

CREATE TABLE relogio (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    colecao_id   INT NOT NULL,
    nome         VARCHAR(120) NOT NULL,
    apelido      VARCHAR(120) NULL,                -- opcional: aparece no lugar do nome ("o do pai")
    no_id        INT NOT NULL,                     -- o grupo (da árvore da coleção: a API confere)
    disponivel   TINYINT NOT NULL DEFAULT 1,
    criado       DATETIME NOT NULL,
    copia_banco  TINYINT NOT NULL DEFAULT 0,
    posse        VARCHAR(20) NOT NULL DEFAULT 'colecao',   -- o identificador da situação (lista_item, lista relogio_situacao)
    sorteio      TINYINT NOT NULL DEFAULT 1,        -- 0: fora do sorteio do rodízio (continua na coleção e pode ser escolhido à mão)
    INDEX (colecao_id),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_relogio_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_relogio_apelido CHECK (apelido IS NULL OR TRIM(apelido) <> ''),
    CONSTRAINT ck_relogio_disponivel CHECK (disponivel IN (0, 1)),
    CONSTRAINT ck_relogio_copia_banco CHECK (copia_banco IN (0, 1)),
    CONSTRAINT ck_relogio_posse CHECK (TRIM(posse) <> ''),
    CONSTRAINT ck_relogio_posse_disponivel CHECK (disponivel IN (0, 1)),
    CONSTRAINT ck_relogio_sorteio CHECK (sorteio IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE foto (
    relogio_id  INT PRIMARY KEY,
    tipo        VARCHAR(40) NOT NULL,
    dados       MEDIUMBLOB NOT NULL,
    atualizado  DATETIME NOT NULL,
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    CONSTRAINT ck_foto_tipo CHECK (tipo LIKE 'image/%')
) ENGINE=InnoDB;

CREATE TABLE campo_valor (
    relogio_id  INT NOT NULL,
    campo_id    INT NOT NULL,
    valor       TEXT NOT NULL,
    PRIMARY KEY (relogio_id, campo_id),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- os valores de um campo múltiplo (a lista múltipla: as funções do relógio), um por linha; o campo múltiplo não usa o
-- campo_valor
CREATE TABLE campo_valor_item (
    relogio_id  INT NOT NULL,
    campo_id    INT NOT NULL,
    valor       VARCHAR(120) NOT NULL,
    PRIMARY KEY (relogio_id, campo_id, valor),
    INDEX (campo_id),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE,
    CONSTRAINT ck_campo_valor_item CHECK (TRIM(valor) <> '')
) ENGINE=InnoDB;

-- os relatórios cadastrados (Cadastros › Relatórios), da árvore como os totais: o nome, a descrição, as colunas (JSON: o
-- título, a expressão de cada relógio, o formato e a conta do rodapé), o filtro, a ordem, o agrupamento, quais relógios e o
-- limite de linhas
CREATE TABLE relatorio (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    no_id        INT NOT NULL,
    nome         VARCHAR(120) NOT NULL,
    descricao    LONGTEXT NULL,
    colunas      LONGTEXT NOT NULL,
    filtro       LONGTEXT NULL,
    ordenar      LONGTEXT NULL,
    decrescente  TINYINT NOT NULL DEFAULT 0,
    agrupar      LONGTEXT NULL,
    relogios     VARCHAR(20) NOT NULL DEFAULT 'colecao',
    limite       INT NULL,
    INDEX (no_id),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_relatorio_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_relatorio_opcoes CHECK (decrescente IN (0, 1) AND relogios IN ('colecao','todos','desejados') AND (limite IS NULL OR limite > 0))
) ENGINE=InnoDB;

-- as colunas da tabela dos relógios (Cadastros › Colunas), da árvore como os totais: TODAS, as de sempre (sistema = 1, do modelo.json; fixa: a
-- Relógio, que não se esconde) e as montadas pela pessoa. O nome, de onde vem o valor (modo guiado: a tabela, o campo e a função do
-- dicionário de fontes; modo expert: a expressão escrita), a expressão que fica gravada nos dois, o formato (as casas e o símbolo da
-- moeda), se aparece sem ninguém escolher e a ordem
CREATE TABLE coluna (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    no_id          INT NOT NULL,
    identificador  VARCHAR(40) NOT NULL,
    nome           VARCHAR(80) NOT NULL,
    modo           VARCHAR(10) NOT NULL DEFAULT 'guiado',
    tabela         VARCHAR(40) NULL,
    campo          VARCHAR(60) NULL,
    funcao         VARCHAR(10) NULL,
    expressao      TEXT NOT NULL,
    formato        VARCHAR(12) NOT NULL DEFAULT 'numero',
    casas          TINYINT NULL,
    simbolo        VARCHAR(8) NULL,
    padrao         TINYINT NOT NULL DEFAULT 0,
    ordem          INT NOT NULL DEFAULT 0,
    sistema        TINYINT NOT NULL DEFAULT 0,
    fixa           TINYINT NOT NULL DEFAULT 0,
    UNIQUE (no_id, identificador),
    INDEX (no_id),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_coluna_textos CHECK (TRIM(identificador) <> '' AND TRIM(nome) <> '' AND TRIM(expressao) <> ''),
    CONSTRAINT ck_coluna_modo CHECK (modo IN ('guiado', 'expert')),
    CONSTRAINT ck_coluna_casas CHECK (casas IS NULL OR (casas >= 0 AND casas <= 6)),
    CONSTRAINT ck_coluna_padrao CHECK (padrao IN (0, 1)),
    CONSTRAINT ck_coluna_sistema CHECK (sistema IN (0, 1) AND fixa IN (0, 1))
) ENGINE=InnoDB;

-- as marcas (Casio, Seiko, Orient...), da árvore como o cadastro: o nome, o país, o site e a observação; o relógio aponta
-- para uma (relogio_marca), que some sozinha quando um dos dois sai
CREATE TABLE marca (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    no_id       INT NOT NULL,
    nome        VARCHAR(80) NOT NULL,
    pais        VARCHAR(80) NULL,
    site        VARCHAR(500) NULL,
    observacao  TEXT NULL,
    INDEX (no_id),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_marca_nome CHECK (TRIM(nome) <> '')
) ENGINE=InnoDB;

CREATE TABLE relogio_marca (
    relogio_id  INT NOT NULL PRIMARY KEY,
    marca_id    INT NOT NULL,
    INDEX (marca_id),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    FOREIGN KEY (marca_id) REFERENCES marca(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- as saídas da coleção: cada vez que o relógio fica emprestado ou fora dela (vendido, presenteado, arquivado, os motivos do cadastro:
-- a situação é o identificador de um item da lista relogio_situacao, como o relogio.posse), com a data, o valor recebido, para quem
-- foi e a observação. O fim é a volta (ou a troca de situação): sem fim, é a saída de agora; o relógio emprestado ou fora da coleção
-- tem sempre uma aberta (a API cuida), e as fechadas são o histórico
CREATE TABLE relogio_saida (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    relogio_id  INT NOT NULL,
    situacao    VARCHAR(20) NOT NULL,
    data        DATE NULL,
    fim         DATE NULL,
    valor       DECIMAL(12,2) NULL,
    destino     VARCHAR(120) NULL,
    observacao  VARCHAR(2000) NULL,
    criado      DATETIME NOT NULL,
    INDEX (relogio_id, data),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    CONSTRAINT ck_relogio_saida_situacao CHECK (TRIM(situacao) <> ''),
    CONSTRAINT ck_relogio_saida_datas CHECK (data IS NULL OR fim IS NULL OR fim >= data),
    CONSTRAINT ck_relogio_saida_valor CHECK (valor IS NULL OR valor >= 0),
    CONSTRAINT ck_relogio_saida_destino CHECK (destino IS NULL OR TRIM(destino) <> '')
) ENGINE=InnoDB;

-- os calibres (o movimento), da árvore como o cadastro: nome, fabricante, o link do manual técnico, as recomendações e os
-- valores dos campos que ele define; o relógio aponta para um (relogio_calibre) e herda dele o que não tem
CREATE TABLE calibre (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    no_id       INT NOT NULL,
    nome        VARCHAR(80) NOT NULL,
    fabricante  VARCHAR(80) NULL,
    link        VARCHAR(500) NULL,
    observacao  TEXT NULL,
    INDEX (no_id),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_calibre_nome CHECK (TRIM(nome) <> '')
) ENGINE=InnoDB;

CREATE TABLE calibre_valor (
    calibre_id  INT NOT NULL,
    campo_id    INT NOT NULL,
    valor       TEXT NOT NULL,
    PRIMARY KEY (calibre_id, campo_id),
    FOREIGN KEY (calibre_id) REFERENCES calibre(id) ON DELETE CASCADE,
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- os valores de um campo múltiplo que um calibre define, um por linha (como o campo_valor_item do relógio)
CREATE TABLE calibre_valor_item (
    calibre_id  INT NOT NULL,
    campo_id    INT NOT NULL,
    valor       VARCHAR(120) NOT NULL,
    PRIMARY KEY (calibre_id, campo_id, valor),
    INDEX (campo_id),
    FOREIGN KEY (calibre_id) REFERENCES calibre(id) ON DELETE CASCADE,
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE,
    CONSTRAINT ck_calibre_valor_item CHECK (TRIM(valor) <> '')
) ENGINE=InnoDB;

CREATE TABLE relogio_calibre (
    relogio_id  INT NOT NULL PRIMARY KEY,
    calibre_id  INT NOT NULL,
    INDEX (calibre_id),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    FOREIGN KEY (calibre_id) REFERENCES calibre(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE lancamento (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    relogio_id  INT NOT NULL,
    tipo_id     INT NOT NULL,
    inicio      DATETIME NOT NULL,
    fim         DATETIME NULL,
    valor       DECIMAL(12,2) NULL,
    estado      VARCHAR(10) NULL,
    posicao     VARCHAR(20) NULL,
    origem      ENUM('manual','rodizio','importado') NOT NULL DEFAULT 'manual',
    criado      DATETIME NOT NULL,
    INDEX (relogio_id, tipo_id, inicio),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    FOREIGN KEY (tipo_id) REFERENCES lancamento_tipo(id) ON DELETE CASCADE,
    CONSTRAINT ck_lancamento_periodo CHECK (fim IS NULL OR fim >= inicio),
    CONSTRAINT ck_lancamento_estado CHECK (estado IS NULL OR estado IN ('uso', 'repouso')),
    CONSTRAINT ck_lancamento_posicao CHECK (posicao IS NULL OR posicao IN ('pulso', 'misto', 'mostrador_cima', 'mostrador_baixo', 'coroa_cima', 'coroa_baixo', 'coroa_esquerda', 'coroa_direita', 'winder'))
) ENGINE=InnoDB;

-- o gasto medido entre duas leituras (chega ao relógio pelo lançamento)
CREATE TABLE medicao (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    lancamento_id   INT NOT NULL,
    medida          ENUM('uso','repouso') NOT NULL,
    taxa            DECIMAL(9,3) NOT NULL,
    de_valor        DECIMAL(12,2) NOT NULL,
    ate_valor       DECIMAL(12,2) NOT NULL,
    inicio          DATETIME NOT NULL,
    fim             DATETIME NOT NULL,
    horas_pulso     DECIMAL(9,2) NOT NULL,
    horas_guardado  DECIMAL(9,2) NOT NULL,
    peso_horas      DECIMAL(9,2) NOT NULL,
    usada           TINYINT NOT NULL DEFAULT 1,
    valida          TINYINT NOT NULL DEFAULT 1,
    criado          DATETIME NOT NULL,
    INDEX (lancamento_id, medida, fim),
    FOREIGN KEY (lancamento_id) REFERENCES lancamento(id) ON DELETE CASCADE,
    CONSTRAINT ck_medicao_taxa CHECK (taxa BETWEEN 0 AND 100),
    CONSTRAINT ck_medicao_horas CHECK (horas_pulso >= 0 AND horas_guardado >= 0 AND peso_horas >= 0),
    CONSTRAINT ck_medicao_periodo CHECK (fim >= inicio),
    CONSTRAINT ck_medicao_usada CHECK (usada IN (0, 1)),
    CONSTRAINT ck_medicao_valida CHECK (valida IN (0, 1))
) ENGINE=InnoDB;

-- os winders da coleção (a caixa que gira os automáticos): o nome e a observação; o resto (a marca, o modelo...) são campos
-- (campo.alvo = winder), com o valor de cada um no winder_valor (o múltiplo, um por linha no winder_valor_item)
CREATE TABLE winder (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    colecao_id  INT NOT NULL,
    nome        VARCHAR(120) NOT NULL,
    observacao  VARCHAR(1000) NULL,
    criado      DATETIME NOT NULL,
    INDEX (colecao_id),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    CONSTRAINT ck_winder_nome CHECK (TRIM(nome) <> '')
) ENGINE=InnoDB;

CREATE TABLE winder_valor (
    winder_id  INT NOT NULL,
    campo_id   INT NOT NULL,
    valor      TEXT NOT NULL,
    PRIMARY KEY (winder_id, campo_id),
    INDEX (campo_id),
    FOREIGN KEY (winder_id) REFERENCES winder(id) ON DELETE CASCADE,
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE winder_valor_item (
    winder_id  INT NOT NULL,
    campo_id   INT NOT NULL,
    valor      VARCHAR(120) NOT NULL,
    PRIMARY KEY (winder_id, campo_id, valor),
    INDEX (campo_id),
    FOREIGN KEY (winder_id) REFERENCES winder(id) ON DELETE CASCADE,
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE,
    CONSTRAINT ck_winder_valor_item CHECK (TRIM(valor) <> '')
) ENGINE=InnoDB;

-- os movimentos dos programas dos winders (a página Movimentos), da coleção: cada um é um passo do programa, um giro num
-- sentido (horario ou anti_horario), medido em voltas ou em tempo (segundos), ou uma parada (parado: só o tempo). Um
-- movimento serve em quantos programas se quiser; o que ele não diz (o tempo de um giro em voltas, as voltas de um giro em
-- tempo) o programa calcula pela velocidade do berço
CREATE TABLE winder_movimento (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    colecao_id  INT NOT NULL,
    nome        VARCHAR(60) NOT NULL,
    tipo        ENUM('horario','anti_horario','parado') NOT NULL,
    voltas      DECIMAL(10,2) NULL,
    segundos    INT NULL,
    INDEX (colecao_id),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    CONSTRAINT ck_winder_movimento_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_winder_movimento_medida CHECK ((voltas IS NULL AND segundos IS NOT NULL AND segundos > 0)
        OR (tipo <> 'parado' AND segundos IS NULL AND voltas IS NOT NULL AND voltas > 0))
) ENGINE=InnoDB;

-- os programas dos winders (a página Programas), da coleção: o tipo de cadastro (medida: os giros em voltas ou em tempo),
-- a velocidade do berço (voltas por minuto, contada) ou, sem ela, as voltas por dia que o manual diz (tpd_manual: a
-- velocidade sai dele; um ou outro), e se funciona o dia todo ou em blocos (liga_horas ligado e para_horas parado, os dois
-- ou nenhum). A sequência dos movimentos fica no winder_programa_passo; as voltas por dia, o ciclo e o resto são sempre
-- calculados (nunca gravados). Um programa serve em quantas posições se quiser
CREATE TABLE winder_programa (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    colecao_id  INT NOT NULL,
    nome        VARCHAR(80) NOT NULL,
    medida      ENUM('voltas','tempo') NOT NULL,
    velocidade  DECIMAL(8,3) NULL,
    tpd_manual  INT NULL,
    liga_horas  DECIMAL(6,2) NULL,
    para_horas  DECIMAL(6,2) NULL,
    observacao  VARCHAR(1000) NULL,
    criado      DATETIME NOT NULL,
    INDEX (colecao_id),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    CONSTRAINT ck_winder_programa_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_winder_programa_velocidade CHECK ((velocidade IS NULL OR velocidade > 0) AND (tpd_manual IS NULL OR tpd_manual > 0)
        AND (velocidade IS NULL OR tpd_manual IS NULL)),
    CONSTRAINT ck_winder_programa_bloco CHECK ((liga_horas IS NULL AND para_horas IS NULL)
        OR (liga_horas IS NOT NULL AND para_horas IS NOT NULL AND liga_horas > 0 AND para_horas > 0))
) ENGINE=InnoDB;

-- a sequência de um programa: os movimentos, na ordem (o mesmo movimento pode entrar mais de uma vez), repetida enquanto
-- ele funciona
CREATE TABLE winder_programa_passo (
    programa_id   INT NOT NULL,
    ordem         INT NOT NULL,
    movimento_id  INT NOT NULL,
    PRIMARY KEY (programa_id, ordem),
    INDEX (movimento_id),
    FOREIGN KEY (programa_id) REFERENCES winder_programa(id) ON DELETE CASCADE,
    FOREIGN KEY (movimento_id) REFERENCES winder_movimento(id) ON DELETE CASCADE,
    CONSTRAINT ck_winder_programa_passo_ordem CHECK (ordem > 0)
) ENGINE=InnoDB;

-- as posições de cada winder (o lugar onde um relógio gira): o nome, a ordem e se está ligada. O programa dela fica no
-- winder_posicao_programa e o relógio de quem é o lugar no winder_lugar; outros dados da posição são campos (campo.alvo =
-- posicao), com os valores no winder_posicao_valor (o múltiplo, um por linha no winder_posicao_valor_item)
CREATE TABLE winder_posicao (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    winder_id  INT NOT NULL,
    nome       VARCHAR(60) NOT NULL,
    ordem      INT NOT NULL DEFAULT 0,
    ligada     TINYINT NOT NULL DEFAULT 1,
    UNIQUE (winder_id, nome),
    FOREIGN KEY (winder_id) REFERENCES winder(id) ON DELETE CASCADE,
    CONSTRAINT ck_winder_posicao_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_winder_posicao_ligada CHECK (ligada IN (0, 1))
) ENGINE=InnoDB;

-- o programa de cada posição (o movimento do berço; sem linha: sem programa, e a carga no winder fica a de sempre). O mesmo
-- programa serve em várias posições; um programa em uso não se exclui (a API recusa)
CREATE TABLE winder_posicao_programa (
    posicao_id   INT PRIMARY KEY,
    programa_id  INT NOT NULL,
    INDEX (programa_id),
    FOREIGN KEY (posicao_id) REFERENCES winder_posicao(id) ON DELETE CASCADE,
    FOREIGN KEY (programa_id) REFERENCES winder_programa(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- o lugar fixo: de quem é cada posição (o último relógio posto nela pela página Winders). Fora dela, o berço mostra a foto
-- dele apagada, com o aro vermelho; pôr no winder (de qualquer lugar) o devolve para ela. Um relógio tem um lugar só
CREATE TABLE winder_lugar (
    posicao_id  INT PRIMARY KEY,
    relogio_id  INT NOT NULL,
    UNIQUE (relogio_id),
    FOREIGN KEY (posicao_id) REFERENCES winder_posicao(id) ON DELETE CASCADE,
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE winder_posicao_valor (
    posicao_id  INT NOT NULL,
    campo_id    INT NOT NULL,
    valor       TEXT NOT NULL,
    PRIMARY KEY (posicao_id, campo_id),
    INDEX (campo_id),
    FOREIGN KEY (posicao_id) REFERENCES winder_posicao(id) ON DELETE CASCADE,
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE winder_posicao_valor_item (
    posicao_id  INT NOT NULL,
    campo_id    INT NOT NULL,
    valor       VARCHAR(120) NOT NULL,
    PRIMARY KEY (posicao_id, campo_id, valor),
    INDEX (campo_id),
    FOREIGN KEY (posicao_id) REFERENCES winder_posicao(id) ON DELETE CASCADE,
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE,
    CONSTRAINT ck_winder_posicao_valor_item CHECK (TRIM(valor) <> '')
) ENGINE=InnoDB;

-- os avisos de limite dispensados: o relógio passa do que a almofada do winder aguenta (a caixa, o peso), a pessoa sabe e
-- deixa assim ("Já sei, deixa assim"): o aviso não volta para ele naquele winder
CREATE TABLE winder_limite_ok (
    winder_id   INT NOT NULL,
    relogio_id  INT NOT NULL,
    PRIMARY KEY (winder_id, relogio_id),
    INDEX (relogio_id),
    FOREIGN KEY (winder_id) REFERENCES winder(id) ON DELETE CASCADE,
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- os documentos de cada relógio, de um calibre ou de um winder (um dos três), (o arquivo na pasta dos documentos e, se
-- pedido, em pedaços no banco)
CREATE TABLE documento (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    relogio_id    INT NULL,
    calibre_id    INT NULL,
    winder_id     INT NULL,
    categoria_id  INT NOT NULL,
    titulo        VARCHAR(200) NOT NULL,
    data          DATE NULL,
    descricao     TEXT NULL,
    nome          VARCHAR(255) NOT NULL,
    tipo          VARCHAR(100) NOT NULL,
    tamanho       BIGINT NOT NULL,
    arquivo       VARCHAR(200) NOT NULL,
    miniatura     VARCHAR(200) NULL,
    criado        DATETIME NOT NULL,
    no_banco      TINYINT NOT NULL DEFAULT 0,
    hash          VARCHAR(64) NULL,
    copia_banco   TINYINT NOT NULL DEFAULT 0,
    INDEX (relogio_id, categoria_id),
    UNIQUE INDEX (arquivo),
    INDEX documento_calibre (calibre_id),
    INDEX documento_winder (winder_id),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    FOREIGN KEY (calibre_id) REFERENCES calibre(id) ON DELETE CASCADE,
    FOREIGN KEY (winder_id) REFERENCES winder(id) ON DELETE CASCADE,
    FOREIGN KEY (categoria_id) REFERENCES documento_categoria(id) ON DELETE CASCADE,
    CONSTRAINT ck_documento_titulo CHECK (TRIM(titulo) <> '' AND TRIM(nome) <> ''),
    CONSTRAINT ck_documento_tamanho CHECK (tamanho > 0),
    CONSTRAINT ck_documento_copia CHECK (no_banco IN (0, 1) AND copia_banco IN (0, 1)),
    CONSTRAINT ck_documento_hash CHECK (hash IS NULL OR LENGTH(hash) = 64)
) ENGINE=InnoDB;

CREATE TABLE documento_parte (
    documento_id  INT NOT NULL,
    parte         INT NOT NULL,
    dados         LONGBLOB NOT NULL,
    PRIMARY KEY (documento_id, parte),
    FOREIGN KEY (documento_id) REFERENCES documento(id) ON DELETE CASCADE,
    CONSTRAINT ck_documento_parte_parte CHECK (parte >= -1)
) ENGINE=InnoDB;

-- as listas que são cadastro (v48): por árvore, uma linha por item, com o identificador fixo, o nome, a ordem e o que ele faz
CREATE TABLE lista_item (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    no_id          INT NOT NULL,
    lista          VARCHAR(30) NOT NULL,
    identificador  VARCHAR(20) NOT NULL,
    nome           VARCHAR(80) NOT NULL,
    ordem          INT NOT NULL DEFAULT 0,
    comportamento  VARCHAR(20) NULL,
    texto          VARCHAR(200) NULL,
    cor            VARCHAR(7) NULL,
    UNIQUE KEY lista_item_unico (no_id, lista, identificador),
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_lista_item_textos CHECK (TRIM(identificador) <> '' AND TRIM(nome) <> ''),
    CONSTRAINT ck_lista_item_lista CHECK (lista IN ('relogio_situacao', 'acessorio_tipo', 'servico_tipo', 'estanqueidade', 'reserva_protocolo',
        'reserva_observacao', 'manutencao_situacao', 'oficina_tipo', 'contato_tipo')),
    CONSTRAINT ck_lista_item_comportamento CHECK ((lista = 'relogio_situacao' AND comportamento IN ('colecao', 'emprestado', 'desejado', 'fora'))
        OR (lista = 'estanqueidade' AND comportamento IN ('aprova', 'reprova'))
        OR (lista = 'manutencao_situacao' AND comportamento IN ('aberta', 'encerra', 'cancela'))
        OR (lista = 'oficina_tipo' AND comportamento IN ('comum', 'propria'))
        OR (lista = 'contato_tipo' AND comportamento IN ('telefone', 'whatsapp', 'email', 'link', 'texto'))
        OR (lista IN ('acessorio_tipo', 'servico_tipo', 'reserva_protocolo', 'reserva_observacao') AND comportamento IS NULL)),
    CONSTRAINT ck_lista_item_cor CHECK (cor IS NULL OR cor LIKE '#______')
) ENGINE=InnoDB;

-- as oficinas da coleção e os contatos de cada uma (v48)
CREATE TABLE oficina (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    colecao_id   INT NOT NULL,
    nome         VARCHAR(120) NOT NULL,
    tipo_id      INT NOT NULL,
    endereco     VARCHAR(200) NULL,
    numero       VARCHAR(20) NULL,
    complemento  VARCHAR(80) NULL,
    bairro       VARCHAR(80) NULL,
    cidade       VARCHAR(80) NULL,
    uf           VARCHAR(40) NULL,
    cep          VARCHAR(20) NULL,
    horario      VARCHAR(200) NULL,
    observacao   VARCHAR(2000) NULL,
    criado       DATETIME NOT NULL,
    INDEX (colecao_id),
    INDEX oficina_tipo (tipo_id),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    FOREIGN KEY (tipo_id) REFERENCES lista_item(id) ON DELETE CASCADE,
    CONSTRAINT ck_oficina_nome CHECK (TRIM(nome) <> '')
) ENGINE=InnoDB;

CREATE TABLE oficina_contato (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    oficina_id  INT NOT NULL,
    tipo_id     INT NOT NULL,
    valor       VARCHAR(200) NOT NULL,
    pessoa      VARCHAR(120) NULL,
    observacao  VARCHAR(200) NULL,
    principal   TINYINT NOT NULL DEFAULT 0,
    ordem       INT NOT NULL DEFAULT 0,
    INDEX (oficina_id),
    INDEX oficina_contato_tipo (tipo_id),
    FOREIGN KEY (oficina_id) REFERENCES oficina(id) ON DELETE CASCADE,
    FOREIGN KEY (tipo_id) REFERENCES lista_item(id) ON DELETE CASCADE,
    CONSTRAINT ck_oficina_contato_valor CHECK (TRIM(valor) <> ''),
    CONSTRAINT ck_oficina_contato_principal CHECK (principal IN (0, 1))
) ENGINE=InnoDB;

-- a manutenção: o relógio numa oficina, a situação e cada mudança dela (v48)
CREATE TABLE manutencao (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    relogio_id        INT NOT NULL,
    oficina_id        INT NOT NULL,
    situacao_id       INT NOT NULL,
    tipo_id           INT NOT NULL,
    problema          VARCHAR(2000) NULL,
    os                VARCHAR(60) NULL,
    enviado           DATE NOT NULL,
    previsao          DATE NULL,
    orcamento         DECIMAL(12,2) NULL,
    orcamento_data    DATE NULL,
    encerrado         DATE NULL,
    disponivel_antes  TINYINT NOT NULL DEFAULT 1,
    observacao        VARCHAR(2000) NULL,
    criado            DATETIME NOT NULL,
    INDEX (relogio_id, enviado),
    INDEX manutencao_oficina (oficina_id),
    INDEX manutencao_situacao (situacao_id),
    INDEX manutencao_tipo (tipo_id),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    FOREIGN KEY (oficina_id) REFERENCES oficina(id) ON DELETE CASCADE,
    FOREIGN KEY (situacao_id) REFERENCES lista_item(id) ON DELETE CASCADE,
    FOREIGN KEY (tipo_id) REFERENCES lista_item(id) ON DELETE CASCADE,
    CONSTRAINT ck_manutencao_datas CHECK ((previsao IS NULL OR previsao >= enviado) AND (encerrado IS NULL OR encerrado >= enviado)
        AND (orcamento_data IS NULL OR orcamento_data >= enviado)),
    CONSTRAINT ck_manutencao_orcamento CHECK (orcamento IS NULL OR orcamento >= 0),
    CONSTRAINT ck_manutencao_disponivel CHECK (disponivel_antes IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE manutencao_evento (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    manutencao_id  INT NOT NULL,
    situacao_id    INT NOT NULL,
    quando         DATETIME NOT NULL,
    observacao     VARCHAR(500) NULL,
    INDEX (manutencao_id, quando),
    INDEX manutencao_evento_situacao (situacao_id),
    FOREIGN KEY (manutencao_id) REFERENCES manutencao(id) ON DELETE CASCADE,
    FOREIGN KEY (situacao_id) REFERENCES lista_item(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- os serviços e diagnósticos de um relógio (revisão, pilha, estanqueidade, regulagem...): o encerramento de uma manutenção
-- (manutencao_id); o custo é a mão de obra mais as peças; o tipo de serviço que marca um tipo de lançamento (o texto do item:
-- revisao, pilha) vira também essa marcação (lancamento_id); os documentos do relógio que são do serviço, pela ligação
CREATE TABLE servico (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    relogio_id         INT NOT NULL,
    manutencao_id      INT NOT NULL,
    data               DATE NOT NULL,
    tipo               VARCHAR(20) NOT NULL DEFAULT 'revisao',
    descricao          TEXT NULL,
    mao_de_obra        DECIMAL(12,2) NULL,
    estanqueidade      VARCHAR(20) NULL,
    estanqueidade_bar  DECIMAL(6,2) NULL,
    marcha_antes       DECIMAL(8,2) NULL,
    marcha_depois      DECIMAL(8,2) NULL,
    garantia_ate       DATE NULL,
    observacao         LONGTEXT NULL,
    lancamento_id      INT NULL,
    criado             DATETIME NOT NULL,
    INDEX (relogio_id, data),
    INDEX servico_lancamento (lancamento_id),
    INDEX servico_manutencao (manutencao_id),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    FOREIGN KEY (manutencao_id) REFERENCES manutencao(id) ON DELETE CASCADE,
    FOREIGN KEY (lancamento_id) REFERENCES lancamento(id) ON DELETE SET NULL,
    CONSTRAINT ck_servico_tipo CHECK (TRIM(tipo) <> ''),
    CONSTRAINT ck_servico_estanqueidade CHECK (estanqueidade IS NULL OR TRIM(estanqueidade) <> ''),
    CONSTRAINT ck_servico_valores CHECK ((mao_de_obra IS NULL OR mao_de_obra >= 0) AND (estanqueidade_bar IS NULL OR estanqueidade_bar > 0)),
    CONSTRAINT ck_servico_garantia CHECK (garantia_ate IS NULL OR garantia_ate >= data)
) ENGINE=InnoDB;

CREATE TABLE servico_peca (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    servico_id  INT NOT NULL,
    nome        VARCHAR(120) NOT NULL,
    custo       DECIMAL(12,2) NULL,
    ordem       INT NOT NULL DEFAULT 0,
    INDEX (servico_id),
    FOREIGN KEY (servico_id) REFERENCES servico(id) ON DELETE CASCADE,
    CONSTRAINT ck_servico_peca_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_servico_peca_custo CHECK (custo IS NULL OR custo >= 0)
) ENGINE=InnoDB;

CREATE TABLE servico_documento (
    servico_id    INT NOT NULL,
    documento_id  INT NOT NULL,
    PRIMARY KEY (servico_id, documento_id),
    INDEX (documento_id),
    FOREIGN KEY (servico_id) REFERENCES servico(id) ON DELETE CASCADE,
    FOREIGN KEY (documento_id) REFERENCES documento(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- os documentos do envio para a manutenção (o estado na entrega, a OS, o orçamento)
CREATE TABLE manutencao_documento (
    manutencao_id  INT NOT NULL,
    documento_id   INT NOT NULL,
    PRIMARY KEY (manutencao_id, documento_id),
    INDEX (documento_id),
    FOREIGN KEY (manutencao_id) REFERENCES manutencao(id) ON DELETE CASCADE,
    FOREIGN KEY (documento_id) REFERENCES documento(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- os testes da reserva de marcha (cheio até parado) e as observações da energia (v36)
CREATE TABLE reserva_teste (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    relogio_id       INT NOT NULL,
    tipo             VARCHAR(20) NOT NULL DEFAULT 'teste',
    inicio           DATETIME NOT NULL,
    fim              DATETIME NULL,
    protocolo        VARCHAR(20) NULL,
    protocolo_valor  DECIMAL(8,2) NULL,
    observacao       VARCHAR(500) NULL,
    criado           DATETIME NOT NULL,
    INDEX (relogio_id, inicio),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    CONSTRAINT ck_reserva_teste_tipo CHECK (TRIM(tipo) <> ''),
    CONSTRAINT ck_reserva_teste_protocolo CHECK (protocolo IS NULL OR TRIM(protocolo) <> ''),
    CONSTRAINT ck_reserva_teste_fim CHECK (fim IS NULL OR fim > inicio),
    CONSTRAINT ck_reserva_teste_observacao CHECK (tipo = 'teste' OR (fim IS NULL AND protocolo IS NULL AND protocolo_valor IS NULL)),
    CONSTRAINT ck_reserva_teste_valor CHECK (protocolo_valor IS NULL OR protocolo_valor > 0)
) ENGINE=InnoDB;

-- as medições do timegrapher (digitadas ou do CSV do aparelho): a sessão é o dia, uma medição por posição
CREATE TABLE timegrapher (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    relogio_id   INT NOT NULL,
    quando       DATETIME NOT NULL,
    posicao      VARCHAR(16) NULL,
    marcha       DECIMAL(6,1) NULL,
    amplitude    DECIMAL(5,1) NULL,
    erro_batida  DECIMAL(5,2) NULL,
    bph          INT NULL,
    angulo       DECIMAL(4,1) NULL,
    origem       VARCHAR(8) NOT NULL DEFAULT 'manual',
    observacao   VARCHAR(500) NULL,
    criado       DATETIME NOT NULL,
    INDEX (relogio_id, quando),
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    CONSTRAINT ck_timegrapher_posicao CHECK (posicao IS NULL OR posicao IN ('mostrador_cima', 'mostrador_baixo', 'coroa_cima', 'coroa_baixo', 'coroa_esquerda', 'coroa_direita')),
    CONSTRAINT ck_timegrapher_origem CHECK (origem IN ('manual', 'csv')),
    CONSTRAINT ck_timegrapher_algo CHECK (marcha IS NOT NULL OR amplitude IS NOT NULL OR erro_batida IS NOT NULL),
    CONSTRAINT ck_timegrapher_marcha CHECK (marcha IS NULL OR (marcha >= -999 AND marcha <= 999)),
    CONSTRAINT ck_timegrapher_amplitude CHECK (amplitude IS NULL OR (amplitude >= 0 AND amplitude <= 360)),
    CONSTRAINT ck_timegrapher_erro CHECK (erro_batida IS NULL OR (erro_batida >= 0 AND erro_batida <= 99)),
    CONSTRAINT ck_timegrapher_bph CHECK (bph IS NULL OR (bph >= 3600 AND bph <= 72000)),
    CONSTRAINT ck_timegrapher_angulo CHECK (angulo IS NULL OR (angulo >= 10 AND angulo <= 90))
) ENGINE=InnoDB;

-- os acessórios (pulseiras, caixas, ferramentas...) da coleção; o de um relógio, pela ligação
CREATE TABLE acessorio (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    colecao_id  INT NOT NULL,
    nome        VARCHAR(120) NOT NULL,
    tipo        VARCHAR(20) NOT NULL DEFAULT 'pulseira',
    observacao  VARCHAR(1000) NULL,
    criado      DATETIME NOT NULL,
    INDEX (colecao_id),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    CONSTRAINT ck_acessorio_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_acessorio_tipo CHECK (TRIM(tipo) <> '')
) ENGINE=InnoDB;

-- o que foi junto com o relógio para a manutenção (os acessórios dele: a pulseira, a caixa)
CREATE TABLE manutencao_acessorio (
    manutencao_id  INT NOT NULL,
    acessorio_id   INT NOT NULL,
    PRIMARY KEY (manutencao_id, acessorio_id),
    INDEX (acessorio_id),
    FOREIGN KEY (manutencao_id) REFERENCES manutencao(id) ON DELETE CASCADE,
    FOREIGN KEY (acessorio_id) REFERENCES acessorio(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- o valor de cada campo de acessório (campo.alvo = acessorio: a largura e o material da pulseira) em cada acessório, como
-- o campo_valor do relógio; o campo múltiplo, um por linha no acessorio_valor_item
CREATE TABLE acessorio_valor (
    acessorio_id  INT NOT NULL,
    campo_id      INT NOT NULL,
    valor         TEXT NOT NULL,
    PRIMARY KEY (acessorio_id, campo_id),
    INDEX (campo_id),
    FOREIGN KEY (acessorio_id) REFERENCES acessorio(id) ON DELETE CASCADE,
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE acessorio_valor_item (
    acessorio_id  INT NOT NULL,
    campo_id      INT NOT NULL,
    valor         VARCHAR(120) NOT NULL,
    PRIMARY KEY (acessorio_id, campo_id, valor),
    INDEX (campo_id),
    FOREIGN KEY (acessorio_id) REFERENCES acessorio(id) ON DELETE CASCADE,
    FOREIGN KEY (campo_id) REFERENCES campo(id) ON DELETE CASCADE,
    CONSTRAINT ck_acessorio_valor_item CHECK (TRIM(valor) <> '')
) ENGINE=InnoDB;

CREATE TABLE acessorio_relogio (
    acessorio_id  INT PRIMARY KEY,
    relogio_id    INT NOT NULL,
    INDEX (relogio_id),
    FOREIGN KEY (acessorio_id) REFERENCES acessorio(id) ON DELETE CASCADE,
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- em que posição de winder ficou uma sessão (um lançamento de um tipo marcado como winder); a posição excluída desfaz a
-- ligação (a sessão fica, e a conta dela volta a usar os campos do relógio)
CREATE TABLE lancamento_winder (
    lancamento_id  INT PRIMARY KEY,
    posicao_id     INT NOT NULL,
    INDEX (posicao_id),
    FOREIGN KEY (lancamento_id) REFERENCES lancamento(id) ON DELETE CASCADE,
    FOREIGN KEY (posicao_id) REFERENCES winder_posicao(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- os critérios de escolha: um conjunto por lugar, um grupo (a raiz: todos) ou um relógio (um ou outro)
CREATE TABLE criterio_parametro (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    escopo_no_id       INT NULL,
    escopo_relogio_id  INT NULL,
    nome               VARCHAR(80) NOT NULL,
    peso               DECIMAL(6,2) NOT NULL,
    ordem              INT NOT NULL DEFAULT 0,
    FOREIGN KEY (escopo_no_id) REFERENCES no(id) ON DELETE CASCADE,
    FOREIGN KEY (escopo_relogio_id) REFERENCES relogio(id) ON DELETE CASCADE,
    CONSTRAINT ck_criterio_parametro_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_criterio_parametro_peso CHECK (peso BETWEEN 0 AND 100),
    CONSTRAINT ck_criterio_parametro_escopo CHECK ((escopo_no_id IS NULL AND escopo_relogio_id IS NOT NULL) OR (escopo_no_id IS NOT NULL AND escopo_relogio_id IS NULL))
) ENGINE=InnoDB;

CREATE TABLE criterio_sub (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    parametro_id  INT NOT NULL,
    nome          VARCHAR(80) NOT NULL,
    variavel      VARCHAR(40) NOT NULL,
    peso          DECIMAL(6,2) NOT NULL,
    ordem         INT NOT NULL DEFAULT 0,
    FOREIGN KEY (parametro_id) REFERENCES criterio_parametro(id) ON DELETE CASCADE,
    CONSTRAINT ck_criterio_sub_textos CHECK (TRIM(nome) <> '' AND TRIM(variavel) <> ''),
    CONSTRAINT ck_criterio_sub_peso CHECK (peso BETWEEN 0 AND 100)
) ENGINE=InnoDB;

CREATE TABLE criterio_faixa (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    sub_id     INT NOT NULL,
    de         DECIMAL(14,2) NULL,
    ate        DECIMAL(14,2) NULL,
    categoria  VARCHAR(80) NULL,
    nota       DECIMAL(6,2) NOT NULL,
    FOREIGN KEY (sub_id) REFERENCES criterio_sub(id) ON DELETE CASCADE,
    CONSTRAINT ck_criterio_faixa_nota CHECK (nota BETWEEN 0 AND 100),
    CONSTRAINT ck_criterio_faixa_tipo CHECK ((categoria IS NULL AND de IS NOT NULL) OR (categoria IS NOT NULL AND de IS NULL AND ate IS NULL)),
    CONSTRAINT ck_criterio_faixa_intervalo CHECK (de IS NULL OR (de >= 0 AND (ate IS NULL OR ate > de)))
) ENGINE=InnoDB;

-- a configuração de cada coleção (horários, limites, idioma...): valores soltos
CREATE TABLE config (
    colecao_id  INT NOT NULL,
    chave       VARCHAR(80) NOT NULL,
    valor       TEXT NOT NULL,
    PRIMARY KEY (colecao_id, chave),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    CONSTRAINT ck_config_chave CHECK (TRIM(chave) <> '')
) ENGINE=InnoDB;

-- =====================================================================================================================
-- O rodízio e o plano
-- =====================================================================================================================

-- os modos de rodízio: cada um com blocos de dias; cada bloco sorteia dentro de um grupo, um por bloco ou um por dia, ou
-- usa um relógio fixo. No máximo um modo em uso por coleção (ativo = 1)
CREATE TABLE modo (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    colecao_id   INT NOT NULL,
    nome         VARCHAR(80) NOT NULL,
    tipo         ENUM('semana','semana_fds','dia_semana','aleatorio','escala','personalizado') NOT NULL DEFAULT 'personalizado',
    selecao      ENUM('inteligente','ponderado','aleatorio','fifo','menos_usado') NOT NULL DEFAULT 'ponderado',
    ordem        INT NOT NULL DEFAULT 0,
    escala_dias  INT NULL,
    semanas      INT NOT NULL DEFAULT 1,
    ciclo        TINYINT NOT NULL DEFAULT 0,
    ativo        TINYINT NULL DEFAULT NULL,
    roteiro      TEXT NULL,
    UNIQUE (colecao_id, ativo),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    CONSTRAINT ck_modo_ativo CHECK (ativo = 1),
    CONSTRAINT ck_modo_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_modo_ciclo CHECK (ciclo IN (0, 1)),
    CONSTRAINT ck_modo_escala_dias CHECK (escala_dias IS NULL OR escala_dias BETWEEN 7 AND 730),
    CONSTRAINT ck_modo_semanas CHECK (semanas BETWEEN 1 AND 8)
) ENGINE=InnoDB;

CREATE TABLE modo_bloco (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    modo_id  INT NOT NULL,
    nome     VARCHAR(80) NOT NULL,
    no_id    INT NOT NULL,
    um_por   ENUM('bloco','dia') NOT NULL DEFAULT 'dia',
    ordem    INT NOT NULL DEFAULT 0,
    FOREIGN KEY (modo_id) REFERENCES modo(id) ON DELETE CASCADE,
    FOREIGN KEY (no_id) REFERENCES no(id) ON DELETE CASCADE,
    CONSTRAINT ck_modo_bloco_nome CHECK (TRIM(nome) <> '')
) ENGINE=InnoDB;

-- os critérios que a nota do modo usa (v59): o nome de cada parâmetro dos critérios (Tempo sem uso, Menos usado...); sem linha, o modo
-- usa todos os do conjunto de cada relógio. Vale na nota_criterios do roteiro do modo e na escala inteligente
CREATE TABLE modo_criterio (
    modo_id  INT NOT NULL,
    nome     VARCHAR(80) NOT NULL,
    PRIMARY KEY (modo_id, nome),
    FOREIGN KEY (modo_id) REFERENCES modo(id) ON DELETE CASCADE,
    CONSTRAINT ck_modo_criterio_nome CHECK (TRIM(nome) <> '')
) ENGINE=InnoDB;

-- o relógio fixo de um bloco (opcional; saindo o relógio, o bloco volta a sortear)
CREATE TABLE modo_bloco_relogio (
    bloco_id    INT PRIMARY KEY,
    relogio_id  INT NOT NULL,
    FOREIGN KEY (bloco_id) REFERENCES modo_bloco(id) ON DELETE CASCADE,
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE modo_bloco_dia (
    bloco_id  INT NOT NULL,
    dia       INT NOT NULL,
    PRIMARY KEY (bloco_id, dia),
    FOREIGN KEY (bloco_id) REFERENCES modo_bloco(id) ON DELETE CASCADE,
    CONSTRAINT ck_modo_bloco_dia_dia CHECK (dia BETWEEN 1 AND 7)
) ENGINE=InnoDB;

-- o plano: o relógio de cada dia da coleção
CREATE TABLE plano (
    colecao_id  INT NOT NULL,
    data        DATE NOT NULL,
    relogio_id  INT NOT NULL,
    origem      ENUM('sorteio','manual') NOT NULL,
    criado      DATETIME NOT NULL,
    acao        VARCHAR(500) NULL,
    motivo      VARCHAR(300) NULL,
    PRIMARY KEY (colecao_id, data),
    INDEX (relogio_id),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- o bloco do modo que escolheu o dia (opcional; saindo o bloco, o dia fica)
CREATE TABLE plano_bloco (
    colecao_id  INT NOT NULL,
    data        DATE NOT NULL,
    bloco_id    INT NOT NULL,
    PRIMARY KEY (colecao_id, data),
    FOREIGN KEY (colecao_id, data) REFERENCES plano(colecao_id, data) ON DELETE CASCADE,
    FOREIGN KEY (bloco_id) REFERENCES modo_bloco(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- os dias deixados sem relógio
CREATE TABLE plano_livre (
    colecao_id  INT NOT NULL,
    data        DATE NOT NULL,
    criado      DATETIME NOT NULL,
    PRIMARY KEY (colecao_id, data),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================================================================
-- Eventos, destinos dos alertas e agendas
-- =====================================================================================================================

-- os eventos personalizados (lembretes com repetição); o de um relógio, pela ligação
CREATE TABLE evento_personalizado (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    colecao_id      INT NOT NULL,
    nome            VARCHAR(120) NOT NULL,
    ativo           TINYINT NOT NULL DEFAULT 1,
    repeticao       ENUM('uma','diaria','semanal','mensal','intervalo') NOT NULL,
    data_inicio     DATE NULL,
    hora            TIME NOT NULL,
    dia_mes         TINYINT NULL,
    intervalo_dias  INT NULL,
    criado          DATETIME NOT NULL,
    INDEX (colecao_id),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    CONSTRAINT ck_evento_personalizado_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_evento_personalizado_ativo CHECK (ativo IN (0, 1)),
    CONSTRAINT ck_evento_personalizado_dia_mes CHECK ((repeticao = 'mensal' AND dia_mes BETWEEN 1 AND 31) OR (repeticao <> 'mensal' AND dia_mes IS NULL)),
    CONSTRAINT ck_evento_personalizado_intervalo CHECK ((repeticao = 'intervalo' AND intervalo_dias BETWEEN 1 AND 3650) OR (repeticao <> 'intervalo' AND intervalo_dias IS NULL)),
    CONSTRAINT ck_evento_personalizado_data CHECK ((repeticao IN ('uma', 'intervalo') AND data_inicio IS NOT NULL) OR (repeticao NOT IN ('uma', 'intervalo') AND data_inicio IS NULL))
) ENGINE=InnoDB;

CREATE TABLE evento_relogio (
    evento_id   INT PRIMARY KEY,
    relogio_id  INT NOT NULL,
    INDEX (relogio_id),
    FOREIGN KEY (evento_id) REFERENCES evento_personalizado(id) ON DELETE CASCADE,
    FOREIGN KEY (relogio_id) REFERENCES relogio(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE evento_dia (
    evento_id  INT NOT NULL,
    dia        INT NOT NULL,
    PRIMARY KEY (evento_id, dia),
    FOREIGN KEY (evento_id) REFERENCES evento_personalizado(id) ON DELETE CASCADE,
    CONSTRAINT ck_evento_dia_dia CHECK (dia BETWEEN 1 AND 7)
) ENGINE=InnoDB;

CREATE TABLE evento_disparo (
    evento_id   INT NOT NULL,
    ocorrencia  DATETIME NOT NULL,
    disparado   DATETIME NOT NULL,
    PRIMARY KEY (evento_id, ocorrencia),
    FOREIGN KEY (evento_id) REFERENCES evento_personalizado(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- os destinos dos alertas da coleção: um webhook HTTP, um e-mail, o Web Push ou o Telegram, cada um com o seu modelo de mensagem (os
-- marcadores {relogio}, {acao}, {motivo}...) e, se quiser, um idioma próprio (vazio: o da coleção). O que cada envio leva é
-- cadastro (destino_campo, o motor de envio): o tipo só diz como sai (webhook e telegram: um pedido HTTP; email: SMTP; webpush)
CREATE TABLE destino (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    colecao_id  INT NOT NULL,
    nome        VARCHAR(80) NOT NULL,
    tipo        ENUM('webhook','email','webpush','telegram') NOT NULL,
    ativo       TINYINT NOT NULL DEFAULT 1,
    modelo      TEXT NOT NULL,
    idioma      VARCHAR(10) NULL,
    fuso        VARCHAR(60) NULL,                    -- o fuso das horas no texto das mensagens; vazio: o da coleção
    foto        TINYINT NULL,                        -- a foto do relógio junto: vazio segue a opção do tipo (imagem_<serviço>); 1 sim; 0 não
    criado      DATETIME NOT NULL,
    UNIQUE (colecao_id, nome),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    CONSTRAINT ck_destino_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_destino_ativo CHECK (ativo IN (0, 1)),
    CONSTRAINT ck_destino_foto CHECK (foto IS NULL OR foto IN (0, 1))
) ENGINE=InnoDB;

-- para quem vai um destino (as pessoas que veem a coleção): um envio para cada uma, com as âncoras dela ({login}, {email} e
-- os contatos: {telegram}...); sem ninguém, um envio só, com as do dono da coleção (v72; em todo destino desde a v73)
CREATE TABLE destino_pessoa (
    destino_id  INT NOT NULL,
    usuario_id  INT NOT NULL,
    PRIMARY KEY (destino_id, usuario_id),
    FOREIGN KEY (destino_id) REFERENCES destino(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- o pedido HTTP de um destino webhook ou telegram: o método, o endereço (com as âncoras) e como os campos do corpo vão (na
-- URL, como formulário, como JSON ou como formulário com arquivo)
CREATE TABLE destino_webhook (
    destino_id  INT PRIMARY KEY,
    metodo      ENUM('GET','POST','PUT') NOT NULL DEFAULT 'GET',
    url         VARCHAR(1000) NOT NULL,
    formato     ENUM('query','form','json','multipart') NOT NULL DEFAULT 'query',
    corpo_json  TEXT NULL,                          -- só no json: o modelo do corpo (vazio: os campos viram o objeto)
    FOREIGN KEY (destino_id) REFERENCES destino(id) ON DELETE CASCADE,
    CONSTRAINT ck_destino_webhook_url CHECK (url LIKE 'http%'),
    CONSTRAINT ck_destino_webhook_get CHECK (metodo <> 'GET' OR formato = 'query')
) ENGINE=InnoDB;

-- os campos de um destino (o motor de envio, v73): tudo o que um envio leva é uma linha daqui, em ordem. lugar: onde o campo
-- vai (no pedido HTTP: corpo, endereco (a query da URL), cabecalho; no e-mail: para, cc, cco, responder, assunto, corpo,
-- anexo; no Web Push: titulo, texto, imagem, link; em todos: variavel, que não é enviado e vira a âncora {nome} dos outros
-- campos e do endereço). tipo: texto, numero, sim_nao e json (no corpo JSON saem com o tipo), arquivo (o valor diz qual: foto,
-- a foto do relógio) e segredo (o valor fica cifrado em valor_cifrado e nunca volta). valor: o modelo, com as âncoras. quando:
-- sempre, com_arquivo (só no envio que leva arquivo) ou sem_arquivo. limite: 0 sem limite; no texto, o máximo de caracteres; no
-- arquivo, o máximo em KB (maior, o envio vai sem ele). excedente: o texto que passa do limite é cortado (cortar) ou continua
-- em outro envio, sem o arquivo (continuar)
CREATE TABLE destino_campo (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    destino_id     INT NOT NULL,
    ordem          INT NOT NULL DEFAULT 0,
    nome           VARCHAR(80) NOT NULL,
    lugar          ENUM('corpo','endereco','cabecalho','variavel','para','cc','cco','responder','assunto','anexo','titulo','texto','imagem','link') NOT NULL,
    tipo           ENUM('texto','numero','sim_nao','json','arquivo','segredo') NOT NULL DEFAULT 'texto',
    valor          TEXT NULL,
    valor_cifrado  TEXT NULL,
    quando         ENUM('sempre','com_arquivo','sem_arquivo') NOT NULL DEFAULT 'sempre',
    limite         INT NOT NULL DEFAULT 0,
    excedente      ENUM('cortar','continuar') NOT NULL DEFAULT 'cortar',
    FOREIGN KEY (destino_id) REFERENCES destino(id) ON DELETE CASCADE,
    CONSTRAINT ck_destino_campo_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_destino_campo_limite CHECK (limite >= 0)
) ENGINE=InnoDB;

-- as regras do arquivo de um destino (v73), em ordem; vale a primeira em que o tipo do arquivo (MIME) casa com o padrão
-- (image/*, application/pdf, *): envia (se o arquivo vai) e valor (o que a âncora {arquivo_tipo} vira: foto, documento...).
-- Sem regra que case: o arquivo vai, e o {arquivo_tipo} fica vazio
CREATE TABLE destino_arquivo_regra (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    destino_id  INT NOT NULL,
    ordem       INT NOT NULL DEFAULT 0,
    padrao      VARCHAR(80) NOT NULL,
    envia       TINYINT NOT NULL DEFAULT 1,
    valor       VARCHAR(80) NULL,
    FOREIGN KEY (destino_id) REFERENCES destino(id) ON DELETE CASCADE,
    CONSTRAINT ck_destino_arquivo_regra_padrao CHECK (TRIM(padrao) <> ''),
    CONSTRAINT ck_destino_arquivo_regra_envia CHECK (envia IN (0, 1))
) ENGINE=InnoDB;

-- o e-mail: por qual servidor sai (vazio: o padrão do dono da coleção); para quem, o assunto e o resto são campos (destino_campo)
CREATE TABLE destino_email (
    destino_id  INT PRIMARY KEY,
    servidor_id INT NULL,
    FOREIGN KEY (destino_id) REFERENCES destino(id) ON DELETE CASCADE,
    FOREIGN KEY (servidor_id) REFERENCES email_servidor(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- o que vai por um destino: o relógio do dia (dia), a véspera (vespera) e cada aviso (pelo identificador, que vale para
-- todas as versões dele), cada um com o modelo próprio, se quiser
CREATE TABLE destino_aviso (
    destino_id      INT NOT NULL,
    tipo_aviso      VARCHAR(60) NOT NULL,
    envia           TINYINT NOT NULL DEFAULT 0,
    modelo_proprio  TEXT NULL,
    PRIMARY KEY (destino_id, tipo_aviso),
    FOREIGN KEY (destino_id) REFERENCES destino(id) ON DELETE CASCADE,
    CONSTRAINT ck_destino_aviso_envia CHECK (envia IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE destino_evento (
    destino_id      INT NOT NULL,
    evento_id       INT NOT NULL,
    envia           TINYINT NOT NULL DEFAULT 0,
    modelo_proprio  TEXT NULL,
    PRIMARY KEY (destino_id, evento_id),
    FOREIGN KEY (destino_id) REFERENCES destino(id) ON DELETE CASCADE,
    FOREIGN KEY (evento_id) REFERENCES evento_personalizado(id) ON DELETE CASCADE,
    CONSTRAINT ck_destino_evento_envia CHECK (envia IN (0, 1))
) ENGINE=InnoDB;

-- as agendas da coleção: Google, CalDAV (Nextcloud, iCloud, Fastmail...), Outlook (Microsoft Graph) ou um link ICS para
-- assinar em qualquer app; cada uma com o modelo do evento e a antecedência
CREATE TABLE agenda (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    colecao_id         INT NOT NULL,
    nome               VARCHAR(80) NOT NULL,
    tipo               ENUM('google','caldav','outlook','ics') NOT NULL,
    ativa              TINYINT NOT NULL DEFAULT 1,
    janela_dias        INT NOT NULL DEFAULT 30,           -- quantos dias à frente os eventos entram
    modelo             TEXT NOT NULL,
    idioma             VARCHAR(10) NULL,
    fuso               VARCHAR(60) NULL,                    -- o fuso das horas no texto dos eventos; vazio: o da coleção
    teste_id           VARCHAR(255) NULL,          -- o evento de teste que ficou na agenda (o próximo teste o apaga)
    criado             DATETIME NOT NULL,
    UNIQUE (colecao_id, nome),
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    CONSTRAINT ck_agenda_nome CHECK (TRIM(nome) <> ''),
    CONSTRAINT ck_agenda_ativa CHECK (ativa IN (0, 1)),
    CONSTRAINT ck_agenda_janela CHECK (janela_dias BETWEEN 1 AND 365)
) ENGINE=InnoDB;

CREATE TABLE agenda_google (
    agenda_id           INT PRIMARY KEY,
    calendario_id       VARCHAR(255) NOT NULL,
    chave_json_cifrada  TEXT NOT NULL,
    FOREIGN KEY (agenda_id) REFERENCES agenda(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE agenda_caldav (
    agenda_id      INT PRIMARY KEY,
    url            VARCHAR(1000) NOT NULL,          -- o endereço do calendário (a coleção CalDAV)
    usuario        VARCHAR(200) NOT NULL,
    senha_cifrada  TEXT NOT NULL,
    FOREIGN KEY (agenda_id) REFERENCES agenda(id) ON DELETE CASCADE,
    CONSTRAINT ck_agenda_caldav_url CHECK (url LIKE 'http%')
) ENGINE=InnoDB;

CREATE TABLE agenda_outlook (
    agenda_id               INT PRIMARY KEY,
    conta                   VARCHAR(200) NULL,      -- a conta Microsoft conectada (vazio: ainda não conectou)
    calendario_id           VARCHAR(500) NULL,      -- vazio: o calendário principal
    refresh_token_cifrado   TEXT NULL,
    FOREIGN KEY (agenda_id) REFERENCES agenda(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- o link ICS: quem tem o link vê os eventos (o token, cifrado para mostrar de novo, e o hash, para achar)
CREATE TABLE agenda_ics (
    agenda_id       INT PRIMARY KEY,
    token_cifrado   TEXT NOT NULL,
    token_hash      CHAR(64) NOT NULL UNIQUE,
    FOREIGN KEY (agenda_id) REFERENCES agenda(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE agenda_aviso (
    agenda_id       INT NOT NULL,
    tipo_aviso      VARCHAR(60) NOT NULL,
    envia           TINYINT NOT NULL DEFAULT 0,
    modelo_proprio  TEXT NULL,
    PRIMARY KEY (agenda_id, tipo_aviso),
    FOREIGN KEY (agenda_id) REFERENCES agenda(id) ON DELETE CASCADE,
    CONSTRAINT ck_agenda_aviso_envia CHECK (envia IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE agenda_evento (
    agenda_id  INT NOT NULL,
    evento_id  INT NOT NULL,
    envia      TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (agenda_id, evento_id),
    FOREIGN KEY (agenda_id) REFERENCES agenda(id) ON DELETE CASCADE,
    FOREIGN KEY (evento_id) REFERENCES evento_personalizado(id) ON DELETE CASCADE,
    CONSTRAINT ck_agenda_evento_envia CHECK (envia IN (0, 1))
) ENGINE=InnoDB;

-- os eventos que a sincronização já criou numa agenda (para atualizar e apagar depois)
CREATE TABLE agenda_sincronizado (
    agenda_id   INT NOT NULL,
    chave       VARCHAR(160) NOT NULL,
    externo_id  VARCHAR(500) NOT NULL,
    data        DATE NOT NULL,
    titulo      VARCHAR(255) NOT NULL,
    assinatura  CHAR(32) NULL,
    criado      DATETIME NOT NULL,
    PRIMARY KEY (agenda_id, chave),
    FOREIGN KEY (agenda_id) REFERENCES agenda(id) ON DELETE CASCADE,
    CONSTRAINT ck_agenda_sincronizado_textos CHECK (TRIM(chave) <> '' AND TRIM(externo_id) <> '')
) ENGINE=InnoDB;

-- =====================================================================================================================
-- O cron
-- =====================================================================================================================

-- cada rodada do cron (a parte do sistema: cópia de segurança, limpeza das contas, documentos)
CREATE TABLE cron_execucao (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    inicio          DATETIME NOT NULL,
    fim             DATETIME NULL,
    registro        TEXT NOT NULL,
    teve_erro       TINYINT NOT NULL DEFAULT 0,
    duracao_ms      INT NOT NULL DEFAULT 0,
    teve_atividade  TINYINT NOT NULL DEFAULT 1,
    CONSTRAINT ck_cron_execucao_periodo CHECK (fim IS NULL OR fim >= inicio),
    CONSTRAINT ck_cron_execucao_marcas CHECK (teve_erro IN (0, 1) AND teve_atividade IN (0, 1) AND duracao_ms >= 0)
) ENGINE=InnoDB;

-- o que a rodada fez em cada coleção
CREATE TABLE cron_execucao_colecao (
    execucao_id     INT NOT NULL,
    colecao_id      INT NOT NULL,
    registro        TEXT NOT NULL,
    teve_erro       TINYINT NOT NULL DEFAULT 0,
    teve_atividade  TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (execucao_id, colecao_id),
    FOREIGN KEY (execucao_id) REFERENCES cron_execucao(id) ON DELETE CASCADE,
    FOREIGN KEY (colecao_id) REFERENCES colecao(id) ON DELETE CASCADE,
    CONSTRAINT ck_cron_execucao_colecao_marcas CHECK (teve_erro IN (0, 1) AND teve_atividade IN (0, 1))
) ENGINE=InnoDB;

-- o registro do SQL pela API (recurso=sql, só o master): cada pedido, o recusado, o que deu erro e o que deu certo: quando,
-- quem, o comando, o tipo, se deu certo, as linhas (as lidas ou as mudadas), o tempo e o erro
CREATE TABLE sql_execucao (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    quando       DATETIME NOT NULL,
    usuario_id   INT NULL,
    comando      LONGTEXT NULL,
    tipo         VARCHAR(10) NULL,
    ok           TINYINT NOT NULL DEFAULT 0,
    linhas       INT NULL,
    duracao_ms   INT NOT NULL DEFAULT 0,
    erro         LONGTEXT NULL,
    INDEX (quando),
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE SET NULL,
    CONSTRAINT ck_sql_execucao_marcas CHECK (ok IN (0, 1) AND duracao_ms >= 0 AND (tipo IS NULL OR tipo IN ('select','insert','update','delete','alter')))
) ENGINE=InnoDB;
