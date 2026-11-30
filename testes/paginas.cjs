// As telas que as conferências abrem (testes/layout.cjs, testes/rolagem.cjs e testes/texto-fixo.cjs), sobre o banco do cenário (testes/cenario.php:
// os relógios 1, 3, 4, 5, 7 e 8; o desejado 10; o vendido 4): o nome de cada uma e o endereço; flutuante: o painel do relógio
// por cima da lista, em vez de ao lado.
module.exports = [
  { nome: 'hoje', url: 'index.php' },
  { nome: 'hoje-manual', url: 'index.php#manual' },
  ...[1, 3, 4, 5, 7, 8].map((id) => ({ nome: 'hoje-painel-' + id, url: 'index.php?r=' + id })),
  ...[1, 3, 4, 5, 7, 8].map((id) => ({ nome: 'hoje-flutuante-' + id, url: 'index.php?r=' + id, flutuante: true })),
  { nome: 'ficha-1', url: 'ficha.php?id=1' },
  { nome: 'ficha-3', url: 'ficha.php?id=3' },
  { nome: 'ficha-4', url: 'ficha.php?id=4' },
  { nome: 'ficha-5', url: 'ficha.php?id=5' },
  { nome: 'ficha-7', url: 'ficha.php?id=7' },
  { nome: 'ficha-8', url: 'ficha.php?id=8' },
  { nome: 'ficha-novo', url: 'index.php?novo=1' },
  // o desejado do cenário (10) e o vendido (4), a lista de desejos e o cadastro de um desejo novo
  { nome: 'ficha-10', url: 'ficha.php?id=10' },
  { nome: 'hoje-painel-10', url: 'index.php?r=10' },
  { nome: 'desejos', url: 'desejos.php' },
  // as abas por situação da página Hoje: a dos desejados (a lista de desejos) e a dos vendidos (os que saíram, com a data, o valor e
  // para quem), e o painel do vendido por cima dela
  { nome: 'hoje-aba-desejado', url: 'index.php?aba=desejado' },
  { nome: 'hoje-aba-vendido', url: 'index.php?aba=vendido' },
  { nome: 'hoje-aba-vendido-painel', url: 'index.php?aba=vendido&r=4' },
  // a Sugestão para agora (o roteiro deixa a opção ligada): a página já com um relógio sugerido
  { nome: 'hoje-sugestao', url: 'index.php?sugerir=1' },
  { nome: 'estatisticas', url: 'estatisticas.php?de=tudo' },
  { nome: 'hora', url: 'hora.php' },
  { nome: 'acessorios', url: 'acessorios.php' },
  // os winders: o Quarto do cenário (3; o 1 é a Varanda, criada antes, e o 2, o Escritório, excluído), com o Orient na Pos. 1
  // (5), o formulário de uma posição (a Pos. 2, 6), o de uma nova e o do winder
  { nome: 'winders', url: 'winders.php' },
  { nome: 'winders-posicao', url: 'winders.php?posicao=6' },
  { nome: 'winders-nova-posicao', url: 'winders.php?nova_posicao=3' },
  { nome: 'winders-editar', url: 'winders.php?editar=3' },
  // os programas (o 1, de 650 voltas só no horário, e o 2, do ajudante; o da Pos. 2 do estresse vem depois) e os movimentos
  // (o 1, o giro de 2 min), com o formulário de cada um, e os documentos do Quarto (o manual)
  { nome: 'programas', url: 'programas.php' },
  { nome: 'programas-editar', url: 'programas.php?editar=2' },
  { nome: 'movimentos', url: 'movimentos.php' },
  { nome: 'movimentos-editar', url: 'movimentos.php?editar=1' },
  { nome: 'documentos-winder', url: 'documentos.php?winder=3' },
  { nome: 'passaporte-3', url: 'passaporte.php?id=3' },
  { nome: 'passaporte-1', url: 'passaporte.php?id=1' },
  { nome: 'galeria', url: 'galeria.php?posse=todos' },
  { nome: 'galeria-principal', url: 'galeria.php' },
  { nome: 'galeria-vendido', url: 'galeria.php?aba=vendido' },
  // os relatórios: o menu sozinho e cada relatório gerado (o relógio 4, o vendido, tem o timegrapher e a reserva medida)
  { nome: 'relatorios', url: 'relatorios.php' },
  ...['colecao', 'custos', 'desejos', 'saidas', 'acessorios', 'documentos', 'historico', 'estatisticas', 'plano', 'avisos', 'criterios', 'servicos', 'precisao', 'timegrapher',
    'reserva', 'calibres', 'totais', 'cron', 'r1'].map((t) => ({ nome: 'relatorio-' + t, url: 'relatorios.php?tipo=' + t })),
  { nome: 'relatorio-passaporte-4', url: 'relatorios.php?tipo=passaporte&relogio=4' },
  { nome: 'relatorio-timegrapher-4', url: 'relatorios.php?tipo=timegrapher&relogio=4' },
  { nome: 'acessorios-editar', url: 'acessorios.php?relogio=3&editar=2' },
  { nome: 'desejo-novo', url: 'index.php?novo=1&posse=desejado' },
  { nome: 'historico', url: 'historico.php?id=1' },
  { nome: 'historico-4', url: 'historico.php?id=4' },
  { nome: 'plano', url: 'plano.php' },
  { nome: 'criterios', url: 'criterios.php' },
  { nome: 'grupos', url: 'grupos.php' },
  { nome: 'cadastros', url: 'cadastros.php' },
  { nome: 'cadastros-secoes', url: 'cadastros.php?aba=secoes' },
  { nome: 'cadastros-secoes-editar', url: 'cadastros.php?aba=secoes&editar=3' },
  { nome: 'cadastros-unidades', url: 'cadastros.php?aba=unidades' },
  { nome: 'cadastros-unidades-editar', url: 'cadastros.php?aba=unidades&editar=21' },
  { nome: 'cadastros-colunas', url: 'cadastros.php?aba=colunas' },
  { nome: 'cadastros-relatorios', url: 'cadastros.php?aba=relatorios' },
  { nome: 'cadastros-relatorios-editar', url: 'cadastros.php?aba=relatorios&editar=1' },
  { nome: 'modos', url: 'modos.php' },
  // o simulador: o formulário (dois cenários do modo ativo) e a comparação de uma variação das formas, já simulada
  { nome: 'simulador', url: 'simulador.php' },
  { nome: 'simulador-comparacao', url: 'simulador.php?simular=1&semente=7&variar=' + encodeURIComponent(JSON.stringify({ parametro: 'forma' })) },
  // as vistorias (o cenário termina com a vistoria ligada): as que vencem na semana (os atrasados marcados) e todas
  { nome: 'vistorias', url: 'vistorias.php' },
  { nome: 'vistorias-todos', url: 'vistorias.php?todos=1' },
  // os ajustes do rodízio nos três níveis (a coleção, as coleções do dono e o sistema) e a página Sistema (só o master)
  { nome: 'rodizio', url: 'rodizio.php' },
  { nome: 'rodizio-dono', url: 'rodizio.php?nivel=dono' },
  { nome: 'rodizio-sistema', url: 'rodizio.php?nivel=sistema' },
  { nome: 'sistema', url: 'sistema.php' },
  { nome: 'modos-editar', url: 'modos.php?editar=2' },
  { nome: 'configuracao', url: 'configuracao.php' },
  // a Configuração mostra um nível por vez (as abas do alto): o do dono (Minhas coleções: o padrão dele para as coleções de
  // que é dono) e o do sistema (os padrões do sistema das opções da página)
  { nome: 'configuracao-dono', url: 'configuracao.php?nivel=dono' },
  { nome: 'configuracao-sistema', url: 'configuracao.php?nivel=sistema' },
  { nome: 'avisos', url: 'avisos.php' },
  { nome: 'avisos-editar', url: 'avisos.php?editar=1&evento=1' },
  // Avisos › Para onde vão: as quatro abas (os destinos e as agendas do cenário, desligados; o servidor de e-mail próprio dele;
  // a tabela do que vai para onde)
  { nome: 'destinos', url: 'destinos.php' },
  { nome: 'agendas', url: 'agendas.php' },
  { nome: 'servidores-email', url: 'servidores_email.php' },
  { nome: 'para-onde', url: 'para_onde.php' },
  { nome: 'documentos', url: 'documentos.php?relogio=1' },
  { nome: 'execucoes', url: 'execucoes.php' },
  { nome: 'usuarios', url: 'usuarios.php' },
  // a Minha conta (os dados da pessoa, as coleções dela, os pedidos, os tokens): não estava na lista
  { nome: 'conta', url: 'conta.php' },
  { nome: 'ajuda', url: 'ajuda.php' },
];
