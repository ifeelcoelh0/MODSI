#!/bin/sh
# Gera importar_no_servidor.sql a partir de ../01, ../02 e ../03.
# Uso: sh gerar.sh [nome_da_base]
#   Sem argumento, o ficheiro não escolhe a base de dados: no phpMyAdmin,
#   seleciona primeiro a base do grupo e só depois importa.
#   Com argumento, acrescenta "USE `nome_da_base`;" (não fazer commit
#   dessa versão, para o nome da conta não ficar no repositório).
BASE="$1"
cd "$(dirname "$0")"
{
cat <<EOF
-- =====================================================================
--  Sistema de Gestão de Festivais — IMPORTAÇÃO NO SERVIDOR DO ISEP
--  phpmyadmin.dee.isep.ipp.pt (MariaDB 10.11)
--
--  Como usar: no phpMyAdmin, seleciona a base de dados do grupo (coluna
--  da esquerda), abre o separador "Importar", escolhe este ficheiro e
--  carrega em "Importar".
--  Junta 01_esquema.sql + 02_vistas.sql + 03_dados_exemplo.sql.
--  ATENÇÃO: apaga e recria as tabelas da aplicação (os dados voltam ao
--  estado inicial). Ficheiro gerado por gerar.sh — alterar os 01–03.
-- =====================================================================
EOF
if [ -n "$BASE" ]; then
  printf '\nUSE `%s`;\n' "$BASE"
fi
for f in 01_esquema.sql 02_vistas.sql 03_dados_exemplo.sql; do
  printf '\n-- >>>>>>>>>>>>>>>> %s <<<<<<<<<<<<<<<<\n' "$f"
  cat "../$f"
done
} > importar_no_servidor.sql
echo "gerado: importar_no_servidor.sql${BASE:+ (base $BASE)}"
