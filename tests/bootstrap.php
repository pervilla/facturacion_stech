<?php

/**
 * Bootstrap de PHPUnit.
 *
 * La base del sistema es legacy: su esquema completo (79 tablas) vive en un dump
 * y las migraciones de Laravel solo agregan cambios incrementales. Para que la
 * suite pueda usar DatabaseTransactions se carga una sola vez un esquema base
 * (sin datos, todo InnoDB) en la BD de pruebas configurada en phpunit.xml.
 */

require __DIR__.'/../vendor/autoload.php';

(static function () {
    $projectRoot = dirname(__DIR__);
    $phpunitXml = $projectRoot.'/phpunit.xml';

    $dbName = 'facturador_frank_test';
    if (is_file($phpunitXml)) {
        $xml = @simplexml_load_file($phpunitXml);
        if ($xml && isset($xml->php->env)) {
            foreach ($xml->php->env as $env) {
                if ((string) $env['name'] === 'DB_DATABASE' && (string) $env['value'] !== '') {
                    $dbName = (string) $env['value'];
                }
            }
        }
    }

    // Salvaguarda: nunca cargar el esquema sobre una BD que no sea de pruebas.
    if (stripos($dbName, 'test') === false) {
        fwrite(STDERR, "[tests] ABORTADO: DB_DATABASE '{$dbName}' no parece una base de pruebas.\n");
        exit(1);
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $user = getenv('DB_USERNAME') ?: 'root';
    $pass = getenv('DB_PASSWORD');
    $pass = $pass === false ? '' : $pass;

    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $tablaBase = $pdo->query("SHOW TABLES LIKE 'comprobantes'")->fetchColumn();
        if ($tablaBase) {
            return; // El esquema base ya esta cargado.
        }

        $sql = file_get_contents(__DIR__.'/fixtures/schema_base.sql');
        $statements = preg_split('/;\s*(?:\r?\n)/', $sql);
        $ejecutados = 0;

        // Las tablas se crean en orden alfabético; desactivar FK durante la carga.
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($statements as $statement) {
                $statement = preg_replace('/^\s*--.*$/m', '', $statement);
                $statement = trim($statement);
                if ($statement === '') {
                    continue;
                }
                $pdo->exec($statement);
                $ejecutados++;
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }

        echo "[tests] Esquema base cargado en '{$dbName}' ({$ejecutados} sentencias).\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "[tests] No se pudo preparar la BD de pruebas '{$dbName}': ".$e->getMessage()."\n");
        exit(1);
    }
})();
