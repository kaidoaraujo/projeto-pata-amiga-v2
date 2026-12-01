-- Dados 100% fictícios para demonstração.

INSERT INTO veterinario (nome, crmv, especialidade, telefone, email, situacao) VALUES
 ('Dra. Helena Duarte', 'CRMV-SP 10001', 'Clínica geral', '(11) 94000-0001', 'helena@pataamiga.com', 'Ativo'),
 ('Dr. Marcos Ribeiro', 'CRMV-SP 10002', 'Cirurgia', '(11) 94000-0002', 'marcos@pataamiga.com', 'Ativo'),
 ('Dra. Camila Torres', 'CRMV-SP 10003', 'Dermatologia', '(11) 94000-0003', 'camila@pataamiga.com', 'Ativo'),
 ('Dr. Paulo Nunes', 'CRMV-SP 10004', 'Ortopedia', '(11) 94000-0004', 'paulo@pataamiga.com', 'Inativo');

INSERT INTO tutor (nome, cpf, telefone, email, endereco, data_cadastro) VALUES
 ('Ana Oliveira', '111.111.111-11', '(11) 99999-0001', 'ana@email.com', 'Rua das Flores, 10 - Cajamar/SP', date('now', '-60 day')),
 ('Bruno Souza', '222.222.222-22', '(11) 99999-0002', 'bruno@email.com', 'Rua dos Ipês, 25 - Cajamar/SP', date('now', '-40 day')),
 ('Carla Lima', '333.333.333-33', '(11) 99999-0003', 'carla@email.com', 'Av. Central, 300 - Cajamar/SP', date('now', '-20 day')),
 ('Diego Martins', '444.444.444-44', '(11) 99999-0004', 'diego@email.com', 'Rua do Sol, 77 - Cajamar/SP', date('now', '-5 day'));

INSERT INTO pet (nome, especie, raca, sexo, nascimento, peso, cor, observacoes, foto, tutor_id) VALUES
 ('Thor', 'Cachorro', 'Golden Retriever', 'Macho', '2021-03-12', 28.5, 'Dourado', 'Alergia a frango.', NULL, 1),
 ('Mia', 'Gato', 'SRD', 'Fêmea', '2020-07-05', 4.2, 'Cinza', NULL, NULL, 1),
 ('Bob', 'Cachorro', 'Pug', 'Macho', '2019-11-20', 9.8, 'Caramelo', 'Faz acompanhamento de peso.', NULL, 2),
 ('Luna', 'Gato', 'Siamês', 'Fêmea', '2022-01-15', 3.9, 'Creme', NULL, NULL, 3),
 ('Pipoca', 'Coelho', 'Mini Lion', 'Fêmea', '2023-05-01', 1.6, 'Branco', 'Primeira consulta na clínica.', NULL, 4);

INSERT INTO consulta (tutor_id, pet_id, veterinario_id, data_consulta, horario, descricao, observacoes, status) VALUES
 (1, 1, 1, date('now', '-30 day'), '09:00', 'Vacinação anual', 'Aplicada a V10.', 'Concluída'),
 (2, 3, 2, date('now', '-10 day'), '14:30', 'Avaliação cirúrgica', NULL, 'Concluída'),
 (1, 2, 1, date('now'), '10:00', 'Check-up geral', NULL, 'Confirmada'),
 (3, 4, 3, date('now', '+1 day'), '15:00', 'Coceira e queda de pelo', NULL, 'Agendada'),
 (4, 5, 1, date('now', '+3 day'), '11:00', 'Primeira consulta', 'Trazer carteirinha, se tiver.', 'Agendada');
