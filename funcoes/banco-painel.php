<?php
// banco-painel.php: números e listas da tela inicial do sistema.

function resumoPainel($pdo) {
    $hoje = $pdo->prepare("SELECT COUNT(*) FROM consulta WHERE data_consulta = ? AND status <> 'Cancelada'");
    $hoje->execute([date('Y-m-d')]);

    return [
        'tutores'       => $pdo->query('SELECT COUNT(*) FROM tutor')->fetchColumn(),
        'pets'          => $pdo->query('SELECT COUNT(*) FROM pet')->fetchColumn(),
        'veterinarios'  => $pdo->query("SELECT COUNT(*) FROM veterinario WHERE situacao = 'Ativo'")->fetchColumn(),
        'consultasHoje' => $hoje->fetchColumn(),
    ];
}

// Próximas consultas ainda em aberto, da mais próxima para a mais distante.
function proximasConsultas($pdo, $limite = 8) {
    $consulta = $pdo->prepare(
        "SELECT c.*, p.nome AS pet_nome, t.nome AS tutor_nome, v.nome AS vet_nome
         FROM consulta c
         JOIN pet p ON p.id = c.pet_id
         JOIN tutor t ON t.id = c.tutor_id
         JOIN veterinario v ON v.id = c.veterinario_id
         WHERE c.data_consulta >= ? AND c.status IN ('Agendada', 'Confirmada', 'Em atendimento')
         ORDER BY c.data_consulta, c.horario
         LIMIT " . (int)$limite
    );
    $consulta->execute([date('Y-m-d')]);
    return $consulta->fetchAll();
}
