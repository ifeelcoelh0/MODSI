# Listas de localidades e países

Usadas pela classe `Localizacao` para só aceitar festivais em sítios que existem. Uma localidade sem país é procurada em Portugal (`Porto`, `Peso da Régua`). Fora de Portugal escreve-se `Cidade (País)` ou `Cidade, País` (`Mannheim (Alemanha)`, `Londres, Reino Unido`). A comparação ignora maiúsculas e acentos.

- `cidades.txt`: uma linha `PAÍS|nome` por localidade. Vem do [GeoNames](https://www.geonames.org/) (licença CC BY 4.0), através do pacote `geonamescache`: no mundo, as localidades com 1000 ou mais habitantes; em Portugal, a partir de 500. Os nomes noutras línguas, como "Londres" ou "Munique", só foram incluídos para as cidades com mais de 100 mil habitantes, para o ficheiro não crescer demasiado.
- `paises.txt`: uma linha `nome|PAÍS` por nome de país, em português e em inglês, a partir da norma ISO 3166 (pacote `pycountry`), mais alguns nomes de uso corrente como "Holanda" ou "EUA".

Não há chamadas a serviços externos, por isso funciona no servidor do DEE.

Para gerar os ficheiros de novo:

```
pip install geonamescache==2.0.0 pycountry
python3 gerar.py
```

Uma aldeia muito pequena pode não estar na lista. Nesse caso, usa-se o nome do concelho.
