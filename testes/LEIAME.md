# Testes HTTP

O `testes_http.py` testa a aplicação como se fosse um browser. Faz login, envia formulários com o token CSRF, chama os pedidos AJAX e vê o que volta. Passa pelos 31 casos de uso e pelas regras RN01 a RN14.

As mensagens que o script espera ver vêm do `festivais/app/lang/pt.php`. Se alguém mudar um texto lá, os testes acompanham.

## Como correr

Antes de tudo, a base de dados tem de estar criada com os scripts `bd/00` a `bd/03` e o `festivais/app/config/config.php` tem de estar preenchido.

```bash
pip install requests

# arrancar a aplicação (ou usar o XAMPP)
cd festivais && PHP_CLI_SERVER_WORKERS=4 php -S localhost:8000

# noutro terminal, na raiz do repositório
python3 testes/testes_http.py
```

Com o XAMPP, indica o endereço:

```bash
python3 testes/testes_http.py --base-url http://localhost/festivais/
```

A forma que usámos para gerar o `resultado.txt`:

```bash
python3 testes/testes_http.py --reset --db-user root --saida testes/resultado.txt
```

## Cuidados

Os testes mexem na base de dados. Criam contas, festivais e inscrições. Para voltar ao ponto de partida usa `--reset`, ou corre outra vez o `bd/01`, o `bd/02` e o `bd/03`.

Com `--db-user` o script também consegue ir à base de dados confirmar coisas que não se veem pela página, como o hash da palavra-passe ou o número de entradas registadas. Sem esse parâmetro essas verificações são saltadas. Se precisares, há ainda `--db-pass`, `--db-host` e `--db-name`.

O `bd/05_testes.sql` deve correr antes dos testes HTTP, ou então depois de repor os dados. Os testes HTTP alteram as contagens que ele confere e aparecem falhas que não são reais.

No fim o script sai com código 0 se passou tudo e 1 se alguma coisa falhou.

O `resultado.txt` tem o resultado da última vez que corremos os testes.

## Desempenho

O `desempenho.py` mede os tempos da Tabela 6.3 do relatório. Acrescenta 1000 festivais publicados, faz 30 pedidos a cada página (lista, página 50, pesquisa e filtro por AJAX, detalhe) e mostra a média, o máximo e o tamanho de cada resposta. No fim apaga os festivais que acrescentou.

```bash
python3 testes/desempenho.py --url http://127.0.0.1:8000/index.php --bd festivais --utilizador festivais --password ...
```

Precisa do `requests` e do cliente `mysql`. Os tempos dependem da máquina; a ordem de grandeza deve ser a mesma.
