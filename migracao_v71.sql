-- Relógios 2, migração v71: o webhook com arquivo (multipart). Uma ponte que aceita anexo (o seu intermediário do Telegram,
-- um n8n) recebe a foto do relógio como arquivo, não só o link:
-- 1. o formato multipart (multipart/form-data, só no POST e no PUT): os campos vão como formulário com arquivo;
-- 2. arquivo_campo: o nome do campo em que a foto vai (vazio: nenhum arquivo); arquivo_max_kb: o tamanho máximo do arquivo
--    que a ponte aceita (0: sem limite; maior que isso, a mensagem vai sem o arquivo);
-- 3. quando, em cada campo: sempre, com_arquivo (só quando a foto vai: o tipo do anexo, a legenda) ou sem_arquivo (só
--    quando ela não vai: o texto de sempre). A foto vai com a imagem_webhook ligada e o relógio da mensagem com foto.
-- Tudo o que existe continua igual (os campos, sempre; nenhum arquivo).
SET NAMES utf8mb4;

ALTER TABLE destino_webhook MODIFY COLUMN formato ENUM('query','form','json','multipart') NOT NULL DEFAULT 'query';
ALTER TABLE destino_webhook ADD COLUMN arquivo_campo VARCHAR(80) NULL;
ALTER TABLE destino_webhook ADD COLUMN arquivo_max_kb INT NOT NULL DEFAULT 0;
ALTER TABLE destino_webhook_campo ADD COLUMN quando ENUM('sempre','com_arquivo','sem_arquivo') NOT NULL DEFAULT 'sempre';
