<?php
// util.php: funções pequenas usadas em várias telas.

// Escapa texto antes de mostrar no HTML (evita que alguém injete código na página).
function e($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

// 2026-11-10 -> 10/11/2026
function formatarData($data) {
    if (!$data) {
        return '-';
    }
    $t = strtotime($data);
    return $t ? date('d/m/Y', $t) : '-';
}

// Confere se o texto é uma data real no formato AAAA-MM-DD.
function dataValida($data) {
    $d = DateTime::createFromFormat('Y-m-d', $data);
    return $d && $d->format('Y-m-d') === $data;
}

// Aceita o CPF com ou sem pontos e devolve no formato 000.000.000-00 (ou false).
// Os CPFs do projeto são fictícios, então só conferimos os 11 dígitos.
function normalizarCpf($cpf) {
    $n = preg_replace('/\D/', '', $cpf);
    if (strlen($n) !== 11) {
        return false;
    }
    return substr($n, 0, 3) . '.' . substr($n, 3, 3) . '.' . substr($n, 6, 3) . '-' . substr($n, 9, 2);
}

// Aceita telefone com 10 ou 11 dígitos e devolve formatado (ou false).
function normalizarTelefone($tel) {
    $n = preg_replace('/\D/', '', $tel);
    if (strlen($n) === 11) {
        return '(' . substr($n, 0, 2) . ') ' . substr($n, 2, 5) . '-' . substr($n, 7, 4);
    }
    if (strlen($n) === 10) {
        return '(' . substr($n, 0, 2) . ') ' . substr($n, 2, 4) . '-' . substr($n, 6, 4);
    }
    return false;
}

// Mostra a idade do pet em texto ("2 anos", "5 meses").
function calcularIdade($nascimento) {
    if (!$nascimento || !dataValida($nascimento)) {
        return '-';
    }
    $diff = (new DateTime($nascimento))->diff(new DateTime('today'));
    if ($diff->y >= 1) {
        return $diff->y . ($diff->y == 1 ? ' ano' : ' anos');
    }
    if ($diff->m >= 1) {
        return $diff->m . ($diff->m == 1 ? ' mês' : ' meses');
    }
    return 'Recém-nascido';
}

// Monta a caixa vermelha com a lista de erros de validação.
function mostrarErros($erros) {
    if (!$erros) {
        return '';
    }
    $html = '<div class="alerta alerta-erro"><ul>';
    foreach ($erros as $erro) {
        $html .= '<li>' . e($erro) . '</li>';
    }
    return $html . '</ul></div>';
}

// Nome da classe CSS de cada status de consulta.
function classeStatus($status) {
    $mapa = [
        'Agendada'       => 'agendada',
        'Confirmada'     => 'confirmada',
        'Em atendimento' => 'atendimento',
        'Concluída'      => 'concluida',
        'Cancelada'      => 'cancelada',
    ];
    return 'selo-' . ($mapa[$status] ?? 'agendada');
}
