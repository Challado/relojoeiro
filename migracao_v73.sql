-- v73: o motor de envio. Tudo o que um destino manda vira campo cadastrado (destino_campo): o nome, onde vai, o tipo, o valor,
-- quando vai e o limite. As tabelas novas, a conversão do que havia (os campos, o arquivo e os cabeçalhos do webhook; o Para do
-- e-mail; o chat e o token do Telegram; o usuário do Web Push; o Telegram de cada pessoa) e a saída das tabelas de antes são
-- o passo em PHP desta migração (migracao_v73_dados, no lib.php): cada etapa só se ainda falta.
SET NAMES utf8mb4;
