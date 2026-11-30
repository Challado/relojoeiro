<?php
// Servidores de e-mail (Avisos › Para onde vão): os servidores de e-mail da pessoa (o Gmail, o Outlook, o do provedor), quantos
// ela quiser, um deles o padrão (os convites, o Esqueci a senha e os destinos de e-mail que não escolhem outro). Esta página
// só traz o esqueleto: os dados vêm do api.php (recurso=conta), montados pelo servidores_email.js, e as gravações vão para
// ele (recurso=conta, acao=servidor_salvar, servidor_excluir ou servidor_testar)
require_once __DIR__ . "/pagina.php";
topo("Servidores de e-mail", "avisos.php");
?>

<main class="config pagina-servidores-email" id="servidores-email"></main>
<?php rodape(["api.js", "servidores_email.js"]); ?>
