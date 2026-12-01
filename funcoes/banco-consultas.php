<?php
// banco-consultas.php: todo o SQL da tabela consulta fica aqui.

const STATUS_CONSULTA = ['Agendada', 'Confirmada', 'Em atendimento', 'Concluída', 'Cancelada'];

// Horários de atendimento: de 08:00 às 17:30, de 30 em 30 minutos.
function horariosDisponiveis() {
    $horarios = [];
    for ($h = 8; $h <= 17; $h++) {
        $horarios[] = sprintf('%02d:00', $h);
        $horarios[] = sprintf('%02d:30', $h);
    }
    return $horarios;
}

// READ: lista de consultas com os nomes de pet, tutor e veterinário.
// $filtros pode ter: q (texto), status, data e pet_id.
function listarConsultas($pdo, $filtros = []) {
    $sql = 'SELECT c.*, p.nome AS pet_nome, p.foto AS pet_foto, t.nome AS tutor_nome, v.nome AS vet_nome
            FROM consulta c
            JOIN pet p ON p.id = c.pet_id
            JOIN tutor t ON t.id = c.tutor_id
            JOIN veterinario v ON v.id = c.veterinario_id
            WHERE (p.nome LIKE ? OR t.nome LIKE ? OR v.nome LIKE ? OR c.descricao LIKE ?)';
    $termo  = '%' . ($filtros['q'] ?? '') . '%';
    $params = [$termo, $termo, $termo, $termo];

    if (!empty($filtros['status'])) {
        $sql .= ' AND c.status = ?';
        $params[] = $filtros['status'];
    }
    if (!empty($filtros['data'])) {
        $sql .= ' AND c.data_consulta = ?';
        $params[] = $filtros['data'];
    }
    if (!empty($filtros['pet_id'])) {
        $sql .= ' AND c.pet_id = ?';
        $params[] = (int)$filtros['pet_id'];
    }

    $sql .= ' ORDER BY c.data_consulta DESC, c.horario DESC';
    $consulta = $pdo->prepare($sql);
    $consulta->execute($params);
    return $consulta->fetchAll();
}

// READ: uma consulta só. Devolve o array ou false se o id não existir
function buscarConsulta($pdo, $id) {
    $consulta = $pdo->prepare('SELECT * FROM consulta WHERE id = ?');
    $consulta->execute([$id]);
    return $consulta->fetch();
}

// Regra de negócio: o veterinário não pode ter duas consultas no mesmo dia e horário.
// Consultas canceladas não contam. $ignorarId serve para não conflitar com ela mesma na edição.
function existeConflito($pdo, $vetId, $data, $horario, $ignorarId = 0) {
    $consulta = $pdo->prepare(
        "SELECT COUNT(*) FROM consulta
         WHERE veterinario_id = ? AND data_consulta = ? AND horario = ?
           AND status <> 'Cancelada' AND id <> ?"
    );
    $consulta->execute([$vetId, $data, $horario, $ignorarId]);
    return $consulta->fetchColumn() > 0;
}

// CREATE: devolve o id da nova consulta
function criarConsulta($pdo, $dados) {
    $inserir = $pdo->prepare(
        'INSERT INTO consulta (tutor_id, pet_id, veterinario_id, data_consulta, horario, descricao, observacoes, status)
         VALUES (:tutor_id, :pet_id, :veterinario_id, :data_consulta, :horario, :descricao, :observacoes, :status)'
    );
    $inserir->execute([
        ':tutor_id'       => $dados['tutor_id'],
        ':pet_id'         => $dados['pet_id'],
        ':veterinario_id' => $dados['veterinario_id'],
        ':data_consulta'  => $dados['data_consulta'],
        ':horario'        => $dados['horario'],
        ':descricao'      => $dados['descricao'],
        ':observacoes'    => $dados['observacoes'],
        ':status'         => $dados['status']
    ]);
    return $pdo->lastInsertId();
}

// UPDATE: troca os dados da consulta
function atualizarConsulta($pdo, $id, $dados) {
    $atualizar = $pdo->prepare(
        'UPDATE consulta
         SET tutor_id = :tutor_id, pet_id = :pet_id, veterinario_id = :veterinario_id,
             data_consulta = :data_consulta, horario = :horario, descricao = :descricao,
             observacoes = :observacoes, status = :status
         WHERE id = :id'
    );
    $atualizar->execute([
        ':tutor_id'       => $dados['tutor_id'],
        ':pet_id'         => $dados['pet_id'],
        ':veterinario_id' => $dados['veterinario_id'],
        ':data_consulta'  => $dados['data_consulta'],
        ':horario'        => $dados['horario'],
        ':descricao'      => $dados['descricao'],
        ':observacoes'    => $dados['observacoes'],
        ':status'         => $dados['status'],
        ':id'             => $id
    ]);
}

// CANCELAR: a consulta não é apagada, só muda de status (assim o histórico do pet continua completo)
function cancelarConsulta($pdo, $id) {
    $cancelar = $pdo->prepare("UPDATE consulta SET status = 'Cancelada' WHERE id = ?");
    $cancelar->execute([$id]);
}
