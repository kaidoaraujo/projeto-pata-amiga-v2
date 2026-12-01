<?php
// conexao.php: abre o banco SQLite e, na primeira execução, cria as tabelas sozinho.
// Usa sempre a pasta "database" em minúsculas (no Linux/Render maiúsculas e minúsculas importam).
$pastaBanco = __DIR__ . '/../database';
$arquivo    = getenv('PATA_AMIGA_DB_PATH') ?: $pastaBanco . '/bdPataAmiga.db';
$pastaArquivo = dirname($arquivo);

if (!is_dir($pastaBanco)) {
    mkdir($pastaBanco, 0775, true);
}
if (!is_dir($pastaArquivo)) {
    mkdir($pastaArquivo, 0775, true);
}

$pdo = new PDO('sqlite:' . $arquivo);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');   // o SQLite só respeita chave estrangeira com isso

// Se a tabela de usuários ainda não existe, o banco é novo: cria estrutura e dados de exemplo.
$existe = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'usuarios'")->fetch();
if (!$existe) {
    require_once __DIR__ . '/instalar.php';
    instalarBanco($pdo);
}

require_once __DIR__ . '/migrar.php';
migrarBanco($pdo);
