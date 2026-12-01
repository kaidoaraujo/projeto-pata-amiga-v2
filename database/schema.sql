-- Banco de dados da Pata Amiga (SQLite)

CREATE TABLE IF NOT EXISTS usuarios (
    id INTEGER PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS tutor (
    id INTEGER PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    cpf VARCHAR(14) NOT NULL UNIQUE,
    telefone VARCHAR(20) NOT NULL,
    email VARCHAR(150) NOT NULL,
    endereco VARCHAR(200),
    data_cadastro DATE NOT NULL
);

CREATE TABLE IF NOT EXISTS veterinario (
    id INTEGER PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    crmv VARCHAR(20) NOT NULL UNIQUE,
    especialidade VARCHAR(80) NOT NULL,
    telefone VARCHAR(20),
    email VARCHAR(150) NOT NULL,
    situacao VARCHAR(10) NOT NULL DEFAULT 'Ativo' CHECK (situacao IN ('Ativo', 'Inativo'))
);

-- Um tutor pode ter vários pets; cada pet pertence a um único tutor.
CREATE TABLE IF NOT EXISTS pet (
    id INTEGER PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    especie VARCHAR(40) NOT NULL,
    raca VARCHAR(60),
    sexo VARCHAR(10) NOT NULL CHECK (sexo IN ('Macho', 'Fêmea')),
    nascimento DATE,
    peso REAL CHECK (peso IS NULL OR peso >= 0),
    cor VARCHAR(40),
    observacoes VARCHAR(500),
    foto VARCHAR(100),
    tutor_id INTEGER NOT NULL,
    FOREIGN KEY (tutor_id) REFERENCES tutor(id) ON DELETE RESTRICT
);

-- A consulta liga tutor, pet e veterinário. O histórico do pet é a lista das suas consultas.
CREATE TABLE IF NOT EXISTS consulta (
    id INTEGER PRIMARY KEY,
    tutor_id INTEGER NOT NULL,
    pet_id INTEGER NOT NULL,
    veterinario_id INTEGER NOT NULL,
    data_consulta DATE NOT NULL,
    horario VARCHAR(5) NOT NULL,
    descricao VARCHAR(200) NOT NULL,
    observacoes VARCHAR(500),
    status VARCHAR(20) NOT NULL DEFAULT 'Agendada'
        CHECK (status IN ('Agendada', 'Confirmada', 'Em atendimento', 'Concluída', 'Cancelada')),
    valor NUMERIC NOT NULL DEFAULT 0 CHECK (valor >= 0),
    situacao_pagamento VARCHAR(10) NOT NULL DEFAULT 'Pendente' CHECK (situacao_pagamento IN ('Pago', 'Pendente')),
    FOREIGN KEY (tutor_id) REFERENCES tutor(id) ON DELETE RESTRICT,
    FOREIGN KEY (pet_id) REFERENCES pet(id) ON DELETE RESTRICT,
    FOREIGN KEY (veterinario_id) REFERENCES veterinario(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_consulta_data ON consulta (data_consulta, horario);
CREATE INDEX IF NOT EXISTS idx_consulta_pet ON consulta (pet_id);

-- Mensagens enviadas pelo formulário da landing page.
CREATE TABLE IF NOT EXISTS contato (
    id INTEGER PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telefone VARCHAR(20),
    assunto VARCHAR(60) NOT NULL,
    mensagem VARCHAR(1000) NOT NULL,
    data_envio DATETIME NOT NULL
);

-- Extensões de gestão clínica (também aplicadas idempotentemente por config/migrar.php).
CREATE TABLE IF NOT EXISTS pagamentos (id INTEGER PRIMARY KEY, consulta_id INTEGER NOT NULL, data_pagamento DATE NOT NULL, valor NUMERIC NOT NULL CHECK(valor > 0), forma VARCHAR(40) NOT NULL, observacoes VARCHAR(500), situacao VARCHAR(10) NOT NULL DEFAULT 'Pago' CHECK(situacao IN ('Pago','Pendente')), FOREIGN KEY(consulta_id) REFERENCES consulta(id) ON DELETE RESTRICT);
CREATE TABLE IF NOT EXISTS despesas (id INTEGER PRIMARY KEY, data_despesa DATE NOT NULL, descricao VARCHAR(180) NOT NULL, categoria VARCHAR(80) NOT NULL, valor NUMERIC NOT NULL CHECK(valor > 0), observacoes VARCHAR(500));
CREATE TABLE IF NOT EXISTS prontuarios (id INTEGER PRIMARY KEY, pet_id INTEGER NOT NULL, veterinario_id INTEGER NOT NULL, consulta_id INTEGER, data_atendimento DATE NOT NULL, diagnostico VARCHAR(2000) NOT NULL, medicamentos VARCHAR(2000), observacoes VARCHAR(4000), FOREIGN KEY(pet_id) REFERENCES pet(id) ON DELETE RESTRICT, FOREIGN KEY(veterinario_id) REFERENCES veterinario(id) ON DELETE RESTRICT, FOREIGN KEY(consulta_id) REFERENCES consulta(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS medicamentos (id INTEGER PRIMARY KEY, nome VARCHAR(160) NOT NULL, principio_ativo VARCHAR(160), unidade VARCHAR(40) NOT NULL, quantidade NUMERIC NOT NULL DEFAULT 0 CHECK(quantidade >= 0), quantidade_minima NUMERIC NOT NULL DEFAULT 0 CHECK(quantidade_minima >= 0), observacoes VARCHAR(1000));
CREATE TABLE IF NOT EXISTS movimentacoes (id INTEGER PRIMARY KEY, medicamento_id INTEGER NOT NULL, tipo VARCHAR(10) NOT NULL CHECK(tipo IN ('Entrada','Saída')), quantidade NUMERIC NOT NULL CHECK(quantidade > 0), data_movimentacao DATE NOT NULL, motivo VARCHAR(300), FOREIGN KEY(medicamento_id) REFERENCES medicamentos(id) ON DELETE RESTRICT);
CREATE INDEX IF NOT EXISTS idx_pagamentos_data ON pagamentos(data_pagamento);
CREATE INDEX IF NOT EXISTS idx_prontuarios_pet ON prontuarios(pet_id, data_atendimento);
CREATE INDEX IF NOT EXISTS idx_movimentacoes_data ON movimentacoes(data_movimentacao);
