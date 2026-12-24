# Recebedor de estatísticas

Recebe os relatórios e os erros fatais de todos os plugins do autor, dos sites que aceitaram enviá-los, e mostra-os numa página protegida por palavra-passe. Não precisa de WordPress. Precisa de PHP 7.4 ou mais recente com `pdo_mysql` (em Debian, `apt install php-mysql`) e de MariaDB.

O que guarda e durante quanto tempo está em [`docs/statistics-privacy.md`](../docs/statistics-privacy.md). Se mudar uma coisa, mude a outra.

## Vários plugins

Cada relatório diz de que plugin vem, no campo `plugin` (letras minúsculas, algarismos e hífenes, como o *slug*). O painel mostra uma secção por plugin. Um plugin novo não precisa de mudanças no servidor: aparece com o primeiro relatório. Os totais (`totals`) são até 30 números com os nomes que o plugin escolher.

## Instalar

1. Copie esta pasta para o servidor, por exemplo para `/var/www/plugin-statistics`.
2. Crie a base de dados, com `sudo mariadb`:

   ```sql
   CREATE DATABASE plugin_statistics CHARACTER SET utf8mb4;
   CREATE USER 'plugin_statistics'@'localhost' IDENTIFIED BY 'uma palavra-passe longa';
   GRANT SELECT, INSERT, UPDATE, DELETE ON plugin_statistics.* TO 'plugin_statistics'@'localhost';
   ```

3. Crie as tabelas: `sudo mariadb plugin_statistics < schema.sql`
4. Copie `config.sample.php` para `config.php` e preencha-o. Dê-lhe permissões para só o PHP o ler: `chown root:www-data config.php && chmod 640 config.php`
5. Ligue o endereço `/plugins/receiver/` à pasta **`public`**, dentro do site HTTPS que já existe. Não copie a pasta toda para dentro do site: a pasta de cima tem as palavras-passe.

   **Apache**, dentro do `<VirtualHost *:443>`:

   ```apache
   Alias /plugins/receiver /var/www/plugin-statistics/public
   <Directory /var/www/plugin-statistics/public>
       Require all granted
       DirectoryIndex index.php
       CGIPassAuth On
   </Directory>
   ```

   Depois: `sudo apachectl configtest && sudo systemctl reload apache2`

   **Nginx**, dentro do `server` com `listen 443`:

   ```nginx
   location ^~ /plugins/receiver/ {
       alias /var/www/plugin-statistics/public/;
       index index.php;
       location ~ \.php$ {
           include fastcgi_params;
           fastcgi_param SCRIPT_FILENAME $request_filename;
           fastcgi_pass unix:/run/php/php-fpm.sock;
       }
   }
   ```

   Depois: `sudo nginx -t && sudo systemctl reload nginx`

## Confirmar

- `curl -i https://sammu.freeboxos.fr/plugins/receiver/` deve responder `405`. Se responder `404`, o endereço não está ligado à pasta.
- `https://sammu.freeboxos.fr/plugins/receiver/panel.php` deve pedir a palavra-passe (o nome de utilizador pode ser qualquer um).

O endereço está em `ENDPOINT`, em `includes/class-fictop-usage-statistics.php`, e acaba em `/`. Se o mudar, os sites só passam a usar o novo quando atualizarem o plugin.

## A saber

- Qualquer pessoa pode enviar um relatório falso, porque o plugin é público e não pode guardar um segredo. Desconfie de números estranhos.
- O registo de acessos do servidor web guarda o IP de quem envia. Apague-o ao fim de pouco tempo (o Debian guarda 14 dias por defeito).
