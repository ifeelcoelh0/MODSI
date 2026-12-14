# Conteúdo da base de dados `festivais`

Gerado a 2026-12-14 a partir da base local, depois de correr `bd/01`, `02` e `03`. As datas dos dados de exemplo são **relativas ao dia em que o `03_dados_exemplo.sql` é executado**; noutro dia, os valores mudam.

| Tabela | Colunas | Linhas |
|---|---|---|
| [perfil](#perfil) | 2 | 4 |
| [utilizador](#utilizador) | 8 | 15 |
| [festival](#festival) | 16 | 9 |
| [festival_staff](#festival_staff) | 4 | 10 |
| [artista](#artista) | 4 | 64 |
| [festival_artista](#festival_artista) | 2 | 74 |
| [palco](#palco) | 3 | 14 |
| [atuacao](#atuacao) | 6 | 76 |
| [inscricao](#inscricao) | 9 | 25 |
| [pagamento](#pagamento) | 7 | 24 |
| [bilhete](#bilhete) | 5 | 22 |
| [entrada](#entrada) | 4 | 5 |
| **Total** | 70 | 342 |

## perfil

Tipos de conta (RN01).

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `codigo` | varchar(20) | PK | não |  |
| `descricao` | varchar(100) |  | não |  |

**Linhas (4)**

| codigo | descricao |
|---|---|
| ADMIN | Administrador |
| ORGANIZADOR | Organizador |
| PARTICIPANTE | Participante |
| STAFF | Staff |

## utilizador

Contas de todos os perfis. Palavra-passe de demonstração: `Demo1234!` (só o *hash* é guardado).

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_utilizador` | bigint unsigned | PK | não | auto_increment |
| `nome` | varchar(120) |  | não |  |
| `email` | varchar(254) | UK | não |  |
| `password_hash` | varchar(255) |  | não |  |
| `perfil_codigo` | varchar(20) | índice, FK → perfil.codigo | não | PARTICIPANTE |
| `idioma` | char(2) |  | não | pt |
| `ativo` | tinyint(1) |  | não | 1 |
| `criado_em` | datetime |  | não | CURRENT_TIMESTAMP |

**Linhas (15)**

| id_utilizador | nome | email | password_hash | perfil_codigo | idioma | ativo | criado_em |
|---|---|---|---|---|---|---|---|
| 1 | Ana Administradora | admin@festivais.pt | $2y$10$VD52L… | ADMIN | pt | 1 | 2026-05-28 22:10:21 |
| 2 | Óscar Organizador | organizador1@festivais.pt | $2y$10$VD52L… | ORGANIZADOR | pt | 1 | 2026-06-07 22:10:21 |
| 3 | Olga Organizadora | organizador2@festivais.pt | $2y$10$VD52L… | ORGANIZADOR | pt | 1 | 2026-07-17 22:10:21 |
| 4 | Sérgio Staff | staff1@festivais.pt | $2y$10$VD52L… | STAFF | pt | 1 | 2026-07-27 22:10:21 |
| 5 | Sofia Staff | staff2@festivais.pt | $2y$10$VD52L… | STAFF | pt | 1 | 2026-07-27 22:10:21 |
| 6 | Simão Staff | staff3@festivais.pt | $2y$10$VD52L… | STAFF | pt | 1 | 2026-09-05 22:10:21 |
| 7 | Pedro Pinto | participante1@festivais.pt | $2y$10$VD52L… | PARTICIPANTE | pt | 1 | 2026-08-06 22:10:21 |
| 8 | Paula Sousa | participante2@festivais.pt | $2y$10$VD52L… | PARTICIPANTE | pt | 1 | 2026-08-16 22:10:21 |
| 9 | Rita Gomes | participante3@festivais.pt | $2y$10$VD52L… | PARTICIPANTE | pt | 1 | 2026-08-26 22:10:21 |
| 10 | Tiago Lopes | participante4@festivais.pt | $2y$10$VD52L… | PARTICIPANTE | pt | 1 | 2026-09-05 22:10:21 |
| 11 | Inês Martins | participante5@festivais.pt | $2y$10$VD52L… | PARTICIPANTE | pt | 1 | 2026-09-15 22:10:21 |
| 12 | João Ribeiro | participante6@festivais.pt | $2y$10$VD52L… | PARTICIPANTE | pt | 1 | 2026-09-25 22:10:21 |
| 13 | Marta Costa | participante7@festivais.pt | $2y$10$VD52L… | PARTICIPANTE | pt | 1 | 2026-11-04 22:10:21 |
| 14 | Emma Wilson | participante8@festivais.pt | $2y$10$VD52L… | PARTICIPANTE | en | 1 | 2026-11-14 22:10:21 |
| 15 | Carlos Desativado | desativado@festivais.pt | $2y$10$VD52L… | PARTICIPANTE | pt | 0 | 2026-10-15 22:10:21 |

## festival

`estado` é gerido pelo Organizador; `ativo` é gerido pelo Administrador (RN03). `inscricoes_suspensas` permite ao Organizador fechar as inscrições sem mexer nas datas (US16).

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_festival` | bigint unsigned | PK | não | auto_increment |
| `id_organizador` | bigint unsigned | índice, FK → utilizador.id_utilizador | não |  |
| `nome` | varchar(160) | índice | não |  |
| `descricao` | text |  | sim |  |
| `localizacao` | varchar(200) | índice | não |  |
| `data_inicio` | date |  | não |  |
| `data_fim` | date |  | não |  |
| `inscricoes_abrem` | datetime |  | não |  |
| `inscricoes_fecham` | datetime |  | não |  |
| `cancelamento_ate` | datetime |  | não |  |
| `inscricoes_suspensas` | tinyint(1) |  | não | 0 |
| `capacidade` | int unsigned |  | não |  |
| `preco` | decimal(10,2) |  | não | 0.00 |
| `estado` | enum('rascunho','publicado','cancelado','terminado') | índice | não | rascunho |
| `ativo` | tinyint(1) |  | não | 1 |
| `criado_em` | datetime |  | não | CURRENT_TIMESTAMP |

**Linhas (9)**

| id_festival | id_organizador | nome | descricao | localizacao | data_inicio | data_fim | inscricoes_abrem | inscricoes_fecham | cancelamento_ate | inscricoes_suspensas | capacidade | preco | estado | ativo | criado_em |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | 2 | Sons do Douro | Três dias de música à beira-rio, com pop, … | Peso da Régua | 2026-12-13 | 2026-12-15 | 2026-10-15 10:00:00 | 2026-12-12 23:59:59 | 2026-12-07 23:59:59 | 0 | 500 | 35.00 | publicado | 1 | 2026-09-15 22:10:21 |
| 2 | 2 | Atlântico Fest | Festival de verão junto ao mar, com pop, i… | Matosinhos | 2027-01-13 | 2027-01-15 | 2026-12-04 10:00:00 | 2027-01-08 23:59:59 | 2027-01-03 23:59:59 | 0 | 1000 | 49.90 | publicado | 1 | 2026-11-24 22:10:21 |
| 3 | 3 | Noites de Jazz de Braga | Duas noites de jazz num auditório histórico. | Braga | 2027-02-12 | 2027-02-13 | 2026-12-24 10:00:00 | 2027-02-07 23:59:59 | 2027-02-02 23:59:59 | 0 | 300 | 25.00 | rascunho | 1 | 2026-12-09 22:10:21 |
| 4 | 2 | Rock na Serra | Rock e hard rock em plena serra. | Seia | 2026-10-15 | 2026-10-17 | 2026-08-16 10:00:00 | 2026-10-13 23:59:59 | 2026-10-05 23:59:59 | 0 | 800 | 30.00 | terminado | 1 | 2026-07-17 22:10:21 |
| 5 | 3 | Eletrónica Algarve | Música eletrónica junto à praia. | Portimão | 2027-01-28 | 2027-01-30 | 2026-12-09 10:00:00 | 2027-01-23 23:59:59 | 2027-01-18 23:59:59 | 0 | 2000 | 40.00 | publicado | 0 | 2026-11-29 22:10:21 |
| 6 | 3 | Acústico no Jardim | Concertos acústicos ao fim da tarde, com l… | Coimbra | 2026-12-29 | 2026-12-29 | 2026-11-24 10:00:00 | 2026-12-24 23:59:59 | 2026-12-19 23:59:59 | 0 | 3 | 10.00 | publicado | 1 | 2026-11-19 22:10:21 |
| 7 | 2 | NEOPOP | Três noites de techno no Forte de Santiago… | Viana do Castelo | 2027-01-23 | 2027-01-25 | 2026-11-29 10:00:00 | 2027-01-18 23:59:59 | 2027-01-13 23:59:59 | 0 | 6000 | 105.00 | publicado | 1 | 2026-11-14 22:10:21 |
| 8 | 2 | Awakenings Festival | Fim de semana de techno ao ar livre em Bee… | Hilvarenbeek (Países Baixos) | 2027-02-07 | 2027-02-09 | 2026-12-02 10:00:00 | 2027-02-02 23:59:59 | 2027-01-28 23:59:59 | 0 | 40000 | 234.95 | publicado | 1 | 2026-11-19 22:10:21 |
| 9 | 2 | Time Warp | Uma noite inteira de techno na Maimarkthal… | Mannheim (Alemanha) | 2027-02-22 | 2027-02-23 | 2026-12-06 10:00:00 | 2027-02-17 23:59:59 | 2027-02-12 23:59:59 | 0 | 20000 | 89.00 | publicado | 1 | 2026-11-24 22:10:21 |

## festival_staff

Staff associado a cada festival. Remover = `ativo` 0 (RN12).

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_festival` | bigint unsigned | PK, FK → festival.id_festival | não |  |
| `id_utilizador` | bigint unsigned | PK, FK → utilizador.id_utilizador | não |  |
| `associado_em` | datetime |  | não | CURRENT_TIMESTAMP |
| `ativo` | tinyint(1) |  | não | 1 |

**Linhas (10)**

| id_festival | id_utilizador | associado_em | ativo |
|---|---|---|---|
| 1 | 4 | 2026-11-14 22:10:21 | 1 |
| 1 | 5 | 2026-11-14 22:10:21 | 1 |
| 2 | 4 | 2026-12-04 22:10:21 | 1 |
| 2 | 6 | 2026-12-04 22:10:21 | 0 |
| 4 | 5 | 2026-09-15 22:10:21 | 1 |
| 6 | 6 | 2026-11-29 22:10:21 | 1 |
| 7 | 4 | 2026-12-07 22:10:21 | 1 |
| 7 | 5 | 2026-12-07 22:10:21 | 1 |
| 8 | 4 | 2026-12-09 22:10:21 | 1 |
| 9 | 4 | 2026-12-11 22:10:21 | 1 |

## artista

Catálogo de artistas (fictícios), partilhado por todos os festivais.

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_artista` | bigint unsigned | PK | não | auto_increment |
| `nome` | varchar(160) | índice | não |  |
| `genero` | varchar(80) |  | sim |  |
| `biografia` | text |  | sim |  |

**Linhas (64)**

| id_artista | nome | genero | biografia |
|---|---|---|---|
| 1 | Maré Alta | Pop rock | Banda do Porto com dois álbuns editados. |
| 2 | Os Navegantes | Folk | Coletivo de música tradicional com arranjo… |
| 3 | Luna Ferreira | Indie pop | Cantora e compositora revelação. |
| 4 | DJ Cardume | Eletrónica | DJ e produtor de house e techno. |
| 5 | Trio Granito | Jazz | Trio de piano, contrabaixo e bateria. |
| 6 | Clara Vento | Fado | Fadista com raízes em Coimbra. |
| 7 | Sete Colinas | Rock | Banda de rock alternativo de Lisboa. |
| 8 | Quarteto Montanha | Jazz | Quarteto de jazz contemporâneo. |
| 9 | Neon Lusitano | Eletrónica | Projeto de synthwave e eletrónica ao vivo. |
| 10 | Coro do Vale | Tradicional | Coro de vozes polifónicas. |
| 11 | Ferro Velho | Hard rock | Banda de hard rock com 20 anos de carreira. |
| 12 | Ana Lua | Acústico | Voz e guitarra em formato intimista. |
| 13 | I Hate Models | Techno | DJ e produtor francês de techno industrial. |
| 14 | Charlotte de Witte | Techno | DJ e produtora belga. |
| 15 | Joseph Capriati b2b Freddy K | Techno | Set a dois. |
| 16 | Peach | House | — |
| 17 | Aurora Halal | Techno | — |
| 18 | BIIA | Techno | — |
| 19 | Richie Hawtin | Techno | DJ e produtor anglo-canadiano, também conh… |
| 20 | Pan-Pot | Techno | Dupla alemã de Berlim. |
| 21 | KlangKuenstler | Techno | — |
| 22 | Steffi | Techno | — |
| 23 | Ben Klock | Techno | DJ alemão, residente do Berghain. |
| 24 | Dax J | Techno | — |
| 25 | Jeff Mills | Techno | Um dos pioneiros do techno de Detroit. |
| 26 | Rødhåd | Techno | — |
| 27 | Sven Väth | Techno | DJ alemão, fundador da Cocoon. |
| 28 | Héctor Oaks | Techno | — |
| 29 | Daria Kolosova b2b IMOGEN | Techno | Set a dois. |
| 30 | Nina Kraviz | Techno | — |
| 31 | Saidah | Techno | — |
| 32 | Pegassi | Techno | — |
| 33 | Patrick Mason | Techno | — |
| 34 | Dj Gigola x Funk Tribu | Techno | Set a dois. |
| 35 | Amelie Lens | Techno | DJ e produtora belga. |
| 36 | Bullzeye | Techno | — |
| 37 | Elli Acula | Techno | — |
| 38 | Marrøn | Techno | — |
| 39 | DJ Rush | Techno | — |
| 40 | Speedy J | Techno | — |
| 41 | Benja & Franc Fala | House | Set a dois. |
| 42 | Adam Ten | House | — |
| 43 | Miss Monique | Techno | — |
| 44 | Enrico Sangiuliano | Techno | — |
| 45 | Joris Voorn & Kevin de Vries | Techno | Set a dois. |
| 46 | Joseph Capriati | Techno | — |
| 47 | Adam Beyer | Techno | DJ sueco, fundador da Drumcode. |
| 48 | She/her | Techno | — |
| 49 | Grace Dahl | Techno | — |
| 50 | Adiel | Techno | — |
| 51 | Len Faki | Techno | — |
| 52 | FJAAK | Techno | — |
| 53 | Fadi Mohem | Techno | — |
| 54 | Âme | House | — |
| 55 | Anfisa Letyago b2b Héctor Oaks | Techno | Set a dois. |
| 56 | Ben Klock b2b Adiel | Techno | Set a dois. |
| 57 | VTSS b2b Anetha | Techno | Set a dois. |
| 58 | Chris Liebing b2b Speedy J | Techno | Set a dois. |
| 59 | David Löhlein | Techno | — |
| 60 | Lee Ann Roberts | Techno | — |
| 61 | Paula Temple | Techno | — |
| 62 | Dax J b2b SPFDJ | Techno | Set a dois. |
| 63 | 999999999 | Techno | Dupla italiana. |
| 64 | Kobosil | Techno | — |

## festival_artista

Que artistas participam em cada festival (N:M).

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_festival` | bigint unsigned | PK, FK → festival.id_festival | não |  |
| `id_artista` | bigint unsigned | PK, FK → artista.id_artista | não |  |

**Linhas (74)**

| id_festival | id_artista |
|---|---|
| 1 | 1 |
| 1 | 2 |
| 1 | 6 |
| 1 | 7 |
| 2 | 1 |
| 2 | 3 |
| 2 | 4 |
| 2 | 9 |
| 3 | 5 |
| 3 | 8 |
| 4 | 2 |
| 4 | 7 |
| 4 | 11 |
| 5 | 4 |
| 5 | 9 |
| 6 | 6 |
| 6 | 12 |
| 7 | 13 |
| 7 | 14 |
| 7 | 15 |
| 7 | 16 |
| 7 | 17 |
| 7 | 18 |
| 7 | 19 |
| 7 | 20 |
| 7 | 21 |
| 7 | 22 |
| 7 | 23 |
| 7 | 24 |
| 7 | 25 |
| 7 | 26 |
| 7 | 27 |
| 7 | 28 |
| 7 | 29 |
| 7 | 30 |
| 8 | 13 |
| 8 | 24 |
| 8 | 26 |
| 8 | 31 |
| 8 | 32 |
| 8 | 33 |
| 8 | 34 |
| 8 | 35 |
| 8 | 36 |
| 8 | 37 |
| 8 | 38 |
| 8 | 39 |
| 8 | 40 |
| 8 | 41 |
| 8 | 42 |
| 8 | 43 |
| 8 | 44 |
| 8 | 45 |
| 8 | 46 |
| 8 | 47 |
| 8 | 48 |
| 8 | 49 |
| 8 | 50 |
| 8 | 51 |
| 8 | 52 |
| 9 | 13 |
| 9 | 26 |
| 9 | 53 |
| 9 | 54 |
| 9 | 55 |
| 9 | 56 |
| 9 | 57 |
| 9 | 58 |
| 9 | 59 |
| 9 | 60 |
| 9 | 61 |
| 9 | 62 |
| 9 | 63 |
| 9 | 64 |

## palco

Palcos de cada festival.

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_palco` | bigint unsigned | PK | não | auto_increment |
| `id_festival` | bigint unsigned | índice, FK → festival.id_festival | não |  |
| `nome` | varchar(100) |  | não |  |

**Linhas (14)**

| id_palco | id_festival | nome |
|---|---|---|
| 1 | 1 | Palco Principal |
| 2 | 1 | Palco Rio |
| 3 | 2 | Palco Mar |
| 4 | 2 | Palco Duna |
| 5 | 3 | Auditório |
| 6 | 4 | Palco Serra |
| 7 | 5 | Palco Sol |
| 8 | 6 | Coreto |
| 9 | 7 | Neo Stage |
| 10 | 7 | Anti Stage |
| 11 | 8 | Area V |
| 12 | 8 | Area X |
| 13 | 9 | Floor 1 |
| 14 | 9 | Floor 2 |

## atuacao

Programação: artista + palco + horário (RN13).

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_atuacao` | bigint unsigned | PK | não | auto_increment |
| `id_festival` | bigint unsigned | índice, FK → festival_artista.id_festival, palco.id_festival | não |  |
| `id_palco` | bigint unsigned | índice, FK → palco.id_palco | não |  |
| `id_artista` | bigint unsigned | FK → festival_artista.id_artista | não |  |
| `inicio` | datetime |  | não |  |
| `fim` | datetime |  | não |  |

**Linhas (76)**

| id_atuacao | id_festival | id_palco | id_artista | inicio | fim |
|---|---|---|---|---|---|
| 1 | 1 | 2 | 2 | 2026-12-13 19:00:00 | 2026-12-13 20:00:00 |
| 2 | 1 | 1 | 1 | 2026-12-13 21:00:00 | 2026-12-13 22:30:00 |
| 3 | 1 | 2 | 6 | 2026-12-14 18:30:00 | 2026-12-14 19:30:00 |
| 4 | 1 | 1 | 7 | 2026-12-14 21:00:00 | 2026-12-14 22:30:00 |
| 5 | 1 | 1 | 6 | 2026-12-15 21:00:00 | 2026-12-15 22:00:00 |
| 6 | 1 | 2 | 2 | 2026-12-15 23:00:00 | 2026-12-16 00:30:00 |
| 7 | 2 | 4 | 3 | 2027-01-13 20:00:00 | 2027-01-13 21:00:00 |
| 8 | 2 | 3 | 1 | 2027-01-13 21:30:00 | 2027-01-13 23:00:00 |
| 9 | 2 | 3 | 4 | 2027-01-14 22:00:00 | 2027-01-14 23:59:00 |
| 10 | 2 | 4 | 9 | 2027-01-14 23:30:00 | 2027-01-15 01:00:00 |
| 11 | 3 | 5 | 5 | 2027-02-12 21:30:00 | 2027-02-12 23:00:00 |
| 12 | 3 | 5 | 8 | 2027-02-13 21:30:00 | 2027-02-13 23:00:00 |
| 13 | 4 | 6 | 2 | 2026-10-15 20:00:00 | 2026-10-15 21:30:00 |
| 14 | 4 | 6 | 11 | 2026-10-15 22:00:00 | 2026-10-15 23:30:00 |
| 15 | 4 | 6 | 7 | 2026-10-16 22:00:00 | 2026-10-16 23:30:00 |
| 16 | 5 | 7 | 4 | 2027-01-28 22:00:00 | 2027-01-28 23:30:00 |
| 17 | 5 | 7 | 9 | 2027-01-29 22:00:00 | 2027-01-29 23:30:00 |
| 18 | 6 | 8 | 12 | 2026-12-29 17:00:00 | 2026-12-29 18:00:00 |
| 19 | 6 | 8 | 6 | 2026-12-29 18:30:00 | 2026-12-29 19:30:00 |
| 20 | 7 | 9 | 15 | 2027-01-23 21:00:00 | 2027-01-23 23:00:00 |
| 21 | 7 | 9 | 14 | 2027-01-23 23:00:00 | 2027-01-24 01:00:00 |
| 22 | 7 | 9 | 13 | 2027-01-24 01:00:00 | 2027-01-24 03:00:00 |
| 23 | 7 | 10 | 16 | 2027-01-23 22:00:00 | 2027-01-23 23:30:00 |
| 24 | 7 | 10 | 18 | 2027-01-23 23:30:00 | 2027-01-24 01:00:00 |
| 25 | 7 | 10 | 17 | 2027-01-24 01:00:00 | 2027-01-24 03:00:00 |
| 26 | 7 | 9 | 21 | 2027-01-24 21:00:00 | 2027-01-24 23:00:00 |
| 27 | 7 | 9 | 20 | 2027-01-24 23:00:00 | 2027-01-25 01:00:00 |
| 28 | 7 | 9 | 19 | 2027-01-25 01:00:00 | 2027-01-25 03:00:00 |
| 29 | 7 | 10 | 22 | 2027-01-24 22:00:00 | 2027-01-24 23:30:00 |
| 30 | 7 | 10 | 24 | 2027-01-24 23:30:00 | 2027-01-25 01:00:00 |
| 31 | 7 | 10 | 23 | 2027-01-25 01:00:00 | 2027-01-25 03:00:00 |
| 32 | 7 | 9 | 26 | 2027-01-25 19:00:00 | 2027-01-25 21:00:00 |
| 33 | 7 | 9 | 25 | 2027-01-25 21:00:00 | 2027-01-25 23:00:00 |
| 34 | 7 | 9 | 27 | 2027-01-25 23:00:00 | 2027-01-26 02:00:00 |
| 35 | 7 | 10 | 28 | 2027-01-25 20:00:00 | 2027-01-25 21:30:00 |
| 36 | 7 | 10 | 29 | 2027-01-25 21:30:00 | 2027-01-25 23:00:00 |
| 37 | 7 | 10 | 30 | 2027-01-25 23:00:00 | 2027-01-26 01:00:00 |
| 38 | 8 | 11 | 31 | 2027-02-07 15:00:00 | 2027-02-07 17:30:00 |
| 39 | 8 | 11 | 32 | 2027-02-07 17:30:00 | 2027-02-07 19:00:00 |
| 40 | 8 | 11 | 33 | 2027-02-07 19:00:00 | 2027-02-07 20:30:00 |
| 41 | 8 | 11 | 13 | 2027-02-07 20:30:00 | 2027-02-07 22:00:00 |
| 42 | 8 | 11 | 34 | 2027-02-07 22:00:00 | 2027-02-07 23:30:00 |
| 43 | 8 | 11 | 35 | 2027-02-07 23:30:00 | 2027-02-08 01:00:00 |
| 44 | 8 | 12 | 36 | 2027-02-07 16:00:00 | 2027-02-07 18:00:00 |
| 45 | 8 | 12 | 37 | 2027-02-07 18:00:00 | 2027-02-07 19:30:00 |
| 46 | 8 | 12 | 38 | 2027-02-07 19:30:00 | 2027-02-07 21:00:00 |
| 47 | 8 | 12 | 39 | 2027-02-07 21:00:00 | 2027-02-07 23:00:00 |
| 48 | 8 | 12 | 40 | 2027-02-07 23:00:00 | 2027-02-08 01:00:00 |
| 49 | 8 | 11 | 41 | 2027-02-08 13:00:00 | 2027-02-08 15:00:00 |
| 50 | 8 | 11 | 42 | 2027-02-08 15:00:00 | 2027-02-08 16:30:00 |
| 51 | 8 | 11 | 43 | 2027-02-08 16:30:00 | 2027-02-08 18:00:00 |
| 52 | 8 | 11 | 44 | 2027-02-08 18:00:00 | 2027-02-08 19:30:00 |
| 53 | 8 | 11 | 45 | 2027-02-08 19:30:00 | 2027-02-08 21:30:00 |
| 54 | 8 | 11 | 46 | 2027-02-08 21:30:00 | 2027-02-08 23:00:00 |
| 55 | 8 | 11 | 47 | 2027-02-08 23:00:00 | 2027-02-09 01:00:00 |
| 56 | 8 | 12 | 48 | 2027-02-08 13:00:00 | 2027-02-08 14:45:00 |
| 57 | 8 | 12 | 49 | 2027-02-08 14:45:00 | 2027-02-08 16:15:00 |
| 58 | 8 | 12 | 50 | 2027-02-08 16:15:00 | 2027-02-08 18:00:00 |
| 59 | 8 | 12 | 26 | 2027-02-08 18:00:00 | 2027-02-08 19:45:00 |
| 60 | 8 | 12 | 51 | 2027-02-08 19:45:00 | 2027-02-08 21:30:00 |
| 61 | 8 | 12 | 52 | 2027-02-08 21:30:00 | 2027-02-08 23:15:00 |
| 62 | 8 | 12 | 24 | 2027-02-08 23:15:00 | 2027-02-09 01:00:00 |
| 63 | 9 | 13 | 53 | 2027-02-22 21:00:00 | 2027-02-22 22:30:00 |
| 64 | 9 | 13 | 54 | 2027-02-22 22:30:00 | 2027-02-23 00:30:00 |
| 65 | 9 | 13 | 26 | 2027-02-23 00:30:00 | 2027-02-23 02:30:00 |
| 66 | 9 | 13 | 55 | 2027-02-23 02:30:00 | 2027-02-23 04:00:00 |
| 67 | 9 | 13 | 56 | 2027-02-23 04:00:00 | 2027-02-23 05:30:00 |
| 68 | 9 | 13 | 57 | 2027-02-23 05:30:00 | 2027-02-23 07:00:00 |
| 69 | 9 | 13 | 58 | 2027-02-23 07:30:00 | 2027-02-23 08:30:00 |
| 70 | 9 | 14 | 59 | 2027-02-22 22:30:00 | 2027-02-22 23:30:00 |
| 71 | 9 | 14 | 60 | 2027-02-22 23:30:00 | 2027-02-23 01:00:00 |
| 72 | 9 | 14 | 61 | 2027-02-23 01:00:00 | 2027-02-23 02:30:00 |
| 73 | 9 | 14 | 62 | 2027-02-23 02:30:00 | 2027-02-23 04:00:00 |
| 74 | 9 | 14 | 13 | 2027-02-23 04:00:00 | 2027-02-23 05:30:00 |
| 75 | 9 | 14 | 63 | 2027-02-23 05:30:00 | 2027-02-23 07:00:00 |
| 76 | 9 | 14 | 64 | 2027-02-23 07:30:00 | 2027-02-23 08:30:00 |

## inscricao

`id_festival_ativa` é uma coluna gerada: impede duas inscrições não canceladas no mesmo festival (RN06).

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_inscricao` | bigint unsigned | PK | não | auto_increment |
| `id_participante` | bigint unsigned | índice, FK → utilizador.id_utilizador | não |  |
| `id_festival` | bigint unsigned | índice, FK → festival.id_festival | não |  |
| `estado` | enum('pendente','confirmada','cancelada') |  | não | pendente |
| `valor` | decimal(10,2) |  | não |  |
| `criada_em` | datetime |  | não | CURRENT_TIMESTAMP |
| `confirmada_em` | datetime |  | sim |  |
| `cancelada_em` | datetime |  | sim |  |
| `id_festival_ativa` | bigint unsigned |  | sim | coluna gerada |

**Linhas (25)**

| id_inscricao | id_participante | id_festival | estado | valor | criada_em | confirmada_em | cancelada_em | id_festival_ativa |
|---|---|---|---|---|---|---|---|---|
| 1 | 7 | 1 | confirmada | 35.00 | 2026-10-25 22:10:21 | 2026-10-25 22:10:21 | — | 1 |
| 2 | 8 | 1 | confirmada | 35.00 | 2026-10-30 22:10:21 | 2026-10-30 22:10:21 | — | 1 |
| 3 | 9 | 1 | confirmada | 35.00 | 2026-10-31 22:10:21 | 2026-10-31 22:10:21 | — | 1 |
| 4 | 10 | 1 | confirmada | 35.00 | 2026-11-04 22:10:21 | 2026-11-04 22:10:21 | — | 1 |
| 5 | 11 | 1 | cancelada | 35.00 | 2026-11-04 22:10:21 | 2026-11-04 22:10:21 | 2026-11-24 22:10:21 | — |
| 6 | 12 | 1 | confirmada | 35.00 | 2026-11-14 22:10:21 | 2026-11-14 22:10:21 | — | 1 |
| 7 | 7 | 2 | confirmada | 49.90 | 2026-12-05 22:10:21 | 2026-12-05 22:10:21 | — | 2 |
| 8 | 8 | 2 | pendente | 49.90 | 2026-12-06 22:10:21 | — | — | 2 |
| 9 | 9 | 2 | pendente | 49.90 | 2026-12-12 22:10:21 | — | — | 2 |
| 10 | 13 | 2 | confirmada | 49.90 | 2026-12-08 22:10:21 | 2026-12-08 22:10:21 | — | 2 |
| 11 | 14 | 2 | confirmada | 49.90 | 2026-12-11 22:10:21 | 2026-12-11 22:10:21 | — | 2 |
| 12 | 7 | 4 | confirmada | 30.00 | 2026-09-05 22:10:21 | 2026-09-05 22:10:21 | — | 4 |
| 13 | 10 | 4 | confirmada | 30.00 | 2026-09-10 22:10:21 | 2026-09-10 22:10:21 | — | 4 |
| 14 | 12 | 4 | confirmada | 30.00 | 2026-09-15 22:10:21 | 2026-09-15 22:10:21 | — | 4 |
| 15 | 8 | 6 | confirmada | 10.00 | 2026-11-26 22:10:21 | 2026-11-26 22:10:21 | — | 6 |
| 16 | 11 | 6 | confirmada | 10.00 | 2026-11-27 22:10:21 | 2026-11-27 22:10:21 | — | 6 |
| 17 | 13 | 6 | confirmada | 10.00 | 2026-11-28 22:10:21 | 2026-11-28 22:10:21 | — | 6 |
| 18 | 14 | 2 | cancelada | 49.90 | 2026-12-07 22:10:21 | 2026-12-07 22:10:21 | 2026-12-09 22:10:21 | — |
| 19 | 9 | 7 | confirmada | 105.00 | 2026-12-02 22:10:21 | 2026-12-02 22:10:21 | — | 7 |
| 20 | 12 | 7 | confirmada | 105.00 | 2026-12-04 22:10:21 | 2026-12-04 22:10:21 | — | 7 |
| 21 | 13 | 7 | pendente | 105.00 | 2026-12-13 22:10:21 | — | — | 7 |
| 22 | 14 | 8 | confirmada | 234.95 | 2026-12-05 22:10:21 | 2026-12-05 22:10:21 | — | 8 |
| 23 | 8 | 8 | confirmada | 234.95 | 2026-12-10 22:10:21 | 2026-12-10 22:10:21 | — | 8 |
| 24 | 12 | 9 | confirmada | 89.00 | 2026-12-08 22:10:21 | 2026-12-08 22:10:21 | — | 9 |
| 25 | 13 | 9 | confirmada | 89.00 | 2026-12-12 22:10:21 | 2026-12-12 22:10:21 | — | 9 |

## pagamento

Todas as tentativas de pagamento simulado. `inscricao_aprovada` (gerada) impede dois pagamentos aprovados (RN08). O método `presencial` é o pagamento registado pelo Organizador (US15).

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_pagamento` | bigint unsigned | PK | não | auto_increment |
| `id_inscricao` | bigint unsigned | índice, FK → inscricao.id_inscricao | não |  |
| `metodo` | enum('cartao','mbway','multibanco','presencial') |  | não |  |
| `resultado` | enum('aprovado','recusado') |  | não |  |
| `valor` | decimal(10,2) |  | não |  |
| `criado_em` | datetime | índice | não | CURRENT_TIMESTAMP |
| `inscricao_aprovada` | bigint unsigned | UK | sim | coluna gerada |

**Linhas (24)**

| id_pagamento | id_inscricao | metodo | resultado | valor | criado_em | inscricao_aprovada |
|---|---|---|---|---|---|---|
| 1 | 1 | cartao | aprovado | 35.00 | 2026-10-25 22:10:21 | 1 |
| 2 | 2 | mbway | aprovado | 35.00 | 2026-10-30 22:10:21 | 2 |
| 3 | 3 | multibanco | aprovado | 35.00 | 2026-10-31 22:10:21 | 3 |
| 4 | 4 | cartao | aprovado | 35.00 | 2026-11-04 22:10:21 | 4 |
| 5 | 5 | cartao | aprovado | 35.00 | 2026-11-04 22:10:21 | 5 |
| 6 | 6 | mbway | aprovado | 35.00 | 2026-11-14 22:10:21 | 6 |
| 7 | 7 | cartao | aprovado | 49.90 | 2026-12-05 22:10:21 | 7 |
| 8 | 8 | cartao | recusado | 49.90 | 2026-12-06 22:10:21 | — |
| 9 | 10 | mbway | recusado | 49.90 | 2026-12-08 21:10:21 | — |
| 10 | 10 | mbway | aprovado | 49.90 | 2026-12-08 22:10:21 | 10 |
| 11 | 18 | cartao | aprovado | 49.90 | 2026-12-07 22:10:21 | 18 |
| 12 | 11 | cartao | aprovado | 49.90 | 2026-12-11 22:10:21 | 11 |
| 13 | 12 | cartao | aprovado | 30.00 | 2026-09-05 22:10:21 | 12 |
| 14 | 13 | multibanco | aprovado | 30.00 | 2026-09-10 22:10:21 | 13 |
| 15 | 14 | mbway | aprovado | 30.00 | 2026-09-15 22:10:21 | 14 |
| 16 | 15 | cartao | aprovado | 10.00 | 2026-11-26 22:10:21 | 15 |
| 17 | 16 | mbway | aprovado | 10.00 | 2026-11-27 22:10:21 | 16 |
| 18 | 17 | cartao | aprovado | 10.00 | 2026-11-28 22:10:21 | 17 |
| 19 | 19 | mbway | aprovado | 105.00 | 2026-12-02 22:10:21 | 19 |
| 20 | 20 | cartao | aprovado | 105.00 | 2026-12-04 22:10:21 | 20 |
| 21 | 22 | cartao | aprovado | 234.95 | 2026-12-05 22:10:21 | 22 |
| 22 | 23 | multibanco | aprovado | 234.95 | 2026-12-10 22:10:21 | 23 |
| 23 | 24 | mbway | aprovado | 89.00 | 2026-12-08 22:10:21 | 24 |
| 24 | 25 | cartao | aprovado | 89.00 | 2026-12-12 22:10:21 | 25 |

## bilhete

Um por inscrição confirmada, com código QR único (RN09). `revogado_em` preenchido = cancelado.

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_bilhete` | bigint unsigned | PK | não | auto_increment |
| `id_inscricao` | bigint unsigned | UK, FK → inscricao.id_inscricao | não |  |
| `codigo_qr` | char(64) | UK | não |  |
| `emitido_em` | datetime |  | não | CURRENT_TIMESTAMP |
| `revogado_em` | datetime |  | sim |  |

**Linhas (22)**

| id_bilhete | id_inscricao | codigo_qr | emitido_em | revogado_em |
|---|---|---|---|---|
| 1 | 1 | b6ec565b7085… | 2026-10-25 22:10:21 | — |
| 2 | 2 | 7423b668a0f1… | 2026-10-30 22:10:21 | — |
| 3 | 3 | c19d1bce6a7f… | 2026-10-31 22:10:21 | — |
| 4 | 4 | 6217cc481352… | 2026-11-04 22:10:21 | — |
| 5 | 5 | 016cebc5d1d0… | 2026-11-04 22:10:21 | 2026-11-24 22:10:21 |
| 6 | 6 | 579f6101eef7… | 2026-11-14 22:10:21 | — |
| 7 | 7 | 724adb081dea… | 2026-12-05 22:10:21 | — |
| 10 | 10 | 56f37eb07eed… | 2026-12-08 22:10:21 | — |
| 11 | 11 | cbb1f0fd8dcc… | 2026-12-11 22:10:21 | — |
| 12 | 12 | 49a0188091ff… | 2026-09-05 22:10:21 | — |
| 13 | 13 | 20d5ef35fc7e… | 2026-09-10 22:10:21 | — |
| 14 | 14 | d45a26ba6348… | 2026-09-15 22:10:21 | — |
| 15 | 15 | 3772b7c8668e… | 2026-11-26 22:10:21 | — |
| 16 | 16 | ce7f0b7b8fc7… | 2026-11-27 22:10:21 | — |
| 17 | 17 | 39aff2bfd25f… | 2026-11-28 22:10:21 | — |
| 18 | 18 | 50beb4a57c3e… | 2026-12-07 22:10:21 | 2026-12-09 22:10:21 |
| 19 | 19 | 4017cd0df237… | 2026-12-02 22:10:21 | — |
| 20 | 20 | 7546a1c15620… | 2026-12-04 22:10:21 | — |
| 22 | 22 | 51ae19db8838… | 2026-12-05 22:10:21 | — |
| 23 | 23 | f1de104d67bf… | 2026-12-10 22:10:21 | — |
| 24 | 24 | 338d1fa662c0… | 2026-12-08 22:10:21 | — |
| 25 | 25 | 88fd6d1db847… | 2026-12-12 22:10:21 | — |

## entrada

Entradas validadas pelo Staff. No máximo uma por bilhete (RN11).

**Colunas**

| Coluna | Tipo | Chave | Nulo | Por omissão / extra |
|---|---|---|---|---|
| `id_entrada` | bigint unsigned | PK | não | auto_increment |
| `id_bilhete` | bigint unsigned | UK, FK → bilhete.id_bilhete | não |  |
| `id_staff` | bigint unsigned | índice, FK → utilizador.id_utilizador | não |  |
| `validada_em` | datetime | índice | não | CURRENT_TIMESTAMP |

**Linhas (5)**

| id_entrada | id_bilhete | id_staff | validada_em |
|---|---|---|---|
| 1 | 2 | 5 | 2026-12-13 20:15:00 |
| 2 | 1 | 4 | 2026-12-13 20:40:00 |
| 3 | 3 | 4 | 2026-12-13 21:05:00 |
| 4 | 12 | 5 | 2026-10-15 19:45:00 |
| 5 | 13 | 5 | 2026-10-15 20:10:00 |
