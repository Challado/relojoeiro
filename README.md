# ⌚ Relojoeiro — Relógios 2

🌐 **Português** · [English](README.en.md) · [中文](README.zh-CN.md) · [हिन्दी](README.hi.md) · [Español](README.es.md) · [Français](README.fr.md)

> **O rodízio inteligente de uma coleção de relógios.** Todo dia ele diz qual relógio vai para o pulso, lembra de dar corda,
> carregar, pôr no sol e trocar a pilha, e faz a coleção inteira ser usada, e não só o favorito. Várias pessoas usam o mesmo
> sistema, cada uma com as suas coleções, e compartilham o que quiserem.

**[▶ Experimente agora, sem instalar nada](https://servidor2.lucas.inf.br/relojoeiro/cadastro.php)**: crie uma conta de
demonstração no servidor do projeto (vale 30 dias, já com uma coleção pronta para você cadastrar os seus relógios).

![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4?logo=php&logoColor=white)
![SQLite, MySQL/MariaDB, PostgreSQL ou Firebird](https://img.shields.io/badge/banco-SQLite%20%7C%20MySQL%20%7C%20PostgreSQL%20%7C%20Firebird-336791)
![sem dependências](https://img.shields.io/badge/depend%C3%AAncias-nenhuma-2ea44f)
![API REST](https://img.shields.io/badge/API-REST%20%2B%20JSON%2FXML-0366d6)
[![licença](https://img.shields.io/badge/licen%C3%A7a-c%C3%B3digo--fonte%20dispon%C3%ADvel-orange)](#licença)

![A página Hoje: o relógio do dia, o que fazer hoje, a escala dos próximos dias e o painel de um relógio](docs/telas/hoje.png)

<sub>A página **Hoje** com uma coleção de demonstração de 8 relógios (modelos comuns, seis semanas de uso lançadas pela API): o
do dia (o Casio, no pulso desde as 7h), o que fazer hoje, a escala inteligente dos próximos dias e, à direita, o painel do
Tissot, aberto ao lado (na Configuração ele pode abrir flutuante, por cima da página).</sub>

| | |
|---|---|
| **[Por que existe](#por-que-isso-existe)** · [A ideia central](#a-ideia-central-o-sistema-não-sabe-nada-de-relógios) · [Como funciona](#como-funciona) · [Um dia com ele](#um-dia-com-o-relógios-2) | **[Experimente em 1 minuto](#experimente-em-1-minuto)** · [As telas](#as-telas) · [A API](#a-api-uma-porta-só-para-tudo) · [Instalação](#instalação) |
| [Várias pessoas](#várias-pessoas-contas-coleções-e-acesso) · [Perguntas frequentes](#perguntas-frequentes) · [Como é por dentro](#como-é-por-dentro) | [Como contribuir](#como-contribuir) · [Licença](#licença) · [In English](#in-english) |

---

## Por que isso existe

Quem coleciona relógios conhece a cena:

- **O favorito vai para o pulso todo dia**, e aquele que você comprou com tanto carinho está na gaveta há dois meses.
- **O automático para** porque ninguém o usou no fim de semana, e lá vai você acertar hora, data e fase da lua de novo.
- **O solar descarrega no escuro** da caixa, sem você perceber.
- **A pilha acaba sem aviso**, justo no relógio que você queria usar hoje.
- **O smartwatch amanhece sem bateria** no dia em que era a vez dele.
- **A revisão do mecânico** ("a cada 5 anos") e **a garantia** ("vence em março?") ficam na memória, ou seja, em lugar nenhum.

Planilha resolve metade: ela lembra, mas não decide. O **Relógios 2** decide. Ele sabe quanto tempo cada relógio está parado,
quanto de carga ele tem agora, quanto você gosta dele e quanto ele foi usado em relação ao resto. Com isso ele monta o plano
dos próximos dias, ou dos próximos dois anos, já com os lembretes no lugar certo.

De manhã chega uma mensagem no Telegram: *"Hoje: Seiko 5. Dar corda no Orient (a reserva acaba às 15h)."*
À noite chega outra: *"Amanhã: Xiaomi Band. Carregar antes de dormir: chega a 20% amanhã às 14h."*
E no Google Agenda estão a troca de pilha do Casio em novembro e a revisão do Tissot em 2027.

## A ideia central: o sistema não sabe nada de relógios

Essa é a decisão de projeto mais importante, e é o que torna o sistema útil para qualquer coleção. **O código só tem mecanismos;
todo o conhecimento sobre relógios é cadastro.**

Ele não "sabe" que um automático tem reserva de marcha, nem que um solar carrega no sol. Isso tudo está escrito em fórmulas
cadastradas, que você lê, edita e testa pela tela:

```text
Reserva que sobra no mecânico =
  ACUMULA(0; reserva_horas; 1;                                  ← começa em 0, máximo é a reserva, perde 1 h por hora
          "pulso";  carga_pulso_reserva / carga_pulso_horas;    ← cada hora no pulso recarrega tanto
          "winder"; winder_ganho;                               ← cada hora no winder, pelo programa da posição
          "corda";  reserva_horas)                              ← dar corda enche
```

Quer registrar a "troca de pulseira", um "banho ultrassônico" ou um campo "resistência à água"? É cadastro. Quer que os
cronógrafos tenham peso diferente no sorteio? É cadastro. Quer um aviso de "trocar a pulseira de couro a cada ano"? Também.

O sistema já vem com um conjunto inicial completo (smartwatch, automático, corda manual, pilha e solar, com as fórmulas, os
avisos e os critérios de cada um), que você ajusta à sua coleção.

![Os campos do cadastro: cada um com o identificador que as fórmulas usam, o tipo, o grupo para o qual vale e o valor padrão](docs/telas/cadastros.png)

<sub>Os campos do cadastro. Cada um vale para um grupo e tudo abaixo dele (a reserva de marcha só nos mecânicos, a vida da
pilha só nos de pilha), e o identificador é o nome que ele tem nas fórmulas.</sub>

---

## Como funciona

```mermaid
flowchart LR
    A[Cadastro<br/>relógios, campos,<br/>grupos] --> F[Fórmulas<br/>energia, reserva,<br/>autonomia]
    L[Lançamentos<br/>pulso, corda, carga,<br/>sol, winder, pilha] --> F
    F --> AV[Avisos<br/>carregar, dar corda,<br/>pôr no sol, pilha...]
    F --> C[Critérios<br/>nota de 0 a 100<br/>por relógio]
    C --> M[Modo de rodízio<br/>sorteio ou<br/>escala inteligente]
    AV --> M
    M --> P[Plano<br/>o relógio de cada dia<br/>+ o que fazer]
    P --> T[Telegram<br/>manhã e noite]
    P --> G[Google Agenda]
    AV --> T
    AV --> G
```

### Os conceitos, um por um

| Conceito | O que é | Exemplo |
|---|---|---|
| **Grupos** (a árvore) | A classificação da coleção, em quantos níveis você quiser. Tudo o que é cadastrado num grupo vale para ele e para tudo abaixo dele. | `Tradicional › Mecânico › Automático` |
| **Campos** | Os dados de cada relógio, definidos por você: texto, número, data, sim/não ou lista, com unidade, valor padrão e as regras do valor (os valores possíveis, o mínimo e o máximo, vários valores de uma vez). | `reserva_horas = 40 h`, `data_pilha`, `funcoes = Data, GMT` |
| **Divisórias** | As seções da ficha, criadas por você: cada campo fica numa delas, e a ficha, o painel, o passaporte e os relatórios mostram os campos agrupados, na ordem delas. | *Identificação*, *Compra*, *Construção*, *Energia* |
| **Unidades** | O que vai depois do número, cadastrado por você: o símbolo, o nome e a conversão (a polegada em milímetros). Os campos, os tipos de lançamento e as fórmulas escolhem a unidade da lista, e o valor pode aparecer também em outra unidade. | `47 mm (1,85 pol)` |
| **Calibres** | O movimento do relógio, com o que é dele: o fabricante, o manual técnico, as recomendações e os valores dos campos. O relógio com um calibre usa o valor dele mesmo, senão o do calibre, senão o padrão do campo. | `NH35`: reserva de 41 h, marcha de −20 a +40 s/dia |
| **Marcas** | Quem fez o relógio, num cadastro: o nome, o país e o site. Cada relógio aponta para uma, e o nome dela aparece na tabela, na ficha, nos relatórios e nas fórmulas. | `Seiko`, `Casio` |
| **Relatórios** | Tabelas de relógios montadas por você: as colunas (cada uma, uma conta feita em cada relógio, como uma fórmula), o filtro, a ordem, o agrupamento e a conta do rodapé de cada coluna. Saem na página **Relatórios**, com a impressão e a planilha, e pela API. | *Valor por marca*, *Os sem uso há 30 dias* |
| **Tipos de lançamento** | O que acontece com um relógio. Pode ser **instantâneo** (corda, troca de pilha), **com valor** (leitura de carga: 68%) ou uma **sessão** com início e fim (no pulso, no winder, no sol). | `sol`: sessão que fecha sozinha às 18h se você esquecer |
| **Fórmulas** | Contas sobre os campos e os lançamentos. A mesma fórmula pode ter **uma versão por grupo**, e vale a do grupo mais perto do relógio. | `energia` é a bateria no smartwatch, a reserva no mecânico, a luz no solar e a vida da pilha no quartzo |
| **Avisos** | Uma data prevista por fórmula, uma antecedência, um texto e o lançamento que resolve o aviso. | *"Dar corda no Orient: a reserva acaba às 15h"*, e o botão **Corda** resolve |
| **Limite de carga** | A carga em que o relógio precisa de atenção: carregar o smartwatch, pôr o solar no sol, dar corda no mecânico. O aviso só sai quando a carga chega a ele. Cada relógio pode ter o seu (campo *"Avisar quando a carga chegar a"*); vazio, vale o geral da Configuração. | smartwatch em 20% (o geral), o Samsung em 30% (o dele) |
| **Critérios** | Como cada relógio ganha uma nota de 0 a 100 para o sorteio: parâmetros com peso, subparâmetros que medem um campo ou fórmula, e faixas que transformam o valor em nota. | *Tempo sem uso* (40%): de 0 a 1 dia vale nota 0, 30 dias ou mais vale 100 |
| **Modos de rodízio** | As regras do plano: o tipo do modo (um por semana, semana e fim de semana, por dia da semana, aleatório, escala inteligente ou personalizado), de que grupo escolher em cada dia, quantas semanas à frente, o critério de escolha e, por baixo, o roteiro que o motor calcula. | *"Smartwatch de segunda a sexta, um tradicional por dia no fim de semana"* |
| **Plano** | O relógio de cada dia, com o que fazer (*carregar antes*, *dar corda*, *pôr no winder*). | `seg 06/10 · Xiaomi Band · carregar antes de usar` |

### O motor de fórmulas

As fórmulas são escritas como numa planilha: números com vírgula ou ponto, textos entre aspas, `;` separando os argumentos,
as operações `+ - * / ^` e as comparações `= <> < <= > >=` (que dão 1 ou 0). Um valor vazio se propaga pela conta, e a divisão
por zero dá vazio. O básico:

| Função | O que devolve |
|---|---|
| `SE(condição; se verdadeira; se falsa)`, `E(...)`, `OU(...)`, `NAO(x)` | a lógica: `E` dá 1 se todas são verdadeiras, `OU` se alguma é, `NAO` inverte |
| `MIN(...)`, `MAX(...)` | o menor e o maior dos valores (ignoram os vazios) |
| `LIMITA(x; mín; máx)`, `ARREDONDA(x; casas)`, `ABS(x)` | x preso na faixa; arredondado; sem sinal |
| `CONVERTER(x; "de"; "para")` | x em outra unidade da mesma grandeza, pelo cadastro das unidades: `CONVERTER(diametro; "mm"; "pol")`; vazio quando as duas não se convertem |
| `TEM(x; "valor")`, `ITENS(x)` | 1 se o campo múltiplo tem o valor (sem diferença de maiúsculas): `TEM(funcoes; "Cronógrafo")`; quantos valores ele tem |
| `PADRAO(x; outro)`, `VAZIO(x)`, `NADA()` | x, ou o outro se x estiver vazio; 1 se x está vazio; o vazio, de propósito (`SE(condição; NADA(); conta)`) |
| `HOJE()`, `AGORA()` | a data de hoje e o instante de agora, em dias (o agora com a fração do dia) |
| `DIAS_DESDE(data)`, `DIAS_ATE(data)`, `SOMA_MESES(data; meses)` | dias desde e até uma data (negativo: já passou); a data somada de meses, pelo calendário |
| `HORAS_USO()` | as horas de um dia de uso, pelo horário de uso da Configuração (das 7h às 22h: 15) |
| `QUANDO_ENERGIA(limite; dias)` | a primeira data em que a energia chega ao limite, em até 1 a 366 dias (padrão 366), respeitando as sessões e mantendo o gasto medido do início; vazio se não chegar nesse período ou faltar dado |
| `CONFIG("chave")` | um número da Configuração, como `CONFIG("sol_limiar")` |

E as que leem o histórico de cada relógio:

| Função | O que devolve |
|---|---|
| `HORAS("pulso"; 30)` | horas no pulso nos últimos 30 dias |
| `CONTAR("pulso"; 30)` | quantos dias com uso nos últimos 30 dias |
| `DIAS_DESDE_ULTIMO("pulso")` | dias desde a última vez no pulso |
| `ULTIMO_VALOR("carga")` / `ULTIMA_DATA("pilha")` | a última leitura / a data do último lançamento |
| `DATA_CADASTRO()` | o dia em que o relógio foi cadastrado no sistema: `PADRAO(data_compra; DATA_CADASTRO())` é a compra e, sem ela, o cadastro |
| `HORAS_APOS("pulso"; "carga")` | horas no pulso desde a última leitura de carga |
| `ACUMULA(início; máx; perda/h; "tipo"; efeito; ...)` | um saldo que percorre o histórico: perde com o tempo e ganha com cada lançamento |
| `MEDIDO("uso")` / `MEDIDO("repouso")` | o gasto real de bateria, medido pelas suas leituras de carga |
| `EM_SESSAO("winder")` | 1 se a sessão está aberta agora (o relógio está no winder) |
| `MEDIA_COLECAO("uso_30d")` | a média de uma variável na coleção inteira |

E as do rodízio (o roteiro dos modos; fora dele, o dia é o do instante da conta):

| Função | O que devolve |
|---|---|
| `DIA_SEMANA()`, `SEMANA_DO_ANO()` | o dia da semana (1 segunda a 7 domingo) e a semana do ano (ISO) do dia que está sendo montado |
| `NO_GRUPO("Tradicional › Quartzo")` | 1 se o relógio está nesse ponto da árvore ou abaixo (o nome, o caminho ou `#id`; `"todos"`: 1 para todos) |
| `RELOGIO("Seiko SKX")` | 1 se é esse relógio (pelo nome ou pelo id) |
| `CALIBRE("NH35")` | 1 se o relógio tem esse calibre (pelo nome ou pelo id) |
| `WINDER_PROGRAMA("voltas_dia")`, `WINDER_POSICAO("campo")`, `WINDER("winder_marca")` | o cálculo do programa da posição do winder em que o relógio está (as voltas por dia, `"voltas_horario"`, `"voltas_anti_horario"`, `"minutos_girando"`, `"velocidade"`, `"vezes_dia"`, `"ciclo_minutos"`; dentro do `ACUMULA`, a posição de cada sessão no winder), um campo dessa posição e um campo do winder dela; fora de uma posição, ou sem programa, vazio (veja [Os winders](#os-winders)) |
| `ESCOLHIDO_HA(1)`, `VEZES_NO_PLANO(7)` | 1 se o relógio foi o do plano há n dias (1: ontem; -1: amanhã, quando já está no plano); quantos dias ele teve no plano nos últimos n dias |
| `ESCOLHA(n; a; b; c)` | o n-ésimo dos valores (só ele é calculado): `ESCOLHA(DIA_SEMANA(); …)` dá um valor por dia da semana |
| `SORTEIO()` | um número de 0 a 1, do mesmo lote do RANDOM.ORG dos sorteios |

E a variável `nota_criterios`: a nota do relógio pelos critérios, no instante da conta.

E a variável `marca`: a marca do relógio, o nome no cadastro das marcas (vazio sem marca).

Na página **Cadastros** toda fórmula tem o botão **Testar em todos os relógios**, que mostra o resultado em cada relógio antes
de gravar.

### Os totais

Os totais também são do motor de fórmulas, mas olham para **todos os relógios mostrados de uma vez** (os que o filtro da
tabela da página Hoje deixa). Eles ficam na aba **Totais** da página **Cadastros**: cada total tem a **coluna** onde
ele vai (qualquer uma do cadastro de colunas: as de sempre e as que você montou; ou nenhuma), o **nome**, a **expressão**, as caixas **Exibir no rodapé do totalizador** e **Exibir na página de
totais**, a **largura** do quadro na página (estreito ou largo) e o **formato** dos números (número, inteiro, com 2 casas,
dinheiro, porcentagem, data, dias ou tempo, que escreve segundos como *1d 4h 30m*). Só os totais de uma coluna vão para o rodapé, embaixo dela, e o **formato** tem de combinar com o que a coluna mostra:
a **contagem** (inteiro, número) vale em qualquer coluna, mas dinheiro só embaixo de dinheiro, data ou dias embaixo de data,
tempo embaixo de tempo, e uma coluna de texto só aceita contagem; o que não combina fica **desabilitado no menu, com o motivo**, e
a gravação recusa. Excluir uma coluna solta os totais dela, que ficam só na **página de totais**. Os outros totais, quantos você
quiser, ficam só na **página de totais** (menu **Coleção**, ou **Ver todos os totais** embaixo da tabela, que leva o mesmo
filtro). Vários totais na mesma coluna ficam um embaixo do outro, na ordem da lista (↑ ↓), e o **Testar em todos os
relógios** mostra o resultado antes de gravar.

| Função de total | O que dá |
|---|---|
| `CONTA()`, `CONTA(x)` | quantos relógios; quantos têm `x` preenchido |
| `CONTA_SE(condição)` | quantos passam na condição: `CONTA_SE(carga <= 20)` |
| `DISTINTOS(x)` | quantos valores diferentes: `DISTINTOS(tipo)` |
| `SOMA(x)`, `MEDIA(x)`, `MEDIANA(x)`, `MENOR(x)`, `MAIOR(x)` | a conta de sempre, com os que têm `x` (de uma data, a média é uma data) |
| `QUEM_MAIOR(x)`, `QUEM_MENOR(x)` | o relógio do maior e do menor valor, com o valor ao lado |
| `AGRUPADO(chave; conta; limite)` | uma tabelinha: uma linha por valor da chave e a linha de total; a `conta` (sem ela, `CONTA()`) vai em cada linha, feita só com os relógios dela, e no total, com todos; `limite` mostra as que mais têm e junta o resto em "outros" |
| `FAIXAS(x; 25; 50; 75; 100)` | uma tabelinha por faixas ("até 25", "26 a 50"...), os sem `x` em "sem valor", e o total |

Dentro delas vale tudo o que vale numa fórmula (os campos, as fórmulas, `SE`, `DIAS_DESDE`...), calculado em cada relógio, e
também o que cada coluna da tabela mostra: `codigo`, `nome`, `marca`, `tipo`, `estado`, `disponivel`, `em_uso`, `carga`, `ultimo_uso`,
`manutencao_data`, `manutencao_nome`, `encostado_data`, `vistoria_data` (a próxima vistoria), `avisos` (quantos avisos ele tem), `posse` e `tempo_de_uso` (o tempo de uso total, em segundos). Fora delas, só números,
textos e as funções que não precisam de um relógio (`SE`, `MIN`, `ARREDONDA`, as contas). As funções novas `MES(data)`,
`ANO(data)` e `MES_ANO(data)` servem para agrupar por mês e por ano, e valem também nas fórmulas. Exemplos:

| Total | Expressão |
|---|---|
| Disponíveis e indisponíveis | `AGRUPADO(SE(disponivel; "disponíveis"; "indisponíveis"))` |
| Por marca | `AGRUPADO(marca)` |
| Por tipo | `AGRUPADO(tipo)` |
| Faixas de carga | `FAIXAS(carga; 25; 50; 75; 100)` |
| Parado há | `FAIXAS(DIAS_DESDE(ultimo_uso); 7; 30)` |
| O que fazer (os 3 que mais aparecem e "outros") | `AGRUPADO(manutencao_nome; CONTA(); 3)` |
| Compras por mês | `AGRUPADO(MES_ANO(data_compra))` |
| Valor por tipo | `AGRUPADO(tipo; SOMA(valor_compra))` |
| O mais caro | `QUEM_MAIOR(valor_compra)` |
| Quem mais tem coisa para fazer | `QUEM_MAIOR(avisos)` |

Uma instalação nova (e a migração v31) já vem com uma tabelinha em cada coluna do rodapé e com os quadros da página de
totais; você muda, apaga ou cria os seus.

### A nota de cada relógio (critérios)

Os critérios que vêm prontos, para todos os relógios:

| Parâmetro | Peso | Mede |
|---|---:|---|
| Tempo sem uso | 40 | dias desde a última vez no pulso: quanto mais parado, maior a nota |
| Equilíbrio de uso | 30 | uso nos últimos 30 dias comparado com a média da coleção: quem foi pouco usado sobe |
| Preferência | 20 | a sua nota para o relógio (0 a 100) |
| Novidade e valor | 10 | há quanto tempo foi comprado e quanto custou (aproveitar o investimento) |
| Menos usado | 0 | dias de uso no total comparado com a média da coleção: quem foi pouco usado desde sempre sobe. Vem com peso 0 (a nota de hoje não muda): dê peso a ele em Critérios, ou marque só ele na escala inteligente |

Cada grupo, e até cada relógio, pode ter o seu próprio conjunto. O smartwatch, por exemplo, também pesa a **energia** (a carga
agora e quantos dias ela aguenta), para não sortear um relógio que vai morrer ao meio-dia. A página **Critérios** mostra a
conta inteira de cada nota: cada faixa, cada peso e cada ponto, e ao lado da nota de cada critério uma seta diz para onde ele
puxa a nota final: **↑** verde (nota acima de 50, o neutro: puxa para cima), **↓** vermelha (abaixo de 50: puxa para baixo) ou
**↔** marrom (50 em ponto, ou sem peso: neutro, não puxa para nenhum lado).

Os conjuntos que vêm prontos, completos. A nota de um parâmetro é a média das notas dos subparâmetros, pelo peso de cada um; a
nota do relógio é a média dos parâmetros, pelo peso. Cada subparâmetro lê uma variável (um campo ou uma fórmula) e dá a nota
pela faixa em que o valor cai; o subparâmetro sem valor (um campo vazio, um valor fora de toda faixa) fica de fora, e os outros
dividem o peso dele. Tudo se edita na página **Critérios**, e **Restaurar os critérios iniciais** volta a estes.

O parâmetro **Menos usado** mede os dias de uso no total (`menos_usado`: os dias em que o relógio foi ao pulso, `dias_de_uso`,
contra a média da coleção): quem foi pouco usado desde sempre ganha nota alta, mesmo que tenha sido usado ontem (o *Tempo
sem uso* olha só há quanto tempo parou; o *Equilíbrio de uso*, só os últimos 30 dias). Ele vem em todos os conjuntos, com **peso
0**: a nota de hoje não muda até você dar peso a ele em **Critérios**. A forma de escolha **menos usado**, ao contrário, não olha
a nota: vai direto o relógio de menos dias de uso (veja [Os modos](#os-modos-de-rodízio)).

**Todos os relógios**

| Parâmetro | Peso | Subparâmetro (a variável, o peso dentro do parâmetro) | As faixas: o valor → a nota |
|---|---:|---|---|
| Tempo sem uso | 40 | Dias sem uso (`dias_sem_uso`) | 0 a 1 → 0; 1 a 3 → 30; 3 a 7 → 60; 7 a 14 → 80; 14 a 30 → 95; 30 ou mais → 100 |
| Equilíbrio de uso | 30 | Uso nos últimos 30 dias, comparado com a média (`uso_vs_media`) | 0 a 25 → 100; 25 a 60 → 80; 60 a 100 → 60; 100 a 140 → 35; 140 a 200 → 15; 200 ou mais → 0 |
| Preferência | 20 | Sua nota para o relógio (`preferencia`) | 0 a 20 → 0; 20 a 40 → 25; 40 a 60 → 50; 60 a 80 → 75; 80 a 100 → 100 |
| Novidade e valor | 10 | Novidade: dias desde a compra (`dias_desde_compra`, 60) | 0 a 15 → 100; 15 a 45 → 80; 45 a 120 → 55; 120 a 365 → 40; 365 ou mais → 30 |
|  |  | Aproveitar o investimento: valor pago (`valor_compra`, 40) | 0 a 300 → 30; 300 a 800 → 50; 800 a 1500 → 70; 1500 ou mais → 90 |
| Menos usado | 0 | Dias de uso no total, comparado com a média (`menos_usado`) | 0 a 25 → 100; 25 a 60 → 80; 60 a 100 → 60; 100 a 140 → 35; 140 a 200 → 15; 200 ou mais → 0 |

**Smartwatch**

| Parâmetro | Peso | Subparâmetro (a variável, o peso dentro do parâmetro) | As faixas: o valor → a nota |
|---|---:|---|---|
| Energia | 30 | Carga agora (%) (`energia`, 50) | 0 a 15 → 0; 15 a 30 → 25; 30 a 50 → 55; 50 a 80 → 85; 80 a 100 → 100 |
|  |  | Dias de uso que a carga aguenta (`dias_de_carga`, 50) | 0 a 1 → 0; 1 a 2 → 30; 2 a 4 → 60; 4 a 7 → 85; 7 ou mais → 100 |
| Autonomia | 15 | Autonomia do smartwatch (`autonomia_dias`) | 0 a 2 → 10; 2 a 4 → 40; 4 a 7 → 70; 7 a 14 → 90; 14 ou mais → 100 |
| Tempo sem uso | 25 | Dias sem uso (`dias_sem_uso`) | 0 a 1 → 0; 1 a 3 → 30; 3 a 7 → 60; 7 a 14 → 80; 14 a 30 → 95; 30 ou mais → 100 |
| Equilíbrio de uso | 15 | Uso nos últimos 30 dias, comparado com a média (`uso_vs_media`) | 0 a 25 → 100; 25 a 60 → 80; 60 a 100 → 60; 100 a 140 → 35; 140 a 200 → 15; 200 ou mais → 0 |
| Preferência | 10 | Sua nota para o relógio (`preferencia`) | 0 a 20 → 0; 20 a 40 → 25; 40 a 60 → 50; 60 a 80 → 75; 80 a 100 → 100 |
| Novidade e valor | 5 | Novidade: dias desde a compra (`dias_desde_compra`, 60) | 0 a 15 → 100; 15 a 45 → 80; 45 a 120 → 55; 120 a 365 → 40; 365 ou mais → 30 |
|  |  | Aproveitar o investimento: valor pago (`valor_compra`, 40) | 0 a 300 → 30; 300 a 800 → 50; 800 a 1500 → 70; 1500 ou mais → 90 |
| Menos usado | 0 | Dias de uso no total, comparado com a média (`menos_usado`) | 0 a 25 → 100; 25 a 60 → 80; 60 a 100 → 60; 100 a 140 → 35; 140 a 200 → 15; 200 ou mais → 0 |

**Tradicional › Mecânico**

| Parâmetro | Peso | Subparâmetro (a variável, o peso dentro do parâmetro) | As faixas: o valor → a nota |
|---|---:|---|---|
| Reserva de marcha | 25 | Reserva agora (%): vazia, precisa rodar (`energia`) | 0 a 10 → 100; 10 a 30 → 85; 30 a 60 → 60; 60 a 90 → 35; 90 a 100 → 20 |
| Cuidado mecânico | 15 | Parado precisa rodar (lubrificação) (`dias_sem_uso`, 50) | 0 a 7 → 20; 7 a 30 → 60; 30 a 90 → 90; 90 ou mais → 100 |
|  |  | Revisão em dia (`dias_ate_revisao`, 50) | 0 a 30 → 20; 30 a 180 → 60; 180 ou mais → 100 |
| Tempo sem uso | 25 | Dias sem uso (`dias_sem_uso`) | 0 a 1 → 0; 1 a 3 → 30; 3 a 7 → 60; 7 a 14 → 80; 14 a 30 → 95; 30 ou mais → 100 |
| Equilíbrio de uso | 20 | Uso nos últimos 30 dias, comparado com a média (`uso_vs_media`) | 0 a 25 → 100; 25 a 60 → 80; 60 a 100 → 60; 100 a 140 → 35; 140 a 200 → 15; 200 ou mais → 0 |
| Preferência | 10 | Sua nota para o relógio (`preferencia`) | 0 a 20 → 0; 20 a 40 → 25; 40 a 60 → 50; 60 a 80 → 75; 80 a 100 → 100 |
| Novidade e valor | 5 | Novidade: dias desde a compra (`dias_desde_compra`, 60) | 0 a 15 → 100; 15 a 45 → 80; 45 a 120 → 55; 120 a 365 → 40; 365 ou mais → 30 |
|  |  | Aproveitar o investimento: valor pago (`valor_compra`, 40) | 0 a 300 → 30; 300 a 800 → 50; 800 a 1500 → 70; 1500 ou mais → 90 |
| Menos usado | 0 | Dias de uso no total, comparado com a média (`menos_usado`) | 0 a 25 → 100; 25 a 60 → 80; 60 a 100 → 60; 100 a 140 → 35; 140 a 200 → 15; 200 ou mais → 0 |

**Tradicional › Quartzo › Pilha**

| Parâmetro | Peso | Subparâmetro (a variável, o peso dentro do parâmetro) | As faixas: o valor → a nota |
|---|---:|---|---|
| Vida da pilha | 15 | Vida da pilha (%) (`energia`) | 0 a 10 → 10; 10 a 30 → 50; 30 a 100 → 70 |
| Revisão | 10 | Revisão em dia (`dias_ate_revisao`) | 0 a 30 → 20; 30 a 180 → 60; 180 ou mais → 100 |
| Tempo sem uso | 35 | Dias sem uso (`dias_sem_uso`) | 0 a 1 → 0; 1 a 3 → 30; 3 a 7 → 60; 7 a 14 → 80; 14 a 30 → 95; 30 ou mais → 100 |
| Equilíbrio de uso | 25 | Uso nos últimos 30 dias, comparado com a média (`uso_vs_media`) | 0 a 25 → 100; 25 a 60 → 80; 60 a 100 → 60; 100 a 140 → 35; 140 a 200 → 15; 200 ou mais → 0 |
| Preferência | 10 | Sua nota para o relógio (`preferencia`) | 0 a 20 → 0; 20 a 40 → 25; 40 a 60 → 50; 60 a 80 → 75; 80 a 100 → 100 |
| Novidade e valor | 5 | Novidade: dias desde a compra (`dias_desde_compra`, 60) | 0 a 15 → 100; 15 a 45 → 80; 45 a 120 → 55; 120 a 365 → 40; 365 ou mais → 30 |
|  |  | Aproveitar o investimento: valor pago (`valor_compra`, 40) | 0 a 300 → 30; 300 a 800 → 50; 800 a 1500 → 70; 1500 ou mais → 90 |
| Menos usado | 0 | Dias de uso no total, comparado com a média (`menos_usado`) | 0 a 25 → 100; 25 a 60 → 80; 60 a 100 → 60; 100 a 140 → 35; 140 a 200 → 15; 200 ou mais → 0 |

**Tradicional › Quartzo › Solar**

| Parâmetro | Peso | Subparâmetro (a variável, o peso dentro do parâmetro) | As faixas: o valor → a nota |
|---|---:|---|---|
| Luz | 25 | Carga de luz (%) (`energia`) | 0 a 30 → 80; 30 a 70 → 65; 70 a 100 → 50 |
| Revisão | 10 | Revisão em dia (`dias_ate_revisao`) | 0 a 30 → 20; 30 a 180 → 60; 180 ou mais → 100 |
| Tempo sem uso | 30 | Dias sem uso (`dias_sem_uso`) | 0 a 1 → 0; 1 a 3 → 30; 3 a 7 → 60; 7 a 14 → 80; 14 a 30 → 95; 30 ou mais → 100 |
| Equilíbrio de uso | 20 | Uso nos últimos 30 dias, comparado com a média (`uso_vs_media`) | 0 a 25 → 100; 25 a 60 → 80; 60 a 100 → 60; 100 a 140 → 35; 140 a 200 → 15; 200 ou mais → 0 |
| Preferência | 10 | Sua nota para o relógio (`preferencia`) | 0 a 20 → 0; 20 a 40 → 25; 40 a 60 → 50; 60 a 80 → 75; 80 a 100 → 100 |
| Novidade e valor | 5 | Novidade: dias desde a compra (`dias_desde_compra`, 60) | 0 a 15 → 100; 15 a 45 → 80; 45 a 120 → 55; 120 a 365 → 40; 365 ou mais → 30 |
|  |  | Aproveitar o investimento: valor pago (`valor_compra`, 40) | 0 a 300 → 30; 300 a 800 → 50; 800 a 1500 → 70; 1500 ou mais → 90 |
| Menos usado | 0 | Dias de uso no total, comparado com a média (`menos_usado`) | 0 a 25 → 100; 25 a 60 → 80; 60 a 100 → 60; 100 a 140 → 35; 140 a 200 → 15; 200 ou mais → 0 |

E existe uma **garantia de rodízio**: nenhum relógio passa de N dias parado (21 por padrão). Ela vale **antes** da nota: se
algum candidato já passou do limite, ele ganha direto, o mais tempo parado primeiro. Só quando ninguém passou do limite é
que a nota decide.

Os dias parado são a fórmula **Dias sem uso**, que você pode editar em Cadastros: os dias desde a última vez no pulso e, para
um relógio que **nunca foi usado**, os dias desde a compra (sem data de compra, 9999, o mais parado de todos). Assim um
relógio comprado ontem não fura a fila, e dois nunca usados não empatam: espera há mais tempo o que foi comprado antes.

Para você nunca ficar na dúvida, **cada dia do plano guarda o motivo da escolha**, numa frase, e ela aparece embaixo do
relógio na página Hoje e na página Plano: *"Garantia de rodízio: nunca usado, na coleção há 38 dias, além do limite de 21
dias sem uso"*, *"Sorteio pela nota, entre 5 candidatos: nota 70,2, 16,4% de chance"*, *"A maior nota (91,2). Fica 5 dias
seguidos"*, *"Segue no pulso: dia 2 de 5 seguidos"*, *"Escolhido à mão"*.

### Os modos de rodízio

Os modos ficam na página **Modos de rodízio** (menu **Rodízio**). Cada modo tem um **tipo**, e a tela do tipo pede só o que
faz sentido nele:

- **Um por semana**: um relógio para a semana inteira, do primeiro ao último dia dela (de segunda a domingo, ou de domingo a
  sábado: a semana começa no dia escolhido em Rodízio › Ajustes do rodízio, **A semana começa**). Você diz de onde ele sai (a coleção, um
  grupo ou um relógio fixo) e o critério de escolha.
- **Semana e fim de semana**: dois trechos, de segunda a sexta e no sábado e domingo, cada um com o seu grupo e com **um
  relógio para o trecho** ou **um por dia**. O que vem pronto: o smartwatch na semana, um tradicional por dia no fim dela.
  Com a semana começando no domingo, o sábado e o domingo continuam um trecho só (o relógio do sábado fica no domingo).
- **Por dia da semana**: um relógio por dia, e cada dia da semana diz de onde ele sai (um grupo, um relógio fixo ou nenhum:
  dia livre).
- **Aleatório todo dia**: um por dia, todos com a mesma chance, sem critério nem garantia de rodízio.
- **Escala inteligente**: planeja o período inteiro de uma vez, simulando a carga (veja [abaixo](#a-escala-inteligente)).
- **Personalizado**: você escreve o roteiro (veja [O roteiro do modo](#o-roteiro-do-modo)).

Nos três primeiros, o **critério de escolha** é o sorteio: pela **maior nota**, por **sorteio pela nota** (a nota vira a
chance), **aleatório**, por **fila** (quem está esperando há mais tempo) ou pelo **menos usado** (quem tem menos dias de uso
no total; empate, o mais tempo parado). Com o **ciclo** ligado, um relógio só volta
depois que todos os candidatos passaram na semana. O quadro **Modo de rodízio** da página Hoje escolhe o modo, o critério e a
garantia de rodízio; **Aplicar modo** só marca: nada do plano muda até você clicar em **Sortear de novo** (menos o que o modo
de antes sorteou depois do fim das semanas do novo, como os dias da escala de 30 dias, que sai já na próxima montagem).

O **Sortear de novo** refaz o que o modo sorteou e deixa como estão os dias escolhidos à mão e os dias livres (os do
Rodízio manual, por exemplo); a mensagem diz quantos ficaram (*"Ficaram como estavam: 7 dias livres..."*). Com a caixa
**Sobrescrever tudo** marcada, sai tudo o que o plano tem do começo do sorteio em diante (de amanhã, de hoje ou do primeiro
dia da próxima semana), à mão, livre ou sorteado, e o modo monta tudo de novo; a confirmação avisa antes, e a mensagem diz
quantos dias à mão e livres foram sobrescritos.

O Sortear de novo vai até o fim das semanas do modo, ou até o fim da **próxima semana**, se você a montou. Voltando de outro
modo, o que ele sorteou depois disso (os 30 dias da escala, por exemplo) sai e não volta. O **Apagar tudo** tira também a próxima
semana montada. Depois do fim, só ficam os dias seguidos do relógio que começou até ele (o smartwatch fica os dias da
bateria); se um dia no meio deles muda, o que sobrava da corrida sai.

**O que mudou.** Toda gravação que mexe no plano (o Sortear de novo, a próxima semana, o trocar por…, o Rodízio manual, os
períodos, o Sem relógio hoje e o apagar) mostra, junto com a mensagem, o que mudou em relação ao plano de antes: *"3 dias
mudaram; 11 ficaram com o mesmo relógio."* e uma tabelinha com cada dia que mudou (**Dia**, **Antes**, **Depois** e o
**Motivo** do novo). Com a tabelinha, a caixa fica até você fechar. Pela API, a resposta traz `mudancas`.

**As semanas.** Fora da escala, cada modo diz **quantas semanas à frente** o plano vem montado (1 a 8; a lista mostra as
semanas com as datas). O plano vai até o último dia da última delas: o domingo, ou o sábado com a semana começando no
domingo (com uma semana só, no último dia da semana o plano traz também o primeiro da seguinte, para o aviso da véspera), e a
semana seguinte entra quando a sua vez chega. Com **No último dia da semana, os modos por semana montam** em *A semana
seguinte inteira*, em Rodízio › Ajustes do rodízio, no último dia da semana as semanas do modo já contam da semana que vem, e ela vem
montada inteira. A semana começa no dia escolhido em Rodízio › Ajustes do rodízio (**A semana começa**: na
segunda-feira, o padrão, ou no domingo), e o ciclo, a próxima semana e o relógio para a semana inteira contam dela. Fora
da escala, em qualquer modo (mesmo com uma semana só), o **Sortear de novo** tem também **a próxima semana**: ela sai pelo modo atual, com os dias que ainda
faltam desta semana contados como uso, como se você já tivesse usado os relógios do plano (o uso conta nos dias sem uso e na nota; a carga não, porque não se sabe
se o relógio vai ser carregado). Cada dia é escolhido assim, com os anteriores do plano já no pulso, e por isso o relógio de
segunda não volta na terça só por parecer parado. Os dias escolhidos à mão ficam. Na escala inteligente não há próxima
semana: ela já planeja o próprio período.

**A lista mostra sempre todas as opções.** A que não vale agora fica desabilitada, com o motivo no próprio texto: *"inclusive
hoje — indisponível: desligado em Rodízio › Ajustes do rodízio (Trocar o relógio de hoje no próprio dia)"*, *"a próxima semana — indisponível: a
escala já planeja o próprio período"*, *"a partir de hoje — indisponível: o dia de hoje já começou no pulso"*. Ligando a Configuração, ou
mudando o modo, a opção volta a poder ser escolhida.

### O roteiro do modo

Por baixo, todo modo é um **roteiro**: cinco linhas que o motor de fórmulas calcula para cada relógio disponível, no começo
de cada dia do plano, com os dias anteriores já contados como uso. Os modos prontos geram o roteiro das telas deles (a
página mostra o roteiro gerado, só leitura); no **Personalizado** você escreve o seu, uma linha por nome (`nome = expressão`,
na mesma língua das fórmulas do cadastro; linhas que começam com `#` são comentários; os outros nomes são variáveis suas):

| Linha | O que diz | Se faltar |
|---|---|---|
| `candidato` | 1: o relógio entra na escolha desse dia; 0: não | `1` (todos) |
| `nota` | a nota do relógio nesse dia | `nota_criterios` (a nota pelos critérios) |
| `peso` | a chance no sorteio. Todos 0: a maior nota ganha. Todos iguais: todos com a mesma chance. Senão, cada peso é a chance | `0` |
| `dias` | quantos dias seguidos o escolhido fica (enquanto os dias seguintes estiverem vagos e ele continuar candidato) | `1` |
| `garantia` | 1: passa na frente de todos (entre vários, o mais tempo parado; empate: o cadastrado primeiro) | quem passou da garantia de rodízio (`max_sem_uso`) em dias sem uso |

**Como o motor decide cada dia**, nesta ordem: o roteiro diz quem é candidato; entre os candidatos, o relógio de ontem fica de
fora, se houver outro candidato (o único candidato repete, e o motivo diz por quê); o ciclo, se o modo usa, também só entre
os candidatos; quem tem `garantia` ganha direto; senão o `peso`. O escolhido fica os `dias` que o roteiro deu,
e o motivo da escolha fica gravado no plano. O mesmo motor decide o **Sortear este dia por** do seletor de cada dia e o
**Decida por mim** do rodízio manual.

Um exemplo: mecânicos na semana, o que a bateria der no fim de semana, e quem está parado há mais de 3 dias com 100 vezes a
chance dos outros:

```
util      = DIA_SEMANA() <= 5
candidato = SE(util; NO_GRUPO("Mecânico"); 1)
peso      = SE(dias_sem_uso > 3; 100; 1)
dias      = SE(NO_GRUPO("Smartwatch"); dias_seguidos; 1)
```

O botão **Testar em todos os relógios** calcula o roteiro num dia (hoje, ou um dos próximos 13) e mostra cada linha em cada
relógio e quem sairia. Além das funções das fórmulas, o roteiro tem `DIA_SEMANA()` (1 segunda a 7 domingo), `SEMANA_DO_ANO()`,
`NO_GRUPO("grupo")`, `RELOGIO("nome")`, `ESCOLHIDO_HA(n)`, `VEZES_NO_PLANO(n)`, `ESCOLHA(n; a; b; …)` e `SORTEIO()` (a tabela em
[O motor de fórmulas](#o-motor-de-fórmulas)) e a variável `nota_criterios`. Pela API: `recurso=roteiro` testa; `recurso=modos`,
`acao=salvar` com `tipo=personalizado` e `roteiro` grava.

**De onde vem o sorteio.** Todo sorteio do sistema (o modo totalmente aleatório, o sorteio pela nota ou pelo peso e a
função `SORTEIO()` do roteiro) usa números aleatórios de verdade, de fora, nesta ordem:

1. **[RANDOM.ORG](https://www.random.org/)**: aleatoriedade por ruído atmosférico (mede a variação das micro-ondas do ar e
   converte em bits);
2. fora do ar (ou com a cota do dia esgotada), o **ANU QRNG**, o gerador quântico da Universidade Nacional da Austrália (mede
   flutuações quânticas da luz). O sistema usa o endereço antigo, `qrng.anu.edu.au/API/jsonI.php`, que responde sem chave (o
   novo, `api.quantumnumbers.anu.edu.au`, exige uma chave de API);
3. sem os dois (sem internet no servidor, por exemplo), o **gerador seguro do PHP** (`random_int`, o do sistema
   operacional: o equivalente ao `secrets` do Python).

Os números chegam num lote (64 números de 16 bits por pedido), e cada sorteio usa só o que precisa, descartando o que passa do
último múltiplo inteiro da faixa: todos os resultados têm exatamente a mesma chance. Cada serviço tem 4 segundos para
responder; se os dois falham, o sistema usa o do PHP e não tenta de novo por 10 minutos (assim nenhuma página fica esperando).
O motivo de cada dia sorteado diz de onde veio o número (*"Sorteio simples, entre 4 candidatos, todos com a mesma chance
(RANDOM.ORG)."*), e a página **Sistema** mostra o último lote (quadro **Sorteios**). O que é segredo não usa estes serviços: o sal das
senhas e os nomes dos arquivos dos documentos continuam com o gerador do PHP, porque um número que viaja pela internet não serve
para segredo.

### Apagar a programação

No rodapé da página **Plano** (o lugar principal: o quadro **Apagar a programação**, no fim da página, depois do dia a dia) e
no quadro **Modo de rodízio** da página Hoje (cada um abaixo de uma linha, como o **Sortear de novo**):

- **Apagar um período**: a lista **O que fazer**, **De** e **Até**; um dos dois pode ficar vazio (só o **De** apaga dele até
  o fim do plano; só o **Até**, de amanhã até ele). Os dias do período saem do plano, de amanhã em diante (os escolhidos à
  mão, os sorteados e os livres), e a lista diz o que fica no lugar: em **Apagar e remover os registros** (a de início), o
  modo de rodízio monta esses dias de novo, só eles: os outros dias ficam como estão (na escala inteligente também); em
  **Apagar e deixar os dias livres**, eles ficam livres, sem relógio e sem sorteio, para você escolher à mão (com os **Dias
  sem relógio (folga)** desligados em Rodízio › Ajustes do rodízio, essa escolha fica desabilitada). O botão **Apagar** pede confirmação.
- **Apagar tudo**: limpa toda a programação, de amanhã em diante: os dias escolhidos à mão, os sorteados e os livres.
  Marcando **Excluindo hoje**, apaga de hoje em diante (se sair outro relógio para hoje, ele passa a ser o do pulso a partir
  de agora). Depois, o modo de rodízio monta o plano de novo, do zero: até o último dia da última das semanas do modo (as
  seguintes, quando chegarem); na escala inteligente, a escala inteira. A programação não fica vazia porque o sistema sempre
  monta os dias que faltam pelo modo ativo; para dias sem relógio, marque *livre* no Rodízio manual.

### O rodízio manual

No quadro **Modo de rodízio** da página Hoje, a última opção da lista é **Rodízio manual**: você mesmo escolhe o relógio de
cada dia de um período (as férias, uma viagem, um mês inteiro). Ponha o começo (**De**) e o fim (**Até**) e clique em **OK**:

- os dias aparecem **de 7 em 7**, com a data, o dia da semana, o que o plano tem agora nesse dia e um seletor;
- com mais de 7 dias, embaixo ficam as páginas: **‹ Anterior**, **1 2 3 …**, **Próxima ›**. O que você escolhe numa página
  fica guardado enquanto você anda pelas outras; nada muda antes de gravar;
- o seletor de cada dia tem os relógios disponíveis, **Decida por mim**, o grupo **Sortear este dia por** (*a maior nota*,
  *sorteio pela nota*, *aleatório*, *fila* ou *menos usado*: o dia é sorteado ao gravar por essa forma, sem o de ontem e o de amanhã, como o
  Decida por mim) e **Sem relógio (dia livre)**. De partida, ele mostra o relógio que o dia já tem escolhido à mão; um dia
  livre aparece como livre; e o resto (sorteado ou ainda sem relógio), como *Decida por mim*;
- **Gravar o rodízio manual** grava o período inteiro: os dias com relógio ficam escolhidos à mão, os de *Decida por mim* e os
  de *Sortear este dia por* são decididos na hora pelo sistema e também ficam gravados (o motivo de cada um aparece no
  plano), e os livres ficam sem relógio. Se hoje está no período e você escolheu outro relógio, ele passa a ser o do pulso a partir de agora;
- para apagar os dias de um período (o modo de rodízio monta esses dias de novo) ou apagar tudo, veja
  [Apagar a programação](#apagar-a-programação).

Fora do período, continua valendo o modo de rodízio de sempre, e nada fora dele muda (na escala inteligente também). Os dias
escolhidos à mão ficam mesmo quando você sorteia de novo ou o cron monta a semana seguinte; na escala inteligente, o Sortear
de novo e o replanejamento da manhã refazem a escala em volta deles.

**O critério do *Decida por mim*:**
1. a **nota dos critérios** (os que você cadastra em **Critérios**: dias sem uso, equilíbrio, preferência, carga...), calculada
   no começo de cada dia, com os dias anteriores do período (os que você escolheu e os que ele decidiu) já contados como uso;
2. a **garantia de rodízio** vem na frente: quem passou do limite de dias sem uso entra primeiro, o mais tempo parado antes;
3. o relógio de **ontem** e o de **amanhã** ficam de fora, se houver outro. Assim um relógio não se repete colado ao que você
   escolheu;
4. no empate, ganha o cadastrado primeiro.

Hoje, com *Decida por mim*, continua o relógio que já está no plano.

### A escala inteligente

É o modo mais completo. Em vez de sortear semana a semana, ele **planeja de 7 dias a 2 anos de uma vez**, simulando dia a dia:

1. calcula a nota de cada relógio com o estado simulado daquele dia;
2. escolhe o relógio pela forma do modo (a maior nota, por padrão: o roteiro da escala, `peso = 0`); o smartwatch fica no pulso
   os dias que a bateria aguenta (até 7: a fórmula `dias_seguidos`);
3. simula o uso (a sessão no pulso no horário de uso) e o efeito dele na carga e na reserva de todos;
4. confere os avisos: se o escolhido vai precisar de carga ou de corda, anota a ação no dia (*"carregar antes de usar"*) e
   simula o lançamento que a resolve;
5. passa para o dia seguinte.

**O que a escala usa no cálculo.** No modo, a escala escolhe a **forma de escolha** entre quatro: a **maior nota** (a de sempre),
o **sorteio pela nota**, o **menos usado** (o relógio com menos dias de uso no total; empate, o mais tempo parado: todos passam
pelo pulso, dos menos aos mais usados, e o uso simulado de cada dia já conta no dia seguinte) e a **fila** (o mais tempo sem
uso). E, nas formas que olham a nota (a maior nota e o sorteio pela nota), marca os **critérios que contam na nota**: uma caixa
por parâmetro dos [critérios](#a-nota-de-cada-relógio-critérios) (*Tempo sem uso*, *Equilíbrio de uso*, *Preferência*,
*Menos usado*...); com todos marcados, ou nenhum, valem todos os de cada relógio, como sempre foi, e os pesos continuam sendo os
de Critérios, refeitos só entre os marcados. A escala sem escolha segue pela maior nota com todos os critérios. A
forma e os critérios valem para qualquer modo que use a nota, não só para a escala. Pela API: `selecao` (`inteligente`,
`ponderado`, `menos_usado` ou `fifo` na escala) e `criterios[]` (os nomes dos parâmetros; lista vazia: todos) no `modos`/`salvar`;
`recurso=cadastros` traz `criterios_disponiveis`, `formas` e, em cada modo, `criterios` e `forma`.

Toda manhã o cron **replaneja a partir do estado real**. Se você usou outro relógio, esqueceu de carregar ou lançou uma
leitura diferente da prevista, o plano se corrige sozinho. Os dias escolhidos à mão e os livres ficam; os sorteados, de hoje
em diante, são sorteados de novo.

O que você muda num dia ou num período (trocar o relógio de um dia, voltar a sortear um dia, sortear de novo ou deixar livre
um período, escolher os relógios de um período, o Rodízio manual) **muda só ele**: os outros dias ficam com o relógio que têm,
e só o *o que fazer* deles é refeito (a carga simulada muda com o período novo). O **Sortear de novo** e o **Apagar tudo**
refazem a escala inteira.

A escala **vai até os dias do modo** (de 7 a 730, na página Modos de rodízio), contados de hoje (de amanhã, se o dia de hoje
já começou no pulso; com **A escala inteligente começa** em *Sempre hoje*, em Rodízio › Ajustes do rodízio, hoje é sempre o 1º dia, e a escala
de 7 dias vai até daqui a 6). Com **A escala inteligente fecha** em *No fim da semana*, o período vai em semanas inteiras,
pela **A semana começa**: a de uma semana, numa terça, vai até o domingo (com a semana começando na segunda), e no último
dia da semana monta a semana seguinte inteira; em *No fim do mês*, em meses inteiros (a de um mês vai até o último dia do
mês). Quando o período acaba, a seguinte começa no dia depois do último dia dela, com os dias do
modo inteiros (de 7 em 7, sem perder nem repetir um dia), nas duas escolhas. Mudou os dias do modo ativo, de 7 para 30 ou de 30 para 7: o fim da escala sai, e a próxima montagem (a
página Hoje, o cron) já monta com os dias novos (a escala guarda com quantos dias foi gerada: outro número no modo, ela é
refeita inteira). O **Sortear de novo** e o **Apagar tudo** sempre começam uma escala nova com os dias do modo de agora.
**Apagar um período** só com o começo apaga dele até o fim do plano e monta de novo até onde os dias do modo deixam (o modo de
30 dias vai até o 30º, contado de hoje).

### O simulador

Antes de trocar o modo, a forma de escolha ou a garantia de rodízio, dá para ver como ficaria. No menu **Rodízio ›
Simulador**, cada **cenário** é um modo dos seus com o que você quer mudar nele: a **forma de escolha**, o **ciclo**, as
**semanas à frente**, os **dias da escala**, a **garantia de rodízio** e os **relógios no sorteio** (desmarcar um tira ele
só daquele cenário). O que não vale no modo aparece desabilitado, com o motivo ao lado (no aleatório, por exemplo, não há
forma nem ciclo). A página começa com dois cenários do modo ativo; o **+ Cenário** põe outro (até 8), e **Variar um
parâmetro** faz os cenários de uma vez: cada forma de escolha, o ciclo ligado e desligado, ou um número de tanto a tanto
(a garantia de 7 a 21 dias, de 7 em 7, dá três cenários). Escolha o **período** (de amanhã em diante, até 120 dias) e
clique em **Simular**.

Nada é gravado: cada cenário roda as regras de verdade do rodízio (o mesmo **Sortear de novo**, do primeiro dia do período
em diante; os dias escolhidos à mão e os livres ficam) e tudo é desfeito no fim. Os sorteios usam uma **semente**: a mesma
para todos os cenários, para a comparação ser justa, e a mesma semente dá o mesmo sorteio (vazia, uma nova a cada vez; o
motivo do dia diz "o gerador do simulador"). O resultado mostra:

| Parte | O que tem |
|---|---|
| **Comparação** | uma coluna por cenário e uma linha por medida: relógios que vão ao pulso, relógios do sorteio sem nenhum dia, o maior tempo parado, a diferença entre o mais e o menos usado, os dias sem relógio, os dias seguidos do mesmo relógio, as trocas e os dias que mudam em relação ao plano de agora. O melhor de cada medida leva ★; as de **gosto** (os dias seguidos, as trocas, o que muda) não têm melhor |
| **Dia a dia** | os dias lado a lado, um cenário por coluna; o dia diferente do plano de agora em destaque, o escolhido à mão marcado, e o motivo de cada escolha parando o mouse |
| **Cada relógio** | os dias e a parte do período em cada cenário, e o maior tempo parado |

Gostou de um? **Aplicar este** mostra o que vai mudar (o modo que passa a ser o ativo, a forma, a garantia, os relógios que
saem ou entram no sorteio, o plano do período) e, confirmando, grava tudo e o plano **igual ao que você viu**. Se alguma
coisa mudou desde a simulação (um uso, um dia escolhido à mão), o plano não sairia igual: nada é gravado e o sistema pede
para simular de novo. O endereço da página guarda a simulação (com a semente): recarregar, ou guardar o link, volta a ela.
Pela API: `recurso=simulador` (com `cenarios`, `de`, `ate`, `semente` e `variar`) e, para gravar, `recurso=simulador`,
`acao=aplicar`.

### Gasto medido pelas leituras

Uma leitura que continua caindo pode medir gasto mesmo acima da estimativa: a diferença ajuda a corrigir o modelo. Se houve recarga sem sessão registrada, use medir=0 para não usar o intervalo na calibração.

A ação lancamento/medicao_criar, com lancamento_id da leitura já gravada, recupera uma medição ausente: exige leitura anterior em outro instante, carga sem aumento e nenhuma sessão além do pulso. Preserva as leituras, o id e a escolha usada das medições existentes; refaz seus dados derivados e sua validade. Na resposta, id identifica a medição.

O cadastro do smartwatch diz "dura 5 dias". A realidade discorda, e muda conforme a bateria envelhece. Por isso, **cada leitura
de carga que você lança é comparada com a anterior**, e o intervalo entre as duas vira uma medição: quanto caiu, quantas horas
ele passou no pulso e quantas fora do pulso (guardado, desligado), e como você marcou cada leitura (em uso ou em repouso). O
horário de uso da Configuração conta como pulso sozinho, e as suas marcações (*Pôs*, *Tirou*) mandam. Uma subida na leitura é
recarga: começa um trecho novo. E um intervalo com outra sessão no meio (o relógio foi para o carregador) também não mede: a
medição só sabe separar pulso e guardado.

**Como transformar as medições nos dois gastos (no pulso e fora do pulso) é escolha sua: há cinco motores.** Todos ficam no
sistema; nenhum apaga nada, e trocar de motor só muda a conta (as medições são as mesmas). A escolha se faz em três lugares, e
o de cima vale sobre os de baixo:

| Nível | Onde se escolhe | O que faz |
|---|---|---|
| 1. **A coleção** | **Gasto da bateria: como calcular (válido para todos os relógios)**, na Configuração (`gasto_motor`) | vale para todos os relógios da coleção. Vazio (*Individual (no relógio ou no grupo)*): decidem os dois níveis de baixo. |
| 2. **O relógio** | o campo **Como calcular o gasto da bateria** (`gasto_motor`), no cadastro do relógio | vale só para ele. Vazio: o do grupo. |
| 3. **O grupo** | o **padrão** desse mesmo campo (em **Cadastros › Campos**: o campo fica na raiz, e vale para os relógios de onde ele está para baixo) | vale para os relógios que não escolheram. Vazio: o motor 1. |

Num relógio sem leitura de carga (um mecânico, um solar), a escolha não faz nada. O quadro **Gasto da bateria** diz qual motor
fez a conta e de onde veio a escolha (*Calculado por: Pela marcação: duas taxas separadas — a escolha da coleção, na
Configuração*).

| Motor | O que faz |
|---|---|
| 1. **Pelas horas registradas (o motor original)** (`horas`) | o padrão. Cada medição é dividida pelas marcações de pulso minuto a minuto (tantas horas no pulso, tantas fora), e os dois gastos saem juntos de todas as medições da janela, cada uma pesando o tempo que cobre. É a conta que o sistema sempre fez. |
| 2. **Pelas horas registradas, com leituras e cadastro (robusto)** (`robusto`) | as mesmas horas, mas a conta é feita nas leituras, todas com o mesmo peso, a que não bate com as outras pesa menos e o cadastro é o ponto de partida (os três cuidados abaixo). Dá a incerteza (±). |
| 3. **Pela marcação: duas taxas separadas** (`marcacao`) | o que você marca manda. O trecho entre duas leituras marcadas **em uso** mede o gasto no pulso: a queda, dividida pelo tempo inteiro do trecho (em dias de uso). O trecho entre duas marcadas **em repouso** mede o gasto fora do pulso, do mesmo jeito. Um trecho com uma leitura de cada jeito fica fora da conta (não dá para saber quanto dele foi no pulso). As duas contas **nunca se cruzam**: o gasto em uso sai só das leituras em uso, e o em repouso, só das em repouso; o pulso registrado não entra. Com a conta robusta em cada lado (a leitura que não bate pesa menos; o cadastro é o ponto de partida), também com a incerteza. |
| 4. **Só o cadastro** (`cadastro`) | o *Decaimento em uso* (ou a *Autonomia em uso real*) e o *Decaimento guardado* do cadastro valem sempre. As medições continuam sendo feitas e ficam no histórico (a tabela **Medições do gasto**), mas não entram em conta nenhuma: `MEDIDO` dá vazio. |
| 5. **Pelas fórmulas do cadastro** (`formulas`) | vale o que as fórmulas `taxa_uso` e `taxa_repouso` derem, para você montar a sua própria conta em **Cadastros › Fórmulas**. Nelas, `MEDIDO("uso")` e `MEDIDO("repouso")` são a conta do motor 3, e as funções **LEITURAS**, **QUEDA**, **DIAS_MEDIDOS**, **MEDIA_TAXA**, **MEDIANA_TAXA** e **ULTIMA_TAXA** dão as peças das medições pela marcação (quantas, a soma das quedas, a soma dos dias, a média, a mediana e a última taxa, de cada tipo, nos últimos N dias ou na janela da Configuração): `MEDIANA_TAXA("uso")`, ou `PADRAO(QUEDA("uso"; 30) / DIAS_MEDIDOS("uso"; 30); decaimento_uso)`. Nos outros motores as fórmulas também valem (é delas que sai o gasto); a diferença é que este diz: a conta é a sua. |

**Quais medições entram** é outra escolha da Configuração, **Gasto medido: contar por**: **dias** (as medições dos últimos
tantos dias, 90 por padrão) ou **leituras** (as últimas tantas medições de cada tipo, em uso e em repouso, 20 por padrão).
Sem nenhuma medição válida na janela, vale o cadastro; medições vencidas não voltam à conta. Contando por dias, o intervalo inteiro deve estar na janela: o sistema não inventa leituras para recortar um intervalo longo. Vale para os motores 1, 2, 3 e 5 (e para as funções das fórmulas sem o N de dias).

Entre duas recargas, a carga cai em linha reta com o tempo no pulso e o tempo guardado:

```text
leitura = carga do começo − gasto em uso × dias de uso − gasto guardado × dias guardado (+ o erro da leitura)
```

Leituras seguidas, sem recarga no meio, formam um **trecho**. Cada trecho tem a carga do começo dele (que a conta descobre), e
os dois gastos valem para todos os trechos. No motor 2, com as leituras da janela, o sistema acha **os dois gastos juntos**: os
que melhor explicam todas as leituras. Uma noite entre duas leituras (só fora do pulso) acerta o gasto guardado; os dias no
pulso, já sabendo esse, acertam o gasto em uso. Entra toda medição entre instantes diferentes, inclusive intervalos menores que uma hora, até a sem queda nenhuma (ela diz que o
gasto é pequeno). Quanto mais leituras, mais preciso. No motor 3 a mesma conta é feita duas vezes, uma só com as leituras em
uso e outra só com as em repouso.

A conta robusta (os motores 2 e 3) tem três cuidados, cada um com um motivo:

1. **A conta é feita nas leituras, e todas pesam igual.** O erro vem da leitura: o relógio mostra a carga em números inteiros,
   e o medidor dele também erra um pouco. Esse erro é o mesmo numa leitura feita 2 horas ou 2 semanas depois da anterior,
   então nenhuma leitura vale mais que outra por cobrir mais tempo. E, como a conta olha as leituras (e não as quedas), uma
   leitura errada é um ponto só, em vez de estragar as duas quedas em volta dela.
2. **A leitura que não bate com as outras pesa menos (regressão robusta).** Depois da conta, o sistema vê o quanto ela erra
   cada leitura. O erro normal sai das próprias leituras (nunca menos de meio ponto); a leitura que fica bem mais longe que o
   normal passa a pesar menos, e tanto menos quanto mais longe ela está, e a conta se refaz. Ela não é jogada fora: só pesa
   menos. Um caso comum: o **100% logo depois de carregar**, que muitos relógios seguram um tempo enquanto a carga de verdade
   já está caindo.
3. **O cadastro é o ponto de partida.** O decaimento (ou a autonomia) do cadastro entra na conta como o valor esperado, com uma
   folga de metade dele. Com poucas leituras, o gasto fica perto do cadastro; com muitas, as leituras mandam. E, quando as
   leituras não separam o uso do guardado (só leituras com o relógio guardado, por exemplo), o gasto que elas não medem fica
   o do cadastro. Para você ver o quanto o cadastro ainda puxa, o quadro **Gasto da bateria** e o **De onde vem a conta** dizem
   o que só as leituras dariam (*só as leituras dariam 15,57% (1 medição): com poucas medições, o cadastro ainda puxa a
   conta*); no motor 3, o quadro conta as medições de cada lado (*pela marcação: 1 em uso e 1 em repouso*).

O resultado desses dois motores vem com a **incerteza** (± um desvio padrão): *22,09% ± 1,48 por dia de uso* quer dizer que o
gasto em uso está, com boa chance, entre 20,6% e 23,6%. Ela diminui conforme entram leituras.

Na tabela **Medições do gasto** (em **Carga ao longo do tempo**), cada medição mostra a marcação das duas leituras (*em uso →
em uso*) e diz se entra na conta: *sim*; *em parte: pesa 31%*, com a leitura que não bate bem com as outras (*a leitura de
100% não bate bem com as outras: a conta erra 4,5 pontos nela*); ou *não* (fora da janela, tirada da conta, as duas leituras
marcadas de jeitos diferentes no motor 3, ou o motor 4). A mensagem da leitura também avisa quando a leitura nova não bate com
as outras. Cada linha tem o botão **Tirar da conta** (ou **Pôr na conta**), para quando você sabe de algo que o sistema não
sabe: a medição sai ou volta sem apagar nada (vale nos motores 1, 2, 3 e 5).

Ao informar a carga, você diz como o relógio estava na hora da leitura: no quadro **Marcar**, **Informar leitura de carga em
uso** (no pulso) ou **Informar leitura de carga em repouso** (guardado); no aviso *Informar a carga* da página Hoje, os botões
**Em uso** e **Em repouso**. **A marcação fica gravada na leitura** (a coluna `estado`; nas leituras de antes, e nas que um
script lança sem dizer, vale o que o pulso registrado dizia naquele instante). Ela é o que o motor 3 usa, e serve de
conferência para os outros. Se o sistema tinha o relógio de outro jeito nesse instante (o horário de uso pôs ele no pulso
sozinho, mas ele ficou guardado; ou faltou um *Pôs*), a tela pergunta antes de gravar: *Para mim, nesse instante (19/10 10:13)
o relógio estava no pulso. Esta leitura em repouso parece incorreta. Deseja continuar mesmo assim?* Só o instante da leitura
conta: o que o relógio fez entre a leitura anterior e esta não entra na pergunta (a leitura é uma foto daquele instante; o
trecho entre as duas é a conta da medição). **Continuar** grava como você marcou (pela API, a resposta vem com
`confirmar: true` e a pergunta, e o lançamento só grava de novo com `confirmar=1`); nada é impedido, e o pulso registrado não
muda: se ele estava errado, acerte em **Corrigir ou excluir uma marcação**. O quadro **Corrigir** também muda a marcação de
uma leitura que já está gravada.

Os dois gastos ficam no quadro **Gasto da bateria**, na ficha do relógio:

- **Calculado por**: o motor que fez a conta e de onde veio a escolha (a coleção, o relógio, o grupo, ou o padrão).
- **No pulso** e **Fora do pulso (desligado)**: o gasto que vale na conta, em negrito, com a incerteza (± ..., nos motores 2 e
  3), e de onde ele vem (medido, com o do cadastro ao lado para comparar, ou só do cadastro, quando ainda não há medição ou
  o motor é o 4).
- Embaixo de cada um, **no cadastro**: os campos de onde sai o gasto do cadastro (o *Decaimento em uso*, a *Autonomia em uso
  real*, o *Decaimento guardado*), com o valor e, quando não é o informado, a etiqueta *padrão*.
- **Nos 90 dias antes desses**: os dois gastos medidos na janela anterior. É a comparação que mostra a bateria envelhecendo:
  se o gasto no pulso passou de 4,9% para 5,7%, ela já não segura a carga como antes.

O mesmo aparece de novo, junto do que é parecido, no quadro **Dados do relógio**: na tabela **Cadastro**, embaixo do decaimento
(e da autonomia) informado, o **calculado pelas leituras** e o que vale **na conta**; na tabela **Calculado agora**, embaixo das
fórmulas do gasto (*taxa_uso*, *taxa_repouso*), o medido e o do cadastro. E cada medição, uma por uma, fica em **Carga ao
longo do tempo › Medições do gasto**.

As medições mais velhas que a janela saem da conta sozinhas. Por isso o ajuste ao envelhecimento é automático: não é preciso
mexer no cadastro. O "Decaimento em uso" e o "Decaimento guardado" do cadastro só valem enquanto não há medição (ou sempre, no
motor 4).

---

### A previsão de descarga

A v51 reconstrói as medições após novas leituras, correções, exclusões e alterações de sessões, preservando as leituras, os ids das medições existentes e a escolha `usada=0`. Um intervalo que deixa de ser elegível fica com `valida=false`, fora da calibração; corrigir novamente pode revalidá-lo sem reativar uma exclusão manual. Leituras frequentes também aprendem, sem criar intervalos sobrepostos. A janela por dias exige o intervalo inteiro dentro dela; vazia, vale o cadastro. A opção `medicao_meia_vida_dias` (0 a 3650, padrão 0) reduz o peso dos dados pela idade: após N dias, metade do peso; 0 desliga. Vale nos motores horas, robusto, marcação e no MEDIDO das fórmulas; não muda a carga informada nem cria uma perda extra por envelhecimento. A projeção mantém a calibração da origem. A precisão de ±2 pontos deve ser medida com leituras posteriores; a correção não certifica 80% sem validação.

O ajuste robusto só termina quando os pesos das leituras, as taxas e a escala do ruído estabilizam. O peso do cadastro e a incerteza usam a escala final do ruído.

Os avisos são ordenados pelo minuto exibido, e o que vence agora (a menos de meio minuto) conta no minuto do cálculo, para os segundos não mudarem a ordem; no empate, pelo relógio e pelo identificador do aviso. Nas agendas, eventos na mesma data e hora são ordenados pela chave do evento.

A projeção mantém o gasto medido do instante inicial: uma medição envelhecer durante a projeção não faz a bateria recuperar carga. Consultas históricas continuam usando a janela da data consultada. A busca procura a primeira passagem pelo limite ou por zero, por trechos das sessões, com precisão de até um minuto. Um futuro sem dados não é apresentado como autonomia superior a um ano.

O aviso padrão **Carregar** usa `QUANDO_ENERGIA(limite_carga; 366)`, a mesma conta da ficha, respeitando o fim das sessões. A migração v50 atualiza somente a expressão padrão conhecida da v49; avisos personalizados permanecem como estavam.

`precisa` continua limitado a 100%. Se mesmo uma carga cheia acabar antes do fim dos dias seguidos, `recarga_no_bloco` é verdadeiro e o texto avisa que é preciso recarregar durante o período. `carregar_antes` trata da carga necessária na entrada; sozinho não garante que uma carga cubra o bloco.

A confiança alta exige leitura de até dois dias, pelo menos três medições em uso e três em repouso que separem os gastos, taxas estimadas pelas medições e desvio padrão de até metade de cada taxa. Ela é baixa com leitura de mais de sete dias, dado necessário ausente ou desvio padrão maior ou igual à taxa; nos demais casos, média. `confianca_motivos` explica as limitações. Uma leitura recente, sozinha, não prova que a data futura seja precisa.

Resultados numéricos não finitos, como `10 ^ 1000`, dão vazio (`null`), assim como a divisão por zero. `PADRAO` pode fornecer um valor alternativo. Se outro resultado inválido impedir a serialização, a API responde erro JSON com HTTP 500, nunca corpo vazio com HTTP 200.

### A precisão (a marcha do relógio)

Todo relógio adianta ou atrasa um pouco por dia: é a **marcha**, em segundos por dia (+ adianta, − atrasa). O Relojoeiro mede
a marcha de cada relógio pelas **leituras do desvio da hora**: quanto ele está adiantado ou atrasado em relação à hora certa
(a do servidor, a mesma da página **Hora certa**). Duas leituras com tempo entre elas dão a marcha daquele intervalo; a
marcha do relógio é a média dos intervalos **pesada pelo tempo** (um intervalo de 10 dias pesa dez vezes o de um dia, e uma
leitura errada por 1 segundo quase não pesa). O **Acerto da hora** zera o desvio: a conta recomeça dele, de 0 s.

**Testar a precisão**, no quadro **Marcar** do relógio: a hora certa aparece andando, com os segundos. Ponha no campo a hora
que o relógio vai mostrar daqui a pouco (com os segundos) e aperte **Marcar agora** quando o ponteiro dos segundos chegar
nela; o sistema compara com a hora certa daquele instante. Diga também **onde ele ficou** desde a leitura anterior: no pulso,
pulso e guardado (como o rodízio fez), guardado de mostrador para cima ou para baixo, de coroa para cima, para baixo, para a
esquerda ou para a direita, ou no winder: a marcha de um mecânico muda com a posição, e o sistema separa a marcha de cada
uma. Também dá para digitar o desvio direto, em segundos. A mensagem diz a marcha desde a leitura anterior. O teste aparece nos relógios **tradicionais** (o tipo *Desvio da hora* vale para o grupo Tradicional): o smartwatch acerta a hora sozinho pelo celular. Para medir num smartwatch também, mude o *Vale para* do tipo em **Cadastros › Tipos de lançamento**.

A marcha varia com a posição, a corda, a temperatura e o uso: a média de vários dias diz mais que uma medição só. Num
mecânico, um dia entre as leituras já mede bem; num quartzo, que varia poucos segundos por mês, espere semanas.

O quadro **Precisão** mostra a marcha (e quanto as medições variam entre si), a última, o desvio estimado agora e a marcha
esperada (os campos *Marcha esperada: de* e *até*); o quadro largo **Desvio ao longo do tempo** traz o gráfico (cada acerto
recomeça a linha), as medições e a marcha em cada posição. Os avisos **Acertar a hora** (o desvio estimado vai passar do
limite) e **Marcha fora do esperado** (a última medição saiu da faixa, ou do histórico do próprio relógio) são fórmulas, como
os outros. Nas fórmulas: `MARCHA(dias; "posição")`, `MARCHA_DP(dias; "posição")`, `MARCHA_N(dias; "posição")`,
`MARCHA_ULTIMA()` e `DESVIO_AGORA()`. Pela API: `recurso=precisao` (de um relógio ou o resumo da coleção) e
`recurso=lancamento`, `acao=lancar`, `tipo=desvio`, com `valor` ou `marca` (e `instante_ms`) e `posicao`.

### Os calibres

O **calibre** é o movimento do relógio: o NH35 de um Seiko, o ST2130 de um Sea-Gull, o módulo 3159 de um Casio. Muita coisa é
do movimento, e não do relógio: a reserva de marcha, a marcha que o fabricante promete, se aceita corda pela coroa. Na aba
**Calibres** da página **Cadastros**, cada calibre tem o nome, o fabricante, o link do manual técnico, as recomendações
(*"dar corda pela coroa: até 40 voltas"*) e os **valores dos campos** que ele define. No cadastro do relógio, escolha o
**Calibre**: o relógio passa a usar os valores dele nos campos que ele mesmo deixou vazios.

A ordem é: **o valor do relógio, senão o do calibre, senão o padrão do campo** (o do grupo). Cinco relógios com NH35 ganham a
reserva e a marcha esperada de uma vez; um deles, com a reserva diferente no cadastro, fica com a dele. Nos **Dados do
relógio**, o valor que não é o do relógio traz ao lado uma etiqueta de onde veio (*calibre* ou *padrão*; o informado, sem
etiqueta), e em cima das tabelas aparecem o
calibre, o link do manual e as recomendações. Excluir um calibre deixa os relógios dele sem calibre (a exclusão diz quantos).
Nas fórmulas, `CALIBRE("NH35")` dá 1 se o relógio tem esse calibre. Pela API: `recurso=calibres` (a lista, com os valores e os
relógios de cada um), `recurso=calibres` com `acao=salvar` ou `excluir`, e `recurso=relogio`, `acao=salvar`, com `calibre_id`.

Os **documentos do calibre** (o manual técnico em PDF, a ficha de serviço, as fotos do movimento) ficam no próprio calibre:
na aba Calibres, **Documentos (N)** abre a página **Documentos** do calibre (ele também aparece na lista **Relógio** da
página, no grupo **Calibres**), com a categoria **Manual técnico** além das outras. Eles valem para todos os relógios com
o calibre: aparecem na linha do calibre dos **Dados do relógio** e na página Documentos de cada um (*"Do calibre NH35: …"*).
Excluir o calibre apaga os documentos dele, com os arquivos.

Quais campos o formulário do calibre mostra é uma escolha: **só os do movimento** (o padrão) ou **todos os campos do
cadastro**, na lista **Campos no formulário**, em cima do formulário, ou na **Configuração** (*Formulário do calibre*). Os
do movimento são os marcados na aba **Campos** (a caixa *do movimento*): já vêm marcados a reserva, as cargas, a marcha
esperada, o limite do desvio, a corda pela coroa, a autonomia, os decaimentos, a revisão e a vida da pilha. Um campo que o
calibre já define aparece sempre, para poder tirar. Pela API: `recurso=documentos` com `calibre=` (e `calibre_id` no
`enviar`), `recurso=config` com `calibre_campos` e `recurso=campos` com `calibre`.

### As marcas

A **marca** é quem fez o relógio: Casio, Seiko, Orient. Ela é um cadastro, como o calibre: na aba **Marcas** da página
**Cadastros**, cada marca tem o nome, o país, o site e uma observação, e mostra os relógios que apontam para ela. No cadastro
do relógio, escolha a **Marca**. O nome dela aparece na coluna **Marca** da tabela da página **Hoje** (com a ordem e o filtro
por marca), nos **Dados do relógio**, na galeria, no passaporte, nas estatísticas, nos relatórios, e nas fórmulas e nos
totais pela variável `marca`.

O nome não se repete: *Casio* e *CASIO* são a mesma marca. Duas grafias que já existem viram uma pelo **Juntar em**, no
formulário da marca que sai: os relógios dela passam para a outra. Excluir uma marca deixa os relógios dela sem marca (a
exclusão diz quantos). Até a v52, a marca era um campo de texto de cada relógio; a v52 transformou cada texto numa marca do
cadastro, juntando as grafias iguais. Pela API: `recurso=marcas` (a lista, com os relógios de cada uma), `recurso=marcas`
com `acao=salvar`, `juntar` ou `excluir`, e `recurso=relogio`, `acao=salvar`, com `marca_id` (ou `marca`, pelo nome).

### As unidades

Cada árvore tem o seu **cadastro de unidades**, na aba **Unidades** da página **Cadastros**: o **símbolo** (o que vai depois
do número: `mm`, `h`, `dias`, `R$`), o **nome** por extenso e a **conversão**. Ela já vem com as de uso comum: comprimento
(mm, cm, m, pol, pés), massa (g, kg, oz), tempo (s, min, h, dias, semanas, meses, anos), temperatura (°C, °F), pressão (bar,
atm, hPa, psi), batidas (bph, Hz) e as soltas (%, s/dia, ms, °, mAh, V, lux, R$). Os campos, os tipos de lançamento e as
fórmulas escolhem a unidade **dessa lista** (a API recusa um símbolo que não está cadastrado), e mudar o símbolo de uma
unidade muda junto em quem a usa.

A conversão é de um nível: cada unidade se converte na **base** da grandeza dela, com o **fator** (1 pol = 25,4 mm; 1 h =
3600 s) e, só na temperatura, o **zero** (°C = (°F − 32) × 5/9). Duas unidades com a mesma base convertem entre si, e a
fórmula `CONVERTER(x; "de"; "para")` faz a conta. **Mostrar também em**: o valor aparece também nessa unidade nos **Dados
do relógio** e no **Passaporte** (o milímetro já vem mostrando as polegadas: *47 mm (1,85 pol)*). Uma unidade em uso não
se exclui (a exclusão diz quem a usa); excluir uma base leva junto as que se convertem nela. Pela API: `recurso=unidades` (a
lista, com a conversão e o uso de cada uma) e `recurso=unidades` com `acao=salvar` ou `excluir`.

### As regras do valor

Cada campo diz que valor aceita, na aba **Campos** da página **Cadastros**, e a API recusa o que não segue (a tela, a API, a
importação, o calibre):

- **Valores possíveis** (um por linha): na **lista**, são as opções, obrigatórias; no **texto** e no **número**, quando o
  campo tem, o valor tem de ser um deles (a largura da pulseira: 18, 20, 22), e o cadastro mostra um menu. Escrito em
  minúsculas também vale: fica o escrito do cadastro.
- **Mínimo** e **máximo**, só no número (vazio: sem limite): o diâmetro de 20 a 60 mm. A faixa aparece embaixo da entrada,
  e a recusa diz qual é (*tem de ser de 20 a 60 mm*).
- **Vários valores**: o campo múltiplo, como as **funções** do relógio (data, GMT, cronógrafo). No cadastro, uma caixa para
  cada valor possível; nos Dados do relógio, cada um numa etiqueta; no passaporte, separados por vírgula. No banco, um por
  linha (as tabelas `campo_valor_item` e `calibre_valor_item`), e nas fórmulas ele chega com um por linha: `TEM(funcoes;
  "GMT")` diz se tem, e `ITENS(funcoes)`, quantos.

Mudar o tipo ou as regras de um campo confere os valores já gravados: o que não segue mais é listado e a mudança espera você
acertar (deixar de ser múltiplo, por exemplo, só quando cada relógio tem um valor só). Pela API: `recurso=campos` com
`opcoes`, `minimo`, `maximo` e `multiplo`; no relógio, `valores[funcoes][]` uma vez para cada valor.

### A construção e os acessórios

O cadastro novo já traz a **construção** de cada relógio (veja [A construção](#a-construção)): o material e as medidas da
caixa, o vidro, o mostrador, a luminescência, a coroa, o fundo e as funções. Uma árvore que já existia ganha esses campos
na atualização (a migração v44), no idioma da coleção, sem mexer nos que ela já tinha com o mesmo identificador.

Os **acessórios** também têm campos, cadastrados como os do relógio, na aba **Campos** da página **Cadastros**, com
**Para: os acessórios**: o **tipo de acessório** em que o campo vale (ou todos) e, se for o caso, o campo do relógio com que
ele tem de bater para o acessório **servir** no relógio. O cadastro novo traz os da pulseira: a **largura** (que bate com o
**entre alças** do relógio), o **material**, a **cor**, o **fecho** e o **engate rápido**. Na página **Acessórios**, o
formulário pede os campos do tipo escolhido, e a lista mostra os **Dados** e onde cada um **Serve**: a pulseira solta de
20 mm aparece servindo em todos os relógios de entre alças 20; no painel, o quadro **Acessórios** de cada relógio lista
também os de outros relógios (ou soltos) que **servem nele**. Os vendidos e arquivados não entram nessa conta.

### Os winders

O **winder** (a caixa que gira os automáticos) tem cadastro próprio, na página **Winders** (no menu **Coleção**): cada
winder com as **posições** dele, e cada posição com o seu **programa**, o jeito como o berço gira. Os dados do winder são
**campos**, cadastrados na aba **Campos** da página **Cadastros** com **Para: os winders**, como os dos relógios; o cadastro
novo já traz a **marca**, o **modelo**, o **link do manual** e os **limites da almofada** (a caixa até tantos mm, o pulso de
tanto a tanto cm e o peso até tantos g). A posição também pode ter campos seus (**Para: as posições dos winders**).

**Os movimentos e os programas.** Um programa é uma **sequência de movimentos** que se repete. Na página **Movimentos**
(menu **Coleção**) ficam os passos: cada um com um **código**, o nome, o **tipo** (**giro horário**, **giro anti-horário**
ou **parada**) e uma medida só: o giro diz **quantas voltas** dá ou **quanto tempo** gira, nunca os dois; a parada só tem
o tempo. Na página **Programas** (menu **Coleção**) cada programa tem o nome, o **tipo de cadastro** (**por voltas**: os
giros da sequência são em voltas; **por tempo**: em tempo), se **funciona o dia todo** ou **em blocos** (*liga 3 h e para
9 h*), a **velocidade do berço** e a **sequência**, os códigos dos movimentos na ordem (*3, 1, 4, 1*: o mesmo código pode
repetir, como a mesma parada entre os dois giros). A velocidade do berço é **contada** (cole um pedacinho de fita no berço
e conte as voltas em 1 minuto) ou sai das **voltas por dia que o manual diz** para aquele modo: uma ou outra. **Nada do que
é calculado se digita**: as voltas de cada passo (ou o tempo), o ciclo, quantas vezes por dia ele roda, o tempo girando e
as **voltas por dia** (o TPD), no total e em cada sentido, aparecem embaixo enquanto você muda, para conferir. Um programa
serve em quantas posições você quiser, em qualquer winder. O winder que só diz as voltas por dia (a chave TPD: 650, 850...)
tem o ajudante **Montar uma sequência para N voltas por dia**: as voltas, a velocidade e o sentido, e ele monta os giros e
as paradas (cria os movimentos que faltam); depois é um programa como os outros. Um movimento que está num programa, ou um
programa que está numa posição, não se exclui (tire-o de lá antes).

Do lado do relógio, o automático ganha três campos, que o calibre também pode dar: as **rotações por dia que ele pede** no
winder (padrão 650) e se ele **dá corda girando no sentido horário** e **no anti-horário** (os dois, por padrão; o
movimento que só dá corda num sentido marca só esse).

Quanto cada hora no winder carrega sai de uma fórmula, a `winder_ganho` (aba **Fórmulas** dos Cadastros), que você ajusta
como quiser. A do cadastro novo soma as voltas por dia do programa **só nos sentidos em que o relógio dá corda** e compara
com as que ele pede (no máximo 1), vezes a proporção dos campos *No winder* (as horas e a reserva que elas dão): num programa
de 650 voltas, 325 em cada sentido, o relógio que só dá corda no horário ganha metade. Sem programa na posição, ou numa
sessão que não está numa posição (as antigas, de antes dos winders, ou a de um winder excluído), valem os campos *No
winder*, como antes. Nas fórmulas, `WINDER_PROGRAMA("voltas_dia")` (e `"voltas_horario"`, `"voltas_anti_horario"`,
`"minutos_girando"`, `"velocidade"`, `"vezes_dia"`, `"ciclo_minutos"`) lê o cálculo do programa da posição,
`WINDER_POSICAO("campo")` um campo da posição e `WINDER("winder_marca")` um do winder. A `reserva_restante` usa a
`winder_ganho` em cada sessão no winder, com o programa da posição em que ela ficou: um relógio que passou a noite numa
posição de 650 voltas e a tarde numa de 1250 ganha cada trecho pelo seu. A `winder_falta` dá as horas até ele encher.

**O lugar fixo.** A posição em que você põe um relógio passa a ser **o lugar dele**. Tirado (para o pulso, guardado...), o
berço continua com a **foto dele, apagada e com o aro vermelho**, e a linha diz onde ele está (*"lugar do Seiko 5 · fora:
no pulso"*), com os botões **Pôr de volta** e **Liberar o lugar**. Pôr no winder **de qualquer lugar** (o painel do relógio,
o atalho do celular, o aviso do Hoje, a API) o devolve ao lugar dele, se a posição está ligada e livre; com outro relógio
nela, ou desligada, o sistema diz por quê e o pôr fica pela página Winders. Outro relógio posto na posição fica com o
lugar. **Os limites da almofada**: o relógio cuja caixa ou peso (os do cadastro dele) passa do que o winder aguenta ganha um
aviso na posição; é só um aviso, e o **Já sei, deixa assim** o dispensa para aquele relógio naquele winder. **Os
documentos do winder** (o manual, a nota, as fotos) ficam como os do relógio: o **Documentos (N)** do cartão abre a página
Documentos no winder.

Na página, um cartão por winder. No alto, o **desenho** do winder: a caixa com um berço redondo por posição, e em cada berço
ocupado a **foto** do relógio (ou a inicial do nome), com um anel verde em volta que é a **carga** e, enquanto a
posição está ligada, um tracinho claro rodando por cima dele (quem pede menos movimento no aparelho vê parado); o berço do
lugar de quem está fora mostra a foto dele apagada, com o aro vermelho; o livre é tracejado, o desligado fica apagado, e o
clique na foto abre a ficha. Embaixo, os **dados** do winder (rótulo e valor, com a etiqueta *padrão* onde vale o padrão do
campo, e o link do manual) e a **tabela das posições**, em que cada linha se edita ali mesmo: o **Programa** (um menu com
**— sem programa —** e os programas, com a conta dele embaixo), os campos da posição, se houver, a coluna **Relógio** (um
menu com **— nenhum —** e os relógios que vão para um winder), a **carga**, **quanto cada hora dá** e quando ele **enche**
("cheio às 19:20"), e o **Salvar** da linha. No Relógio, **— nenhum —** tira quem está na posição (o lugar continua dele);
escolher outro **põe** ou **troca**: quem estava sai, e o escolhido, se estava noutra posição (ou no winder sem posição, como
os que foram para o winder antes de ele ser cadastrado), sai de lá e entra nesta. O **Editar** de cada posição abre o nome, a
ordem e o **ligada**; embaixo, os formulários do winder (o nome, os campos e, ao criar, quantas posições ele já ganha) e da
posição. A posição desligada não recebe relógio, e com um relógio dentro só desliga junto com o **— nenhum —**.

**O winder é obrigatório.** Sem nenhum winder cadastrado, não há pôr nem tirar do winder em lugar nenhum: no painel do relógio, o **Pôr no winder** do quadro **Marcar** só diz isso e leva à página **Winders**; o aviso que se resolve no winder vem sem botão; o atalho do celular e a API recusam. Com winder cadastrado, o relógio vai para o winder pela página **Winders**, escolhido no **Relógio** de uma posição, ou, se ele tem o lugar dele livre, de qualquer lugar: no painel, o botão **Volta para o lugar dele: Versa, Pos. 2**; no **Hoje é dia de**, o botão do aviso; sem lugar (ou com ele ocupado), o **Pôr no winder ›** leva à página. **Tirar** vale em todo lugar: na página (**— nenhum —**), no **Tirar do winder** do painel, no botão do aviso, no atalho e na API. O **período que já passou** no winder (o *Um período que já passou* do Marcar) pede a **posição** onde ele esteve (sem ela, fica o lugar dele). A sessão que ficou aberta numa coleção sem winder (um winder excluído com o relógio dentro) ainda se tira. O estado diz onde ele está: *"No winder · Escritório, Pos. 2"*. O tipo de lançamento do winder é o marcado como **winder** na aba **Tipos de lançamento** (o *No winder* do cadastro novo). Excluir uma posição ou um winder não apaga as sessões: elas ficam sem a posição, e a conta delas volta aos campos do relógio. Pela API: `recurso=winders` (os winders, as posições com o programa, o relógio, o lugar e os avisos de limite, e os relógios e os programas para escolher), `recurso=programas` (os programas com a conta, os movimentos; com `previa=1`, a conta de um programa sem gravar), as escritas `winders` (`salvar`, `limite_ok`, `excluir`), `winder_posicoes` (`salvar`, com `programa_id` e `relogio_id`, que põe, troca ou tira, com 0; `liberar`; `excluir`), `movimentos` (`salvar`, `excluir`) e `programas` (`salvar`, `montar`, `excluir`); no `lancamento`, o `iniciar` e o `alternar` do tipo do winder devolvem ao lugar livre (sem lugar, recusam), o `periodo` dele pede `posicao_id`, e o `encerrar` tira.
Uma árvore que já existia ganha tudo isso na atualização (a migração v47): o programa antigo de cada posição (as rotações por
dia, os sentidos e o ciclo, que eram campos da posição) vira um programa, com as voltas por dia do manual iguais às de antes
(a carga continua a mesma; conte a velocidade do berço e ponha no programa), quem está no winder ganha o lugar, e os campos
antigos saem.

### As divisórias da ficha

Os campos do relógio ficam agrupados em **divisórias**, as seções da ficha: na aba **Divisórias** da página **Cadastros**
você cria as suas, dá o nome e põe na ordem (↑ e ↓), e na aba **Campos** escolhe a divisória de cada campo. O cadastro novo
já vem com sete, e cada campo pronto já está na sua: **Identificação**, **Compra**, **Construção**, **Energia**,
**Manutenção e precisão**, **Rodízio** e **Desejo**.

A ordem vale em todo lugar: no **Editar cadastro** cada divisória é um grupo com o título dela (a que não tem nenhum campo à
vista, como a Desejo num relógio da coleção, some); nos **Dados do relógio** uma linha de título separa cada uma; o
**Passaporte** tem um cartão por divisória, e o relatório Passaporte, uma seção. Os campos sem divisória (como a
Observação) vêm no fim, soltos (nos Dados do relógio, em **Outros**). Excluir uma divisória não apaga os campos: eles ficam
sem divisória, no fim. Pela API: `recurso=cadastros` traz as `secoes` (com quantos campos cada uma tem), e
`recurso=secoes` grava (`salvar`, `ordem`, `excluir`); o campo leva o `secao_id`.

### As listas que são cadastro

O que pode ser cadastro é cadastro: toda lista de escolha do sistema é sua, com itens que você cria, renomeia, reordena e
tira. Cada item tem o **identificador** (fixo: é o que fica gravado e o que a API e as fórmulas citam), o **nome**, a
**ordem** e, conforme a lista, **o que ele faz** (o comportamento: a única coisa que o código conhece), um **texto** e uma
**cor**. O item em uso não sai, e o que ele faz não muda (crie outro); a lista nunca fica sem o que o sistema precisa.

| Lista | Onde | O que o item faz ou guarda |
|---|---|---|
| Situações do relógio na coleção | Cadastros › Listas | *Na coleção* (entra no rodízio), *Emprestado* (da coleção, fora do rodízio), *Desejado* (a lista de desejos) ou *Fora da coleção* (Vendido, Arquivado, Presenteado, Perdido ou roubado...) |
| Tipos de acessório | Cadastros › Listas | pulseira, caixa, estojo, ferramenta, carregador, peça... |
| Jeitos de carregar (o teste da reserva) | Cadastros › Listas | o texto é a unidade da medida (voltas, h) |
| Observações da reserva | Cadastros › Listas | parou, indicador de carga baixa, outra observação... |
| Situações da manutenção | Manutenção › Listas | *Em andamento*, *Encerra* (volta e vira serviço) ou *Cancela*; o texto é o aviso da situação; a cor, a da etiqueta |
| Tipos de serviço | Manutenção › Listas | o texto é o tipo de lançamento que o serviço marca também (revisao, pilha) |
| Resultados do teste de estanqueidade | Manutenção › Listas | *Aprovado* (comprova a vedação) ou *Reprovado* |
| Tipos de oficina | Manutenção › Listas | uma oficina comum ou *você mesmo, em casa* |
| Tipos de contato | Manutenção › Listas | *Telefone* (liga), *WhatsApp* (abre a conversa), *E-mail* (escreve), *Endereço na internet* (abre) ou *Texto* |

Cada coleção nova já vem com as listas completas (no idioma dela). Pela API: `recurso=listas` (com `pagina=cadastros` ou
`manutencao`) e `recurso=listas` com `acao=salvar` ou `excluir`.

### A manutenção

O menu **Coleção › Manutenção** é o lugar da manutenção, com quatro abas: **Em manutenção**, **Manutenções**, **Oficinas** e
**Listas**. Sem manutenção cadastrada, o relógio não vai a lugar nenhum: é **Cadastrar uma manutenção** que o manda (também
pelo quadro **Manutenção** do painel). Escolha o relógio, a **oficina**, a **situação**, o **tipo de serviço** e, se quiser, o
problema, a ordem de serviço, o envio, a previsão de volta, o orçamento, o que foi junto (a caixa, a pulseira) e os documentos
do envio.

Ao gravar, o relógio fica **em manutenção**: inativo até voltar (com a etiqueta *em manutenção* no painel
e o estado *Em manutenção* na página Hoje), as sessões abertas dele fecham (no pulso, no sol, no carregador; no winder, a
posição fica livre), os dias dele no plano de amanhã em diante saem e são sorteados de novo, e os avisos de carga, corda e
pilha param. Se ele era o **relógio de hoje**, hoje fica livre: com os Ajustes do rodízio deixando trocar o relógio de hoje no
próprio dia, você escolhe outro; sem ela, hoje fica sem relógio. Mudar o **Relógio ativo** enquanto ele está na oficina
muda o da volta.

A **situação** anda pela linha da tabela (o menu e **Mudar**), e cada mudança fica na **história**. As situações são uma
lista sua (Manutenção › Listas), e cada uma faz uma de três coisas: **em andamento** (Enviado, aguardando orçamento;
Orçamento recebido; Aprovado, em serviço; Aguardando peça; Pronto para retirar), **encerra** (Retirado; Devolvido sem
conserto) ou **cancela** (Cancelado). Na que encerra, o relógio **volta** com a disponibilidade de antes e a manutenção **vira
um serviço** (o tipo, o orçamento como mão de obra e os documentos dela): complete o que foi feito, as peças e o custo no
quadro Serviços do relógio. Na que cancela, ele volta sem serviço. Os avisos da manutenção: **Cobrar a oficina** (a previsão
passou) e o **andamento**, com o texto da situação de agora (*Aprovar o orçamento*, *Retirar na oficina*); nas fórmulas,
`MANUTENCAO("previsao")`, `MANUTENCAO("dias")`, `MANUTENCAO("orcamento")` e `MANUTENCAO()` (1 em manutenção).

As **oficinas** têm o endereço, o horário, a observação e **quantos contatos quiser**, cada um de um tipo (telefone fixo,
celular, WhatsApp, e-mail, site, Instagram...: a lista Tipos de contato); na tabela, o telefone liga, o WhatsApp abre a
conversa e o e-mail escreve. A oficina **Eu mesmo (em casa)** é a sua: a pilha trocada em casa, a pulseira ajustada. Os
relatórios: **Em manutenção, por oficina** (com os contatos), **Manutenções no período** e **Gasto por oficina**. Pela API:
`recurso=manutencao` (as abertas, as manutenções com os filtros `relogio`, `oficina`, `de`, `ate`, as oficinas e o resumo),
`recurso=oficinas`, e as escritas `recurso=manutencao` (`salvar`, `situacao`, `excluir`) e `recurso=oficinas` (`salvar`,
`excluir`).

### Os serviços e diagnósticos

Cada intervenção num relógio fica no quadro **Serviços e diagnósticos** do painel (na seção *Cadastro e documentos*): a data,
o tipo (os tipos de serviço: revisão, troca de pilha, teste de estanqueidade, regulagem, polimento...), a oficina, o que
foi feito, a mão de obra, as **peças trocadas** (uma por linha, com o custo depois do ponto e vírgula: *"Coroa; 120,00"*), o
teste de **estanqueidade** (o resultado, aprovado ou reprovado, e a pressão em bar), a **marcha antes e depois** que o profissional mediu,
a garantia, a observação e os documentos do relógio que são do serviço (a nota, o orçamento, as fotos). O custo do serviço é a
mão de obra mais as peças, e o quadro soma o de todos. Todo serviço é a volta de uma manutenção: o registrado direto no
quadro ganha uma já encerrada na oficina escolhida (sem ela, a sua, **Eu mesmo (em casa)**).

A **resistência à água declarada** (o campo *Resistência à água declarada (do fabricante)* do cadastro, em metros) não é a
vedação de hoje: o quadro mostra as duas separadas, a declarada e a **estanqueidade comprovada** no último teste, com a data.
Ao lado da marcha que o profissional informou, aparece a **medida pelo sistema** nas leituras do desvio da hora (veja
[A precisão](#a-precisão-a-marcha-do-relógio)): a dos 60 dias antes do serviço e a dos 60 depois.

O tipo de serviço que marca um lançamento (a revisão e a troca de pilha, no cadastro inicial) vira também a marcação **Revisão**
ou **Troca de pilha** na data do serviço: os avisos de sempre
(a próxima revisão, a pilha) contam o serviço, sem lançar duas vezes. Nas fórmulas, `ULTIMO_SERVICO("revisao")` dá a data do
último serviço daquele tipo (`"estanqueidade"` conta também o teste feito numa revisão) e `CUSTO_SERVICOS(365)` quanto os
serviços custaram no último ano; nos totais, as variáveis `servicos` e `custo_servicos` (o total pronto **Custo dos serviços**
soma o da coleção). O **Passaporte** traz os serviços. Pela API: `recurso=servicos` (a lista, com o resumo de um relógio) e
`recurso=servicos` com `acao=salvar` ou `excluir`.

### A vistoria periódica

Um relógio pode ficar com algo errado sem ninguém ver: a bateria no fim, a pilha vazando, o vidro trincado, a pulseira
soltando, a umidade no mostrador. A vistoria é para isso: de tempos em tempos, pegar cada relógio e conferir.

Ligue em **Avisos › Ajustes dos avisos**, **Vistoria: a cada quantos dias conferir cada relógio** (0 desliga; de fábrica vem desligada). Com
um número de dias, cada relógio ativo ganha o aviso **Vistoria**, que vence esses dias depois da última vistoria dele; sem
nenhuma, da data da compra (os antigos já começam vencidos); sem data da compra, do dia em que ele foi cadastrado. O relógio
na manutenção, inativo ou fora da coleção não vence.

O aviso aparece em **Hoje é dia de**, junto com o dar corda e o carregar, com o botão **Vistoria**: um clique registra que
você conferiu, e a contagem recomeça. Para fazer várias de uma vez, abra **Coleção › Vistorias**: a lista traz os relógios
com a vistoria vencendo até o dia que você escolher (de partida, a próxima semana; os atrasados sempre; **Todos** mostra
todos), do mais atrasado ao mais distante, com a última vistoria de cada um. Os atrasados e os de hoje já vêm marcados;
desmarque o que não conferiu, ponha o dia (vazio: agora) e clique em **Registrar as vistorias**.

Um serviço na oficina **não** conta sozinho como vistoria: o relojoeiro pode ter feito o serviço sem olhar o resto (a
bateria, a pulseira). Ao registrar um serviço (o quadro **Serviços e diagnósticos**) ou ao encerrar uma manutenção (a
situação que encerra, como **Retirado**), a caixa **Contar também como vistoria do relógio** vem desmarcada: marque só se
o relógio foi mesmo conferido. Com a vistoria desligada, a caixa aparece desabilitada, com o motivo.

Tudo isso é cadastro: o aviso **Vistoria** está na página **Avisos** (a fórmula
`SE(CONFIG("vistoria_dias") > 0; PADRAO(ULTIMA_DATA("vistoria"); PADRAO(data_compra; DATA_CADASTRO())) + CONFIG("vistoria_dias"); NADA())`,
que você pode mudar, por exemplo, para só um grupo), e o lançamento **Vistoria**, em Cadastros › Tipos de lançamento.
Desligar o aviso na página Avisos também desliga a vistoria. Pela API: `recurso=vistorias` (a lista), `recurso=vistorias`,
`acao=registrar` (várias de uma vez) e o `vistoria=1` dos serviços e da manutenção.

A próxima vistoria de cada relógio tem uma coluna própria na tabela da página Hoje, **Próxima vistoria** (a data; atrasada,
em vermelho), com o filtro dela (atrasadas, até hoje, 7 dias, 30 dias, sem data). Ela não entra na **Próxima manutenção**, no
**Em** nem no **O que fazer**: a vistoria, que vence de tantos em tantos dias, não cobre a manutenção de verdade. A coluna
aparece ou não como as outras (o botão **Colunas**), e some com a vistoria desligada. A ficha mostra a próxima vistoria no
quadro **Agora**. Ao registrar, a resposta conta só as vistorias novas (`registradas`): a primeira do relógio no dia conta 1,
repetir o mesmo pedido devolve 0, e num lote contam só as que ainda não existiam.

### Declarado, medido e estimado

Cada informação técnica do relógio tem três valores, e o painel mostra os três juntos, numa tabelinha: o **declarado** (o que
o fabricante, o calibre ou o cadastro diz), o **último teste** (a última medição) e a **estimativa agora** (o que o sistema
conclui das medições). Um não vale pelo outro: as "40 h" do calibre não são a reserva do seu relógio, e os "200 m" do
fabricante não comprovam a vedação de hoje. A tabela aparece:

- na **marcha**, no quadro **Precisão**: a marcha esperada, a última medição e a média pesada pelo tempo;
- na **reserva de marcha** (o mecânico), no quadro **Reserva medida**: a do calibre ou do grupo, o último teste e a mediana
  dos testes;
- na **reserva de energia** (o solar), no quadro **Reserva de energia**: a do cadastro e a última observação, sem estimativa;
- na **resistência à água**, no quadro **Serviços e diagnósticos**: a declarada, o último teste de estanqueidade e a vedação
  que ele comprova.

Embaixo de cada tabela vem a **confiança**, por uma regra só e sem porcentagem inventada: quantas medições existem, a idade
da última e quanto elas variam (*"Confiança alta: 3 testes, o último há 12 dias, variação de ±1,1 h."*). É **alta** com o
mínimo de medições (3 na marcha, 2 na reserva, 1 na estanqueidade), a última dentro da validade (30 dias na marcha, um ano na
reserva e na estanqueidade) e a variação até a tolerância (na marcha, a metade da faixa esperada, senão 5 s/dia; na reserva,
10% da medida); **média** com a última até três vezes a validade e a variação até o dobro da tolerância; **baixa** no resto.
Quando não é alta, a frase diz por quê.

**O teste da reserva** (o mecânico): encha até o fim (a corda pela coroa até travar, ou um tempo no winder ou no pulso), abra
**Começar um teste da reserva** no quadro Reserva medida, diga quando ele ficou cheio e como (as voltas da coroa, as horas no
winder ou no pulso) e deixe o relógio parado, sem corda nem pulso. Quando ele parar, aperte **Parou** (a hora dá para
corrigir). O tempo de cheio até parado é a **reserva medida**; com vários testes vale a **mediana**, e um teste errado não
puxa a conta. O valor do calibre não muda: o botão **Usar N h no cadastro deste relógio** grava a medida no cadastro do
próprio relógio, que é o que vale nas contas da carga e da autonomia (apagar o valor do relógio volta ao do calibre). Nas
fórmulas, `RESERVA_MEDIDA()` dá a mediana (vazio sem teste) e `RESERVA_TESTES()` quantos testes terminaram:
`PADRAO(RESERVA_MEDIDA(); reserva_horas)` usa a medida e, sem ela, o cadastro.

**No solar não há calibração**: um Eco-Drive leva meses para descarregar, e a recarga depende da luz, que o sistema não mede;
um número ali seria falsa precisão. O quadro **Reserva de energia** guarda só as **observações**: parou, o indicador de carga
baixa (o ponteiro dos segundos pulando de 2 em 2) ou outra nota. As observações valem também no mecânico. O smartwatch já mede
a bateria pelas leituras de carga (o quadro **Gasto da bateria**, com o ± de cada gasto).

O **Passaporte** traz a tabela. Pela API: `recurso=ficha` (o `tecnico` e a `reserva` do relógio), `recurso=reserva` (os
testes, as observações, a medida e a tabela) e `recurso=reserva` com `acao=iniciar`, `parou`, `observar`, `salvar`, `usar` ou
`excluir`.

### O timegrapher

Quem tem um **timegrapher** (o aparelho de bancada que escuta o relógio) guarda as medições dele no quadro **Timegrapher**, na
seção Precisão e marcha do painel e da Ficha. Em cada posição o aparelho mostra a **marcha** (s/dia), a **amplitude** do
balanço (graus), o **erro de batida** (ms), as **batidas por hora** e o **ângulo de levantamento**; o que ele não mostra fica
vazio. As posições são as do aparelho: mostrador para cima ou para baixo, e a coroa para cima, para baixo, para a esquerda ou
para a direita. As medições do mesmo dia são uma **sessão**: o quadro mostra a última, uma linha por posição e a **média**, e a
**diferença de marcha entre as posições** (a maior menos a menor), que diz o quanto a posição muda a marcha.

Dois jeitos de pôr as medições:

- **Registrar uma medição:** digitar o que o aparelho mostra, posição por posição.
- **Importar o CSV do aparelho:** escolher o arquivo que o timegrapher (ou o aplicativo dele) exporta. O sistema acha o
  separador (`;`, `,` ou tabulação) e as colunas pelo cabeçalho, em português ou em inglês (`date`, `time`, `position`,
  `rate`, `amplitude`, `beat error`, `bph`, `lift angle`, `notes`...); as posições pelo nome ou pelas siglas dos aparelhos
  (`DU`, `DD`, `CU`, `CD`, `CL`, `CR`, ou a hora que fica para cima: `3U`, `9U`, `6U`, `12U`). A data em `AAAA-MM-DD` ou
  `DD/MM/AAAA`; sem data, as linhas ficam no instante escolhido. **Só conferir** mostra o que entraria, sem gravar. A linha
  que não se entende fica de fora, com o motivo, e a repetida não entra duas vezes.

O sistema não diz o que é bom ou ruim (uma amplitude de 220° é ótima num relógio e baixa noutro): isso fica para as fórmulas e
os avisos do cadastro. `TIMEGRAPHER("amplitude")` dá a média da última sessão (também `marcha`, `erro_batida`, `bph`,
`angulo`, `delta`, a diferença entre as posições, e `medicoes`), e `TIMEGRAPHER_DATA()` o dia dela: um aviso com
`SE(TIMEGRAPHER("amplitude") < 220; 1; 0)`, por exemplo. As medições do timegrapher ficam à parte da marcha medida pelo
desvio da hora (a do quadro Precisão): uma é o relógio na bancada, a outra é ele no dia a dia.

Pela API: `recurso=timegrapher` (com `relogio=<id>`: a sessão, as medições e o que a importação entende), e a escrita
`recurso=timegrapher` com `acao=salvar`, `importar` (`csv` e, se quiser, `conferir=1`) ou `excluir`. O **Passaporte** traz as
medições.

## Várias pessoas: contas, coleções e acesso

O sistema é de **várias pessoas**, cada uma com a **conta** dela, e cada conta com **as suas coleções**. Uma coleção tem os
relógios, o histórico, o plano, a Configuração, os destinos das mensagens e as agendas dela; o que se vê e o que se grava em
qualquer página é sempre da coleção escolhida no **seletor do menu** (ele aparece com mais de uma). O primeiro usuário da
instalação é o **master**: cuida do sistema inteiro.

| Conceito | O que é |
|---|---|
| **Conta** | o login, a senha, o e-mail (para recuperar a senha, receber os convites e os avisos), o idioma e o fuso horário. Cada um cuida da sua em **Minha conta** (menu **Conta › Minha conta**). |
| **Coleção** | um conjunto de relógios de um **dono**, com nome. Uma pessoa pode ter várias ("Minha coleção", "Os do meu pai"). Nasce **com o conjunto inicial** (os grupos, campos, fórmulas, avisos, critérios e modos prontos, no idioma de quem cria), **vazia** (só a raiz da árvore) ou **com uma árvore sua que já existe**. |
| **Árvore de grupos** | os grupos e o cadastro deles (campos, tipos de lançamento, fórmulas, avisos, categorias de documentos, critérios dos grupos). É do dono e pode servir a **várias coleções dele**: o que muda nela vale para todas. Em **Minha conta** dá para copiar, renomear e excluir as árvores. |
| **Membro** | quem vê uma coleção de outra pessoa (e usa: marca, lança, troca o dia). |
| **Tudo de um dono** | quem vê **todas** as coleções de alguém, também as que ele criar depois. |
| **Master** | vê todas as coleções, cuida das contas (**Usuários**), da cópia de segurança e das migrações. |

**Como alguém entra numa coleção que não é dele:**

- **Convite:** em **Aprovações**, o dono escreve o e-mail e escolhe o que ele vai ver (uma coleção, ou tudo dele). Sai um
  e-mail com um link (vale `CONVITE_DIAS` dias, 7 sem a linha): quem não tem conta cria pelo link, e quem tem entra e aceita.
  O convite de um **membro** espera o dono aprovar. Sem e-mail no servidor, o link aparece na tela, para mandar como quiser.
- **Pedido:** em **Minha conta** (ou já no cadastro), a pessoa pede acesso a uma coleção, ou a tudo de um dono, com um recado,
  pelo **código** que o dono passou: o da coleção (na tabela **Coleções** de **Minha conta**) ou o do dono (em **Seus dados**,
  para todas as coleções dele). Nenhuma tela mostra a lista de contas ou de coleções, e o pedido só mostra o código até a
  aprovação: quem tenta códigos ao acaso não descobre o login de ninguém. O dono recebe um e-mail e aprova ou recusa em
  **Aprovações**; a pessoa recebe a resposta por e-mail. As duas telas de pedido (a Criar conta e a Minha conta) trazem esse
  passo a passo no quadro **Como pedir acesso (e por que pelo código)**, e **Seus dados** explica ao dono como passar o código.
- **Pelo master:** em **Usuários**, **Dar acesso**.

Em **Aprovações**, o dono vê também **quem vê as coleções dele** e tira o acesso de alguém; em **Minha conta**, cada um pode
**sair** de uma coleção que não é dele. Convites e pedidos sem resposta saem sozinhos depois de `CONVITE_DIAS` dias.

**O cadastro aberto** (a página `cadastro.php`, sem login, com o link **Criar conta**): a pessoa escolhe o login, a senha, o
e-mail, o idioma e como começa (uma coleção com o conjunto inicial, uma vazia, ou pedir acesso à de alguém, pelo código que o
dono passou). A conta criada assim
é **de demonstração** por `DEMO_DIAS` dias (30 sem a linha): o menu mostra **Demo: N dias**, um e-mail avisa 7 dias e 1 dia antes,
e, vencida, o cron apaga a conta com tudo o que é dela. O master **torna a conta oficial** (ou prorroga) em **Usuários**. Com
`CADASTRO_ABERTO = false` no `config.php`, o cadastro fecha: só entra quem o master cria ou quem tem um convite. A página tem
também o **Esqueci a senha**: o link para escolher uma senha nova vai por e-mail e vale 2 horas. A página de acesso (a que
aparece quando o pedido de senha do navegador é cancelado) traz **Tentar de novo**, **Criar conta** e **Recuperar senha**
(`cadastro.php?esqueci=1`, o Esqueci a senha primeiro).

**Nunca duas contas com o mesmo login ou e-mail.** Dá para entrar pelo login ou pelo e-mail, então o mesmo texto não pode
levar a duas contas: o login que já existe (sem diferenciar maiúscula, sem os espaços das pontas) não é criado de novo, o
e-mail de uma conta não pode ser o de outra, e o login de uma também não pode ser o e-mail de outra. Vale em todo caminho
(o master criando ou mudando em **Usuários**, o cadastro aberto, **Minha conta**, a importação do sistema anterior), e o
banco garante também: o `UNIQUE` do login e o do e-mail (a collation não diferencia maiúscula) e a regra
`ck_usuario_aparados` (sem espaços nas pontas; migração v40). Criar a conta (`recurso=usuarios`, `acao=salvar`) nunca mexe
numa que já existe: a senha de outra conta, o master troca com `acao=senha`.

Os campos de usuário e senha de um serviço de fora (o servidor de e-mail próprio, o CalDAV) e o login de **Criar conta** em
**Usuários** ficam somente leitura até o clique: o navegador não os preenche sozinho com o login salvo de quem está usando
(num par usuário e senha ele ignora o `autocomplete="off"`, e o login dele acabaria gravado na conta de outra pessoa).

**A senha** tem a força que o master escolhe na página **Sistema**, no cartão **Senhas**: o tamanho mínimo e quantas letras
maiúsculas, minúsculas, números e símbolos ela precisa ter, no mínimo (o padrão: 8 caracteres, com 1 de cada). Vale para
toda senha nova: a conta criada, a troca em **Minha conta**, a senha nova pelo link do **Esqueci a senha**, a do master em
**Usuários**; as que já existem continuam valendo (o `senha.php`, no servidor, troca sem ela). Todo lugar que define uma senha pede também o
**Confirmar a senha** e, enquanto você digita, mostra o que a API diz dela: cada regra com ✓ ou ✗, a confirmação e a
**força** (de muito fraca a forte, pelo tamanho e por quantos tipos de caractere ela mistura). Pela API:
`recurso=cadastro`, `acao=conferir_senha` (sem login e sem gravar nada), e `senha_confirmacao` nas gravações de senha.

**O painel do master** (**Usuários**) mostra cada conta com o e-mail, o papel, o último acesso, quando vence, as coleções (com
quantos relógios) e o que mais ela vê, e as ações: **Ver como** (o sistema inteiro como aquela pessoa vê, com uma faixa no alto
e o botão de voltar), **Tornar oficial**, **Prorrogar**, **Voltar a demo**, **Bloquear**, **Alterar** (o login, o e-mail, o
idioma, o papel), **Trocar a senha**, **Transferir a coleção** (para outro dono: a árvore vai junto, ou, se ela serve a outras
coleções do dono de antes, o novo dono ganha uma cópia), **Dar acesso** e **Excluir**. Uma conta comum que fica sem nada (sem
coleção, sem acesso, sem pedido nem convite esperando) sai sozinha.

**Excluir, em qualquer lugar, avisa antes o que sai junto.** Excluir uma coleção, uma árvore, uma conta, um relógio, um campo,
um destino... mostra antes a lista do que vai junto (*"Sai junto: 4 valores de campo, 2 lançamentos, 12 dias do plano..."*,
com as coleções atingidas: uma árvore serve a várias) e só apaga depois de você confirmar. Os arquivos dos documentos saem do
disco na hora. Pela API, toda exclusão pede `confirmar=1`.

## O cadastro de cada relógio, campo por campo

Todo relógio tem **nome**, **marca**, **grupo**, **situação na coleção**, **ativo** e **foto**. O resto são **campos**, e quais campos um relógio tem depende
do **grupo** dele: tudo o que é cadastrado num grupo vale para ele e para todos os grupos abaixo. É por isso que "ser
automático" não é uma marcação à parte: é estar no grupo **Automático** (ou num subgrupo dele), e com isso herdar os campos de
pulso e de winder.

```text
(todos os relógios)       Observação, Sua nota, Compra, Garantia, Limite de carga, Referência, Link
                          (só nos desejados: Preço-alvo, Prioridade do desejo)
├── Smartwatch            Autonomia em uso real, Decaimento em uso, Decaimento guardado, No carregador: horas para encher
└── Tradicional           Última revisão, Revisão a cada
    ├── Mecânico          Reserva de marcha, Aceita corda pela coroa
    │   ├── Automático    No pulso: horas / reserva, No winder: horas / reserva, rotações por dia, sentido da corda
    │   └── Corda manual  (nada a mais: no pulso ele não se carrega)
    └── Quartzo
        ├── Pilha         Última troca de pilha, Vida da pilha
        └── Solar         Reserva de energia, Sol direto para encher, No pulso: quanto carrega
```

Campo vazio vale o **padrão** do cadastro (a coluna "vazio" nas tabelas abaixo). Na ficha, os campos aparecem agrupados
pelas divisórias (veja [As divisórias da ficha](#as-divisórias-da-ficha)), não pelos grupos da árvore. Os campos, os
grupos e os padrões são cadastro, não código: dá para mudar tudo na página **Cadastros**, e criar os seus.

### O básico do relógio

| Campo | O que é |
|---|---|
| **Nome** | como ele aparece em todo lugar: na tela, no Telegram e na agenda. |
| **Grupo** | o lugar dele na árvore. Decide os campos, as fórmulas (a "carga" de um smartwatch é a bateria; a de um mecânico, a reserva de marcha) e os avisos que ele recebe. |
| **Situação na coleção** | Um item da lista **Situações do relógio na coleção** (Cadastros › Listas): **Na coleção** (o de sempre), **Desejado** (a lista de desejos: ainda não é seu), **Emprestado** (é seu, mas está com outra pessoa) ou um que sai da coleção (**Vendido**, **Arquivado**, **Presenteado**, **Perdido ou roubado** e os que você criar). Só o que está na coleção entra no rodízio: nas outras situações o relógio fica indisponível, sai do sorteio, da escala e dos avisos, e, ao sair da coleção, as sessões abertas dele (no pulso, no sol, no carregador) fecham na hora e os dias dele no plano de amanhã em diante saem e são sorteados de novo (hoje fica, mas ele não vai mais ao pulso sozinho: troque no **trocar por…**). A ficha, os documentos e o histórico ficam. O emprestado continua seu (no valor da coleção e nos avisos, com o estado **Emprestado**). Cada situação tem a aba dela em cima da tabela da página Hoje, e a saída fica anotada (quando, para quem, por quanto). Voltando para **Na coleção**, ele volta disponível. Veja [As abas e as saídas da coleção](#as-abas-e-as-saídas-da-coleção) e [A lista de desejos](#a-lista-de-desejos). |
| **Relógio ativo** | desmarcado, o relógio fica **inativo** e sai de tudo: do rodízio, da carga, dos avisos e do **Usando hoje** (no conserto, numa pausa), mas o histórico fica. Fora da coleção, fica sempre desmarcado (e o campo some do cadastro). |
| **Entra no sorteio do rodízio** | marcada (o normal), o rodízio pode escolhê-lo sozinho. Desmarcada, ele sai só do sorteio: o plano semanal, a escala, o **Sortear este dia por**, o **Decida por mim** do Rodízio manual, a **Sugestão para agora** e o relógio fixo de um bloco dos Modos não o escolhem mais; mas ele continua na coleção, ativo, com a carga, os avisos, o **Pôs no pulso** e o **Usando hoje**, e você ainda pode escolhê-lo à mão para um dia (o **trocar por…**, o Rodízio manual). Ao desmarcar, os dias sorteados dele de amanhã em diante são sorteados de novo entre os outros; hoje e os dias escolhidos à mão ficam. O ⓘ **Ativo e sorteio** explica a diferença, e a ficha diz na **Próxima vez** que ele está fora do sorteio. Pela API: `recurso=relogio`, `acao=salvar`, `sorteio=0` (ou `1`). |
| **Guardar no banco a cópia de todos os documentos dele** | marcada, todo arquivo do relógio (o manual, a nota, as fotos, os vídeos) vai também para o banco, como cópia de segurança. Só aparece quando a Configuração da coleção não decide por todos (**Cópia dos documentos no banco (válido para todos os relógios)** vazia). Veja [Os documentos do relógio](#os-documentos-do-relógio): é o segundo dos três níveis da cópia. |
| **Foto** | só para a tela. No detalhe do relógio (o painel, ou a ficha), parando o mouse em cima da foto aparece um resumo dele (o nome, o grupo e o código; o estado e a carga; a nota e o próximo dia no rodízio; a compra) e a lembrança do duplo clique. **Duplo clique** nela, ou o botão **Abrir foto** embaixo, abre a foto numa janela flutuante, no tamanho dela (só no detalhe: nas outras fotos, como a do *Hoje é dia de* e as miniaturas da lista, o clique abre o relógio); a que é maior que a tela aparece em escala, sem deformar, no maior tamanho que cabe no monitor (e na janela do navegador), com o tamanho real e a escala embaixo. Fecha com o ×, com um clique fora ou com Esc. |
| **Acessórios** | as pulseiras, a caixa, o estojo, as ferramentas, o carregador, as peças: o quadro **Acessórios** do painel mostra os dele (o tipo, o nome e a observação), e a página **Acessórios** cadastra e muda (um acessório pode ser de um relógio ou solto, servindo a vários). Cada acessório tem os campos do tipo dele (a largura, o material, a cor e o fecho da pulseira), e o quadro mostra também os de outros relógios, ou soltos, que **servem** nele. Veja [A construção e os acessórios](#a-construção-e-os-acessórios). |
| **Documentos** | o manual, a nota fiscal (em PDF e em XML), as fotos de recordação, os vídeos e o que mais for. Veja [Os documentos do relógio](#os-documentos-do-relógio). |

### Os documentos do relógio

Cada relógio guarda **quantos arquivos você quiser**, de qualquer tipo, cada um numa **categoria**: o manual, a nota fiscal em
PDF, o XML da nota, as fotos de recordação, os vídeos, uma planilha, o que for. Cada documento tem:

| Dado | O que é |
|---|---|
| **Categoria** | onde ele fica. As que vêm prontas: **Manual** (`manual`, qualquer arquivo), **Nota fiscal** (`nota_fiscal`, PDF ou imagem), **Nota fiscal (XML)** (`nota_xml`, XML), **Fotos** (`fotos`, imagens), **Vídeos** (`videos`, vídeos) e **Diversos** (`diversos`, qualquer arquivo). Elas são cadastro: crie, renomeie ou apague em **Cadastros → Categorias de documentos**. |
| **Título** | como ele aparece. Vazio no envio: o nome do arquivo. |
| **Data** | a data do documento: a ocasião da foto, o dia do vídeo, a data da nota. Opcional. |
| **Descrição** | um texto livre: *"no casamento do primo"*, *"a primeira troca de pulseira"*. Opcional. |
| **O arquivo** | qualquer arquivo, até o limite do servidor (veja [O tamanho dos envios](#o-tamanho-dos-envios-os-documentos)). |

Na ficha, o quadro **Documentos** mostra quantos o relógio tem em cada categoria; cada categoria, e o botão **Abrir os
documentos**, abrem a página **Documentos** daquele relógio numa aba nova. Lá:

- **Enviar arquivos:** a categoria, o título, a data, a descrição e os arquivos. Dá para escolher **vários de uma vez** (um
  álbum inteiro): eles sobem um por um, com o andamento em porcentagem, e o título, a data e a descrição valem para todos (depois
  cada um se edita sozinho). A categoria só aceita os tipos dela: uma foto não entra em **Vídeos**.
- **Uma aba por categoria**, e **Todos**. Dentro dela, cada arquivo abre **pelo tipo dele**, não pela categoria:
  - **Fotos:** uma galeria de miniaturas. Uma foto abre em **tela cheia**, com a data e a descrição embaixo; troque com as
    setas da tela, as setas do teclado ou deslizando o dedo no celular. **▶ Apresentação** passa sozinha a cada 4 segundos (a
    barra de espaço liga e desliga; Esc fecha). As miniaturas são feitas pelo navegador no envio, por isso a galeria abre rápido
    mesmo com fotos grandes.
  - **Vídeos:** a lista, com uma caixa em cada um e as setas **↑** e **↓** para pôr na ordem. **▶ Assistir os marcados** toca
    os marcados um depois do outro, no player da página, com **Anterior** e **Próximo**. Dá para avançar e voltar dentro do vídeo.
  - **PDF:** **Ver aqui** abre o visualizador de PDF do navegador dentro da página; **Abrir noutra aba** e **Baixar**.
  - **XML:** se for uma **NF-e** (o XML da nota fiscal eletrônica), a página mostra o resumo: o emitente, o número, a série, a
    data, o valor, os produtos e a chave de acesso. E o botão **Baixar o XML**.
  - **Áudio:** o player. **Qualquer outro arquivo:** o botão **Baixar**.
- **O menu ⋮ de cada arquivo:** cada foto (no canto da miniatura), cada vídeo da lista, cada cartão de arquivo e o próprio
  visor das fotos têm o botão **⋮**, que abre **Abrir**, **Baixar**, **Editar** (uma janela por cima da página, com o título, a
  data, a categoria, a descrição e a cópia no banco) e **Excluir** (mostra o que sai junto e pede a confirmação).
- No alto, a escolha do relógio: **Todos** mostra os documentos da coleção inteira.

**Onde os arquivos ficam:** numa **pasta do servidor** (o `DOCUMENTOS_PASTA` do `config.php`, fora da pasta publicada), de onde
a página os entrega, **e, se você pedir, também dentro do banco**, inteiros, como cópia de segurança (a tabela
`documento_parte`, em pedaços de 4 MB: assim um vídeo grande não esbarra no limite de um comando do MySQL nem na memória do
PHP). Para o que tem a cópia, **o backup do banco basta**: restaurado o banco num servidor novo, com a pasta vazia, cada
arquivo volta sozinho para a pasta quando é aberto, ou na próxima rodada do cron. Ao recriar, o sistema confere o arquivo pelo SHA-256 guardado no envio; um arquivo que não bate
não é recriado. Um documento que perdeu o arquivo **e** a cópia no banco está perdido: a página avisa, e a rodada da noite do
cron registra quantos são.

**Quem vai para o banco: três níveis**, e o de cima vale sobre os de baixo:

| Nível | Onde se escolhe | O que faz |
|---|---|---|
| 1. **A coleção** | **Cópia dos documentos no banco (válido para todos os relógios)**, na Configuração (`documentos_copia`) | **Todos os arquivos**: **todo** arquivo, de todo relógio da coleção, vai também para o banco. **Nenhum arquivo**: **nenhum** vai (nem o que o relógio ou o arquivo pedem). *Individual (no relógio ou no arquivo)* (vazio): quem decide são os dois níveis de baixo. |
| 2. **O relógio** | a caixa **Guardar no banco a cópia de todos os documentos dele**, no cadastro do relógio (ou o botão **Guardar todos os dele no banco**, na página Documentos dele) | marcada, todo arquivo daquele relógio vai para o banco, os que já estavam e os que vierem. |
| 3. **O arquivo** | a caixa **Guardar a cópia destes arquivos também no banco**, no envio, ou **Guardar a cópia deste arquivo no banco**, em editar | só aquele arquivo vai para o banco. |

**A tela só mostra a escolha de quem decide:** com a Configuração decidindo (todos ou nenhum), não aparece nem a caixa do
relógio nem a dos arquivos (a página Documentos só diz o que a Configuração manda); com o relógio guardando todos, não aparece
a caixa dos arquivos dele (nem no envio, nem em editar), só o botão **Só os marcados**, para voltar. Cada dono escolhe para a
coleção dele: o `DOCUMENTOS_COPIA_BANCO` do `config.php`, que valia para o servidor inteiro, não vale mais (se ainda está lá, a
Configuração avisa).

Marcou num nível e o arquivo ainda não tem a cópia: no envio e em editar ela vai na hora; ao marcar o relógio, o cron copia os
arquivos dele aos poucos. Desmarcou e ninguém mais pede: em editar a cópia sai na hora, e pelo relógio o cron a tira aos poucos;
**a cópia só sai se o arquivo da pasta está lá e confere com ela** (o SHA-256), para o documento nunca ficar sem as duas. Os
documentos que já tinham a cópia antes da migração v17 ficaram marcados no próprio arquivo: nada saiu do banco.

O banco cresce o tamanho dos arquivos copiados: um vídeo de 500 MB são 500 MB a mais no banco e no backup dele. Na página, cada
arquivo diz onde está (só na pasta, na pasta e no banco, fora da pasta) e quem pediu a cópia (a Configuração, o relógio ou o
próprio arquivo).

**A limpeza, pelo cron (a cada minuto):** o arquivo que sumiu da pasta, ou ficou cortado (com um tamanho diferente do que foi enviado: uma cópia ou uma sincronização que parou no meio), volta do banco; o documento que tem a cópia pedida e
ainda não a tem no banco (o relógio acabou de ser marcado, ou uma cópia que falhou) ganha, e o que tem a cópia e ninguém mais
pede perde (se o arquivo da pasta confere), até 256 MB por minuto; a pasta de um relógio que não
existe mais (`r<número>`) é apagada inteira; e o arquivo da pasta que não é de nenhum documento é apagado (só depois de 10
minutos, porque um envio pode estar no meio). Tudo o que ele faz entra no registro (**Execuções do cron**). A cópia só é feita
do arquivo inteiro: o cortado é recusado. A cópia que foi feita de um arquivo já cortado (antes dessa regra) também está
cortada e não traz o inteiro de volta: a página Documentos mostra *cortado na pasta e também no banco* e o cron avisa uma vez
por dia; envie o arquivo de novo e exclua o antigo. O documento fora da pasta do dono dele (`r<relógio>`, `c<calibre>`,
`w<winder>`) é levado para ela: os do winder iam para a pasta de um relógio que não existe, que o cron apagava e recriava do
banco a cada minuto.

Excluir um documento apaga o arquivo e a cópia no banco; excluir o relógio (ou a coleção, a árvore, a conta) apaga os
documentos dele, e os arquivos saem da pasta na hora. Sem a pasta configurada, a página avisa o que falta e não aceita envios.

Os documentos não entram em nenhuma conta: são para consultar. Os números que o sistema usa (a reserva de marcha, a autonomia,
o tempo de sol para encher...) continuam nos campos do cadastro. O manual que o fabricante publica só como página da internet
(a Casio faz assim) vira PDF pelo próprio navegador: abra a página e use **Imprimir → Salvar como PDF**.

O sistema anterior guardava um manual por relógio numa tabela própria do banco (a migração v13). A migração v16 passa cada
um para os documentos, na categoria **Manual** (com a cópia no banco), e apaga a tabela; o arquivo volta para a pasta sozinho
no minuto seguinte, pelo cron (o mesmo que recupera um arquivo sumido).

### Todos os relógios

| Campo | Vazio | O que é e para que serve |
|---|---|---|
| **Observação** `observacao` | | Texto livre. Não entra em nenhuma conta. |
| **Sua nota para o relógio (0 a 100)** `preferencia` | 50 | O quanto você gosta dele. Entra no critério *Preferência* (peso 20 no conjunto de todos os relógios): nota maior, mais chance no sorteio. |
| **Data da compra** `data_compra` | | Entra no critério *Novidade e valor*: o relógio recém-chegado sobe no sorteio (até 15 dias: nota 100; depois de um ano: 30), para você aproveitar a novidade. |
| **Valor pago** (R$) `valor_compra` | | Também no critério *Novidade e valor* (*aproveitar o investimento*): o mais caro sobe um pouco (até R$ 300: nota 30; acima de R$ 1.500: 90). |
| **Onde comprou** `loja` | | Texto, mostrado no quadro Compra. Não entra em conta. |
| **Garantia até** `garantia_ate` | | Data. O aviso *"Garantia vencendo"* sai 30 dias antes. |
| **Referência (o modelo)** `referencia` | | Texto: o modelo, a referência do fabricante. Aparece na lista de desejos. |
| **Link (a página do relógio)** `link` | | O endereço da página do relógio (a loja, o fabricante). Na lista de desejos vira o link **abrir a página** (só os que começam com `http://` ou `https://`). |
| **Avisar quando a carga chegar a** (%) `carga_minima` | o geral | O **limite de carga** deste relógio: o ponto em que sai o aviso de carregar (smartwatch), de pôr no sol (solar) ou de dar corda/pôr no winder (mecânico). Vazio, vale o geral do tipo: no smartwatch, o da Configuração (*"Carregar quando a carga estimada chegar a"*, 20%); no solar, o do solar na Configuração (70%); no mecânico, 0% (a reserva acabando). Veja [Os avisos de carga](#os-avisos-de-carga). |

### A construção

Também para todos os relógios, na divisória **Construção** (com as regras do valor: os valores possíveis, a faixa das
medidas e as funções, que são várias de uma vez):

| Campo | O que é |
|---|---|
| **Material da caixa** `material_caixa` | uma lista: aço inoxidável, titânio, alumínio, bronze, cerâmica, resina... |
| **Diâmetro da caixa** `diametro`, **Espessura** `espessura` | em mm (de 10 a 80 e de 2 a 40); o diâmetro aparece também em polegadas |
| **Alça a alça (comprimento)** `alca_a_alca` | em mm: o comprimento de uma alça à outra, o que diz se ele cabe no pulso |
| **Entre alças (largura da pulseira)** `entre_alcas` | em mm: a largura da pulseira que serve nele. A pulseira com a mesma largura mostra que **serve** nele |
| **Peso** `peso` | em g |
| **Vidro** `vidro`, **Mostrador** `mostrador`, **Luminescência** `luminescencia`, **Coroa** `coroa`, **Fundo** `fundo` | listas (safira, mineral, acrílico...; analógico, digital, anadigi, tela; Super-LumiNova, trítio, luz de fundo...; rosqueada...; transparente...) |
| **Cor do mostrador** `cor_mostrador` | texto livre: *Azul (sunburst)* |
| **Funções** `funcoes` | várias de uma vez: data, dia da semana, cronógrafo, GMT, hora mundial, fase da lua, alarme, bússola, GPS... Nas fórmulas, `TEM(funcoes; "GMT")` |
| **Resistência à água declarada** `resistencia_agua_declarada` | em m: a do fabricante (o teste de estanqueidade fica nos serviços) |

### A lista de desejos

Um relógio que você quer comprar entra no sistema como **Desejado** (na página **Desejos**, o botão **Novo desejo**; ou, no
cadastro de qualquer relógio, a **Situação na coleção**). Ele não entra no rodízio, no plano nem nos avisos; tem a ficha, a
foto e os documentos como qualquer outro (o anúncio, a foto da vitrine), e dois campos a mais, que só aparecem nele (a marca
**só nos desejados** do campo, na página Cadastros):

| Campo | Vazio | O que é e para que serve |
|---|---|---|
| **Preço-alvo (até quanto pagar)** (R$) `preco_alvo` | | Quanto você está disposto a pagar. A página Desejos soma os preços-alvo da lista. |
| **Prioridade do desejo** `prioridade_desejo` | | Alta, Média ou Baixa (as opções do campo: dá para mudar na página Cadastros). A lista vem da mais alta para a mais baixa; sem prioridade, no fim. |

No painel de um desejado, no lugar dos quadros do dia a dia (agora, carga, nota, plano, compra, Marcar), aparece o quadro
**Desejo**: a marca, a referência, o preço-alvo, a prioridade e o link. **Comprou?** Na página Desejos, o botão **Comprei**
põe o relógio na coleção (ativo e no rodízio) e abre a ficha dele, para preencher a compra (a data, o valor, a loja):
o histórico começa dali. Os campos só dos desejados continuam guardados, mas somem do cadastro. Pela API:
`recurso=desejos` (a lista) e `recurso=relogio`, `acao=salvar`, `posse=colecao` (o Comprei).

### As abas e as saídas da coleção

Em cima da tabela dos relógios da página **Hoje** (e da **Galeria**) fica uma faixa de **abas**, uma para cada situação do
seu cadastro, na ordem dele (Cadastros › Listas, **Situações do relógio na coleção**): *Na coleção (42)*, *Emprestado (1)*,
*Desejado (5)*, *Vendido (3)*... Cada relógio aparece numa aba só, a da situação dele. Criou um motivo novo (Roubado, Sem
conserto), a aba dele aparece sozinha. A aba da situação sem relógio fica desabilitada: apagada, sem clique, com o motivo ao
passar o mouse. Prefere não ver as vazias? Na Configuração, em **Abas das situações sem relógio**, escolha *Esconder*: só
aparecem as situações que têm relógio, e a faixa some quando todos estão numa só. Quando as abas não cabem na largura, a
faixa rola de lado, com as setas **‹** e **›** nas pontas. O que cada aba mostra depende do que a situação faz:

| A situação faz | A aba mostra |
|---|---|
| **Na coleção** ou **Emprestado** (o relógio é seu) | a tabela de sempre, só com os relógios da aba; os filtros, as colunas e os totais do rodapé valem para eles |
| **Desejado** | a lista de desejos (a mesma da página **Desejos**), com o **Comprei** |
| **Fora da coleção** (Vendido, Presenteado, Arquivado e os seus) | os relógios que saíram por aquele motivo: quando saiu, para quem, o valor recebido, o valor pago, os serviços, o **resultado** (o recebido menos o pago e os serviços) e o tempo que ficou na coleção, com as somas embaixo e o botão **Voltar para a coleção** |

**Tirar um relógio da coleção**: no painel dele, o botão **Tirar da coleção…** abre o **Editar cadastro** na **Situação na
coleção**. Escolhendo uma situação de saída (Emprestado, Vendido, Presenteado...), aparece o grupo **Saída da coleção**:

| Campo | Vazio | O que é |
|---|---|---|
| **Data da saída** | não sei | Quando ele saiu ou foi emprestado (vem com hoje; não pode ser no futuro). |
| **Para quem** | | Quem comprou, ganhou ou está com ele. |
| **Valor recebido (R$)** | sem valor | Por quanto foi vendido. Sem ele, não há resultado. |
| **Observação da saída** | | O que você quiser lembrar. |

Nada se perde: a ficha, os documentos, as medições e o histórico continuam lá, e o relógio só sai do rodízio, do plano e
dos avisos. Saindo de vez (não emprestado), o lugar fixo dele no winder fica livre, e os acessórios dele continuam na
coleção, ligados a ele (se foram junto, mude em **Acessórios**).

**Voltou?** O botão **Voltar para a coleção** (na aba, ou **Voltar para a coleção…** no painel, com a **Data da volta**)
fecha a saída, que fica no **histórico** do relógio: o quadro **Saídas da coleção** da ficha lista a de agora e as de antes
(um relógio emprestado três vezes tem as três), e ali se corrige ou se exclui uma saída do histórico. Trocar o motivo no
mesmo dia só corrige a saída; noutro dia, a de antes fecha e a nova abre (o emprestado que acabou vendido).

O relatório **Saídas da coleção** (página Relatórios) traz tudo numa folha, com as somas por situação e o histórico. E o
valor recebido e as datas da saída são fontes do construtor de colunas (Cadastros › Colunas: *Saídas da coleção*), para uma
coluna ou um total seu. Pela API: `recurso=saidas` (ler e corrigir) e `recurso=relogio`, `acao=salvar`, com `posse` e os
campos `saida_data`, `saida_valor`, `saida_destino`, `saida_observacao` e `volta_data` (abrir e fechar a saída).

### Sugestão para agora

Às vezes você quer um relógio **fora da escala**: uma ocasião, um compromisso, uma vontade. Com a opção **Sugestão para
agora** ligada na Configuração (Telas), a página **Hoje** ganha um cartão, logo abaixo dos avisos de hoje e antes dos
Próximos dias:

- **Escolher por**: a forma de escolha, as mesmas do rodízio (a maior nota, o sorteio pela nota, o aleatório, a fila do mais
  tempo sem uso, o menos usado).
- **Tipo**: os tipos de relógio que você tem na coleção (Automático, Pilha, Smartwatch...), cada um com quantos estão
  disponíveis. Todos vêm marcados; desmarque os que não quer agora. O tipo sem nenhum disponível fica desabilitado.
- **Sugerir**: mostra um relógio, com a foto, onde ele está (guardado, no winder, no carregador), a carga, a última vez
  no pulso e **por que ele**.

Gostou? **Pôr no pulso** marca o relógio no pulso agora. Não gostou? **Outra sugestão** mostra o próximo, sem repetir os que
já apareceram; quando acabam, o cartão avisa e oferece **Começar de novo**. Mudar a forma ou os tipos recomeça a rodada, e o
navegador lembra a sua última escolha.

O que a sugestão respeita: só entram os relógios **ativos** que estão **na coleção**. Ficam de fora, e o cartão diz quais e por quê, o que está **fora do sorteio** (o cadastro do relógio), o que **já está no pulso** e o que está com a **carga no limite ou abaixo dele** (o limite de cada relógio
é o do cadastro: o do próprio relógio, senão o da Configuração). O **plano não muda**: o relógio do dia continua o mesmo, e
o sugerido que vai ao pulso conta como uso fora do plano. Nada é gravado até você apertar Pôr no pulso. Com **Ao pôr um
relógio no pulso, tirar os outros** ligada, o que estava no pulso sai na mesma hora.

No celular, um atalho para `index.php?sugerir=1` abre a página já com uma sugestão, pela última escolha. Pela API:
`recurso=sugestao` (com `forma`, `tipos` e `pular`).

### Smartwatch

A "carga" do smartwatch é a bateria, em %. O sistema não lê a bateria do relógio: ela é **estimada** a partir da última
**leitura de carga** que você lançou, descontando o que ele gastou desde então (no pulso e guardado) e somando o que ele carregou
no carregador (a sessão **No carregador**). Sem nenhuma leitura, a carga fica desconhecida.

| Campo | Vazio | O que é e para que serve |
|---|---|---|
| **Autonomia em uso real** (dias) `autonomia_dias` | 5 | Quantos **dias de uso** a bateria cheia aguenta no seu uso de verdade (não o do fabricante). Dá o gasto em uso: 100 ÷ autonomia. Com 1,5 dia, o gasto é 66,7% por dia de uso. Também decide quantos dias seguidos ele fica na escala inteligente (o que a bateria aguenta, de 1 a 7). |
| **Decaimento em uso** (% por dia) `decaimento_uso` | 100 ÷ autonomia | O gasto em uso, direto. Preenchido, vale no lugar da conta pela autonomia. |
| **Decaimento guardado** (% por dia) `decaimento_repouso` | 0,1 | Quanto ele perde desligado na gaveta. |
| **Como calcular o gasto da bateria** `gasto_motor` | o do grupo | Qual dos cinco motores do [gasto medido](#gasto-medido-pelas-leituras) faz a conta deste relógio (`horas`, `robusto`, `marcacao`, `cadastro` ou `formulas`). Vazio: o padrão do campo (o grupo), senão `horas`. A escolha da Configuração, quando feita, vale por cima. |
| **No carregador: horas para encher, de vazio** (h) `carga_carregador_horas` | 2 | Quantas horas no carregador levam de 0 a 100%. Cada hora na sessão *No carregador* soma 100 ÷ 2 = 50%, até 100%. Quando enche, vence o aviso **Tirar do carregador**. Ao tirar, uma leitura de carga acerta a conta (ela manda). |

Dois detalhes que mudam a conta:

- **"Dia de uso" é o horário de uso da Configuração** (das 7h às 22h: 15 horas), não 24 horas. Quem usa das 7h às 22h e tem
  66,7% por dia de uso gasta 4,4% por hora no pulso.
- **As suas leituras mandam.** Quando há medições do gasto (veja [Gasto medido pelas leituras](#gasto-medido-pelas-leituras)),
  elas valem no lugar dos dois decaimentos. A ordem é: **o medido, senão o informado, senão a conta pela autonomia**. O painel
  do relógio mostra qual está valendo e de onde veio.

Exemplo: a última leitura foi 89% às 23h58 de ontem, e desde então ele ficou guardado por 1,9 dia com 0,1% por dia. A carga
agora é 89 − 0,19 = **88,8%**. Se você puser no pulso agora, com 66,7% por dia de uso, ele chega a 20% em
(88,8 − 20) ÷ 66,7 = 1 dia de uso; guardado, em (88,8 − 20) ÷ 0,1 = 688 dias.

### Tradicional (todos os que não são smartwatch)

| Campo | Vazio | O que é e para que serve |
|---|---|---|
| **Última revisão** `data_revisao` | | Data da última revisão no relojoeiro. Um lançamento de *Revisão* mais recente vale no lugar. |
| **Revisão a cada** (meses) `intervalo_revisao_meses` | | O intervalo entre revisões (um mecânico costuma ser a cada 4 ou 5 anos: 48 ou 60). O aviso *"Revisão"* sai 30 dias antes e vai para a agenda. Vazio: nenhum aviso. |
| **Marcha esperada: de** e **até** (s/dia) `marcha_min`, `marcha_max` | | A faixa de marcha que o fabricante promete (um NH35: de −20 a +40 s/dia; um quartzo comum: ±0,5 s/dia, ±15 s/mês). Com ela, a última marcha medida fora da faixa sai em âmbar no quadro **Precisão** e dispara o aviso *"Marcha fora do esperado"*. Vazio: só a comparação com o histórico do próprio relógio. Veja [A precisão](#a-precisão-a-marcha-do-relógio). |
| **Acertar a hora a partir de** (s) `desvio_limite` | 60 | Quanto o relógio pode estar adiantado ou atrasado antes do aviso *"Acertar a hora"*. |

### Mecânico (automático e corda manual)

A "carga" do mecânico é a **reserva de marcha que sobra**, em horas (e em %, da reserva cheia).

| Campo | Vazio | O que é e para que serve |
|---|---|---|
| **Reserva de marcha** (h) `reserva_horas` | 40 | Quanto tempo o relógio **anda sozinho, com a corda cheia, até parar**: o tanque dele. Vem na especificação do calibre (*power reserve*): Orient F6922, ~40 h; Seiko 4R35, ~41 h; Tissot Powermatic 80, ~80 h. É o **100%** do relógio. Parado (guardado), a reserva perde **1 hora a cada hora**: cheio às 20h com 40 h de reserva, ele para às 12h de dois dias depois. |
| **Aceita corda pela coroa** `corda_manual` | sim | Se dá para dar corda girando a coroa. **Sim**: o relógio tem o botão **Corda** (que enche a reserva) e recebe o aviso *"Dar corda"*. **Não** (alguns Seiko 5 e Orient mais antigos): sem botão de corda, e o aviso é *"Pôr no winder"*. Não desmarque num relógio do grupo Corda manual: o aviso de winder só existe no grupo Automático, e ele ficaria sem aviso nenhum. |

### Automático

O automático tem um **rotor** que gira com o movimento do braço e dá corda sozinho. Estes campos dizem **quanto de corda o
braço (e o winder) dá**, em forma de proporção: *"tantas horas aqui me dão tantas horas de reserva"*.

| Campo | Vazio | O que é e para que serve |
|---|---|---|
| **No pulso: horas de uso** `carga_pulso_horas` | 8 | Um tempo de uso no braço... |
| **No pulso: reserva que essas horas dão** (h) `carga_pulso_reserva` | 36 | ...e quanto de reserva esse tempo dá. Com 8 h e 36 h: cada hora no pulso soma 36 ÷ 8 = **4,5 h** de reserva. |
| **No winder: horas** `carga_winder_horas` | o do pulso | O mesmo, no winder (a caixa que gira o relógio)... |
| **No winder: reserva que essas horas dão** (h) `carga_winder_reserva` | o do pulso | ...e quanto de reserva esse tempo no winder dá. Com 4 h e 40 h: 10 h de reserva por hora de winder. Vazios, vale a proporção do pulso. |
| **No winder: rotações por dia que ele pede** (TPD) `winder_tpd` | 650 | Quantas rotações por dia o movimento precisa no winder. Num programa que dá menos voltas (no sentido em que ele dá corda), ele ganha a parte delas (300 de 600: metade); mais, não passa do cheio (veja [Os winders](#os-winders)). |
| **Dá corda girando no sentido horário** `corda_horario` e **no anti-horário** `corda_anti_horario` | sim | Os sentidos em que o rotor dá corda. Só as voltas do programa nesses sentidos contam: num programa que só gira no sentido em que ele não dá corda, o winder não carrega. |

Como a conta anda, com os padrões (reserva de 40 h, 8 h de pulso dando 36 h):

| O que aconteceu | Reserva |
|---|---|
| Parado há dias | 0 h (parado) |
| Usou das 8h às 12h (4 h × 4,5) | 18 h |
| Guardou das 12h às 20h (−8 h) | 10 h |
| Usou o dia todo, das 7h às 22h (15 h × 4,5 = 67 h, mas o máximo é a reserva) | 40 h (cheio) |
| Deu corda | 40 h (cheio) |

**Por que dois números em vez de um?** Porque é assim que se percebe na prática: *"usei um dia de trabalho e ele aguentou até
o dia seguinte à tarde"*. E porque o quanto o braço dá de corda depende de você: quem mexe muito o braço dá mais corda, quem
passa o dia sentado dá menos. Vale ajustar para o seu uso.

**Como achar os seus números:**

- **Reserva de marcha:** pela especificação do calibre, ou medindo: dê corda cheia (ou deixe bem carregado), deixe parado e
  anote quanto tempo ele anda até parar.
- **Pulso:** comece com o relógio parado, use por algumas horas e anote quantas, tire e anote quanto tempo ele ainda anda. Usou
  6 h e ele andou mais 24 h depois: cadastre **6** e **24**.
- **Winder:** o mesmo, com o relógio parado: X horas no winder, tire e veja quanto tempo ele anda. Depende do programa da
  posição (as voltas por dia no sentido em que ele dá corda).

### Corda manual

Não tem campos a mais, e é isso que o diferencia do automático: **no pulso ele não se carrega**. A reserva só desce (1 h por
hora, no braço ou na gaveta) e só enche com a **corda**. O aviso *"Dar corda"* sai mesmo com ele no pulso.

### Quartzo › Pilha

A "carga" da pilha é a **vida que sobra**, em % da vida inteira.

| Campo | Vazio | O que é e para que serve |
|---|---|---|
| **Última troca de pilha** `data_pilha` | | Quando a pilha foi trocada. Um lançamento de *Troca de pilha* mais recente vale no lugar. |
| **Vida da pilha** (meses) `vida_pilha_meses` | 24 | Quanto dura uma pilha nesse relógio. A pilha vence na última troca + a vida; o aviso *"Trocar a pilha"* sai 30 dias antes e vai para a agenda. |

### Quartzo › Solar

A "carga" do solar é a **carga de luz**, em %. Enquanto você não registrar nenhuma sessão no sol, ela fica desconhecida.

| Campo | Vazio | O que é e para que serve |
|---|---|---|
| **Reserva de energia** (dias) `reserva_dias` | 180 | Quanto tempo ele anda **no escuro**, de cheio até parar (a especificação diz algo como *"6 meses de reserva"*). No escuro, perde 100 ÷ 180 ≈ 0,56% por dia. |
| **Sol direto para encher** (h) `carga_sol_horas` | 10 | Quantas horas de sol direto levam de vazio a cheio. Cada hora na sessão *No sol* soma 100 ÷ 10 = 10%. |
| **No pulso: quanto carrega, comparado ao sol direto** (%) `luz_pulso` | 25 | No pulso o solar também carrega, com a luz do dia: essa porcentagem do que ele ganharia no sol direto. Com 25% e o sol enchendo em 10 h, cada hora no pulso soma 2,5% (um dia de 14 h no pulso, 35%). 0: no pulso a carga fica parada. |

### Os avisos de carga

Os avisos de carga saem quando a carga **chega ao limite de carga** do relógio (o campo *"Avisar quando a carga chegar a"*, ou
o geral), e olham o **estado de agora**:

| Tipo | Aviso | Quando sai | Enquanto carrega |
|---|---|---|---|
| Smartwatch | **Carregar** | a bateria chegou ao limite (20%) | — |
| Automático que aceita corda | **Dar corda** | meio dia antes de a reserva chegar ao limite (0%: parar) | no pulso ou no winder: sem aviso |
| Automático sem corda pela coroa | **Pôr no winder** | meio dia antes de a reserva chegar ao limite | no pulso ou no winder: sem aviso |
| Corda manual | **Dar corda** | meio dia antes de a reserva chegar ao limite | (ele não carrega no pulso: avisa) |
| Solar | **Pôr no sol** | a luz chegou ao limite (70%) | no sol: sem aviso |
| Pilha | **Trocar a pilha** | 30 dias antes de a pilha vencer | — |

A data de cada aviso aparece no painel como **Próxima manutenção**. No smartwatch ela é calculada pelo gasto do estado de
agora: no pulso, pelo gasto em uso; guardado, pelo gasto guardado. E a escala inteligente, que simula os dias de uso, anota no
plano o que fazer antes (*"carregar antes de usar"*, *"dar corda"*) quando o relógio escolhido vai chegar ao limite no dia dele.

Todos esses avisos são cadastro (página **Avisos**, a parte *Avisos dos relógios*): a fórmula da data, a antecedência, o texto e o lançamento que
resolve. Também estão lá o *"Informar a carga"* (pede uma leitura depois de 3 dias sem nenhuma; vem ligado, e o **3** da
fórmula é o número de dias) e o *"Carga baixa"* (o smartwatch guardado chegando ao limite; vem desligado, porque o *"Carregar"*
já cobre esse caso).

Os avisos do cadastro inicial, com o identificador (o nome deles nas fórmulas, na Configuração e na API):

| Aviso | Identificador | Para quem | Resolve com |
|---|---|---|---|
| Carregar | `carregar` | Smartwatch | uma leitura de carga (no carregador, o aviso não aparece) |
| Tirar do carregador *(sai na hora)* | `carregado` | Smartwatch | o No carregador, fechando (o botão vira **Tirou do carregador**). Vence quando a bateria enche no carregador e vai pelo Telegram **no minuto em que vence**. |
| Informar a carga | `leitura` | Smartwatch | uma leitura de carga |
| Carga baixa *(vem desligado)* | `carga_baixa` | Smartwatch | uma leitura de carga |
| Dar corda | `corda` | Mecânico (com *Aceita corda pela coroa*) | a Corda |
| Pôr no winder | `winder` | Automático (sem corda pela coroa) | o No winder |
| Pôr no sol | `sol` | Solar | o No sol |
| Trocar a pilha | `pilha` | Pilha | a Troca de pilha |
| Revisão | `revisao` | Tradicional | a Revisão |
| Acertar a hora | `acertar_hora` | Tradicional | o Acerto da hora. Vence quando o desvio estimado passa de *Acertar a hora a partir de* (padrão 60 s), pela marcha medida; avisa 2 dias antes. |
| Marcha fora do esperado | `marcha_fora` | Tradicional | uma nova leitura do desvio. Vence na leitura cuja marcha saiu da *Marcha esperada* ou, com 4 medições ou mais, ficou longe do histórico do próprio relógio (mais que 3 vezes a variação, e no mínimo 5 s/dia). |
| Garantia vencendo | `garantia` | todos | (nada: só avisa) |
| Encostado | `encostado` | todos (os da coleção, ativos) | o Pôs no pulso. Vence quando o relógio passa do limite de dias sem ir ao pulso (Avisos › Ajustes dos avisos, **Aviso Encostado: dias sem ir ao pulso**, padrão 30), contados da última vez no pulso (sem nunca ter ido, da data da compra; sem as duas, não avisa). Não entra na próxima manutenção nem no **O que fazer**: a tabela tem a coluna **Encostado**, com quanto falta ou quanto passou. |
| Vistoria | `vistoria` | todos (os ativos, fora da manutenção) | a Vistoria. Só com **Vistoria: a cada quantos dias conferir cada relógio** (Avisos › Ajustes dos avisos) acima de 0 (de fábrica, 0: desligada). Vence esses dias depois da última vistoria (sem nenhuma, da data da compra; sem ela, do dia do cadastro). Veja [A vistoria periódica](#a-vistoria-periódica). |

Os avisos vão no alerta da manhã. Um aviso marcado **na hora** (na página **Avisos**, a caixa *na hora*) vai também pelo
Telegram **no minuto em que vence**, uma vez só, até ser resolvido: é assim que o **Tirar do carregador** chega quando a bateria
enche. Em **Hoje é dia de**, o botão é o do tipo que resolve: *Pôs no sol* com a sessão fechada, *Tirou do carregador* com ela
aberta, *Informar leitura de carga* com o campo do valor (e, no relógio que vai ao pulso, os botões **Em uso** e **Em
repouso**: como ele estava na hora da leitura).

Além deles, a mensagem tem dois tipos que não são cadastro: o **dia** (`dia`, o relógio de hoje, de manhã) e a **véspera**
(`vespera`, o de amanhã, à noite). Cada evento personalizado entra como `ev<id>`.

---

### Os tipos de lançamento do cadastro inicial

Um lançamento é tudo o que se marca num relógio. Cada tipo vale para um grupo e para os de baixo dele.

| Tipo | Formato | Para quem | O que é |
|---|---|---|---|
| **No pulso** (`pulso`) | sessão | todos | o tempo no pulso: o **Pôs** e o **Tirou**, ou o pulso sozinho no horário de uso. Esquecida aberta, fecha às 22h. |
| **Leitura de carga** (`carga`) | valor | Smartwatch | a carga que o relógio mostra, em %. Cada leitura mede o gasto (veja [Gasto medido pelas leituras](#gasto-medido-pelas-leituras)). |
| **Corda** (`corda`) | instantâneo | Mecânico (com *Aceita corda pela coroa*) | encheu a reserva de marcha. |
| **No winder** (`winder`) | sessão | Automático | o tempo no winder: a reserva sobe pelo programa da posição. Marcado como **winder**: o winder é obrigatório, e o Pôr é só pela página Winders, numa posição (veja [Os winders](#os-winders)). |
| **No sol** (`sol`) | sessão | Solar | o tempo no sol: a carga de luz sobe. Esquecida aberta, fecha às 18h (a Configuração muda). |
| **No carregador** (`carregador`) | sessão | Smartwatch | o tempo no carregador: o estado do relógio mostra *No carregador*, a bateria sobe pelo campo *No carregador: horas para encher*, o aviso **Carregar** some e, quando enche, vem o **Tirar do carregador**. Ao tirar, uma leitura de carga acerta a conta. |
| **Troca de pilha** (`pilha`) | instantâneo | Pilha | pilha nova: a vida da pilha recomeça. |
| **Revisão** (`revisao`) | instantâneo | Tradicional | a revisão feita: a contagem até a próxima recomeça. |
| **Desvio da hora** (`desvio`) | valor (s) | Tradicional | quanto o relógio está adiantado (+) ou atrasado (−) em relação à hora certa, com a posição em que ele ficou desde a leitura anterior. Mede a marcha (veja [A precisão](#a-precisão-a-marcha-do-relógio)). |
| **Acerto da hora** (`acerto`) | instantâneo | Tradicional | o relógio foi acertado: o desvio volta a 0 s e a conta da marcha recomeça dele. |
| **No pulso**, **Winder** e **Sol** *(marcação antiga, sem duração)* (`pulso_antigo`, `winder_antigo`, `sol_antigo`) | instantâneo | os mesmos | as marcações que vieram do sistema anterior, que guardava só o momento e não a duração. Contam como "usou", "encheu no winder" e "encheu no sol" naquele momento. Não se lançam mais pela tela. |

Um formato **sessão** tem começo e fim (pôr e tirar); **instantâneo** é um momento; **valor** é um momento com um número. Um
relógio fica num lugar só: abrir uma sessão (pulso, winder, sol, carregador) fecha a outra que estiver aberta.

### As fórmulas do cadastro inicial

As fórmulas transformam o cadastro e o histórico em números. A mesma fórmula pode ter uma versão por grupo, e vale a do grupo
mais perto do relógio. Todas se editam e se testam em **Cadastros**.

| Fórmula | O que calcula |
|---|---|
| `energia` (%) | a carga de agora, de 0 a 100. **Smartwatch:** percorre o histórico desde a última leitura: a leitura vale como está; cada hora no pulso perde o gasto em uso ÷ 15 (as horas de um dia de uso), cada hora no carregador ganha 100 ÷ *horas para encher*, e o resto do tempo perde o gasto fora ÷ 24; sempre entre 0 e 100. **Mecânico:** a reserva que sobra ÷ a reserva de marcha. **Solar:** a carga de luz (perde no escuro pela reserva de energia, ganha no sol pelo tempo de sol para encher, e no pulso uma parte disso (*No pulso: quanto carrega*); sem nenhum sol marcado, desconhecida). **Pilha:** quanto falta da vida da pilha. |
| `reserva_restante` (h) | **Mecânico:** a reserva de marcha que sobra. Perde 1 hora por hora; no pulso o automático ganha pelos campos *No pulso*; no winder, pela `winder_ganho` de cada sessão; a corda (e as marcações antigas) enchem. |
| `winder_ganho` | **Automático:** quanto de reserva cada hora no winder dá. Numa posição com programa: a proporção dos campos *No winder* vezes as voltas por dia do programa nos sentidos em que ele dá corda ÷ as que ele pede (no máximo 1; 0 se o programa não gira em nenhum desses sentidos); sem programa ou fora de uma posição, a proporção dos campos *No winder*. |
| `winder_falta` (h) | **Automático:** as horas que faltam no winder para encher (a reserva que falta ÷ a `winder_ganho`); vazia se ali ele não ganha nada. |
| `taxa_uso`, `taxa_repouso` (% por dia) | **Smartwatch:** o gasto no pulso e o gasto fora que valem: o medido pelas leituras, senão o do cadastro. |
| `dias_de_carga` (dias) | **Smartwatch:** quantos dias de uso a carga de agora aguenta. |
| `dias_seguidos` (dias) | **Smartwatch:** quantos dias seguidos ele fica na escala inteligente: o que a bateria cheia dá, de 1 a 7. |
| `limite_carga` (%) | o limite de carga do relógio: o campo dele, senão o geral da Configuração (no solar, o do solar; no mecânico, 0, a reserva acabando). |
| `autonomia_prevista` (s) | quanto dura cheio, pelo cadastro: a autonomia do smartwatch, a reserva de marcha, a reserva de energia do solar, a vida da pilha. |
| `autonomia_atual` (s) | quanto dura cheio, pela conta: no smartwatch, com o gasto medido; nos outros, igual à prevista. |
| `autonomia_restante` (s) | quanto ainda dura no regime em que cada um se esgota: o smartwatch usando, o mecânico parado, o solar no escuro, a pilha até o fim da vida. |
| `dias_sem_uso` (dias) | dias desde a última vez no pulso; nunca usado, desde a compra; sem data de compra, 9999. |
| `uso_30d` (dias) | quantos dias com uso nos últimos 30. |
| `uso_vs_media` (%) | o uso nos últimos 30 dias comparado com a média da coleção (100: na média). |
| `dias_desde_compra` (dias) | dias desde a compra. |
| `dias_de_uso` (dias) | em quantos dias o relógio foi ao pulso (também as marcações antigas). |
| `custo_por_uso` (R$) | o valor pago dividido pelos dias de uso: quanto cada uso já custou (sai no quadro **Compra** da ficha). Sem o valor pago, ou sem nenhum dia de uso, vazio. |
| `dias_ate_revisao` (dias) | **Tradicional:** dias até a próxima revisão (0: vencida), pela última revisão e pelo intervalo do cadastro. |
| `marcha` (s/dia) | **Tradicional:** a marcha medida, `MARCHA(0; "")`: quanto o relógio adianta (+) ou atrasa (−) por dia, na média das medições pesada pelo tempo. |
| `desvio_agora` (s) | **Tradicional:** o desvio estimado agora, `DESVIO_AGORA()`: a última leitura (0 depois de um acerto) mais a marcha vezes o tempo desde ela. |

As autonomias saem em segundos para a API (`recurso=autonomia`) e por extenso na ficha (o quadro **Autonomia**).

## A Configuração, opção por opção

As opções **da coleção** (cada coleção tem as suas) ficam em três páginas, cada uma com o seu assunto: a **Configuração** (a rotina do dia, os limites e as contas, as telas), **Rodízio › Ajustes do rodízio** (o rodízio, a semana e a escala, o sorteio) e **Avisos › Ajustes dos avisos** (o Encostado e a vistoria). O que é do sistema inteiro fica na página **Sistema** (só o master). Entre parênteses, o nome de cada opção na API (`recurso=config`, na chave `config`), para quem automatiza; o padrão de uma coleção nova vem no fim de cada linha.

**As opções em três níveis.** Cada opção da coleção que não é do sistema inteiro (os horários, os limites, o gasto da bateria, o rodízio, a semana e a escala, os avisos, a foto do relógio nas mensagens, as telas: 45 ao todo) segue a hierarquia **sistema → usuário → coleção**: o **master** escolhe o padrão do sistema (na aba **Sistema** de cada página), cada **dono** escolhe o padrão das coleções dele (na aba **Minhas coleções**) e cada **coleção** pode escolher a dela. O mais específico prevalece; o de cima é só um padrão, nunca um bloqueio. Um campo vazio **herda** (o rótulo diz de onde vem o valor de agora: do usuário, do sistema ou o padrão de fábrica); nas listas, a primeira escolha é **Herdar (…)**; nos campos de hora e de número, o botão **Herdar** esvazia o campo. Vale também para os membros e para o cron, que seguem o dono da coleção. Coleção nova já nasce herdando tudo; as que já existiam seguem com o valor que tinham, e a migração v58 passa para o vazio os que estavam iguais ao padrão de fábrica (a v67 traz o rodízio ligado e o relógio de ontem para a mesma hierarquia). Mudar um padrão refaz o que depende dele em cada coleção que herda (o "fecha às" do pulso e do sol, o fim da escala inteligente, a hora em que o rodízio voltou); um horário de uso que deixaria alguma coleção com o fim antes do início é recusado e nada muda. Pela API: `config/salvar` com a chave da opção (a coleção), `dono[<chave>]` (o dono; ou `conta/alterar` com `opcoes[<chave>]`) e `padroes[<chave>]` (o sistema, só o master); `recurso=opcoes&grupo=<grupo>` traz as opções de um assunto (`rotina`, `limites`, `telas`, `rodizio` ou `avisos`) com a escolha de cada nível, o que herda e de onde, e `recurso=config` traz as da Configuração. Os três níveis podem ir no mesmo `config/salvar`, e tudo vai numa transação só: antes de gravar, o sistema calcula o que passaria a valer em cada coleção atingida (todas, no padrão do sistema; as do dono, no padrão dele), e se uma delas ficasse inválida o pedido inteiro é recusado, sem mudar nada (nem a hora em que o rodízio voltou). Um campo que o pedido não aceita é recusado com o pedido inteiro, e o erro diz o formato certo: `opcoes[<chave>]` é só do `conta/alterar`; `dono[<chave>]`, `padroes[<chave>]` e `parametros[<chave>]` são só do `config/salvar`. Os formatos de antes continuam valendo: `rodizio_ativo` e `recupera_ontem` soltos no `conta/alterar` (como `opcoes[...]`) e `parametros[rodizio_ativo]` e `parametros[recupera_ontem]` no `config/salvar` do master (como `padroes[...]`). As opções são de seis tipos: `hora` (HH:MM), `sim_nao` (`1` ligado, `0` desligado), `inteiro`, `decimal`, `enum` (um dos valores) e `lista` (vários dos valores, separados por vírgula, na ordem em que valem; a `colunas_hoje` é uma lista); na leitura, cada opção traz também o texto do que vale (`efetivo_texto`: o `0` do sim/não é **Desligado**) e, no sim/não, o booleano `ligado`. O `recurso=config` traz, como antes da v67, a lista inteira das opções em cada nível (`opcoes`, `dono.opcoes` e `sistema.padroes`, com as permissões de sempre), também as do rodízio e dos avisos, e os `grupos` de todas elas, com o nome traduzido: quem percorre os grupos e mostra as opções de cada um (como o cliente da v66) vê todas, cada uma uma vez. O `grupos_pagina` diz os grupos que a página mostra (na Configuração, rotina, limites e telas): as do rodízio e dos avisos continuam nas páginas delas. O `recupera_ontem.origem` do `recurso=config` é `colecao`, `usuario` ou `sistema` (sem escolha em nenhum nível, `sistema`).

**Um nível por vez.** Cada uma das três páginas mostra um nível por vez, pelas abas do alto: **Esta coleção** (o que vale nesta coleção), **Minhas coleções** (só o dono da coleção aberta: o padrão dele para as coleções de que é dono) e **Sistema** (só o master: o padrão do sistema). Assim cada opção aparece uma vez só na tela, e não a da coleção, a do dono e a do sistema uma embaixo da outra. Trocar de aba não perde o que você digitou, e o botão de salvar grava todos os níveis de uma vez. Quem não é dono nem master vê só a coleção, sem abas. No menu, **Configuração › Minhas coleções** abre direto a aba do dono. Em **Minha conta** fica só o que é da pessoa (o e-mail, o Telegram, o idioma, o fuso, a senha, o resumo dos servidores de e-mail), com o caminho para a aba **Minhas coleções** de cada página.

Ficam de fora, de propósito: o que é do sistema inteiro por natureza (a força da senha, o endereço do sistema, as rodadas do cron e os parâmetros de operação, na página **Sistema**), o idioma e o fuso (seguem a pessoa que olha: a escolha dela, depois a da coleção, depois a do sistema) e o que só pode ficar no `config.php` (o banco, as chaves, as pastas e o e-mail).

Os cartões se distribuem pelos espaços livres, conforme a largura da tela e a altura do conteúdo; no celular, fica uma coluna só. A distribuição acompanha mudanças de fonte, largura e conteúdo sem alterar a ordem dos campos nem perder o foco.

### A página Configuração

Na página **Configuração** (no menu **Configuração**), a rotina do dia, os limites e as contas e as telas:

| Opção | O que faz |
|---|---|
| **Horário de uso, início e fim** (`uso_inicio`, `uso_fim`) | o período do dia em que um relógio está no pulso. Vale para o plano, as previsões e o "dia de uso" do gasto medido (das 7h às 22h, 15 horas). Padrão: 07:00 e 22:00. |
| **Pôr no pulso sozinho** (`pulso_auto_inicio`) | a escolha ao lado do início: ligado, o relógio do dia entra no pulso sozinho no início do horário de uso; desligado, só pelo **Pôs**. Se nessa hora ele está noutro lugar (no carregador, no sol, no winder), espera ele sair de lá, e o período no pulso começa quando ele saiu. Padrão: ligado. |
| **Tirar do pulso sozinho** (`pulso_auto_fim`) | a escolha ao lado do fim: ligado, ele sai do pulso sozinho no fim do horário de uso (é o "fecha às" do tipo No pulso); desligado, só pelo **Tirou**. Padrão: ligado. |
| **Ao pôr um relógio no pulso, tirar os outros** (`pulso_um_so`) | ligado, ao marcar **Pôs no pulso** num relógio (na tela, no atalho ou pela API), os outros que estão no pulso saem no mesmo instante, e o recado diz quais: não fica um esquecido contando horas. Desligado, cada relógio só sai pelo **Tirou** dele (dá para ter dois no pulso). O relógio do dia que o sistema põe sozinho não tira ninguém. Padrão: desligado. |
| **Rodada da manhã** (`horario_manha`) | a hora em que o cron manda a mensagem do dia (o relógio de hoje e os avisos) e refaz o plano a partir do que aconteceu. Padrão: 06:30. |
| **Rodada da noite** (`horario_noite`) | a hora da mensagem da véspera: o relógio de amanhã e o que preparar. Padrão: 20:00. |
| **A sessão no sol esquecida fecha às** (`sol_fim`, que grava o "fecha às" do tipo No sol) | quem pôs no sol e esqueceu do **Tirou** tem a sessão fechada nessa hora. Padrão: 18:00. |
| **Tirar do sol sozinho** (`sol_auto_fim`) | a escolha ao lado da hora do sol: ligado, o solar sai do sol sozinho nessa hora; desligado, a sessão no sol fica aberta até o **Tirar do sol** (esquecida, ele continua carregando na conta), e a hora fica guardada para quando ela for ligada de novo. Padrão: marcada. |
| **Limite de carga** (`carga_limiar`) | a carga (%) em que os avisos mandam carregar ou dar corda; o campo **Limite de carga** de um relógio vale no lugar dele. De 1 a 99. Padrão: 20. |
| **Limite do solar** (`sol_limiar`) | a carga (%) em que o solar deve ir para o sol. De 1 a 99. Padrão: 70. |
| **Limite da previsão** (`previsao_limite`) | a carga (%) que a previsão do smartwatch usa para "chega ao limite em...". De 0 a 100. Padrão: 20. O aviso Carregar converte a taxa por dia de uso em dias civis e não prevê datas além de 366 dias. A previsão detalhada procura o instante do limite com precisão de até um minuto. `chega_limite_em` traz data e hora, no formato `AAAA-MM-DD HH:MM:SS`. |
| **Gasto da bateria: como calcular (válido para todos os relógios)** (`gasto_motor`) | qual dos cinco motores do [gasto medido pelas leituras](#gasto-medido-pelas-leituras) faz a conta, para todos os relógios da coleção: **1. Pelas horas registradas (o motor original)**, **2. ... (robusto)**, **3. Pela marcação: duas taxas separadas**, **4. Só o cadastro** ou **5. Pelas fórmulas do cadastro**. Padrão: vazio (*Individual (no relógio ou no grupo)*: o campo **Como calcular o gasto da bateria** de cada relógio, senão o padrão dele, senão o motor 1). |
| **Gasto medido: contar por** (`medicao_base`) | o que entra na conta do gasto medido: **Dias** (`dias`, as medições dos últimos tantos dias) ou **Leituras** (`leituras`, as últimas tantas medições de cada tipo, em uso e em repouso). Padrão: dias. |
| **Gasto medido: média dos últimos (dias)** (`medicao_janela_dias`) | a janela do gasto medido, contando por dias: as medições mais velhas saem da conta. De 1 a 3650. Padrão: 90. |
| **Gasto medido: últimas leituras (de cada tipo)** (`medicao_janela_leituras`) | a janela contando por leituras: quantas medições de cada tipo entram. De 2 a 1000. Padrão: 20. |
| **Gasto medido: meia-vida dos dados (dias; 0 desliga)** (`medicao_meia_vida_dias`) | De 0 a 3650 dias; padrão 0. Com N, o peso temporal cai à metade após N dias. Aplica-se aos motores horas, robusto, marcação e MEDIDO nas fórmulas. Não altera as leituras nem a carga. |
| **Cópia dos documentos no banco (válido para todos os relógios)** (`documentos_copia`) | para a coleção inteira: **Todos os arquivos** (`todos`), **Nenhum arquivo** (`nenhum`) ou vazio (*Individual (no relógio ou no arquivo)*). É o primeiro dos três níveis da cópia (veja [Os documentos do relógio](#os-documentos-do-relógio)). Padrão: vazio. |
| **Próximos dias: mostrar até** (`proximos_por_pagina`) e **Plano: mostrar até** (`plano_por_pagina`) | quantos dias os **Próximos dias** da página Hoje e o **Dia a dia** da página Plano mostram de cada vez (de 1 a 366). Passando disso, embaixo aparece o navegador das páginas: **<** (anterior), os números (a primeira, a última e até duas de cada lado da atual, com … nos saltos) e **>** (próxima); parando o mouse em cima, a dica diz *Anterior*, *Próximo* ou *Página N*. Padrão: 7 e 31. |
| **Intervalo de atualização das páginas** (`atualizar_segundos`) | de quantos em quantos segundos a **Hoje** (com o relógio aberto no painel), a **Ficha**, o **Plano**, os **Totais** e o **Histórico** leem tudo de novo sozinhos, sem recarregar: de 1 a 86400; **0** desliga; vazio, 60. Negativo ou acima disso, a Configuração recusa. Veja [As páginas se atualizam sozinhas](#as-páginas-se-atualizam-sozinhas). |
| **Fuso horário (quem não escolheu outro em Minha conta)** (`fuso`) | o fuso horário da coleção: o de quem não escolheu o seu em **Minha conta**, e o do cron, das mensagens e das agendas dela (veja [O fuso horário](#o-fuso-horário)). Vazio: o do sistema (o `FUSO` do `config.php`). |
| **Colunas da tabela dos relógios** (`colunas_hoje`) | quais colunas a tabela da página **Hoje** mostra e em que ordem: uma lista com a caixa de marcar e os botões ▲ e ▼ (a **Relógio** não se esconde); **Herdar** esvazia a escolha da coleção, e vale a de **Minha conta** ou a do sistema; sem nenhuma, todas, na ordem de sempre. O botão **Colunas** da própria página Hoje faz a mesma escolha. Veja [As colunas da tabela](#as-telas). |
| **Relógio da Hora certa** (`hora_relogio`) | o mostrador da página **Hora certa**: *Analógico e digital (um ao lado do outro)* (o padrão), *Analógico*, *Digital* ou *Anadigi (o visor digital dentro do analógico)*. |
| **Idioma padrão** (`idioma`) | o idioma da coleção: o das telas para quem não escolheu o seu (no seletor do menu ou em **Minha conta**; veja [Os idiomas](#os-idiomas)) e o das mensagens e das agendas sem idioma próprio: português, inglês, chinês, hindi, espanhol ou francês. Padrão: o de quem criou a coleção. |
| **Abrir o relógio na página Hoje** (`painel_modo`) | **Ao lado da lista** (`lado`): o relógio clicado abre num painel à direita, e a lista continua à vista. **Numa janela flutuante, grande** (`flutuante`): abre no meio da tela, por cima da página, com o fundo escurecido e os quadros lado a lado; fecha no ×, no Esc ou num clique fora. No celular, os dois cobrem a tela inteira. Padrão: ao lado. |
| **Destaque no alto da página Hoje** (`destaque_hoje`) | **O relógio do dia** (`dia`): o quadro grande no alto da página Hoje mostra o relógio do dia (o do plano), com até quando ele fica e por que saiu. **O relógio no pulso agora** (`pulso`): mostra o relógio que está no pulso, mesmo que não seja o do dia (com *no pulso agora* e, embaixo, *Relógio do dia: …*, que abre o do dia); com mais de um no pulso, o que foi por último; sem nenhum no pulso, fica o do dia, com o aviso *Nenhum relógio no pulso agora*. Os dados embaixo (estado, carga, o botão Pôs/Tirou do pulso, a foto) são os do relógio do destaque. Embaixo da foto, uma tabelinha de duas casas diz o que está ali: **Do dia** | **No pulso**. A casa que vale fica acesa, com ✓ (azul o *Do dia*, verde o *No pulso*), e a outra apagada; o relógio do dia que está no pulso acende as duas. Parando o mouse nela, a frase do porquê (*No pulso agora; o relógio do dia é outro.*...). Padrão: o relógio do dia. |
| **Abas das situações sem relógio** (`abas_vazias`) | as abas em cima da tabela dos relógios (páginas Hoje e Galeria) são as situações do cadastro. **Mostrar sempre** (`sempre`): todas aparecem, e a da situação sem relógio fica desabilitada (apagada, sem clique), com o motivo ao passar o mouse. **Esconder** (`com_relogio`): só aparecem as situações que têm relógio; com todos os relógios numa situação só, a faixa de abas some. |
| **Sugestão para agora (página Hoje)** (`sugestao_agora`) | ligada, a página Hoje ganha o cartão **Sugestão para agora**, entre os avisos de hoje e os Próximos dias: você escolhe a forma de escolha e os tipos de relógio, e o sistema sugere um para usar agora, fora da escala (veja [Sugestão para agora](#sugestão-para-agora)). Padrão: desligada. |
| **Reloginho da barra** (`relojinho_modo`) | o reloginho do canto da barra e da aba tem 24 modelos, um para cada hora do dia. **Normal** (`hora`): cada hora tem o seu (à 0 o Clássico, às 16 o Digital, às 23 o Futurista). **Aleatório** (`aleatorio`): cada hora sorteia um dos 24, e pode repetir. **Aleatório sem repetição** (`sem_repeticao`): os 24 embaralhados, cada um aparece uma vez no dia. O sorteio é do dia: o mesmo em toda página e aparelho, e outro no dia seguinte. Padrão: normal. |

Na página, cada opção fica numa linha, com o nome à esquerda e o campo à direita, em quadros (Rotina do dia, Limites e contas, Telas e o resumo **Avisos, lembretes e mensagens**, com o caminho para a página **Avisos**); o botão **Salvar configuração** fica numa barra presa no pé da tela. As outras duas páginas das opções são iguais, com o botão **Salvar**.

### Ajustes do rodízio

A página **Ajustes do rodízio** (no menu **Rodízio**) reúne as opções do rodízio em três quadros, **O rodízio**, **A semana e a escala inteligente** e **O sorteio e a garantia**, com as mesmas abas de nível. Pela API, `recurso=opcoes&grupo=rodizio`.

| Opção | O que faz |
|---|---|
| **Rodízio ligado** (`rodizio_ativo`) | **Herdar** (vazio, padrão), **Ligado** (`1`) ou **Desligado** (`0`), nos três níveis, como as outras opções: na aba **Minhas coleções**, o padrão das coleções de que a pessoa é dona (`dono[rodizio_ativo]`), que vale também para os membros e o cron e não depende de quem abriu a página; na aba **Sistema**, o padrão do sistema, só o master (`padroes[rodizio_ativo]`, padrão `1`). A escolha explícita da coleção prevalece sobre o usuário e o sistema. A API mostra o estado efetivo e a origem em `rodizio` nos recursos `hoje`, `plano` e `ficha`. Desligado, pausa sorteios, entradas automáticas no pulso, preparação e projeções do plano; cadastro, leituras, avisos de manutenção e marcações manuais continuam funcionando. A programação e o histórico são preservados: **Plano** mostra a programação guardada, sem ações de alteração, e **Hoje** mostra a pausa ou quem está no pulso. As sessões já registradas continuam seguindo suas regras de encerramento. Ao ligar novamente, o plano volta a valer; uma nova sessão automática só começa a contar a partir da retomada, sem preencher o tempo pausado. As agendas deixam de incluir o relógio do dia e a véspera na próxima sincronização; os demais avisos e eventos continuam. A migração **v67** passa a opção para o registro das opções: o padrão do sistema e a preferência de cada dono vão para os níveis delas, e cada coleção guarda a hora em que o rodízio voltou. |
| **Relógio de ontem sem uso passa para hoje** (`recupera_ontem`) | **Herdar** (vazio, padrão), **Ligado** (`1`) ou **Desligado** (`0`). Ligado, se o relógio do plano de **ontem** não foi ao pulso **nem um pouquinho** (você usou outro, ou nenhum), ele **passa para hoje** e todos os outros dias do plano, de hoje em diante (e os dias livres), **andam um dia**; foi usado, mesmo que pouco, e nada muda. Não passa: o mesmo relógio dois dias seguidos (o que passou ontem não passa de novo), um relógio indisponível, na manutenção ou fora da coleção, um hoje livre, nem quando o relógio de hoje já foi ao pulso. A conta é feita uma vez por dia, quando o plano de hoje é montado (a página Hoje ou o cron); o dia de hoje fica à mão no plano, com o motivo *Passou de ontem: não foi usado*. Três níveis, como as outras opções: **sistema** (só o master, na aba **Sistema**, `padroes[recupera_ontem]`, padrão desligado) → **usuário** (na aba **Minhas coleções**, `dono[recupera_ontem]`) → **coleção** (`recupera_ontem`). |
| **Dias sem relógio (folga)** (`dia_sem_relogio`) | ligado (o padrão), dá para deixar um dia **sem relógio**, a folga: o **Sem relógio (dia livre)** aparece no **trocar por…** de cada dia (Próximos dias e Plano) e no Rodízio manual, e o **Sem relógio hoje**, no dia de hoje (com a troca no próprio dia ligada). Desligado, essas opções não aparecem e a API recusa a folga (`sem_relogio`, `periodo_livre`, `trocar_dia` com `relogio_id=livre` e `manual` com `livre` num dia novo); os dias que já estão livres continuam livres, até você escolher um relógio para eles ou voltar a sortear. Padrão: ligado. |
| **Trocar o relógio de hoje no próprio dia** (`trocar_hoje`) | desligado (o padrão), o relógio de hoje fica: o **trocar por…** e o **escolher…** do dia de hoje, o **Usando hoje**, o **Sortear de novo** *inclusive hoje*, o **Sem relógio hoje** e o **Excluindo hoje** do Apagar tudo não aparecem, no Rodízio manual o dia de hoje fica parado, e o **Sortear de novo** vale a partir de amanhã mesmo com o dia ainda por começar (a API recusa o que trocaria o de hoje): o relógio de amanhã se escolhe até hoje. Ligado, o de hoje também se troca no próprio dia, e o novo passa a ser o do pulso a partir de agora. As marcações do pulso (**Pôs** e **Tirou**) continuam livres nos dois casos. Padrão: desligado. |
| **A semana começa** (`semana_inicio`) | o primeiro dia da semana do rodízio: **Na segunda-feira** (`segunda`) ou **No domingo** (`domingo`). O plano dos [modos de rodízio](#os-modos-de-rodízio) vem montado até o último dia da semana (o domingo ou o sábado), e o ciclo, a próxima semana e o relógio para a semana inteira contam dela; vale para os próximos sorteios (o que já está no plano fica; **Sortear de novo** refaz). A função `SEMANA_DO_ANO()` das fórmulas continua a semana ISO. Padrão: segunda-feira. |
| **A escala inteligente começa** (`escala_inicio`) | de onde a [escala inteligente](#a-escala-inteligente) conta os dias do modo: **Amanhã, se o dia de hoje já começou no pulso** (`amanha`, o padrão: o dia de hoje que já começou fica de fora da conta, e a escala de 7 dias vai de amanhã até daqui a 7, com o dia da semana de hoje aparecendo de novo no fim) ou **Sempre hoje** (`hoje`: hoje é o 1º dia, e a escala de 7 dias vai até daqui a 6). O relógio de hoje que já começou no pulso não muda nos dois casos. Mudou: o fim da escala sai, e a próxima montagem (a página Hoje, o cron) refaz a escala contando do primeiro dia novo. |
| **A escala inteligente fecha** (`escala_periodo`) | onde termina o período da [escala inteligente](#a-escala-inteligente): **Nos dias corridos do período** (`corridos`, o padrão: os dias do modo contados do primeiro dia dela; a de uma semana, numa terça, vai até a terça seguinte), **No fim da semana (semanas inteiras)** (`semana`: os dias ÷ 7, arredondado; a de uma semana vai até o último dia da semana, pela **A semana começa**, e no último dia da semana monta a semana seguinte inteira) ou **No fim do mês (meses inteiros)** (`mes`: os dias ÷ 30,4, arredondado; a de um mês vai até o último dia do mês, a de meio ano até o fim do 6º mês contando o de agora; no último dia do mês, até o fim do mês seguinte; com menos de 4 semanas, como no fim da semana). Quando o período acaba, o seguinte começa no dia depois do fim, do mesmo jeito. Mudou (ou mudou a semana, fechando na semana ou no mês): o fim da escala sai, e a próxima montagem refaz a escala. |
| **No último dia da semana, os modos por semana montam** (`semana_ultimo_dia`) | nos modos que planejam por semana (fora da escala): **Só o dia seguinte** (`dia_seguinte`, o padrão: no último dia da semana o plano traz o dia de amanhã, e a semana seguinte entra inteira no dia em que ela começa) ou **A semana seguinte inteira** (`semana_seguinte`: no último dia da semana, as semanas do modo contam da semana que vem, que vem montada inteira; com a semana começando na segunda, no domingo o plano traz de segunda a domingo). A lista das semanas da página Modos de rodízio segue a escolha. |
| **Casas decimais dos pesos** (`sorteio_casas`) | de 0 a 8, padrão 2. Os pesos são arredondados antes do sorteio; se todos os positivos virarem zero, usa os pesos originais. Peso zero não participa. |
| **Garantia de rodízio** (`max_sem_uso`) | nenhum relógio passa mais que esses dias sem uso: o que passa entra na frente de todos. 0 desliga. Padrão: 21. |

### Ajustes dos avisos

No alto da página **Avisos**, o quadro **Ajustes dos avisos** traz as opções dos avisos, com as mesmas abas de nível. Pela API, `recurso=opcoes&grupo=avisos`.

| Opção | O que faz |
|---|---|
| **Avisar quando um relógio fica encostado** (`encostado_ativo`) | marcada, o aviso **Encostado** funciona; desmarcada, ele some inteiro (o aviso, a coluna da página Hoje e o filtro). É o mesmo que ligar ou desligar o aviso `encostado` na página **Avisos**. Padrão: marcada. |
| **Aviso Encostado: dias sem ir ao pulso** (`encostado_dias`) | depois de quantos dias sem ir ao pulso um relógio da coleção ganha o aviso **Encostado** (em **Hoje é dia de**: *Encostado*, *"o limite de dias sem ir ao pulso vence há 2d, 11/10/2026 18:00"*). De 1 a 3650. Padrão: 30. A caixa acima liga e desliga o aviso. |
| **Vistoria: a cada quantos dias conferir cada relógio (0 desliga)** (`vistoria_dias`) | a vistoria periódica: com um número de dias, cada relógio ativo ganha o aviso **Vistoria** esses dias depois da última vistoria (sem nenhuma, da data da compra; sem ela, do cadastro). De 0 a 3650. Padrão: 0 (desligada). Veja [A vistoria periódica](#a-vistoria-periódica). |
| **Foto do relógio nas mensagens do Telegram** (`imagem_telegram`) | ligada, cada mensagem que sai por um destino **Telegram** leva a foto do relógio dela (no campo do tipo Arquivo), com o texto na legenda. Padrão: desligada. Veja [A foto do relógio nas mensagens](#a-foto-do-relógio-nas-mensagens). |
| **Foto do relógio nos e-mails (anexada)** (`imagem_email`) | ligada, cada e-mail de um destino de **e-mail** leva a foto do relógio anexada. Padrão: desligada. |
| **Foto do relógio nas notificações (Web Push)** (`imagem_push`) | ligada, a notificação do **Web Push** mostra a foto do relógio grande, nos aparelhos que mostram imagem. Padrão: desligada. |
| **Foto do relógio nos webhooks (o link na âncora {imagem})** (`imagem_webhook`) | ligada, a âncora `{imagem}` dos campos e do corpo JSON de um **webhook** vira o link da foto do relógio; desligada, fica vazia. Num webhook **multipart** com um campo do tipo **Arquivo**, a foto vai como arquivo. Padrão: desligada. |

### Mensagens e agendas

Tudo o que o sistema lembra fica junto na página **Avisos** (no menu), em três partes: os **avisos dos relógios** (os que ele
calcula sozinho pelos dados de cada um: dar corda, carregar, trocar a pilha...), os **lembretes** (os eventos personalizados,
abaixo) e **Para onde vão**, o resumo dos destinos e das agendas. O cadastro deles fica em **Avisos › Para onde vão**, quatro
abas numa barra só (cada uma é uma página, e a de agora fica marcada):

| Aba | O que tem |
|---|---|
| **Destinos** (`destinos.php`) | os destinos das mensagens da coleção, quantos quiser: webhooks, e-mails, Web Push e Telegram |
| **Calendários** (`agendas.php`) | as agendas: Google, CalDAV, Outlook e o link ICS, quantas quiser |
| **Servidores de e-mail** (`servidores_email.php`) | os seus servidores de e-mail (o Gmail, o Outlook, o do provedor), quantos quiser, um deles o **padrão** |
| **O que vai para onde** (`para_onde.php`) | a tabela dos tipos de mensagem (linhas) pelos destinos e calendários (colunas): um clique em cada casa manda ou tira aquele tipo dali; a última linha escolhe a foto de cada destino |

- **Destinos** (`destinos.php`): para onde vão as mensagens da coleção, cada um com o seu idioma e o seu fuso horário (das horas no texto). Cada destino é um **jeito de enviar** mais os **campos cadastrados nele** (o [motor de envio](#o-motor-de-envio-os-campos-os-limites-e-para-quem), abaixo): um **webhook** (um pedido HTTP:
  o n8n, o Home Assistant, qualquer ponte), o **Telegram** (o mesmo pedido HTTP, que já nasce com os campos do bot), um **e-mail** (por um servidor de e-mail do dono da coleção, o que o destino escolhe em **Sai pelo servidor**; vazio, o padrão dele; sem nenhum, o do `config.php`) ou o **Web
  Push** (as notificações no celular e no navegador de quem vê a coleção). Cada um tem o nome, **Ligado**, o **idioma**, a **Foto do relógio** (segue a opção do serviço, ou **Vai** e **Não vai** só nele), **Para quem**,
  a **mensagem padrão** (com as âncoras `{acao}`, `{relogio}`, `{motivo}`, `{carga}`, `{ate}`, `{link}`...; o botão **Inserir
  âncora** mostra todas) e **O que recebe**: cada tipo de aviso (o relógio do dia, a véspera, cada aviso do cadastro e cada
  evento personalizado), com o **Personalizar**, que abre o texto próprio daquele aviso naquele destino. Depois vêm os **Campos** e as **Regras do arquivo**. **Mandar um teste**,
  **Mandar a da manhã agora** e **Mandar a da noite agora** testam na hora, e **Como sai hoje** mostra o texto de cada horário
  (com a foto ligada, de qual relógio ela vai) e a **Prévia do envio**.
- **Agendas** (`agendas.php`): o **Google Agenda**, um **CalDAV** (Nextcloud, **iCloud**, Fastmail), o **Outlook** (Microsoft
  365, Outlook.com) ou um **link ICS** (um endereço para assinar em qualquer app de agenda, até no Google e no Outlook). Cada
  uma tem o nome, **Ligada**, **Eventos até quantos dias à frente** (30 numa nova), o idioma, o **modelo do evento** (a
  primeira linha é o título; o resto, a descrição) e **O que recebe**. **Sincronizar agora**, **Criar evento de teste** (daqui
  a 10 minutos) e **Remover evento de teste**; embaixo, **O que tem de estar nela agora**. O sistema cria, atualiza e apaga só
  os eventos que ele mesmo criou; os que já passaram ficam, como histórico.

- **Servidores de e-mail** (`servidores_email.php`): cada servidor tem o nome (como Meu Gmail), **Padrão**, o servidor SMTP, a
  porta, a segurança, o usuário, a senha e o remetente, com **Testar a conexão (sem mandar nada)** e **Mandar um e-mail de
  teste**. O padrão leva os seus convites, os pedidos de acesso, o **Esqueci a senha** e os destinos de e-mail que não escolhem
  outro; o primeiro que você cadastra já é o padrão, e excluído o padrão, o primeiro dos outros (pelo nome) vira. Excluído um
  servidor, os destinos que saíam por ele voltam ao padrão. Os servidores são **de cada pessoa** (os destinos de e-mail de uma
  coleção escolhem entre os do dono dela). Quem tinha o servidor próprio de antes (um só, em Minha conta) o encontra como
  **Meu servidor**, o padrão.
- **O que vai para onde** (`para_onde.php`): uma tabela só, com o relógio do dia, a véspera, cada aviso e cada evento nas
  linhas e cada destino e calendário nas colunas. A casa com ✓ vai; com —, não; o clique grava o contrário na hora (o texto
  de cada um, o modelo próprio, fica como estava). A última linha, **Foto do relógio**, tem em cada destino a lista **Segue o
  serviço**, **Vai** e **Não vai**.

#### O motor de envio: os campos, os limites e para quem

Todo destino funciona do mesmo jeito. O tipo dele diz só **como sai** (o transporte); **o que vai dentro** é cadastro, na
tabela **Campos** do quadro do destino: nada do que um envio leva está no código. Uma ponte nova, com outros nomes de campo,
é só cadastrar os campos dela.

| Tipo do destino | Como sai (o transporte) | O que é do transporte |
|---|---|---|
| **Webhook (HTTP)** | um pedido HTTP | o **Método** (GET, POST ou PUT), o **Endereço**, como **os campos do corpo vão** (na URL, como formulário, como JSON ou como formulário com arquivo, o multipart) e o **Corpo JSON** próprio (opcional) |
| **Telegram** | o mesmo pedido HTTP | igual ao webhook: ele só **nasce pronto**, com o endereço do bot e os campos que o Telegram espera. Não tem código próprio: é cadastro, e muda-se como qualquer outro |
| **E-mail** | um e-mail por SMTP | o servidor por que sai (**Sai pelo servidor**) |
| **Web Push** | uma notificação | os aparelhos inscritos das pessoas de **Para quem** |

Cada **campo** é uma linha do cadastro, com **Editar**, **▲** e **▼** (a ordem) e **Excluir**, e o **Adicionar um campo**:

| No campo | O que é |
|---|---|
| **Nome do campo** | o nome com que ele vai (o `chat_id`, o `destinatario`, o `Authorization`). No corpo JSON, um nome com ponto monta um objeto dentro do outro (`embeds.0.title`). |
| **Onde vai** | o lugar dele no envio. No pedido HTTP: **corpo do pedido**, **endereço** (a query da URL), **cabeçalho** ou **variável**. No e-mail: **Para**, **CC**, **CCO**, **Responder a**, **Assunto**, **Corpo**, **Anexo** ou **variável**. No Web Push: **Título**, **Texto**, **Imagem**, **Link** ou **variável**. |
| **variável** | um campo que **não é enviado**: vira a âncora `{nome}` dos outros campos e do endereço. É assim que o token do bot fica guardado como segredo e entra no endereço (`.../bot{token}/{metodo}`). |
| **Tipo do campo** | **Texto**; **Número**, **Sim ou não** e **JSON** (no corpo JSON, para o valor ir com o tipo certo, sem aspas); **Arquivo** (no multipart e no Anexo do e-mail: a foto do relógio); **Segredo** (guardado cifrado, nunca volta para a tela e sai mascarado da prévia e dos erros). |
| **Valor** | o texto, com as âncoras: `{titulo}`, `{mensagem}` (a mensagem pronta, da Mensagem padrão), `{imagem}` (o link da foto), `{arquivo_tipo}` e `{arquivo_nome}` (do arquivo que vai junto), as da pessoa do envio (`{login}`, `{email}` e a de cada contato, como `{telegram}`) e a de cada variável do destino. |
| **Quando vai** | **sempre**, **só com o arquivo** (a legenda, o tipo do anexo) ou **só sem o arquivo** (o texto de sempre). |
| **Limite** | **0 é sem limite**. Num texto, o máximo de caracteres; num arquivo, o máximo em KB (maior que isso, o envio vai sem ele). O limite é de quem fez a integração: se o outro lado só aceita 1.024 caracteres na legenda, é o campo que diz. |
| **O que passa do limite** | **é cortado** (o texto para no limite) ou **continua em outro envio** (a `{mensagem}` é partida entre um item e outro, senão numa quebra de linha ou num espaço, e o resto sai em outro envio, sem o arquivo, quantas vezes precisar). |

| Também no quadro | O que faz |
|---|---|
| **Para quem** | as pessoas que veem a coleção, cada uma com a caixa, e o que cada uma tem cadastrado (o e-mail e cada contato). Sai **um envio para cada pessoa marcada**, com as âncoras dela. Nenhuma marcada: vai para o dono da coleção. A pessoa sem o contato que o destino usa fica de fora, e o erro diz quem foi e o que falta. |
| **Regras do arquivo** | uma linha por tipo de arquivo (`image/*`, `application/pdf`; `*` é qualquer um): **Vai** (se o arquivo daquele tipo vai por este destino) e o valor da âncora `{arquivo_tipo}` (o que o outro lado espera, como `foto` ou `documento`). Vale a regra mais específica; sem regra, o arquivo vai e a âncora fica vazia. Hoje o arquivo é a foto do relógio (uma imagem); as regras já servem para os próximos. |
| **Prévia do envio** | em **Como sai hoje**, recolhida: cada envio que sairia agora (um por pessoa e por parte do texto), campo a campo, com as âncoras trocadas, os segredos mascarados, o arquivo (o nome, o tipo e o tamanho) e, no pedido HTTP, o método e o endereço; ou o motivo de não sair. Quem monta é a API. |

Os **contatos** das pessoas também são cadastro: em **Minha conta**, o master tem o quadro **Contatos das pessoas** (o
identificador e o nome: `telegram`, Telegram; `whatsapp`, WhatsApp). Cada contato vira um campo em **Seus dados** de cada
pessoa e uma âncora dos campos (`{telegram}`, `{whatsapp}`). O Telegram já vem cadastrado.

O que cada tipo traz de fábrica (o cadastro inicial, no [`modelo.json`](modelo.json)); depois de criado, tudo se muda:

| Tipo | Campos de fábrica |
|---|---|
| **Webhook** | `titulo` = `{titulo}` e `mensagem` = `{mensagem}` (limite 3000, continua em outro envio), no corpo |
| **Telegram** | endereço `https://api.telegram.org/bot{token}/{metodo}`, multipart. As variáveis `token` (segredo, **falta preencher**) e `metodo` (`sendPhoto` com o arquivo, `sendMessage` sem ele); no corpo, `chat_id` = `{telegram}` (o da pessoa; troque pelo número de um grupo, se for o caso), `caption` (com o arquivo; limite 1024, continua), `text` (sem o arquivo; limite 4096, continua), `disable_web_page_preview` e `photo` (o arquivo: a foto do relógio, até 10240 KB) |
| **E-mail** | **Para** = `{email}` (o da pessoa), **Assunto** = `{titulo}`, **Corpo** = `{mensagem}` e **Anexo** = a foto do relógio |
| **Web Push** | **Título** = `{titulo}`, **Texto** = `{mensagem}` (limite 3000, é cortado) e **Imagem** = `{imagem}` |

Um exemplo, a ponte de alertas do Telegram (um `alerta.php` que recebe multipart), toda no cadastro:

| Campo | Onde vai | Tipo | Valor | Quando vai | Limite |
|---|---|---|---|---|---|
| `destinatario` | corpo | Texto | `{telegram}` | sempre | 0 |
| `mensagem` | corpo | Texto | `{mensagem}` | só sem o arquivo | 3000, continua |
| `conteudo` | corpo | Texto | `{mensagem}` | só com o arquivo | 1000, continua |
| `tipo_anexo` | corpo | Texto | `{arquivo_tipo}` | só com o arquivo | 0 |
| `anexo` | corpo | Arquivo | Foto do relógio | sempre | 2048 KB |
| `Authorization` | cabeçalho | Segredo | (o token da ponte) | sempre | 0 |

Com a regra `image/*` valendo `foto` e a Maria e o João em **Para quem**, saem dois envios: o da Maria com
`destinatario=@maria_silva`, `conteudo` (o texto), `tipo_anexo=foto` e a foto em `anexo`; o do João, igual, com o Telegram
dele. Se o texto passa de 1.000 caracteres, o resto vai em seguida, no campo `mensagem`, sem a foto.

As senhas, as chaves e os tokens das agendas, as senhas dos servidores de e-mail e os campos do tipo **Segredo** dos destinos
(o token do bot do Telegram, os cabeçalhos) ficam **cifrados no banco** e nunca voltam para a tela. Como configurar cada serviço no servidor: veja [Destinos e agendas no servidor](#destinos-e-agendas-no-servidor).

#### A foto do relógio nas mensagens

Cada mensagem pode levar a **foto do relógio** dela: o do dia, de manhã; o de amanhã, à noite; o do aviso, na hora (o relógio
do primeiro item que o destino recebe, se ele tem foto). Liga-se **por serviço**, nos **Ajustes dos avisos** (página
**Avisos**), nos três níveis de sempre (**Esta coleção**, **Minhas coleções** e **Sistema**): `imagem_telegram`,
`imagem_email`, `imagem_push` e `imagem_webhook`, todas desligadas de fábrica. Cada destino pode ainda escolher só para ele
(**Foto do relógio**: **Vai** ou **Não vai**), por cima da opção do serviço.

| Serviço | Como a foto vai |
|---|---|
| **Telegram** | no campo `photo` (do tipo Arquivo), pelo `sendPhoto` do bot: a foto, com o texto na legenda (o campo `caption`); o que passa do limite da legenda (1.024 caracteres) continua em outro envio, sem a foto. |
| **E-mail** | anexada à mensagem (o campo **Anexo**), com o nome do relógio. |
| **Notificação (Web Push)** | a imagem grande da notificação (o campo **Imagem**, com `{imagem}`), nos aparelhos que mostram imagem (o Android e o Chrome no computador mostram; o iPhone, não). |
| **Webhook** | o link da foto na âncora `{imagem}` dos campos ou do corpo JSON; no formato **multipart**, a própria foto, num campo do tipo **Arquivo** (até o limite dele, em KB; maior que isso, vai só o texto). |

O Web Push e o webhook levam um **link**, não a foto: um endereço público e assinado (`api.php?recurso=imagem&...`), que
abre sem login, vale **7 dias** e mostra só aquela foto. Ele precisa do endereço do sistema (**Sistema › Endereço do
sistema**); sem ele, o cron não tem como montar o link, e a mensagem sai sem a foto. Na página **Destinos**, cada destino
diz se a foto vai junto (e se é a escolha dele ou a do serviço), e **Como sai hoje** mostra de qual relógio.

**Lembretes** (os eventos personalizados, na página **Avisos**): lembretes seus (limpar as pulseiras, revisar a coleção), com nome, quando
disparam (uma vez, todo dia, em dias da semana, num dia do mês ou a cada N dias), a hora e, se quiser, um relógio. A tabela
mostra cada um com **Vai para** (os destinos e as agendas que o recebem); um evento novo já vai para todos os destinos.

### Sistema (só o master)

A página **Sistema** (no menu **Sistema**, só o master) reúne o que é do sistema inteiro: **Endereço e cron**, **Senhas** (a força da senha), os **Parâmetros de operação**, o estado do **Cron**, os **Sorteios** (a fonte dos números aleatórios), o **Servidor de e-mail** (o do `config.php`, com o teste), a **Cópia de segurança** e o **SQL**. Pela API, `recurso=sistema` lê tudo isso (só o master), e as gravações são as do `config/salvar`.

| Opção | O que faz |
|---|---|
| **Endereço do sistema** (`url_sistema`) | o endereço que a âncora `{link}` põe nas mensagens e na agenda, e o dos links dos e-mails, do ICS e do retorno do Outlook. É do sistema inteiro: só o master muda. Padrão: vazio (o endereço por onde a página foi aberta). |
| **Rodadas do cron antes de matar a travada** (`cron_espera_rodadas`) | o cron roda uma rodada por vez, e cada uma grava o número do processo dela no arquivo de trava. Achando a anterior ainda rodando, a rodada sai sem rodar e conta o pulo; depois deste número de rodadas puladas seguidas, a próxima confere que o processo é o do cron, mata a travada e roda no lugar dela, com o erro no registro. De 0 a 1440; 0 nunca mata (só espera). É do sistema inteiro: só o master muda. Padrão: 10. |

Os **Parâmetros de operação** trazem o que é do sistema inteiro e antes só mudava no `config.php`; o quadro ocupa a largura toda, com as opções em colunas. Cada campo vazio segue a linha do `config.php` (ou o padrão), e o rótulo diz de onde vem o valor de agora.

| Opção | O que faz | Padrão |
|---|---|---|
| **Cadastro aberto** | qualquer um cria a conta pela página de cadastro; fechado, só quem o master cria ou quem tem um convite | sim |
| **Dias da demonstração** | os dias da conta criada pelo cadastro aberto (0: já nasce oficial) | 30 |
| **Dias do convite** | os dias que um convite ou um pedido de acesso espera | 7 |
| **Tamanho máximo de um documento** | em bytes (0: sem limite do sistema; o PHP do servidor pode aceitar menos) | 104857600 (100 MB) |
| **Espera das telas pela API** | em segundos (0: sem limite) | 120 |
| **Operações num lote** | no máximo quantas num `recurso=lote` | 100 |
| **Cópia de segurança ligada**, **Cópias guardadas**, **Documentos na cópia** | a cópia da noite, quantas ficam e se leva o conteúdo dos documentos | sim, 7, não |
| **SQL: UPDATE e DELETE aprovados** | libera o UPDATE e o DELETE no [SQL pela API](#o-sql-pela-api) | não |

**Padrões do sistema.** O padrão de cada opção da coleção fica na aba **Sistema** de cada página das opções (a Configuração, os Ajustes do rodízio e os Ajustes dos avisos: veja **As opções em três níveis**, no começo desta seção). Vazio, vale o padrão de fábrica; uma coleção ou um dono que escolheu a sua mantém a escolha. Pela API, `padroes[<chave>]` no `config/salvar`.

### O que o sistema guarda sozinho

Estas não aparecem como opção: o sistema anota para ele mesmo, e a API mostra. (O modo de rodízio em uso não fica aqui: é a
coluna `ativo` da tabela `modo`, e troca-se na página Hoje.) Na coleção (a tabela `config`):

| Chave | O que é |
|---|---|
| `escala_fim`, `escala_gerada` | até que dia vai a escala inteligente e quando ela foi gerada. |
| `ultima_manha`, `ultima_noite` | o dia da última rodada da manhã e da noite (para não rodar duas vezes). |
| `na_hora_enviados` | os avisos "na hora" que já foram e ainda estão vencidos (`relogio_id:aviso`): não vão de novo; saem da lista quando deixam de vencer. |
| `rodizio_retomado_em` | quando o rodízio da coleção voltou a ser ligado: a sessão automática só conta dali, sem preencher o tempo pausado. |

E do sistema inteiro (a tabela `sistema`):

| Chave | O que é |
|---|---|
| `cron_ultima_execucao`, `cron_erro`, `cron_registro` | quando o cron rodou, o último erro (vazio: nenhum) e o registro da última rodada com atividade. |
| `backup_ultima` | quando foi feita a última cópia de segurança. |
| `aleatorio_ultima`, `aleatorio_fora` | a fonte do último lote de números aleatórios e desde quando os serviços de fora falharam. |
| `url_sistema`, `idioma` | o endereço do sistema e o idioma da instalação. |
| `cron_espera_rodadas` | as rodadas do cron puladas seguidas antes de a próxima matar a travada. |
| `param_<chave>` | os parâmetros de operação gravados na página **Sistema** (vazio: vale o `config.php`). |
| `padrao_<chave>` | o padrão do sistema de cada opção da coleção (vazio: o de fábrica). |
| `demo_avisos` | os avisos de vencimento da conta de demonstração que já foram (para não mandar duas vezes). |
| `migracao_v25` | a marca de que a migração v25 (a passagem para várias pessoas) foi aplicada. |

## Um dia com o Relógios 2

| Quando | O que acontece |
|---|---|
| **06:30** | O cron faz a rodada da manhã: replaneja a escala, sincroniza o Google Agenda e manda o Telegram com o relógio do dia e os avisos. |
| **07:00** | Começa o horário de uso: o sistema abre sozinho a sessão **no pulso** do relógio do dia (origem `rodizio`). |
| **Durante o dia** | Você abre a página **Hoje** e resolve os avisos com um toque (*Corda*, *Carregar*, *Pôr no sol*). Se trocou de relógio, clica em **Usar o...** e o plano se ajusta. |
| **20:00** | A rodada da noite manda o Telegram: *"Amanhã: ... Preparar: carregar hoje à noite."* |
| **22:00** | Fim do horário de uso: a sessão no pulso fecha. Uma sessão esquecida aberta também fecha sozinha na hora cadastrada no tipo. |
| **A cada minuto** | O cron confere se falta montar algum dia do plano e dispara os eventos personalizados no minuto marcado. |

**Pôr e tirar do pulso sozinho é opcional**, cada ponta com a sua escolha, ao lado do horário de uso na **Configuração** (e herdável do dono e do sistema):

| Escolha | Ligado (o padrão) | Desligado |
|---|---|---|
| **pôr no pulso sozinho** (ao lado de *"a partir de"*) | às 7h o relógio do dia entra no pulso | ele só entra pelo **Pôs no pulso** |
| **tirar do pulso sozinho** (ao lado de *"até"*) | às 22h ele sai do pulso, mesmo esquecido | ele só sai pelo **Tirou do pulso**: esquecido, continua contando como no pulso |

O **Pôs no pulso** e o **Tirou do pulso** do relógio do dia ficam no quadro de hoje. Os de qualquer relógio ficam no alto do painel dele,
embaixo do nome: **Pulso** e um botão só, **Pôr** quando ele não está no pulso e **Tirar** quando está (marca agora); para
outra hora, use o quadro **Marcar** do painel. O que foi marcado sempre vale: um *Tirou* às 21h encerra o uso às 21h, e um *Pôs* às 6h30 começa às 6h30, com as escolhas
ligadas ou não. Nos dois jeitos, o horário de uso continua valendo para o que é previsão: o plano, a escala e quanto a carga
vai durar nos próximos dias.

---

## Experimente em 1 minuto

**Sem instalar:** crie uma conta de demonstração em
[servidor2.lucas.inf.br/relojoeiro](https://servidor2.lucas.inf.br/relojoeiro/cadastro.php) (vale 30 dias; a conta nasce
com uma coleção e o conjunto inicial, e só você vê o que cadastrar nela).

**Na sua máquina:** só precisa do PHP 8.1+ com a extensão `sqlite3`: sem servidor web e sem servidor de banco.

```sh
git clone https://github.com/Challado/relojoeiro.git && cd relojoeiro
cp config.exemplo.php config.php
```

No `config.php`, troque duas linhas para usar o SQLite (o arquivo do banco fica ao lado da pasta):

```php
define("DB_TIPO", "sqlite");
define("DB_ARQUIVO", __DIR__ . "/../relogios.sqlite");
```

```sh
php instalar.php              # a estrutura e o conjunto inicial
php -S localhost:8000         # o servidor (deixe rodando) e abra http://localhost:8000
# noutro terminal, o primeiro usuário (o master), pela API com o API_TOKEN do config.php:
curl -H "X-Api-Token: o-seu-token" --data-urlencode recurso=usuarios --data-urlencode acao=salvar --data-urlencode login=voce \
  --data-urlencode senha=Sua-senha-1 --data-urlencode senha_confirmacao=Sua-senha-1 http://localhost:8000/api.php
```

Cadastre alguns relógios em **Hoje → Novo relógio**. Para montar a escala sem esperar o cron, rode `php cron.php --forcar`.

> O servidor embutido do PHP (`php -S`) é só para experimentar: ele entrega qualquer arquivo da pasta, inclusive o
> `config.php`. Para usar de verdade, siga a [Instalação](#instalação).

---

## As telas

**O reloginho.** No canto esquerdo da barra do menu, em toda tela, há um relógio pequeno com a hora certa, os segundos
andando: um clique nele abre a **Hora certa**, e parando o mouse aparece o modelo e a hora. O mesmo relógio é o ícone da aba
do navegador (o *favicon*), refeito a cada minuto: a aba mostra a hora, mesmo com a página escondida. São 24 tipos de
relógio, todos diferentes, desenhados na hora, um para cada hora do dia: Clássico, Mergulhador, Aviador, Militar,
Smartwatch, Tanque, Esportivo azul, Cronógrafo, Esqueleto, Solar, Vintage, GMT, Octogonal (esportivo de luxo), Fases da lua (a
lua de hoje), Calendário (com a data e pulseira milanesa), Bauhaus, Digital (o visor de cristal líquido), De bolso (com a
argola e a corrente, numerais romanos), Regulador (as horas num submostrador), Ponteiro único, Turbilhão (a gaiola girando
à mostra), Joia (bisel de brilhantes), Madeira e, o 24º, o **Futurista**: sem pulseira, colado na pele (a borda cor de pele
com circuitos), a caixa prateada em forma de seixo e, no mostrador redondo com anéis de luz, a carinha de uma IA que pisca,
com a data, a hora, o coração, o sinal e as barrinhas da "voz"; dos lados, dois hologramas flutuando. Qual aparece em cada
hora é a Configuração **Reloginho da barra**: normal (cada hora tem o seu: à 0 o Clássico, às 16 o Digital, às 23 o
Futurista), aleatório (um sorteado a cada hora, podendo repetir) ou aleatório sem repetição (os 24 embaralhados, cada um
uma vez por dia).

![A coleção: cada relógio com o tipo, o estado, a carga, a última vez no pulso, a próxima manutenção, o que fazer e se está encostado](docs/telas/colecao.png)

<sub>A tabela da coleção, na página Hoje: tipo, estado, carga ou reserva agora, última vez no pulso, próxima manutenção, o
que fazer e a coluna Encostado, com filtros em cada coluna e o total gasto na coleção.</sub>

![A linha do tempo de um smartwatch: as sessões no pulso, o repouso e as leituras de carga](docs/telas/historico.png)

<sub>O histórico de um relógio: cada trecho no pulso, em repouso ou no winder, e cada leitura de carga, com o tempo e a
porcentagem em cada estado.</sub>

![No celular: a página Hoje, a lista dos relógios em cartões e o painel de um relógio em tela cheia](docs/telas/celular.png)

<sub>No celular: o menu fica recolhido numa barra, as tabelas viram cartões e fichas, cada dado numa casinha com o nome dele, sem nada solto (nada passa da largura da tela, e nenhum campo
some: cada cartão de relógio traz as 13 colunas da tabela) e o painel do relógio abre em tela cheia; o "voltar" do aparelho fecha
o painel.</sub>

**Celular, tablet e computador**, com o mesmo visual:

| Tela | Como fica |
|---|---|
| até 900 px (celular, e tablet de pé) | o menu recolhido numa barra, as tabelas em cartões, o relógio em tela cheia, os campos com letra de 16 px (o iPhone não aproxima a tela ao tocar) |
| de 901 a 1199 px (tablet deitado, notebook pequeno) | o menu na barra; o relógio aberto "ao lado da lista" desliza por cima, pela direita, com o fundo escurecido, em vez de espremer a lista |
| 1200 px ou mais (computador) | o painel ao lado da lista (ou a janela flutuante, conforme a Configuração) |

**A mesma informação em todos.** A tabela dos relógios tem sempre as mesmas colunas (por padrão, as 15: código, relógio, marca, tipo,
estado, carga, última vez usado, tempo de uso, próxima manutenção, em, o que fazer, encostado, próxima vistoria, comprado em e valor, ou as que você
escolher: veja **As colunas da tabela**), os filtros de cada uma e a ordem por qualquer coluna, no computador, no tablet e no celular; nada é escondido por falta de espaço (as únicas exceções são de propósito: com a caixa **Avisar
quando um relógio fica encostado** desmarcada em Avisos › Ajustes dos avisos, a coluna Encostado e o filtro dela somem em todos os tamanhos, e com a vistoria desligada, a coluna Próxima vistoria e o filtro dela também). Quando a tabela inteira cabe na largura que ela tem de
verdade (com ou sem o painel aberto ao lado), ela aparece como tabela, e o texto de uma célula quebra linha só se precisar.
Quando não cabe, cada relógio vira um cartão com os mesmos campos, na mesma ordem, cada um com o nome da coluna em cima
(em duas colunas no celular, em cinco no tablet), os títulos viram os botões de **Ordenar por** e os filtros ficam todos, com o
nome em cima. A troca é medida com os dados de verdade (um nome comprido ou um valor alto contam), e não pela largura da tela.
Os **Próximos dias** também mostram todos os dias da escala em qualquer tela.

**As colunas da tabela.** O botão **Colunas**, no alto da tabela dos relógios da página Hoje, abre uma lista com todas as colunas:
marque as que quer ver e ponha na ordem com **▲** e **▼**; **Salvar colunas** vale para a coleção (cabeçalho, filtros, linhas e
rodapé seguem a lista, e a coluna escondida perde a ordenação e o filtro que tinha), e **Herdar** volta a valer a lista do nível
de cima. A coluna **Relógio** não se esconde. A mesma escolha existe em três níveis, como as outras opções: o **padrão do
sistema** (a aba Sistema da Configuração), a **preferência do usuário** (a aba Minhas coleções da Configuração, para as coleções de que é dono) e a **escolha da
coleção** (Configuração, ou o botão Colunas); o mais específico vale, vazio herda, e sem escolha em nenhum nível aparecem as de
sempre, na ordem de sempre, e as suas que você marcou como **Aparece na tabela sem ninguém escolher** (veja **Colunas suas**). Pela API: a opção `colunas_hoje` (as chaves separadas por vírgula, na ordem que você quer, ex.
`nome,uso,marca`) em `config/salvar`, em `conta/alterar` (`opcoes[colunas_hoje]`) e em `config/salvar` do master
(`padroes[colunas_hoje]`); o `recurso=hoje` traz `colunas` (todas, as que valem primeiro, com `chave`, `titulo`, `visivel`,
`posicao` e `fixa`), `colunas_escolha`, `colunas_herdado` e `colunas_origem_herdado`.

**O tempo de uso.** A coluna **Tempo de uso**, logo depois da **Última vez usado**, mostra quanto o relógio já ficou no pulso, somando
todas as sessões do pulso (duas abertas juntas contam uma vez só, a que está aberta conta até agora, e o que ainda nem começou não
conta), por extenso em dias, horas, minutos e segundos, só com as partes que não são zero: *1d 4h 30m*, *13h 30m*, *30m*, *1m 5s*
(24 horas viram um dia; quem nunca foi ao pulso mostra *—*). Ordena pelos segundos (os sem uso por último) e filtra por *Nunca
usado*, *até 1 hora*, *de 1 hora a 1 dia*, *de 1 a 7 dias* e *mais de 7 dias*. Nos **Totais**, um total pode ir embaixo dessa coluna,
com a variável `tempo_de_uso` (em segundos: `SOMA(tempo_de_uso)`, `MEDIA(tempo_de_uso)`) e o formato **Tempo** (`duracao`), que
escreve os segundos assim (*2d 9h 14m*). Pela API, cada relógio de `recurso=hoje` traz `uso` (segundos) e `uso_texto`.

**Colunas suas (o construtor de colunas).** Toda coluna da tabela mora em **Cadastros › Colunas**: as 14 de sempre já estão lá, como **colunas do sistema** (o desenho delas é pronto, então só mudam de lugar, com as setas **↑** e **↓**, e de aparecer de início; não se excluem, e a **Relógio** aparece sempre), e nada nasce fora do cadastro: uma coleção nova já nasce com elas. Além das de sempre, você monta as colunas que quiser ali mesmo,
como quem monta um `SELECT`: escolhe **de onde vem** o valor, **a função** que junta os registros do relógio e **como ele
aparece**. No modo **guiado** são três escolhas: a **fonte** (a própria tabela dos relógios, um **campo do cadastro** dos
relógios ou uma **tabela do banco ligada ao relógio**: os lançamentos, os serviços, as manutenções, as medições do timegrapher, os
testes de reserva, os documentos, o plano e as fotos), o **campo** (cada um aparece com a descrição do que guarda, e o sistema
sabe o tipo: inteiro, decimal, data...) e a **função**: **Soma**, **Média**, **Menor** (ou mais antigo), **Maior** (ou mais recente)
e **Contagem** (só as que o tipo aceita: de uma data, só menor, maior e contagem), como o `SUM`, o `AVG`, o `MIN`, o `MAX` e o `COUNT`
de um `SELECT ... GROUP BY relógio`. Exemplos: a **soma da mão de obra** dos serviços de cada relógio, a **média da marcha** das
medições do timegrapher, a **data do último serviço**, **quantos documentos** o relógio tem. No modo **expert** você escreve a
expressão (a mesma dos relatórios e dos totais: os campos, as fórmulas, as colunas da tabela, `SE`, `DIAS_DESDE`..., e as variáveis
`fonte_<tabela>_<campo>_<função>`, como `fonte_servico_mao_de_obra_soma / fonte_timegrapher_id_conta`), e dá para misturar fontes. Nos dois
modos a expressão fica gravada e o **Testar num relógio** mostra o valor antes de criar.

O **formato** é o tradutor do valor: **Número**, **Inteiro**, **Com 2 casas**, **Dinheiro**, **Porcentagem**, **Data**, **Dias**,
**Tempo** (*1d 4h 30m*) ou **Texto**; com **Casas decimais** (de 0 a 6; vazio, o padrão do formato) e, no dinheiro, o **Símbolo da moeda**
(*R$*, *US$*, *€*...). Vazio, o formato é o que combina com a fonte (uma data sai como data, uma contagem como inteiro, a soma de reais como
dinheiro). A coluna ganha o **nome** que você der, e a chave `c_<identificador>` (o identificador, de até 18 letras, sai do nome e não muda depois):
ela entra no botão **Colunas** e nas três abas da Configuração como qualquer outra, com cabeçalho, **busca no texto** e
**ordem por número** (os vazios por último). Só as colunas que aparecem são calculadas. Marque **Aparece na tabela sem ninguém
escolher** para ela valer de início. As colunas ficam na ordem do cadastro (**↑** e **↓**), valem para as coleções que usam a árvore
e saem da escolha quando você as exclui. No painel do botão **Colunas** há o link **Criar ou editar colunas**, que leva direto a esta aba. Pela API: `recurso=colunas` (a lista, o **dicionário de fontes** e o teste) e, na escrita,
`salvar`, `subir`, `descer` e `excluir`; o `recurso=hoje` traz o valor de cada uma em `relogios[].colunas_extras`.

**O menu** junta as páginas por assunto: **Hoje**, **Avisos** e **Hora certa** soltos (os de todo dia); **Rodízio**
(Plano, Modos de rodízio, Critérios de escolha, Simulador, Ajustes do rodízio), **Coleção** (Galeria, Ficha, Manutenção, Vistorias, Acessórios, Winders, Programas, Movimentos, Desejos, Estatísticas, Totais, Grupos), **Relatórios**, **Configuração**
(Configuração, Minhas coleções, só para o dono, e Cadastros), **Sistema** (Execuções do cron e, só para o master, Sistema e Usuários) e **Conta** (Minha conta, Aprovações), cada grupo
com a setinha que abre a lista dele num clique (outro clique, um clique fora ou o Esc fecha); e **Ajuda**. O grupo da página
aberta fica sublinhado. No celular, o menu recolhido abre com os grupos já abertos, cada um com o nome em cima. Aberto, ele nunca passa da altura da tela:
rola por dentro até o último item (o idioma), e a página de trás fica parada. O menu tem,
à direita, o que é de quem entrou: o **seletor da coleção** (com mais de uma; as dos outros com o nome do dono),
**Aprovações (N)** quando há pedidos ou convites esperando, **Demo: N dias** na conta de demonstração e o idioma. O master
vendo o sistema como outra pessoa vê uma faixa no alto, **Vendo como...**, com o botão para voltar.

**O estado de cada relógio** diz onde ele está agora: **Em uso** (verde, no pulso), o nome da sessão aberta quando ele está
noutro lugar, como **No sol**, **No winder** ou **No carregador** (laranja), **Em repouso** (vermelho, guardado) e
**Inativo** (cinza, fora do rodízio e guardado) ou **Emprestado** (cinza: com outra pessoa). O filtro **Estado** traz cada um deles. No painel, o estado vem com o
desde quando (*"No sol desde 09:12"*). Qualquer tipo de lançamento do formato sessão que você cadastrar entra aqui pelo nome.

**As explicações.** O que explica uma página não fica no meio dela, empurrando os campos: fica numa **gaveta** que desliza
da direita. O **ⓘ** ao lado de um rótulo ou de um título abre a gaveta já na explicação dele; o botão **Explicações**, no
título da página, abre todas. Na gaveta, a **busca** no alto filtra as explicações, e ela fecha no **×**, no **Esc** ou num
clique fora. O **Onde se muda cada coisa** dos Cadastros, dos Winders, dos Programas, dos Movimentos, dos Acessórios, dos
Grupos, dos Avisos, dos Modos de rodízio, dos Critérios de escolha e do **Editar cadastro** do relógio é uma delas: uma
tabela que diz o que se muda ali e o que se muda noutra página, com o link para ela (o valor de um campo num relógio, no
Editar cadastro; o nome, o tipo e os valores possíveis do campo, em **Cadastros › Campos**; os grupos, em **Coleção ›
Grupos**; e assim por diante). Na Hoje, a gaveta traz também as explicações do painel do relógio aberto.

**Separado pelo Vale para.** Em **Cadastros › Campos**, **Tipos de lançamento** e **Fórmulas**, as linhas vêm em subtelas
que recolhem, uma por **Vale para**: todos os relógios juntos na primeira, depois cada grupo na ordem da árvore (e, nos
campos, os acessórios por tipo, os winders e as posições dos winders). Na fórmula, o Vale para é a versão dela para aquele
ponto da árvore. A subtela fechada também fica fechada naquele aparelho.

No computador, todas as páginas usam a largura toda da janela, com uma margem mínima dos lados, como a página Hoje; só a
**Ajuda** e o **Passaporte**, que são folhas de leitura, ficam numa coluna no meio.

| Página | Para que serve |
|---|---|
| **Hoje** (`index.php`) | A tela principal. Mostra no alto o relógio do dia (ou, conforme a Configuração, o que está no pulso agora; com o botão **Sem relógio hoje**, e, num dia livre, **Hoje sem relógio** com o **escolher…**), os avisos de hoje (atrasados e em breve) com o botão que resolve cada um, os próximos dias do plano (de "Mostrar até" em "Mostrar até" dias, com as páginas embaixo) e o modo de rodízio, que se troca ali mesmo (com **Apagar um período** e **Apagar tudo**) (e, nele, o **Rodízio manual**: os relógios de um período, dia a dia; veja [O rodízio manual](#o-rodízio-manual)). Abaixo fica a tabela da coleção, com filtros e ordenação por tipo, estado, carga, última vez usado, próxima manutenção, data e valor da compra, e no rodapé os totais de cada coluna, em tabelinhas alinhadas, contando só os relógios que o filtro deixa (veja [Os totais](#os-totais)), com **Ver todos os totais**. Clicar num relógio abre o **painel** dele: ao lado da lista ou numa janela flutuante grande, como estiver na Configuração (**Abrir o relógio na página Hoje**). Em cima da tabela, as **abas** por situação (na coleção, emprestado, desejado, vendido...): veja [As abas e as saídas da coleção](#as-abas-e-as-saídas-da-coleção). |
| **Plano** (`plano.php`) | O plano inteiro, de hoje até o fim (na escala inteligente, um ou dois anos), mês a mês: o relógio de cada dia, o lembrete e o **trocar por…**. Filtra por período (30 dias, 90, um ano, dois, tudo) e por relógio; o dia a dia vem de "Mostrar até" em "Mostrar até" dias (a Configuração), com as páginas embaixo (**<**, os números, **>**); e mostra quantos dias cada relógio tem no período, a porcentagem e o próximo dia dele. Para escolher os relógios de um período, dia a dia, ela leva ao **Rodízio manual** (na página Hoje). No rodapé, **Apagar a programação**: **Apagar um período** (os dias saem e o modo monta de novo) e **Apagar tudo** (veja [Apagar a programação](#apagar-a-programação)). |
| **Painel / Ficha** (`ficha.php`) | Tudo sobre um relógio: no alto, embaixo do nome, o atalho **Pulso** (o botão **Pôr** ou **Tirar**); depois, quadros alinhados numa grade (cada quadro com o rótulo de cada informação à esquerda e o valor à direita): foto, estado agora (*"Em repouso desde 21:40"*, *"No sol desde 09:12"*), carga, nota com a conta, próxima entrada no plano, previsão da bateria, o gasto da bateria no pulso e fora (o medido e o do cadastro), as últimas leituras, a linha do tempo recente, o quadro **Compra** (o valor pago, a loja, a garantia e o **custo por uso**: o valor pago dividido pelos dias de uso), o quadro **Documentos** (quantos em cada categoria, e o link para a página Documentos), o quadro **Marcar** e o cadastro completo, editável (com a **Situação na coleção**). Num relógio **Desejado**, no lugar dos quadros do dia a dia, o quadro **Desejo** (a marca, a referência, o preço-alvo, a prioridade e o link) e os documentos; num emprestado, vendido ou arquivado, a marca da situação ao lado do estado. Na página da ficha, o seletor traz os relógios da coleção e, separados, os de **Fora da coleção**. O **Marcar** é um menu só, *O que você quer marcar?*: pôr ou tirar do pulso, do winder, do sol ou do carregador, corda, troca de pilha, leitura de carga, um período que já passou ou corrigir uma marcação; embaixo aparecem só os campos daquilo. No painel da página Hoje aberto ao lado da lista, **Abrir a ficha ↗** (ao lado do nome) abre a ficha numa aba nova (na janela flutuante e no celular, que já mostram o relógio grande, o botão não aparece); o **Editar cadastro** fica logo embaixo da foto, antes dos quadros. Os quadros ficam em seções do mesmo assunto, uma embaixo da outra: **Uso e rodízio** (agora, rodízio, manutenções e o Marcar), **Carga e autonomia** (previsão, gasto da bateria, autonomia e o gráfico da carga), **Precisão e marcha** (só nos tradicionais com o teste), **Cadastro e documentos** (compra, documentos, acessórios e os dados do relógio) e **Linha do tempo** (o histórico); os botões no alto, um por seção, levam direto a cada uma, sem rolar procurando. Pelo menu, **Coleção › Ficha** abre a ficha do primeiro relógio, e o seletor no alto troca de relógio. O quadro **Serviços e diagnósticos** (na seção Cadastro e documentos) guarda as revisões, os testes de estanqueidade, as peças e o custo (veja [Os serviços e diagnósticos](#os-serviços-e-diagnósticos)). A observação comprida (e o texto comprido dos campos nos dados) aparece só no começo, com o **+** que mostra o resto e o **−** que recolhe. |
| **Desejos** (`desejos.php`) | A **lista de desejos**: os relógios desejados, da prioridade mais alta para a mais baixa, cada um com a foto, a marca e a referência, a prioridade, o preço-alvo, o grupo, o link da página dele e o botão **Comprei** (põe na coleção e abre a ficha, para preencher a compra), com a soma dos preços-alvo; e os botões **Novo desejo** e **Os que saíram da coleção** (as abas da página Hoje). A mesma lista aparece na aba **Desejado** da página Hoje. Veja [A lista de desejos](#a-lista-de-desejos). |
| **Estatísticas** (`estatisticas.php`) | O uso da coleção num período (**De**, **Até**; os atalhos 30 dias, 90 dias, 1 ano e desde o começo; padrão: os últimos 90 dias): o resumo (dias com relógio no pulso, horas no pulso e por dia, relógios usados e sem uso, o custo por uso médio e o valor da coleção, o mais e o menos usado); **Cada relógio**, do mais usado ao menos usado: dias de uso, horas, a parte de cada um (com a barra), o custo por uso, há quantos dias não vai ao pulso e a tendência (↑ usando mais, ↓ usando menos, → estável: a segunda metade do período comparada com a primeira); os gráficos **Por dia da semana** e **Por mês** (as horas no pulso); e **A coleção**: os relógios divididos por grupo, marca, ano da compra, situação e cada campo de lista (como o Estilo), com quantos, a parte e as horas de cada parte. Pela API: `recurso=estatisticas`. |
| **Totais** (`totais.php`, menu **Coleção**) | A página de totais: os totais marcados para ela (a aba **Totais** dos Cadastros), cada um num quadro, estreito ou largo, na ordem do cadastro: a tabelinha com a linha de total, o número, ou o relógio com o valor. Abre pelo **Ver todos os totais** embaixo da tabela da página Hoje, com o mesmo filtro (*Contando 12 de 17 relógios*, com **Contar todos**), ou pelo menu, com todos. Pela API: `recurso=totais&parte=pagina`. Veja [Os totais](#os-totais). |
| **Acessórios** (`acessorios.php`) | As pulseiras, caixas, estojos, ferramentas, carregadores, peças e o que mais for: a lista (o nome, o tipo, o relógio de que ele é, ou *solto*, e a observação), com o filtro **Relógio** (todos, os soltos ou os de um relógio; o quadro **Acessórios** do painel abre já filtrada), **Editar** e **Excluir** em cada um, e embaixo o cadastro (**Novo acessório**: nome, tipo, relógio ou *solto (serve a vários)*, os campos do tipo e observação). Cada um mostra os **Dados** (os campos do tipo dele) e onde ele **Serve** (veja [A construção e os acessórios](#a-construção-e-os-acessórios)). Excluir um relógio deixa os acessórios dele soltos. Pela API: `recurso=acessorios` (a lista) e a escrita `acessorios` (`salvar`, `excluir`). |
| **Manutenção** (`manutencao.php`, menu **Coleção**) | O relógio na oficina, da ida à volta, em quatro abas: **Em manutenção** (os que estão na oficina agora, com a situação, a previsão e o aviso; o menu para mudar a situação; **Cadastrar uma manutenção**, que manda o relógio, e, editando uma, a história), **Manutenções** (todas, com os filtros e o custo), **Oficinas** (com os contatos) e **Listas** (as situações, os tipos de serviço, os resultados da estanqueidade, os tipos de oficina e de contato). Veja [A manutenção](#a-manutenção). |
| **Vistorias** (`vistorias.php`, menu **Coleção**) | Os relógios com a vistoria periódica vencendo até um dia (os atrasados sempre; **Todos** mostra todos), com o vencimento e a última vistoria: os atrasados e os de hoje vêm marcados, e **Registrar as vistorias** grava todos de uma vez (o dia é opcional; vazio, agora). Desligada, diz por quê. Veja [A vistoria periódica](#a-vistoria-periódica). |
| **Winders** (`winders.php`) | Os winders e as posições de cada um: um cartão por winder, com o **desenho** dele (um berço por posição, com a foto do relógio que está nela e o anel da carga), os dados e a tabela das posições, editável na linha (o **programa**, um campo por coluna; o **Relógio**, com **— nenhum —** para tirar e os relógios para pôr ou trocar; a **carga**, **quanto cada hora dá** e quando **enche**; o **Salvar**), **Editar** a posição (o nome, a ordem, ligada), **Nova posição**, **Editar o winder** e **Excluir o winder**; embaixo, o cadastro (**Novo winder**: o nome, quantas posições ele já ganha, os campos do winder e a observação) e o da posição (o nome, a ordem, ligada, o programa). Veja [Os winders](#os-winders). Pela API: `recurso=winders` e as escritas `winders` e `winder_posicoes`. |
| **Galeria** (`galeria.php`) | A coleção em fotos, por grupo: cada relógio com a foto (o link da ficha), o nome, a marca e a referência, o ano e o valor da compra e os dias de uso; no alto, quantos, o valor somado e quantos têm foto. Em cima, as **abas** por situação (as mesmas da página Hoje) e, no fim, **Todos** (com a marca da situação de quem não está na coleção). **Imprimir**: no papel, quatro por linha, sem o menu nem as abas. Pela API: `recurso=galeria` (`aba=` a situação, `principal` ou `todos`). |
| **Passaporte** (`passaporte.php`) | A ficha de um relógio para imprimir ou guardar em PDF (o botão **Passaporte** no quadro Documentos do painel): a foto, o nome, a marca e a referência, o grupo e a situação; a **Compra**; o **Uso** (a primeira e a última vez no pulso, as horas no pulso, os dias de uso e o custo por uso); o **Cadastro** preenchido; as **Manutenções** (cada tipo de marcação, quantas vezes e a última; as revisões e trocas de pilha); os **Acessórios**; os **Documentos**; e os **Próximos avisos**. **Imprimir**: no papel saem só os dados. Pela API: `recurso=passaporte`. Com algum serviço, também os **Serviços e diagnósticos** (a oficina, o custo, a estanqueidade e a marcha antes e depois). |
| **Relatórios** (`relatorios.php`) | A porta única dos relatórios: o menu com todos (por grupo), os campos do escolhido (o relógio, o período, as opções) e **Gerar o relatório**; o relatório na tela, no papel (**Imprimir**) e numa planilha (**Baixar a planilha (CSV)**). Veja [Os relatórios](#os-relatórios). |
| **Hora certa** (`hora.php`) | A hora do servidor para acertar os relógios, no seu fuso horário: o relógio escolhido na Configuração (**Relógio da Hora certa**): o analógico (caixa de aço, mostrador claro com os índices, os numerais 12, 6 e 9, a janela da data no 3, ponteiros em lança com faixa luminosa e o dos segundos vermelho com contrapeso), o digital (uma caixa escura com visor de cristal líquido: o dia da semana e a data, a hora grande com os "88:88:88" apagados atrás, o UTC e a fase da lua), o anadigi (o visor digital dentro do mostrador analógico) ou os dois, um ao lado do outro; andam segundo a segundo, acertados pela API (descontando o tempo do pedido; embaixo, quanto o relógio do aparelho está adiantado ou atrasado), com a data por extenso, a hora UTC e o fuso (e de onde ele veio); os quadros **Fuso e UTC** (o fuso, o deslocamento, a hora Zulu, a letra militar do fuso, como *P (Papa)*, e o grupo data-hora, *131433P OCT 26*), **Calendário** (dia do ano, semana ISO, trimestre, dia juliano, Unix) e **Lua** (a fase, a idade, a parte iluminada e as próximas cheia e nova, pelo ciclo médio: pode errar por um dia); e **Como acertar**. Lê a API de novo a cada minuto. Pela API: `recurso=hora_certa`. |
| **Documentos** (`documentos.php`) | Os documentos de um relógio (ou de todos), aberta pela ficha: o envio de vários arquivos, uma aba por categoria, a galeria das fotos em tela cheia com apresentação, os vídeos em sequência na ordem escolhida, o visualizador de PDF, o resumo da NF-e do XML, e o download do resto. Veja [Os documentos do relógio](#os-documentos-do-relógio). |
| **Histórico** (`historico.php`) | A linha do tempo de um relógio: em uso pelo rodízio, em uso fora do plano (no pulso sem ser o relógio do dia), no winder, no sol, em repouso, e cada corda, carga e troca de pilha. Mostra quanto tempo e que porcentagem ficou em cada estado, com filtro de período e de estado. |
| **Avisos** (`avisos.php`) | Tudo o que o sistema lembra, num lugar só: o quadro **Ajustes dos avisos** (o Encostado e a vistoria, nas abas de nível), os **avisos dos relógios** (o cadastro: a fórmula da data, a antecedência, o texto, o lançamento que resolve, *na hora*...), os **lembretes** (os eventos personalizados, com hora e repetição) e **Para onde vão** (os destinos das mensagens e as agendas, com os links das páginas deles). Veja [Mensagens e agendas](#mensagens-e-agendas). |
| **Configuração** (`configuracao.php`) | As opções da coleção (a rotina do dia, os limites e as contas, as telas, o idioma), nas abas **Esta coleção**, **Minhas coleções** (o dono) e **Sistema** (o master), o resumo dos avisos, dos lembretes e das mensagens (com o caminho para a página **Avisos**) e o botão que aplica as migrações do banco. Veja [A Configuração, opção por opção](#a-configuração-opção-por-opção). |
| **Destinos** (`destinos.php`, aba de **Avisos › Para onde vão**) | Para onde vão as mensagens da coleção: cada webhook, Telegram, e-mail (com o servidor por que sai) ou Web Push, com a mensagem, o idioma, a foto do relógio, **Para quem**, o que recebe, os **Campos** (o cadastro do que vai em cada envio, com o limite de cada um), as **Regras do arquivo**, os testes e como sai hoje (com a **Prévia do envio**). Veja [Mensagens e agendas](#mensagens-e-agendas). |
| **Calendários** (`agendas.php`, aba de **Avisos › Para onde vão**) | As agendas da coleção (Google, CalDAV, Outlook, link ICS), com o modelo do evento, o que recebe, a sincronização, o evento de teste e o que tem de estar nela agora. |
| **Servidores de e-mail** (`servidores_email.php`, aba de **Avisos › Para onde vão**) | Os seus servidores de e-mail, quantos quiser, um deles o padrão, cada um com o teste da conexão e o e-mail de teste. |
| **O que vai para onde** (`para_onde.php`, aba de **Avisos › Para onde vão**) | A tabela dos tipos de mensagem pelos destinos e calendários, um clique em cada casa, e a foto do relógio de cada destino. |
| **Modos de rodízio** (`modos.php`, menu **Rodízio**) | Os modos de rodízio: a tabela (o modo ativo marcado, o tipo, o critério, as semanas e de onde escolhe) com **Editar**, **Ativar** e **Excluir**, e o formulário de um modo, com a tela do tipo dele: o nome e o tipo; de onde escolher (por trecho ou por dia da semana), o período da escala ou o roteiro escrito à mão com **Testar em todos os relógios**; as semanas à frente (com a lista das semanas); o critério de escolha e o ciclo; e, nos tipos prontos, o roteiro gerado (só leitura, com **copiar este roteiro** para um Personalizado). Veja [Os modos de rodízio](#os-modos-de-rodízio). |
| **Simulador** (`simulador.php`, menu **Rodízio**) | Compara cenários (um modo com a forma, o ciclo, as semanas, os dias da escala, a garantia e os relógios do sorteio que você quiser) no mesmo período, sem gravar nada: a comparação com o melhor de cada medida, os dias lado a lado e cada relógio. **Aplicar este** grava o escolhido igual ao simulado. Veja [O simulador](#o-simulador). |
| **Ajustes do rodízio** (`rodizio.php`, menu **Rodízio**) | As opções do rodízio (o rodízio ligado, o relógio de ontem, a folga, a troca no próprio dia, a semana e a escala, o sorteio e a garantia), nas mesmas três abas da Configuração. Veja [Ajustes do rodízio](#ajustes-do-rodízio). |
| **Critérios** (`criterios.php`) | Os conjuntos de critérios por lugar (todos os relógios, um grupo ou um relógio), com parâmetros, subparâmetros, faixas e a nota de cada relógio com a conta aberta. Tem **Restaurar os critérios iniciais**. |
| **Grupos** (`grupos.php`) | A árvore: criar, renomear, mover, ordenar, excluir (o que era do grupo passa para o de cima) e escolher o grupo de cada relógio. |
| **Cadastros** (`cadastros.php`) | Campos, tipos de lançamento, fórmulas (com o **Testar**), os totais (a aba **Totais**: veja [Os totais](#os-totais)), as colunas da tabela dos relógios (a aba **Colunas**: veja **Colunas suas**, em A mesma informação em todos os tamanhos), os calibres (a aba **Calibres**: veja [Os calibres](#os-calibres)), as marcas (a aba **Marcas**: veja [As marcas](#as-marcas)), os relatórios cadastrados (a aba **Relatórios**: veja [Os relatórios cadastrados](#os-relatórios-cadastrados)), as divisórias da ficha (a aba **Divisórias**: veja [As divisórias da ficha](#as-divisórias-da-ficha)), as unidades (a aba **Unidades**: veja [As unidades](#as-unidades)) e as categorias de documentos: tudo o que o sistema usa e que não é código (os avisos ficam na página **Avisos**, e os modos de rodízio, na **Modos de rodízio**). |
| **Sistema** (`sistema.php`, só o master) | O que é do sistema inteiro: o endereço e o cron, as senhas, os **Parâmetros de operação** (o que antes só mudava no `config.php`, e a aprovação do UPDATE e do DELETE pelo SQL), a situação do cron, os sorteios, o servidor de e-mail (com o teste), a **Cópia de segurança** (as cópias da pasta, com **Baixar** e **Restaurar**, e o **Fazer uma cópia agora**) e o **Banco de dados (SQL)** (um comando por vez, com o resultado e o registro; veja [O SQL pela API](#o-sql-pela-api)). Veja [Sistema (só o master)](#sistema-só-o-master). |
| **Execuções do cron** (`execucoes.php`) | O que o cron fez a cada rodada, quanto tempo levou e os erros, com filtros. |
| **Minha conta** (`conta.php`, menu **Conta › Minha conta**) | As coleções que você vê (abrir, criar, renomear, excluir, sair), as suas árvores de grupos (copiar, renomear, excluir), pedir acesso à coleção de alguém (pelo código que o dono passou), os seus dados (o seu código, o e-mail, o idioma, o modo da interface, a senha), o **aplicativo no celular** (lembrar este aparelho, instalar, os aparelhos lembrados), os **tokens de API** (para os seus scripts), as **notificações neste aparelho** (o Web Push), o **envio dos seus e-mails** (pelo servidor do sistema ou pelo seu: o Gmail, o Outlook) e excluir a conta. Veja [Várias pessoas](#várias-pessoas-contas-coleções-e-acesso) e [O aplicativo no celular](#o-aplicativo-no-celular). |
| **Aprovações** (`aprovacoes.php`) | Os pedidos de acesso às suas coleções (aprovar, recusar), os convites que membros fizeram e esperam você, **Convidar** (por e-mail), os convites que você fez e quem vê as suas coleções (tirar o acesso). O menu mostra **Aprovações (N)** quando há algo esperando. |
| **Usuários** (`usuarios.php`, só o master) | O painel das contas: cada uma com o que tem e as ações (ver como, tornar oficial, prorrogar, bloquear, alterar, trocar a senha, transferir uma coleção, dar acesso, excluir) e criar uma conta. |
| **Criar conta** (`cadastro.php`, sem login) | O cadastro aberto: a conta nova (com uma coleção, ou pedindo acesso), o convite que chegou por e-mail e o **Esqueci a senha**. |
| **Ajuda** (`ajuda.php`) | Este guia dentro do sistema: a ideia central, como funciona, o cadastro de cada relógio campo por campo, os avisos de carga, as telas e as perguntas frequentes (as mesmas seções deste README, lidas dele; a API devolve o mesmo texto em `recurso=manual`). |

### Os relatórios

A página **Relatórios** (no menu, depois da **Coleção**) é a porta única de todo relatório do sistema: um menu com os
relatórios, por grupo, os campos do escolhido (o relógio, o período, as opções) e **Gerar o relatório**. O relatório sai
na tela e pronto para o papel (**Imprimir**; o "Salvar como PDF" do navegador guarda o arquivo) e numa planilha (**Baixar
a planilha (CSV)**, que o Excel e o LibreOffice abrem com os acentos). O endereço guarda a escolha
(`relatorios.php?tipo=servicos&relogio=3`): o link abre o relatório já gerado, e as outras telas apontam para ele (o
**Relatório** do histórico, das estatísticas, do plano, dos avisos, dos desejos, dos acessórios e da galeria, e dos
quadros de serviços, precisão e timegrapher do painel).

| Grupo | Relatório | O que traz |
|---|---|---|
| Coleção | **Inventário da coleção** | os relógios (só os da coleção, ou todos), com o grupo, a marca, a referência, a situação, o ano e o valor da compra e os dias de uso; o valor somado |
| Coleção | **Passaporte do relógio** | a ficha inteira de um relógio: quem ele é, a compra, o uso, o cadastro, as manutenções, os serviços, o declarado, medido e estimado, os testes da reserva, o timegrapher, os acessórios, os documentos e os próximos avisos |
| Coleção | **Custos da coleção** | o valor pago, os serviços (quantos e quanto), o total, os dias de uso e o custo de cada uso, por relógio e somados |
| Coleção | **Lista de desejos** | os desejados por prioridade, com o preço-alvo e o link, a soma dos preços, e os que saíram da coleção |
| Coleção | **Saídas da coleção** | os emprestados e os que saíram (vendidos, presenteados, arquivados...): quando, para quem, o recebido, o pago, os serviços, o resultado, o tempo na coleção e os dias de uso; as somas por situação; e o histórico das saídas que terminaram |
| Coleção | **Acessórios** | os acessórios de cada relógio e os soltos, com os dados e onde cada um serve, e quantos de cada tipo |
| Coleção | **Documentos** | os documentos de cada relógio e calibre, com a categoria, a data, o arquivo e o tamanho |
| Uso e rodízio | **Linha do tempo** | o que cada relógio fez no período, trecho a trecho, e o tempo em cada estado |
| Uso e rodízio | **Uso no período** | as estatísticas: dias com relógio, horas, o mais e o menos usado, cada relógio, por dia da semana e por mês |
| Uso e rodízio | **Plano do rodízio** | o relógio de cada dia, com o motivo, e quantos dias cada um tem |
| Uso e rodízio | **Avisos** | os avisos de agora, do atrasado ao mais distante, e quantos de cada situação |
| Uso e rodízio | **Notas dos critérios** | a ordem dos relógios pela nota e a conta de cada um, parâmetro por parâmetro |
| Manutenção e precisão | **Serviços e diagnósticos** | cada serviço no período, com o relógio, a oficina, as peças, o custo, a estanqueidade e a marcha antes e depois; o custo somado e por tipo |
| Manutenção e precisão | **Em manutenção, por oficina** | os relógios na oficina agora, por oficina, com a situação, a previsão, o orçamento e os contatos |
| Manutenção e precisão | **Manutenções no período** | cada manutenção do período: o relógio, a oficina, o tipo, a situação, o envio, a volta, os dias e o custo |
| Manutenção e precisão | **Gasto por oficina** | quanto cada oficina custou no período, quantas manutenções e os dias na oficina |
| Manutenção e precisão | **Precisão e marcha** | a marcha de cada relógio; com um relógio, a conta inteira e cada intervalo medido |
| Manutenção e precisão | **Timegrapher** | as medições; com um relógio, também a última sessão |
| Manutenção e precisão | **Reserva medida** | os testes da reserva e as observações da energia |
| Manutenção e precisão | **Calibres** | os calibres, o fabricante, os relógios e os documentos de cada um |
| Sistema | **Totais** | os totais da página de totais, cada um com o resultado |
| Sistema | **Execuções do cron** | as últimas execuções: quando, quanto tempo levou e o que fez |
| Meus relatórios | os que você cadastrou | a tabela que você montou: as colunas, o filtro, a ordem, as partes do agrupamento e o rodapé (veja [Os relatórios cadastrados](#os-relatórios-cadastrados)) |

Quem monta é a API (`recurso=relatorios`): sem `tipo`, o catálogo (cada relatório com o grupo, o nome, a descrição e os
parâmetros, e os relógios); com `tipo` e os parâmetros dele, o relatório pronto, num formato só para todos (o título, o
subtítulo, o resumo, as seções em tabela ou em pares, o rodapé), já em texto, no idioma de quem pede; `csv=1` devolve a
planilha. Cada relatório é montado em cima do que a própria API responde à tela (o mesmo recurso, com as mesmas regras de
acesso): ele nunca diz outra coisa que a tela, e quem não vê um relógio não o vê no relatório.

### Os relatórios cadastrados

Quando nenhum relatório pronto traz o que você quer, monte o seu na aba **Relatórios** da página **Cadastros**. Cada
relatório é uma tabela de relógios:

| Parte | O que é | Exemplo |
|---|---|---|
| **Colunas** | até 30; cada uma com o título, a expressão (calculada em cada relógio, como uma fórmula: os campos, as fórmulas, as variáveis da tabela, `SE`, `DIAS_DESDE`...), o formato (texto, número, inteiro, com 2 casas, dinheiro, porcentagem, data ou dias) e a conta do rodapé (soma, média, menor, maior ou quantos têm valor) | `nome`; `valor_compra` em dinheiro, com a soma |
| **Quais relógios** | os da coleção (na coleção e emprestados), os desejados ou todos | os da coleção |
| **Filtro** | a expressão que deixa o relógio entrar (o resultado diferente de 0); vazio: todos | `DIAS_DESDE(ultimo_uso) > 30` |
| **Ordem** | a expressão da ordem, do menor para o maior ou ao contrário; vazio: o nome | `valor_compra`, do maior para o menor |
| **Agrupar por** | a expressão que divide a tabela em partes, uma por valor, cada uma com o seu rodapé | `marca` |
| **Limite** | só as primeiras linhas, depois da ordem; vazio: todas | `10` |

O **Testar** mostra o relatório embaixo do formulário, sem gravar. Gravado, ele aparece na página **Relatórios**, no grupo
**Meus relatórios**, com a impressão e a planilha, como os outros. As funções de total (`SOMA`, `CONTA`...) não valem
numa coluna: a conta do rodapé faz isso. Pela API: `recurso=relatorios`, `acao=salvar` (as colunas em JSON) grava;
`tipo=r<id>` gera; `tipo=avulso` gera uma definição que vem no pedido, sem gravar.

### O modo básico e o avançado

Cada pessoa escolhe em **Minha conta › Seus dados › Modo da interface**:

- **Básico:** o dia a dia. Cadastrar os relógios, marcar o uso, acompanhar a manutenção e escolher um rodízio pronto (na
  Hoje). Saem do menu os **Modos de rodízio**, os **Critérios de escolha**, os **Totais**, os **Grupos**, os **Cadastros** e as
  **Execuções do cron**; e saem das telas as partes técnicas: o *De onde vem a conta* da Previsão, as tabelas das medições
  do gasto e da marcha, o *Calculado agora* dos Dados do relógio, o *ver a conta* da nota e os campos do motor do gasto na
  Configuração.
- **Avançado:** tudo isso, também as fórmulas, os roteiros, os critérios, as simulações e os totais.

O motor é rigorosamente o mesmo nos dois: muda só o que as telas mostram, e quem decide o que fica de fora é a API (o
menu de `recurso=conta&parte=menu` traz `nivel` e `ocultos`). Uma página do avançado aberta pelo endereço continua
funcionando, com uma faixa no alto e o botão **Usar o modo avançado**. Quem já tinha conta continua no avançado; a conta
criada pelo cadastro aberto começa no básico.

### As páginas se atualizam sozinhas

A **Hoje** (com o relógio aberto no painel), a **Ficha**, o **Plano**, os **Totais** e o **Histórico** leem tudo de novo
sozinhos, sem recarregar, no **Intervalo de atualização das páginas** da Configuração (em segundos: de 1 a 86400; 0
desliga; padrão 60): a carga que vai caindo, a autonomia, a última leitura, os avisos, os contadores ("há 2h 10min",
"em 3d"), o relógio do dia, os totais. Todos os valores da página vêm juntos da API, e nada fica meio atualizado; mas a
tela não pisca: só muda o que mudou (um número, um texto, uma linha que entrou ou saiu), e as fotos não são baixadas nem
desenhadas de novo (a foto só muda quando alguém troca a foto). Só com a aba à mostra (voltando a ela, atualiza na hora), sem sair do lugar na página e nunca por
cima de quem está mexendo: com um campo de texto em foco, algo mudado e não gravado num formulário, uma gravação em
andamento ou, na Hoje, o quadro do modo de rodízio aberto, fica para a próxima volta.

### Os idiomas

As telas falam seis línguas: **português** (o original), **inglês**, **chinês** (simplificado), **hindi**, **espanhol** e
**francês**. Cada pessoa escolhe a sua no seletor do fim do menu (PT, EN, 中文, हिं, ES, FR); a escolha fica no navegador
dela (o cookie `lingua`, por um ano) e não muda a das outras. Quem nunca escolheu segue o padrão, e acompanha o padrão
quando ele muda (o cookie gravado sozinho é marcado como automático); só a escolha no seletor prende o idioma. Gravar outro idioma na **Configuração** (o padrão) ou em **Minha conta** (o da conta) solta a escolha do seletor: a página abre de novo no idioma que vale agora. Quem ainda não escolheu vê o **idioma padrão** da instalação
(Configuração); sem padrão, o do navegador (se for um dos seis), senão português. As datas e os números seguem o
idioma: 13/10/2026 e 1.234,56 em português, 10/13/2026 e 1,234.56 em inglês, 2026-10-13 em chinês.

Todo texto passa por uma função, `t("o texto em português")`, no PHP (a API, o cron, os scripts) e no JavaScript das
telas: o português é a chave, e cada idioma tem **um arquivo só**, `textos/<idioma>.php` (`textos/en.php`,
`textos/es.php`...), com o texto em português => a tradução, dividido em partes (`telas`, `api`, e as da documentação). O
PHP carrega o arquivo uma vez e o `t()` vale em todo lugar; as telas recebem a parte `telas` da API (`recurso=textos`),
que também diz o idioma, o locale, os formatos e os idiomas do sistema. Um texto com partes que mudam leva parâmetros,
`t("Excluir {1}?", {1: nome})`, trocados depois da tradução, na ordem que o idioma pedir.

O que falta num idioma sai em português, para nada parar no uso. Para achar o que falta:

- `php testes/textos.php` confere todos os arquivos contra o código, de uma vez, inclusive as mensagens que quase nunca
  aparecem: o arquivo, a parte e o texto que falta (`textos/en.php · telas: falta "Excluir este relógio"`), o que sobrou e
  o parâmetro diferente. Confere também as listas que saem traduzidas no uso, `t(LISTA[...])`: cada nome delas tem de
  estar no código como `tk("...")`, senão sairia em português em todo idioma. O teste de paridade e o GitHub rodam o
  mesmo a cada push.
- Com `define("TEXTOS_ESTRITO", true);` no `config.php` (para quem está traduzindo), a tradução que falta **para com erro**
  na API e no cron (*Falta a tradução em en (textos/en.php): "..."*), e nas telas aparece entre ⟦ ⟧, com o erro no
  console do navegador.

**Para pôr um idioma novo** (o alemão, por exemplo), nada no código muda:

1. Uma linha em `LINGUAS`, no [`textos/funcoes.php`](textos/funcoes.php): o código (`de`), o nome no próprio idioma
   (`Deutsch`), o curto do menu (`DE`), o locale (`de-DE`), a data com e sem o ano (`d.m.Y` e `d.m`, com `d`, `m` e `Y`) e os
   separadores dos números (o decimal `,` e o de milhar `.`). O seletor do menu, a Configuração, a API e o `Accept-Language`
   passam a aceitar o idioma na hora.
2. Os dicionários: `php testes/textos.php --faltam telas > faltam.json` lista os textos (em português) que o idioma ainda
   não tem; traduza num JSON `{"o texto em português": "a tradução", ...}`, mantendo os parâmetros entre chaves, e junte com
   `php testes/textos.php --juntar de telas traducao.json`, que grava o `textos/de.php` na ordem do código (o mesmo para as
   outras partes: `api`, `ajuda`...). Ou escreva direto no `textos/de.php`, copiando o de outro idioma.
3. `php testes/textos.php` tem de terminar sem falta (o teste de paridade confere o mesmo), e
   `LINGUA=de testes/paridade.sh --layout sqlite` confere as telas no idioma novo: textos mais longos podem quebrar um botão.
   Com `TESTE_ESTRITO=1` na frente, o roteiro inteiro do teste (todas as gravações, leituras e rodadas do cron) roda nesse
   idioma em modo estrito, e a tradução que faltar aparece no registro do roteiro.

As mensagens da API (o que cada gravação responde, os erros, os textos das consultas) saem no idioma do pedido; as do cron
(o Telegram, a agenda e o registro das execuções) saem no idioma padrão da instalação. O que fica gravado no banco, como o
motivo de cada dia do plano, fica no idioma de quem gravou.

O cadastro inicial (os grupos, os campos, os tipos de lançamento, as fórmulas, os avisos, os modos, os critérios, as
categorias e as mensagens padrão que vêm na instalação) sai no idioma da instalação: `php instalar.php --lingua=en`, ou a
instalação pela API com `lingua=en`, grava esses nomes em inglês e deixa o inglês como padrão (a parte `cadastro` do
`textos/<idioma>.php`; `testes/textos.php` acha os textos instalando o `schema.sql` num SQLite temporário). Uma instalação
que já existe não muda.

Esta ajuda (as seções do README que a página **Ajuda** mostra) tem a tradução inteira de cada idioma em
`textos/manual/<idioma>.md`, que começa com a origem: `<!-- origem: ... -->`, a marca da versão do original de que ela é a
tradução. `php testes/textos.php --manual` dá o original com a marca do momento, o ponto de partida de uma tradução nova;
quando o README muda, `php testes/textos.php` acusa as traduções que ficaram para trás, e até serem refeitas elas continuam
valendo (no modo estrito, param com erro). Os títulos traduzidos terminam com a âncora do original, `{#a-ideia-central}`, e
os links de uma seção para outra valem em todo idioma. A documentação para quem programa (a ajuda da API, `recurso=ajuda`, e a reconstrução, `recurso=reconstrucao`) sai no idioma do pedido: o português passa por `t()`, e a tradução fica nas partes `ajuda` e `reconstrucao` de `textos/<idioma>.php`.

Os nomes que você cadastra (grupos, campos, tipos de lançamento, avisos, modos, os relógios) ficam como você escreveu.

---

### O fuso horário

Há dois relógios no sistema, e é bom saber qual manda em quê:

- **O relógio da coleção** manda no rodízio: o dia do plano, o relógio do dia, o "só hoje", o horário de uso (o pulso que
  entra e sai sozinho), as rodadas da manhã e da noite do cron, a escala, a garantia de rodízio e as estatísticas por dia.
  É o fuso da coleção (Configuração › Telas, **Fuso horário**); vazio, o do sistema (o `FUSO` do `config.php`, senão o do
  PHP). Não depende de quem está olhando: o plano é um só, por data, para todos os membros.
- **O seu fuso** manda no que você vê e digita: a Hora certa, os lançamentos (o "quando" que você digita e o que o
  histórico mostra), os avisos, as medições. Escolhe-se em **Minha conta › Seus dados**, **Fuso horário**: **O da coleção**
  (o padrão, para quem não escolheu nada), **O do navegador** (o fuso do aparelho em que você entra, que as páginas mandam
  à API; serve para quem viaja) ou um fuso fixo da lista (todos os que o PHP conhece, com o deslocamento de agora:
  *America/Sao Paulo (UTC−03:00)*). A página **Hora certa** diz qual está valendo e de onde veio. O master escolhe o de
  qualquer um em **Usuários**.

No banco, tudo fica no fuso do sistema: a camada do banco converte as datas com hora ao ler e ao gravar, para quem está em
outro fuso. Assim duas pessoas em países diferentes dividem a mesma coleção e cada uma vê cada hora na sua: o pulso posto às
10:00 em Nova York aparece às 11:00 para quem está em São Paulo, e para os dois o relógio do dia é o mesmo. A data sozinha (o
dia do plano, a data da compra) é um dia do calendário, igual em todo fuso.

As mensagens e as agendas têm o fuso de quem recebe: cada destino (Telegram, e-mail, Web Push) e cada agenda tem o seu
**Fuso horário (das horas no texto)**, como já têm o idioma; vazio, o da coleção. Muda só o texto ("chega a 0% às 00:36"); o
instante do evento no calendário já era certo em qualquer fuso (o Google e o Outlook recebem o fuso, o ICS vai em UTC).

Pela API: `recurso=conta` (`acao=alterar`, `fuso=` um nome, `navegador` ou vazio), `recurso=config` (`fuso=`),
`recurso=destinos` e `recurso=agendas` (`fuso=`); em cada resposta da conta, o fuso em vigor, de onde veio e a lista (`fuso`,
`fusos[]`). Um script de quem escolheu "O do navegador" manda `fuso_pedido=` (sem ele, vale o da coleção).
## A API: uma porta só para tudo

O `api.php` é o **único back-end**. As páginas são só a tela: o JavaScript de cada uma chama a API e monta o HTML, sem fazer
conta (os resumos, as porcentagens, os totais e as situações, como o resumo do Plano e a situação do cron, vêm prontos da API;
na tela fica só o que é dela: filtrar, ordenar e somar o que os filtros da tabela deixam à mostra). Por isso,
**tudo o que a tela faz, um script também faz**: automações, atalhos no celular, integração com o Home Assistant, um widget.

A API faz também o que vem antes e em volta das telas: **instala o banco** (`recurso=instalacao`), **cria o primeiro usuário**
(`recurso=usuarios`, pelo token), **importa o sistema anterior** (`recurso=importacao`), o **cadastro aberto** (`recurso=cadastro`,
sem login), as **contas** (`conta`, `colecoes`, `acessos`, `convites`, `pedidos`, `aprovacoes`) e faz o **login das páginas**
(`recurso=entrar`: quando o login cai com a página já aberta, a API pede o usuário e a senha e devolve para a página; ao
abrir, a própria página já pede, antes de mandar qualquer coisa). Os scripts de linha de comando (`instalar.php` e
`importar.php`) são atalhos: chamam as mesmas operações da API. O `senha.php` é a exceção de propósito: troca a senha de uma
conta pelo servidor, sem a regra de força da senha (quem tem o servidor na mão decide), o que a API não faz.

Fora da API fica só o **cron** (`cron.php`, o relógio do sistema: monta o plano, abre e fecha a sessão do dia, manda as
mensagens, sincroniza a agenda, dispara os eventos e cuida das cópias dos documentos), que usa as mesmas funções que a API usa;
o que dá para pedir na hora tem ação na API (o `testar` dos destinos, o `sincronizar` das agendas, o `resortear`...), e o que ele fez
aparece em `recurso=cron`.

**Autenticação:** o login do site (HTTP Basic), um **token pessoal** (criado em **Minha conta**, vale como o seu login), a chave de um **aparelho lembrado** (o cookie do aplicativo no celular) ou o token
do servidor (o `API_TOKEN`, vale como o master), no cabeçalho `X-Api-Token` ou em `?token=...`. **A coleção:** `colecao=<id>`
(sem ele, a do seletor do menu, senão a primeira sua); uma que você não vê responde 404. **Excluir** pede `confirmar=1`: sem
ele, a resposta (409) diz o que sairia junto e nada é apagado.
**Formato:** JSON por padrão, ou XML com `formato=xml`. **Idioma:** `lingua=en` (ou o cabeçalho `Accept-Language`): as
mensagens, a ajuda e a reconstrução saem nesse idioma.

```sh
# tudo o que está no sistema, sem as fotos
curl -u usuario:senha "http://servidor/relojoeiro/api.php?foto=nao"

# o que a página Hoje mostra
curl -H "X-Api-Token: $TOKEN" "http://servidor/relojoeiro/api.php?recurso=hoje"

# os relógios que acabam nas próximas 24 horas, só o nome e quando
curl -u usuario:senha -g "http://servidor/relojoeiro/api.php?recurso=autonomia&f[relogios][acaba_em_segundos][ate]=86400&mostrar[relogios]=nome,acaba_em_datacomtz"

# lançar uma leitura de carga (e medir o gasto); estado=uso ou repouso: como ele estava na hora da leitura (opcional)
curl -u usuario:senha -d recurso=lancamento -d acao=lancar -d relogio_id=10 -d tipo=carga -d valor=68 -d estado=repouso http://servidor/relojoeiro/api.php

# pôr no sol agora... e tirar depois
curl -u usuario:senha -d recurso=lancamento -d acao=iniciar  -d relogio_id=4 -d tipo=sol http://servidor/relojoeiro/api.php
curl -u usuario:senha -d recurso=lancamento -d acao=encerrar -d relogio_id=4 -d tipo=sol http://servidor/relojoeiro/api.php

# testar uma fórmula em dois relógios, sem gravar
curl -u usuario:senha -G "http://servidor/relojoeiro/api.php" -d recurso=calcular --data-urlencode "expressao=energia * 2" -d relogio=10,12
```

**Consultas** (`GET`, com `recurso=`):

| Recurso | Devolve |
|---|---|
| *(nenhum)* | tudo o que está guardado: a árvore, os campos, os tipos de lançamento, as fórmulas, os avisos, os relógios (com os valores, as fórmulas calculadas, os avisos, os lançamentos, a previsão, a foto e os dados dos documentos), as categorias dos documentos, os modos, o plano, a configuração, os eventos, a agenda, os critérios, o cron, os usuários (com o hash da senha: a senha não existe no sistema) e as migrações. `foto=nao` deixa as fotos de fora. |
| `hoje` | o que a página Hoje mostra: o relógio do dia, os avisos, os próximos dias, os modos, a tabela da coleção e os totais dela (quantos relógios, disponíveis, em uso e o valor pago) |
| `ficha` | o que o painel de um relógio mostra (`relogio=<id>`; sem ele, só o cadastro de um relógio novo): agora, carga, nota, previsão, gasto da bateria, quantos documentos em cada categoria, marcações recentes, cadastro |
| `proximos` | os Próximos dias da página Hoje, uma página (`pagina=`, `por_pagina=`; sem ele, o "Mostrar até" da Configuração), com os dias livres no meio |
| `rodizio_manual` | o Rodízio manual: os dias de um período (`de=`, `ate=`) de 7 em 7 (`pagina=`), cada um com o que o plano tem agora e a escolha de partida do seletor (o relógio escolhido à mão, `livre` ou `auto`: Decida por mim), os relógios disponíveis e o critério do Decida por mim |
| `plano` | o plano gravado, dia a dia, com o motivo de cada escolha, o resumo do período como a página Plano mostra (quantos dias cada relógio tem, a porcentagem, o próximo dia, quantos à mão, quem ficou sem dia) e o `dia_a_dia` uma página por vez (`pagina=`, `por_pagina=`, `relogio=`). `de=` e `ate=` (AAAA-MM-DD; sem eles, o plano inteiro) ou `dias=N` (os próximos N dias; `dias=todos`, de hoje até o fim) |
| `avisos` | os avisos de todos os relógios, do mais urgente ao mais distante |
| `previsao` | a previsão da bateria dos relógios com leitura de carga (`relogio=` um id ou vários separados por vírgula; sem ele, todos) |
| `autonomia` | quanto cada relógio dura, em segundos, enxuto para sistemas de fora (`relogio=` um id ou vários; sem ele, todos) |
| `historico` | a linha do tempo de um relógio, com o tempo em cada estado. `relogio=` (um id ou vários; `relogio_id` também vale; sem ele, todos), `de=` e `ate=` (data, ou data e hora: entra o trecho que cruza o período), `estado=` (`rodizio`, `pulso`, `repouso`, `marca` ou um tipo de sessão como `winder` e `sol`; um ou vários; `linha_estado` também vale), `ordem=` (`desc`, o padrão, ou `asc`), `limite=` (padrão 100, máximo 1000) e `pagina=` |
| `criterios` | os conjuntos de critérios e a nota de cada relógio com a conta |
| `eventos`, `destinos`, `agendas`, `para_onde` | os eventos personalizados; os destinos das mensagens, com o que cada um recebe e a prévia de hoje (no webhook, a prévia do pedido), os servidores de e-mail do dono e quem vê a coleção; as agendas, com o que tem de estar em cada uma; O que vai para onde (os tipos de mensagem pelos destinos e agendas, e a foto de cada destino) |
| `ics` | o calendário de uma agenda do tipo link ICS (sem login, pela chave do link) |
| `config`, `cron` | a configuração da coleção (com o resumo dos destinos e das agendas e a situação do cron: nunca rodou, parado ou rodando); as execuções do cron, com o resumo do período. No `cron`: `de=` e `ate=` (data, ou data e hora), `situacao=` (`atividade`, o padrão; `erro`, `nada` ou `todas`), `busca=` (texto no registro), `limite=` (padrão 100, máximo 1000) e `pagina=`; cada um também vale com `cron_` na frente (`cron_de`...) |
| `opcoes` | as opções da coleção de um assunto (`grupo=`: `rotina`, `limites`, `telas`, `rodizio` ou `avisos`; um ou mais, separados por vírgula) nos três níveis: a coleção, o padrão do dono e o do sistema (cada nível com `pode_mudar`), e em cada opção a escolha, o que vale e de onde vem. É o que as páginas Ajustes do rodízio e Avisos leem |
| `sistema` | só o master: o que é do sistema inteiro (o endereço, as rodadas do cron, os parâmetros de operação, a força da senha, a situação do cron, a fonte dos sorteios e o servidor de e-mail do `config.php`). É o que a página Sistema lê |
| `arvore`, `cadastros` | os grupos; tudo o que a página Cadastros mostra |
| `unidades` | as unidades da árvore (a aba **Unidades** dos Cadastros), na ordem das grandezas, cada uma com a conversão em texto e quantos campos, tipos e fórmulas a usam |
| `marcas` | as marcas da árvore (a aba **Marcas** dos Cadastros), cada uma com o país, o site, a observação e os relógios dela |
| `saidas` | as saídas da coleção (os emprestados e os que saíram): de cada uma, o relógio, a situação, as datas, o valor recebido, para quem, a compra, os serviços, o resultado e o tempo na coleção; e as somas das de agora por situação. `relogio=` (o histórico de um), `situacao=`, `abertas=1` (só as de agora) |
| `sugestao` | a Sugestão para agora (o cartão da página Hoje): um relógio para usar agora, fora da escala, pela forma de escolha (`forma`) e pelos tipos (`tipos`) pedidos, com o motivo; `pular` não repete os já sugeridos. Ficam de fora o que está no pulso e o que está com a carga no limite ou abaixo dele (`fora[]` diz por quê). Não grava nada. |
| `simulador` | o simulador de rodízio: sem `cenarios`, o que dá para escolher (os modos e o que cada um deixa mudar, as formas, os relógios ativos, o período padrão); com `cenarios` (o modo e, se quiser, `forma`, `ciclo`, `semanas`, `escala_dias`, `max_sem_uso` e `relogios`), `de`, `ate`, `semente` e `variar`, a simulação de cada um, sem gravar nada, e a comparação |
| `vistorias` | a vistoria periódica: os relógios ativos com o aviso **Vistoria** vencendo até `ate` (AAAA-MM-DD; padrão: daqui a 7 dias; os atrasados sempre) ou todos (`todos=1`), cada um com o vencimento, o estado (`atrasado`, `hoje`, `proxima`) e a última vistoria, e o resumo; desligada, `ativa` falso e o motivo |
| `calcular` | o resultado de uma fórmula (`expressao=`) nos relógios (`relogio=` um id ou vários; sem ele, todos), sem gravar, com as partes da conta; fórmula mal escrita: 400 com os erros |
| `foto` | a foto de um relógio (`relogio=<id>`): a imagem, não JSON |
| `documentos` | os documentos de um relógio (`relogio=<id>`; sem ele, de todos), com as categorias, o resumo da NF-e de cada XML, a pasta e o limite |
| `servicos` | os serviços e diagnósticos (`relogio=<id>`, com o resumo: a resistência declarada, a estanqueidade comprovada, quantos e o custo somado; sem ele, os de todos), com as peças, o custo, a estanqueidade e a marcha antes e depois |
| `manutencao` | a manutenção: as abertas, as manutenções (`relogio`, `oficina`, `de`, `ate`), as oficinas com os contatos, o resumo e as listas da manutenção |
| `oficinas` | as oficinas, com os contatos, e os tipos de oficina e de contato |
| `listas` | as listas que são cadastro (`pagina=cadastros` ou `manutencao`), com o que cada item faz e quantas vezes está em uso |
| `reserva` | a reserva medida (`relogio=<id>`: os testes da reserva do mecânico, as observações da energia, a medida, que é a mediana dos testes, e a tabela declarado, medido e estimado com a confiança; sem ele, os testes e as observações de todos) |
| `timegrapher` | as medições do timegrapher (`relogio=<id>`: a última sessão, com a média de cada grandeza e a diferença entre as posições, as medições e o que a importação do CSV entende; sem ele, as de todos) |
| `winders` | os winders da coleção (a página **Winders**): cada um com os dados, a observação, quantos documentos e as posições, e cada posição com o programa (as voltas por dia, no total e em cada sentido), se está ligada, o relógio que está nela agora (a carga, o que cada hora dá, quando enche, a foto), o lugar fixo (de quem é e se ele está fora) e os avisos de limite da almofada; os campos do winder e da posição, os relógios que podem ir para um winder (com a posição em que estão e se estão no winder sem posição) e os programas para escolher |
| `programas` | os programas dos winders (a página **Programas**): cada um com o tipo de cadastro, a velocidade do berço (ou as voltas por dia do manual), se funciona o dia todo ou em blocos, a sequência, a conta inteira (cada passo, o ciclo, as vezes por dia, o tempo girando, as voltas por dia em cada sentido) e as posições que o usam; os movimentos (a página **Movimentos**) com os programas que usam cada um. `previa=1` com os campos do programa: só a conta, sem gravar |
| `relatorios` | os relatórios, por uma porta só: sem `tipo`, o catálogo (cada relatório com o grupo, o nome, a descrição e os parâmetros, e os relógios); com `tipo` (`colecao`, `passaporte`, `custos`, `desejos`, `saidas`, `acessorios`, `documentos`, `historico`, `estatisticas`, `plano`, `avisos`, `criterios`, `servicos`, `precisao`, `timegrapher`, `reserva`, `calibres`, `totais`, `cron`; os cadastrados, `r<id>`; `avulso`: a definição no pedido, sem gravar) e os parâmetros dele (`relogio`, `de`, `ate`, `posse`, `situacao`), o relatório pronto (título, subtítulo, resumo, seções em tabela ou em pares, rodapé, já em texto); `csv=1`: a planilha. O catálogo traz também os cadastrados (`cadastro`) |
| `sql` | só o master: o banco, o que o SQL pela API aceita agora, as tabelas e o registro das últimas execuções (`limite`); `tabela=`: as colunas dela |
| `documento` | o arquivo de um documento (`id=<id>`): para mostrar (imagem, vídeo, áudio, PDF, texto) ou para baixar (o resto, ou com `baixar=1`); `mini=1` é a miniatura da foto. Atende pedaços (Range), para o vídeo avançar |
| `usuarios`, `migracoes` | o master: o painel das contas, cada uma com o que tem e o hash da senha (para migrar com a mesma senha: veja [Os usuários e as senhas](#os-usuários-e-as-senhas)); os outros, só a própria conta; as migrações que faltam aplicar |
| `conta`, `colecoes`, `aprovacoes` | Minha conta (as coleções, as árvores, os pedidos, os tokens, os aparelhos lembrados, os aparelhos do Web Push, os servidores de e-mail; `parte=menu`: só o do menu); as coleções e as árvores; a página Aprovações |
| `manifest`, `sw` | o aplicativo no celular, sem login: o manifesto (JSON; com o cookie do aparelho lembrado, o `start_url` já entra) e o *service worker* (JavaScript). Veja [O aplicativo no celular](#o-aplicativo-no-celular) |
| `cadastro` | o cadastro aberto, sem login: se está aberto e o convite (`convite=<token>`); nenhuma lista de contas nem de coleções (o pedido de acesso é pelo código que o dono passou) |
| `instalacao` | a situação da instalação: o banco, se está vazio, instalado e em dia, quantos usuários e o próximo passo. Responde também com o banco vazio, pelo token |
| `backup` | a cópia de segurança do banco: se está ligada, se a pasta serve, quantas ficam, a última e as cópias da pasta; `arquivo=` baixa uma |
| `importacao` | o que a importação do sistema anterior usa: o servidor do banco antigo (sem a senha), se o PHP tem o MySQL e se este banco já tem relógios |
| `entrar` | o login das páginas: sem login, 401 (o navegador pede o usuário e a senha); com login, volta para a página de `volta=` (302) ou diz quem entrou |
| `ajuda` | a documentação inteira: cada consulta, cada escrita, cada campo de cada resposta e as funções do motor |
| `manual` (ou `ajuda&parte=manual`) | o texto da página **Ajuda** (as seções deste README para quem usa: da ideia central às perguntas frequentes), em markdown, inteiro e seção por seção, com o título, o nível e a âncora de cada uma, e já em HTML com o sumário (é dele que a página Ajuda se monta) |
| `reconstrucao` (ou `ajuda&parte=reconstrucao`) | o roteiro para **reescrever o sistema inteiro do zero** (veja [Reescrever o sistema do zero](#reescrever-o-sistema-do-zero)) |
| `codigo` (ou `ajuda&parte=codigo`) | **o código do sistema como está agora**, lido do disco na hora: cada arquivo com a camada, o que ele é, a linguagem, o tamanho, as linhas, o SHA-256 e a data, e o que fica de fora de propósito (`nao_mostrados`). `arquivo=<nome>` traz o conteúdo (a imagem em base64; numa página, também o HTML que o navegador recebe); `cru=1` traz o arquivo puro, sem JSON, para ler no navegador; `conteudo=1` traz todos (veja [Reescrever o sistema do zero](#reescrever-o-sistema-do-zero)) |

**Escritas** (`POST`, com `recurso=` e `acao=`), todas com as mesmas validações e mensagens da tela:

| Recurso | Ações |
|---|---|
| `relogio` | `salvar` (criar ou alterar), `excluir` (com os documentos), `foto`, `remover_foto`; a marca, por `marca_id` ou pelo nome em `marca`; a situação, por `posse`, com a saída (`saida_data`, `saida_valor`, `saida_destino`, `saida_observacao`) e a volta (`volta_data`) |
| `documentos` | `enviar` (um ou vários arquivos, com a categoria, o título, a data, a descrição e, numa foto, a miniatura), `alterar`, `excluir` |
| `servicos` | `salvar` (a data, o tipo, a manutenção ou a oficina, a mão de obra, as peças, a estanqueidade, a marcha antes e depois, a garantia e os documentos; o tipo que marca um lançamento vira também a marcação), `excluir` |
| `manutencao` | `salvar` (cadastrar manda o relógio para a oficina), `situacao` (a que encerra vira serviço; com `vistoria=1`, o serviço conta também como vistoria), `excluir` |
| `oficinas` | `salvar` (com os contatos), `excluir` (só a sem manutenções) |
| `listas` | `salvar` (um item: o identificador, o nome, a ordem, o que faz, o texto, a cor), `excluir` (só fora de uso) |
| `reserva` | `iniciar` (quando ficou cheio e como), `parou`, `observar` (parou, carga baixa, nota; também no solar), `salvar`, `usar` (a mediana vai para o cadastro do relógio), `excluir` |
| `timegrapher` | `salvar` (uma medição: a posição, a marcha, a amplitude, o erro de batida, as batidas por hora, o ângulo), `importar` (o CSV do aparelho; `conferir=1`: sem gravar), `excluir` |
| `winders`, `winder_posicoes` | `salvar` (o winder: o nome, os campos, como o link do manual e os limites da almofada, a observação e, ao criar, quantas posições; a posição: o nome, a ordem, ligada, o `programa_id` e `relogio_id`, o relógio que fica nela e ganha o lugar: põe, troca ou, com 0, tira), `limite_ok` (o winder: o aviso de limite de um relógio não volta), `liberar` (a posição: deixa de ser o lugar de quem era), `excluir` (as sessões que ficaram neles continuam, sem a posição) |
| `movimentos`, `programas` | `salvar` (o movimento: o nome, o tipo e as voltas ou o tempo; o programa: o nome, o tipo de cadastro, a velocidade ou as voltas por dia do manual, o dia todo ou os blocos e a sequência dos códigos; só grava se a conta fecha), `montar` (o programa: o ajudante, pelas voltas por dia, a velocidade e o sentido), `excluir` (o que está em uso não sai) |
| `documento_categorias` | `nova`, `alterar`, `excluir` (só sem documentos) |
| `secoes` | as divisórias da ficha: `salvar` (o nome; `id=0` cria no fim), `ordem` (`direcao=sobe` ou `desce`), `excluir` (os campos dela ficam sem divisória, no fim) |
| `unidades` | `salvar` (o símbolo, o nome, a base e o fator, o zero e o mostrar também em; o símbolo novo vai junto para quem o usa), `excluir` (só sem uso; leva junto as que se convertem nela) |
| `marcas` | `salvar` (o nome, sem repetir outra; o país, o site e a observação), `juntar` (`em_id`: os relógios passam para a outra, e esta sai), `excluir` (os relógios ficam sem marca) |
| `saidas` | `salvar` (corrige uma saída: `data`, `fim`, `valor`, `destino`, `observacao`; a de agora não ganha `fim` por aqui), `excluir` (só uma do histórico). Abrir e fechar uma saída é pela gravação do relógio (`posse`) |
| `relatorios` | `salvar` (o nome, sem repetir outro; a descrição; as colunas, em JSON: o título, a expressão, o formato e a conta do rodapé; o filtro, a ordem, o decrescente, o agrupamento, quais relógios e o limite), `excluir` |
| `sql` | `executar` (só o master; `comando`: um comando SQL no dialeto do MySQL, um por vez; `limite`: as linhas do SELECT). Veja [O SQL pela API](#o-sql-pela-api) |
| `lancamento` | `lancar` (corda, carga, pilha...), `iniciar` e `encerrar` (pôr e tirar do pulso, do sol, do carregador; do winder, o pôr é pela página Winders, o `winder_posicoes`, a não ser que o relógio tenha o lugar dele livre: aí volta para lá), `alternar` (fecha a sessão se está aberta, abre se está fechada: um botão só no celular; no winder, abre só de volta ao lugar), `periodo` (um período que já passou; no winder, com a posição, `posicao_id`; no pulso do relógio do dia é uso do rodízio, e os trechos do mesmo tipo em que ele encosta, como o Pôr que ficou aberto, viram um só), `alterar`, `excluir`, `medicao` (uma medição do gasto entra ou sai da conta: `id`, `usada` 1 ou 0). Em todas, `relogio_id=hoje` é o relógio do dia O `iniciar` que começa no instante em que acabou um trecho do mesmo tipo emenda nele (ele volta a ficar aberto), e o `periodo` sem `fim` fica aberto, do início até agora. |
| `rodizio` | `usando` (estou usando este hoje), `trocar_dia` (o relógio de um dia), `periodo` (os relógios de um período, na ordem: `de`, `ate`, `relogio_ids[]`, `dias_cada`), `periodo_sortear` (apaga os dias do período e o modo monta de novo; só `de`: até o fim do plano; só `ate`: de amanhã até ele), `periodo_livre` (apaga e deixa os dias livres, sem sorteio; as mesmas datas), `manual` (o Rodízio manual: `de`, `ate`, `dias[AAAA-MM-DD]` = o id do relógio, `auto` ou `livre`), `apagar_tudo` (toda a programação de amanhã em diante sai; `hoje=1`: de hoje em diante; o modo monta o plano de novo), `resortear`, `resortear_hoje`, `proxima_semana`, `modo` (trocar o modo) |
| `modos` | `salvar`, `ativar`, `excluir` |
| `simulador` | `aplicar` (o cenário como foi simulado, `de`, `ate`, `semente` e `impressao`: grava só se o plano sair igual ao simulado) |
| `vistorias` | `registrar` (`relogio_ids`, separados por vírgula, e `quando`, AAAA-MM-DD ou AAAA-MM-DD HH:MM, até agora; vazio: agora): a vistoria de cada um, tudo ou nada, uma por relógio no dia; `registradas` conta só as novas (repetir devolve 0) |
| `arvore` | `novo`, `renomear`, `mover`, `ordem`, `excluir` (grupos) e `relogios` (o grupo de cada relógio) |
| `campos`, `avisos`, `lancamento_tipos` | `novo`, `alterar`, `excluir` (e `ordem` nos campos; o campo com as regras do valor: `opcoes`, `minimo`, `maximo`, `multiplo`) |
| `formulas` | `nova`, `alterar`, `excluir` |
| `criterios` | `conjunto_criar`, `conjunto_excluir`, `param_novo`, `param_excluir`, `param_pesos`, `sub_novo`, `sub_excluir`, `sub_medida`, `sub_mover`, `sub_pesos`, `faixas`, `ordem`, `restaurar` |
| `config` | `salvar` (`<chave>`: a coleção; o dono também `dono[<chave>]`: o padrão das coleções dele; o master também `padroes[<chave>]`: o padrão do sistema, e `parametros[<chave>]`: os parâmetros de operação do sistema; tudo numa transação, e um campo que não é deste pedido recusa o pedido inteiro), `evento_salvar`, `evento_excluir` |
| `destinos` | `salvar` (webhook, e-mail, Web Push ou Telegram, com o que recebe e a `foto`; o webhook com `pessoa_id[]`, `tipo_envia[<tipo>]` e `tipo_valor[<tipo>]`; o e-mail com `servidor_id`), `testar` (`qual=`: texto, manhã ou noite), `marcar` (`tipo`, `envia`: uma casa de O que vai para onde), `foto`, `excluir` |
| `agendas` | `salvar` (Google, CalDAV, Outlook ou ICS), `marcar`, `sincronizar`, `teste_criar`, `teste_remover`, `novo_link` (ICS), `outlook_conectar`, `excluir` |
| `usuarios` | `salvar` (com a `senha`, ou com o `senha_hash` de outro sistema; o primeiro usuário, pelo token, é o master) e, só o master: `alterar`, `oficializar`, `prorrogar`, `voltar_demo`, `bloquear`, `transferir`, `dar_acesso`, `excluir` |
| `conta` | `alterar` (e-mail, idioma, `nivel`: o modo da interface, senha, `opcoes[<chave>]`: o padrão das coleções de que é dono; tudo numa transação, e um campo que não é deste pedido recusa o pedido inteiro), `token_criar`, `token_revogar`, `aparelho_lembrar` (o aplicativo no celular: a chave deste aparelho num cookie, que entra sem a senha), `aparelho_esquecer`, `push_inscrever`, `push_cancelar`, `push_testar`, `smtp_salvar` (o servidor de e-mail padrão; `proprio=0` o apaga), `smtp_testar`, `servidor_salvar`, `servidor_excluir` e `servidor_testar` (os servidores de e-mail, vários, um padrão), `excluir`; só o master: `email_testar`, `vapid_gerar` |
| `colecoes` | `criar`, `renomear`, `excluir`, `arvore_copiar`, `arvore_renomear`, `arvore_excluir` |
| `acessos`, `convites`, `pedidos` | `remover`, `sair`; `convidar`, `aprovar`, `recusar`, `reenviar`, `cancelar`, `aceitar`; `pedir`, `aprovar`, `recusar`, `cancelar` |
| `cadastro` | sem login: `criar_conta`, `esqueci_senha`, `nova_senha` |
| `migracoes` | `aplicar` |
| `instalacao` | `instalar` (só num banco vazio, pelo token) |
| `backup` | `fazer` (uma cópia de segurança agora), `restaurar` (`arquivo=`: volta o banco para aquela cópia, guardando antes uma do que está agora) |
| `importacao` | `importar` (`banco=` o nome do banco antigo; `substituir=1` quando este banco já tem relógios; parou no meio, nada fica gravado) |
| `lote` | sem `acao`: `operacoes` (a lista, em JSON, de escritas `{recurso, acao, ...os campos}`, feitas na ordem) e `atomico` (`1`, o padrão: tudo ou nada numa transação só, e a primeira que falha desfaz as de antes; `0`: cada uma vale sozinha). No máximo `LOTE_MAXIMO` operações (padrão 100). Não entram os recursos que uma transação não desfaz: documentos, agendas, destinos, contas e acessos, cadastro, importação, cópia de segurança, migrações e instalação |

**As respostas de erro** dizem o motivo: `{"erro": "..."}` nas consultas, e `{"ok": false, "mensagem", "erros": [...]}` (um erro
por motivo) numa escrita recusada:

| Código | Quando |
|---|---|
| `400` | escrita recusada pelas validações (os erros dizem por quê), ou uma fórmula mal escrita no `calcular` |
| `302` | `recurso=entrar` com o login certo e `volta=`: vai para a página |
| `401` | sem o token nem o login do site, ou com eles errados; sem nenhum usuário (ou com o banco vazio), a resposta diz o que fazer (`sem_usuarios` e `como`) |
| `403` | a cópia de segurança, as migrações e o SQL, por quem não é o master |
| `404` | recurso desconhecido (a resposta traz a lista dos recursos), a coleção que você não vê, ou o relógio, a foto, o documento (ou o arquivo dele) ou o `README.md` (no `manual`) que não existe, ou um arquivo que não sai pelo `codigo` (com `o_que_ver` no que fica de fora de propósito, como o `config.php`) |
| `409` | uma exclusão sem `confirmar=1` (com `impacto`: o que sairia junto; nada foi apagado); a conta sem coleção nenhuma (`sem_colecao`); ou o banco recusou a gravação: um registro que outro ainda usa, um valor repetido, ou um valor fora das regras de validação do banco (vem o nome da regra) |
| `413` | o envio passou do limite do PHP do servidor (`post_max_size`): um arquivo grande demais |
| `500` | sistema parado (o `API_TOKEN` ou o `FUSO` do `config.php` inválido) ou um erro interno |
| `503` | banco desatualizado (só `recurso=migracoes` responde, e a escrita `migracoes`/`aplicar`; e o `manual` e o `codigo`, que não usam o banco), banco vazio (antes da instalação só `instalacao` responde, e o `manual` e o `codigo`) ou banco fora do ar |

### O SQL pela API

Tudo o que as telas fazem, a API faz; e o que nenhuma tela faz, o master faz pelo SQL (`recurso=sql`, ou o quadro **Banco
de dados (SQL)** da página Sistema): um comando por vez, no SQL do MySQL (o sistema traduz para o banco em uso, como nas
migrações), sem o escopo das coleções.

| Comando | Quando vale |
|---|---|
| `SELECT` | sempre (sem `INTO`); o banco já devolve no máximo `limite` linhas (padrão 200, até 5000), e a resposta diz se cortou |
| `INSERT` | sempre, menos o que atualiza (`ON DUPLICATE KEY`, `ON CONFLICT`, `OR REPLACE`: seria um `UPDATE` sem a aprovação) e menos nas tabelas `sistema` e `sql_execucao` |
| `ALTER TABLE <tabela> ADD [COLUMN] <coluna> <tipo>` | sempre: um campo novo (`NULL`, ou `NOT NULL` com `DEFAULT`; sem chave, índice nem posição) numa tabela que existe e não é do sistema (contas, tokens, acessos, `sistema`, `colecao`, `no`), um por vez |
| `UPDATE`, `DELETE` | só com a aprovação ligada nos **Parâmetros de operação** da página Sistema (`parametros[sql_alteracoes]=1`) |
| o resto (`DROP`, `TRUNCATE`, `CREATE`, outro `ALTER`, mais de um comando, o parâmetro `?`, comentário no comando) | nunca: recusado antes de ir ao banco |

Cada pedido, o recusado, o que deu erro e o que deu certo, fica no registro (a tabela `sql_execucao`, lida em
`recurso=sql`): quando, quem, o comando, as linhas e o erro. O comando entra no registro com os textos entre aspas trocados
por `?`: um hash de senha ou um token digitado nele não fica gravado. O erro do banco volta como veio, sem nova tentativa. Uma
coluna criada assim fica fora do `schema.sql`: uma cópia de segurança com ela só volta num banco que também a tenha.

### Os usuários e as senhas

A senha não fica guardada em lugar nenhum: fica só o **hash** dela, feito pelo `password_hash` do PHP (bcrypt). O hash tem 60
caracteres, `$2y$12$...`: o `$2y$`, o custo (12 quer dizer 2¹² rodadas), o sal (22 caracteres, sorteado a cada senha) e o
resultado (31). O hash não se desfaz em senha: no login, o sistema calcula o bcrypt da senha digitada com o sal e o custo que
estão no hash e compara (`password_verify`). A mesma senha dá hashes diferentes a cada vez, e todos conferem.

**Para levar os usuários para outro sistema**, leve o login e o `senha_hash` de cada um (`recurso=usuarios`, pelo master) e, lá, confira a
senha digitada contra o hash com o bcrypt da linguagem: cada um entra com a mesma senha de sempre. `$2y$` (PHP) e `$2b$` (as
outras linguagens) são o mesmo cálculo; se a biblioteca recusar o `$2y$`, troque o começo por `$2b$`. **Para trazer usuários
de outro sistema**, mande o hash de lá: `recurso=usuarios`, `acao=salvar`, `login` e `senha_hash` (bcrypt `$2y$`, `$2b$` ou
`$2a$`, ou argon2).

| Linguagem | Conferir a senha | Fazer o hash |
|---|---|---|
| PHP | `password_verify($senha, $hash)` | `password_hash($senha, PASSWORD_DEFAULT)` |
| Python (`pip install bcrypt`) | `bcrypt.checkpw(senha.encode(), hash.encode())` | `bcrypt.hashpw(senha.encode(), bcrypt.gensalt()).decode()` |
| Node (`npm install bcryptjs`) | `require("bcryptjs").compareSync(senha, hash)` | `require("bcryptjs").hashSync(senha, 12)` |
| Java (Spring Security) | `new BCryptPasswordEncoder().matches(senha, hash)` | `new BCryptPasswordEncoder().encode(senha)` |
| C# (BCrypt.Net-Next) | `BCrypt.Net.BCrypt.Verify(senha, hash)` | `BCrypt.Net.BCrypt.HashPassword(senha)` |

```sh
# o catálogo: login e hash de cada um
curl -u usuario:senha "http://servidor/relojoeiro/api.php?recurso=usuarios"

# trazer um usuário de outro sistema, com a senha que ele já tinha
curl -u usuario:senha --data-urlencode recurso=usuarios --data-urlencode acao=salvar --data-urlencode login=maria \
     --data-urlencode 'senha_hash=$2b$12$...' http://servidor/relojoeiro/api.php
```

**Filtros genéricos** funcionam em qualquer lista de qualquer resposta:

| Parâmetro | Faz |
|---|---|
| `incluir=relogios,plano` / `excluir=motor` | só essas partes, ou todas menos essas |
| `f[lista][campo]=v` | igual a `v` (ou a um de vários: `v1,v2`) |
| `f[lista][campo][de]=` / `[ate]=` | faixa de números ou datas |
| `f[lista][campo][contem]=` / `[diferente]=` / `[vazio]=1` | texto, exclusão, vazio |
| `busca[lista]=texto` | o texto em qualquer campo |
| `ordem[lista]=-campo` | ordena (o `-` inverte) |
| `limite[lista]=20&pagina[lista]=2` | paginação |
| `mostrar[lista]=id,nome` | só esses campos |

Os campos aninhados funcionam com ponto, como `formulas.energia.valor`, `campos.loja.valor` e `compra.valor`. Textos são
comparados sem diferenciar maiúsculas e acentos.

📖 **A documentação completa** (cada consulta, cada escrita com exemplo e o dicionário de todos os campos das respostas) está no
cabeçalho do [`api.php`](api.php) e na própria API: `api.php?recurso=ajuda` (no idioma do pedido). O dicionário tem uma fonte só, o da ajuda; o do
cabeçalho é gerado dele (`php testes/dicionario.php --gravar`).

---

## Instalação

**Requisitos:** PHP 8.1+ com `curl` e `openssl` (os webhooks, o e-mail, o Web Push, as agendas e os segredos cifrados), um servidor web (nginx ou Apache), o cron e
**um destes bancos**, cada um pela extensão do PHP:

| Banco | Extensão do PHP | Versão | Quando escolher |
|---|---|---|---|
| **SQLite** | `sqlite3` | 3.35+ (testado no 3.53) | o mais simples: um arquivo só, sem servidor de banco. Sobra para uma coleção pessoal, até num Raspberry Pi |
| **MySQL / MariaDB** | `mysqli` | com utf8mb4 (testado no MariaDB 11.4) | a hospedagem já tem, ou você já usa |
| **PostgreSQL** | `pgsql` | 12+, com ICU, o padrão (testado no 18) | você já tem um Postgres rodando |
| **Firebird** | `pdo_firebird` | 3.0+ (testado no 3.0.11, com o PHP 8.4) | você já tem um Firebird rodando |

O sistema se comporta igual nos quatro. Isso é conferido pelo teste de paridade ([`testes/`](testes/)), que roda o mesmo
roteiro nos quatro bancos e compara tudo o que a API devolve.

```sh
# 1. o código
git clone https://github.com/Challado/relojoeiro.git /var/www/relojoeiro
cd /var/www/relojoeiro

# 2. a configuração: o banco (DB_TIPO), o token da API, o fuso, a pasta dos documentos e, se quiser, o e-mail, o Web Push,
#    o Outlook e as regras do cadastro aberto (veja a tabela do config.php, abaixo)
cp config.exemplo.php config.php
nano config.php
#    a pasta dos documentos (DOCUMENTOS_PASTA), fora da pasta publicada, com escrita para o usuário do PHP:
#    mkdir -p /var/lib/relogios2/documentos && chown www-data /var/lib/relogios2/documentos

# 3. o banco vazio (só no MySQL, no Postgres e no Firebird; o SQLite cria o arquivo sozinho)
#    MySQL:    mysql -u root -p -e "CREATE DATABASE relogios2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
#    Postgres: createdb -U postgres relogios2
#    Firebird: echo "CREATE DATABASE 'localhost:/var/lib/firebird/3.0/data/relogios2.fdb' USER 'SYSDBA' PASSWORD '...'
#                    PAGE_SIZE 16384 DEFAULT CHARACTER SET UTF8;" | isql-fb -q

# 4. a instalação: a estrutura e o conjunto inicial, traduzidos para o banco do config.php
php instalar.php
#    noutro idioma (o cadastro inicial nele, e ele vira o padrão da instalação): php instalar.php --lingua=en
#    ou pela API, com o token do config.php (o idioma: lingua=en, como em qualquer pedido):
#    curl -H "X-Api-Token: $TOKEN" -d recurso=instalacao -d acao=instalar http://servidor/relojoeiro/api.php

# 5. o primeiro usuário, o master, com a coleção dele: pela API, com o token (como qualquer conta: a força da senha,
#    a confirmação, o login e o e-mail únicos)
curl -H "X-Api-Token: $TOKEN" --data-urlencode recurso=usuarios --data-urlencode acao=salvar --data-urlencode login=seu_login \
  --data-urlencode senha=... --data-urlencode senha_confirmacao=... http://servidor/relojoeiro/api.php
#    esqueceu a senha de alguém (ou a sua) e o servidor não manda e-mail? No servidor, sem a regra de força da senha:
#    php senha.php seu_login senha_nova      (sem os dois: o menu com os usuários, e a senha pedida sem aparecer)

# 6. o cron, a cada minuto (ele é mudo: não escreve nada e não manda e-mail)
( crontab -l; echo "* * * * * php /var/www/relojoeiro/cron.php" ) | crontab -
```

O `cron.php` tem duas opções, para rodar à mão: `--forcar` roda a rodada da manhã e a da noite agora, mesmo que já tenham
rodado hoje (monta a escala, manda as mensagens e sincroniza a agenda, se estiverem ligadas), e `-v` mostra na tela o registro
que ele grava (o mesmo da página Execuções do cron). Ex.: `php cron.php --forcar -v`.

Uma rodada por vez: o `cron.php` segura um arquivo de trava enquanto roda (`CRON_TRAVA` no `config.php`; sem ela, um
por instalação na pasta temporária do sistema). Se a rodada anterior ainda estiver rodando, a do minuto seguinte sai na
hora, sem tocar no banco, e anota o pulo num arquivo ao lado da trava (`<trava>.pulos`). A rodada que segurava a trava
registra, como erro, quantas saíram assim e quanto tempo ela levou.

A rodada que pega a trava grava nela o número do processo dela; depois de **Rodadas do cron antes de matar a travada**
(a página Sistema; padrão 10) rodadas puladas seguidas, a próxima confere que o processo é o do cron, mata a travada e roda
no lugar dela, com o erro no registro.

No SQLite, ponha o arquivo do banco (`DB_ARQUIVO`) **fora da pasta que o servidor web publica**, numa pasta em que o
usuário do PHP possa escrever (o SQLite cria ao lado os arquivos `-wal` e `-shm`).

No Firebird, o banco tem de ser criado em **UTF8** (o `DEFAULT CHARACTER SET UTF8` acima). O PHP precisa da extensão
`pdo_firebird`: no Debian e no Ubuntu, o pacote `php8.4-interbase` (o nome antigo dela) e o cliente do Firebird
(`libfbclient2`), que vem junto; no `php.ini`, `extension=pdo_firebird`. O servidor, o pacote `firebird3.0-server` (ou o
instalador do site do Firebird). No `config.php`, `DB_NOME` é o caminho do arquivo `.fdb` **no servidor do banco** (ou um
apelido do `databases.conf`), e `DB_USUARIO`/`DB_SENHA` um usuário do Firebird (o `SYSDBA` ou um criado para o sistema).

**7. O servidor web.** Pela web só podem abrir as páginas, o `api.php` e o que elas carregam (`estilo.css`, os `.js`, as
imagens). Todo o resto fica bloqueado: o núcleo (`lib.php`, `banco.php`, `operacoes.php`), o `config.php`, o cron, os scripts
de linha de comando, os testes, os arquivos `.sql`, `.json`, `.md` e `.sqlite`, e tudo o que começa com ponto, inclusive a
pasta `.git`, que vem junto com o `git clone`. O projeto traz isso pronto para os dois servidores:

- **Apache:** o [`.htaccess`](.htaccess) já vem na pasta e funciona sozinho. A pasta só precisa de `AllowOverride All` na
  configuração do Apache, o padrão de quase toda hospedagem; sem ele, o `.htaccess` é ignorado e nada fica bloqueado. Ele
  também faz o login do site funcionar quando o PHP roda por FastCGI (PHP-FPM, a maioria das hospedagens), caso em que o
  Apache não repassaria a senha para o PHP.
- **nginx:** copie o bloco do [`nginx-relogios.conf`](nginx-relogios.conf) para dentro do `server` do seu site (ajuste
  `/relojoeiro/` e o endereço do PHP-FPM). Ele traz também o `client_max_body_size 512m`, para o envio dos documentos (veja
  [O tamanho dos envios](#o-tamanho-dos-envios-os-documentos)).

Para conferir, abra `https://seu-servidor/relojoeiro/config.php` e `https://seu-servidor/relojoeiro/.git/config`: os dois
têm de dar **403**.

**8. Abra no navegador** e entre com o usuário criado. O conjunto inicial já está lá: cadastre seus relógios em
**Hoje → Novo relógio**, escolha o grupo de cada um e preencha os campos. Em **Minha conta**, ponha o seu e-mail. As outras
pessoas entram pelo **Criar conta** (`cadastro.php`), por um convite seu, ou o master cria a conta em **Usuários**.

### O `config.php`

| Constante | Para quê |
|---|---|
| `DB_TIPO` | o banco: `mysql` (o padrão, vale para o MariaDB), `pgsql`, `sqlite` ou `firebird` |
| `DB_HOST`, `DB_PORTA`, `DB_NOME`, `DB_USUARIO`, `DB_SENHA` | o servidor do banco (MySQL, Postgres e Firebird); `DB_PORTA` 0 é a porta padrão. No Firebird, `DB_NOME` é o caminho do arquivo `.fdb` no servidor (ex.: `/var/lib/firebird/3.0/data/relogios2.fdb`) ou um apelido do `databases.conf`, e `DB_HOST` vazio abre o arquivo direto, sem servidor (o Firebird embutido) |
| `DB_ARQUIVO` | o arquivo do banco (SQLite), fora da pasta publicada |
| `API_TOKEN` | **obrigatório**, com 10 caracteres ou mais. Sem ele o sistema inteiro para e diz por quê. |
| `FUSO` | o fuso horário do sistema, como `America/Sao_Paulo`. Vazio ou ausente: o do PHP (`date.timezone` no php.ini). É o fuso das datas que o banco grava e o de quem não escolheu outro; cada coleção (Configuração) e cada pessoa (Minha conta) pode escolher o seu (veja [O fuso horário](#o-fuso-horário)) |
| `SEGREDO_CHAVE` | opcional: a chave que cifra no banco as senhas do CalDAV, as chaves do Google, os tokens do Outlook, os cabeçalhos dos webhooks e as senhas dos servidores de e-mail próprios. Sem ela, o `API_TOKEN` (trocar a chave perde os segredos guardados: é só digitar de novo) |
| `MSG_TITULO` | o título das mensagens (o `{titulo}` dos webhooks, o assunto do e-mail, o título do Web Push). Padrão: Relógios |
| `MSG_ENDPOINT`, `MSG_DESTINATARIO` | só para a migração v25: a API de mensagem antiga (Telegram) vira o primeiro destino webhook da coleção |
| `CADASTRO_ABERTO`, `DEMO_DIAS`, `CONVITE_DIAS` | opcionais: o cadastro aberto (`false`: fechado, só com convite; sem a linha, aberto), os dias da conta de demonstração (padrão 30; `0`: a conta já nasce oficial) e os dias que um convite ou um pedido espera (padrão 7) |
| `EMAIL_METODO`, `EMAIL_REMETENTE`, `SMTP_HOST`, `SMTP_PORTA`, `SMTP_SEGURANCA`, `SMTP_USUARIO`, `SMTP_SENHA` | o e-mail: `smtp` (o servidor dado; a segurança `tls`, o padrão, `ssl` ou `nenhuma`) ou `mail` (o `mail()` do PHP), e o remetente. Sem nenhum, nenhum e-mail sai |
| `IMAP_HOST`, `IMAP_PORTA`, `IMAP_SEGURANCA`, `IMAP_USUARIO`, `IMAP_SENHA`, `IMAP_PASTA_ENVIADOS` | opcionais: uma cópia de cada e-mail enviado na pasta Enviados da conta |
| `POP_HOST`, `POP_PORTA`, `POP_SEGURANCA`, `POP_USUARIO`, `POP_SENHA` | opcionais: só para o teste do e-mail conferir a caixa por POP3 |
| `VAPID_PUBLICA`, `VAPID_PRIVADA`, `VAPID_ASSUNTO` | o Web Push: o par de chaves (o master gera em **Minha conta**) e o assunto (`mailto:...`) |
| `OUTLOOK_CLIENTE_ID`, `OUTLOOK_CLIENTE_SEGREDO` | o aplicativo registrado na Microsoft, para as agendas do Outlook (veja abaixo) |
| `DOCUMENTOS_PASTA` | a pasta dos arquivos dos documentos (o manual, a nota, fotos, vídeos), **fora da pasta publicada**, com permissão de escrita para o usuário do PHP. Sem ela, a página Documentos avisa que falta e não aceita envios. Ex.: `define("DOCUMENTOS_PASTA", "/var/lib/relogios2/documentos");` |
| `BACKUP_PASTA`, `BACKUP_MANTER`, `BACKUP_DOCUMENTOS` | opcionais: a cópia de segurança do banco (veja [Cópia de segurança](#cópia-de-segurança)). A pasta, **fora da pasta publicada** (sem ela, não há cópia automática); quantas ficam (padrão 7); e se leva o conteúdo dos documentos guardado no banco (padrão: não). |
| `BACKUP_ATIVO` | opcional: `false` desliga a cópia de segurança: sem cópia automática, sem **Fazer uma cópia agora** e sem o quadro **Cópia de segurança** na página Sistema. Sem ela: ligada |
| `DOCUMENTOS_LIMITE` | opcional: o maior documento aceito, em bytes. Sem ela, 100 MB (`104857600`); `0` ou `-1`, sem limite do sistema. O `MANUAL_LIMITE`, o nome antigo, ainda vale quando ela não existe. O limite do PHP e o do nginx continuam valendo (veja [O tamanho dos envios](#o-tamanho-dos-envios-os-documentos)). Ex.: `define("DOCUMENTOS_LIMITE", 524288000);` para 500 MB |
| `ANTIGO_HOST`, `ANTIGO_PORTA`, `ANTIGO_USUARIO`, `ANTIGO_SENHA` | opcionais, só para o `importar.php` com este sistema no Postgres, no SQLite ou no Firebird: onde está o MySQL do sistema anterior |
| `ALEATORIO_RANDOMORG_URL`, `ALEATORIO_ANU_URL` | opcionais, só para testes: os endereços das fontes dos números aleatórios (`https://www.random.org/integers/` e `https://qrng.anu.edu.au/API/jsonI.php`). Trocados, os sorteios pedem os números a um servidor de teste |
| `GOOGLE_TOKEN_URL`, `GOOGLE_API_URL`, `OUTLOOK_LOGIN_URL`, `OUTLOOK_GRAPH_URL` | opcionais, só para testes: os endereços do Google e da Microsoft que as agendas usam. Trocados, a sincronização conversa com um servidor de teste |
| `TEXTOS_ESTRITO` | opcional, para quem está traduzindo: `true` faz a tradução que falta parar com erro (veja [Os idiomas](#os-idiomas)) |
| `CRON_TRAVA` | opcional: o arquivo de trava do cron, que garante uma rodada por vez (veja a instalação do cron). Sem ela, um por instalação na pasta temporária do sistema |
| `API_ESPERA` | opcional: quantos segundos as telas esperam a resposta da API antes de cancelar o pedido e dizer que o servidor não respondeu. Sem ela, 120; `0`, sem limite. As escritas demoradas (importação, cópia de segurança, migrações e instalação) não têm limite |
| `LOTE_MAXIMO` | opcional: quantas operações cabem num lote (`recurso=lote`). Sem ela, 100 |

Os parâmetros de operação (`CADASTRO_ABERTO`, `DEMO_DIAS`, `CONVITE_DIAS`, `DOCUMENTOS_LIMITE`, `API_ESPERA`, `LOTE_MAXIMO`,
`BACKUP_ATIVO`, `BACKUP_MANTER` e `BACKUP_DOCUMENTOS`) o master muda também nos **Parâmetros de operação** da página Sistema (ou pela API:
`recurso=config`, `parametros[<chave>]`): o gravado lá vale por cima da linha do `config.php`, e vazio volta a valer a linha.
As credenciais, as chaves, as pastas e os endereços dos servidores ficam só no `config.php`.

O sistema lê o `config.php` da pasta dele. Uma variável de ambiente do servidor, `RELOGIOS_CONFIG`, aponta outro arquivo no
lugar: é o que o teste de paridade usa (`testes/paridade.sh`, com o [`testes/config.teste.php`](testes/config.teste.php)), para
rodar sem tocar no `config.php` de verdade. Numa instalação normal, não a defina. A outra variável de ambiente que o sistema lê
é a `RELOGIOS_SEMENTE`, também só dos testes: com ela os sorteios se repetem (a mesma semente dá os mesmos sorteios), para o teste
de paridade comparar os bancos. Numa instalação normal, não a defina: os sorteios deixariam de ser ao acaso. E a
`RELOGIOS_CONSULTAS`, também dos testes: aponta um arquivo em que cada pedido anota quantos comandos mandou ao banco e quais se
repetiram, para a conferência das consultas (`testes/consultas.php`). Serve também para investigar uma tela lenta num servidor:
ligue, use a tela, leia o arquivo e desligue (ele cresce a cada pedido).

### Destinos e agendas no servidor

Cada coleção cria os destinos e as agendas dela em **Avisos › Para onde vão** (as abas **Destinos** e **Calendários**). O que precisa de configuração no servidor:

- **Telegram:** crie um bot com o @BotFather (ele dá o token). Em **Destinos**, crie um destino **Telegram**: ele nasce com
  o pedido ao bot montado nos **Campos**. Abra o campo `token` (**Editar**) e ponha o token (fica cifrado; em branco, mantém o
  gravado). O campo `chat_id` vem com `{telegram}`: cada pessoa marcada em **Para quem** põe o Telegram dela em **Minha
  conta** (o número da conversa com o bot: mande uma mensagem ao bot e abra
  `https://api.telegram.org/bot<token>/getUpdates`). Para um grupo ou um canal, troque o valor do `chat_id` pelo número
  dele (num grupo, começa com `-100`) ou pelo `@` do canal, com o bot como administrador. A foto do relógio vai quando a
  `imagem_telegram` está ligada. Os limites do Telegram (1.024 caracteres na legenda, 4.096 no texto) estão nos campos
  `caption` e `text`, com **continua em outro envio**; se um dia mudarem, é só mudar o campo.
- **Qualquer outra ponte** (n8n, Home Assistant, o seu próprio endereço): um destino **Webhook**, com o método, o endereço e
  os campos que ela espera, cada um com o nome, o lugar (o corpo, a query do endereço, um cabeçalho) e o valor com as
  âncoras. O sistema considera enviado se a resposta for 2xx; no erro, mostra o que a ponte respondeu.
- **Uma ponte que aceita anexo** (o seu próprio intermediário do Telegram, um n8n): no webhook, método `POST`, formato
  **multipart**, um campo do tipo **Arquivo** com o nome que a ponte espera (por exemplo, `anexo`) e o **Limite** que ela
  aceita (por exemplo, 2048 KB), o token dela num campo do lugar **cabeçalho** e do tipo **Segredo** e, em cada campo,
  **quando** ele vai: **sempre** (o destinatário), **só com o arquivo** (o tipo do anexo, a legenda com `{mensagem}`) ou
  **só sem o arquivo** (o texto de sempre). Com a `imagem_webhook` ligada e o relógio com foto, vai um envio com a foto e
  os campos dela; sem foto, ou maior que o limite, vai só o texto. Para mandar a cada pessoa no Telegram dela, ponha
  `{telegram}` no destinatário e marque as pessoas em **Para quem**; o tipo do anexo vem do `{arquivo_tipo}` (as **Regras
  do arquivo**).
- **E-mail:** o servidor SMTP no `config.php` (`SMTP_HOST`, a porta, a segurança, o usuário e a senha; no Gmail e no Outlook,
  uma senha de app) e o `EMAIL_REMETENTE`; ou `EMAIL_METODO = "mail"`, com um sendmail no servidor. Com o `IMAP_*`, cada e-mail
  enviado ganha uma cópia em Enviados. O master testa na página **Sistema**, em **Servidor de e-mail**: o quadro mostra o que o sistema
  leu do `config.php` (o método, o remetente, o SMTP, o IMAP e o POP; as senhas só como *definida* ou não) e aponta o que está
  errado ou faltando (sem o `EMAIL_METODO`, a porta que não combina com a segurança, a senha vazia, o PHP sem `openssl`...).
  **Testar as conexões** entra no SMTP, no IMAP (e confere a pasta Enviados) e no POP sem mandar nada; **Mandar um e-mail de
  teste** manda de verdade para o endereço que você puser. Depois, aparecem o resultado de cada parte e a **conversa com os
  servidores**, linha a linha (sem a senha), para achar onde parou.
- **Os seus próprios servidores de e-mail:** por padrão, os e-mails que cada pessoa manda (os destinos de e-mail das coleções
  dela, os convites, os pedidos de acesso e as respostas a eles) saem pelo servidor do sistema. Quem preferir cadastra os
  seus, quantos quiser, em **Avisos › Para onde vão › Servidores de e-mail**: o nome, **Padrão**, o servidor, a porta, a
  segurança, o usuário, a senha e o remetente (no Gmail: `smtp.gmail.com`, 587, TLS, o seu e-mail e uma senha de app; no
  Outlook: `smtp-mail.outlook.com`, 587, TLS). O padrão leva os convites, os pedidos e o Esqueci a senha; cada destino de
  e-mail escolhe por qual sai. A senha fica cifrada no banco e não aparece de novo (em branco, mantém a gravada); **Mandar um
  e-mail de teste** confere cada um. Sem nenhum, volta o servidor do sistema. **Minha conta › Envio dos meus e-mails** mostra
  por onde os seus e-mails saem agora e leva ao cadastro. Quem não é o master só usa servidores da internet, nada da rede do
  servidor; a cópia em Enviados (o `IMAP_*`) é só do servidor do sistema.
- **Web Push:** o site tem de abrir por **https**. O master gera as chaves em **Minha conta › Chaves do Web Push** e copia as
  duas linhas para o `config.php`. Depois, cada pessoa liga as notificações no aparelho dela, em **Minha conta**
  (no iPhone, primeiro adicione o site à tela de início), e um destino Web Push manda para os aparelhos de quem ele aponta.
- **Google Agenda:** no Google Cloud, crie uma **conta de serviço** e baixe a chave JSON; compartilhe a sua agenda com o e-mail
  da conta de serviço, com permissão de alterar eventos; em **Agendas**, cole o JSON da chave (ele fica cifrado no banco) e o
  ID da agenda. Só o master pode, no lugar do JSON, dar o caminho de um arquivo no servidor.
- **CalDAV (Nextcloud, iCloud, Fastmail):** o endereço do calendário, o usuário e a senha. No **iCloud**, uma **senha de app**
  (appleid.apple.com › Senhas de app) e o endereço do calendário em `caldav.icloud.com`.
- **Outlook:** registre um aplicativo no portal da Microsoft (**Entra ID › Registros de aplicativo**), com a permissão
  `Calendars.ReadWrite` e o endereço de retorno `https://<o seu servidor>/relojoeiro/api.php?recurso=outlook_retorno`
  (a página Agendas mostra o endereço exato); ponha o ID e o segredo no `config.php` (`OUTLOOK_CLIENTE_ID` e
  `OUTLOOK_CLIENTE_SEGREDO`). Em **Agendas**, **Conectar ao Outlook** leva à página da Microsoft e volta conectado. Sem o
  aplicativo, use um link ICS: o Outlook o assina.
- **Link ICS:** nada a configurar. A agenda dá um link secreto para assinar em qualquer app (Google: **Outras agendas › Do URL**;
  Outlook: **Assinar da Web**; iPhone: **Calendário assinado**); **Trocar o link** desliga o de antes.

Fora das coleções do master, os endereços que alguém escreve (webhook, CalDAV) têm de ser da internet: o sistema recusa os da
rede do próprio servidor (`127.0.0.1`, `192.168.x`...), para ninguém usar o servidor para sondar a rede dele.

### O tamanho dos envios (os documentos)

Cada documento sobe num envio (vários arquivos escolhidos juntos sobem um por vez), e três limites do servidor podem recusar um
arquivo grande antes do sistema. O sistema aceita até **100 MB** por arquivo; o `DOCUMENTOS_LIMITE` do `config.php` muda isso
(em bytes; `0` ou `-1`: sem limite do sistema). Para vídeos de celular, pense em uns 500 MB:

| Onde | O limite | O padrão | Para 500 MB |
|---|---|---|---|
| `php.ini` | `upload_max_filesize` (o arquivo) e `post_max_size` (o envio inteiro) | 2M e 8M | `upload_max_filesize = 500M` e `post_max_size = 512M` |
| nginx | `client_max_body_size` | 1m | `512m` (já vem no [`nginx-relogios.conf`](nginx-relogios.conf)) |
| `config.php` | `DOCUMENTOS_LIMITE` | 100 MB | `524288000` |

O arquivo vai direto para a pasta dos documentos; a cópia no banco vai em pedaços de 4 MB, lidos um de cada vez: o
`memory_limit` do PHP e o `max_allowed_packet` do MySQL (16 MB ou mais) não limitam o tamanho do arquivo. A página Documentos mostra o limite que vale de verdade (o do sistema, ou menos pelo
`php.ini`; sem limite nenhum, "de qualquer tamanho"). Um arquivo acima dele é recusado com a mensagem do tamanho; um envio acima
do `post_max_size` volta com o código `413` e o limite do servidor. No Apache não há limite a mexer, além do `php.ini`.

### Atualizações do banco

Depois de atualizar o código, se houver migração nova (`migracao_v*.sql`), a API responde `503` e a página **Configuração**
mostra o botão para aplicá-la (só o master aplica). O cron também para e registra o motivo, em vez de rodar pela metade. Numa
instalação nova, o `schema.sql` já traz a estrutura de todas as migrações, e o conjunto inicial vem do `modelo.json`, quando o
primeiro usuário é criado.

**A migração v25 (várias pessoas)** refaz o banco inteiro: guarda antes uma cópia de tudo em
`relojoeiro-antes-da-v25.jsonl.gz` (na `BACKUP_PASTA`, ou na pasta temporária), cria a estrutura nova e devolve cada registro na
forma nova, com os mesmos números (os relógios, os documentos e os lançamentos continuam com o id de sempre). O usuário mais
antigo vira o master e o dono da coleção e da árvore; os outros, membros da coleção. O Telegram (`MSG_ENDPOINT`) vira o
primeiro destino webhook, e o Google Agenda, a primeira agenda. Se parar no meio, o mesmo botão refaz a partir da cópia.

**O reparo da v67 (v69).** Uma versão antiga da v67 podia se dar por aplicada antes de tirar todas as colunas antigas do
usuário (`rodizio_ativo`, `rodizio_retomado_em` e `recupera_ontem`). A v69 só aparece num banco nesse estado (a marca de
aplicada é a própria estrutura: nenhuma das três colunas), também depois da v68, e tira o que sobrou sem mexer nas
preferências nem nas retomadas do rodízio já migradas (as escolhas feitas depois ficam como estão); só se dá por feita com a
estrutura conferida, e aplicar de novo não muda nada. Num banco sem essas colunas ela nem aparece.

**O destino Telegram (v70).** Acrescenta o tipo de destino `telegram` e a tabela `destino_telegram` (o chat e o token do bot,
cifrado). Os destinos que já existem, inclusive o Telegram feito como webhook, continuam como estão. As opções da foto nas
mensagens não precisam de tabela: nascem desligadas nos três níveis.

**O webhook com arquivo (v71).** Acrescenta ao webhook o formato `multipart`, o campo do arquivo e o tamanho máximo dele, e a
cada campo do webhook o **quando** (sempre, só com o arquivo, só sem ele). Os webhooks que já existem continuam iguais: os
campos, sempre, e nenhum arquivo.

**Avisos › Para onde vão (v72).** Os servidores de e-mail viram vários por pessoa (a tabela `email_servidor`, com o nome e o
padrão): o servidor próprio de antes (a `usuario_smtp`, um por pessoa) vira o primeiro, **Meu servidor**, o padrão, com a senha
como estava, e a tabela velha sai. O destino de e-mail ganha o servidor por que sai (vazio: o padrão); todo destino ganha a
foto própria (vazia: segue a opção do serviço); o webhook ganha os tipos de arquivo (`destino_webhook_tipo`) e o Para quem
(`destino_pessoa`); e a pessoa, o Telegram (`usuario.telegram`). Os destinos que já existem continuam iguais: a foto pela
opção, todos os tipos de arquivo indo com o valor de fábrica e o webhook para o dono.

**O motor de envio (v73).** Tudo o que um destino manda vira cadastro: a tabela `destino_campo` (o nome, o lugar, o tipo, o
valor, quando, o limite e o que acontece com o que passa dele), a `destino_arquivo_regra` (as regras do arquivo), a
`contato_tipo` e a `usuario_contato` (os contatos das pessoas). A atualização converte cada destino que já existe, sem mudar o
que ele manda: os campos, os cabeçalhos (segredos) e o arquivo do webhook; o Para do e-mail, com o Assunto, o Corpo e o Anexo;
o chat e o token do Telegram, que vira um pedido HTTP com os campos do bot; a pessoa do Web Push, que vira o Para quem; os
tipos de arquivo, que viram regras (`image/*`, `video/*`, `audio/*` e `*`); e o Telegram de cada pessoa, que vira o contato
`telegram`. As tabelas de antes (`destino_webhook_campo`, `destino_webhook_cabecalho`, `destino_webhook_tipo`,
`destino_telegram`, `destino_webpush`) e a coluna `usuario.telegram` saem. Os parâmetros de antes da API continuam aceitos.
No nginx, acrescente `envio` à lista dos arquivos bloqueados (o [`nginx-relogios.conf`](nginx-relogios.conf) já traz).

O `schema.sql` e cada migração são **um arquivo só para os quatro bancos**: a estrutura (`CREATE TABLE`, `ALTER TABLE`) é
escrita no dialeto do MySQL, e o [`banco.php`](banco.php) traduz para o Postgres, o SQLite e o Firebird (`AUTO_INCREMENT`,
`ENUM`, `TINYINT`, `DATETIME`, os `INDEX` dentro da tabela, o `AFTER` e o `MODIFY COLUMN`, que no SQLite refaz a tabela). Os
dados (`INSERT`, `UPDATE`) vão em SQL comum aos quatro: nada de `GROUP_CONCAT`, `IF()` ou `FIND_IN_SET`. `INSERT IGNORE`,
`REPLACE INTO`, `NOW()`, `LEAST`, `GREATEST`, `LENGTH`, `DATE()`, `<=>`, `LIMIT`/`OFFSET`, o `SELECT` sem `FROM`, o `INSERT`
de várias linhas e `CONCAT` podem (o `CONCAT` sem argumento NULL: no Postgres o NULL vira texto vazio, no MySQL o resultado
vira NULL). As migrações v2 a v8 são de antes disso e existem só para atualizar bancos MySQL antigos: um banco Postgres,
SQLite ou Firebird já nasce na versão atual.

Dois comandos que não existem assim em nenhum banco, o `banco.php` entende e faz do jeito de cada um:

| Comando | O que faz |
|---|---|
| `ALTER TABLE t ALTER FOREIGN KEY (coluna) REFERENCES outra(id) ON DELETE CASCADE` (ou `SET NULL`) | troca a chave estrangeira da coluna (ou cria, se não havia). No MySQL, no Postgres e no Firebird, procura no catálogo o nome da chave antiga, apaga e cria a nova (no Firebird, numa transação); no SQLite, refaz a tabela. |
| `ALTER TABLE t DROP COLUMN coluna` | apaga a coluna junto com a chave estrangeira e os índices dela (o SQLite refaz a tabela; o Firebird apaga antes também as regras que usam a coluna). |
| `ALTER TABLE t ADD CONSTRAINT nome CHECK (condição)` | a regra de validação, com nome; se já existe uma com ele, é trocada. As linhas que já existem têm de cumprir a regra nova, senão o banco recusa e a regra de antes continua (no Postgres e no Firebird, numa transação; no MySQL, a nova entra antes com um nome provisório; no SQLite, a tabela é refeita numa transação). |

E, para uma migração que parou no meio poder rodar de novo pelo mesmo botão: o `ADD COLUMN` de uma coluna que já existe e o
`ADD INDEX` com nome de um índice que já existe não fazem nada.

Uma migração pode ter também um **passo em PHP**, para o que o SQL comum aos quatro não faz (a v16 quebra o texto das opções
de um campo, uma por linha, em linhas da tabela `campo_opcao`; a v20, no MySQL/MariaDB, passa para `utf8mb4_unicode_ci` as
tabelas criadas noutra collation). Ele roda logo depois do SQL, pelo botão da Configuração, e
também no `instalar.php`.

### Diferenças entre os bancos que você pode notar

- **A ordem dos textos no MySQL/MariaDB:** toda tabela nasce em `utf8mb4_unicode_ci`, qualquer que seja o padrão do banco. O
  MariaDB vem com `utf8mb4_general_ci`, que ordena diferente dos outros bancos (põe `dias_desde_compra` antes de
  `dias_de_carga`); uma instalação antiga criada assim é convertida pela migração v20.

- **Maiúsculas e acentos:** como no MySQL, "Relógio" e "RELOGIO" são o mesmo nome, na busca, na ordem e no login. No
  Postgres, isso vem de uma collation ICU (`ci`) que o `instalar.php` cria. No SQLite, de uma função do PHP; por isso, num
  programa de fora (o `sqlite3` da linha de comando, o DB Browser), ordenar ou comparar essas colunas dá o erro "no such
  collation sequence: ci". Ler e exportar funciona normalmente. No Firebird, da collation `UNICODE_CI_AI`, em todas as
  colunas de texto.
- **No Firebird:**
  - os textos longos (`TEXT` no `schema.sql`: as fórmulas, as mensagens, o registro do cron) vão até **8191 letras** (no
    MySQL, 65535 bytes), porque viram `VARCHAR(8191)` (o `BLOB` de texto volta vazio como nulo no PHP); o texto livre, sem
    limite (`LONGTEXT`: a observação de um serviço), vira o `BLOB` de texto;
  - os nomes de índice e de regra passam de 31 letras só com um pedaço do md5 do nome inteiro no fim, e a tabela `no` é
    palavra reservada: num programa de fora (o `isql-fb`, o FlameRobin), escreva `"NO"`, entre aspas e em maiúsculas;
  - a chave única de várias colunas em que uma pode ficar vazia vira um índice único de uma expressão, porque no Firebird
    duas linhas com o mesmo valor e a outra coluna vazia contam como repetidas (no MySQL, não);
  - a hora do `NOW()` vem do PHP (o Firebird não tem fuso por conexão), no `FUSO` do `config.php`, como nos outros.
- **A ordem das colunas** de uma migração com `AFTER` só vale no MySQL: nos outros a coluna nova vai para o fim da tabela
  (muda só a ordem das chaves no JSON da API).
- **Os ids** podem pular números diferentes em cada banco (o MySQL reserva ids em bloco em alguns `INSERT ... SELECT`).

### Vindo do sistema anterior

`php importar.php <banco_antigo>` (ou, pela API, `recurso=importacao`, `acao=importar`, `banco=<banco_antigo>`) traz a árvore, os
relógios, as fotos, os usuários, os campos e todo o histórico (convertido em lançamentos), numa transação só: se parar no meio,
nada fica gravado. Com `--substituir` (na API, `substituir=1`), apaga antes o que já existe neste banco. O [`PORTE.md`](PORTE.md) registra, item por item, como cada
comportamento do sistema antigo foi portado.

---

## Perguntas frequentes

**Preciso lançar tudo à mão?**
Não. O uso do relógio do dia é registrado sozinho, no horário de uso. Você só lança o que o sistema não tem como saber: a corda,
a leitura de carga do smartwatch, o sol, o winder, a troca de pilha e o dia em que usou outro relógio. E cada aviso já traz o
botão que o resolve.

**Tem aplicativo para o celular?**
Tem, sem loja: o próprio site se instala como aplicativo (um ícone, tela cheia, sem pedir a senha, com as notificações). Veja
[O aplicativo no celular](#o-aplicativo-no-celular): três passos em **Minha conta**.

**Onde guardo o manual, a nota fiscal, as fotos do relógio?**
Na página **Documentos** dele (pela ficha: **Abrir os documentos**). Escolha a categoria (Manual, Nota fiscal, Nota fiscal
(XML), Fotos, Vídeos, Diversos), os arquivos, e envie. As fotos viram uma galeria com apresentação, os vídeos tocam em
sequência, o PDF abre no visualizador e o XML da nota mostra o resumo. O manual que só existe como página da internet vira PDF
pelo navegador (**Imprimir → Salvar como PDF**).

**Minha esposa (ou um amigo) pode ver a minha coleção?**
Pode. Em **Aprovações**, **Convidar**: o e-mail dela e o que ela vai ver (uma coleção, ou tudo seu). Ela recebe um link: sem
conta, cria uma por ele; com conta, entra e aceita. Ou ela mesma pede acesso (em **Minha conta**, ou já no cadastro) com o
código que você passa: o seu (em **Minha conta › Seus dados**, para todas as suas coleções) ou o de uma coleção (na tabela
**Coleções**); e você aprova. Para tirar o acesso depois: **Aprovações › Quem vê as suas coleções**.

**Dá para ter mais de uma coleção?**
Dá: **Minha conta › Nova coleção**. Ela pode usar uma árvore de grupos que você já tem (o cadastro fica em comum: um campo novo
vale nas duas) ou começar com a sua própria. O seletor do menu troca de coleção.

**Criei a conta pelo cadastro e ela vai sumir?**
A conta do cadastro aberto é de demonstração por 30 dias (o `DEMO_DIAS` do servidor). Um e-mail avisa 7 dias e 1 dia antes; para
continuar, peça ao administrador para torná-la oficial. Vencida, ela sai com as coleções dela.

**Por que saiu este relógio, e não outro?**
Olhe embaixo do nome dele, na página **Hoje** ou na **Plano**: cada dia traz o motivo da escolha. Se for *"Garantia de
rodízio"*, ele estava parado além do limite (ou nunca tinha sido usado e já está na coleção há mais tempo que o limite) e passou na
frente de todos, qualquer que fosse a nota;
sortear de novo dá o mesmo resultado enquanto ele não for usado. Se for *"Sorteio pela nota"*, a frase traz a nota e a chance
que ele tinha. Um dia sem motivo foi gravado antes de o sistema guardar isso: sorteie de novo para ele aparecer.

**E se eu não quiser usar o relógio sorteado?**
Em **Próximos dias** (na página Hoje) ou na página **Plano**, cada dia tem o **trocar por…**: escolha o relógio e clique em
**Trocar**. Hoje, ele passa a ser o do pulso a partir de agora; num dia que vem, só aquele dia muda, e fica marcado *à mão*. Na
escala inteligente, o plano é refeito a partir do dia trocado (os lembretes de carregar e de dar corda dos dias seguintes se
ajustam). Num dia escolhido à mão, a mesma lista tem **voltar a sortear**. Também dá para **Sortear de novo** a partir de hoje
ou de amanhã, ou montar **a próxima semana** em qualquer dia; com **Sobrescrever tudo** marcado, os dias escolhidos à mão e
os livres também saem e são sorteados de novo.

**O dia de hoje não se troca no próprio dia**, a não ser que os Ajustes do rodízio deixem (**Trocar o relógio de hoje no próprio dia**,
desmarcada no padrão): no dia de hoje, no lugar do **trocar por…**, aparece *hoje fica (troca a partir de amanhã)*, e o que você
muda vale de amanhã em diante. Quer usar outro relógio hoje assim mesmo? Marque o **Pôs no pulso** dele: o uso fica registrado,
e o plano não muda.

A mesma lista tem o grupo **Sortear este dia por**: *a maior nota*, *sorteio pela nota*, *aleatório, todos com a mesma chance*
*fila: o mais tempo sem uso* ou *o menos usado: menos dias de uso no total*. Só aquele dia é sorteado na hora, por essa forma, entre os relógios do bloco do modo ativo
que cobre o dia (sem bloco, entre todos os disponíveis; no modo personalizado, só os que a linha `candidato` do roteiro
aceita no dia, como no plano), sem o relógio que o dia tinha; a garantia de rodízio vem na frente
(menos no aleatório), e os dias anteriores do plano contam como uso. O dia fica *à mão*, com o motivo *"Sorteado à mão (a
maior nota): …"*, e por isso o Sortear de novo e o cron o respeitam; **voltar a sortear** devolve o dia ao modo. Hoje, o
sorteado vai para o pulso a partir de agora. Pela API: `recurso=rodizio`, `acao=trocar_dia`, `relogio_id=sortear:<forma>`
(`inteligente`, `ponderado`, `aleatorio`, `fifo` ou `menos_usado`).

**E se hoje eu não quiser usar relógio nenhum?**
No quadro do relógio do dia, no alto da página Hoje, **Sem relógio hoje** (pede confirmação): o dia fica **livre**, sem
relógio e sem sorteio, como os dias livres do plano. Se o relógio do dia já estava no pulso pelo rodízio, ele sai agora (o
tempo que já ficou conta como uso; o que nem começou não conta), e nenhum relógio vai ao pulso sozinho hoje. Os outros dias
não mudam. Mudou de ideia? O quadro passa a mostrar **Hoje sem relógio** com o **escolher…**: o relógio escolhido vai para
o pulso a partir de agora; ou **Sortear de novo** *inclusive hoje*, no modo de rodízio. Pela API: `recurso=rodizio`,
`acao=sem_relogio`. Só com a troca no próprio dia ligada em Rodízio › Ajustes do rodízio (**Trocar o relógio de hoje no próprio dia**).

**E um dia que vem: dá para deixar sem relógio (um dia de folga)?**
Dá. No **trocar por…** daquele dia (em **Próximos dias** ou na página **Plano**), escolha **Sem relógio (dia livre)** e
clique em **Trocar**: só aquele dia fica **livre**, sem relógio e sem sorteio, e os outros dias não mudam. Mudou de ideia? O
**escolher…** do dia põe um relógio nele, e **↺ voltar a sortear** o devolve ao sorteio. Para vários dias de uma vez, use o
Rodízio manual. No dia de hoje, a mesma opção faz o que o **Sem relógio hoje** faz (e, como ele, só com a troca no próprio
dia ligada). Pela API: `recurso=rodizio`, `acao=trocar_dia`, `relogio_id=livre`.

**E se eu não quiser dia sem relógio nenhum?**
Em **Rodízio › Ajustes do rodízio**, no quadro **O rodízio**, desligue **Dias sem relógio (folga)**. O **Sem relógio (dia livre)** some do
**trocar por…** e do Rodízio manual, o **Sem relógio hoje** some da página Hoje, e a API recusa a folga. Os dias que já
estavam livres continuam livres, até você escolher um relógio para eles ou voltar a sortear. A opção vem ligada, e vale nos
três níveis (o sistema, a sua conta e a coleção).

**E se eu quiser um relógio na coleção que o rodízio nunca escolha?**
No cadastro dele (**Editar cadastro**), desmarque **Entra no sorteio do rodízio** e grave. Ele continua ativo, com a carga e
os avisos, e você o usa quando quiser (o **Pôs no pulso**, o **Usando hoje**, o **trocar por…** de um dia), mas o sorteio
(o plano, a escala, o **Sortear este dia por**, o **Decida por mim**, a **Sugestão para agora**) não o escolhe mais. Os dias
já sorteados dele, de amanhã em diante, são sorteados de novo. Para tirá-lo de tudo, até dos avisos, desmarque **Relógio ativo**.

**E se um relógio ficar esquecido com a bateria no fim, ou com algo errado?**
Ligue a vistoria periódica em **Avisos › Ajustes dos avisos** (**Vistoria: a cada quantos dias conferir cada relógio**): cada relógio
ativo ganha o aviso **Vistoria** a cada tantos dias, em **Hoje é dia de**, e a página **Coleção › Vistorias** registra
várias de uma vez. Veja [A vistoria periódica](#a-vistoria-periódica).

**E se eu quiser comparar modos antes de escolher um?**
No menu **Rodízio › Simulador**: monte dois ou mais cenários (o modo, a forma de escolha, a garantia, os relógios no
sorteio...), escolha o período e clique em **Simular**. Nada é gravado; a comparação mostra o melhor de cada medida, e
**Aplicar este** grava o que mais agradar, igual ao que você viu. Veja [O simulador](#o-simulador).

**E se eu quiser escolher eu mesmo os relógios de um período?**
No quadro **Modo de rodízio** da página Hoje, escolha **Rodízio manual**, ponha o começo e o fim e clique em **OK**: os dias
aparecem de 7 em 7 (com as páginas embaixo), e em cada um você escolhe o relógio, **Decida por mim**, uma forma de **Sortear
este dia por** ou **Sem relógio (dia livre)**. **Gravar o rodízio manual** grava tudo. Veja [O rodízio manual](#o-rodízio-manual). Esses dias ficam mesmo quando
você sorteia de novo ou monta a próxima semana. (Pela API, há também a ação `periodo`, que reveza uma lista de relógios na
ordem, N dias seguidos cada.)

**Não gostei do que saiu num período. Como apago?**
No rodapé da página **Plano** (ou no quadro **Modo de rodízio** da página Hoje), em **Apagar um período**: ponha o começo, o
fim ou os dois (só o começo: dele até o fim do plano; só o fim: de amanhã até ele) e clique em **Apagar**. Os dias saem do
plano (os escolhidos à mão, os sorteados e os livres) e, em **Apagar e remover os registros** (a escolha de início da
lista), o modo de rodízio monta esses dias de novo. Vale de amanhã em diante (hoje já tem o relógio no pulso: para ele, o
**Sortear de novo** do modo de rodízio ou o **trocar por…**). Para deixar os dias do período sem relógio, escolha **Apagar e
deixar os dias livres** na lista (ou marque *livre* no Rodízio manual): eles aparecem como *livre: escolha à mão*, nem o
sorteio nem a escala põem relógio neles, cada um se escolhe no **escolher…** do próprio dia e **↺ voltar a sortear** devolve
o dia ao sorteio. Num dia livre que chega, não há relógio do dia: o pulso sozinho não põe nenhum, e você escolhe. Para
recomeçar do zero: **Apagar tudo** (com **Excluindo hoje**, também hoje). Veja [Apagar a
programação](#apagar-a-programação).

**O relógio está no carregador (ou no sol): o que aparece?**
O estado mostra onde ele está (*No carregador desde 06:30*). No smartwatch, a bateria sobe pelo campo *No carregador: horas
para encher*; quando enche, o aviso **Tirar do carregador** sai na hora pelo Telegram e aparece em **Hoje é dia de** com o botão
**Tirou do carregador**. Com o pulso sozinho ligado, o relógio do dia espera sair do carregador para ir ao pulso.

**Esqueci de marcar o Tirou (ou o Pôs).**
No painel do relógio, no quadro **Marcar**, escolha no menu o que aconteceu (*Tirar do pulso*, *Tirar do winder*...) e preencha
a hora. Ela já vem com a hora do navegador, e acompanha o relógio enquanto a página está aberta: sem mexer, vale agora (o
instante exato, com os segundos); mexendo, vale a hora que você pôs (ontem às 22:30), e ela para de andar. Basta acertar o que
mudou (a hora, o dia), sem escolher tudo de novo. Apagada, também é agora. Se o que foi marcado está errado, escolha
**Corrigir ou excluir uma marcação**: um segundo menu lista tudo o que foi lançado nos últimos 14 dias, e embaixo aparecem os
campos daquela marcação (o início e o fim de uma sessão; a hora e o valor de uma leitura). Mude o que estiver errado e clique
em **Salvar**, ou **Excluir**. Corrigir o pulso também corrige as medições do gasto que passam por aquele trecho: uma noite que
contou como no pulso por um Tirou esquecido deixa de puxar o gasto em uso para cima.

**Um relógio está no conserto.**
Desmarque **Relógio ativo** no cadastro. Ele sai do sorteio e das médias da coleção, mas o histórico continua.

**Tenho um tipo de relógio que o sistema não conhece (um kinetic, um relógio de bolso...).**
Crie um grupo para ele, os campos, os tipos de lançamento e uma versão da fórmula `energia` nesse grupo. Os avisos e os
critérios dos grupos de cima continuam valendo, e você sobrescreve só o que for diferente.

**O automático não aceita corda pela coroa.**
Desmarque o campo **Aceita corda pela coroa**: o aviso vira **Pôr no winder** em vez de **Dar corda**, e a escala simula uma
noite no winder para resolver.

**Posso usar só a API, sem as telas?**
Pode. As telas usam exatamente a mesma API.

---

## O aplicativo no celular

O sistema se instala como **aplicativo** no celular e no tablet, sem loja nenhuma (é uma PWA: o próprio site, com um
manifesto e um *service worker*): um ícone na tela inicial, abrindo em tela cheia, entrando sem pedir a senha e recebendo
as notificações. Tudo se faz em **Minha conta › Aplicativo no celular**, no aparelho em que você quer o aplicativo, em três
passos:

1. **Lembrar este aparelho.** O botão grava no navegador uma chave só desse aparelho (um cookie, válido por um ano), e o
   sistema passa a entrar por ela, sem pedir a senha. Só nesse aparelho: cada um tem a sua chave, e a tabela **Os aparelhos
   lembrados** mostra todas (o nome, desde quando, o último uso), com **Esquecer** em cada uma. Trocar a senha esquece todos.
2. **Instalar.** No Android (Chrome), o botão **Instalar o aplicativo** aparece ali mesmo; senão, no menu do navegador,
   **Instalar aplicativo** (ou **Adicionar à tela inicial**). No iPhone e no iPad, no Safari: **Compartilhar › Adicionar à
   Tela de Início**. O aplicativo instalado abre já entrando: o manifesto leva a chave do aparelho lembrado, e ela vira o
   cookie do aplicativo (no iPhone o aplicativo não compartilha os cookies do Safari; é por isso que o passo 1 vem antes).
3. **Ligar as notificações.** No quadro **Notificações neste aparelho**, logo abaixo: o relógio do dia, a véspera e os
   avisos chegam como notificação do aparelho (o Web Push; no iPhone, só de dentro do aplicativo instalado). O que chega se
   escolhe na página **Avisos**, em **Destinos** (veja [Mensagens e agendas](#mensagens-e-agendas)).

O aplicativo é o site: as mesmas telas, atualizadas sozinhas a cada abertura (nada para baixar da loja). O *service worker*
guarda o estilo, os scripts, os ícones e os textos do idioma, para abrir rápido; as páginas e os dados vêm sempre da rede (as
páginas, direto: o *service worker* não se mete, e o pedido de senha do login aparece), e sem rede aparece a página **Sem
conexão**, com **Tentar de novo**. Pela API: `recurso=manifest` e `recurso=sw` (sem login),
e `recurso=conta` com `acao=aparelho_lembrar` (o cookie) e `acao=aparelho_esquecer`. Quem prefere um atalho de um toque só,
sem abrir nada, tem a seção seguinte.

## Marcar pelo celular, com um toque

Tudo o que a tela marca, a API marca, então um atalho na tela inicial do celular faz o **Pôs**, o **Tirou** ou o **No
carregador** sem abrir o site. Duas coisas da API existem para isso: `acao=alternar` (abre a sessão se está fechada, fecha se
está aberta: um botão só para pôr e tirar) e `relogio_id=hoje` (o relógio do dia, sem precisar saber o número dele). A resposta
traz a `mensagem` pronta para mostrar (*"Xiaomi Band 8: No pulso desde 12/10 07:19."*).

O pedido é sempre o mesmo, mudando só o tipo (`pulso`, `carregador`, `sol`; o `winder` tira e põe de volta no lugar do relógio, se está livre: o primeiro pôr no winder é pela página Winders) e o relógio:

```text
POST https://seu-servidor/relojoeiro/api.php
cabeçalho  X-Api-Token: <o API_TOKEN do config.php>
corpo      recurso=lancamento&acao=alternar&relogio_id=hoje&tipo=pulso
```

- **iPhone (app Atalhos):** novo atalho, ação **Obter Conteúdo do URL**: o endereço do `api.php`, método **POST**, em
  **Cabeçalhos** o `X-Api-Token`, em **Corpo da Solicitação** o tipo **Formulário** com os campos `recurso`, `acao`,
  `relogio_id` e `tipo`. Depois, **Obter Valor do Dicionário** (chave `mensagem`) e **Mostrar Notificação** com ele. Adicione o
  atalho à Tela de Início; um para o pulso, outro para o carregador.
- **Android:** o app **HTTP Shortcuts** (gratuito) faz o mesmo: método POST, o cabeçalho, os campos do formulário e "mostrar a
  resposta" como notificação; cada atalho vira um ícone na tela inicial.
- **Home Assistant:** um `rest_command` com o mesmo pedido, chamado por um botão, por um NFC na caixa dos relógios, ou pela
  tomada inteligente do carregador (ligou: `iniciar` no carregador; desligou: `encerrar`).
- **Para um relógio que não é o do dia,** troque `hoje` pelo número dele (o `id`, na ficha ou na API em
  `recurso=hoje&mostrar[relogios]=id,nome`). Uma leitura de carga é `acao=lancar&tipo=carga&valor=68`.

O token dá acesso a tudo: guarde-o só no celular (com bloqueio de tela) e troque o `API_TOKEN` se o aparelho for perdido.

## Cópia de segurança

Com a `BACKUP_PASTA` no `config.php` (uma pasta do servidor **fora da pasta publicada**, com escrita para o PHP), o cron faz
**uma cópia do banco inteiro por dia**, na rodada da noite, e guarda as `BACKUP_MANTER` mais novas (padrão 7): a cada cópia
nova, as mais velhas saem. A pasta dentro da publicada é recusada (qualquer um baixaria o banco pelo navegador).

- **O arquivo** é `relojoeiro-AAAA-MM-DD-HHMMSS.jsonl.gz`: JSON Lines comprimido, uma linha por registro, **o mesmo nos quatro
  bancos**. Uma cópia de um MySQL volta num PostgreSQL, num SQLite ou num Firebird, desde que o sistema esteja na mesma versão (a mesma
  última migração).
- **Os documentos:** os arquivos já ficam na pasta deles, e a cópia deles dentro do banco (que pode ser grande) só entra na
  cópia de segurança com `BACKUP_DOCUMENTOS = true`. Sem ela, ao restaurar, os documentos voltam sem a cópia no banco e o cron
  refaz a que for pedida.
- **Na página Sistema**, em **Cópia de segurança**: as cópias da pasta (quando, o tamanho, com ou sem documentos), **Baixar**
  (guarde uma fora do servidor de vez em quando), **Restaurar** e **Fazer uma cópia agora**.
- **Restaurar** volta o banco inteiro para aquela cópia: antes, o sistema guarda uma cópia do que está agora (dá para voltar
  atrás); depois, num passo só, troca todos os registros pelos da cópia. Se algo falha no meio, nada muda.
- **Para mudar de banco** (do SQLite para o MySQL, por exemplo): instale o banco novo, aplique as migrações, ponha a cópia na
  pasta das cópias e restaure.
- **Pela API:** `recurso=backup` (a situação e as cópias; `arquivo=` baixa uma), e as escritas `fazer` e `restaurar`.
- **O que foi excluído continua nas cópias de antes.** Excluir uma conta, uma coleção ou um relógio tira tudo do banco e os
  arquivos da pasta na hora, mas as cópias de segurança feitas antes guardam o que havia, até saírem pela regra do
  `BACKUP_MANTER` (7 dias, sem a linha). Para tirar de vez, apague também as cópias velhas da pasta.
- **Para desligar** (outra rotina já copia o banco, ou é uma instalação de teste): `define("BACKUP_ATIVO", false);` no
  `config.php`. O cron não faz cópia, a escrita `fazer` é recusada e o quadro **Cópia de segurança** some da página Sistema.

Antes de restaurar, o sistema confere o gzip inteiro, o JSON, as tabelas, as colunas e os binários. Nas cópias novas,
confere também a quantidade de registros de cada tabela; cópias antigas válidas continuam aceitas. Uma cópia reprovada nessa conferência não
altera o banco nem a lista de cópias. O cabeçalho das cópias novas traz `verificacao=1`, e cada tabela traz `registros`.

## Reescrever o sistema do zero

Quem quiser reescrever o Relojoeiro, em outra linguagem, outro banco ou outro framework, e chegar ao mesmo sistema, pede à API o
roteiro: `api.php?recurso=reconstrucao` (o mesmo que `api.php?recurso=ajuda&parte=reconstrucao`). Ele traz:

| Parte | O que tem |
|---|---|
| `o_que_e`, `como_usar` | o que o sistema faz e como ler o roteiro (e onde está o resto: a API, o cadastro inicial, este README, os testes) |
| `secoes` | os princípios (o sistema não sabe nada de relógios, tudo pela API, falha segura, o banco que se defende, os quatro bancos, o tempo em dias), a arquitetura, **a ordem de construção** (do banco à aceitação, em 14 passos) e as regras de cada parte: árvore e campos, lançamentos e linha do tempo, o motor das fórmulas, avisos, gasto medido e autonomia, critérios e nota, modos de rodízio, plano e escala inteligente, pulso sozinho, cron, mensagens, agenda e eventos, documentos, telas (celular, tablet e computador), segurança e testes |
| `telas` | **a especificação visual, tela por tela**, para a reescrita reproduzir a mesma interface (não uma parecida): o visual com os valores exatos (as cores em hexadecimal, as letras, a altura dos campos e botões, cada componente: cartão, quadro, pares rótulo e valor, tabela, etiquetas, barra de carga, abas, barra de salvar), as larguras e o que muda no celular, no tablet e no computador, o comportamento comum (gravar, confirmar, sem login, banco desatualizado, fotos); o menu na ordem; e cada página com o endereço, o que lê e grava na API e as partes de cima para baixo, com cada tabela (as colunas), cada formulário (os campos com rótulo, tipo, padrão e limites), cada botão (o texto e o que manda para a API) e cada mensagem, palavra por palavra. E as capturas em `docs/telas/` |
| `modelo_de_dados` | **lido do próprio banco em uso**, na hora: cada tabela com o que ela guarda, as colunas (tipo, vazio, padrão), a chave primária, as chaves estrangeiras (e o que acontece ao apagar), as chaves únicas, os índices e as regras de validação. Nunca fica atrás da versão instalada |
| `listas` | as listas do código, também lidas na hora: as funções das fórmulas (com os argumentos e se leem o histórico), os tipos de campo, os formatos de lançamento, as repetições dos eventos, os dias da semana, as âncoras das mensagens, os canais, as migrações e as constantes do `config.php` |
| `codigo` | a lista dos arquivos do sistema (a mesma do `recurso=codigo`, sem o conteúdo); e cada página em `telas` diz os arquivos dela (`codigo`) |

O contrato da API (cada consulta, cada escrita e cada campo) fica no `recurso=ajuda`, e o conhecimento sobre relógios (os campos,
as fórmulas, os avisos, os critérios e os modos que vêm prontos) no `schema.sql` e nos recursos `cadastros` e `criterios`: o
roteiro aponta para eles. A aceitação é o `testes/cenario.php`: a reescrita tem de dar as mesmas respostas.

E o código de verdade, como está agora, sai pelo `recurso=codigo`, lido do disco na hora do pedido (assim nunca fica atrás de uma
alteração): o CSS, o JavaScript, cada página (e o HTML que ela entrega ao navegador, já montado), a API, o núcleo, o banco e as
migrações, o servidor, os testes e as capturas. Para ler no navegador, um arquivo puro:

```
api.php?recurso=codigo                                   a lista: cada arquivo com a camada, o que é, o tamanho e o SHA-256
api.php?recurso=codigo&arquivo=estilo.css&cru=1          o CSS, puro
api.php?recurso=codigo&arquivo=hoje.js&cru=1             o JavaScript da página Hoje, puro
api.php?recurso=codigo&arquivo=index.php&html=1&cru=1    o HTML que a página Hoje entrega ao navegador
api.php?recurso=codigo&conteudo=1&f[arquivos][camada]=tela   tudo o que é tela, de uma vez, em JSON
```

Só saem os arquivos do sistema (os do repositório). O que fica de fora de propósito vem em `nao_mostrados`, cada um com o porquê
e o que ver no lugar: o `config.php` (tem as senhas: no lugar, o `config.exemplo.php` e as constantes explicadas na reconstrução),
a chave do Google, o banco (o modelo está na reconstrução e os dados na API), a pasta dos documentos e as senhas dos usuários (só
o hash existe).

## Como é por dentro

- **PHP 8.1+ puro, com SQLite, MySQL/MariaDB, PostgreSQL ou Firebird.** Sem framework, sem Composer e sem dependências,
  para rodar em qualquer hospedagem com PHP. Cada banco pela extensão do PHP (`sqlite3`, `mysqli`, `pgsql`, `pdo_firebird`); o SQL do sistema é
  escrito uma vez só e o [`banco.php`](banco.php) traduz o que muda de um banco para outro.
- **Motor de fórmulas próprio**, com análise sintática, funções de histórico, versões por grupo e dependências entre fórmulas.
- **Simulação:** a escala e as previsões simulam lançamentos futuros e recalculam as fórmulas dia a dia, sem gravar nada.
- **Front-end em HTML e JavaScript puro.** Cada página PHP só entrega o esqueleto; o `.js` dela chama a API e monta a tela.
  **Nada sai antes do login:** a página confere o usuário e a senha no servidor antes da primeira linha (`pagina_login()`, no
  `lib.php`, chamada pelo `topo()`) e, sem eles, responde 401 com o pedido de senha do navegador, sem menu nem esqueleto (se a
  pessoa cancelar, só aparece "Entrar", com os links **Tentar de novo** e **Criar conta**). O login vale para a página e para a
  API ao mesmo tempo (o mesmo realm). Só passam sem login a **Criar conta** e, antes de existir algum usuário, as páginas da
  instalação. Os scripts levam a data do arquivo na URL, para o cache do navegador não servir uma versão antiga.
- **Cron mudo e rastreável:** roda a cada minuto, não escreve na saída e registra cada execução no banco (sem atividade, 7 dias;
  com atividade ou erro, 1 ano). Um erro fatal vai para o banco ou, se nem o banco responder, para um arquivo temporário.
- **Documentos à prova de perda:** cada arquivo fica na pasta e, se pedido (pelo sistema, pelo relógio ou pelo arquivo),
  inteiro, no banco; o cron recria o que sumir, copia o que falta e limpa o que sobrou (veja [Os documentos do
  relógio](#os-documentos-do-relógio)).
- **Banco que se defende:** relacional e normalizado, com chaves estrangeiras e regras de validação (`CHECK`, `NOT NULL`,
  `UNIQUE`) nos quatro bancos: uma gravação errada é recusada pelo próprio banco (veja [O modelo do banco](#o-modelo-do-banco)).
- **Falha segura:** sem token válido ou com o banco desatualizado, o sistema para e explica o motivo, em vez de rodar pela metade.
- **Várias pessoas, separadas pelo banco:** cada pedido vale numa coleção, e a camada do banco reescreve cada consulta para
  enxergar só ela (e a árvore dela); nenhuma tela ou recurso precisa lembrar de filtrar. Uma coleção que você não vê responde
  404, como se não existisse.
- **Seis idiomas:** todo texto passa pelo `t()`, com o português como chave e um arquivo por idioma (veja
  [Os idiomas](#os-idiomas)).

### O modelo do banco

O banco é relacional e normalizado (desde a migração v16; desde a v25, em 60 tabelas): cada coisa numa tabela, cada ligação
entre tabelas uma **chave estrangeira**, e nenhuma lista guardada como texto dentro de um campo. As contas (`usuario`), as
coleções (`colecao`, com o dono e a raiz da árvore), os membros (`colecao_usuario`), o acesso a tudo de um dono (`acesso_dono`),
os convites, os pedidos, os tokens, os aparelhos do Web Push, os destinos (`destino` e uma tabela por tipo) e as agendas
(`agenda` e uma tabela por tipo). A árvore (`no`) tem a raiz com o dono e os grupos apontando para o de cima; o cadastro dela
(campos, tipos, fórmulas, avisos, categorias) aponta para um grupo da árvore; o que é da coleção (relógios, modos, plano,
eventos, configuração, acessórios) aponta para a coleção. As ligações opcionais viraram tabelas de uma linha (o relógio de um
acessório, o relógio fixo de um bloco, o bloco de um dia do plano). Apagar direto no banco não deixa nada solto:

| A ligação | Ao apagar o de cima | Onde |
|---|---|---|
| obrigatória (a linha não existe sem o de cima) | **some junto** (`ON DELETE CASCADE`) | uma conta leva as coleções e as árvores dela; uma coleção leva os relógios, os modos, o plano, os destinos e as agendas; uma árvore leva as coleções que a usam; um grupo leva os grupos de dentro, os relógios, os campos, os tipos de lançamento, as fórmulas e os avisos dele; um relógio leva os lançamentos, os valores, as fotos, os documentos, o plano e os critérios próprios; um lançamento leva a medição do gasto; e assim por diante |
| opcional (a coluna aceita vazio) | **a ligação se desfaz** (`ON DELETE SET NULL`) | o relógio de um evento personalizado, o grupo e o relógio fixo de um bloco de modo, o bloco de um dia do plano, o tipo de lançamento que resolve um aviso, o relógio de um acessório (o acessório fica solto) |

Pela tela (**Grupos**, Excluir), apagar um grupo continua passando antes o que era dele (os grupos de dentro, os relógios,
os campos, os tipos, as fórmulas e os avisos) para o grupo de cima; a cascata vale para quem apaga direto no banco.

As listas viraram tabelas: os dias de um bloco de modo (`modo_bloco_dia`) e de um evento semanal (`evento_dia`), os tipos de
arquivo que uma categoria de documentos aceita (`documento_categoria_aceita`), as opções de um campo de lista
(`campo_opcao`) e, para cada destino e cada agenda, o que eles recebem (`destino_aviso`, `destino_evento`, `agenda_aviso`,
`agenda_evento`). O modo em uso é a coluna `ativo` do modo, e a medição do gasto chega ao relógio pelo lançamento que a fechou.
A tabela `config` guarda só os valores soltos de cada coleção, e a `sistema`, os do sistema inteiro.

Quatro referências ficam **pelo nome**, de propósito: as fórmulas e os critérios citam campos e fórmulas pelo identificador
(é o texto que você escreve, como `HORAS("pulso"; 30)`); o `destino_aviso` e o `agenda_aviso` citam o aviso pelo
identificador, porque um aviso pode ter várias versões (uma por grupo) e a escolha vale para todas (quando a última versão de
um aviso é apagada, o sistema apaga junto as linhas dele); e o campo, o tipo de lançamento e a fórmula citam a unidade pelo
símbolo, a chave dela na árvore (o sistema confere que ela existe e leva o símbolo novo junto quando ele muda).

**O banco valida o que guarda** (desde a migração v17), com os recursos do SQL padrão, e não só o sistema: uma gravação
errada é recusada venha de onde vier (a tela, a API, alguém mexendo direto no banco). A API responde `409`, com o nome da
regra quebrada no detalhe.

| Recurso | O que garante |
|---|---|
| `NOT NULL` | o que é obrigatório está preenchido (a origem de cada lançamento e de cada dia do plano, por exemplo) |
| `CHECK` | cada valor dentro do que vale. São 54 regras, cada uma com nome (`ck_<tabela>_<o quê>`) |
| listas fechadas (`ENUM`, que nos outros bancos vira `CHECK ... IN`) | os valores que uma coluna aceita: o formato do tipo de lançamento, a repetição do evento, a origem do lançamento (`manual`, `rodizio`, `importado`) e do dia do plano (`sorteio`, `manual`)... |
| `UNIQUE` | o que não pode repetir: o identificador de um campo, de um tipo, de uma categoria; o arquivo de um documento; **no máximo um modo em uso** |
| `FOREIGN KEY` | as ligações (acima) |

As regras `CHECK`, por assunto:

| Assunto | O banco recusa |
|---|---|
| Textos | nome, identificador, título, texto de aviso, fórmula e chave da configuração vazios ou só com espaços |
| Marcas sim/não | qualquer valor além de 0 e 1 (disponível, ativo, exclusiva, mede o gasto, usada, envia, cópia no banco, só nos desejados...) |
| Relógios | uma situação na coleção vazia (o identificador de um item da lista; o disponível fora da coleção é a gravação que recusa) |
| Tipos de lançamento | sessão exclusiva fora do formato sessão; "mede o gasto" fora do formato com valor; "fecha às" fora do formato sessão |
| Lançamentos e medições | fim antes do início; gasto medido (taxa) fora de 0 a 100%; horas negativas |
| Avisos | antecedência fora de 0 a 3650 dias; horas simuladas na escala fora de 0 a 48 |
| Critérios | peso fora de 0 a 100%; nota fora de 0 a 100; um conjunto de critérios de um grupo **e** de um relógio ao mesmo tempo; faixa que não é nem de número (com "de") nem de categoria; "de" negativo; "até" que não passa do "de" |
| Modos de rodízio | escala inteligente fora de 7 a 730 dias; dia da semana fora de 1 a 7 |
| Eventos personalizados | o que a repetição não usa (o dia do mês fora do mensal, o intervalo fora do "a cada N dias", a data fora do "uma vez" e do "a cada N dias") e a falta do que ela usa; dia do mês fora de 1 a 31; intervalo fora de 1 a 3650 dias; dia da semana fora de 1 a 7 |
| Acessórios | nome vazio; um tipo fora da lista (`pulseira`, `caixa`, `estojo`, `ferramenta`, `carregador`, `peca`, `outro`) |
| Documentos | tamanho zero; SHA-256 que não tem 64 caracteres; parte da cópia no banco abaixo de -1 (a -1 é a miniatura) |
| Foto do relógio | um tipo que não é imagem |
| Execuções do cron | fim antes do início; duração negativa |

**No máximo um modo em uso:** a marca `ativo` do modo é 1 no que está em uso e vazia (`NULL`) nos outros, e a coluna tem chave
única. O SQL padrão deixa repetir o vazio numa chave única, mas não o 1: dois modos em uso, o banco recusa.

Duas regras ficaram de fora por causa do MySQL 8, que não aceita `CHECK` na coluna `id` (auto-incremento) nem numa coluna de
chave estrangeira com `ON DELETE SET NULL`: "um grupo não é pai dele mesmo" (o sistema confere, e confere também os ciclos
maiores, que nenhum `CHECK` alcança) e as das ligações opcionais.

### Arquivos

| Arquivo | O que é |
|---|---|
| [`api.php`](api.php) | a API, a porta de toda leitura e escrita (a autenticação, o formato, a ordem dos recursos, os filtros, a resposta), com a documentação completa no cabeçalho |
| [`api/`](api/) | os recursos grandes da API, um arquivo cada (`hoje.php`, `ficha.php`, `configuracao.php`, `desejos.php`, `saidas.php`, `sugestao.php`, `estatisticas.php`, `hora_certa.php`, `passaporte.php`, `galeria.php`, `relatorios.php`, `unidades.php`, `ajuda.php`...), mais as funções dela (`funcoes.php`, com o `api_ler` dos relatórios) e as escritas (`escrita.php`): rodam dentro do `api.php`, e abertos direto não fazem nada (o `.htaccess` e o `nginx-relogios.conf` bloqueiam a pasta) |
| [`lib.php`](lib.php) | o núcleo: login, árvore, motor de fórmulas, avisos, critérios, rodízio, escala, documentos |
| [`colecoes.php`](colecoes.php) | as coleções no núcleo: o escopo do pedido, o `modelo.json`, os segredos cifrados, a tabela `sistema`, a migração v25 e o impacto das exclusões |
| [`alertas.php`](alertas.php) | os destinos (webhook, e-mail, Web Push) e as agendas (Google, CalDAV, Outlook, ICS) |
| [`envio.php`](envio.php) | o motor de envio: os campos cadastrados de cada destino, os limites, para quem e os transportes (pedido HTTP, e-mail, Web Push) |
| [`contas.php`](contas.php) | as contas: o cadastro aberto, Minha conta, as coleções e as árvores, os convites, os pedidos, os tokens e o painel do master |
| [`banco.php`](banco.php) | o banco: a conexão com o MySQL, o Postgres, o SQLite ou o Firebird, e a tradução do SQL de um para outro |
| [`operacoes.php`](operacoes.php) | as regras de cada gravação: validações e mensagens |
| [`cron.php`](cron.php) | o plano, a sessão do dia, as rodadas da manhã e da noite, os eventos, a agenda e a manutenção dos documentos |
| `index.php`, `plano.php`, `desejos.php`, `estatisticas.php`, `hora.php`, `acessorios.php`, `winders.php`, `programas.php`, `movimentos.php`, `galeria.php`, `passaporte.php`, `ficha.php`, `documentos.php`, `historico.php`, `avisos.php`, `modos.php`, `configuracao.php`, `destinos.php`, `agendas.php`, `servidores_email.php`, `para_onde.php`, `criterios.php`, `grupos.php`, `cadastros.php`, `execucoes.php`, `conta.php`, `aprovacoes.php`, `usuarios.php`, `cadastro.php` | as páginas (só o esqueleto; a `cadastro.php` é a pública) |
| `relojinho.js` | o reloginho da barra e do favicon: 24 tipos de relógio desenhados em canvas, com a hora certa, um por hora (na ordem, sorteado ou sem repetir) |
| `sw.js`, `offline.html`, `icone-*.png` | o aplicativo no celular: o *service worker* (entregue por `recurso=sw`, com a versão na frente: o cache das telas, a página sem conexão e o Web Push), a página **Sem conexão** e os ícones (192, 512 e 180 px) |
| `ajuda.php` | a página de ajuda: só o esqueleto; o `ajuda.js` pede o texto à API (`recurso=manual`: as seções do README para quem usa, já em HTML, convertidas no `lib.php`) |
| [`pagina.php`](pagina.php) | o topo com o menu e o fim das páginas; o `topo()` confere o login antes de mandar qualquer coisa (`pagina_login()`) |
| `api.js`, `hoje.js`, `painel.js`, `tabela.js`, `sugestao.js`, `foto.js`, ... | as telas, montadas no navegador a partir da API |
| [`estilo.css`](estilo.css) | o visual |
| [`textos/`](textos/) | os idiomas: `funcoes.php` (a função `t()`, a lista dos idiomas, o idioma do pedido, as datas e os números de cada idioma) e um arquivo por idioma (`en.php`, `zh-CN.php`, `hi.php`, `es.php`, `fr.php`: o texto em português => a tradução, por parte); abertos direto não fazem nada |
| [`schema.sql`](schema.sql) | a estrutura do banco (só a estrutura: sem dados) |
| [`modelo.json`](modelo.json) | o conjunto inicial de uma coleção nova (grupos, campos, tipos, fórmulas, avisos, critérios, categorias, modos, mensagens), sem códigos fixos |
| `migracao_v2.sql` … `migracao_v25.sql` | as migrações, aplicadas pela página Configuração |
| [`config.exemplo.php`](config.exemplo.php) | o modelo do `config.php` |
| [`instalar.php`](instalar.php) | instala o `schema.sql` no banco do `config.php`, qualquer um dos três (o mesmo que `recurso=instalacao`) |
| [`senha.php`](senha.php) | troca a senha de uma conta pela linha de comando do servidor, sem a regra de força da senha: `php senha.php <login> <senha>`; sem os dois, o menu com os usuários e a senha pedida duas vezes, sem aparecer (criar conta é pela API ou pelas telas) |
| [`importar.php`](importar.php) | importa os dados do sistema anterior (o mesmo que `recurso=importacao`) |
| [`reconstrucao.php`](reconstrucao.php) | o roteiro para reescrever o sistema do zero (o `recurso=reconstrucao` da API) |
| [`.htaccess`](.htaccess) | a proteção dos arquivos internos no Apache (e o login do site com o PHP por FastCGI) |
| [`nginx-relogios.conf`](nginx-relogios.conf) | o bloco do nginx que protege os arquivos internos |
| [`testes/`](testes/) | o teste de paridade: o mesmo roteiro pela API em cada banco, e o comparador das respostas; a conferência do layout de todas as telas, do celular ao computador, e do espelho entre a ficha e o painel da Hoje (a mesma ordem das seções e dos quadros) (`layout.cjs`; `LINGUA=en` confere num idioma); a da rolagem: em cada tamanho de tela, cada página rola até o fim, o menu aberto até o último item (sem a página de trás andar) e a gaveta Explicações até a última explicação (`rolagem.cjs`); a da atualização de um banco antigo: o banco instalado por uma versão anterior, com dados, passa para a de agora pelas migrações (`migracao.sh`); a simulação dos modos de rodízio: cada modo vivido dia a dia, com o relógio adiantado de mentira, conferido contra as regras deste README (`simulacao.sh`); a dos dicionários dos idiomas (`textos.php`); a montagem do README de cada idioma (`readme.php`); e a conferência da arquitetura (`arquitetura.php`: as regras que o código tem de seguir) |
| [`docs/telas/`](docs/telas/) | as capturas de tela deste README |
| `README.en.md`, `README.zh-CN.md`, `README.hi.md`, `README.es.md`, `README.fr.md` | este README nos outros idiomas. Não se editam à mão: o [`testes/readme.php`](testes/readme.php) monta cada um juntando o manual traduzido (`textos/manual/<idioma>.md`, as seções que a Ajuda mostra) e o resto traduzido (`textos/readme/<idioma>.md`: o começo, Experimente, a API, a Instalação, Como é por dentro, Como contribuir e a Licença) |
| [`PORTE.md`](PORTE.md) | o registro do porte da versão anterior |

---

A regressão `php testes/previsao.php` cobre a primeira descarga, recarga no rodízio, confiança, saída JSON e migrações v50/v51, leituras frequentes, correções das fontes, validade da janela e peso por idade.

As regressões `php testes/backup.php` e `php testes/motores.php` usam bancos SQLite novos e descartáveis. Conferem que uma cópia inválida preserve o banco, que cópias antigas válidas voltem e que pesos extremos e previsões de carga funcionem. Também rodam no trabalho de arquitetura do CI; as regressões do navegador continuam no trabalho de layout.

## Como contribuir

Melhorias são bem-vindas, e o caminho é sempre este repositório:

1. Para uma mudança grande, **abra uma issue antes** e conte o que pretende: evita trabalho que não vai entrar.
2. Faça um fork no GitHub, crie uma branch e faça a mudança. O fork serve só para preparar a proposta (veja a
   [licença](#licença)).
3. **Siga o jeito do código:** PHP e JavaScript puros, sem dependências, comentários e mensagens em português (as traduções
   vão em `textos/`). O que é conhecimento sobre relógios vai para o conjunto inicial (`modelo.json`), não para o código.
4. Mudou o banco? Crie uma `migracao_vN.sql` e registre em `$MIGRACOES` no `lib.php`: a estrutura no dialeto do MySQL, os
   dados em SQL comum aos quatro bancos (veja [Atualizações do banco](#atualizações-do-banco)).
   O `testes/migracao.sh` confere o caminho de quem já usa: um banco da versão anterior, com dados, passa pelas migrações para
   a de agora (o GitHub roda, nos quatro bancos, a cada push).
5. Mudou a API? **Explique cada campo novo** no dicionário da ajuda: o `"campos"` do `recurso=ajuda`, no `api/ajuda.php` (a seção do
   recurso, com o caminho do campo como chave). Ele é a fonte única: o dicionário do cabeçalho do `api.php` é gerado dele, com
   `php testes/dicionario.php --gravar` (não escreva no cabeçalho à mão).
6. **Rode o teste de paridade** ([`testes/`](testes/)) nos quatro bancos antes de mandar (o GitHub também roda, a cada push
   no `main`: o teste de paridade, a atualização de um banco antigo, a documentação, a simulação dos modos de rodízio, o layout, a rolagem e as consultas ao banco, em [`.github/workflows/testes.yml`](.github/workflows/testes.yml);
   o resultado aparece na aba **Actions** e no ✓ / ✗ ao lado de cada commit): `testes/paridade.sh`, com os
   bancos no ar, tem de terminar com `Tudo igual.` Ele confere também a documentação: o cabeçalho é o que a ajuda gera, e
   todo campo das respostas está explicado. Confere a arquitetura ([`testes/arquitetura.php`](testes/arquitetura.php), que
   o GitHub roda também num passo rápido, sem banco): as páginas só montam o esqueleto, a rede das telas é só a API, o
   banco só é tocado pelo núcleo, pela API e pelo cron, os arquivos internos ficam bloqueados pela web, toda ação e toda
   constante do `config.php` estão documentadas, e as outras regras listadas no começo do arquivo. E falha se o PHP der
   qualquer aviso (Warning, Notice, Deprecated) durante a rodada. Mexeu nas telas? Rode também a conferência do layout
   (`testes/paridade.sh --layout sqlite`): `0 problemas`, em português e nos outros idiomas (`LAYOUT_LINGUA=fr testes/paridade.sh
   --layout sqlite`, e o mesmo com `en`, `es`, `hi` e `zh-CN`: o GitHub roda um por idioma); e a da rolagem (`testes/paridade.sh --rolagem sqlite`):
   `A rolagem confere`. Mexeu no rodízio? Rode a simulação dos modos (`testes/simulacao.sh`, com o `faketime` instalado):
   `Os 19 modos conferem`. Mexeu no motor, numa consulta ou numa gravação da API? Rode a conferência das consultas ao banco
   (`testes/paridade.sh --consultas sqlite`): `As consultas cabem no orçamento` (cada pedido tem um teto de consultas, e relógios
   a mais não podem multiplicá-las: com o banco noutra máquina, cada consulta é uma ida e volta de rede).
7. **Todo texto novo passa pelo `t()`** (o `api.js` e o `textos/funcoes.php` têm a função), com o português como chave e os
   parâmetros entre chaves: `t("Excluir {1}?", {1: nome})`, nunca `"Excluir " + nome + "?"`. Nenhum texto escrito direto nas telas nem na API: o GitHub confere de dois jeitos. A regra 11 do `testes/arquitetura.php` recusa o texto entre aspas que vai para a tela fora do `t()` (o que não se traduz de propósito, como a marca, vai no `fixo("...")`), e `LINGUA=zh-CN testes/paridade.sh --textos sqlite` abre todas as telas com o sistema inteiro em chinês e acusa qualquer palavra em letra latina que não seja dado de quem usa nem venha do dicionário. Depois, traduza nos cinco
   arquivos de `textos/` e rode `php testes/textos.php` (o teste de paridade também roda): tem de terminar sem falta.
   Mudou este README? As traduções dele têm a marca da versão que traduzem (a primeira linha de `textos/manual/<idioma>.md`
   e de `textos/readme/<idioma>.md`), e o `php testes/textos.php` acusa a que ficou para trás: traduza o trecho mudado, ponha
   a marca nova (`php testes/textos.php --manual` e `php testes/readme.php --original` dão o original com ela) e rode
   `php testes/readme.php`, que monta de novo os `README.<idioma>.md`.
8. Abra o pull request contando o que muda para quem usa e como você testou.

---

## Licença

O Relojoeiro é **código-fonte disponível**, não software livre: o código está à vista, mas tem dono e regras de uso. Em
resumo (o que vale é o texto do [`LICENSE`](LICENSE)):

| ✅ Pode | ❌ Não pode |
|---|---|
| instalar e usar para você, a sua família ou a sua empresa | criar um projeto novo baseado neste código, no todo ou em parte, nem reescrito em outra linguagem |
| alterar o código da sua instalação | distribuir o código, original ou alterado, fora deste repositório |
| propor melhorias por pull request aqui | oferecer o sistema como serviço para outras pessoas |
| fazer fork no GitHub para preparar essas propostas | manter um fork como projeto separado |

Para qualquer outro uso, peça autorização pelo GitHub ([Challado](https://github.com/Challado)).

> 💡 **Contribua, não copie.** Ser contribuidor do Relojoeiro é muito melhor que fazer um fork: a sua melhoria entra para
> todos, com o seu nome no histórico, e você não corre risco nenhum. Já um fork que vira projeto próprio viola a licença,
> e os direitos sobre este código são defendidos: pedido de remoção nas plataformas, ação judicial com indenização e até
> ação penal (a Lei 9.609/98 trata a violação de direito de autor de software como crime). Mesmo quem acha que está certo
> pode ter de se defender, e isso custa tempo e advogado. **Na dúvida, pergunte antes:** a resposta é de graça, a
> discussão depois não é.

---

## In English

**Relojoeiro** ("watchmaker") is a self-hosted rotation planner for watch collections. Every day it picks which watch goes on
your wrist, scoring each one by the criteria you set (days unworn, balance of use, your preference, battery or power reserve),
and it can plan weeks or months ahead by simulating each watch's charge day by day. It reminds you (by Telegram or any
webhook, e-mail, Web Push, and Google, CalDAV/iCloud, Outlook or ICS calendars) to wind the automatic, charge the smartwatch,
put the solar in the sun and replace the battery, and it learns each smartwatch's real battery drain from your readings.
Several people share one install, each with their own collections, sharing them by invitation or request. Everything about watches (types, fields, formulas, alerts) is data you
edit, not code. PHP 8.1+ with SQLite, MySQL/MariaDB, PostgreSQL or Firebird, no dependencies, and a complete REST API
(`api.php?recurso=ajuda`).

The screens, the API messages, the in-app help and this README come in six languages: Portuguese (the original), English,
Chinese, Hindi, Spanish and French. **The full README in English is [`README.en.md`](README.en.md).** The code is
**source-available, not open source**: you may install, use and modify it for yourself, and contribute back through pull
requests, but you may not publish derived projects or redistribute it (see [`LICENSE`](LICENSE), in Portuguese).
Contributions are welcome.

---

<p align="center"><sub>Feito para quem tem mais relógios do que pulsos. ⌚</sub></p>
