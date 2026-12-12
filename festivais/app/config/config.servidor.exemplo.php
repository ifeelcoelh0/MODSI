<?php
/**
 * Configuração para o SERVIDOR DO ISEP.
 * No servidor: copiar para app/config/config.php e escrever a palavra-passe.
 * Não pôr este ficheiro com a palavra-passe no Git.
 */

// Base de dados (os mesmos dados de acesso do phpmyadmin.dee.isep.ipp.pt)
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'NOME-DA-BASE');     // nome da base de dados do grupo (coluna da esquerda no phpMyAdmin)
define('DB_USER', 'UTILIZADOR');       // utilizador do phpMyAdmin
define('DB_PASS', 'ESCREVER-AQUI');    // palavra-passe do phpMyAdmin

// true só enquanto se testa a instalação (mostra os erros no ecrã); depois false
define('APP_DEBUG', true);

define('APP_TIMEZONE', 'Europe/Lisbon');
