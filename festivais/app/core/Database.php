<?php
/** Ligação PDO única (criada no primeiro uso). */
class Database
{
    private static $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            // O PHP 8.4 passou a constante para Pdo\Mysql e o 8.5 avisa se se usar o nome antigo.
            // Usa-se a nova quando existe e a antiga nos PHP mais velhos (servidor).
            $initCommand = class_exists('Pdo\\Mysql')
                ? constant('Pdo\\Mysql::ATTR_INIT_COMMAND')
                : constant('PDO::MYSQL_ATTR_INIT_COMMAND');
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                // mesma collation das tabelas (evita o erro 1267)
                $initCommand                 => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
            ]);
            // NOW() da base de dados no mesmo fuso horário do PHP
            $desvio = (new DateTime('now', new DateTimeZone(APP_TIMEZONE)))->format('P');
            self::$pdo->exec("SET time_zone = '$desvio'");
        }
        return self::$pdo;
    }
}
