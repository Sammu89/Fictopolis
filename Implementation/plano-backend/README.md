# Lista de verificação: simplificar o backend

Este documento é para o agente de código que continua o Fictopolis. Diz o que o autor do plugin decidiu sobre os ecrãs de administração, o que já está feito e o que falta. Percebe-se sozinho: não é preciso ter visto as conversas onde isto foi decidido.

**Estado verificado a 25 de dezembro de 2026, na versão 1.0.58, com o plugin aberto num WordPress 6.8 em português.** Se o código que tens é mais recente, confirma de novo cada ponto antes de mexer.

## Resumo

- **O autor pediu mais mudanças a 25 de dezembro.** Estão no `TODO.md`, que vale quando for diferente deste plano. As categorias passaram a Classificações (1.0.70), a Aparência passou para o Personalizar do WordPress (1.0.69) e as Definições arrumam-se de outra forma.
- **Na 1.0.57 corrigiram-se os seis defeitos** encontrados na 1.0.56 e saiu a página do CSS personalizado (página 10).
- **Entre a 1.0.58 e a 1.0.67 construíram-se o menu novo, o Início e as páginas 1 a 9 e 11.**
- **A página 12 fez-se na 1.0.70.** A seguir vêm as Definições, pelo `TODO.md`.
- **Já está feito:** a exportação e importação em partes (página 5) e a limpeza das shortcodes.
- **As 12 páginas estão decididas.** O autor aprovou a 25 de dezembro a proposta da página 12 e o lugar das opções criadas depois da revisão.
- **As maquetes que faltavam estão aprovadas** (26 de dezembro de 2026): Denúncias (era Moderação), Ajuda (era Documentação), O meu painel, O meu perfil, os widgets novos e a geral. Estão feitas as Denúncias (1.0.78), a Ajuda e o Início (1.0.80), O meu painel (1.0.81), O meu perfil (1.0.82) e os widgets (1.0.83).
- **Uma história bloqueada já se corrige** (1.0.84): o autor pede nova revisão e o moderador vê o que mudou.
- **17 correções do autor às Definições e à Aparência** (1.0.85): estão no ponto 15 do `TODO.md`.
- **Os comentários retidos aprovam-se nas Denúncias** (1.0.86), num separador próprio.
- **A lista de histórias não se refaz.** O autor só quis mudar o nome, e isso está feito: a página chama-se Histórias. Continua a ser a tabela do WordPress.

### Como usar

1. Percorre as listas por ordem. `[x]` está feito nesta versão, `[ ]` falta.
2. Para cada ponto por fazer, confirma no código e no browser se ainda falta.
3. Não construas o que está em «Por decidir» sem perguntar ao autor.
4. No fim, diz ao autor o que está fechado, o que falta e o que precisa da resposta dele. Atualiza as caixas aqui e o `RETOMAR.md`.

## Objetivo e regras

O autor quer que uma pessoa sem conhecimentos de web consiga usar o backend.

- Nomes comuns em vez de palavras técnicas. Nada de taxonomia, termo, slug, cache, cron ou CSS à vista.
- Cada opção tem uma frase que diz o que faz e, quando ajuda, um exemplo.
- Os ecrãs que só mostravam o estado interno do plugin saem ou vão para o Log.
- O plugin nunca foi instalado num site real. Não é preciso migrar opções nem modelos antigos, e o que não faz nada apaga-se.
- Os textos novos traduzem-se nas nove línguas (`docs/translations.md`). O português é o de Portugal.
- Tem de funcionar no telemóvel. Hoje há botões cortados (ver «Defeitos»).

## Menu novo

| Menu | Separadores | Vem de |
|---|---|---|
| Início | | Novo. Números do site, avisos, fechar o site para obras |
| Histórias | | Lista de histórias. Só muda o nome: a tabela do WordPress fica como está |
| Categorias | | Taxonomias |
| Membros | | Utilizadores |
| Denúncias | Denúncias, Mensagens dos autores, Registo, Bloqueios | Moderação |
| Aparência | Cores e letra, Disposição, Página inicial, O que se vê | Aspeto |
| Definições | Leitores, Autores, Emails, Proteção, Exportar e importar, Avançado, Log | Definições |
| Ajuda | | Documentação |

O menu está feito desde a 1.0.58. «O meu painel» e «O meu perfil» são ligações no Início desde a 1.0.80.

Os nomes Início, Histórias, Denúncias e Ajuda vêm da proposta geral. O autor não os aprovou um a um.

![Página Início](inicio.png)

![Definições, separador Leitores](definicoes-leitores.png)

Estas duas maquetes são as primeiras que se fizeram. Valem pelo estilo, não pelos nomes: «Cópias e mudança de site» passou a «Exportar e importar», e falta-lhes o separador Log.

## Páginas decididas

### 1. Definições > Geral

Feita na 1.0.58. A página desapareceu e as opções dividem-se assim. O `TODO.md` trouxe-a de volta: desde a 1.0.71, as contas, a utilização individual, a partilha, as imagens, as histórias paradas, os destaques, o menu e a volta ao assistente estão em Definições > Geral.

- [x] **Início:** números do site, fechar o site para obras (modo de manutenção).
- [x] **Definições > Leitores:** comentários, comentários de visitantes, gostos, «não gosto», coleções e máximo de coleções, partilha, modo de leitura, RSS, pesquisar dentro dos capítulos, denúncias, denúncias de visitantes.
- [x] **Definições > Autores:** escrever a dois (coautores), séries e máximo de séries, licença, etiquetas, enviar imagens e tamanho máximo, histórias paradas.
- [x] **Definições > Proteção:** votos de visitantes sem conta, proteção contra robôs (reCAPTCHA), pedir também a quem tem conta.
- [x] **Aparência > Página inicial:** quem escolhe os destaques, quantos destaques.
- [x] **Definições > Avançado:** hora da limpeza diária, fazer a limpeza agora, ajudar a melhorar o plugin (estatísticas de utilização), voltar ao assistente inicial, apagar tudo. «Reparar o site» (1.0.60) substitui «Fazer a limpeza diária agora».
- [x] **Saem do ecrã:** «Gerir taxonomias» e «Atualizar já o estatuto dos autores».

### 2. Definições > Nomes dos URL

Feita na 1.0.59. O assistente inicial usa os mesmos campos.

- [x] **Aparência > Página inicial:** «O que abre primeiro».
- [x] **Definições > Avançado > Endereços das páginas:** tudo o resto. O «slug base» explica-se como juntar as páginas numa pasta. Exemplo: osite.com/**historias**/o-meu-conto.
- [x] **Sai do ecrã:** a lista de redirecionamentos ativos. O redirecionamento continua a funcionar.

### 3. Definições > Estatísticas e estado

Feita na 1.0.60. As verificações e a reparação estão em `includes/admin/class-fictop-health.php`. Saiu a verificação do modelo de cada página, porque o plugin abre as suas páginas com o modelo certo mesmo quando ela falhava.

- [x] A página desaparece.
- [x] **Início:** avisa só quando há um problema, com um botão «Corrigir» quando o plugin o consegue resolver. Sem problemas, uma linha: «Está tudo a funcionar».
- [x] **Reparar o site:** está em Definições > Avançado e inclui limpar a cache do tema.
- [x] **Log:** informação de depuração, intenção guardada, resultado esperado, definições atuais do WordPress.

### 4. Definições > Cache

Feita na 1.0.61.

- [x] A página desaparece.
- [x] **Reparar o site:** inclui limpar todas as caches. É um só botão, que também corrige as páginas do sistema, acerta a página inicial e corre as tarefas diárias.
- [x] **Log:** os números da cache.

### 5. Definições > Importar / Exportar

- [x] Dividir a exportação em ficheiros do tamanho escolhido (1.0.48).
- [x] Importar ficheiros maiores do que o limite do servidor, e em partes (1.0.48 e 1.0.49).
- [x] O separador chama-se **Exportar e importar** (1.0.58). O nome foi escolhido pelo autor.
- [x] Dois grupos: **As histórias** (guardar uma cópia, trazer de uma cópia, ver primeiro o que vai entrar) e **As definições** (guardar, usar as de uma cópia).
- [x] Aviso no topo: não é uma cópia de segurança completa (1.0.62).

### 6. Definições > Registos

Feita na 1.0.63. Um email conta como falhado nos últimos 7 dias, se nenhuma tentativa seguinte chegou à mesma pessoa.

- [x] Um separador **Log**, o último das Definições, junta os eventos de segurança e os dados técnicos das páginas 3 e 4, com um botão para descarregar. O nome «Log» foi pedido pelo autor.
- [x] **Definições > Emails:** só os emails que falharam, em palavras normais. O Início avisa quando há falhas.
- [x] **Sai do ecrã:** «Limpar registos».

### 7. Aspeto > Geral

A divisão em quatro separadores está feita na 1.0.64 (`includes/admin/class-fictop-appearance-admin.php`). «O meu modelo» e as peças estão feitos na 1.0.65 (`includes/class-fictop-own-layouts.php` e `class-fictop-pieces.php`).

- [x] **Aparência > Cores e letra:** cor principal, fundo, tipo de letra, cantos.
- [x] **Aparência > Disposição:** modelos da história, do capítulo e das listas, coluna ao lado do texto, mostrar onde estou, largura das páginas, juntar o Fanfiction ao meu menu.
- [x] **Aparência > Página inicial:** o que mostrar e por que ordem, título e texto de boas-vindas.
- [x] **Aparência > O que se vê:** informações nas listas, na página da história e na do capítulo.
- [x] Modelos prontos para a página da história, a do capítulo e as listas (1.0.39). O perfil tem um só.
- [x] **Escolher:** cada página tem modelos prontos ou «O meu modelo», com uma lista clara do que se pode e não se pode mudar.
- [x] **«O meu modelo»** faz-se no editor de blocos do WordPress, a partir de uma cópia do modelo pronto. Não obriga a saber HTML.
- [x] **As peças:** cada shortcode útil é uma peça com nome comum. No editor aparecem no botão «+», só as da página que se edita. Ao lado de «O meu modelo» há uma lista com o nome, o que mostra e a shortcode para copiar.
- [x] **O texto do capítulo é obrigatório:** o plugin avisa e não guarda um modelo de capítulo sem `[fictop-chapter-content]`.
- [x] As listas de histórias ficam só com modelos prontos, porque a ordem delas é fixa no código (`includes/fictop-story-card.php`).

![Disposição da história](disposicao-historia.png)

![Disposição do capítulo e do perfil](disposicao-capitulo-perfil.png)

![Disposição das listas](disposicao-listas.png)

![Opções para todas as páginas](disposicao-geral.png)

![Peças no botão + do editor](editor-pecas.png)

![Lista de peças ao lado de «O meu modelo»](lista-pecas-capitulo.png)

**O que se aprendeu num protótipo** (só num site de teste, não está no repositório, feito na 1.0.47):

- Os modelos ficaram num tipo de conteúdo próprio com `show_in_rest`, e o resultado de `do_blocks()` substituiu as opções `fictop_shortcode_story_view` e `fictop_shortcode_chapter_view`. Abriram sem blocos inválidos no Twenty Twenty-One e no Twenty Twenty-Five.
- Na página da história, mover uma peça, acrescentar texto e guardar mudou a página pública nos dois temas. O modelo do capítulo só foi aberto e mostrado. O do perfil não foi experimentado.
- Em temas clássicos foi preciso retirar o filtro `wp_restore_group_inner_container` enquanto o modelo é montado.
- Os desalinhamentos e o menu «•••» que ficaram por afinar no protótipo estão resolvidos na 1.0.65: uma cópia por mudar mostra-se igual ao modelo pronto nos dois temas, no telemóvel e no computador. No perfil, em ecrãs largos, «Membro desde» e o número de histórias ficam em duas linhas.

### 8. Aspeto > Modelos de página

- [x] A página desaparece. As três caixas de código passam a ser «O meu modelo» da história, do capítulo e do perfil.
- [x] «Repor a predefinição» passa a «Voltar ao modelo pronto».

### 9. Aspeto > Modelos de email

Feita na 1.0.66 (`includes/admin/class-fictop-emails-admin.php`).

- [x] Passa para **Definições > Emails**, com uma lista dos 7 emails e quem recebe cada um.
- [x] As variáveis aparecem com nome português («Título da história» em vez de `{{story_title}}`) e tocam-se para as pôr no texto.
- [x] As cores são as do site. Um email já mudado também segue as cores.
- [x] Guardar, pré-visualizar, enviar um teste e repor já existem e só mudam de nome e de lugar.
- [x] Botões, com os nomes novos: Guardar, Ver como fica, Enviar-me um teste, Voltar ao texto original.
- [x] Sai o separador de código.

![Lista dos emails](emails-lista.png)

![Mudar um email](emails-editar.png)

### 10. Aspeto > CSS personalizado

- [x] Apagar a página, a opção `fictop_custom_css` e a sua entrada na exportação das definições (1.0.57). O campo guardava o texto, mas nenhuma página o usava. Quem sabe CSS tem o «CSS adicional» do WordPress.

![Definições > Avançado](avancado.png)

### 11. Utilizadores

Feita na 1.0.67 (`includes/class-fictop-users-admin.php`). O nome de utilizador e o email veem-se ao abrir «Gerir». Retirar o papel a um administrador faz dele leitor ou autor, e não moderador.

- [x] A página passa a **Membros**, com uma só lista em vez dos separadores «Utilizadores de fanfiction» e «Utilizadores globais».
- [x] Cada pessoa tem um botão **Gerir**, com a explicação de cada ação: tornar moderador, tornar administrador, retirar o papel, suspender, levantar a suspensão. Respeita as permissões das versões 1.0.52 e 1.0.56.
- [x] Filtros de um toque: Leitores, Autores, Moderadores, Administradores, Suspensos. Pesquisa por nome ou email.
- [x] «Escolher várias pessoas» substitui as ações em massa.
- [x] Os textos de ajuda passam a cinco linhas, fechadas em «O que pode fazer cada um?».
- [x] Saem os filtros por data de registo e por número de histórias.

![Membros](membros.png)

### 12. Taxonomias

Proposta aprovada pelo autor. Feita na 1.0.70, com as mudanças do `TODO.md`: a página chama-se **Classificações** e mantém os separadores, Géneros e Estado abrem o ecrã do WordPress, e o conteúdo sexual e a pergunta da idade estão em Definições > Geral.

- [x] A página passa a **Categorias**, com uma lista em vez de separadores: Géneros, Estado da história, Avisos e idade, Fandoms, Línguas. As opcionais ligam-se e desligam-se ali.
- [x] **Avisos e idade** junta os avisos, a pergunta da idade e a permissão de conteúdo sexual e pornográfico. Desde a 1.0.57, a permissão está em Taxonomias > Geral.
- [x] «Taxonomias personalizadas» passa a **As suas listas**. Exemplo: Personagens, Casais.
- [x] Géneros e Estado abrem logo a lista, em vez de mostrarem um código e um botão.

![Categorias](categorias.png)

![Avisos e idade](avisos-idade.png)

![Nova lista](nova-lista.png)

### Opções criadas depois da revisão

Lugares aprovados pelo autor.

- [x] **Utilização individual** (1.0.51) passou, na 1.0.58, para o topo de Definições > Autores.
- [x] **Os visitantes podem criar conta** (1.0.50) escolhe-se no assistente e, desde a 1.0.58, em Definições > Leitores. Só os administradores do WordPress veem a opção, porque é a «Inscrição» do próprio WordPress.

## Por decidir

- [ ] O quadro «Primeiros passos» da maquete do Início não está descrito no plano e ficou de fora: falta dizer quando desaparece.

Mostra maquetes ao autor antes de escrever código.

### Páginas por ver

- [x] Moderação, agora Denúncias (1.0.78). Fica com a tabela do WordPress, porque pode ter centenas de linhas: uma linha por conteúdo, com Bloquear, Ignorar, Escrever ao autor e Apagar denúncias. Mensagens dos autores, Registo e Bloqueios ficam como estavam.
- [x] Documentação, agora Ajuda (1.0.80): perguntas curtas com um botão para o sítio certo, pesquisa e a lista de shortcodes.
- [x] Lista de histórias: não se refaz. Só mudou o nome, para Histórias (1.0.58).
- [x] O meu painel (1.0.81): separadores Ler, Escrever, Notificações e Conta.
- [x] O meu perfil (1.0.82): números numa linha e separadores Histórias, Séries e Coleções.
- [x] Maquete geral com tudo junto, que o autor pediu para o fim.

## Defeitos encontrados

Não se conhece nenhum por corrigir. Os seis que restavam na 1.0.56 foram repetidos no browser e corrigidos na 1.0.57.

### Já corrigidos

- [x] **CSS personalizado:** a página não fazia nada e saiu (1.0.57).
- [x] **Utilizadores, filtro pelo número de histórias:** «0 histórias» mostrava toda a gente, e os outros só procuravam na página aberta da lista (1.0.57). O filtro saiu com a página 11.
- [x] **Cortes a 390 e 600 px:** botões dos modelos de email, «Informações em cada página», «Utilizadores globais», «Gerir termos» e a lista de avisos (1.0.57). As tabelas usam as classes do WordPress `column-primary` e `is-expanded` e o atributo `data-colname`.
- [x] **Conteúdo sexual e pornográfico:** escolhe-se em Taxonomias > Geral, e a ligação dos avisos leva lá (1.0.57).
- [x] **Modelos de email:** a explicação dá um exemplo verdadeiro em vez de `{{double_braces}}` (1.0.57).
- [x] Utilizadores, filtro «Leitor»: dizia que não havia ninguém, porque procurava o papel `subscriber`. Procura `fictopolis_reader` e encontra os leitores (1.0.52).
- [x] No perfil, nove shortcodes do autor saíam vazias e `[author-stats]` mostrava os números de outra pessoa (1.0.53).
- [x] «by» por traduzir nas histórias em alta e nas mais vistas (1.0.53).
- [x] Os comentários da história ou do capítulo escreviam um erro na página errada (1.0.53).
- [x] Taxonomias anunciava shortcodes que não existiam, e a ajuda dos modelos dizia que o texto do capítulo aparecia sozinho (1.0.53).

## Shortcodes

- [x] Ficam 73, descritas em `docs/backend/shortcodes.md`. As outras 42 saíram na 1.0.53.
- [x] As 65 peças desta lista estão todas registadas na 1.0.56.
- [x] Mostrá-las como peças, com estes nomes (página 7).

Ficam fora da lista de peças, mas continuam a existir: `[fictop-home]`, `[fictop-search-bar]`, `[fictop-story-archive]`, `[fictop-login-form]`, `[fictop-register-form]`, `[fictop-password-reset-form]`, `[recently-rated-stories]` e `[user-reading-history]`. Cada taxonomia personalizada ativa cria mais uma, `[story-{slug}]`, que também deve aparecer como peça.

Algumas peças servem em mais de uma página.

### História (39 peças)

| Grupo | Nome | O que mostra | Shortcode |
|---|---|---|---|
| História | Título e autor | O nome da história, o autor e as datas | `[fictop-story-title]` |
| História | Autor | Só o nome, com ligação para o perfil | `[story-author-link]` |
| História | Capa | A imagem da história | `[fictop-story-image]` |
| História | Capa pequena | A capa em tamanho pequeno | `[story-cover-small]` |
| História | Resumo | O texto de apresentação | `[story-intro]` |
| História | Estado | Exemplo: Em curso | `[story-status]` |
| História | Selo de destaque | Só aparece nas histórias em destaque | `[story-is-featured]` |
| História | Data de publicação | Quando foi publicada | `[story-publication-date]` |
| História | Última atualização | Quando mudou pela última vez | `[story-last-updated]` |
| Categorias | Géneros | Exemplo: Romance, Mistério | `[story-genres-pills]` |
| Categorias | Fandoms | Exemplo: Harry Potter | `[story-fandoms]` |
| Categorias | Idade recomendada | Exemplo: 16+ | `[story-age-badge]` |
| Categorias | Avisos | Exemplo: Violência | `[story-warnings]` |
| Categorias | Etiquetas | As palavras que o autor escolheu | `[story-visible-tags]` |
| Categorias | Língua | A língua em que está escrita | `[story-language]` |
| Categorias | Todas as categorias juntas | Tudo o que está em cima, numa só lista | `[story-taxonomies]` |
| Capítulos | Começar a ler | Botão para o primeiro capítulo | `[first-chapter]` |
| Capítulos | Último capítulo | Botão para o capítulo mais recente | `[latest-chapter]` |
| Capítulos | Lista de capítulos | Todos os capítulos, com ligação | `[chapters-list]` |
| Capítulos | Ir para o capítulo | Uma caixa para escolher o capítulo | `[story-chapters-dropdown]` |
| Números | Número de capítulos | Exemplo: 12 | `[story-chapters]` |
| Números | Número de palavras | Exemplo: 45 000 | `[story-word-count-estimate]` |
| Números | Visualizações | Quantas vezes foi vista | `[story-views]` |
| Números | Gostos | Quantos gostos recebeu | `[story-likes]` |
| Números | Seguidores | Quantas pessoas a seguem | `[story-follow-count]` |
| Números | Nota média | As estrelas dos leitores | `[story-rating-display]` |
| Botões e comentários | Botões da página | Seguir, partilhar, RSS, denunciar | `[fictopolis-action-buttons]` |
| Botões e comentários | Seguir | Só o botão de seguir | `[story-follow-button]` |
| Botões e comentários | Comentários | Ler e escrever comentários | `[story-comments]` |
| Ligações a outras histórias | Série | A série a que pertence | `[story-series]` |
| Ligações a outras histórias | Traduções | A mesma história noutras línguas | `[story-translations]` |
| Ligações a outras histórias | Coleções | Guardar numa coleção | `[story-collections]` |
| Ligações a outras histórias | Mais deste autor | Outras histórias do autor | `[more-from-author]` |
| Sobre o autor | Fotografia do autor | A imagem do autor | `[author-avatar]` |
| Sobre o autor | Texto do autor | O que escreveu sobre si | `[author-bio]` |
| Em qualquer página | Histórias em alta | As mais lidas nestes dias | `[trending-stories]` |
| Em qualquer página | Mais vistas | As mais lidas de sempre | `[most-viewed-stories]` |
| Em qualquer página | Mais seguidas | As que têm mais seguidores | `[most-followed-stories]` |
| Em qualquer página | Melhores notas | As que têm melhor nota | `[top-rated-stories]` |

### Capítulo (24 peças)

| Grupo | Nome | O que mostra | Shortcode |
|---|---|---|---|
| Capítulo | Texto do capítulo | Obrigatória. Sem ela, não há nada para ler | `[fictop-chapter-content]` |
| Capítulo | Título do capítulo | O nome do capítulo | `[fictop-chapter-title]` |
| Capítulo | Número do capítulo | Exemplo: Capítulo 3 | `[chapter-label]` |
| Capítulo | Imagem do capítulo | A imagem no topo, se houver | `[fictop-chapter-image]` |
| Capítulo | Palavras e tempo de leitura | Exemplo: 1 200 palavras, 5 min | `[chapter-length]` |
| Capítulo | Data de publicação | Quando foi publicado | `[fictop-chapter-published]` |
| Capítulo | Última atualização | Só aparece se foi mudado depois | `[fictop-chapter-updated]` |
| Capítulo | Visualizações | Quantas vezes foi visto | `[chapter-view-count]` |
| Capítulo | Traduções | O capítulo noutras línguas | `[chapter-translations]` |
| Andar pela história | Anterior e seguinte | Botões para mudar de capítulo | `[chapters-nav]` |
| Andar pela história | Ir para o capítulo | Uma caixa para escolher o capítulo | `[story-chapters-dropdown]` |
| Andar pela história | Título da história | O nome da história e o autor | `[fictop-story-title]` |
| Andar pela história | Capa pequena | A capa da história | `[story-cover-small]` |
| Botões e comentários | Dar nota | As estrelas para o leitor votar | `[chapter-rating-form]` |
| Botões e comentários | Gosto e não gosto | Os botões de gosto | `[fictop-like-dislike]` |
| Botões e comentários | Botões da página | Marcar, já li, partilhar, denunciar | `[fictopolis-action-buttons]` |
| Botões e comentários | Comentários | Ler e escrever comentários | `[chapter-comments]` |
| No fim do capítulo | Mais deste autor | Outras histórias do autor | `[more-from-author]` |
| Sobre o autor | Fotografia do autor | A imagem do autor | `[author-avatar]` |
| Sobre o autor | Texto do autor | O que escreveu sobre si | `[author-bio]` |
| Em qualquer página | Histórias em alta | As mais lidas nestes dias | `[trending-stories]` |
| Em qualquer página | Mais vistas | As mais lidas de sempre | `[most-viewed-stories]` |
| Em qualquer página | Mais seguidas | As que têm mais seguidores | `[most-followed-stories]` |
| Em qualquer página | Melhores notas | As que têm melhor nota | `[top-rated-stories]` |

### Perfil (20 peças)

| Grupo | Nome | O que mostra | Shortcode |
|---|---|---|---|
| Pessoa | Fotografia | A imagem do membro | `[author-avatar]` |
| Pessoa | Nome | O nome que os outros veem | `[author-display-name]` |
| Pessoa | Sobre mim | O texto que a pessoa escreveu | `[author-bio]` |
| Pessoa | Membro desde | Quando criou a conta | `[author-registration-date]` |
| Pessoa | Botões da página | Seguir autor, partilhar, denunciar | `[fictopolis-action-buttons]` |
| Histórias | Todas as histórias | As histórias da pessoa | `[author-story-list]` |
| Histórias | Histórias a dois | As que escreveu com outra pessoa | `[author-coauthored-stories]` |
| Histórias | Histórias em curso | Só as que ainda não acabaram | `[author-ongoing-stories]` |
| Histórias | Histórias completas | Só as terminadas | `[author-completed-stories]` |
| Histórias | Histórias em destaque | Só as destacadas | `[author-featured-stories]` |
| Números | Número de histórias | Exemplo: 7 | `[author-story-count]` |
| Números | Número de capítulos | Exemplo: 32 | `[author-total-chapters]` |
| Números | Número de palavras | Exemplo: 85 000 | `[author-total-words]` |
| Números | Visualizações | De todas as histórias juntas | `[author-total-views]` |
| Números | Nota média | De todas as histórias juntas | `[author-average-rating]` |
| Números | Todos os números juntos | Os números numa só caixa | `[author-stats]` |
| Em qualquer página | Histórias em alta | As mais lidas nestes dias | `[trending-stories]` |
| Em qualquer página | Mais vistas | As mais lidas de sempre | `[most-viewed-stories]` |
| Em qualquer página | Mais seguidas | As que têm mais seguidores | `[most-followed-stories]` |
| Em qualquer página | Melhores notas | As que têm melhor nota | `[top-rated-stories]` |

## Fechar

O trabalho fica fechado quando:

- [ ] As páginas 1 a 12 estiverem construídas, ou o autor disser que já não as quer.
- [ ] O autor tiver respondido a tudo o que está em «Por decidir».
- [x] Os defeitos encontrados estiverem corrigidos.
- [ ] Os textos novos estiverem traduzidos e `tests/` passar.
- [ ] O `RETOMAR.md` disser o mesmo que este documento.
