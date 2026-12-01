<?php
// banco-veterinarios.php: todo o SQL da tabela veterinario fica aqui.

// READ: lista de veterinários (com busca por nome, CRMV ou especialidade)
function listarVeterinarios($pdo, $busca = '') {
    $consulta = $pdo->prepare(
        'SELECT * FROM veterinario
         WHERE nome LIKE ? OR crmv LIKE ? OR especialidade LIKE ?
         ORDER BY nome'
    );
    $termo = '%' . $busca . '%';
    $consulta->execute([$termo, $termo, $termo]);
    return $consulta->fetchAll();
}

// READ: só os veterinários ativos (para o select do agendamento)
function listarVeterinariosAtivos($pdo) {
    return $pdo->query("SELECT id, nome, especialidade FROM veterinario WHERE situacao = 'Ativo' ORDER BY nome")->fetchAll();
}

// READ: um veterinário só. Devolve o array ou false se o id não existir
function buscarVeterinario($pdo, $id) {
    $consulta = $pdo->prepare('SELECT * FROM veterinario WHERE id = ?');
    $consulta->execute([$id]);
    return $consulta->fetch();
}

// CREATE: devolve true se gravou e false se o CRMV já existe
function criarVeterinario($pdo, $dados) {
    try {
        $inserir = $pdo->prepare(
            'INSERT INTO veterinario (nome, crmv, especialidade, telefone, email, situacao)
             VALUES (:nome, :crmv, :especialidade, :telefone, :email, :situacao)'
        );
        $inserir->execute([
            ':nome'          => $dados['nome'],
            ':crmv'          => $dados['crmv'],
            ':especialidade' => $dados['especialidade'],
            ':telefone'      => $dados['telefone'],
            ':email'         => $dados['email'],
            ':situacao'      => $dados['situacao']
        ]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            return false;
        }
        throw $e;
    }
}

// UPDATE: devolve false se o CRMV já é de outro veterinário
function atualizarVeterinario($pdo, $id, $dados) {
    try {
        $atualizar = $pdo->prepare(
            'UPDATE veterinario
             SET nome = :nome, crmv = :crmv, especialidade = :especialidade,
                 telefone = :telefone, email = :email, situacao = :situacao
             WHERE id = :id'
        );
        $atualizar->execute([
            ':nome'          => $dados['nome'],
            ':crmv'          => $dados['crmv'],
            ':especialidade' => $dados['especialidade'],
            ':telefone'      => $dados['telefone'],
            ':email'         => $dados['email'],
            ':situacao'      => $dados['situacao'],
            ':id'            => $id
        ]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            return false;
        }
        throw $e;
    }
}

// DELETE: devolve false se o veterinário já tem consultas (nesse caso, basta deixá-lo Inativo)
function excluirVeterinario($pdo, $id) {
    try {
        $excluir = $pdo->prepare('DELETE FROM veterinario WHERE id = ?');
        $excluir->execute([$id]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            return false;
        }
        throw $e;
    }
}
