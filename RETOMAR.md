# Retomar o trabalho

Ponto de situação a 26 de dezembro de 2026, versão **1.0.83**.

Para retomar com o Claude, abra uma conversa neste repositório e escreva: "Lê o `RETOMAR.md` e continua". Atualize este ficheiro sempre que algo aqui mudar.

## O que ficou feito por último

- **1.0.83, Widgets:** nove widgets, com a lista em `Fictop_Widgets::WIDGETS` e uma base comum (`includes/widgets/class-fictop-widget.php`) que trata do título e das opções. Um widget sem nada para mostrar esconde-se. «Top de histórias» substitui «Mais seguidas». Ao acabar o assistente, as colunas vazias recebem os primeiros widgets (`add_defaults()`), uma só vez.
- **1.0.82, O meu perfil:** os números numa linha (`[author-summary]`) e as histórias, séries e coleções públicas em separadores (`[author-works]`). As duas são peças de «O meu modelo». No próprio perfil há uma linha que só a pessoa vê, com o botão de editar, e já não aparecem seguir, denunciar nem os botões de moderador.
- **1.0.81, O meu painel:** quatro separadores com endereço próprio (`?tab=read`, `write`, `notifications`, `account`), cada um no seu ficheiro em `templates/dashboard/`. Os números de quem lê e de quem escreve vêm de `Fictop_Member_Stats`, feita para os widgets a usarem também. Ocultar e tornar visível faz-se na lista (`Fictop_Story_Handler::handle_visibility()`). As palavras de cada capítulo guardam-se em `_fictop_word_count` quando a história é indexada.
- **1.0.80, Ajuda e Início:** a Ajuda tem perguntas curtas em `Fictop_Docs_Admin::get_questions()`, traduzidas, com pesquisa e um botão para o sítio certo. A lista de shortcodes (em inglês, para programadores) lê `docs/backend/shortcodes.md`. Os outros documentos dessa pasta deixaram de ir no pacote. O meu painel, O meu perfil e Escrever uma história estão no Início; os dois primeiros saíram do menu.
- **1.0.79, Histórias:** ordenar por «Estado» funciona. O resto da lista fica como estava.
- **1.0.78, Denúncias:** continua a ser a tabela do WordPress, com uma linha por conteúdo denunciado (`Fictop_Moderation_Table`), pesquisa, ordenação, filtro por motivo e ações para várias linhas. Uma decisão fecha todas as denúncias do conteúdo (`Fictop_Moderation_Ajax::ajax_decide_reports()`). «Ignorar» é o nome escolhido pelo autor. Escrever ao autor usa a conversa direta que já existia. O motivo guarda-se como chave (`spam`, `copyright`…) e não no texto da língua de quem denunciou.
- **1.0.77, Definições > URL e nomes, e Avançado:** os endereços das páginas têm um separador só deles. O Avançado diz que é para programadores, explica a hora dos scripts mais pesados e o «Reparar o site», e lista tudo o que as estatísticas enviam e não enviam. Acabam aqui as Definições do `TODO.md`.
- **1.0.76, Definições > Exportar e importar:** diz o que cada cópia leva e não leva, e quando a usar. A cópia das definições leva também os títulos e textos das páginas do plugin e os modelos feitos no editor. Os ficheiros das histórias têm 50 MB, em vez de 100.
- **1.0.75, Definições > reCAPTCHA:** era a Proteção. Escolhe-se o tipo das chaves, sempre visível ou invisível, porque o Google não aceita uma no lugar da outra. Tudo passa por `assets/js/recaptcha.js`. Os votos de visitantes precisam dele, uma vez por dia (`Fictop_AJAX_Handlers::check_anonymous_vote()`). O formulário de comentários dos visitantes não o mostrava, e as denúncias de quem tem conta falhavam com a opção de perguntar também a essas pessoas. **Falta** experimentar com chaves verdadeiras: foi visto com um Google a fingir.
- **1.0.74, Definições > Emails:** cada email liga-se e desliga-se, ou todos de uma vez (`Fictop_Email_Templates::is_on()`). A história terminada e a abandonada têm o seu email. As opções do painel de cada pessoa escondem-se quando o site não envia nenhum dos emails delas.
- **1.0.73, Definições > Autores:** textos novos para a escrita a vários, as séries (com a diferença para as coleções) e as etiquetas.
- **1.0.72, Definições > Leitores:** textos novos para as coleções, o modo de leitura, a pesquisa nos capítulos e as denúncias. O limite de votos de visitantes veio da Proteção.
- **1.0.71, Definições > Geral:** junta o que é de todo o site: contas e utilização individual, partilhar, imagens, histórias paradas, o menu (com a explicação de onde se escolhe no WordPress) e a volta ao assistente. O plugin destaca as histórias com mais atividade nos últimos 30 dias. O total de sempre vale um décimo, e cada autor tem no máximo duas (`includes/class-fictop-featured-stories.php`). As visualizações não têm data: contam as do mês do calendário.
- **1.0.70, Classificações:** a página Categorias mudou de nome e explica cada classificação, com o endereço e a shortcode (`includes/class-fictop-taxonomies-admin.php`). Os avisos, as línguas e as classificações do próprio site usam a mesma lista (`includes/admin/class-fictop-classification-list.php`). O conteúdo sexual e a pergunta da idade passaram para Definições > Geral. Guardar um fandom acabava numa página de erro, porque o endereço já não existia. Os quatro estados do plugin já não se podem apagar.
- **1.0.69, Aparência no Personalizar:** a Aparência passou para o Personalizar do WordPress (`includes/class-fictop-customizer.php`), com a página à vista e uma secção para cada página. A coluna ao lado do texto funciona, com três zonas de widgets (`includes/class-fictop-columns.php`). O índice de histórias é um modelo do plugin (`templates/template-story-index.php`): a página do WordPress fica vazia e só guarda o endereço. As Definições têm o separador Geral. Saíram o título e o texto de boas-vindas.
- **1.0.68, lista e capítulos:** a imagem do capítulo passa a ser guardada (o formulário mostrava-a, mas perdia-se). Com «Cumprir todos os filtros» desligado, basta cumprir um. A página do capítulo tem o nome da história maior e setas pequenas. É o ponto 12 do `TODO.md`.
- **1.0.67, Membros:** uma só lista com todas as pessoas com conta, com filtros de um toque, pesquisa, um botão «Gerir» que explica cada ação e «Escolher várias pessoas» (`includes/class-fictop-users-admin.php`). Mudar o papel de alguém no plugin já não apaga os outros papéis que tem no site.
- **1.0.66, Emails:** os textos dos sete emails mudam-se em Definições > Emails, com palavras que se preenchem sozinhas e as cores do site.
- **1.0.65, O meu modelo:** o administrador faz o seu modelo da história, do capítulo e do perfil no editor do WordPress, com as shortcodes como peças com nome comum. O separador Modelos de página saiu. Ver `docs/frontend-templates.md`.
- **1.0.64, Aparência:** quatro separadores, Cores e letra, Disposição, Página inicial e O que se vê, cada um com o seu botão de guardar (`includes/admin/class-fictop-appearance-admin.php`).
- **1.0.63, Log e Emails:** o Log mostra os eventos de segurança e os dados técnicos, e descarrega tudo num ficheiro. Definições > Emails mostra os emails que falharam (`includes/admin/class-fictop-emails-admin.php`), e o Início avisa.
- **1.0.62, Exportar e importar:** o ecrã tem dois grupos, «As histórias» e «As definições», e avisa que não é uma cópia de segurança completa.
- **1.0.61, cache:** a página Cache desapareceu. «Reparar o site» limpa também as caches, e os números delas estão no Log.
- **1.0.60, problemas do site:** a página «Estatísticas e estado» desapareceu. O Início mostra os problemas com um botão «Corrigir», e Definições > Avançado tem «Reparar o site» (`includes/admin/class-fictop-health.php`). Estes botões não mudam os textos nem os títulos das páginas. O separador Log (`includes/admin/class-fictop-log-admin.php`) tem os dados técnicos.
- **1.0.59, endereços das páginas:** a página «Nomes dos URL» passou a Definições > Avançado > Endereços das páginas, com os campos partilhados com o assistente (`Fictop_URL_Config::render_fields()`). «O que abre primeiro» está na Aparência. A lista de endereços e a gravação estão em `includes/class-fictop-url-schema.php`.
- **1.0.58, menu novo e Início:** o menu passa a Início, Histórias, Categorias, Membros, Denúncias, Aparência, Definições e Ajuda. As Definições > Geral desapareceram: as opções estão em Leitores, Autores, Proteção e Avançado, descritas uma só vez em `includes/admin/class-fictop-options-admin.php`. Os destaques passaram para a Aparência. O Início está em `includes/admin/class-fictop-start-admin.php`.
- **1.0.57, defeitos dos ecrãs de administração:** o conteúdo sexual e pornográfico permite-se em Taxonomias > Geral. Saiu a página CSS personalizado, que não fazia nada. O filtro pelo número de histórias funciona, e nenhum botão fica cortado no telemóvel. Os testes estão em `tests/AdminScreensTest.php`.
- **1.0.56, papel Fictopolis Admin:** abre todos os ecrãs do plugin, incluindo as Definições, e deixa de ter as permissões de editor sobre o resto do site. O assistente e o botão "Delete Data" continuam só para administradores do WordPress.
- **1.0.55, estatísticas de vários plugins:** o recebedor (`statistics-server/`) aceita relatórios de qualquer plugin do autor, distinguidos pelo campo `plugin`, e o painel tem uma secção para cada um. A 1.0.54 e as anteriores não enviam esse campo, por isso os relatórios delas são recusados.
- **1.0.54, passagem final:** o *Plugin Check* oficial (2.2.0) já não dá erros. O plugin passa a pedir o WordPress 6.1, porque usava funções que não existem antes. O primeiro comentário de um leitor aparece logo (`Fictop_Comments::publish_first_comment()`), em vez de ficar retido pelo WordPress. Um capítulo marcado como lido sozinho já não para os botões da página. Os prólogos sem título têm nome no separador do browser. Visto num browser, no WordPress 7.2 e com o tema Ipsum: assistente, registo, história, comentário, denúncia, bloqueio, ticket e utilização individual.
- **1.0.53, shortcodes:** saíram 42 que repetiam outras, só escreviam um endereço ou não funcionavam. Ficam 73, descritas em `docs/backend/shortcodes.md`. As do autor reconhecem a página de perfil (`Fictop_Shortcodes_Author::get_author_id()`), e os números do autor atualizam-se quando algo é publicado. `tests/ShortcodesTest.php` falha se um modelo, a ajuda ou a documentação falar de uma shortcode que não existe.
- **1.0.52, moderadores:** o papel de moderador perdeu as permissões de editor do WordPress (páginas, artigos, média, categorias). Já não apaga histórias nem capítulos de outras pessoas, não muda o autor, não nomeia moderadores, não suspende editores do site e não levanta a suspensão de outro moderador ou administrador através de um ticket. Os botões de bloquear e destacar nas páginas do site, que não faziam nada para os moderadores, funcionam. As ações de apagar e de mudar o autor ficam no registo. Os sites que já existem mudam sozinhos (`Fictop_Database_Setup`, 2.18.0). Os testes estão em `tests/ModerationTest.php`.
- **1.0.51, utilização individual:** para um site onde só o dono publica. Escolhe-se no primeiro passo do assistente ou em Definições > Autores, com a explicação ao lado (`includes/class-fictop-individual-mode.php`). Fecha os registos e esconde o que é de comunidade. Os comentários e os votos começam desligados. As opções escondidas guardam o valor e voltam quando o modo é desligado.
- **1.0.50, contas fora do back-end:** leitores e autores registam-se, entram, escolhem ou mudam a palavra-passe e saem sempre em páginas do plugin (`includes/class-fictop-account-pages.php`). Se abrirem o `wp-admin`, vão para o painel. O `wp-login.php` continua a existir para moderadores e administradores. O assistente pergunta se os visitantes podem criar conta, com a caixa ligada por defeito.
- **1.0.49, servidores pequenos:** a exportação e a importação fazem-se em muitos pedidos curtos, com barra de progresso. Se o servidor parar um pedido, o seguinte continua no mesmo ponto e dura menos tempo. O ZIP é escrito por `includes/class-fictop-zip-writer.php`, e o tempo de cada pedido está em `includes/class-fictop-transfer-clock.php`. Um site com uma versão anterior não importa os ficheiros exportados por esta.
- **1.0.48, exportação em partes:** a exportação pode dividir-se em ficheiros de um tamanho escolhido, nas definições e no painel de cada autor. A importação aceita ficheiros maiores do que o limite do servidor e junta as partes (`includes/class-fictop-transfer-files.php`). São precisas todas as partes para importar.
- **1.0.47, reativação:** o RSS, a página de membros e o painel continuam a abrir depois de desativar e voltar a ativar o plugin.
- **1.0.46, nome novo:** o plugin chama-se *Fictopolis – Fanfiction Archive*, e os nomes internos mudaram todos (`fanfic` passou a `fictop` e `fanfiction` a `fictopolis`). O menu "Fanfiction" que os visitantes veem ficou igual. Um site com a versão antiga não passa os dados para a nova, e os ficheiros exportados pela antiga não se importam: use uma instalação limpa.
- **1.0.45, traduções:** há nove traduções completas em `languages/` (espanhol, francês, português europeu e do Brasil, indonésio, filipino, japonês, chinês simplificado e russo). O inglês é a língua de origem. Foram feitas por IA: **falta** uma revisão por falantes nativos. `tests/TranslationsTest.php` falha se um texto novo ficar por traduzir. Os passos estão em `docs/translations.md`.
- **1.0.44, estatísticas de utilização:** o aviso falso do assistente saiu. No lugar dele há uma caixa desligada por defeito, também em Definições > Avançado (`includes/class-fictop-usage-statistics.php`). O recebedor está em `statistics-server/`, com instruções. **Falta** instalá-lo em `https://sammu.freeboxos.fr/plugins/receiver/`, que já está em `ENDPOINT`: até lá os envios falham sem afetar o site. O endereço fica gravado em cada site que instala o plugin.
- **1.0.43, aspeto das páginas de sistema:** erro, manutenção, login necessário, registo fechado e capítulo não público usam a mesma mensagem com capa desenhada, feita por `Fictop_System_Pages::get_message_html()`. A página de erro tem ainda a pesquisa e as últimas histórias atualizadas.
- **1.0.42, páginas de sistema e layouts:** o modo de manutenção fecha mesmo as páginas do plugin, e as histórias, capítulos e membros que não existem mostram a página de erro (`includes/class-fictop-system-pages.php`). Os layouts foram vistos a 390, 820 e 1300 px nos temas Twenty Twenty e Twenty Twenty-One (clássicos) e Twenty Twenty-Two, Twenty Twenty-Four e Twenty Twenty-Five (blocos).
- **1.0.41, ativação:** o plugin volta a ativar-se num site novo. As versões 1.0.39 e 1.0.40 paravam com um erro crítico.
- **1.0.40, menu Fanfiction:** ordem nova, com os submenus Explorar e Painel. Os endereços são calculados quando o menu aparece, em `includes/class-fictop-menu.php`. Quem já tem um menu pode juntar-lhe o "Fanfiction" no assistente ou em Aparência > Geral. Um menu automático que já exista não é alterado: para receber o novo, apague o antigo em Aparência > Menus e guarde os endereços nas definições de URL.
- **1.0.39, layouts:** a página da história, a do capítulo e as listas têm layouts prontos, escolhidos em *Layout*. Estão em `includes/class-fictop-layouts.php`. As histórias sem capa recebem um desenho próprio, feito por `includes/class-fictop-auto-cover.php`.
- **1.0.37, assistente de configuração:** o setup corre por etapas, cada uma num pedido curto e com a sua frase no ecrã. Os botões para avançar ficam à direita e o resumo perdeu a caixa azul, o título e o cabeçalho. Sem base slug, os endereços das histórias ficam certos.
- **1.0.36:** as etiquetas guardam os acentos, e a média das estrelas na página da história já não passa a 0.0.

A lista completa está em `readme.txt`, em *Changelog*.

## Por fazer

### 1. Confirmar que o "Complete Setup" chega ao fim

No WordPress Playground, a versão 1.0.35 parava com "An error occurred. Please try again.". A causa mais provável é o Playground desistir de um pedido ao fim de 25 segundos, mas o erro não foi reproduzido. Falta instalar a 1.0.37 num Playground novo, com as histórias de exemplo ligadas, e ver se acaba.

Se voltar a falhar, anote a última frase que apareceu ao lado do botão: diz em que etapa parou. As etapas estão em `Fictop_Wizard::get_completion_stages()`, em `includes/class-fictop-wizard.php`.

### 2. Testar à mão

- [ ] Fazer os testes de `docs/human-tests.md`. Nenhum foi feito ainda.
- [ ] Exportar de um site e importar noutro, com sites verdadeiros. Experimentar também a exportação em partes, num alojamento partilhado.

### 3. Antes de publicar no WordPress.org

- [ ] Logo depois de submeter, mudar o endereço (*slug*) para `fictopolis`. O WordPress.org tira-o do nome e propõe `fictopolis-fanfiction-archive`. Só se pode mudar uma vez, antes de a revisão começar, e tem de ser igual ao *text domain*.
- [x] Correr o plugin oficial *Plugin Check*. Sem erros na 1.0.54. Os avisos que ficam são quase todos sobre consultas diretas às tabelas do plugin e nomes de variáveis em modelos. Corra-o outra vez antes de submeter.
- [x] Confirmar o nome de utilizador do WordPress.org em `readme.txt` (`Contributors: sammu89`). Confirmado pelo autor.
- [x] Confirmar a origem e a licença das três imagens de exemplo em `assets/img`. Foram feitas pelo autor para este projeto.
- [x] Preparar a página do WordPress.org: textos e legendas em `readme.txt`, e faixa, ícone e 10 imagens em `.wordpress-org/`. As imagens foram refeitas na 1.0.83, com os ecrãs novos.
- [ ] Depois de o plugin ser aprovado, copiar o conteúdo de `.wordpress-org/` para a pasta `assets/` do SVN, ao lado de `trunk/` e não dentro dela. As imagens não vão no ZIP. A legenda número 1 de `readme.txt` é a de `screenshot-1.jpg`, e assim por diante.
- [ ] Ver as otimizações de `docs/pre-production.md`.

### 4. Simplificar os ecrãs de administração

- [ ] Seguir o `TODO.md`: as mudanças que o autor pediu depois de ver as páginas prontas. Onde for diferente do plano, vale o `TODO.md`.
- [ ] Seguir `Implementation/plano-backend/README.md`: o que foi decidido para cada página, com maquetes, o que falta decidir e os defeitos já corrigidos. Do backend novo estão feitos o menu e as páginas 1 (Geral), 2 (endereços), 3 (estado), 4 (cache), 5 (exportar e importar), 6 (Log), 7 (Aparência), 8 (modelos de página), 9 (textos dos emails), 10 (CSS personalizado) e 11 (Membros). A página 12 (Classificações) também está feita. As maquetes estão todas aprovadas (26 de dezembro de 2026). As Denúncias, a Ajuda e o Início estão feitos. Faltam O meu painel, O meu perfil e os widgets novos. **A lista de histórias não se refaz:** só mudou o nome, para Histórias.

## A saber

- As etiquetas que perderam letras com acento antes da 1.0.36 (por exemplo "mistrio") não se corrigem sozinhas. O autor tem de as escrever de novo.
- Repetir o assistente num site já configurado ("Run Wizard Again") parece não aplicar as escolhas novas: o último passo responde que o setup já está completo. Foi visto no código e não testado.

## Como trabalhar

- **Regras do projeto:** `AGENTS.md`.
- **Testes automáticos:** `tests/README.md`. O GitHub corre-os em cada *pull request*.
- **Versão nova:** mude o número em `fictopolis.php` (duas vezes), `readme.txt` e `README.md`.
- **Traduções:** depois de mudar textos, siga `docs/translations.md`. Em resumo: atualize o `.pot`, os `.po` e os `.mo` em `languages/` com o WP-CLI (`wp i18n make-pot`, `update-po`, `make-mo`, e `make-json` se mudar textos nos ficheiros JavaScript).
- **Zip para instalar:** `git archive --prefix=fictopolis/ -o fictopolis.zip HEAD`
