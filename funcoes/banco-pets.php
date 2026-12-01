<?php
// banco-pets.php: todo o SQL da tabela pet fica aqui.

// READ: lista de pets com o nome do tutor (busca por pet, espécie, raça ou tutor)
function listarPets($pdo, $busca = '') {
    $consulta = $pdo->prepare(
        'SELECT p.*, t.nome AS tutor_nome
         FROM pet p
         JOIN tutor t ON t.id = p.tutor_id
         WHERE p.nome LIKE ? OR p.especie LIKE ? OR p.raca LIKE ? OR t.nome LIKE ?
         ORDER BY p.nome'
    );
    $termo = '%' . $busca . '%';
    $consulta->execute([$termo, $termo, $termo, $termo]);
    return $consulta->fetchAll();
}

// READ: um pet só. Devolve o array ou false se o id não existir
function buscarPet($pdo, $id) {
    $consulta = $pdo->prepare(
        'SELECT p.*, t.nome AS tutor_nome FROM pet p JOIN tutor t ON t.id = p.tutor_id WHERE p.id = ?'
    );
    $consulta->execute([$id]);
    return $consulta->fetch();
}

// CREATE: devolve o id do novo pet
function criarPet($pdo, $dados) {
    $inserir = $pdo->prepare(
        'INSERT INTO pet (nome, especie, raca, sexo, nascimento, peso, cor, observacoes, foto, tutor_id)
         VALUES (:nome, :especie, :raca, :sexo, :nascimento, :peso, :cor, :observacoes, :foto, :tutor_id)'
    );
    $inserir->execute([
        ':nome'        => $dados['nome'],
        ':especie'     => $dados['especie'],
        ':raca'        => $dados['raca'],
        ':sexo'        => $dados['sexo'],
        ':nascimento'  => $dados['nascimento'],
        ':peso'        => $dados['peso'],
        ':cor'         => $dados['cor'],
        ':observacoes' => $dados['observacoes'],
        ':foto'        => $dados['foto'],
        ':tutor_id'    => $dados['tutor_id']
    ]);
    return $pdo->lastInsertId();
}

// UPDATE: troca os dados do pet (inclusive o nome do arquivo da foto)
function atualizarPet($pdo, $id, $dados) {
    $atualizar = $pdo->prepare(
        'UPDATE pet
         SET nome = :nome, especie = :especie, raca = :raca, sexo = :sexo, nascimento = :nascimento,
             peso = :peso, cor = :cor, observacoes = :observacoes, foto = :foto, tutor_id = :tutor_id
         WHERE id = :id'
    );
    $atualizar->execute([
        ':nome'        => $dados['nome'],
        ':especie'     => $dados['especie'],
        ':raca'        => $dados['raca'],
        ':sexo'        => $dados['sexo'],
        ':nascimento'  => $dados['nascimento'],
        ':peso'        => $dados['peso'],
        ':cor'         => $dados['cor'],
        ':observacoes' => $dados['observacoes'],
        ':foto'        => $dados['foto'],
        ':tutor_id'    => $dados['tutor_id'],
        ':id'          => $id
    ]);
}

// DELETE: devolve false se o pet tem consultas (o histórico precisa ficar guardado)
function excluirPet($pdo, $id) {
    try {
        $excluir = $pdo->prepare('DELETE FROM pet WHERE id = ?');
        $excluir->execute([$id]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            return false;
        }
        throw $e;
    }
}
