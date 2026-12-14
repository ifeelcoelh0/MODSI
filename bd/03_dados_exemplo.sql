-- =====================================================================
--  Sistema de Gestão de Festivais — MODSI 2026/2027
--  03_dados_exemplo.sql : dados para demonstração
--  Executar depois de 02_vistas.sql (dentro da base de dados escolhida)
--
--  As datas são RELATIVAS ao dia em que o script é executado, para que
--  haja sempre: um festival a decorrer hoje (validação de entradas), um
--  festival futuro com inscrições abertas, um esgotado, um terminado,
--  um em rascunho e um desativado pelo Administrador.
--
--  Palavra-passe de TODAS as contas de demonstração:  Demo1234!
-- =====================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;   -- igual à collation das tabelas
SET @hoje = CURDATE();
SET @hash = '$2y$10$VD52LCoflMO4oZstlpPqWO7KtZXcxYSU2ifSQW8R5BqdfHnMk4qIy';

-- ---------------------------------------------------------------------
-- Perfis
-- ---------------------------------------------------------------------
INSERT INTO perfil (codigo, descricao) VALUES
  ('PARTICIPANTE', 'Participante'),
  ('ORGANIZADOR',  'Organizador'),
  ('STAFF',        'Staff'),
  ('ADMIN',        'Administrador');

-- ---------------------------------------------------------------------
-- Utilizadores
-- ---------------------------------------------------------------------
INSERT INTO utilizador (id_utilizador, nome, email, password_hash, perfil_codigo, idioma, ativo, criado_em) VALUES
  ( 1, 'Ana Administradora', 'admin@festivais.pt',          @hash, 'ADMIN',        'pt', TRUE,  NOW() - INTERVAL 200 DAY),
  ( 2, 'Óscar Organizador',  'organizador1@festivais.pt',   @hash, 'ORGANIZADOR',  'pt', TRUE,  NOW() - INTERVAL 190 DAY),
  ( 3, 'Olga Organizadora',  'organizador2@festivais.pt',   @hash, 'ORGANIZADOR',  'pt', TRUE,  NOW() - INTERVAL 150 DAY),
  ( 4, 'Sérgio Staff',       'staff1@festivais.pt',         @hash, 'STAFF',        'pt', TRUE,  NOW() - INTERVAL 140 DAY),
  ( 5, 'Sofia Staff',        'staff2@festivais.pt',         @hash, 'STAFF',        'pt', TRUE,  NOW() - INTERVAL 140 DAY),
  ( 6, 'Simão Staff',        'staff3@festivais.pt',         @hash, 'STAFF',        'pt', TRUE,  NOW() - INTERVAL 100 DAY),
  ( 7, 'Pedro Pinto',        'participante1@festivais.pt',  @hash, 'PARTICIPANTE', 'pt', TRUE,  NOW() - INTERVAL 130 DAY),
  ( 8, 'Paula Sousa',        'participante2@festivais.pt',  @hash, 'PARTICIPANTE', 'pt', TRUE,  NOW() - INTERVAL 120 DAY),
  ( 9, 'Rita Gomes',         'participante3@festivais.pt',  @hash, 'PARTICIPANTE', 'pt', TRUE,  NOW() - INTERVAL 110 DAY),
  (10, 'Tiago Lopes',        'participante4@festivais.pt',  @hash, 'PARTICIPANTE', 'pt', TRUE,  NOW() - INTERVAL 100 DAY),
  (11, 'Inês Martins',       'participante5@festivais.pt',  @hash, 'PARTICIPANTE', 'pt', TRUE,  NOW() - INTERVAL  90 DAY),
  (12, 'João Ribeiro',       'participante6@festivais.pt',  @hash, 'PARTICIPANTE', 'pt', TRUE,  NOW() - INTERVAL  80 DAY),
  (13, 'Marta Costa',        'participante7@festivais.pt',  @hash, 'PARTICIPANTE', 'pt', TRUE,  NOW() - INTERVAL  40 DAY),
  (14, 'Emma Wilson',        'participante8@festivais.pt',  @hash, 'PARTICIPANTE', 'en', TRUE,  NOW() - INTERVAL  30 DAY),
  (15, 'Carlos Desativado',  'desativado@festivais.pt',     @hash, 'PARTICIPANTE', 'pt', FALSE, NOW() - INTERVAL  60 DAY);

-- ---------------------------------------------------------------------
-- Festivais
--   1 a decorrer hoje        4 terminado
--   2 futuro, inscrições abertas   5 publicado mas desativado (Admin)
--   3 rascunho               6 futuro, lotação esgotada
-- ---------------------------------------------------------------------
INSERT INTO festival (id_festival, id_organizador, nome, descricao, localizacao,
                      data_inicio, data_fim, inscricoes_abrem, inscricoes_fecham,
                      cancelamento_ate, capacidade, preco, estado, ativo, criado_em) VALUES
  (1, 2, 'Sons do Douro',
      'Três dias de música à beira-rio, com pop, folk e fado.',
      'Peso da Régua',
      @hoje - INTERVAL 1 DAY, @hoje + INTERVAL 1 DAY,
      TIMESTAMP(@hoje - INTERVAL 60 DAY, '10:00:00'), TIMESTAMP(@hoje - INTERVAL 2 DAY, '23:59:59'),
      TIMESTAMP(@hoje - INTERVAL 7 DAY, '23:59:59'),
      500, 35.00, 'publicado', TRUE, NOW() - INTERVAL 90 DAY),
  (2, 2, 'Atlântico Fest',
      'Festival de verão junto ao mar, com pop, indie e eletrónica.',
      'Matosinhos',
      @hoje + INTERVAL 30 DAY, @hoje + INTERVAL 32 DAY,
      TIMESTAMP(@hoje - INTERVAL 10 DAY, '10:00:00'), TIMESTAMP(@hoje + INTERVAL 25 DAY, '23:59:59'),
      TIMESTAMP(@hoje + INTERVAL 20 DAY, '23:59:59'),
      1000, 49.90, 'publicado', TRUE, NOW() - INTERVAL 20 DAY),
  (3, 3, 'Noites de Jazz de Braga',
      'Duas noites de jazz num auditório histórico.',
      'Braga',
      @hoje + INTERVAL 60 DAY, @hoje + INTERVAL 61 DAY,
      TIMESTAMP(@hoje + INTERVAL 10 DAY, '10:00:00'), TIMESTAMP(@hoje + INTERVAL 55 DAY, '23:59:59'),
      TIMESTAMP(@hoje + INTERVAL 50 DAY, '23:59:59'),
      300, 25.00, 'rascunho', TRUE, NOW() - INTERVAL 5 DAY),
  (4, 2, 'Rock na Serra',
      'Rock e hard rock em plena serra.',
      'Seia',
      @hoje - INTERVAL 60 DAY, @hoje - INTERVAL 58 DAY,
      TIMESTAMP(@hoje - INTERVAL 120 DAY, '10:00:00'), TIMESTAMP(@hoje - INTERVAL 62 DAY, '23:59:59'),
      TIMESTAMP(@hoje - INTERVAL 70 DAY, '23:59:59'),
      800, 30.00, 'terminado', TRUE, NOW() - INTERVAL 150 DAY),
  (5, 3, 'Eletrónica Algarve',
      'Música eletrónica junto à praia.',
      'Portimão',
      @hoje + INTERVAL 45 DAY, @hoje + INTERVAL 47 DAY,
      TIMESTAMP(@hoje - INTERVAL 5 DAY, '10:00:00'), TIMESTAMP(@hoje + INTERVAL 40 DAY, '23:59:59'),
      TIMESTAMP(@hoje + INTERVAL 35 DAY, '23:59:59'),
      2000, 40.00, 'publicado', FALSE, NOW() - INTERVAL 15 DAY),
  (6, 3, 'Acústico no Jardim',
      'Concertos acústicos ao fim da tarde, com lugares limitados.',
      'Coimbra',
      @hoje + INTERVAL 15 DAY, @hoje + INTERVAL 15 DAY,
      TIMESTAMP(@hoje - INTERVAL 20 DAY, '10:00:00'), TIMESTAMP(@hoje + INTERVAL 10 DAY, '23:59:59'),
      TIMESTAMP(@hoje + INTERVAL 5 DAY, '23:59:59'),
      3, 10.00, 'publicado', TRUE, NOW() - INTERVAL 25 DAY);

-- ---------------------------------------------------------------------
-- Palcos
-- ---------------------------------------------------------------------
INSERT INTO palco (id_palco, id_festival, nome) VALUES
  (1, 1, 'Palco Principal'),
  (2, 1, 'Palco Rio'),
  (3, 2, 'Palco Mar'),
  (4, 2, 'Palco Duna'),
  (5, 3, 'Auditório'),
  (6, 4, 'Palco Serra'),
  (7, 5, 'Palco Sol'),
  (8, 6, 'Coreto');

-- ---------------------------------------------------------------------
-- Artistas (fictícios) e associação aos festivais
-- ---------------------------------------------------------------------
INSERT INTO artista (id_artista, nome, genero, biografia) VALUES
  ( 1, 'Maré Alta',         'Pop rock',    'Banda do Porto com dois álbuns editados.'),
  ( 2, 'Os Navegantes',     'Folk',        'Coletivo de música tradicional com arranjos modernos.'),
  ( 3, 'Luna Ferreira',     'Indie pop',   'Cantora e compositora revelação.'),
  ( 4, 'DJ Cardume',        'Eletrónica',  'DJ e produtor de house e techno.'),
  ( 5, 'Trio Granito',      'Jazz',        'Trio de piano, contrabaixo e bateria.'),
  ( 6, 'Clara Vento',       'Fado',        'Fadista com raízes em Coimbra.'),
  ( 7, 'Sete Colinas',      'Rock',        'Banda de rock alternativo de Lisboa.'),
  ( 8, 'Quarteto Montanha', 'Jazz',        'Quarteto de jazz contemporâneo.'),
  ( 9, 'Neon Lusitano',     'Eletrónica',  'Projeto de synthwave e eletrónica ao vivo.'),
  (10, 'Coro do Vale',      'Tradicional', 'Coro de vozes polifónicas.'),
  (11, 'Ferro Velho',       'Hard rock',   'Banda de hard rock com 20 anos de carreira.'),
  (12, 'Ana Lua',           'Acústico',    'Voz e guitarra em formato intimista.');

INSERT INTO festival_artista (id_festival, id_artista) VALUES
  (1, 1), (1, 2), (1, 6), (1, 7),
  (2, 1), (2, 3), (2, 4), (2, 9),
  (3, 5), (3, 8),
  (4, 2), (4, 7), (4, 11),
  (5, 4), (5, 9),
  (6, 6), (6, 12);

-- ---------------------------------------------------------------------
-- Programação (atuações)
--   Uma atuação pode terminar depois da meia-noite: conta o dia de início.
-- ---------------------------------------------------------------------
INSERT INTO atuacao (id_festival, id_palco, id_artista, inicio, fim) VALUES
  -- Sons do Douro
  (1, 2,  2, TIMESTAMP(@hoje - INTERVAL 1 DAY, '19:00:00'), TIMESTAMP(@hoje - INTERVAL 1 DAY, '20:00:00')),
  (1, 1,  1, TIMESTAMP(@hoje - INTERVAL 1 DAY, '21:00:00'), TIMESTAMP(@hoje - INTERVAL 1 DAY, '22:30:00')),
  (1, 2,  6, TIMESTAMP(@hoje,                  '18:30:00'), TIMESTAMP(@hoje,                  '19:30:00')),
  (1, 1,  7, TIMESTAMP(@hoje,                  '21:00:00'), TIMESTAMP(@hoje,                  '22:30:00')),
  (1, 1,  6, TIMESTAMP(@hoje + INTERVAL 1 DAY, '21:00:00'), TIMESTAMP(@hoje + INTERVAL 1 DAY, '22:00:00')),
  (1, 2,  2, TIMESTAMP(@hoje + INTERVAL 1 DAY, '23:00:00'), TIMESTAMP(@hoje + INTERVAL 2 DAY, '00:30:00')),
  -- Atlântico Fest
  (2, 4,  3, TIMESTAMP(@hoje + INTERVAL 30 DAY, '20:00:00'), TIMESTAMP(@hoje + INTERVAL 30 DAY, '21:00:00')),
  (2, 3,  1, TIMESTAMP(@hoje + INTERVAL 30 DAY, '21:30:00'), TIMESTAMP(@hoje + INTERVAL 30 DAY, '23:00:00')),
  (2, 3,  4, TIMESTAMP(@hoje + INTERVAL 31 DAY, '22:00:00'), TIMESTAMP(@hoje + INTERVAL 31 DAY, '23:59:00')),
  (2, 4,  9, TIMESTAMP(@hoje + INTERVAL 31 DAY, '23:30:00'), TIMESTAMP(@hoje + INTERVAL 32 DAY, '01:00:00')),
  -- Noites de Jazz de Braga
  (3, 5,  5, TIMESTAMP(@hoje + INTERVAL 60 DAY, '21:30:00'), TIMESTAMP(@hoje + INTERVAL 60 DAY, '23:00:00')),
  (3, 5,  8, TIMESTAMP(@hoje + INTERVAL 61 DAY, '21:30:00'), TIMESTAMP(@hoje + INTERVAL 61 DAY, '23:00:00')),
  -- Rock na Serra
  (4, 6,  2, TIMESTAMP(@hoje - INTERVAL 60 DAY, '20:00:00'), TIMESTAMP(@hoje - INTERVAL 60 DAY, '21:30:00')),
  (4, 6, 11, TIMESTAMP(@hoje - INTERVAL 60 DAY, '22:00:00'), TIMESTAMP(@hoje - INTERVAL 60 DAY, '23:30:00')),
  (4, 6,  7, TIMESTAMP(@hoje - INTERVAL 59 DAY, '22:00:00'), TIMESTAMP(@hoje - INTERVAL 59 DAY, '23:30:00')),
  -- Eletrónica Algarve
  (5, 7,  4, TIMESTAMP(@hoje + INTERVAL 45 DAY, '22:00:00'), TIMESTAMP(@hoje + INTERVAL 45 DAY, '23:30:00')),
  (5, 7,  9, TIMESTAMP(@hoje + INTERVAL 46 DAY, '22:00:00'), TIMESTAMP(@hoje + INTERVAL 46 DAY, '23:30:00')),
  -- Acústico no Jardim
  (6, 8, 12, TIMESTAMP(@hoje + INTERVAL 15 DAY, '17:00:00'), TIMESTAMP(@hoje + INTERVAL 15 DAY, '18:00:00')),
  (6, 8,  6, TIMESTAMP(@hoje + INTERVAL 15 DAY, '18:30:00'), TIMESTAMP(@hoje + INTERVAL 15 DAY, '19:30:00'));

-- ---------------------------------------------------------------------
-- Staff associado aos festivais
-- ---------------------------------------------------------------------
INSERT INTO festival_staff (id_festival, id_utilizador, associado_em, ativo) VALUES
  (1, 4, NOW() - INTERVAL 30 DAY, TRUE),
  (1, 5, NOW() - INTERVAL 30 DAY, TRUE),
  (2, 4, NOW() - INTERVAL 10 DAY, TRUE),
  (2, 6, NOW() - INTERVAL 10 DAY, FALSE),   -- associação removida (histórico)
  (4, 5, NOW() - INTERVAL 90 DAY, TRUE),
  (6, 6, NOW() - INTERVAL 15 DAY, TRUE);

-- ---------------------------------------------------------------------
-- Inscrições
-- ---------------------------------------------------------------------
INSERT INTO inscricao (id_inscricao, id_participante, id_festival, estado, valor,
                       criada_em, confirmada_em, cancelada_em) VALUES
  -- Sons do Douro (a decorrer)
  ( 1,  7, 1, 'confirmada', 35.00, NOW() - INTERVAL 50 DAY, NOW() - INTERVAL 50 DAY, NULL),
  ( 2,  8, 1, 'confirmada', 35.00, NOW() - INTERVAL 45 DAY, NOW() - INTERVAL 45 DAY, NULL),
  ( 3,  9, 1, 'confirmada', 35.00, NOW() - INTERVAL 44 DAY, NOW() - INTERVAL 44 DAY, NULL),
  ( 4, 10, 1, 'confirmada', 35.00, NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 40 DAY, NULL),
  ( 5, 11, 1, 'cancelada',  35.00, NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 20 DAY),
  ( 6, 12, 1, 'confirmada', 35.00, NOW() - INTERVAL 30 DAY, NOW() - INTERVAL 30 DAY, NULL),
  -- Atlântico Fest (inscrições abertas)
  ( 7,  7, 2, 'confirmada', 49.90, NOW() - INTERVAL  9 DAY, NOW() - INTERVAL  9 DAY, NULL),
  ( 8,  8, 2, 'pendente',   49.90, NOW() - INTERVAL  8 DAY, NULL, NULL),   -- pagamento recusado
  ( 9,  9, 2, 'pendente',   49.90, NOW() - INTERVAL  2 DAY, NULL, NULL),   -- ainda sem pagamento
  (10, 13, 2, 'confirmada', 49.90, NOW() - INTERVAL  6 DAY, NOW() - INTERVAL  6 DAY, NULL),
  (11, 14, 2, 'confirmada', 49.90, NOW() - INTERVAL  3 DAY, NOW() - INTERVAL  3 DAY, NULL),
  -- Rock na Serra (terminado)
  (12,  7, 4, 'confirmada', 30.00, NOW() - INTERVAL 100 DAY, NOW() - INTERVAL 100 DAY, NULL),
  (13, 10, 4, 'confirmada', 30.00, NOW() - INTERVAL  95 DAY, NOW() - INTERVAL  95 DAY, NULL),
  (14, 12, 4, 'confirmada', 30.00, NOW() - INTERVAL  90 DAY, NOW() - INTERVAL  90 DAY, NULL),
  -- Acústico no Jardim (capacidade 3: esgotado)
  (15,  8, 6, 'confirmada', 10.00, NOW() - INTERVAL 18 DAY, NOW() - INTERVAL 18 DAY, NULL),
  (16, 11, 6, 'confirmada', 10.00, NOW() - INTERVAL 17 DAY, NOW() - INTERVAL 17 DAY, NULL),
  (17, 13, 6, 'confirmada', 10.00, NOW() - INTERVAL 16 DAY, NOW() - INTERVAL 16 DAY, NULL),
  -- Atlântico Fest: inscrição anterior da Emma, cancelada antes da atual (11)
  (18, 14, 2, 'cancelada',  49.90, NOW() - INTERVAL  7 DAY, NOW() - INTERVAL  7 DAY, NOW() - INTERVAL 5 DAY);

-- ---------------------------------------------------------------------
-- Pagamentos simulados (todas as tentativas)
-- ---------------------------------------------------------------------
INSERT INTO pagamento (id_inscricao, metodo, resultado, valor, criado_em) VALUES
  ( 1, 'cartao',     'aprovado', 35.00, NOW() - INTERVAL 50 DAY),
  ( 2, 'mbway',      'aprovado', 35.00, NOW() - INTERVAL 45 DAY),
  ( 3, 'multibanco', 'aprovado', 35.00, NOW() - INTERVAL 44 DAY),
  ( 4, 'cartao',     'aprovado', 35.00, NOW() - INTERVAL 40 DAY),
  ( 5, 'cartao',     'aprovado', 35.00, NOW() - INTERVAL 40 DAY),
  ( 6, 'mbway',      'aprovado', 35.00, NOW() - INTERVAL 30 DAY),
  ( 7, 'cartao',     'aprovado', 49.90, NOW() - INTERVAL  9 DAY),
  ( 8, 'cartao',     'recusado', 49.90, NOW() - INTERVAL  8 DAY),
  (10, 'mbway',      'recusado', 49.90, NOW() - INTERVAL  6 DAY - INTERVAL 1 HOUR),
  (10, 'mbway',      'aprovado', 49.90, NOW() - INTERVAL  6 DAY),
  (18, 'cartao',     'aprovado', 49.90, NOW() - INTERVAL  7 DAY),
  (11, 'cartao',     'aprovado', 49.90, NOW() - INTERVAL  3 DAY),
  (12, 'cartao',     'aprovado', 30.00, NOW() - INTERVAL 100 DAY),
  (13, 'multibanco', 'aprovado', 30.00, NOW() - INTERVAL  95 DAY),
  (14, 'mbway',      'aprovado', 30.00, NOW() - INTERVAL  90 DAY),
  (15, 'cartao',     'aprovado', 10.00, NOW() - INTERVAL 18 DAY),
  (16, 'mbway',      'aprovado', 10.00, NOW() - INTERVAL 17 DAY),
  (17, 'cartao',     'aprovado', 10.00, NOW() - INTERVAL 16 DAY);

-- ---------------------------------------------------------------------
-- Bilhetes (id_bilhete = id_inscricao, para facilitar os testes)
--   Os códigos de demonstração são determinísticos; na aplicação são
--   gerados com bin2hex(random_bytes(32)).
-- ---------------------------------------------------------------------
INSERT INTO bilhete (id_bilhete, id_inscricao, codigo_qr, emitido_em, revogado_em)
SELECT i.id_inscricao,
       i.id_inscricao,
       SHA2(CONCAT('bilhete-demo-', i.id_inscricao), 256),
       i.confirmada_em,
       i.cancelada_em                     -- inscrição cancelada => bilhete revogado
  FROM inscricao i
 WHERE i.confirmada_em IS NOT NULL;

-- ---------------------------------------------------------------------
-- Entradas
--   Sons do Douro: bilhetes 1, 2 e 3 já entraram; 4 e 6 ficam livres
--   para demonstrar a validação ao vivo. Rock na Serra: 12 e 13 entraram.
-- ---------------------------------------------------------------------
INSERT INTO entrada (id_bilhete, id_staff, validada_em) VALUES
  ( 2, 5, TIMESTAMP(@hoje - INTERVAL 1 DAY, '20:15:00')),
  ( 1, 4, TIMESTAMP(@hoje - INTERVAL 1 DAY, '20:40:00')),
  ( 3, 4, TIMESTAMP(@hoje - INTERVAL 1 DAY, '21:05:00')),
  (12, 5, TIMESTAMP(@hoje - INTERVAL 60 DAY, '19:45:00')),
  (13, 5, TIMESTAMP(@hoje - INTERVAL 60 DAY, '20:10:00'));

-- =====================================================================
--  Festivais de techno (dados reais, para a demonstração)
--
--  Três festivais do Óscar (organizador1) com palcos, artistas e
--  horários tirados de edições reais. As datas continuam relativas ao
--  dia da importação; só os nomes, os palcos e a ordem dos sets vêm
--  dos festivais verdadeiros.
--    7 NEOPOP       palcos e dias da edição de 2025 (horas estimadas,
--                   o festival não publicou horário por set)
--    8 Awakenings   horário de sexta e sábado da edição de 2026
--    9 Time Warp    horário dos Floors 1 e 2 da edição de 2024
-- =====================================================================
INSERT INTO festival (id_festival, id_organizador, nome, descricao, localizacao,
                      data_inicio, data_fim, inscricoes_abrem, inscricoes_fecham,
                      cancelamento_ate, capacidade, preco, estado, ativo, criado_em) VALUES
  (7, 2, 'NEOPOP',
      'Três noites de techno no Forte de Santiago da Barra, com dois palcos: Neo Stage e Anti Stage.',
      'Viana do Castelo',
      @hoje + INTERVAL 40 DAY, @hoje + INTERVAL 42 DAY,
      TIMESTAMP(@hoje - INTERVAL 15 DAY, '10:00:00'), TIMESTAMP(@hoje + INTERVAL 35 DAY, '23:59:59'),
      TIMESTAMP(@hoje + INTERVAL 30 DAY, '23:59:59'),
      6000, 105.00, 'publicado', TRUE, NOW() - INTERVAL 30 DAY),
  (8, 2, 'Awakenings Festival',
      'Fim de semana de techno ao ar livre em Beekse Bergen. Programação carregada para sexta e sábado.',
      'Hilvarenbeek (Países Baixos)',
      @hoje + INTERVAL 55 DAY, @hoje + INTERVAL 57 DAY,
      TIMESTAMP(@hoje - INTERVAL 12 DAY, '10:00:00'), TIMESTAMP(@hoje + INTERVAL 50 DAY, '23:59:59'),
      TIMESTAMP(@hoje + INTERVAL 45 DAY, '23:59:59'),
      40000, 234.95, 'publicado', TRUE, NOW() - INTERVAL 25 DAY),
  (9, 2, 'Time Warp',
      'Uma noite inteira de techno na Maimarkthalle, das 21h até de manhã, em vários floors.',
      'Mannheim (Alemanha)',
      @hoje + INTERVAL 70 DAY, @hoje + INTERVAL 71 DAY,
      TIMESTAMP(@hoje - INTERVAL 8 DAY, '10:00:00'), TIMESTAMP(@hoje + INTERVAL 65 DAY, '23:59:59'),
      TIMESTAMP(@hoje + INTERVAL 60 DAY, '23:59:59'),
      20000, 89.00, 'publicado', TRUE, NOW() - INTERVAL 20 DAY);

INSERT INTO palco (id_palco, id_festival, nome) VALUES
  ( 9, 7, 'Neo Stage'),
  (10, 7, 'Anti Stage'),
  (11, 8, 'Area V'),
  (12, 8, 'Area X'),
  (13, 9, 'Floor 1'),
  (14, 9, 'Floor 2');

INSERT INTO artista (id_artista, nome, genero, biografia) VALUES
  (13, 'I Hate Models',                 'Techno', 'DJ e produtor francês de techno industrial.'),
  (14, 'Charlotte de Witte',            'Techno', 'DJ e produtora belga.'),
  (15, 'Joseph Capriati b2b Freddy K',  'Techno', 'Set a dois.'),
  (16, 'Peach',                         'House',  NULL),
  (17, 'Aurora Halal',                  'Techno', NULL),
  (18, 'BIIA',                          'Techno', NULL),
  (19, 'Richie Hawtin',                 'Techno', 'DJ e produtor anglo-canadiano, também conhecido como Plastikman.'),
  (20, 'Pan-Pot',                       'Techno', 'Dupla alemã de Berlim.'),
  (21, 'KlangKuenstler',                'Techno', NULL),
  (22, 'Steffi',                        'Techno', NULL),
  (23, 'Ben Klock',                     'Techno', 'DJ alemão, residente do Berghain.'),
  (24, 'Dax J',                         'Techno', NULL),
  (25, 'Jeff Mills',                    'Techno', 'Um dos pioneiros do techno de Detroit.'),
  (26, 'Rødhåd',                        'Techno', NULL),
  (27, 'Sven Väth',                     'Techno', 'DJ alemão, fundador da Cocoon.'),
  (28, 'Héctor Oaks',                   'Techno', NULL),
  (29, 'Daria Kolosova b2b IMOGEN',     'Techno', 'Set a dois.'),
  (30, 'Nina Kraviz',                   'Techno', NULL),
  (31, 'Saidah',                        'Techno', NULL),
  (32, 'Pegassi',                       'Techno', NULL),
  (33, 'Patrick Mason',                 'Techno', NULL),
  (34, 'Dj Gigola x Funk Tribu',        'Techno', 'Set a dois.'),
  (35, 'Amelie Lens',                   'Techno', 'DJ e produtora belga.'),
  (36, 'Bullzeye',                      'Techno', NULL),
  (37, 'Elli Acula',                    'Techno', NULL),
  (38, 'Marrøn',                        'Techno', NULL),
  (39, 'DJ Rush',                       'Techno', NULL),
  (40, 'Speedy J',                      'Techno', NULL),
  (41, 'Benja & Franc Fala',            'House',  'Set a dois.'),
  (42, 'Adam Ten',                      'House',  NULL),
  (43, 'Miss Monique',                  'Techno', NULL),
  (44, 'Enrico Sangiuliano',            'Techno', NULL),
  (45, 'Joris Voorn & Kevin de Vries',  'Techno', 'Set a dois.'),
  (46, 'Joseph Capriati',               'Techno', NULL),
  (47, 'Adam Beyer',                    'Techno', 'DJ sueco, fundador da Drumcode.'),
  (48, 'She/her',                       'Techno', NULL),
  (49, 'Grace Dahl',                    'Techno', NULL),
  (50, 'Adiel',                         'Techno', NULL),
  (51, 'Len Faki',                      'Techno', NULL),
  (52, 'FJAAK',                         'Techno', NULL),
  (53, 'Fadi Mohem',                    'Techno', NULL),
  (54, 'Âme',                           'House',  NULL),
  (55, 'Anfisa Letyago b2b Héctor Oaks', 'Techno', 'Set a dois.'),
  (56, 'Ben Klock b2b Adiel',           'Techno', 'Set a dois.'),
  (57, 'VTSS b2b Anetha',               'Techno', 'Set a dois.'),
  (58, 'Chris Liebing b2b Speedy J',    'Techno', 'Set a dois.'),
  (59, 'David Löhlein',                 'Techno', NULL),
  (60, 'Lee Ann Roberts',               'Techno', NULL),
  (61, 'Paula Temple',                  'Techno', NULL),
  (62, 'Dax J b2b SPFDJ',               'Techno', 'Set a dois.'),
  (63, '999999999',                     'Techno', 'Dupla italiana.'),
  (64, 'Kobosil',                       'Techno', NULL);

INSERT INTO festival_artista (id_festival, id_artista) VALUES
  (7, 13), (7, 14), (7, 15), (7, 16), (7, 17), (7, 18), (7, 19), (7, 20), (7, 21),
  (7, 22), (7, 23), (7, 24), (7, 25), (7, 26), (7, 27), (7, 28), (7, 29), (7, 30),
  (8, 13), (8, 24), (8, 26), (8, 31), (8, 32), (8, 33), (8, 34), (8, 35), (8, 36),
  (8, 37), (8, 38), (8, 39), (8, 40), (8, 41), (8, 42), (8, 43), (8, 44), (8, 45),
  (8, 46), (8, 47), (8, 48), (8, 49), (8, 50), (8, 51), (8, 52),
  (9, 13), (9, 26), (9, 53), (9, 54), (9, 55), (9, 56), (9, 57), (9, 58), (9, 59),
  (9, 60), (9, 61), (9, 62), (9, 63), (9, 64);

INSERT INTO atuacao (id_festival, id_palco, id_artista, inicio, fim) VALUES
  -- NEOPOP, dia 1
  (7,  9, 15, TIMESTAMP(@hoje + INTERVAL 40 DAY, '21:00:00'), TIMESTAMP(@hoje + INTERVAL 40 DAY, '23:00:00')),
  (7,  9, 14, TIMESTAMP(@hoje + INTERVAL 40 DAY, '23:00:00'), TIMESTAMP(@hoje + INTERVAL 41 DAY, '01:00:00')),
  (7,  9, 13, TIMESTAMP(@hoje + INTERVAL 41 DAY, '01:00:00'), TIMESTAMP(@hoje + INTERVAL 41 DAY, '03:00:00')),
  (7, 10, 16, TIMESTAMP(@hoje + INTERVAL 40 DAY, '22:00:00'), TIMESTAMP(@hoje + INTERVAL 40 DAY, '23:30:00')),
  (7, 10, 18, TIMESTAMP(@hoje + INTERVAL 40 DAY, '23:30:00'), TIMESTAMP(@hoje + INTERVAL 41 DAY, '01:00:00')),
  (7, 10, 17, TIMESTAMP(@hoje + INTERVAL 41 DAY, '01:00:00'), TIMESTAMP(@hoje + INTERVAL 41 DAY, '03:00:00')),
  -- NEOPOP, dia 2
  (7,  9, 21, TIMESTAMP(@hoje + INTERVAL 41 DAY, '21:00:00'), TIMESTAMP(@hoje + INTERVAL 41 DAY, '23:00:00')),
  (7,  9, 20, TIMESTAMP(@hoje + INTERVAL 41 DAY, '23:00:00'), TIMESTAMP(@hoje + INTERVAL 42 DAY, '01:00:00')),
  (7,  9, 19, TIMESTAMP(@hoje + INTERVAL 42 DAY, '01:00:00'), TIMESTAMP(@hoje + INTERVAL 42 DAY, '03:00:00')),
  (7, 10, 22, TIMESTAMP(@hoje + INTERVAL 41 DAY, '22:00:00'), TIMESTAMP(@hoje + INTERVAL 41 DAY, '23:30:00')),
  (7, 10, 24, TIMESTAMP(@hoje + INTERVAL 41 DAY, '23:30:00'), TIMESTAMP(@hoje + INTERVAL 42 DAY, '01:00:00')),
  (7, 10, 23, TIMESTAMP(@hoje + INTERVAL 42 DAY, '01:00:00'), TIMESTAMP(@hoje + INTERVAL 42 DAY, '03:00:00')),
  -- NEOPOP, dia 3
  (7,  9, 26, TIMESTAMP(@hoje + INTERVAL 42 DAY, '19:00:00'), TIMESTAMP(@hoje + INTERVAL 42 DAY, '21:00:00')),
  (7,  9, 25, TIMESTAMP(@hoje + INTERVAL 42 DAY, '21:00:00'), TIMESTAMP(@hoje + INTERVAL 42 DAY, '23:00:00')),
  (7,  9, 27, TIMESTAMP(@hoje + INTERVAL 42 DAY, '23:00:00'), TIMESTAMP(@hoje + INTERVAL 43 DAY, '02:00:00')),
  (7, 10, 28, TIMESTAMP(@hoje + INTERVAL 42 DAY, '20:00:00'), TIMESTAMP(@hoje + INTERVAL 42 DAY, '21:30:00')),
  (7, 10, 29, TIMESTAMP(@hoje + INTERVAL 42 DAY, '21:30:00'), TIMESTAMP(@hoje + INTERVAL 42 DAY, '23:00:00')),
  (7, 10, 30, TIMESTAMP(@hoje + INTERVAL 42 DAY, '23:00:00'), TIMESTAMP(@hoje + INTERVAL 43 DAY, '01:00:00')),
  -- Awakenings, sexta (Area V e Area X)
  (8, 11, 31, TIMESTAMP(@hoje + INTERVAL 55 DAY, '15:00:00'), TIMESTAMP(@hoje + INTERVAL 55 DAY, '17:30:00')),
  (8, 11, 32, TIMESTAMP(@hoje + INTERVAL 55 DAY, '17:30:00'), TIMESTAMP(@hoje + INTERVAL 55 DAY, '19:00:00')),
  (8, 11, 33, TIMESTAMP(@hoje + INTERVAL 55 DAY, '19:00:00'), TIMESTAMP(@hoje + INTERVAL 55 DAY, '20:30:00')),
  (8, 11, 13, TIMESTAMP(@hoje + INTERVAL 55 DAY, '20:30:00'), TIMESTAMP(@hoje + INTERVAL 55 DAY, '22:00:00')),
  (8, 11, 34, TIMESTAMP(@hoje + INTERVAL 55 DAY, '22:00:00'), TIMESTAMP(@hoje + INTERVAL 55 DAY, '23:30:00')),
  (8, 11, 35, TIMESTAMP(@hoje + INTERVAL 55 DAY, '23:30:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '01:00:00')),
  (8, 12, 36, TIMESTAMP(@hoje + INTERVAL 55 DAY, '16:00:00'), TIMESTAMP(@hoje + INTERVAL 55 DAY, '18:00:00')),
  (8, 12, 37, TIMESTAMP(@hoje + INTERVAL 55 DAY, '18:00:00'), TIMESTAMP(@hoje + INTERVAL 55 DAY, '19:30:00')),
  (8, 12, 38, TIMESTAMP(@hoje + INTERVAL 55 DAY, '19:30:00'), TIMESTAMP(@hoje + INTERVAL 55 DAY, '21:00:00')),
  (8, 12, 39, TIMESTAMP(@hoje + INTERVAL 55 DAY, '21:00:00'), TIMESTAMP(@hoje + INTERVAL 55 DAY, '23:00:00')),
  (8, 12, 40, TIMESTAMP(@hoje + INTERVAL 55 DAY, '23:00:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '01:00:00')),
  -- Awakenings, sábado
  (8, 11, 41, TIMESTAMP(@hoje + INTERVAL 56 DAY, '13:00:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '15:00:00')),
  (8, 11, 42, TIMESTAMP(@hoje + INTERVAL 56 DAY, '15:00:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '16:30:00')),
  (8, 11, 43, TIMESTAMP(@hoje + INTERVAL 56 DAY, '16:30:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '18:00:00')),
  (8, 11, 44, TIMESTAMP(@hoje + INTERVAL 56 DAY, '18:00:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '19:30:00')),
  (8, 11, 45, TIMESTAMP(@hoje + INTERVAL 56 DAY, '19:30:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '21:30:00')),
  (8, 11, 46, TIMESTAMP(@hoje + INTERVAL 56 DAY, '21:30:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '23:00:00')),
  (8, 11, 47, TIMESTAMP(@hoje + INTERVAL 56 DAY, '23:00:00'), TIMESTAMP(@hoje + INTERVAL 57 DAY, '01:00:00')),
  (8, 12, 48, TIMESTAMP(@hoje + INTERVAL 56 DAY, '13:00:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '14:45:00')),
  (8, 12, 49, TIMESTAMP(@hoje + INTERVAL 56 DAY, '14:45:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '16:15:00')),
  (8, 12, 50, TIMESTAMP(@hoje + INTERVAL 56 DAY, '16:15:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '18:00:00')),
  (8, 12, 26, TIMESTAMP(@hoje + INTERVAL 56 DAY, '18:00:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '19:45:00')),
  (8, 12, 51, TIMESTAMP(@hoje + INTERVAL 56 DAY, '19:45:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '21:30:00')),
  (8, 12, 52, TIMESTAMP(@hoje + INTERVAL 56 DAY, '21:30:00'), TIMESTAMP(@hoje + INTERVAL 56 DAY, '23:15:00')),
  (8, 12, 24, TIMESTAMP(@hoje + INTERVAL 56 DAY, '23:15:00'), TIMESTAMP(@hoje + INTERVAL 57 DAY, '01:00:00')),
  -- Time Warp, Floor 1
  (9, 13, 53, TIMESTAMP(@hoje + INTERVAL 70 DAY, '21:00:00'), TIMESTAMP(@hoje + INTERVAL 70 DAY, '22:30:00')),
  (9, 13, 54, TIMESTAMP(@hoje + INTERVAL 70 DAY, '22:30:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '00:30:00')),
  (9, 13, 26, TIMESTAMP(@hoje + INTERVAL 71 DAY, '00:30:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '02:30:00')),
  (9, 13, 55, TIMESTAMP(@hoje + INTERVAL 71 DAY, '02:30:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '04:00:00')),
  (9, 13, 56, TIMESTAMP(@hoje + INTERVAL 71 DAY, '04:00:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '05:30:00')),
  (9, 13, 57, TIMESTAMP(@hoje + INTERVAL 71 DAY, '05:30:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '07:00:00')),
  (9, 13, 58, TIMESTAMP(@hoje + INTERVAL 71 DAY, '07:30:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '08:30:00')),
  -- Time Warp, Floor 2
  (9, 14, 59, TIMESTAMP(@hoje + INTERVAL 70 DAY, '22:30:00'), TIMESTAMP(@hoje + INTERVAL 70 DAY, '23:30:00')),
  (9, 14, 60, TIMESTAMP(@hoje + INTERVAL 70 DAY, '23:30:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '01:00:00')),
  (9, 14, 61, TIMESTAMP(@hoje + INTERVAL 71 DAY, '01:00:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '02:30:00')),
  (9, 14, 62, TIMESTAMP(@hoje + INTERVAL 71 DAY, '02:30:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '04:00:00')),
  (9, 14, 13, TIMESTAMP(@hoje + INTERVAL 71 DAY, '04:00:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '05:30:00')),
  (9, 14, 63, TIMESTAMP(@hoje + INTERVAL 71 DAY, '05:30:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '07:00:00')),
  (9, 14, 64, TIMESTAMP(@hoje + INTERVAL 71 DAY, '07:30:00'), TIMESTAMP(@hoje + INTERVAL 71 DAY, '08:30:00'));

-- Staff: o Sérgio fica nos três, a Sofia também no NEOPOP
INSERT INTO festival_staff (id_festival, id_utilizador, associado_em, ativo) VALUES
  (7, 4, NOW() - INTERVAL 7 DAY, TRUE),
  (7, 5, NOW() - INTERVAL 7 DAY, TRUE),
  (8, 4, NOW() - INTERVAL 5 DAY, TRUE),
  (9, 4, NOW() - INTERVAL 3 DAY, TRUE);

-- Inscrições: confirmadas com pagamento aprovado e uma ainda pendente
INSERT INTO inscricao (id_inscricao, id_participante, id_festival, estado, valor,
                       criada_em, confirmada_em, cancelada_em) VALUES
  (19,  9, 7, 'confirmada', 105.00, NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 12 DAY, NULL),
  (20, 12, 7, 'confirmada', 105.00, NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY, NULL),
  (21, 13, 7, 'pendente',   105.00, NOW() - INTERVAL  1 DAY, NULL, NULL),
  (22, 14, 8, 'confirmada', 234.95, NOW() - INTERVAL  9 DAY, NOW() - INTERVAL  9 DAY, NULL),
  (23,  8, 8, 'confirmada', 234.95, NOW() - INTERVAL  4 DAY, NOW() - INTERVAL  4 DAY, NULL),
  (24, 12, 9, 'confirmada',  89.00, NOW() - INTERVAL  6 DAY, NOW() - INTERVAL  6 DAY, NULL),
  (25, 13, 9, 'confirmada',  89.00, NOW() - INTERVAL  2 DAY, NOW() - INTERVAL  2 DAY, NULL);

INSERT INTO pagamento (id_inscricao, metodo, resultado, valor, criado_em) VALUES
  (19, 'mbway',      'aprovado', 105.00, NOW() - INTERVAL 12 DAY),
  (20, 'cartao',     'aprovado', 105.00, NOW() - INTERVAL 10 DAY),
  (22, 'cartao',     'aprovado', 234.95, NOW() - INTERVAL  9 DAY),
  (23, 'multibanco', 'aprovado', 234.95, NOW() - INTERVAL  4 DAY),
  (24, 'mbway',      'aprovado',  89.00, NOW() - INTERVAL  6 DAY),
  (25, 'cartao',     'aprovado',  89.00, NOW() - INTERVAL  2 DAY);

-- Bilhetes das inscrições confirmadas acima (mesma regra do bloco anterior)
INSERT INTO bilhete (id_bilhete, id_inscricao, codigo_qr, emitido_em, revogado_em)
SELECT i.id_inscricao, i.id_inscricao,
       SHA2(CONCAT('bilhete-demo-', i.id_inscricao), 256),
       i.confirmada_em, i.cancelada_em
  FROM inscricao i
 WHERE i.id_inscricao >= 19 AND i.confirmada_em IS NOT NULL;
