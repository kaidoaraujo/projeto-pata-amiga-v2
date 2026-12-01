<?php
// banco-contatos.php: mensagens enviadas pelo formulário da landing page.

// CREATE: grava a mensagem do visitante
function criarContato($pdo, $dados) {
    $inserir = $pdo->prepare(
        'INSERT INTO contato (nome, email, telefone, assunto, mensagem, data_envio)
         VALUES (:nome, :email, :telefone, :assunto, :mensagem, :data_envio)'
    );
    $inserir->execute([
        ':nome'       => $dados['nome'],
        ':email'      => $dados['email'],
        ':telefone'   => $dados['telefone'],
        ':assunto'    => $dados['assunto'],
        ':mensagem'   => $dados['mensagem'],
        ':data_envio' => date('Y-m-d H:i:s')
    ]);
}

// READ: últimas mensagens recebidas
function listarContatos($pdo, $limite = 6) {
    return $pdo->query('SELECT * FROM contato ORDER BY id DESC LIMIT ' . (int)$limite)->fetchAll();
}
