<?php
// instalar.php: cria as tabelas (schema.sql), carrega dados de exemplo e o usuário administrador.
function instalarBanco($pdo) {
    $pasta = __DIR__ . '/../database';

    $pdo->exec(file_get_contents($pasta . '/schema.sql'));

    // Em produção, use credenciais fornecidas por variáveis de ambiente.
    $emailAdmin = getenv('PATA_AMIGA_ADMIN_EMAIL') ?: 'admin@pataamiga.com';
    $senhaAdmin = getenv('PATA_AMIGA_ADMIN_PASSWORD') ?: 'admin123';
    $inserir = $pdo->prepare('INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?)');
    $inserir->execute(['Administrador', $emailAdmin, password_hash($senhaAdmin, PASSWORD_DEFAULT)]);

    // Dados fictícios para a demonstração.
    $pdo->exec(file_get_contents($pasta . '/dados-exemplo.sql'));
}
