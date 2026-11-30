<?php
// O que vai para onde (Avisos › Para onde vão): cada tipo de mensagem (o relógio do dia, a véspera, os avisos, os eventos)
// nas linhas e cada destino e cada agenda nas colunas, com um clique para ligar ou desligar a casa, e a foto de cada destino.
// Esta página só traz o esqueleto: os dados vêm do api.php (recurso=para_onde), montados pelo para_onde.js, e as gravações
// vão para ele (recurso=destinos ou agendas, acao=marcar; recurso=destinos, acao=foto)
require_once __DIR__ . "/pagina.php";
topo("O que vai para onde", "avisos.php");
?>

<main class="config pagina-para-onde" id="para-onde"></main>
<?php rodape(["api.js", "para_onde.js"]); ?>
