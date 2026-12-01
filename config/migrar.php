<?php
// Migrações idempotentes: executadas a cada abertura, sem recriar ou apagar registros.
function migrarBanco(PDO $pdo): void {
    $colunas = $pdo->query('PRAGMA table_info(consulta)')->fetchAll(PDO::FETCH_ASSOC);
    if ($colunas && !in_array('valor', array_column($colunas, 'name'), true)) {
        $pdo->exec('ALTER TABLE consulta ADD COLUMN valor NUMERIC NOT NULL DEFAULT 0 CHECK (valor >= 0)');
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS pagamentos (
        id INTEGER PRIMARY KEY, consulta_id INTEGER NOT NULL, data_pagamento DATE NOT NULL,
        valor NUMERIC NOT NULL CHECK(valor > 0), forma VARCHAR(40) NOT NULL,
        observacoes VARCHAR(500), situacao VARCHAR(10) NOT NULL DEFAULT 'Pago' CHECK(situacao IN ('Pago','Pendente')),
        FOREIGN KEY(consulta_id) REFERENCES consulta(id) ON DELETE RESTRICT
    )");
    $colunasPagamento = $pdo->query('PRAGMA table_info(pagamentos)')->fetchAll(PDO::FETCH_ASSOC);
    if ($colunasPagamento && !in_array('situacao', array_column($colunasPagamento, 'name'), true)) {
        $pdo->exec("ALTER TABLE pagamentos ADD COLUMN situacao VARCHAR(10) NOT NULL DEFAULT 'Pago' CHECK(situacao IN ('Pago','Pendente'))");
    }
    $colunasConsulta = $pdo->query('PRAGMA table_info(consulta)')->fetchAll(PDO::FETCH_ASSOC);
    if ($colunasConsulta && !in_array('situacao_pagamento', array_column($colunasConsulta, 'name'), true)) {
        $pdo->exec("ALTER TABLE consulta ADD COLUMN situacao_pagamento VARCHAR(10) NOT NULL DEFAULT 'Pendente' CHECK(situacao_pagamento IN ('Pago','Pendente'))");
        $pdo->exec("UPDATE consulta SET situacao_pagamento = CASE WHEN valor > 0 AND valor <= COALESCE((SELECT SUM(valor) FROM pagamentos WHERE pagamentos.consulta_id = consulta.id AND pagamentos.situacao = 'Pago'), 0) + 0.00001 THEN 'Pago' ELSE 'Pendente' END");
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS despesas (
        id INTEGER PRIMARY KEY, data_despesa DATE NOT NULL, descricao VARCHAR(180) NOT NULL,
        categoria VARCHAR(80) NOT NULL, valor NUMERIC NOT NULL CHECK(valor > 0), observacoes VARCHAR(500)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS prontuarios (
        id INTEGER PRIMARY KEY, pet_id INTEGER NOT NULL, veterinario_id INTEGER NOT NULL, consulta_id INTEGER,
        data_atendimento DATE NOT NULL, diagnostico VARCHAR(2000) NOT NULL, medicamentos VARCHAR(2000), observacoes VARCHAR(4000),
        FOREIGN KEY(pet_id) REFERENCES pet(id) ON DELETE RESTRICT,
        FOREIGN KEY(veterinario_id) REFERENCES veterinario(id) ON DELETE RESTRICT,
        FOREIGN KEY(consulta_id) REFERENCES consulta(id) ON DELETE SET NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS medicamentos (
        id INTEGER PRIMARY KEY, nome VARCHAR(160) NOT NULL, principio_ativo VARCHAR(160), unidade VARCHAR(40) NOT NULL,
        quantidade NUMERIC NOT NULL DEFAULT 0 CHECK(quantidade >= 0), quantidade_minima NUMERIC NOT NULL DEFAULT 0 CHECK(quantidade_minima >= 0),
        observacoes VARCHAR(1000)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS movimentacoes (
        id INTEGER PRIMARY KEY, medicamento_id INTEGER NOT NULL, tipo VARCHAR(10) NOT NULL CHECK(tipo IN ('Entrada','Saída')),
        quantidade NUMERIC NOT NULL CHECK(quantidade > 0), data_movimentacao DATE NOT NULL, motivo VARCHAR(300),
        FOREIGN KEY(medicamento_id) REFERENCES medicamentos(id) ON DELETE RESTRICT
    )");
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_pagamentos_data ON pagamentos(data_pagamento)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_prontuarios_pet ON prontuarios(pet_id, data_atendimento)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_movimentacoes_data ON movimentacoes(data_movimentacao)');
}
