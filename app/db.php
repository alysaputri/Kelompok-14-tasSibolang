<?php

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = config('database');
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);
    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], $options);
    } catch (PDOException $e) {
        $unknownDb = (int) $e->getCode() === 1049 || stripos($e->getMessage(), 'Unknown database') !== false;
        if (!$unknownDb) {
            throw $e;
        }
        install_database();
        $pdo = new PDO($dsn, $c['user'], $c['pass'], $options);
    }
    return $pdo;
}

function install_database(): void
{
    $c = config('database');
    $name = str_replace('`', '', $c['name']);
    $server = new PDO(sprintf('mysql:host=%s;port=%s;charset=%s', $c['host'], $c['port'], $c['charset']), $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $server->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $server->exec("USE `$name`");

    $sql = file_get_contents(BASE_PATH . '/database/sibolangtim.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', (string) $sql);
    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement === '' || preg_match('/^(CREATE DATABASE|USE)\b/i', $statement)) {
            continue;
        }
        $server->exec($statement);
    }
}

function q(string $sql, array $params = []): PDOStatement
{
    static $retried = false;
    try {
        $st = db()->prepare($sql);
        $st->execute($params);
        return $st;
    } catch (PDOException $e) {

        if (!$retried && (int) ($e->errorInfo[1] ?? 0) === 1146) {
            $retried = true;
            install_database();
            $st = db()->prepare($sql);
            $st->execute($params);
            return $st;
        }
        throw $e;
    }
}
