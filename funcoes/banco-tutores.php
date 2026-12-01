<?php
// banco-tutores.php: todo o SQL da tabela tutor fica aqui.
// Os dados do tutor viajam num array ($dados): cada valor é achado pelo nome da chave.

// READ: lista de tutores (com busca por nome, CPF, telefone ou e-mail)
function listarTutores($pdo, $busca = '') {
    $consulta = $pdo->prepare(
        'SELECT t.*, (SELECT COUNT(*) FROM pet WHERE pet.tutor_id = t.id) AS total_pets
         FROM tutor t
         WHERE t.nome LIKE ? OR t.cpf LIKE ? OR t.telefone LIKE ? OR t.email LIKE ?
         ORDER BY t.nome'
    );
    $termo = '%' . $busca . '%';
    $consulta->execute([$termo, $termo, $termo, $termo]);
    return $consulta->fetchAll();
}

// READ: um tutor só. Devolve o array ou false se o id não existir
function buscarTutor($pdo, $id) {
    $consulta = $pdo->prepare('SELECT * FROM tutor WHERE id = ?');
    $consulta->execute([$id]);
    return $consulta->fetch();
}

// CREATE: devolve true se gravou e false se o CPF já existe
function criarTutor($pdo, $dados) {
    try {
        $inserir = $pdo->prepare(
            'INSERT INTO tutor (nome, cpf, telefone, email, endereco, data_cadastro)
             VALUES (:nome, :cpf, :telefone, :email, :endereco, :data_cadastro)'
        );
        $inserir->execute([
            ':nome'          => $dados['nome'],
            ':cpf'           => $dados['cpf'],
            ':telefone'      => $dados['telefone'],
            ':email'         => $dados['email'],
            ':endereco'      => $dados['endereco'],
            ':data_cadastro' => date('Y-m-d')
        ]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            return false;
        }
        throw $e;
    }
}

// UPDATE: devolve false se o CPF já é de outro tutor
function atualizarTutor($pdo, $id, $dados) {
    try {
        $atualizar = $pdo->prepare(
            'UPDATE tutor
             SET nome = :nome, cpf = :cpf, telefone = :telefone, email = :email, endereco = :endereco
             WHERE id = :id'
        );
        $atualizar->execute([
            ':nome'     => $dados['nome'],
            ':cpf'      => $dados['cpf'],
            ':telefone' => $dados['telefone'],
            ':email'    => $dados['email'],
            ':endereco' => $dados['endereco'],
            ':id'       => $id
        ]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            return false;
        }
        throw $e;
    }
}

// DELETE: devolve false se o tutor tem pets (o banco não deixa apagar)
function excluirTutor($pdo, $id) {
    try {
        $excluir = $pdo->prepare('DELETE FROM tutor WHERE id = ?');
        $excluir->execute([$id]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            return false;
        }
        throw $e;
    }
}
