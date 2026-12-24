# Fanfiction Manager (WP Fanfic Plugin)

Plugin de WordPress que transforma um site WordPress numa plataforma dedicada à publicação de fanfiction, com uma interface pensada para autores e leitores no *frontend*.

## Funcionalidades

- Histórias e capítulos como tipos de conteúdo próprios (`fanfiction_story`, `fanfiction_chapter`), com taxonomias (por exemplo género e estado) e taxonomias personalizadas.
- Painel do autor no *frontend*, formulários de história e de capítulo, edição de perfil e páginas de membros.
- Coautores, seguidores, avaliações, contagem de visualizações e progresso de leitura.
- Interface em inglês, espanhol, francês, português europeu, português do Brasil, indonésio, filipino, japonês, chinês simplificado e russo. Ver `docs/translations.md`.
- Pesquisa com filtros (fandoms, idiomas, estado), com tabelas de índice de pesquisa. A pesquisa no texto dos capítulos é opcional.
- Capítulos agendados, RSS por história e do site, e tamanho do texto à escolha do leitor.
- Comentários, notificações na aplicação e por correio eletrónico (fila de envio).
- Moderação: denúncias, bloqueios, mensagens e registo de moderação.
- Funções e permissões próprias (autor, moderador), com limitação de pedidos e camada de segurança para AJAX.
- Assistente de configuração inicial, gestão de URLs/*slugs* e da página inicial, cache baseada em *transients*, SEO, *widgets* e *shortcodes*.
- Exportação e importação do conteúdo e das definições. Cada autor pode levar as suas histórias para outro site.

## Requisitos

- WordPress 5.8 ou superior
- PHP 7.4 ou superior

## Instalação

1. Copie a pasta do repositório para `wp-content/plugins/` (por exemplo `wp-content/plugins/fanfiction-manager/`).
2. No painel de administração do WordPress, active **Fanfiction Manager** em *Plugins*.
3. Siga o assistente de configuração inicial (página inicial, URLs, funções de utilizador, taxonomias).

## Estrutura das pastas

- `fanfiction-manager.php`: ficheiro principal do plugin (cabeçalho WordPress).
- `includes/`: classes PHP do plugin; subpastas `admin/`, `handlers/`, `shortcodes/`, `widgets/`, `helpers/` e `cache/`.
- `templates/`: modelos de página e de correio eletrónico.
- `assets/`: CSS, JavaScript e imagens.
- `database/`: dados de apoio (fandoms, idiomas).
- `docs/`: documentação técnica interna (funcionalidades, modelo de dados, *shortcodes*, etc.).
- `scripts/`: ferramentas de desenvolvimento (sessão de navegador com Playwright).

## Estado do projeto

Para retomar o trabalho, comece por `RETOMAR.md`.

Em desenvolvimento ativo. Versão do plugin: 1.0.45. O repositório inclui ficheiros de trabalho (`AGENTS.md`, `CLAUDE.md`) usados no desenvolvimento assistido por IA. Os testes automáticos (PHPUnit) correm no GitHub em cada *pull request*; ver `tests/README.md`. Os testes a fazer à mão estão em `docs/human-tests.md`.

## Pacote para o WordPress.org

O `readme.txt` é o texto da página do plugin no diretório. O pacote sem os ficheiros de desenvolvimento faz-se com o Git, e o que fica de fora está em `.gitattributes`:

```bash
git archive --prefix=fanfiction-manager/ -o fanfiction-manager.zip HEAD
```

A cada versão, mude o número em `fanfiction-manager.php` (duas vezes) e em `readme.txt` (`Stable tag` e `Changelog`).

## Licença

GPL v2 ou posterior. O texto completo está em `license.txt`.
