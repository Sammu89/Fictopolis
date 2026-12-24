# Recebedor de estatísticas

Recebe os relatórios e os erros fatais do plugin, dos sites que aceitaram enviá-los, e mostra-os numa página protegida por palavra-passe. Não precisa de WordPress. Precisa de PHP 7.4 ou mais recente com `pdo_mysql` (em Debian, `apt install php-mysql`) e de MariaDB.

O que guarda e durante quanto tempo está em [`docs/statistics-privacy.md`](../docs/statistics-privacy.md). Se mudar uma coisa, mude a outra.

## Instalar

1. Copie esta pasta para o servidor, por exemplo para `/var/www/fanfiction-statistics`.
2. Crie a base de dados, com `sudo mariadb`:

   ```sql
   CREATE DATABASE fanfiction_statistics CHARACTER SET utf8mb4;
   CREATE USER 'fanfiction_statistics'@'localhost' IDENTIFIED BY 'uma palavra-passe longa';
   GRANT SELECT, INSERT, UPDATE, DELETE ON fanfiction_statistics.* TO 'fanfiction_statistics'@'localhost';
   ```

3. Crie as tabelas: `sudo mariadb fanfiction_statistics < schema.sql`
4. Copie `config.sample.php` para `config.php` e preencha-o. Dê-lhe permissões para só o PHP o ler: `chown root:www-data config.php && chmod 640 config.php`
5. Aponte um endereço HTTPS para a pasta **`public`**, nunca para a pasta de cima, que tem as palavras-passe. Em Apache com PHP-FPM, junte `CGIPassAuth On` ao `<Directory>`, senão o painel nunca aceita a palavra-passe.

## Confirmar

- `curl -i https://o-seu-endereço/` deve responder `405`.
- `https://o-seu-endereço/panel.php` deve pedir a palavra-passe (o nome de utilizador pode ser qualquer um).

O endereço `https://o-seu-endereço/` é o que vai para `ENDPOINT`, em `includes/class-fanfic-usage-statistics.php`. Enquanto estiver vazio, o plugin não mostra a caixa nem envia nada.

## A saber

- Qualquer pessoa pode enviar um relatório falso, porque o plugin é público e não pode guardar um segredo. Desconfie de números estranhos.
- O registo de acessos do servidor web guarda o IP de quem envia. Apague-o ao fim de pouco tempo (o Debian guarda 14 dias por defeito).
