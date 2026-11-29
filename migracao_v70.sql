-- Relógios 2, migração v70: o destino Telegram e a foto do relógio nas mensagens.
-- 1. O tipo de destino telegram: o bot (o token, guardado cifrado) e o chat (um número, ou @canal), na tabela
--    destino_telegram. O texto sai pelo sendMessage do bot; com a foto ligada, sai pelo sendPhoto, com a foto do relógio e o
--    texto na legenda. Até aqui o Telegram era um webhook (que continua valendo, como estava).
-- 2. A foto do relógio em cada serviço (imagem_telegram, imagem_email, imagem_push e imagem_webhook) não tem tabela nova: são
--    opções em três níveis, como as outras (o config da coleção, usuario_opcao e o padrão do sistema; de fábrica, desligadas).
SET NAMES utf8mb4;

ALTER TABLE destino MODIFY COLUMN tipo ENUM('webhook','email','webpush','telegram') NOT NULL;

CREATE TABLE destino_telegram (
    destino_id     INT PRIMARY KEY,
    chat_id        VARCHAR(64) NOT NULL,
    token_cifrado  TEXT NOT NULL,
    FOREIGN KEY (destino_id) REFERENCES destino(id) ON DELETE CASCADE,
    CONSTRAINT ck_destino_telegram_chat CHECK (TRIM(chat_id) <> '')
) ENGINE=InnoDB;
