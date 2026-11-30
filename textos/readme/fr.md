<!-- origem: a7b80b3f8fd3b7f673d120e40c168cc84af045bf -->
<!-- parte 1 -->
# ⌚ Relojoeiro — Relógios 2

🌐 [Português](README.md) · [English](README.en.md) · [中文](README.zh-CN.md) · [हिन्दी](README.hi.md) · [Español](README.es.md) · **Français**

> **La rotation intelligente d'une collection de montres.** Chaque jour, il dit quelle montre va au poignet, rappelle de
> remonter, de charger, de mettre au soleil et de changer la pile, et fait porter toute la collection, pas seulement la
> préférée. Plusieurs personnes utilisent le même système, chacune avec ses collections, et partagent ce qu'elles veulent.

**[▶ Essayez maintenant, sans rien installer](https://servidor2.lucas.inf.br/relojoeiro/cadastro.php)** : créez un compte de démonstration sur le serveur du
projet (valable 30 jours, déjà avec une collection prête pour enregistrer vos montres).

![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4?logo=php&logoColor=white)
![SQLite, MySQL/MariaDB, PostgreSQL ou Firebird](https://img.shields.io/badge/base%20de%20donn%C3%A9es-SQLite%20%7C%20MySQL%20%7C%20PostgreSQL%20%7C%20Firebird-336791)
![sans dépendances](https://img.shields.io/badge/d%C3%A9pendances-aucune-2ea44f)
![API REST](https://img.shields.io/badge/API-REST%20%2B%20JSON%2FXML-0366d6)
[![licence](https://img.shields.io/badge/licence-code%20source%20disponible-orange)](#licença)

![La page Aujourd'hui : la montre du jour, quoi faire aujourd'hui, le planning des prochains jours et le panneau d'une montre](docs/telas/hoje.png)

<sub>La page **Aujourd'hui** avec une collection de démonstration de 8 montres (des modèles courants, six semaines de port
saisies par l'API) : celle du jour (la Casio, au poignet depuis 7 h), quoi faire aujourd'hui, le planning intelligent des
prochains jours et, à droite, le panneau de la Tissot, ouvert à côté (dans la Configuration, il peut s'ouvrir en fenêtre
flottante, par-dessus la page).</sub>

| | |
|---|---|
| **[Pourquoi il existe](#por-que-isso-existe)** · [L'idée centrale](#a-ideia-central-o-sistema-não-sabe-nada-de-relógios) · [Comment ça marche](#como-funciona) · [Une journée avec lui](#um-dia-com-o-relógios-2) | **[Essayez en 1 minute](#experimente-em-1-minuto)** · [Les écrans](#as-telas) · [L'API](#a-api-uma-porta-só-para-tudo) · [Installation](#instalação) |
| [Plusieurs personnes](#várias-pessoas-contas-coleções-e-acesso) ·[Questions fréquentes](#perguntas-frequentes) · [Comment c'est à l'intérieur](#como-é-por-dentro) | [Comment contribuer](#como-contribuir) · [Licence](#licença) |

---

## Pourquoi cela existe {#por-que-isso-existe}

Qui collectionne les montres connaît la scène :

- **La préférée va au poignet tous les jours**, et celle que vous avez achetée avec tant d'amour dort dans le tiroir depuis
  deux mois.
- **L'automatique s'arrête** parce que personne ne l'a portée le week-end, et vous voilà à régler à nouveau l'heure, la date
  et la phase de lune.
- **La solaire se décharge dans le noir** de la boîte, sans que vous le remarquiez.
- **La pile s'épuise sans prévenir**, justement sur la montre que vous vouliez porter aujourd'hui.
- **La smartwatch se réveille sans batterie** le jour où c'était son tour.
- **La révision de la mécanique** (« tous les 5 ans ») et **la garantie** (« elle expire en mars ? ») restent dans la mémoire,
  c'est-à-dire nulle part.

Un tableur règle la moitié du problème : il se souvient, mais il ne décide pas. **Relógios 2** décide. Il sait depuis combien
de temps chaque montre est au repos, quelle charge elle a maintenant, à quel point vous l'aimez et combien elle a été portée
par rapport aux autres. Avec cela, il construit le plan des prochains jours, ou des deux prochaines années, avec les rappels
déjà au bon endroit.

Le matin arrive un message sur Telegram : *« Aujourd'hui : Seiko 5. Remonter l'Orient (la réserve s'épuise à 15 h). »*
Le soir, un autre : *« Demain : Xiaomi Band. Charger avant de dormir : elle atteint 20 % demain à 14 h. »*
Et Google Agenda contient le changement de pile de la Casio en novembre et la révision de la Tissot en 2027.

<!-- parte 2 -->
## Essayez en 1 minute {#experimente-em-1-minuto}

**Sans installer :** créez un compte de démonstration sur
[servidor2.lucas.inf.br/relojoeiro](https://servidor2.lucas.inf.br/relojoeiro/cadastro.php) (valable 30 jours ; le compte naît avec
une collection et l'ensemble initial, et vous seul voyez ce que vous y enregistrez).

**Sur votre machine :** il suffit de PHP 8.1+ avec l'extension `sqlite3` : pas de serveur web ni de serveur de base de données.

```sh
git clone https://github.com/Challado/relojoeiro.git && cd relojoeiro
cp config.exemplo.php config.php
```

Dans le `config.php`, changez deux lignes pour utiliser SQLite (le fichier de la base est placé à côté du dossier) :

```php
define("DB_TIPO", "sqlite");
define("DB_ARQUIVO", __DIR__ . "/../relogios.sqlite");
```

```sh
php instalar.php --lingua=fr  # la structure et l'ensemble initial (en français)
php -S localhost:8000         # le serveur (laissez-le tourner) et ouvrez http://localhost:8000
# dans un autre terminal, le premier utilisateur (le master), par l'API avec l'API_TOKEN du config.php :
curl -H "X-Api-Token: votre-jeton" --data-urlencode recurso=usuarios --data-urlencode acao=salvar --data-urlencode login=vous \
  --data-urlencode senha=Votre-mdp-1 --data-urlencode senha_confirmacao=Votre-mdp-1 http://localhost:8000/api.php
```

Enregistrez quelques montres dans **Aujourd'hui → Nouvelle montre**. Pour construire le planning sans attendre le cron, lancez
`php cron.php --forcar`.

> Le serveur intégré de PHP (`php -S`) sert seulement à essayer : il livre n'importe quel fichier du dossier, y compris le
> `config.php`. Pour un vrai usage, suivez l'[Installation](#instalação).

---

<!-- parte 3 -->
## L'API : une seule porte pour tout {#a-api-uma-porta-só-para-tudo}

Le `api.php` est le **seul back-end**. Les pages ne sont que l'écran : le JavaScript de chacune appelle l'API et construit le
HTML, sans faire de calcul (les résumés, les pourcentages, les totaux et les situations, comme le résumé du Plan et la
situation du cron, arrivent prêts de l'API ; l'écran ne garde que ce qui lui revient : filtrer, trier et additionner ce que
les filtres du tableau laissent visible). C'est pourquoi **tout ce que fait l'écran, un script peut le faire aussi** :
automatisations, raccourcis sur le téléphone, intégration avec Home Assistant, un widget.

L'API fait aussi ce qui vient avant et autour des écrans : elle **installe la base** (`recurso=instalacao`), **crée le premier
utilisateur** (`recurso=usuarios`, avec le jeton), **importe le système précédent** (`recurso=importacao`), l'**inscription
ouverte** (`recurso=cadastro`, sans identifiant), les **comptes** (`conta`, `colecoes`, `acessos`, `convites`, `pedidos`,
`aprovacoes`) et fait l'**identification des pages** (`recurso=entrar` : quand la connexion tombe avec la page déjà ouverte, l'API demande l'utilisateur et le mot de passe et
renvoie à la page ; à l'ouverture, la page elle-même les demande déjà, avant d'envoyer quoi que ce soit). Les scripts en ligne de commande (`instalar.php` et `importar.php`) sont des raccourcis : ils
appellent les mêmes opérations de l'API. Le `senha.php` est l'exception voulue : il change le mot de passe d'un compte par le
serveur, sans la règle de force du mot de passe (qui a le serveur en main décide), ce que l'API ne fait pas.

Hors de l'API, il n'y a que le **cron** (`cron.php`, l'horloge du système : il monte le plan, ouvre et ferme la session du
jour, envoie les messages, synchronise les agendas, déclenche les événements et s'occupe des copies des documents), qui utilise
les mêmes fonctions que l'API ; ce qu'on peut demander sur le moment a une action dans l'API (le `testar` des destinations, le
`sincronizar` des agendas, le `resortear`...), et ce qu'il a fait apparaît dans `recurso=cron`.

**Authentification :** l'identifiant du site (HTTP Basic), un **jeton personnel** (créé dans **Mon compte**, il vaut comme
votre identifiant), la clé d'un **appareil mémorisé** (le cookie de l'application sur le téléphone) ou le jeton du serveur (l'`API_TOKEN`, il vaut comme le master), dans l'en-tête `X-Api-Token` ou dans
`?token=...`. **La collection :** `colecao=<id>` (sans lui, celle du sélecteur du menu, sinon votre première) ; une que vous
ne voyez pas répond 404. **Supprimer** demande `confirmar=1` : sans lui, la réponse (409) dit ce qui partirait avec et rien
n'est effacé.
**Format :** JSON par défaut, ou XML avec `formato=xml`. **Langue :** `lingua=fr` (ou l'en-tête `Accept-Language`) : les
messages, l'aide et la reconstruction sortent dans cette langue.

```sh
# tout ce qui est dans le système, sans les photos
curl -u utilisateur:motdepasse "http://serveur/relojoeiro/api.php?foto=nao"

# ce que montre la page Aujourd'hui
curl -H "X-Api-Token: $TOKEN" "http://serveur/relojoeiro/api.php?recurso=hoje"

# les montres qui s'arrêtent dans les prochaines 24 heures, seulement le nom et quand
curl -u utilisateur:motdepasse -g "http://serveur/relojoeiro/api.php?recurso=autonomia&f[relogios][acaba_em_segundos][ate]=86400&mostrar[relogios]=nome,acaba_em_datacomtz"

# saisir un relevé de charge (et mesurer la consommation) ; estado=uso ou repouso : comment elle était à l'heure de la lecture (facultatif)
curl -u utilisateur:motdepasse -d recurso=lancamento -d acao=lancar -d relogio_id=10 -d tipo=carga -d valor=68 -d estado=repouso http://serveur/relojoeiro/api.php

# mettre au soleil maintenant... et retirer plus tard
curl -u utilisateur:motdepasse -d recurso=lancamento -d acao=iniciar  -d relogio_id=4 -d tipo=sol http://serveur/relojoeiro/api.php
curl -u utilisateur:motdepasse -d recurso=lancamento -d acao=encerrar -d relogio_id=4 -d tipo=sol http://serveur/relojoeiro/api.php

# tester une formule sur deux montres, sans enregistrer
curl -u utilisateur:motdepasse -G "http://serveur/relojoeiro/api.php" -d recurso=calcular --data-urlencode "expressao=energia * 2" -d relogio=10,12
```

**Consultations** (`GET`, avec `recurso=`) :

| Ressource | Renvoie |
|---|---|
| *(aucune)* | tout ce qui est enregistré : l'arbre, les champs, les types de saisie, les formules, les alertes, les montres (avec les valeurs, les formules calculées, les alertes, les saisies, la prévision, la photo et les données des documents), les catégories des documents, les modes, le plan, la configuration, les événements, l'agenda, les critères, le cron, les utilisateurs (avec le hash du mot de passe : le mot de passe n'existe pas dans le système) et les migrations. `foto=nao` laisse les photos de côté. |
| `hoje` | ce que montre la page Aujourd'hui : la montre du jour, les alertes, les prochains jours, les modes, le tableau de la collection et ses totaux (combien de montres, disponibles, en usage et le prix payé) |
| `ficha` | ce que montre le panneau d'une montre (`relogio=<id>` ; sans lui, seulement la fiche d'une nouvelle montre) : maintenant, charge, note, prévision, consommation de la batterie, combien de documents dans chaque catégorie, marquages récents, fiche |
| `proximos` | les Prochains jours de la page Aujourd'hui, une page (`pagina=`, `por_pagina=` ; sans lui, le « Afficher jusqu'à » de la Configuration), avec les jours libres au milieu |
| `rodizio_manual` | la Rotation manuelle : les jours d'une période (`de=`, `ate=`) 7 par 7 (`pagina=`), chacun avec ce que le plan a maintenant et le choix de départ du sélecteur (la montre choisie à la main, `livre` ou `auto` : Décider pour moi), les montres disponibles et le critère du Décider pour moi |
| `plano` | le plan enregistré, jour par jour, avec la raison de chaque choix, le résumé de la période tel que le montre la page Plan (combien de jours a chaque montre, le pourcentage, le prochain jour, combien à la main, qui est resté sans jour) et le `dia_a_dia` une page à la fois (`pagina=`, `por_pagina=`, `relogio=`). `de=` et `ate=` (AAAA-MM-JJ ; sans eux, tout le plan) ou `dias=N` (les N prochains jours ; `dias=todos`, d'aujourd'hui à la fin) |
| `avisos` | les alertes de toutes les montres, de la plus urgente à la plus lointaine |
| `previsao` | la prévision de la batterie des montres avec relevé de charge (`relogio=` un id ou plusieurs séparés par des virgules ; sans lui, toutes) |
| `autonomia` | combien de temps tient chaque montre, en secondes, épuré pour les systèmes extérieurs (`relogio=` un id ou plusieurs ; sans lui, toutes) |
| `historico` | la chronologie d'une montre, avec le temps dans chaque état. `relogio=` (un id ou plusieurs ; `relogio_id` vaut aussi ; sans lui, toutes), `de=` et `ate=` (date, ou date et heure : la période qui croise l'intervalle entre), `estado=` (`rodizio`, `pulso`, `repouso`, `marca` ou un type de session comme `winder` et `sol` ; un ou plusieurs ; `linha_estado` vaut aussi), `ordem=` (`desc`, par défaut, ou `asc`), `limite=` (par défaut 100, maximum 1000) et `pagina=` |
| `criterios` | les ensembles de critères et la note de chaque montre avec le calcul |
| `eventos`, `destinos`, `agendas`, `para_onde` | les événements personnalisés ; les destinations des messages, avec ce que chacune reçoit et l'aperçu du jour (dans le webhook, l'aperçu de la requête), les serveurs d'e-mail du propriétaire et qui voit la collection ; les agendas, avec ce qui doit être dans chacune ; Ce qui va où (les types de message par destination et agenda, et la photo de chaque destination) |
| `ics` | le calendrier d'une agenda de type lien ICS (sans identifiant, par la clé du lien) |
| `config`, `cron` | la configuration de la collection (avec le résumé des destinations et des agendas et l'état du cron : jamais exécuté, arrêté ou en marche) ; les exécutions du cron, avec le résumé de la période. Dans `cron` : `de=` et `ate=` (date, ou date et heure), `situacao=` (`atividade`, par défaut ; `erro`, `nada` ou `todas`), `busca=` (texte dans le journal), `limite=` (100 par défaut, 1000 au maximum) et `pagina=` ; chacun vaut aussi avec `cron_` devant (`cron_de`...) |
| `opcoes` | les options de la collection d'un sujet (`grupo=` : `rotina`, `limites`, `telas`, `rodizio` ou `avisos` ; un ou plusieurs, séparés par des virgules) aux trois niveaux : la collection, la valeur par défaut du propriétaire et celle du système (chaque niveau avec `pode_mudar`), et pour chaque option le choix, ce qui s'applique et d'où cela vient. C'est ce que lisent les pages Réglages de la rotation et Alertes |
| `sistema` | master uniquement : ce qui appartient à tout le système (l'adresse, les passages du cron, les paramètres de fonctionnement, la force du mot de passe, l'état du cron, la source des tirages et le serveur d'e-mail du `config.php`). C'est ce que lit la page Système |
| `arvore`, `cadastros` | les groupes ; tout ce que montre la page Définitions |
| `unidades` | les unités de l'arbre (l'onglet **Unités** des Définitions), dans l'ordre des grandeurs, chacune avec la conversion en texte et combien de champs, de types et de formules l'utilisent |
| `marcas` | les marques de l’arbre (l’onglet **Marques** des Définitions), chacune avec le pays, le site, l’observation et ses montres |
| `saidas` | les sorties de la collection (les prêtées et celles qui sont sorties) : pour chacune, la montre, le statut, les dates, le montant reçu, à qui, l’achat, les services, le résultat et le temps dans la collection ; et les sommes de celles en cours par statut. `relogio=` (l’historique d’une montre), `situacao=`, `abertas=1` (seulement celles en cours) |
| `sugestao` | la Suggestion pour maintenant (la carte de la page Aujourd'hui) : une montre à porter maintenant, hors du planning, selon la méthode de choix (`forma`) et les types (`tipos`) demandés, avec le motif ; `pular` ne répète pas celles déjà suggérées. Sont écartées celle qui est au poignet et celles dont la charge est à la limite ou en dessous (`fora[]` dit pourquoi). N'enregistre rien. |
| `simulador` | le simulateur de rotation : sans `cenarios`, ce qu'on peut choisir (les modes et ce que chacun laisse changer, les façons, les montres actives, la période par défaut) ; avec `cenarios` (le mode et, si vous voulez, `forma`, `ciclo`, `semanas`, `escala_dias`, `max_sem_uso` et `relogios`), `de`, `ate`, `semente` et `variar`, la simulation de chacun, sans rien enregistrer, et la comparaison |
| `vistorias` | l'inspection périodique : les montres actives dont l'alerte **Inspection** expire jusqu'à `ate` (AAAA-MM-JJ ; par défaut : dans 7 jours ; celles en retard toujours) ou toutes (`todos=1`), chacune avec l'échéance, l'état (`atrasado`, `hoje`, `proxima`) et la dernière inspection, et le résumé ; désactivée, `ativa` faux et le motif |
| `calcular` | le résultat d'une formule (`expressao=`) sur les montres (`relogio=` un id ou plusieurs ; sans lui, toutes), sans enregistrer, avec les parties du calcul ; formule mal écrite : 400 avec les erreurs |
| `foto` | la photo d'une montre (`relogio=<id>`) : l'image, pas du JSON |
| `documentos` | les documents d'une montre (`relogio=<id>` ; sans lui, de toutes), avec les catégories, le résumé de la NF-e de chaque XML, le dossier et la limite |
| `servicos` | les services et diagnostics (`relogio=<id>`, avec le résumé : la résistance déclarée, l'étanchéité prouvée, combien et le coût total ; sans lui, ceux de toutes), avec les pièces, le coût, l'étanchéité et la marche avant et après |
| `manutencao` | l'entretien : les ouverts, les entretiens (`relogio`, `oficina`, `de`, `ate`), les ateliers avec les contacts, le résumé et les listes de l'entretien |
| `oficinas` | les ateliers, avec les contacts, et les types d'atelier et de contact |
| `listas` | les listes qui sont des définitions (`pagina=cadastros` ou `manutencao`), avec ce que fait chaque élément et combien de fois il est utilisé |
| `reserva` | la réserve mesurée (`relogio=<id>` : les tests de la réserve de la mécanique, les observations de l'énergie, la mesure, qui est la médiane des tests, et le tableau déclaré, mesuré et estimé avec la confiance ; sans lui, les tests et les observations de toutes) |
| `timegrapher` | les mesures du timegrapher (`relogio=<id>` : la dernière séance, avec la moyenne de chaque grandeur et l'écart entre les positions, les mesures et ce que l'importation du CSV comprend ; sans lui, celles de toutes) |
| `winders` | les remontoirs de la collection (la page **Remontoirs**) : chacun avec les données, l'observation, combien de documents et les positions, et chaque position avec le programme (les tours par jour, au total et dans chaque sens), si elle est allumée, la montre qui y est maintenant (la charge, ce que donne chaque heure, quand elle est pleine, la photo), la place fixe (à qui elle est et si elle est dehors) et les avertissements de limite du coussin ; les champs du remontoir et de la position, les montres qui peuvent aller sur un remontoir (avec la position où elles sont et si elles sont sur le remontoir sans position) et les programmes à choisir |
| `programas` | les programmes des remontoirs (la page **Programmes**) : chacun avec le type de saisie, la vitesse du berceau (ou les tours par jour du manuel), s'il fonctionne toute la journée ou par blocs, la séquence, le calcul entier (chaque étape, le cycle, les fois par jour, le temps de rotation, les tours par jour dans chaque sens) et les positions qui l'utilisent ; les mouvements (la page **Mouvements**) avec les programmes qui utilisent chacun. `previa=1` avec les champs du programme : seulement le calcul, sans enregistrer |
| `relatorios` | les rapports, par une seule porte : sans `tipo`, le catalogue (chaque rapport avec le groupe, le nom, la description et les paramètres, et les montres) ; avec `tipo` (`colecao`, `passaporte`, `custos`, `desejos`, `saidas`, `acessorios`, `documentos`, `historico`, `estatisticas`, `plano`, `avisos`, `criterios`, `servicos`, `precisao`, `timegrapher`, `reserva`, `calibres`, `totais`, `cron` ; les enregistrés, `r<id>` ; `avulso` : la définition dans la requête, sans enregistrer) et ses paramètres (`relogio`, `de`, `ate`, `posse`, `situacao`), le rapport prêt (titre, sous-titre, résumé, sections en tableau ou en paires, pied, déjà en texte) ; `csv=1` : le tableur. Le catalogue apporte aussi les enregistrés (`cadastro`) |
| `sql` | seulement le master : la base, ce que le SQL par l'API accepte maintenant, les tables et le journal des dernières exécutions (`limite`) ; `tabela=` : ses colonnes |
| `documento` | le fichier d'un document (`id=<id>`) : pour afficher (image, vidéo, audio, PDF, texte) ou pour télécharger (le reste, ou avec `baixar=1`) ; `mini=1` est la vignette de la photo. Il sert des morceaux (Range), pour que la vidéo avance |
| `usuarios`, `migracoes` | le master : le panneau des comptes, chacun avec ce qu'il a et le hash du mot de passe (pour migrer avec le même mot de passe : voir [Les utilisateurs et les mots de passe](#os-usuários-e-as-senhas)) ; les autres, seulement leur propre compte ; les migrations qui restent à appliquer |
| `conta`, `colecoes`, `aprovacoes` | Mon compte (les collections, les arbres, les demandes, les jetons, les appareils mémorisés, les appareils du Web Push, les serveurs d'e-mail ; `parte=menu` : seulement ce qu'utilise le menu) ; les collections et les arbres ; la page Approbations |
| `manifest`, `sw` | l'application sur le téléphone, sans login : le manifeste (JSON ; avec le cookie de l'appareil mémorisé, le `start_url` entre déjà) et le *service worker* (JavaScript). Voir [L'application sur le téléphone](#o-aplicativo-no-celular) |
| `cadastro` | l'inscription ouverte, sans identifiant : si elle est ouverte et l'invitation (`convite=<token>`) ; aucune liste de comptes ni de collections (la demande d'accès se fait par le code donné par le propriétaire) |
| `instalacao` | la situation de l'installation : la base, si elle est vide, installée et à jour, combien d'utilisateurs et la prochaine étape. Répond aussi avec la base vide, avec le jeton |
| `backup` | la sauvegarde de la base : si elle est activée, si le dossier convient, combien sont gardées, la dernière et les copies du dossier ; `arquivo=` en télécharge une |
| `importacao` | ce qu'utilise l'importation de l'ancien système : le serveur de l'ancienne base (sans le mot de passe), si PHP a MySQL et si cette base a déjà des montres |
| `entrar` | la connexion des pages : sans connexion, 401 (le navigateur demande l'utilisateur et le mot de passe) ; avec connexion, retourne à la page de `volta=` (302) ou dit qui s'est connecté |
| `ajuda` | toute la documentation : chaque consultation, chaque écriture, chaque champ de chaque réponse et les fonctions du moteur |
| `manual` (ou `ajuda&parte=manual`) | le texte de la page **Aide** (les sections de ce README pour les utilisateurs : de l'idée centrale aux questions fréquentes), en markdown, entier et section par section, avec le titre, le niveau et l'ancre de chacune, et déjà en HTML avec le sommaire (la page Aide se construit à partir de lui) |
| `reconstrucao` (ou `ajuda&parte=reconstrucao`) | le guide pour **réécrire tout le système à partir de zéro** (voir [Réécrire le système à partir de zéro](#reescrever-o-sistema-do-zero)) |
| `codigo` (ou `ajuda&parte=codigo`) | **le code du système tel qu'il est maintenant**, lu sur le disque au moment même : chaque fichier avec la couche, ce que c'est, le langage, la taille, les lignes, le SHA-256 et la date, et ce qui est laissé de côté exprès (`nao_mostrados`). `arquivo=<nom>` apporte le contenu (l'image en base64 ; pour une page, aussi le HTML que reçoit le navigateur) ; `cru=1` apporte le fichier brut, sans JSON, pour le lire dans le navigateur ; `conteudo=1` les apporte tous (voir [Réécrire le système à partir de zéro](#reescrever-o-sistema-do-zero)) |

**Écritures** (`POST`, avec `recurso=` et `acao=`), toutes avec les mêmes validations et messages que l'écran :

| Ressource | Actions |
|---|---|
| `relogio` | `salvar` (créer ou modifier), `excluir` (avec les documents), `foto`, `remover_foto` ; la marque, par `marca_id` ou par le nom dans `marca` ; le statut, par `posse`, avec la sortie (`saida_data`, `saida_valor`, `saida_destino`, `saida_observacao`) et le retour (`volta_data`) |
| `documentos` | `enviar` (un ou plusieurs fichiers, avec la catégorie, le titre, la date, la description et, pour une photo, la vignette), `alterar`, `excluir` |
| `servicos` | `salvar` (la date, le type, l'entretien ou l'atelier, la main-d'œuvre, les pièces, l'étanchéité, la marche avant et après, la garantie et les documents ; le type qui marque une saisie devient aussi la saisie), `excluir` |
| `manutencao` | `salvar` (enregistrer envoie la montre à l'atelier), `situacao` (celui qui clôt devient un service ; avec `vistoria=1`, le service compte aussi comme inspection), `excluir` |
| `oficinas` | `salvar` (avec les contacts), `excluir` (seulement celui sans entretiens) |
| `listas` | `salvar` (un élément : l'identifiant, le nom, l'ordre, ce qu'il fait, le texte, la couleur), `excluir` (seulement hors utilisation) |
| `reserva` | `iniciar` (quand elle était pleine et comment), `parou`, `observar` (arrêtée, charge faible, note ; aussi sur la solaire), `salvar`, `usar` (la médiane va dans la fiche de la montre), `excluir` |
| `timegrapher` | `salvar` (une mesure : la position, la marche, l'amplitude, l'erreur de battement, les alternances par heure, l'angle), `importar` (le CSV de l'appareil ; `conferir=1` : sans enregistrer), `excluir` |
| `winders`, `winder_posicoes` | `salvar` (le remontoir : le nom, les champs, comme le lien du manuel et les limites du coussin, l'observation et, à la création, combien de positions ; la position : le nom, l'ordre, allumée, le `programa_id` et `relogio_id`, la montre qui y reste et prend la place : met, échange ou, avec 0, retire), `limite_ok` (le remontoir : l'avertissement de limite d'une montre ne revient pas), `liberar` (la position : elle cesse d'être la place de celle à qui elle était), `excluir` (les sessions restées dedans continuent, sans la position) |
| `movimentos`, `programas` | `salvar` (le mouvement : le nom, le type et les tours ou le temps ; le programme : le nom, le type de saisie, la vitesse ou les tours par jour du manuel, toute la journée ou les blocs et la séquence des codes ; n'enregistre que si le calcul tombe juste), `montar` (le programme : l'assistant, par les tours par jour, la vitesse et le sens), `excluir` (ce qui est utilisé ne part pas) |
| `documento_categorias` | `nova`, `alterar`, `excluir` (seulement sans documents) |
| `secoes` | les sections de la fiche : `salvar` (le nom ; `id=0` crée à la fin), `ordem` (`direcao=sobe` ou `desce`), `excluir` (ses champs restent sans section, à la fin) |
| `unidades` | `salvar` (le symbole, le nom, la base et le facteur, le zéro et l'afficher aussi en ; le nouveau symbole passe à qui l'utilise), `excluir` (seulement sans usage ; emporte celles qui se convertissent en elle) |
| `marcas` | `salvar` (le nom, sans répéter une autre ; le pays, le site et l’observation), `juntar` (`em_id` : les montres passent à l’autre, et celle-ci part), `excluir` (les montres restent sans marque) |
| `saidas` | `salvar` (corrige une sortie : `data`, `fim`, `valor`, `destino`, `observacao` ; celle en cours ne reçoit pas de `fim` ici), `excluir` (seulement une de l’historique). Ouvrir et clore une sortie se fait par l’enregistrement de la montre (`posse`) |
| `relatorios` | `salvar` (le nom, sans en répéter un autre ; la description ; les colonnes, en JSON : le titre, l'expression, le format et le calcul du pied ; le filtre, l'ordre, le décroissant, le regroupement, quelles montres et la limite), `excluir` |
| `sql` | `executar` (seulement le master ; `comando` : une commande SQL dans le dialecte de MySQL, une à la fois ; `limite` : les lignes du SELECT). Voir [Le SQL par l'API](#o-sql-pela-api) |
| `lancamento` | `lancar` (remontage, charge, pile...), `iniciar` et `encerrar` (mettre et retirer du poignet, du soleil, du chargeur ; du remontoir, mettre se fait par la page Remontoirs, `winder_posicoes`, sauf si la montre a sa place libre : alors elle y retourne), `alternar` (ferme la session si elle est ouverte, l'ouvre si elle est fermée : un seul bouton sur le téléphone ; sur le remontoir, n'ouvre que pour le retour à la place), `periodo` (une période déjà passée ; sur le remontoir, avec la position, `posicao_id` ; au poignet de la montre du jour c'est un usage de la rotation, et les périodes du même type qu'elle touche, comme le Mettre resté ouvert, n'en font plus qu'une), `alterar`, `excluir`, `medicao` (une mesure de la consommation entre dans le calcul ou en sort : `id`, `usada` 1 ou 0). Dans toutes, `relogio_id=hoje` est la montre du jour Un `iniciar` qui commence au même instant où un tronçon du même type s’est terminé s’y raccorde (il redevient ouvert), et un `periodo` sans `fim` reste ouvert, du début jusqu’à maintenant. |
| `rodizio` | `usando` (je porte celle-ci aujourd'hui), `trocar_dia` (la montre d'un jour), `periodo` (les montres d'une période, dans l'ordre : `de`, `ate`, `relogio_ids[]`, `dias_cada`), `periodo_sortear` (efface les jours de la période et le mode les refait ; seulement `de` : jusqu'à la fin du plan ; seulement `ate` : de demain jusqu'à lui), `periodo_livre` (efface et laisse les jours libres, sans tirage ; les mêmes dates), `manual` (la Rotation manuelle : `de`, `ate`, `dias[AAAA-MM-JJ]` = l'id de la montre, `auto` ou `livre`), `apagar_tudo` (toute la programmation à partir de demain disparaît ; `hoje=1` : à partir d'aujourd'hui ; le mode reconstruit le plan), `resortear`, `resortear_hoje`, `proxima_semana`, `modo` (changer le mode) |
| `modos` | `salvar`, `ativar`, `excluir` |
| `simulador` | `aplicar` (le scénario tel qu'il a été simulé, `de`, `ate`, `semente` et `impressao` : n'enregistre que si le plan sort comme simulé) |
| `vistorias` | `registrar` (`relogio_ids`, séparés par des virgules, et `quando`, AAAA-MM-JJ ou AAAA-MM-JJ HH:MM, jusqu'à maintenant ; vide : maintenant) : l'inspection de chacune, tout ou rien, une par montre dans la journée ; `registradas` ne compte que les nouvelles (répéter renvoie 0) |
| `arvore` | `novo`, `renomear`, `mover`, `ordem`, `excluir` (groupes) et `relogios` (le groupe de chaque montre) |
| `campos`, `avisos`, `lancamento_tipos` | `novo`, `alterar`, `excluir` (et `ordem` dans les champs ; le champ avec les règles de valeur : `opcoes`, `minimo`, `maximo`, `multiplo`) |
| `formulas` | `nova`, `alterar`, `excluir` |
| `criterios` | `conjunto_criar`, `conjunto_excluir`, `param_novo`, `param_excluir`, `param_pesos`, `sub_novo`, `sub_excluir`, `sub_medida`, `sub_mover`, `sub_pesos`, `faixas`, `ordem`, `restaurar` |
| `config` | `salvar` (`<chave>` : la collection ; le propriétaire aussi `dono[<chave>]` : la valeur par défaut de ses collections ; le master aussi `padroes[<chave>]` : la valeur par défaut du système, et `parametros[<chave>]` : les paramètres de fonctionnement du système ; le tout dans une transaction, et un champ qui ne relève pas de cette requête refuse toute la requête), `evento_salvar`, `evento_excluir` |
| `destinos` | `salvar` (webhook, e-mail, Web Push ou Telegram, avec ce qu'elle reçoit et la `foto` ; le webhook avec `pessoa_id[]`, `tipo_envia[<tipo>]` et `tipo_valor[<tipo>]` ; l'e-mail avec `servidor_id`), `testar` (`qual=` : texte, matin ou soir), `marcar` (`tipo`, `envia` : une case de Ce qui va où), `foto`, `excluir` |
| `agendas` | `salvar` (Google, CalDAV, Outlook ou ICS), `marcar`, `sincronizar`, `teste_criar`, `teste_remover`, `novo_link` (ICS), `outlook_conectar`, `excluir` |
| `usuarios` | `salvar` (avec le `senha`, ou avec le `senha_hash` d'un autre système ; le premier utilisateur, avec le jeton, est le master) et, seulement le master : `alterar`, `oficializar`, `prorrogar`, `voltar_demo`, `bloquear`, `transferir`, `dar_acesso`, `excluir` |
| `conta` | `alterar` (e-mail, langue, `nivel` : le mode de l'interface, mot de passe, `opcoes[<chave>]` : la valeur par défaut des collections dont il est propriétaire ; le tout dans une transaction, et un champ qui ne relève pas de cette requête refuse toute la requête), `token_criar`, `token_revogar`, `aparelho_lembrar` (l'application sur le téléphone : la clé de cet appareil dans un cookie, qui entre sans le mot de passe), `aparelho_esquecer`, `push_inscrever`, `push_cancelar`, `push_testar`, `smtp_salvar` (le serveur d'e-mail par défaut ; `proprio=0` le supprime), `smtp_testar`, `servidor_salvar`, `servidor_excluir` et `servidor_testar` (les serveurs d'e-mail, plusieurs, un par défaut), `excluir` ; seulement le master : `email_testar`, `vapid_gerar` |
| `colecoes` | `criar`, `renomear`, `excluir`, `arvore_copiar`, `arvore_renomear`, `arvore_excluir` |
| `acessos`, `convites`, `pedidos` | `remover`, `sair` ; `convidar`, `aprovar`, `recusar`, `reenviar`, `cancelar`, `aceitar` ; `pedir`, `aprovar`, `recusar`, `cancelar` |
| `cadastro` | sans identifiant : `criar_conta`, `esqueci_senha`, `nova_senha` |
| `migracoes` | `aplicar` |
| `instalacao` | `instalar` (seulement sur une base vide, avec le jeton) |
| `backup` | `fazer` (une sauvegarde maintenant), `restaurar` (`arquivo=` : ramène la base à cette copie, en gardant d'abord une copie de ce qui existe maintenant) |
| `importacao` | `importar` (`banco=` le nom de l'ancienne base ; `substituir=1` quand cette base a déjà des montres ; arrêté en cours de route, rien n'est enregistré) |
| `lote` | sans `acao` : `operacoes` (la liste, en JSON, des écritures `{recurso, acao, ...les champs}`, faites dans l’ordre) et `atomico` (`1`, par défaut : tout ou rien dans une seule transaction, et la première qui échoue annule les précédentes ; `0` : chacune vaut seule). Au plus `LOTE_MAXIMO` opérations (100 par défaut). Les ressources qu’une transaction ne peut pas annuler n’y entrent pas : documents, agendas, destinations, comptes et accès, inscription, importation, copie de sauvegarde, migrations et installation |

**Les réponses d'erreur** disent la raison : `{"erro": "..."}` dans les consultations, et `{"ok": false, "mensagem", "erros": [...]}`
(une erreur par raison) dans une écriture refusée :

| Code | Quand |
|---|---|
| `400` | écriture refusée par les validations (les erreurs disent pourquoi), ou une formule mal écrite dans le `calcular` |
| `302` | `recurso=entrar` avec la bonne connexion et `volta=` : va à la page |
| `401` | sans le jeton ni la connexion du site, ou avec eux erronés ; sans aucun utilisateur (ou avec la base vide), la réponse dit quoi faire (`sem_usuarios` et `como`) |
| `403` | la sauvegarde, les migrations et le SQL, par qui n'est pas le master |
| `404` | ressource inconnue (la réponse apporte la liste des ressources), la collection que vous ne voyez pas, ou la montre, la photo, le document (ou son fichier) ou le `README.md` (dans `manual`) qui n'existe pas, ou un fichier qui ne sort pas par `codigo` (avec `o_que_ver` pour ce qui reste exclu exprès, comme le `config.php`) |
| `409` | une suppression sans `confirmar=1` (avec `impacto` : ce qui partirait avec ; rien n'a été effacé) ; le compte sans aucune collection (`sem_colecao`) ; ou la base a refusé l'écriture : un enregistrement qu'un autre utilise encore, une valeur répétée, ou une valeur hors des règles de validation de la base (le nom de la règle vient avec) |
| `413` | l'envoi a dépassé la limite du PHP du serveur (`post_max_size`) : un fichier trop grand |
| `500` | système arrêté (l'`API_TOKEN` ou le `FUSO` du `config.php` invalide) ou une erreur interne |
| `503` | base pas à jour (seul `recurso=migracoes` répond, et l'écriture `migracoes`/`aplicar` ; et le `manual` et le `codigo`, qui n'utilisent pas la base), base vide (avant l'installation seul `instalacao` répond, et le `manual` et le `codigo`) ou base hors service |

### Le SQL par l'API {#o-sql-pela-api}

Tout ce que font les écrans, l'API le fait ; et ce qu'aucun écran ne fait, le master le fait par le SQL (`recurso=sql`, ou
le cadre **Base de données (SQL)** de la page Système) : une commande à la fois, dans le SQL de MySQL (le système la traduit
pour la base utilisée, comme dans les migrations), sans la portée des collections.

| Commande | Quand elle est permise |
|---|---|
| `SELECT` | toujours (sans `INTO`) ; la base renvoie déjà au plus `limite` lignes (par défaut 200, jusqu'à 5000), et la réponse dit si elle a coupé |
| `INSERT` | toujours, sauf celui qui met à jour (`ON DUPLICATE KEY`, `ON CONFLICT`, `OR REPLACE` : ce serait un `UPDATE` sans l'approbation) et sauf dans les tables `sistema` et `sql_execucao` |
| `ALTER TABLE <tabela> ADD [COLUMN] <coluna> <tipo>` | toujours : un nouveau champ (`NULL`, ou `NOT NULL` avec `DEFAULT` ; sans clé, index ni position) dans une table qui existe et n'est pas du système (comptes, jetons, accès, `sistema`, `colecao`, `no`), un à la fois |
| `UPDATE`, `DELETE` | seulement avec l'approbation activée dans les **Paramètres de fonctionnement** de la page Système (`parametros[sql_alteracoes]=1`) |
| le reste (`DROP`, `TRUNCATE`, `CREATE`, un autre `ALTER`, plus d'une commande, le paramètre `?`, un commentaire dans la commande) | jamais : refusé avant d'aller à la base |

Chaque requête, la refusée, celle en erreur et celle qui a marché, reste dans le journal (la table `sql_execucao`, lue dans
`recurso=sql`) : quand, qui, la commande, les lignes et l'erreur. La commande entre dans le journal avec les textes entre guillemets remplacés par `?` : un
hash de mot de passe ou un jeton saisi dedans n'est pas gardé. L'erreur de la base revient telle quelle, sans nouvelle
tentative. Une colonne créée ainsi reste hors du `schema.sql` : une sauvegarde avec elle ne revient que dans une base qui
l'a aussi.

### Les utilisateurs et les mots de passe {#os-usuários-e-as-senhas}

Le mot de passe n'est gardé nulle part : seul son **hash** l'est, fait par le `password_hash` de PHP (bcrypt). Le hash a 60
caractères, `$2y$12$...` : le `$2y$`, le coût (12 veut dire 2¹² tours), le sel (22 caractères, tiré au sort pour chaque mot
de passe) et le résultat (31). Le hash ne redevient pas un mot de passe : à la connexion, le système calcule le bcrypt du mot
de passe tapé avec le sel et le coût qui sont dans le hash et compare (`password_verify`). Le même mot de passe donne des
hashs différents à chaque fois, et tous correspondent.

**Pour emmener les utilisateurs vers un autre système**, emportez l'identifiant et le `senha_hash` de chacun
(`recurso=usuarios`, par le master) et, là-bas, vérifiez le mot de passe tapé contre le hash avec le bcrypt du langage : chacun se connecte
avec le même mot de passe que toujours. `$2y$` (PHP) et `$2b$` (les autres langages) sont le même calcul ; si la bibliothèque
refuse le `$2y$`, changez le début en `$2b$`. **Pour faire venir des utilisateurs d'un autre système**, envoyez le hash de
là-bas : `recurso=usuarios`, `acao=salvar`, `login` et `senha_hash` (bcrypt `$2y$`, `$2b$` ou `$2a$`, ou argon2).

| Langage | Vérifier le mot de passe | Faire le hash |
|---|---|---|
| PHP | `password_verify($senha, $hash)` | `password_hash($senha, PASSWORD_DEFAULT)` |
| Python (`pip install bcrypt`) | `bcrypt.checkpw(senha.encode(), hash.encode())` | `bcrypt.hashpw(senha.encode(), bcrypt.gensalt()).decode()` |
| Node (`npm install bcryptjs`) | `require("bcryptjs").compareSync(senha, hash)` | `require("bcryptjs").hashSync(senha, 12)` |
| Java (Spring Security) | `new BCryptPasswordEncoder().matches(senha, hash)` | `new BCryptPasswordEncoder().encode(senha)` |
| C# (BCrypt.Net-Next) | `BCrypt.Net.BCrypt.Verify(senha, hash)` | `BCrypt.Net.BCrypt.HashPassword(senha)` |

```sh
# le catalogue : identifiant et hash de chacun
curl -u utilisateur:motdepasse "http://serveur/relojoeiro/api.php?recurso=usuarios"

# faire venir un utilisateur d'un autre système, avec le mot de passe qu'il avait déjà
curl -u utilisateur:motdepasse --data-urlencode recurso=usuarios --data-urlencode acao=salvar --data-urlencode login=maria \
     --data-urlencode 'senha_hash=$2b$12$...' http://serveur/relojoeiro/api.php
```

**Les filtres génériques** marchent sur n'importe quelle liste de n'importe quelle réponse :

| Paramètre | Fait |
|---|---|
| `incluir=relogios,plano` / `excluir=motor` | seulement ces parties, ou toutes sauf celles-ci |
| `f[lista][campo]=v` | égal à `v` (ou à l'une de plusieurs : `v1,v2`) |
| `f[lista][campo][de]=` / `[ate]=` | intervalle de nombres ou de dates |
| `f[lista][campo][contem]=` / `[diferente]=` / `[vazio]=1` | texte, exclusion, vide |
| `busca[lista]=texto` | le texte dans n'importe quel champ |
| `ordem[lista]=-campo` | trie (le `-` inverse) |
| `limite[lista]=20&pagina[lista]=2` | pagination |
| `mostrar[lista]=id,nome` | seulement ces champs |

Les champs imbriqués marchent avec un point, comme `formulas.energia.valor`, `campos.loja.valor` et `compra.valor`. Les
textes sont comparés sans distinguer majuscules et accents.

📖 **La documentation complète** (chaque consultation, chaque écriture avec un exemple et le dictionnaire de tous les champs
des réponses) est dans l'en-tête du [`api.php`](api.php) et dans l'API elle-même : `api.php?recurso=ajuda` (dans la langue de
la requête). Le dictionnaire a une seule source, celui de l'aide ; celui de l'en-tête est généré à partir de lui
(`php testes/dicionario.php --gravar`).

---

## Installation {#instalação}

**Prérequis :** PHP 8.1+ avec `curl` et `openssl` (les webhooks, l'e-mail, le Web Push, les agendas et les secrets chiffrés), un serveur web (nginx ou Apache), le
cron et **une de ces bases de données**, chacune par son extension PHP :

| Base | Extension PHP | Version | Quand la choisir |
|---|---|---|---|
| **SQLite** | `sqlite3` | 3.35+ (testé en 3.53) | la plus simple : un seul fichier, sans serveur de base. Largement suffisant pour une collection personnelle, même sur un Raspberry Pi |
| **MySQL / MariaDB** | `mysqli` | avec utf8mb4 (testé sur MariaDB 11.4) | votre hébergement l'a déjà, ou vous l'utilisez déjà |
| **PostgreSQL** | `pgsql` | 12+, avec ICU, par défaut (testé en 18) | vous avez déjà un Postgres qui tourne |
| **Firebird** | `pdo_firebird` | 3.0+ (testé en 3.0.11, avec PHP 8.4) | vous avez déjà un Firebird qui tourne |

Le système se comporte de la même façon sur les quatre. C'est vérifié par le test de parité ([`testes/`](testes/)), qui
exécute le même scénario sur les quatre bases et compare tout ce que renvoie l'API.

```sh
# 1. le code
git clone https://github.com/Challado/relojoeiro.git /var/www/relojoeiro
cd /var/www/relojoeiro

# 2. la configuration : la base (DB_TIPO), le jeton de l'API, le fuseau, le dossier des documents et, si vous voulez,
#    l'e-mail, le Web Push, Outlook et les règles de l'inscription ouverte (voir le tableau du config.php, plus bas)
cp config.exemplo.php config.php
nano config.php
#    le dossier des documents (DOCUMENTOS_PASTA), hors du dossier publié, accessible en écriture à l'utilisateur de PHP :
#    mkdir -p /var/lib/relogios2/documentos && chown www-data /var/lib/relogios2/documentos

# 3. la base vide (seulement sur MySQL, Postgres et Firebird ; SQLite crée le fichier tout seul)
#    MySQL:    mysql -u root -p -e "CREATE DATABASE relogios2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
#    Postgres: createdb -U postgres relogios2
#    Firebird: echo "CREATE DATABASE 'localhost:/var/lib/firebird/3.0/data/relogios2.fdb' USER 'SYSDBA' PASSWORD '...'
#                    PAGE_SIZE 16384 DEFAULT CHARACTER SET UTF8;" | isql-fb -q

# 4. l'installation : la structure et l'ensemble initial, traduits pour la base du config.php
php instalar.php --lingua=fr
#    l'ensemble initial sort dans cette langue, qui devient celle par défaut de l'installation (sans --lingua : portugais)
#    ou par l'API, avec le jeton du config.php (la langue : lingua=fr, comme dans toute requête) :
#    curl -H "X-Api-Token: $TOKEN" -d recurso=instalacao -d acao=instalar -d lingua=fr http://serveur/relojoeiro/api.php

# 5. le premier utilisateur, le master, avec sa collection : par l'API, avec le jeton (comme tout compte : la force du mot
#    de passe, la confirmation, l'identifiant et l'e-mail uniques)
curl -H "X-Api-Token: $TOKEN" --data-urlencode recurso=usuarios --data-urlencode acao=salvar --data-urlencode login=votre_identifiant \
  --data-urlencode senha=... --data-urlencode senha_confirmacao=... http://serveur/relojoeiro/api.php
#    mot de passe de quelqu'un (ou le vôtre) oublié et le serveur n'envoie pas d'e-mail ? Sur le serveur, sans la force :
#    php senha.php votre_identifiant nouveau_mdp      (sans les deux : le menu des utilisateurs, et le mot de passe demandé masqué)

# 6. le cron, chaque minute (il est muet : il n'écrit rien et n'envoie pas de courriel)
( crontab -l; echo "* * * * * php /var/www/relojoeiro/cron.php" ) | crontab -
```

Le `cron.php` a deux options, pour le lancer à la main : `--forcar` exécute maintenant le passage du matin et celui du soir,
même s'ils ont déjà eu lieu aujourd'hui (il construit le planning, envoie les messages et synchronise l'agenda, s'ils sont
activés), et `-v` affiche à l'écran le journal qu'il enregistre (le même que la page Exécutions du cron). Ex. :
`php cron.php --forcar -v`.

Un passage à la fois : `cron.php` tient un fichier de verrou pendant qu’il tourne (`CRON_TRAVA` dans `config.php` ;
sans elle, un par installation dans le dossier temporaire du système). Si le passage précédent tourne encore, celui de
la minute suivante sort aussitôt, sans toucher la base, et note le saut dans un fichier à côté du verrou
(`<verrou>.pulos`). Le passage qui tenait le verrou enregistre, comme erreur, combien sont sortis ainsi et combien de
temps il a pris.

Le passage qui prend le verrou y écrit son numéro de processus ; après **Passages du cron avant de tuer celui bloqué**
(la page Système ; par défaut 10) passages sautés d’affilée, le suivant vérifie que le processus est celui du cron, tue
celui bloqué et tourne à sa place, avec l’erreur dans le journal.

Sur SQLite, mettez le fichier de la base (`DB_ARQUIVO`) **hors du dossier que publie le serveur web**, dans un dossier où
l'utilisateur de PHP peut écrire (SQLite crée à côté les fichiers `-wal` et `-shm`).

Sur Firebird, la base doit être créée en **UTF8** (le `DEFAULT CHARACTER SET UTF8` ci-dessus). PHP a besoin de l'extension
`pdo_firebird` : sur Debian et Ubuntu, le paquet `php8.4-interbase` (son ancien nom) et le client Firebird (`libfbclient2`),
qui vient avec ; dans le `php.ini`, `extension=pdo_firebird`. Le serveur, le paquet `firebird3.0-server` (ou l'installateur
du site de Firebird). Dans le `config.php`, `DB_NOME` est le chemin du fichier `.fdb` **sur le serveur de la base** (ou un
alias du `databases.conf`), et `DB_USUARIO`/`DB_SENHA` un utilisateur Firebird (le `SYSDBA` ou un utilisateur créé pour le
système).

**7. Le serveur web.** Par le web, seules les pages, le `api.php` et ce qu'elles chargent (`estilo.css`, les `.js`, les images)
peuvent s'ouvrir. Tout le reste est bloqué : le noyau (`lib.php`, `banco.php`, `operacoes.php`), le `config.php`, le cron, les
scripts en ligne de commande, les tests, les fichiers `.sql`, `.json`, `.md` et `.sqlite`, et tout ce qui commence par un
point, y compris le dossier `.git`, qui vient avec le `git clone`. Le projet apporte cela prêt pour les deux serveurs :

- **Apache :** le [`.htaccess`](.htaccess) est déjà dans le dossier et marche tout seul. Le dossier a seulement besoin de
  `AllowOverride All` dans la configuration d'Apache, le réglage par défaut de presque tout hébergement ; sans lui, le
  `.htaccess` est ignoré et rien n'est bloqué. Il fait aussi marcher la connexion du site quand PHP tourne en FastCGI
  (PHP-FPM, la plupart des hébergements), cas où Apache ne transmettrait pas le mot de passe à PHP.
- **nginx :** copiez le bloc du [`nginx-relogios.conf`](nginx-relogios.conf) dans le `server` de votre site (ajustez
  `/relojoeiro/` et l'adresse de PHP-FPM). Il apporte aussi le `client_max_body_size 512m`, pour l'envoi des documents (voir
  [La taille des envois](#o-tamanho-dos-envios-os-documentos)).

Pour vérifier, ouvrez `https://votre-serveur/relojoeiro/config.php` et `https://votre-serveur/relojoeiro/.git/config` : les deux
doivent donner **403**.

**8. Ouvrez-le dans le navigateur** et connectez-vous avec l'utilisateur créé. L'ensemble initial est déjà là : enregistrez
vos montres dans **Aujourd'hui → Nouvelle montre**, choisissez le groupe de chacune et remplissez les champs. Dans **Mon
compte**, indiquez votre e-mail. Les autres personnes entrent par **Créer un compte** (`cadastro.php`), par une invitation de
votre part, ou le master crée le compte dans **Utilisateurs**.

### Le `config.php` {#o-configphp}

| Constante | Pour quoi |
|---|---|
| `DB_TIPO` | la base : `mysql` (par défaut, vaut pour MariaDB), `pgsql`, `sqlite` ou `firebird` |
| `DB_HOST`, `DB_PORTA`, `DB_NOME`, `DB_USUARIO`, `DB_SENHA` | le serveur de la base (MySQL, Postgres et Firebird) ; `DB_PORTA` 0 est le port par défaut. Sur Firebird, `DB_NOME` est le chemin du fichier `.fdb` sur le serveur (ex. : `/var/lib/firebird/3.0/data/relogios2.fdb`) ou un alias du `databases.conf`, et un `DB_HOST` vide ouvre le fichier directement, sans serveur (le Firebird embarqué) |
| `DB_ARQUIVO` | le fichier de la base (SQLite), hors du dossier publié |
| `API_TOKEN` | **obligatoire**, avec 10 caractères ou plus. Sans lui, tout le système s'arrête et dit pourquoi. |
| `FUSO` | le fuseau horaire du système, comme `America/Sao_Paulo`. Vide ou absent : celui de PHP (`date.timezone` dans le php.ini). C'est le fuseau des dates que la base enregistre et de qui n'en a pas choisi un autre ; chaque collection (Configuration) et chaque personne (Mon compte) peut choisir le sien (voir [Le fuseau horaire](#o-fuso-horário)) |
| `SEGREDO_CHAVE` | facultatif : la clé qui chiffre dans la base les mots de passe CalDAV, les clés Google, les jetons Outlook, les en-têtes des webhooks et les mots de passe des serveurs d'e-mail personnels. Sans elle, l'`API_TOKEN` (changer la clé fait perdre les secrets stockés : il suffit de les saisir à nouveau) |
| `MSG_TITULO` | le titre des messages (le `{titulo}` des webhooks, le sujet de l'e-mail, le titre du Web Push). Par défaut : Relógios |
| `MSG_ENDPOINT`, `MSG_DESTINATARIO` | seulement pour la migration v25 : l'ancienne API de messages (Telegram) devient la première destination webhook de la collection |
| `CADASTRO_ABERTO`, `DEMO_DIAS`, `CONVITE_DIAS` | facultatifs : l'inscription ouverte (`false` : fermée, seulement sur invitation ; sans la ligne, ouverte), les jours du compte de démonstration (30 par défaut ; `0` : le compte naît officiel) et les jours qu'attend une invitation ou une demande (7 par défaut) |
| `EMAIL_METODO`, `EMAIL_REMETENTE`, `SMTP_HOST`, `SMTP_PORTA`, `SMTP_SEGURANCA`, `SMTP_USUARIO`, `SMTP_SENHA` | l'e-mail : `smtp` (le serveur indiqué ; la sécurité `tls`, par défaut, `ssl` ou `nenhuma`) ou `mail` (le `mail()` de PHP), et l'expéditeur. Sans aucun, aucun e-mail ne part |
| `IMAP_HOST`, `IMAP_PORTA`, `IMAP_SEGURANCA`, `IMAP_USUARIO`, `IMAP_SENHA`, `IMAP_PASTA_ENVIADOS` | facultatifs : une copie de chaque e-mail envoyé dans le dossier Envoyés du compte |
| `POP_HOST`, `POP_PORTA`, `POP_SEGURANCA`, `POP_USUARIO`, `POP_SENHA` | facultatifs : seulement pour que le test de l'e-mail vérifie la boîte par POP3 |
| `VAPID_PUBLICA`, `VAPID_PRIVADA`, `VAPID_ASSUNTO` | le Web Push : la paire de clés (le master la génère dans **Mon compte**) et le sujet (`mailto:...`) |
| `OUTLOOK_CLIENTE_ID`, `OUTLOOK_CLIENTE_SEGREDO` | l'application enregistrée chez Microsoft, pour les agendas Outlook (voir plus bas) |
| `DOCUMENTOS_PASTA` | le dossier des fichiers des documents (le manuel, la facture, les photos, les vidéos), **hors du dossier publié**, accessible en écriture à l'utilisateur de PHP. Sans lui, la page Documents signale qu'il manque et n'accepte pas d'envois. Ex. : `define("DOCUMENTOS_PASTA", "/var/lib/relogios2/documentos");` |
| `BACKUP_PASTA`, `BACKUP_MANTER`, `BACKUP_DOCUMENTOS` | facultatifs : la sauvegarde de la base (voir [Sauvegarde](#cópia-de-segurança)). Le dossier, **hors du dossier publié** (sans lui, pas de copie automatique) ; combien sont gardées (par défaut 7) ; et si elle emporte le contenu des documents gardé dans la base (par défaut : non). |
| `BACKUP_ATIVO` | facultatif : `false` désactive la sauvegarde : pas de copie automatique, pas de **Faire une copie maintenant** et pas de cadre **Sauvegarde** sur la page Système. Sans elle : activée |
| `DOCUMENTOS_LIMITE` | facultatif : le plus grand document accepté, en octets. Sans elle, 100 Mo (`104857600`) ; `0` ou `-1`, pas de limite du système. `MANUAL_LIMITE`, l'ancien nom, vaut encore quand elle n'existe pas. Les limites de PHP et de nginx s'appliquent toujours (voir [La taille des envois](#o-tamanho-dos-envios-os-documentos)). Ex. : `define("DOCUMENTOS_LIMITE", 524288000);` pour 500 Mo |
| `ANTIGO_HOST`, `ANTIGO_PORTA`, `ANTIGO_USUARIO`, `ANTIGO_SENHA` | facultatifs, seulement pour le `importar.php` avec ce système sur Postgres, SQLite ou Firebird : où se trouve le MySQL de l'ancien système |
| `ALEATORIO_RANDOMORG_URL`, `ALEATORIO_ANU_URL` | facultatifs, seulement pour les tests : les adresses des sources des nombres aléatoires (`https://www.random.org/integers/` et `https://qrng.anu.edu.au/API/jsonI.php`). Changées, les tirages demandent les nombres à un serveur de test |
| `GOOGLE_TOKEN_URL`, `GOOGLE_API_URL`, `OUTLOOK_LOGIN_URL`, `OUTLOOK_GRAPH_URL` | facultatifs, seulement pour les tests : les adresses de Google et de Microsoft qu'utilisent les agendas. Changées, la synchronisation parle à un serveur de test |
| `TEXTOS_ESTRITO` | facultatif, pour qui traduit : `true` fait qu'une traduction manquante s'arrête sur une erreur (voir [Les langues](#os-idiomas)) |
| `CRON_TRAVA` | facultatif : le fichier de verrou du cron, qui garantit un passage à la fois (voir l’installation du cron). Sans elle, un par installation dans le dossier temporaire du système |
| `API_ESPERA` | facultatif : combien de secondes les écrans attendent la réponse de l’API avant d’annuler la requête et de dire que le serveur n’a pas répondu. Sans elle, 120 ; `0`, sans limite. Les écritures longues (importation, copie de sauvegarde, migrations et installation) n’ont pas de limite |
| `LOTE_MAXIMO` | facultatif : combien d’opérations tiennent dans un lot (`recurso=lote`). Sans elle, 100 |

Les paramètres de fonctionnement (`CADASTRO_ABERTO`, `DEMO_DIAS`, `CONVITE_DIAS`, `DOCUMENTOS_LIMITE`, `API_ESPERA`,
`LOTE_MAXIMO`, `BACKUP_ATIVO`, `BACKUP_MANTER` et `BACKUP_DOCUMENTOS`), le master les modifie aussi dans les **Paramètres de fonctionnement**
de la page Système (ou par l'API : `recurso=config`, `parametros[<chave>]`) : la valeur enregistrée là s'applique par-dessus
la ligne du `config.php`, et vide revient à la ligne. Les identifiants, les clés, les dossiers et les adresses des serveurs
restent seulement dans le `config.php`.

Le système lit le `config.php` de son dossier. Une variable d'environnement du serveur, `RELOGIOS_CONFIG`, désigne un autre
fichier à la place : c'est ce qu'utilise le test de parité (`testes/paridade.sh`, avec le
[`testes/config.teste.php`](testes/config.teste.php)), pour tourner sans toucher au vrai `config.php`. Sur une installation
normale, ne la définissez pas. L'autre variable d'environnement que lit le système est `RELOGIOS_SEMENTE`, elle aussi réservée aux tests : avec
elle les tirages se répètent (la même graine donne les mêmes tirages), pour que le test de parité compare les bases. Sur une
installation normale, ne la définissez pas : les tirages cesseraient d'être aléatoires. Et `RELOGIOS_CONSULTAS`, elle aussi
pour les tests : elle indique un fichier dans lequel chaque requête note combien de commandes elle a envoyées à la base et
lesquelles se sont répétées, pour la vérification des requêtes (`testes/consultas.php`). Elle sert aussi à enquêter sur un
écran lent sur un serveur : activez-la, utilisez l'écran, lisez le fichier et désactivez-la (il grossit à chaque requête).

### Destinations et agendas sur le serveur {#destinos-e-agendas-no-servidor}

Chaque collection crée ses destinations et ses agendas dans **Alertes › Où elles vont** (les onglets **Destinations** et **Agendas**). Ce qui demande une
configuration sur le serveur :

- **Telegram :** créez un bot avec @BotFather (il donne le token). Dans **Destinations**, créez une destination **Telegram** :
  elle naît avec la requête au bot montée dans les **Champs**. Ouvrez le champ `token` (**Modifier**) et mettez le token
  (stocké chiffré ; laissé vide, il garde celui qui est enregistré). Le champ `chat_id` vient avec `{telegram}` : chaque
  personne cochée dans **À qui** met son Telegram dans **Mon compte** (le numéro de la conversation avec le bot : envoyez un
  message au bot et ouvrez `https://api.telegram.org/bot<token>/getUpdates`). Pour un groupe ou un canal, remplacez la valeur
  de `chat_id` par son numéro (dans un groupe, il commence par `-100`) ou par le `@` du canal, avec le bot comme
  administrateur. La photo de la montre part quand `imagem_telegram` est activée. Les limites de Telegram (1 024 caractères
  dans la légende, 4 096 dans le texte) sont dans les champs `caption` et `text`, avec **continue dans un autre envoi** ; si
  elles changent un jour, il suffit de changer le champ.
- **N'importe quelle autre passerelle** (n8n, Home Assistant, votre propre adresse) : une destination **Webhook**, avec la
  méthode, l'adresse et les champs qu'elle attend, chacun avec son nom, sa place (le corps, la query de l'adresse, un
  en-tête) et sa valeur avec les repères. Le système considère l'envoi fait si la réponse est 2xx ; en cas d'erreur, il
  montre ce que la passerelle a répondu.
- **Une passerelle qui accepte les pièces jointes** (votre propre intermédiaire Telegram, un n8n) : dans le webhook, méthode
  `POST`, format **multipart**, un champ de type **Fichier** avec le nom que la passerelle attend (par exemple, `anexo`) et
  la **Limite** qu'elle accepte (par exemple, 2048 Ko), son token dans un champ du lieu **en-tête** et de type **Secret** et,
  dans chaque champ, **quand** il part : **toujours** (le destinataire), **seulement avec le fichier** (le type de la pièce
  jointe, la légende avec `{mensagem}`) ou **seulement sans le fichier** (le texte habituel). Avec `imagem_webhook` activée
  et la montre ayant une photo, un envoi part avec la photo et ses champs ; sans photo, ou plus gros que la limite, seul le
  texte part. Pour envoyer à chaque personne sur son Telegram, mettez `{telegram}` dans le destinataire et cochez les
  personnes dans **À qui** ; le type de la pièce jointe vient de `{arquivo_tipo}` (les **Règles du fichier**).
- **E-mail :** le serveur SMTP dans le `config.php` (`SMTP_HOST`, le port, la sécurité, l'utilisateur et le mot de passe ;
  sur Gmail et Outlook, un mot de passe d'application) et l'`EMAIL_REMETENTE` ; ou `EMAIL_METODO = "mail"`, avec un sendmail
  sur le serveur. Avec les `IMAP_*`, chaque e-mail envoyé reçoit une copie dans Envoyés. Le master le teste sur la page **Système**,
  sous **Serveur d'e-mail** : le cadre montre ce que le système a lu du `config.php` (la méthode, l'expéditeur, le SMTP, l'IMAP et le
  POP ; les mots de passe seulement comme *défini* ou non) et signale ce qui est faux ou manque (pas d'`EMAIL_METODO`, un port qui
  ne va pas avec la sécurité, un mot de passe vide, PHP sans `openssl`...). **Tester les connexions** s'authentifie au SMTP, à
  l'IMAP (et vérifie le dossier Envoyés) et au POP sans rien envoyer ; **Envoyer un e-mail de test** envoie pour de vrai à
  l'adresse que vous tapez. Ensuite viennent le résultat de chaque partie et la **conversation avec les serveurs**, ligne par
  ligne (sans le mot de passe), pour trouver où cela s'est arrêté.
- **Vos propres serveurs d'e-mail :** par défaut, les e-mails que chaque personne envoie (les destinations e-mail de ses
  collections, les invitations, les demandes d'accès et les réponses) partent par le serveur du système. Qui préfère ajoute les
  siens, autant qu'il veut, dans **Alertes › Où elles vont › Serveurs d'e-mail** : le nom, **Par défaut**, le serveur, le port,
  la sécurité, l'utilisateur, le mot de passe et l'expéditeur (sur Gmail : `smtp.gmail.com`, 587, TLS, votre e-mail et un mot
  de passe d'application ; sur Outlook : `smtp-mail.outlook.com`, 587, TLS). Celui par défaut porte les invitations, les
  demandes et le Mot de passe oublié ; chaque destination e-mail choisit par lequel elle part. Le mot de passe est chiffré dans
  la base et ne réapparaît pas (vide, il garde l'enregistré) ; **Envoyer un e-mail de test** vérifie chacun. Sans aucun, le
  serveur du système revient. **Mon compte › Envoi de mes e-mails** montre par où vos e-mails partent maintenant et mène à la
  liste. Qui n'est pas le master n'utilise que des serveurs sur internet, rien du réseau du serveur ; la copie dans Envoyés
  (l'`IMAP_*`) ne concerne que le serveur du système.
- **Web Push :** le site doit s'ouvrir en **https**. Le master génère les clés dans **Mon compte › Clés du Web Push** et copie
  les deux lignes dans le `config.php`. Ensuite, chaque personne active les notifications sur son appareil, dans **Mon
  compte** (sur l'iPhone, ajoutez d'abord le site à l'écran d'accueil), et une destination Web Push envoie aux appareils de
  la personne qu'elle désigne.
- **Google Agenda :** dans Google Cloud, créez un **compte de service** et téléchargez la clé JSON ; partagez votre agenda avec
  l'e-mail du compte de service, avec le droit de modifier les événements ; dans **Agendas**, collez le JSON de la clé (il
  reste chiffré dans la base) et l'ID de l'agenda. Seul le master peut, à la place du JSON, donner le chemin d'un fichier sur
  le serveur.
- **CalDAV (Nextcloud, iCloud, Fastmail) :** l'adresse du calendrier, l'utilisateur et le mot de passe. Sur **iCloud**, un
  **mot de passe pour app** (appleid.apple.com › Mots de passe pour app) et l'adresse du calendrier sur `caldav.icloud.com`.
- **Outlook :** enregistrez une application dans le portail de Microsoft (**Entra ID › Inscriptions d'applications**), avec
  la permission `Calendars.ReadWrite` et l'adresse de retour `https://<votre serveur>/relojoeiro/api.php?recurso=outlook_retorno`
  (la page Agendas montre l'adresse exacte) ; mettez l'ID et le secret dans le `config.php` (`OUTLOOK_CLIENTE_ID` et
  `OUTLOOK_CLIENTE_SEGREDO`). Dans **Agendas**, **Se connecter à Outlook** mène à la page de Microsoft et revient connecté.
  Sans l'application, utilisez un lien ICS : Outlook s'y abonne.
- **Lien ICS :** rien à configurer. L'agenda donne un lien secret auquel s'abonner dans n'importe quelle application (Google :
  **Autres agendas › À partir de l'URL** ; Outlook : **S'abonner à partir du web** ; iPhone : **Calendrier avec abonnement**) ;
  **Changer le lien** désactive le précédent.

Hors des collections du master, les adresses que quelqu'un saisit (webhook, CalDAV) doivent être sur internet : le système
refuse celles du réseau du serveur lui-même (`127.0.0.1`, `192.168.x`...), pour que personne n'utilise le serveur pour
sonder son réseau.

### La taille des envois (les documents) {#o-tamanho-dos-envios-os-documentos}

Chaque document monte en un envoi (plusieurs fichiers choisis ensemble montent un par un), et trois limites du serveur peuvent
refuser un gros fichier avant le système. Le système accepte jusqu'à **100 Mo** par fichier ; le `DOCUMENTOS_LIMITE` du
`config.php` change cela (en octets ; `0` ou `-1` : pas de limite du système). Pour les vidéos de téléphone, pensez à environ
500 Mo :

| Où | La limite | Par défaut | Pour 500 Mo |
|---|---|---|---|
| `php.ini` | `upload_max_filesize` (le fichier) et `post_max_size` (l'envoi entier) | 2M et 8M | `upload_max_filesize = 500M` et `post_max_size = 512M` |
| nginx | `client_max_body_size` | 1m | `512m` (déjà dans le [`nginx-relogios.conf`](nginx-relogios.conf)) |
| `config.php` | `DOCUMENTOS_LIMITE` | 100 Mo | `524288000` |

Le fichier va directement dans le dossier des documents ; la copie dans la base va en morceaux de 4 Mo, lus un à la fois : le
`memory_limit` de PHP et le `max_allowed_packet` de MySQL (16 Mo ou plus) ne limitent pas la taille du fichier. La page
Documents montre la limite qui s'applique vraiment (celle du système, ou moins à cause du `php.ini` ; sans aucune limite, « de
toute taille »). Un fichier au-dessus est refusé avec le message de la taille ; un envoi au-dessus du `post_max_size` revient
avec le code `413` et la limite du serveur. Sur Apache, il n'y a pas de limite à toucher, à part le `php.ini`.

### Les mises à jour de la base {#atualizações-do-banco}

Après la mise à jour du code, s'il y a une nouvelle migration (`migracao_v*.sql`), l'API répond `503` et la page
**Configuration** montre le bouton pour l'appliquer (seul le master l'applique). Le cron s'arrête aussi et enregistre le
motif, au lieu de tourner à moitié. Sur une nouvelle installation, le `schema.sql` apporte déjà la structure de toutes les
migrations, et l'ensemble initial vient du `modelo.json`, à la création du premier utilisateur.

**La migration v25 (plusieurs personnes)** refait toute la base : elle garde d'abord une copie de tout dans
`relojoeiro-antes-da-v25.jsonl.gz` (dans la `BACKUP_PASTA`, ou dans le dossier temporaire), crée la nouvelle structure et
remet chaque enregistrement sous la nouvelle forme, avec les mêmes numéros (les montres, les documents et les saisies gardent
leur id habituel). L'utilisateur le plus ancien devient le master et le propriétaire de la collection et de l'arbre ; les
autres, membres de la collection. Telegram (`MSG_ENDPOINT`) devient la première destination webhook, et Google Agenda, le
premier agenda. Si elle s'arrête en cours, le même bouton la refait à partir de la copie.

**La réparation de la v67 (v69).** Une ancienne version de la v67 pouvait se déclarer appliquée avant de retirer toutes
les anciennes colonnes de l'utilisateur (`rodizio_ativo`, `rodizio_retomado_em` et `recupera_ontem`). La v69 n'apparaît que
dans une base dans cet état (la marque d'application est la structure elle-même : aucune des trois colonnes), y compris après
la v68, et retire ce qui restait sans toucher aux préférences ni aux reprises de la rotation déjà migrées (les choix faits
ensuite restent tels quels) ; elle ne se considère faite qu'avec la structure vérifiée, et l'appliquer à nouveau ne change
rien. Dans une base sans ces colonnes, elle n'apparaît même pas.

**La destination Telegram (v70).** Ajoute le type de destination `telegram` et la table `destino_telegram` (le chat et le
jeton du bot, chiffré). Les destinations existantes, y compris un Telegram fait comme webhook, restent telles quelles. Les
options de la photo dans les messages n'ont pas besoin de table : elles naissent désactivées aux trois niveaux.

**Le webhook avec fichier (v71).** Ajoute au webhook le format `multipart`, le champ du fichier et sa taille maximale, et à
chaque champ du webhook le **quand** (toujours, seulement avec le fichier, seulement sans lui). Les webhooks existants restent
pareils : les champs, toujours, et aucun fichier.

**Alertes › Où elles vont (v72).** Les serveurs d'e-mail deviennent plusieurs par personne (la table `email_servidor`, avec le
nom et le serveur par défaut) : l'ancien serveur personnel (la `usuario_smtp`, un par personne) devient le premier, **Mon
serveur**, celui par défaut, avec le mot de passe tel quel, et l'ancienne table disparaît. La destination e-mail gagne le
serveur par lequel elle part (vide : celui par défaut) ; toute destination gagne son propre choix de photo (vide : suit l'option
du service) ; le webhook gagne les types de fichier (`destino_webhook_tipo`) et le À qui (`destino_pessoa`) ; et la personne,
le Telegram (`usuario.telegram`). Les destinations existantes restent identiques : la photo selon l'option, tous les types de
fichier partant avec la valeur d'usine et le webhook vers le propriétaire.

**Le moteur d'envoi (v73).** Tout ce qu'une destination envoie devient du registre : la table `destino_campo` (le nom, le
lieu, le type, la valeur, quand, la limite et ce qu'il advient de ce qui la dépasse), la `destino_arquivo_regra` (les règles
du fichier), la `contato_tipo` et la `usuario_contato` (les contacts des personnes). La mise à jour convertit chaque
destination existante, sans changer ce qu'elle envoie : les champs, les en-têtes (secrets) et le fichier du webhook ; le À de
l'e-mail, avec l'Objet, le Corps et la Pièce jointe ; le chat et le token du Telegram, qui devient une requête HTTP avec les
champs du bot ; la personne du Web Push, qui devient le À qui ; les types de fichier, qui deviennent des règles (`image/*`,
`video/*`, `audio/*` et `*`) ; et le Telegram de chaque personne, qui devient le contact `telegram`. Les tables d'avant
(`destino_webhook_campo`, `destino_webhook_cabecalho`, `destino_webhook_tipo`, `destino_telegram`, `destino_webpush`) et la
colonne `usuario.telegram` disparaissent. Les paramètres d'avant de l'API restent acceptés. Sur nginx, ajoutez `envio` à la
liste des fichiers bloqués (le [`nginx-relogios.conf`](nginx-relogios.conf) l'a déjà).

Le `schema.sql` et chaque migration sont **un seul fichier pour les quatre bases** : la structure (`CREATE TABLE`,
`ALTER TABLE`) est écrite dans le dialecte de MySQL, et le [`banco.php`](banco.php) la traduit pour Postgres, SQLite et
Firebird (`AUTO_INCREMENT`, `ENUM`, `TINYINT`, `DATETIME`, les `INDEX` dans la table, le `AFTER` et le `MODIFY COLUMN`, qui sur
SQLite refait la table). Les données (`INSERT`, `UPDATE`) vont en SQL commun aux quatre : pas de `GROUP_CONCAT`, `IF()` ni
`FIND_IN_SET`. `INSERT IGNORE`, `REPLACE INTO`, `NOW()`, `LEAST`, `GREATEST`, `LENGTH`, `DATE()`, `<=>`, `LIMIT`/`OFFSET`, le
`SELECT` sans `FROM`, l'`INSERT` de plusieurs lignes et `CONCAT` sont permis (le `CONCAT` sans argument NULL : sur Postgres le
NULL devient du texte vide, sur MySQL le résultat devient NULL). Les migrations v2 à v8 datent d'avant et n'existent que pour
mettre à jour d'anciennes bases MySQL : une base Postgres, SQLite ou Firebird naît déjà dans la version actuelle.

Deux commandes qui n'existent ainsi dans aucune base, le `banco.php` les comprend et les fait à la manière de chacune :

| Commande | Ce qu'elle fait |
|---|---|
| `ALTER TABLE t ALTER FOREIGN KEY (coluna) REFERENCES outra(id) ON DELETE CASCADE` (ou `SET NULL`) | remplace la clé étrangère de la colonne (ou la crée, s'il n'y en avait pas). Sur MySQL, Postgres et Firebird, cherche dans le catalogue le nom de l'ancienne clé, la supprime et crée la nouvelle (sur Firebird, dans une transaction) ; sur SQLite, refait la table. |
| `ALTER TABLE t DROP COLUMN coluna` | supprime la colonne avec sa clé étrangère et ses index (SQLite refait la table ; Firebird supprime aussi d'abord les règles qui utilisent la colonne). |
| `ALTER TABLE t ADD CONSTRAINT nome CHECK (condição)` | la règle de validation, avec un nom ; s'il en existe déjà une avec ce nom, elle est remplacée. Les lignes existantes doivent respecter la nouvelle règle, sinon la base refuse et la règle d'avant reste (sur Postgres et Firebird, dans une transaction ; sur MySQL, la nouvelle entre d'abord sous un nom provisoire ; sur SQLite, la table est refaite dans une transaction). |

Et, pour qu'une migration arrêtée en cours de route puisse tourner à nouveau avec le même bouton : l'`ADD COLUMN` d'une colonne
qui existe déjà et l'`ADD INDEX` avec le nom d'un index qui existe déjà ne font rien.

Une migration peut aussi avoir une **étape en PHP**, pour ce que le SQL commun aux quatre ne fait pas (la v16 découpe le texte
des options d'un champ, une par ligne, en lignes de la table `campo_opcao` ; la v20, sur MySQL/MariaDB, passe en
`utf8mb4_unicode_ci` les tables créées dans une autre collation). Elle tourne juste après le SQL, par le bouton de la
Configuration, et aussi dans le `instalar.php`.

### Les différences entre les bases que vous pouvez remarquer {#diferenças-entre-os-bancos-que-você-pode-notar}

- **L'ordre des textes sur MySQL/MariaDB :** toute table naît en `utf8mb4_unicode_ci`, quel que soit le réglage par défaut de
  la base. MariaDB vient avec `utf8mb4_general_ci`, qui trie autrement que les autres bases (il met `dias_desde_compra` avant
  `dias_de_carga`) ; une ancienne installation créée ainsi est convertie par la migration v20.
- **Majuscules et accents :** comme sur MySQL, « Relógio » et « RELOGIO » sont le même nom, dans la recherche, dans le tri et à
  la connexion. Sur Postgres, cela vient d'une collation ICU (`ci`) que crée le `instalar.php`. Sur SQLite, d'une fonction de
  PHP ; c'est pourquoi, dans un programme extérieur (le `sqlite3` en ligne de commande, DB Browser), trier ou comparer ces
  colonnes donne l'erreur « no such collation sequence: ci ». Lire et exporter marchent normalement. Sur Firebird, de la
  collation `UNICODE_CI_AI`, sur toutes les colonnes de texte.
- **Sur Firebird :**
  - les textes longs (`TEXT` dans le `schema.sql` : les formules, les messages, le journal du cron) vont jusqu'à **8191
    caractères** (sur MySQL, 65535 octets), car ils deviennent `VARCHAR(8191)` (le `BLOB` de texte revient vide comme nul en
    PHP) ; le texte libre, sans
    limite (`LONGTEXT` : l'observation d'un service), devient le `BLOB` de texte ;
  - les noms d'index et de règle de plus de 31 caractères gardent seulement un morceau du md5 du nom entier à la fin, et la
    table `no` est un mot réservé : dans un programme extérieur (`isql-fb`, FlameRobin), écrivez `"NO"`, entre guillemets et
    en majuscules ;
  - la clé unique sur plusieurs colonnes dont l'une peut rester vide devient un index unique sur une expression, car sur
    Firebird deux lignes avec la même valeur et l'autre colonne vide comptent comme répétées (sur MySQL, non) ;
  - l'heure du `NOW()` vient de PHP (Firebird n'a pas de fuseau par connexion), dans le `FUSO` du `config.php`, comme pour
    les autres.
- **L'ordre des colonnes** d'une migration avec `AFTER` ne vaut que sur MySQL : sur les autres, la nouvelle colonne va à la fin
  de la table (seul change l'ordre des clés dans le JSON de l'API).
- **Les ids** peuvent sauter des numéros différents sur chaque base (MySQL réserve des ids par bloc dans certains
  `INSERT ... SELECT`).

### En venant de l'ancien système {#vindo-do-sistema-anterior}

`php importar.php <ancienne_base>` (ou, par l'API, `recurso=importacao`, `acao=importar`, `banco=<ancienne_base>`) apporte
l'arbre, les montres, les photos, les utilisateurs, les champs et tout l'historique (converti en saisies), en une seule
transaction : s'il s'arrête en cours de route, rien n'est enregistré. Avec `--substituir` (dans l'API, `substituir=1`), il
efface d'abord ce qui existe déjà dans cette base. Le [`PORTE.md`](PORTE.md) note, point par point, comment chaque
comportement de l'ancien système a été porté.

---

<!-- parte 4 -->
## Comment c'est à l'intérieur {#como-é-por-dentro}

- **PHP 8.1+ pur, avec SQLite, MySQL/MariaDB, PostgreSQL ou Firebird.** Sans framework, sans Composer et sans dépendances, pour
  tourner sur n'importe quel hébergement avec PHP. Chaque base par son extension PHP (`sqlite3`, `mysqli`, `pgsql`,
  `pdo_firebird`) ; le SQL du système est écrit une seule fois et le [`banco.php`](banco.php) traduit ce qui change d'une base
  à l'autre.
- **Un moteur de formules maison**, avec analyse syntaxique, fonctions d'historique, versions par groupe et dépendances entre
  formules.
- **Simulation :** le planning et les prévisions simulent des saisies futures et recalculent les formules jour par jour, sans
  rien enregistrer.
- **Front-end en HTML et JavaScript purs.** Chaque page PHP livre seulement le squelette ; son `.js` appelle l'API et
  construit l'écran. **Rien ne sort avant la connexion :** la page vérifie l'utilisateur et le mot de passe sur le serveur avant
  la première ligne (`pagina_login()`, dans `lib.php`, appelée par `topo()`) et, sans eux, répond 401 avec la demande de mot de
  passe du navigateur, sans menu ni squelette (si la personne annule, seul « Se connecter » apparaît, avec les liens
  **Réessayer** et **Créer un compte**). La connexion vaut pour la page et pour l'API en même temps (le même realm). Seuls
  **Créer un compte** et, avant qu'il existe un utilisateur, les pages de l'installation passent sans connexion.
  Les scripts portent la date du fichier dans l'URL, pour que le cache du navigateur ne serve pas une ancienne version.
- **Cron muet et traçable :** il tourne chaque minute, n'écrit rien en sortie et note chaque exécution dans la base (sans
  activité, 7 jours ; avec activité ou erreur, 1 an). Une erreur fatale va dans la base ou, si même la base ne répond pas,
  dans un fichier temporaire.
- **Documents à l'épreuve des pertes :** chaque fichier reste dans le dossier et, si on le demande (le système, la montre ou le
  fichier), entier, dans la base ; le cron recrée ce qui disparaît, copie ce qui manque et nettoie ce qui est en trop (voir
  [Les documents de la montre](#os-documentos-do-relógio)).
- **Une base qui se défend :** relationnelle et normalisée, avec des clés étrangères et des règles de validation (`CHECK`,
  `NOT NULL`, `UNIQUE`) sur les quatre bases : une écriture erronée est refusée par la base elle-même (voir
  [Le modèle de la base](#o-modelo-do-banco)).
- **À l'épreuve des erreurs :** sans jeton valide ou avec la base pas à jour, le système s'arrête et explique la raison, au
  lieu de tourner à moitié.
- **Plusieurs personnes, séparées par la base :** chaque requête vaut dans une collection, et la couche de la base réécrit
  chaque requête pour ne voir qu'elle (et son arbre) ; aucun écran ni aucune ressource n'a besoin de penser à filtrer. Une
  collection que vous ne voyez pas répond 404, comme si elle n'existait pas.
- **Six langues :** tout texte passe par `t()`, avec le portugais comme clé et un fichier par langue (voir
  [Les langues](#os-idiomas)).

### Le modèle de la base {#o-modelo-do-banco}

La base est relationnelle et normalisée (depuis la migration v16 ; depuis la v25, en 60 tables) : chaque chose dans une
table, chaque lien entre tables une **clé étrangère**, et aucune liste stockée comme texte dans un champ. Les comptes
(`usuario`), les collections (`colecao`, avec le propriétaire et la racine de l'arbre), les membres (`colecao_usuario`),
l'accès à tout d'un propriétaire (`acesso_dono`), les invitations, les demandes, les jetons, les appareils du Web Push, les
destinations (`destino` et une table par type) et les agendas (`agenda` et une table par type). L'arbre (`no`) a la racine
avec le propriétaire et les groupes qui pointent vers celui du dessus ; ses définitions (champs, types, formules, alertes,
catégories) pointent vers un groupe de l'arbre ; ce qui est à la collection (montres, modes, plan, événements,
configuration, accessoires) pointe vers la collection. Les liens facultatifs sont devenus des tables d'une ligne (la montre
d'un accessoire, la montre fixe d'un bloc, le bloc d'un jour du plan). Effacer directement dans la base ne laisse rien en
suspens :

| Le lien | À la suppression du parent | Où |
|---|---|---|
| obligatoire (la ligne n'existe pas sans celle du dessus) | **disparaît avec** (`ON DELETE CASCADE`) | un compte emporte ses collections et ses arbres ; une collection emporte les montres, les modes, le plan, les destinations et les agendas ; un arbre emporte les collections qui l'utilisent ; un groupe emporte les groupes qu'il contient, les montres, les champs, les types de saisie, les formules et ses alertes ; une montre emporte les saisies, les valeurs, les photos, les documents, le plan et ses critères propres ; une saisie emporte la mesure de la dépense ; et ainsi de suite |
| facultatif (la colonne accepte le vide) | **le lien se défait** (`ON DELETE SET NULL`) | la montre d'un événement personnalisé, le groupe et la montre fixe d'un bloc de mode, le bloc d'un jour du plan, le type de saisie qui résout une alerte, la montre d'un accessoire (l'accessoire devient indépendant) |

Par l'écran (**Groupes**, Supprimer), supprimer un groupe passe toujours d'abord ce qui lui appartenait (les groupes qu'il
contient, les montres, les champs, les types, les formules et les alertes) au groupe du dessus ; la cascade vaut pour qui
supprime directement dans la base.

Les listes sont devenues des tables : les jours d'un bloc de mode (`modo_bloco_dia`) et d'un événement hebdomadaire
(`evento_dia`), les types de fichier qu'accepte une catégorie de documents (`documento_categoria_aceita`), les options d'un
champ liste (`campo_opcao`) et, pour chaque destination et chaque agenda, ce qu'elles reçoivent (`destino_aviso`,
`destino_evento`, `agenda_aviso`, `agenda_evento`). Le mode en usage est la colonne `ativo` du mode, et la mesure de la
dépense arrive à la montre par la saisie qui l'a fermée. La table `config` ne garde que les valeurs isolées de chaque
collection, et la `sistema`, celles de tout le système.

Quatre références passent **par le nom**, exprès : les formules et les critères citent champs et formules par l'identifiant
(c'est le texte que vous écrivez, comme `HORAS("pulso"; 30)`) ; le `destino_aviso` et l'`agenda_aviso` citent l'alerte par
l'identifiant, car une alerte peut avoir plusieurs versions (une par groupe) et le choix vaut pour toutes (quand la dernière
version d'une alerte est effacée, le système efface ses lignes avec elle) ; et le champ, le type de saisie et la formule
citent l'unité par son symbole, sa clé dans l'arbre (le système vérifie qu'elle existe et emporte le nouveau symbole quand
il change).

**La base valide ce qu'elle garde** (depuis la migration v17), avec les outils du SQL standard, et pas seulement le système :
une écriture erronée est refusée d'où qu'elle vienne (l'écran, l'API, quelqu'un qui touche directement la base). L'API répond
`409`, avec le nom de la règle enfreinte dans le détail.

| Outil | Ce qu'il garantit |
|---|---|
| `NOT NULL` | ce qui est obligatoire est rempli (l'origine de chaque saisie et de chaque jour du plan, par exemple) |
| `CHECK` | chaque valeur dans ce qui est valable. Il y a 54 règles, chacune avec un nom (`ck_<table>_<quoi>`) |
| listes fermées (`ENUM`, qui sur les autres bases devient `CHECK ... IN`) | les valeurs qu'accepte une colonne : le format du type de saisie, la répétition de l'événement, l'origine de la saisie (`manual`, `rodizio`, `importado`) et du jour du plan (`sorteio`, `manual`)... |
| `UNIQUE` | ce qui ne peut pas se répéter : l'identifiant d'un champ, d'un type, d'une catégorie ; le fichier d'un document ; **au plus un mode en usage** |
| `FOREIGN KEY` | les liens (ci-dessus) |

Les règles `CHECK`, par sujet :

| Sujet | La base refuse |
|---|---|
| Textes | nom, identifiant, titre, texte d'alerte, formule et clé de la configuration vides ou seulement des espaces |
| Marques oui/non | toute valeur autre que 0 et 1 (disponible, active, exclusive, mesure la consommation, utilisée, envoie, copie dans la base, seulement pour les désirées...) |
| Montres | une situation dans la collection vide (l'identifiant d'un élément de la liste ; la disponible hors de la collection, c'est l'enregistrement qui la refuse) |
| Types de saisie | session exclusive hors du format session ; « mesure la consommation » hors du format avec valeur ; « se ferme à » hors du format session |
| Saisies et mesures | fin avant le début ; consommation mesurée (taux) hors de 0 à 100 % ; heures négatives |
| Alertes | anticipation hors de 0 à 3650 jours ; heures simulées dans le planning hors de 0 à 48 |
| Critères | poids hors de 0 à 100 % ; note hors de 0 à 100 ; un ensemble de critères d'un groupe **et** d'une montre en même temps ; une tranche qui n'est ni numérique (avec « de ») ni de catégorie ; « de » négatif ; « à » qui ne dépasse pas le « de » |
| Modes de rotation | planning intelligent hors de 7 à 730 jours ; jour de la semaine hors de 1 à 7 |
| Événements personnalisés | ce que la répétition n'utilise pas (le jour du mois hors du mensuel, l'intervalle hors de « tous les N jours », la date hors de « une fois » et de « tous les N jours ») et l'absence de ce qu'elle utilise ; jour du mois hors de 1 à 31 ; intervalle hors de 1 à 3650 jours ; jour de la semaine hors de 1 à 7 |
| Accessoires | nom vide ; un type hors de la liste (`pulseira`, `caixa`, `estojo`, `ferramenta`, `carregador`, `peca`, `outro`) |
| Documents | taille zéro ; SHA-256 qui n'a pas 64 caractères ; partie de la copie dans la base en dessous de -1 (la -1 est la vignette) |
| Photo de la montre | un type qui n'est pas une image |
| Exécutions du cron | fin avant le début ; durée négative |

**Au plus un mode en usage :** la marque `ativo` du mode vaut 1 pour celui en usage et vide (`NULL`) pour les autres, et la
colonne a une clé unique. Le SQL standard permet de répéter le vide dans une clé unique, mais pas le 1 : deux modes en usage,
la base refuse.

Deux règles sont restées de côté à cause de MySQL 8, qui n'accepte pas de `CHECK` sur la colonne `id` (auto-incrément) ni sur
une colonne de clé étrangère avec `ON DELETE SET NULL` : « un groupe n'est pas son propre parent » (le système le vérifie, et
vérifie aussi les cycles plus grands, qu'aucun `CHECK` n'atteint) et celles des liens facultatifs.

### Fichiers {#arquivos}

| Fichier | Ce que c'est |
|---|---|
| [`api.php`](api.php) | l'API, la porte de toute lecture et écriture (l'authentification, le format, l'ordre des ressources, les filtres, la réponse), avec la documentation complète dans l'en-tête |
| [`api/`](api/) | les grosses ressources de l'API, un fichier chacune (`hoje.php`, `ficha.php`, `configuracao.php`, `desejos.php`, `saidas.php`, `sugestao.php`, `estatisticas.php`, `hora_certa.php`, `passaporte.php`, `galeria.php`, `relatorios.php`, `unidades.php`, `ajuda.php`...), plus ses fonctions (`funcoes.php`, avec le `api_ler` des rapports) et les écritures (`escrita.php`) : elles tournent dans le `api.php`, et ouvertes directement elles ne font rien (le `.htaccess` et le `nginx-relogios.conf` bloquent le dossier) |
| [`lib.php`](lib.php) | le noyau : identification, arbre, moteur de formules, alertes, critères, rotation, planning, documents |
| [`colecoes.php`](colecoes.php) | les collections dans le noyau : la portée de la requête, le `modelo.json`, les secrets chiffrés, la table `sistema`, la migration v25 et l'impact des suppressions |
| [`alertas.php`](alertas.php) | les destinations (webhook, e-mail, Web Push) et les agendas (Google, CalDAV, Outlook, ICS) |
| [`envio.php`](envio.php) | le moteur d'envoi : les champs enregistrés de chaque destination, les limites, à qui et les transports (requête HTTP, e-mail, Web Push) |
| [`contas.php`](contas.php) | les comptes : l'inscription ouverte, Mon compte, les collections et les arbres, les invitations, les demandes, les jetons et le panneau du master |
| [`banco.php`](banco.php) | la base : la connexion à MySQL, Postgres, SQLite ou Firebird, et la traduction du SQL de l'une à l'autre |
| [`operacoes.php`](operacoes.php) | les règles de chaque écriture : validations et messages |
| [`cron.php`](cron.php) | le plan, la session du jour, les passages du matin et du soir, les événements, l'agenda et l'entretien des documents |
| `index.php`, `plano.php`, `desejos.php`, `estatisticas.php`, `hora.php`, `acessorios.php`, `winders.php`, `programas.php`, `movimentos.php`, `galeria.php`, `passaporte.php`, `ficha.php`, `documentos.php`, `historico.php`, `avisos.php`, `modos.php`, `configuracao.php`, `destinos.php`, `agendas.php`, `servidores_email.php`, `para_onde.php`, `criterios.php`, `grupos.php`, `cadastros.php`, `execucoes.php`, `conta.php`, `aprovacoes.php`, `usuarios.php`, `cadastro.php` | les pages (seulement le squelette ; `cadastro.php` est la page publique) |
| `relojinho.js` | la petite montre de la barre et du favicon : 24 types de montre dessinés en canvas, à l'heure juste, une par heure (dans l'ordre, tirée ou sans répétition) |
| `sw.js`, `offline.html`, `icone-*.png` | l'application sur le téléphone : le *service worker* (servi par `recurso=sw`, avec la version devant : le cache des écrans, la page sans connexion et le Web Push), la page **Pas de connexion** et les icônes (192, 512 et 180 px) |
| `ajuda.php` | la page d'aide : seulement le squelette ; le `ajuda.js` demande le texte à l'API (`recurso=manual` : les sections du README pour les utilisateurs, déjà en HTML, converties dans le `lib.php`) |
| [`pagina.php`](pagina.php) | le haut avec le menu et la fin des pages ; `topo()` vérifie la connexion avant d'envoyer quoi que ce soit (`pagina_login()`) |
| `api.js`, `hoje.js`, `painel.js`, `tabela.js`, `sugestao.js`, `foto.js`, ... | les écrans, construits dans le navigateur à partir de l'API |
| [`estilo.css`](estilo.css) | l'apparence |
| [`textos/`](textos/) | les langues : `funcoes.php` (la fonction `t()`, la liste des langues, la langue de la requête, les dates et les nombres de chaque langue) et un fichier par langue (`en.php`, `zh-CN.php`, `hi.php`, `es.php`, `fr.php` : le texte en portugais => la traduction, par partie) ; ouverts directement, ils ne font rien |
| [`schema.sql`](schema.sql) | la structure de la base (seulement la structure : sans données) |
| [`modelo.json`](modelo.json) | l'ensemble initial d'une nouvelle collection (groupes, champs, types, formules, alertes, critères, catégories, modes, messages), sans codes fixes |
| `migracao_v2.sql` … `migracao_v24.sql` | les migrations, appliquées par la page Configuration |
| [`config.exemplo.php`](config.exemplo.php) | le modèle du `config.php` |
| [`instalar.php`](instalar.php) | installe le `schema.sql` sur la base du `config.php`, n'importe laquelle (la même chose que `recurso=instalacao`) |
| [`senha.php`](senha.php) | change le mot de passe d'un compte en ligne de commande sur le serveur, sans la règle de force du mot de passe : `php senha.php <login> <mot de passe>` ; sans les deux, le menu des utilisateurs et le mot de passe demandé deux fois, masqué (créer un compte se fait par l'API ou par les écrans) |
| [`importar.php`](importar.php) | importe les données de l'ancien système (la même chose que `recurso=importacao`) |
| [`reconstrucao.php`](reconstrucao.php) | le guide pour réécrire le système à partir de zéro (le `recurso=reconstrucao` de l'API) |
| [`.htaccess`](.htaccess) | la protection des fichiers internes sur Apache (et la connexion du site avec PHP en FastCGI) |
| [`nginx-relogios.conf`](nginx-relogios.conf) | le bloc nginx qui protège les fichiers internes |
| [`testes/`](testes/) | le test de parité : le même scénario par l'API sur chaque base, et le comparateur des réponses ; la vérification de la mise en page de tous les écrans, du téléphone à l'ordinateur, et du miroir entre la fiche et le panneau d'Aujourd'hui (le même ordre des sections et des cadres) (`layout.cjs` ; `LINGUA=en` vérifie dans une langue) ; celle du défilement : à chaque taille d'écran, chaque page défile jusqu'à la fin, le menu ouvert jusqu'au dernier élément (sans que la page derrière bouge) et le tiroir Explications jusqu'à la dernière explication (`rolagem.cjs`) ; celle de la mise à jour d'une ancienne base : la base installée par une version antérieure, avec des données, passe à l'actuelle par les migrations (`migracao.sh`) ; la simulation des modes de rotation : chaque mode vécu jour après jour, avec l'horloge avancée artificiellement, vérifié contre les règles de ce README (`simulacao.sh`) ; celle des dictionnaires des langues (`textos.php`) ; l'assemblage du README de chaque langue (`readme.php`) ; et la vérification de l'architecture (`arquitetura.php` : les règles que le code doit suivre) |
| [`docs/telas/`](docs/telas/) | les captures d'écran de ce README |
| `README.md`, `README.en.md`, `README.zh-CN.md`, `README.hi.md`, `README.es.md`, `README.fr.md` | ce README : l'original, en portugais, et les autres langues. Ils ne se modifient pas à la main : le [`testes/readme.php`](testes/readme.php) assemble chacun en joignant le manuel traduit (`textos/manual/<langue>.md`, les sections que montre l'Aide) et le reste traduit (`textos/readme/<langue>.md` : le début, Essayez, l'API, l'Installation, Comment c'est à l'intérieur, Comment contribuer et la Licence) |
| [`PORTE.md`](PORTE.md) | le registre du portage de la version précédente |

---

La régression `php testes/previsao.php` couvre la première décharge, la recharge pendant la rotation, la confiance, la sortie JSON, les migrations v50/v51, les relevés fréquents, les corrections des sources, la validité de la fenêtre et la pondération selon l’âge.

Les régressions `php testes/backup.php` et `php testes/motores.php` utilisent de nouvelles bases SQLite jetables. Elles vérifient qu’une sauvegarde non valide préserve la base, que les anciennes sauvegardes valides sont restaurées et que les poids extrêmes et les prévisions de charge fonctionnent. Elles tournent aussi dans le job architecture du CI ; les régressions du navigateur restent dans le job de mise en page.

## Comment contribuer {#como-contribuir}

Les améliorations sont les bienvenues, et le chemin passe toujours par ce dépôt :

1. Pour un gros changement, **ouvrez d'abord une issue** et dites ce que vous comptez faire : cela évite un travail qui
   n'entrera pas.
2. Faites un fork sur GitHub, créez une branche et faites le changement. Le fork sert seulement à préparer la proposition (voir
   la [licence](#licença)).
3. **Suivez la manière du code :** PHP et JavaScript purs, sans dépendances, commentaires et messages en portugais (les
   traductions vont dans `textos/`). Ce qui est connaissance sur les montres va dans l'ensemble initial (`modelo.json`), pas
   dans le code.
4. Vous avez changé la base ? Créez une `migracao_vN.sql` et enregistrez-la dans `$MIGRACOES` dans le `lib.php` : la structure
   dans le dialecte de MySQL, les données en SQL commun aux quatre bases (voir [Les mises à jour de la base](#atualizações-do-banco)).
   Le `testes/migracao.sh` vérifie le chemin de ceux qui l'utilisent déjà : une base de la version précédente, avec des
   données, passe par les migrations à l'actuelle (GitHub le lance, sur les quatre bases, à chaque push).
5. Vous avez changé l'API ? **Expliquez chaque nouveau champ** dans le dictionnaire de l'aide : le `"campos"` du
   `recurso=ajuda`, dans le `api/ajuda.php` (la section de la ressource, avec le chemin du champ comme clé). C'est la source
   unique : le dictionnaire de l'en-tête du `api.php` est généré à partir de lui, avec `php testes/dicionario.php --gravar`
   (n'écrivez pas dans l'en-tête à la main).
6. **Lancez le test de parité** ([`testes/`](testes/)) sur les quatre bases avant d'envoyer (GitHub le lance aussi, à chaque
   push sur `main` : le test de parité, la mise à jour d'une ancienne base, la documentation, la simulation des modes de rotation, la mise en page, le défilement et les requêtes à la base, dans
   [`.github/workflows/testes.yml`](.github/workflows/testes.yml) ; le résultat apparaît dans l'onglet **Actions** et dans le
   ✓ / ✗ à côté de chaque commit) : `testes/paridade.sh`, avec les bases en marche, doit finir par `Tudo igual.` Il vérifie
   aussi la documentation : l'en-tête est ce que génère l'aide, et chaque champ des réponses est expliqué. Il vérifie l'architecture ([`testes/arquitetura.php`](testes/arquitetura.php), que GitHub
   lance aussi dans une étape rapide, sans base) : les pages ne construisent que le squelette, le réseau des écrans n'est que
   l'API, la base n'est touchée que par le noyau, l'API et le cron, les fichiers internes sont bloqués par le web, chaque action
   et chaque constante du `config.php` sont documentées, et les autres règles listées au début du fichier. Et il échoue si PHP
   donne le moindre avertissement (Warning, Notice, Deprecated) pendant le passage. Vous avez touché aux
   écrans ? Lancez aussi la vérification de la mise en page (`testes/paridade.sh --layout sqlite`) : `0 problemas`, en portugais et dans les autres langues (`LAYOUT_LINGUA=fr testes/paridade.sh --layout sqlite`, et de même avec `en`, `es`, `hi` et `zh-CN` : GitHub en lance un par langue) ; et celle du
   défilement (`testes/paridade.sh --rolagem sqlite`) : `A rolagem confere`. Vous avez
   modifié la rotation ? Lancez la simulation des modes (`testes/simulacao.sh`, avec `faketime` installé) : `Os 19 modos conferem`.
   Vous avez modifié le moteur, une requête ou une écriture de l'API ? Lancez la vérification des requêtes à la base
   (`testes/paridade.sh --consultas sqlite`) : `As consultas cabem no orçamento` (chaque requête a un plafond de commandes, et
   des montres en plus ne doivent pas les multiplier : avec la base sur une autre machine, chaque commande est un aller-retour réseau).
7. **Tout nouveau texte passe par `t()`** (le `api.js` et le `textos/funcoes.php` ont la fonction), avec le portugais comme clé
   et les paramètres entre accolades : `t("Excluir {1}?", {1: nome})`, jamais `"Excluir " + nome + "?"`. Aucun texte écrit en dur dans les écrans ni dans l'API : GitHub le vérifie de deux façons. La règle 11 de `testes/arquitetura.php` refuse le texte entre guillemets qui va à l'écran hors du `t()` (ce qui ne se traduit pas exprès, comme la marque, va dans `fixo("...")`), et `LINGUA=zh-CN testes/paridade.sh --textos sqlite` ouvre tous les écrans avec tout le système en chinois et signale tout mot en lettres latines qui n'est ni une donnée de l'utilisateur ni issu du dictionnaire. Ensuite, traduisez-le
   dans les cinq fichiers de `textos/` et lancez `php testes/textos.php` (le test de parité le lance aussi) : il doit finir sans
   rien de manquant. Vous avez changé le README ? Ses traductions portent la marque de la version qu'elles traduisent (la
   première ligne de `textos/manual/<langue>.md` et de `textos/readme/<langue>.md`), et `php testes/textos.php` signale celle qui
   est restée en arrière : traduisez le passage changé, mettez la nouvelle marque (`php testes/textos.php --manual` et
   `php testes/readme.php --original` donnent l'original avec elle) et lancez `php testes/readme.php`, qui assemble à nouveau les
   `README.<langue>.md`.
8. Ouvrez la pull request en disant ce qui change pour l'utilisateur et comment vous avez testé.

---

## Licence {#licença}

Relojoeiro est **à code source disponible**, pas un logiciel libre : le code est visible, mais il a un propriétaire et des
règles d'utilisation. En résumé (ce qui fait foi est le texte du [`LICENSE`](LICENSE), en portugais) :

| ✅ Vous pouvez | ❌ Vous ne pouvez pas |
|---|---|
| l'installer et l'utiliser pour vous, votre famille ou votre entreprise | créer un nouveau projet basé sur ce code, en tout ou en partie, ni réécrit dans un autre langage |
| modifier le code de votre installation | distribuer le code, original ou modifié, en dehors de ce dépôt |
| proposer des améliorations par pull request ici | proposer le système comme service à d'autres personnes |
| faire un fork sur GitHub pour préparer ces propositions | garder un fork comme projet séparé |

Pour tout autre usage, demandez une autorisation par GitHub ([Challado](https://github.com/Challado)).

> 💡 **Contribuez, ne copiez pas.** Être contributeur de Relojoeiro vaut bien mieux qu'un fork : votre amélioration profite à
> tous, avec votre nom dans l'historique, et vous ne courez aucun risque. Un fork qui devient un projet à part viole la
> licence, et les droits sur ce code sont défendus : demandes de retrait sur les plateformes, action en justice avec
> dommages-intérêts et même action pénale (la loi brésilienne 9.609/98 traite la violation du droit d'auteur sur un logiciel
> comme un délit). Même qui croit avoir raison peut devoir se défendre, et cela coûte du temps et des avocats. **Dans le doute,
> demandez d'abord :** la réponse est gratuite, la dispute après ne l'est pas.

---

<p align="center"><sub>Fait pour ceux qui ont plus de montres que de poignets. ⌚</sub></p>
