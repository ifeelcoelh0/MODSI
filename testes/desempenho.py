"""Medição de desempenho da lista e da pesquisa de festivais (RNF01).

Acrescenta 1000 festivais publicados à base de dados, faz 30 pedidos a cada
página e mostra a média, o máximo e o tamanho de cada resposta (Tabela 6.3 do
relatório). No fim apaga os festivais acrescentados.

Usar numa instalação local, com a aplicação a correr e a base de dados já
importada (bd/01, 02 e 03). Exemplo:

    cd festivais && php -S 127.0.0.1:8000
    python testes/desempenho.py --url http://127.0.0.1:8000/index.php \
        --bd festivais --utilizador festivais --password ...

Precisa do pacote requests (pip install requests) e do cliente mysql na PATH.
"""
import argparse
import statistics
import subprocess
import time

import requests

NOME = 'Festival de Teste'
LOCAIS = ['Porto', 'Lisboa', 'Braga', 'Coimbra', 'Faro',
          'Aveiro', 'Viseu', 'Leiria', 'Évora', 'Guimarães']


def mysql(args, sql, saida=False):
    cmd = ['mysql', '-u', args.utilizador, f'-p{args.password}',
           '--default-character-set=utf8mb4', '-N', args.bd]
    r = subprocess.run(cmd, input=sql.encode(), capture_output=True, check=True)
    return r.stdout.decode().strip() if saida else None


def acrescentar(args):
    linhas = []
    for n in range(1, 1001):
        d = 10 + n % 300
        linhas.append(
            f"({args.organizador},'{NOME} {n:04d}','Festival gerado para medir o desempenho.',"
            f"'{LOCAIS[n % 10]}',CURDATE()+INTERVAL {d} DAY,CURDATE()+INTERVAL {d + 2} DAY,"
            f"NOW()-INTERVAL 1 DAY,NOW()+INTERVAL {d - 2} DAY,NOW()+INTERVAL {d - 3} DAY,"
            f"500,20.00,'publicado',TRUE)")
    mysql(args, "INSERT INTO festival (id_organizador,nome,descricao,localizacao,data_inicio,"
                "data_fim,inscricoes_abrem,inscricoes_fecham,cancelamento_ate,capacidade,preco,"
                "estado,ativo) VALUES " + ",".join(linhas) + ";")


def apagar(args):
    mysql(args, f"DELETE FROM festival WHERE nome LIKE '{NOME} ____';")


def medir(args):
    ajax = {'X-Requested-With': 'XMLHttpRequest'}
    hoje = time.strftime('%Y-%m-%d')
    casos = [
        ('Lista de festivais (1.ª página)', {'r': 'festivais/index'}, {}),
        ('Lista de festivais (página 50)', {'r': 'festivais/index', 'pagina': 50}, {}),
        ('Pesquisa pelo nome (AJAX)', {'r': 'festivais/index', 'pesquisa': 'Teste'}, ajax),
        ('Filtro por localização e datas (AJAX)',
         {'r': 'festivais/index', 'local': 'Porto', 'data_de': hoje, 'data_ate': '2027-12-31'}, ajax),
        ('Detalhe de um festival', {'r': 'festivais/ver', 'id': args.detalhe}, {}),
    ]
    print(f"{'Pedido':40} {'Média (ms)':>11} {'Máx. (ms)':>10} {'kB':>6}")
    for nome, params, cab in casos:
        for _ in range(3):                      # aquecimento, não conta
            requests.get(args.url, params=params, headers=cab)
        tempos, tamanho = [], 0
        for _ in range(args.repeticoes):
            t0 = time.perf_counter()
            r = requests.get(args.url, params=params, headers=cab)
            tempos.append((time.perf_counter() - t0) * 1000)
            r.raise_for_status()
            tamanho = len(r.content)
        print(f"{nome:40} {statistics.mean(tempos):11.1f} {max(tempos):10.1f} {tamanho / 1024:6.1f}")


def main():
    p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    p.add_argument('--url', default='http://127.0.0.1:8000/index.php')
    p.add_argument('--bd', default='festivais')
    p.add_argument('--utilizador', default='festivais')
    p.add_argument('--password', required=True)
    p.add_argument('--organizador', type=int, default=2, help='id do organizador dos festivais acrescentados')
    p.add_argument('--detalhe', type=int, default=2, help='id do festival usado no pedido de detalhe')
    p.add_argument('--repeticoes', type=int, default=30)
    args = p.parse_args()

    apagar(args)                                # se ficou algo de uma execução anterior
    acrescentar(args)
    try:
        publicos = mysql(args, 'SELECT COUNT(*) FROM vw_festivais_publicos;', saida=True)
        print(f'Festivais visíveis ao público: {publicos}\n')
        medir(args)
    finally:
        apagar(args)


if __name__ == '__main__':
    main()
