"""Gera cidades.txt e paises.txt (ver LEIAME.md).

    pip install geonamescache==2.0.0 pycountry
    python3 gerar.py
"""
import json, os, re, gettext, unicodedata
import geonamescache, pycountry

AQUI = os.path.dirname(os.path.abspath(__file__))
GN = os.path.join(os.path.dirname(geonamescache.__file__), 'data')
PC = os.path.dirname(pycountry.__file__)

# Mesma tabela que Localizacao::SEM_ACENTO
ESP = {'ß': 'ss', 'æ': 'ae', 'ø': 'o', 'ł': 'l', 'đ': 'd', 'þ': 'th', 'œ': 'oe', 'ð': 'd', 'ı': 'i',
       'ħ': 'h', 'ŧ': 't', 'ŀ': 'l', 'ĸ': 'k', 'ŋ': 'n', 'ƒ': 'f', 'ǝ': 'e', 'ə': 'e'}
MAPA = {}
for cp in range(0xC0, 0x250):
    ch = chr(cp)
    if ch != ch.lower():
        continue
    base = ''.join(c for c in unicodedata.normalize('NFKD', ch) if not unicodedata.combining(c))
    if ch in ESP:
        MAPA[ch] = ESP[ch]
    elif base.isascii() and base:
        MAPA[ch] = base
MAPA.update(ESP)


def norm(s):
    s = ''.join(MAPA.get(c, c) for c in s.lower())
    s = re.sub(r"[-'’`.]", ' ', s)
    return re.sub(r'\s+', ' ', s).strip()


LATINO = re.compile(r'^[a-z0-9 ]{2,80}$')
cidades = set()


def junta(cc, nome):
    n = norm(nome)
    if LATINO.match(n):
        cidades.add(cc + '|' + n)


# Mundo: localidades com 1000+ habitantes; nomes alternativos (ex.: "Londres") só nas maiores
for c in json.load(open(os.path.join(GN, 'cities1000.json'), encoding='utf-8')).values():
    junta(c['countrycode'], c['name'])
    if c['population'] >= 100000:
        for a in c['alternatenames']:
            junta(c['countrycode'], a)
# Portugal: localidades com 500+ habitantes, com todos os nomes
for c in json.load(open(os.path.join(GN, 'cities500.json'), encoding='utf-8')).values():
    if c['countrycode'] == 'PT':
        junta('PT', c['name'])
        for a in c['alternatenames']:
            junta('PT', a)

paises = {}
tr = gettext.translation('iso3166-1', os.path.join(PC, 'locales'), languages=['pt'])
for p in json.load(open(os.path.join(PC, 'databases', 'iso3166-1.json'), encoding='utf-8'))['3166-1']:
    for n in (p['name'], p.get('common_name'), p.get('official_name')):
        if n:
            paises[norm(n)] = p['alpha_2']
            paises[norm(tr.gettext(n))] = p['alpha_2']
    paises[p['alpha_2'].lower()] = p['alpha_2']
    paises[p['alpha_3'].lower()] = p['alpha_2']
# Nomes comuns em português que a norma não usa
paises.update({
    'holanda': 'NL', 'paises baixos': 'NL', 'inglaterra': 'GB', 'escocia': 'GB', 'pais de gales': 'GB',
    'irlanda do norte': 'GB', 'uk': 'GB', 'eua': 'US', 'usa': 'US', 'estados unidos': 'US',
    'estados unidos da america': 'US', 'russia': 'RU', 'chequia': 'CZ', 'republica checa': 'CZ',
    'coreia do sul': 'KR', 'coreia do norte': 'KP', 'irao': 'IR', 'vietname': 'VN', 'siria': 'SY',
    'taiwan': 'TW', 'laos': 'LA', 'bolivia': 'BO', 'venezuela': 'VE', 'tanzania': 'TZ', 'moldavia': 'MD',
    'macedonia do norte': 'MK', 'vaticano': 'VA', 'kosovo': 'XK', 'cabo verde': 'CV', 'guine bissau': 'GW',
    'timor leste': 'TL', 'sao tome e principe': 'ST', 'turquia': 'TR', 'alemanha': 'DE', 'espanha': 'ES',
    'franca': 'FR'})

with open(os.path.join(AQUI, 'cidades.txt'), 'w', encoding='ascii') as f:
    f.write('\n'.join(sorted(cidades)) + '\n')
with open(os.path.join(AQUI, 'paises.txt'), 'w', encoding='ascii') as f:
    f.write('\n'.join(sorted(k + '|' + v for k, v in paises.items() if re.match(r'^[a-z0-9 ]+$', k))) + '\n')
print(len(cidades), 'localidades,', len(paises), 'nomes de países')
