#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Testes de aceitação HTTP — Plataforma de Gestão de Festivais (MODSI).

Faz pedidos HTTP reais à aplicação a correr (Apache/XAMPP ou `php -S`) e confere
as regras de negócio (RN01–RN14) e os casos de uso (UC01–UC31). Não importa
código PHP: tudo passa pelo router (index.php?r=controlador/acao), com sessões,
tokens CSRF e formulários como num browser.

Pré-requisitos
  * base de dados criada com bd/00 a bd/03 (dados de exemplo, palavra-passe
    Demo1234!), config.php preenchido e a aplicação a responder em --base-url;
  * Python 3.9+ e `pip install requests`.

Utilização
  python3 testes/testes_http.py                          # http://localhost:8000/
  python3 testes/testes_http.py --base-url http://localhost/festivais/
  python3 testes/testes_http.py --reset --db-user root   # repõe os dados antes

Os testes ALTERAM a base de dados (criam contas, festivais, inscrições).
Para voltar ao estado inicial: correr outra vez bd/01, bd/02 e bd/03 ou usar --reset.
Os dados de exemplo usam datas relativas ao dia em que o script 03 foi executado,
por isso convém repor os dados no próprio dia em que se corre os testes.

Os textos esperados vêm de app/lang/pt.php, por isso os testes seguem as
mensagens da própria aplicação. Termina com código 0 se tudo passou, 1 caso contrário.
"""
import argparse
import html
import os
import re
import subprocess
import sys
import threading
import time
import uuid
from urllib.parse import unquote
from datetime import datetime, timedelta

try:
    import requests
except ImportError:
    sys.exit("Falta o módulo 'requests': pip install requests")

try:
    from zoneinfo import ZoneInfo
    AGORA = datetime.now(ZoneInfo("Europe/Lisbon")).replace(tzinfo=None)
except Exception:                                    # sem tzdata
    AGORA = datetime.now()

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PASSWORD = "Demo1234!"

# ----------------------------------------------------------------------------
#  Textos da aplicação (app/lang/pt.php)
# ----------------------------------------------------------------------------
def carregar_textos():
    textos = {}
    caminho = os.path.join(RAIZ, "festivais", "app", "lang", "pt.php")
    padrao = re.compile(r"^\s*'([^']+)'\s*=>\s*'((?:[^'\\]|\\.)*)'\s*,?\s*(?://.*)?$")
    with open(caminho, encoding="utf-8") as f:
        for linha in f:
            m = padrao.match(linha)
            if m:
                textos[m.group(1)] = m.group(2).replace("\\'", "'").replace("\\\\", "\\")
    return textos


TEXTOS = carregar_textos()


def T(chave):
    if chave not in TEXTOS:
        raise KeyError("chave de tradução inexistente: " + chave)
    return TEXTOS[chave]


# ----------------------------------------------------------------------------
#  Cliente HTTP (uma sessão = um browser)
# ----------------------------------------------------------------------------
class Resp:
    def __init__(self, r):
        self.r = r
        self.status = r.status_code
        self.url = r.url
        self.texto = html.unescape(r.text)
        self.final = unquote(r.url)
        self.redirecionou = bool(r.history)
        self.primeiro_status = r.history[0].status_code if r.history else r.status_code

    def tem(self, texto):
        return texto in self.texto

    def json(self):
        return self.r.json()


class Cliente:
    def __init__(self, base):
        self.base = base if base.endswith("/") else base + "/"
        self.s = requests.Session()
        self.s.headers["Accept-Language"] = "pt"
        self._csrf = None

    def url(self, rota, **params):
        q = {"r": rota}
        q.update(params)
        return self.base + "index.php"

    def get(self, rota, ajax=False, seguir=True, **params):
        h = {"X-Requested-With": "XMLHttpRequest"} if ajax else {}
        r = self.s.get(self.base + "index.php", params=dict(r=rota, **params),
                       headers=h, allow_redirects=seguir, timeout=20)
        return Resp(r)

    def csrf(self, forcar=False):
        if self._csrf and not forcar:
            return self._csrf
        for rota in ("festivais/index", "auth/login", "perfil/index"):
            p = self.get(rota)
            m = re.search(r'name="csrf" value="([0-9a-f]{64})"', p.r.text)
            if m:
                self._csrf = m.group(1)
                return self._csrf
        raise RuntimeError("não encontrei o token CSRF")

    def post(self, rota, dados=None, ajax=False, csrf=True, seguir=True, **params):
        dados = dict(dados or {})
        if csrf and "csrf" not in dados:
            dados["csrf"] = self.csrf()
        h = {"X-Requested-With": "XMLHttpRequest"} if ajax else {}
        r = self.s.post(self.base + "index.php", params=dict(r=rota, **params),
                        data=dados, headers=h, allow_redirects=seguir, timeout=20)
        return Resp(r)

    # --- atalhos ---
    def login(self, email, password=PASSWORD):
        self._csrf = None
        return self.post("auth/login", {"email": email, "password": password})

    def logout(self):
        self.post("auth/logout")
        self._csrf = None


def novo(base):
    return Cliente(base)


# ----------------------------------------------------------------------------
#  Mini-framework de testes
# ----------------------------------------------------------------------------
class Resultados:
    def __init__(self):
        self.linhas = []        # (id, uc, descricao, ok, detalhe)
        self.contador = 0

    def registar(self, uc, descricao, ok, detalhe=""):
        self.contador += 1
        self.linhas.append(("T%03d" % self.contador, uc, descricao, ok, detalhe))
        marca = "OK   " if ok else "FALHA"
        print("  [%s] T%03d %-9s %s%s" % (marca, self.contador, uc, descricao,
                                         "" if ok else "  -> " + detalhe))


R = Resultados()


def teste(uc, descricao, condicao, detalhe=""):
    R.registar(uc, descricao, bool(condicao), detalhe)


def secao(titulo):
    print("\n== " + titulo)


def codigo(resp):
    return resp.status


def lista_final(resp):
    """Página final depois de redirecionamentos, sem querystring ruidosa."""
    return resp.final


# ----------------------------------------------------------------------------
#  Utilitários
# ----------------------------------------------------------------------------
def sql(args, consulta):
    """Executa SQL no cliente mysql (opcional). Devolve texto ou None."""
    if not args.db_user:
        return None
    cmd = ["mysql", "-N", "-B", "-u", args.db_user, "-h", args.db_host, args.db_name, "-e", consulta]
    env = dict(os.environ)
    if args.db_pass:
        env["MYSQL_PWD"] = args.db_pass
    try:
        return subprocess.run(cmd, capture_output=True, text=True, env=env, timeout=30, check=True).stdout.strip()
    except Exception:
        return None


def repor_bd(args):
    env = dict(os.environ)
    if args.db_pass:
        env["MYSQL_PWD"] = args.db_pass
    for script in ("01_esquema.sql", "02_vistas.sql", "03_dados_exemplo.sql"):
        with open(os.path.join(RAIZ, "bd", script), "rb") as f:
            subprocess.run(["mysql", "-u", args.db_user, "-h", args.db_host, args.db_name],
                           stdin=f, env=env, check=True)
    print("Base de dados reposta (01, 02, 03).")


def dh(d):
    return d.strftime("%Y-%m-%dT%H:%M")


def data(d):
    return d.strftime("%Y-%m-%d")


def dados_festival(nome, inicio, fim, abrem, fecham, cancela, capacidade=50, preco="12,50", local="Porto"):
    return {
        "nome": nome, "descricao": "Festival de teste automático", "localizacao": local,
        "data_inicio": data(inicio), "data_fim": data(fim),
        "inscricoes_abrem": dh(abrem), "inscricoes_fecham": dh(fecham), "cancelamento_ate": dh(cancela),
        "capacidade": str(capacidade), "preco": preco,
    }


def id_do_url(resp, parametro="id"):
    m = re.search(r"[?&]%s=(\d+)" % parametro, resp.final)
    return int(m.group(1)) if m else None


def criar_festival(org, dados):
    r = org.post("organizador/novo", dados)
    return r, id_do_url(r)


def registar_participante(base, prefixo="p"):
    c = novo(base)
    email = "%s_%s@teste.pt" % (prefixo, uuid.uuid4().hex[:10])
    r = c.post("auth/registo", {"nome": "Participante Teste", "email": email,
                                "password": PASSWORD, "password_confirmacao": PASSWORD})
    c._csrf = None
    return c, email, r


def inscrever_e_pagar(c, id_festival):
    """Devolve (id_inscricao, resposta do pagamento)."""
    r = c.post("participante/inscrever", {"id_festival": id_festival})
    iid = id_do_url(r)
    if not iid:
        return None, r
    p = c.post("participante/pagar", {"metodo": "cartao"}, id=iid)
    return iid, p


def codigo_do_bilhete(c, id_inscricao):
    r = c.get("participante/bilhete", id=id_inscricao)
    m = re.search(r"[?&]c=([0-9a-f]{64})", r.texto)
    if not m:
        m = re.search(r"\b([0-9a-f]{64})\b", r.texto)
    return m.group(1) if m else None


# ----------------------------------------------------------------------------
#  Blocos de testes
# ----------------------------------------------------------------------------
def testes_router_e_publico(base):
    secao("Router e área pública (UC01–UC05, RN03)")
    v = novo(base)

    r = v.get("foo/bar")
    teste("Router", "controlador inexistente devolve 404", r.status == 404, str(r.status))
    r = v.get("festivais/naoexiste")
    teste("Router", "ação inexistente devolve 404", r.status == 404, str(r.status))
    r = v.get("FESTIVAIS/index")
    teste("Router", "rota com maiúsculas é rejeitada (404)", r.status == 404, str(r.status))
    r = v.get("festivais/index/../../x")
    teste("Router", "rota com caracteres inválidos é rejeitada (404)", r.status == 404, str(r.status))
    r = v.get("controller/render")
    teste("Router", "métodos herdados/protegidos não são chamáveis por URL", r.status == 404, str(r.status))

    r = v.get("festivais/index")
    teste("UC01", "lista de festivais responde 200", r.status == 200, str(r.status))
    teste("UC01", "mostra festivais publicados e ativos", r.tem("Atlântico Fest") and r.tem("Sons do Douro"))
    teste("UC01 RN03", "não mostra festival em rascunho", not r.tem("Noites de Jazz de Braga"))
    teste("UC01 RN03", "não mostra festival desativado pelo administrador", not r.tem("Eletrónica Algarve"))

    r = v.get("festivais/index", ajax=True, pesquisa="Atl")
    teste("UC02", "pesquisa por nome (AJAX) devolve só o festival pesquisado",
          r.status == 200 and r.tem("Atlântico Fest") and not r.tem("Sons do Douro"))
    teste("UC02", "a resposta AJAX é um fragmento (sem layout completo)", "<html" not in r.texto.lower())
    r = v.get("festivais/index", ajax=True, pesquisa="zzzz-nao-existe")
    teste("UC02", "pesquisa sem resultados mostra mensagem", r.status == 200 and not r.tem("Atlântico Fest"))

    # Datas relativas a hoje, como as dos dados de exemplo: o Atlântico Fest começa
    # daqui a 30 dias e o Acústico no Jardim daqui a 15.
    hoje = datetime.now().date()
    r = v.get("festivais/index", ajax=True, data_de=str(hoje + timedelta(days=25)),
              data_ate=str(hoje + timedelta(days=35)))
    teste("UC03", "filtro por data devolve só festivais desse intervalo",
          r.tem("Atlântico Fest") and not r.tem("Acústico no Jardim"))
    r = v.get("festivais/index", data_de="2027-02-01", data_ate="2027-01-01")
    teste("UC03", "intervalo de datas invertido mostra erro", r.tem(T("festival.erro_intervalo")))
    r = v.get("festivais/index", data_de="lixo")
    teste("UC03", "data inválida é ignorada sem erro 500", r.status == 200)
    r = v.get("festivais/index", pesquisa="' OR 1=1 --")
    teste("UC02", "pesquisa com SQL não provoca erro (prepared statements)", r.status == 200)
    r = v.get("festivais/index", pesquisa="<script>alert(1)</script>")
    teste("RNF XSS", "texto pesquisado é escapado no HTML (sem <script> injetado)",
          r.status == 200 and "<script>alert(1)</script>" not in r.r.text)
    r = v.get("festivais/index", pagina="9999")
    teste("UC01", "página fora do intervalo é ajustada", r.status == 200)

    r = v.get("festivais/ver", id=2)
    teste("UC04", "detalhe de festival publicado responde 200", r.status == 200 and r.tem("Atlântico Fest"))
    r = v.get("festivais/ver", id=3)
    teste("UC04 RN03", "festival em rascunho não é visível (redireciona para a lista)",
          r.redirecionou and "festivais/index" in r.final)
    r = v.get("festivais/ver", id=5)
    teste("UC04 RN03", "festival desativado não é visível", r.redirecionou and "festivais/index" in r.final)
    r = v.get("festivais/ver", id=999999)
    teste("UC04", "festival inexistente redireciona para a lista", r.redirecionou)
    r = v.get("festivais/ver", id="abc")
    teste("UC04", "id não numérico não provoca erro 500", r.status in (200, 404) and r.status != 500)
    r = v.get("festivais/ver", id=1)
    teste("UC05", "detalhe mostra palcos da programação", r.tem("Palco Principal") and r.tem("Palco Rio"))


def testes_autenticacao(base):
    secao("Autenticação, perfis e CSRF (UC06–UC09, RN01, RN02)")
    v = novo(base)

    for rota, nome in (("participante/index", "participante"), ("organizador/index", "organizador"),
                       ("staff/index", "staff"), ("admin/index", "admin"), ("perfil/index", "perfil")):
        r = v.get(rota, seguir=False)
        teste("RNF acesso", "visitante em %s é enviado para o login" % nome,
              r.status in (301, 302, 303) and "auth/login" in unquote(r.r.headers.get("Location", "")), str(r.status))

    # --- registo (UC06) ---
    r = v.post("auth/registo", {"nome": "A", "email": "nao-e-email", "password": "123",
                                "password_confirmacao": "456"})
    teste("UC06", "registo com dados inválidos é recusado (nome, email, palavra-passe)",
          r.status == 200 and r.tem(T("validacao.nome")) and r.tem(T("validacao.email")))
    r = v.post("auth/registo", {"nome": "Teste Pw", "email": "pw_%s@teste.pt" % uuid.uuid4().hex[:8],
                                "password": "abcdefgh", "password_confirmacao": "abcdefgi"})
    teste("UC06", "palavras-passe diferentes são recusadas", r.tem(T("validacao.password_diferente")))
    r = v.post("auth/registo", {"nome": "Teste Pw", "email": "pw_%s@teste.pt" % uuid.uuid4().hex[:8],
                                "password": "abc", "password_confirmacao": "abc"})
    teste("UC06", "palavra-passe curta é recusada", r.tem(T("validacao.password_curta").replace("{n}", "8")))
    r = v.post("auth/registo", {"nome": "Duplicado", "email": "participante1@festivais.pt",
                                "password": PASSWORD, "password_confirmacao": PASSWORD})
    teste("UC06 RN01", "email já registado é recusado", r.tem(T("erro.EMAIL_JA_REGISTADO")))
    r = v.post("auth/registo", {"nome": "Duplicado", "email": "PARTICIPANTE1@FESTIVAIS.PT",
                                "password": PASSWORD, "password_confirmacao": PASSWORD})
    teste("UC06 RN01", "unicidade do email não depende de maiúsculas/minúsculas",
          r.tem(T("erro.EMAIL_JA_REGISTADO")))

    c, email, r = registar_participante(base)
    teste("UC06", "registo válido cria conta e inicia sessão (redireciona para a área do participante)",
          "participante/index" in r.final and r.status == 200, r.final)
    r = c.get("admin/index")
    teste("UC06 RN01", "conta nova tem perfil Participante (sem acesso a admin: 403)", r.status == 403, str(r.status))
    r = c.get("organizador/index")
    teste("RNF acesso", "participante não acede à área do organizador (403)", r.status == 403, str(r.status))
    r = c.get("staff/index")
    teste("RNF acesso", "participante não acede à área do staff (403)", r.status == 403, str(r.status))

    # --- login (UC07) ---
    v2 = novo(base)
    r = v2.login("participante1@festivais.pt", "errada")
    teste("UC07", "palavra-passe errada: mensagem genérica", r.tem(T("erro.CREDENCIAIS_INVALIDAS")))
    r2 = novo(base).login("naoexiste@festivais.pt", "qualquer")
    teste("UC07", "email inexistente dá a mesma mensagem (não revela se o email existe)",
          r2.tem(T("erro.CREDENCIAIS_INVALIDAS")))
    r = novo(base).login("desativado@festivais.pt")
    teste("UC07 RN02", "conta desativada não inicia sessão", r.tem(T("erro.CONTA_DESATIVADA")))

    for email, destino, nome in (("admin@festivais.pt", "admin/index", "administrador"),
                                 ("organizador1@festivais.pt", "organizador/index", "organizador"),
                                 ("staff1@festivais.pt", "staff/index", "staff"),
                                 ("participante1@festivais.pt", "participante/index", "participante")):
        x = novo(base)
        r = x.login(email)
        teste("UC07", "login de %s abre a respetiva área" % nome, destino in r.final and r.status == 200, r.final)

    # sessão e CSRF
    r = novo(base).post("auth/login", {"email": "admin@festivais.pt", "password": PASSWORD}, csrf=False)
    teste("RNF CSRF", "POST sem token CSRF é rejeitado (419)", r.status == 419, str(r.status))
    r = novo(base).post("auth/login", {"email": "admin@festivais.pt", "password": PASSWORD, "csrf": "0" * 64})
    teste("RNF CSRF", "POST com token CSRF errado é rejeitado (419)", r.status == 419, str(r.status))
    x = novo(base)
    x.login("participante1@festivais.pt")
    cookie_antes = x.s.cookies.get("festivais_sessao")
    y = novo(base)
    y.get("auth/login")
    antes = y.s.cookies.get("festivais_sessao")
    y.login("participante1@festivais.pt")
    depois = y.s.cookies.get("festivais_sessao")
    teste("RNF sessão", "o identificador de sessão muda após o login (anti-fixação)", antes != depois)
    cookies = [c for c in y.s.cookies if c.name == "festivais_sessao"]
    teste("RNF sessão", "cookie de sessão é HttpOnly", bool(cookies) and cookies[0].has_nonstandard_attr("HttpOnly"))

    # --- logout (UC08) ---
    x.get("auth/logout")
    r = x.get("participante/index", seguir=False)
    teste("UC08", "logout por GET não termina a sessão", r.status == 200, str(r.status))
    x.logout()
    r = x.get("participante/index", seguir=False)
    teste("UC08", "logout por POST termina a sessão", r.status in (301, 302, 303), str(r.status))

    # --- perfil (UC09) ---
    c, email, _ = registar_participante(base)
    r = c.post("perfil/index", {"nome": "Nome Novo Teste", "email": email, "idioma": "pt"})
    teste("UC09", "alterar nome do perfil", r.tem(T("perfil.atualizado")) and r.tem("Nome Novo Teste"))
    r = c.post("perfil/index", {"nome": "X", "email": email, "idioma": "pt"})
    teste("UC09", "nome inválido é recusado", r.tem(T("validacao.nome")))
    r = c.post("perfil/index", {"nome": "Nome Novo Teste", "email": email, "idioma": "xx"})
    teste("UC09", "idioma inválido é recusado", r.tem(T("validacao.idioma")))
    r = c.post("perfil/index", {"nome": "Nome Novo Teste", "email": "isto-nao-e-email", "idioma": "pt"})
    teste("UC09 US22", "email inválido no perfil é recusado", r.tem(T("validacao.email")))
    r = c.post("perfil/index", {"nome": "Nome Novo Teste", "email": "participante1@festivais.pt", "idioma": "pt"})
    teste("UC09 US22", "email de outra conta é recusado (duplicado)", r.tem(T("erro.EMAIL_JA_REGISTADO")))
    novo_email = "novo_" + email
    r = c.post("perfil/index", {"nome": "Nome Novo Teste", "email": novo_email, "idioma": "pt"})
    teste("UC09 US22", "alterar o email do perfil", r.tem(T("perfil.atualizado")) and r.tem(novo_email))
    r = novo(base).login(novo_email)
    teste("UC09 US22", "o login passa a ser feito com o email novo", "participante/index" in r.final or r.tem(T("menu.sair")), r.final)
    r = novo(base).login(email)
    teste("UC09 US22", "o email antigo deixa de dar acesso", r.tem(T("erro.CREDENCIAIS_INVALIDAS")))
    email = novo_email
    r = c.post("perfil/index", {"nome": "Nome Novo Teste", "email": email, "idioma": "en"})
    teste("UC09 RNF08", "mudar idioma para inglês muda a interface", r.status == 200 and not r.tem(T("perfil.atualizado")))
    r = c.post("perfil/index", {"nome": "Nome Novo Teste", "email": email, "idioma": "pt"})
    r = c.post("perfil/password", {"password_atual": "errada!!", "password": "Nova1234!", "password_confirmacao": "Nova1234!"})
    teste("UC09", "alterar palavra-passe com a atual errada é recusado", r.tem(T("erro.PASSWORD_ATUAL_ERRADA")))
    r = c.post("perfil/password", {"password_atual": PASSWORD, "password": "Nova1234!", "password_confirmacao": "Outra1234!"})
    teste("UC09", "nova palavra-passe e confirmação diferentes são recusadas", r.tem(T("validacao.password_diferente")))
    r = c.post("perfil/password", {"password_atual": PASSWORD, "password": "Nova1234!", "password_confirmacao": "Nova1234!"})
    teste("UC09", "alterar palavra-passe com sucesso", r.tem(T("perfil.password_alterada")))
    n = novo(base)
    teste("UC09", "a palavra-passe antiga deixa de funcionar", n.login(email, PASSWORD).tem(T("erro.CREDENCIAIS_INVALIDAS")))
    n = novo(base)
    teste("UC09", "a palavra-passe nova funciona", "participante/index" in n.login(email, "Nova1234!").final)


def testes_participante(base, args):
    secao("Participante: inscrição, pagamento, bilhete, cancelamento (UC10–UC14, RN05–RN10)")
    p, email, _ = registar_participante(base)

    # festival 2 (Atlântico Fest): aberto, 1000 lugares, cancelamento_ate no futuro
    r = p.post("participante/inscrever", {"id_festival": 2})
    iid = id_do_url(r)
    teste("UC10", "inscrição criada e redirecionada para o pagamento", bool(iid) and "participante/pagar" in r.final, r.final)
    teste("UC10 RN07", "o valor a pagar é o preço do festival", r.tem("49,90") or r.tem("49.90"))
    r = p.get("participante/index")
    teste("UC12", "a inscrição aparece em 'As minhas inscrições' como pendente",
          r.tem("Atlântico Fest") and r.tem(T("inscricao.pendente")))
    r = p.post("participante/inscrever", {"id_festival": 2})
    teste("UC10 RN06", "inscrição duplicada é recusada", r.tem(T("erro.INSCRICAO_DUPLICADA")))
    n = sql(args, "SELECT COUNT(*) FROM inscricao i JOIN utilizador u ON u.id_utilizador=i.id_participante "
                  "WHERE u.email='%s' AND i.id_festival=2" % email)
    if n is not None:
        teste("UC10 RN06", "só existe uma inscrição ativa na base de dados", n == "1", n)

    r = p.post("participante/pagar", {"metodo": "bitcoin"}, id=iid)
    teste("UC11", "método de pagamento inválido é recusado", r.tem(T("erro.METODO_INVALIDO")))
    r = p.post("participante/pagar", {"metodo": "mbway", "simular_recusa": "1"}, id=iid)
    teste("UC11 RN08", "pagamento recusado mantém a inscrição pendente", r.tem(T("pagamento.recusado")))
    r = p.get("participante/bilhete", id=iid)
    teste("UC13", "inscrição pendente não tem bilhete", r.tem(T("bilhete.indisponivel")))
    r = p.post("participante/pagar", {"metodo": "multibanco"}, id=iid)
    teste("UC11 RN08", "novo pagamento aprovado confirma a inscrição e emite o bilhete",
          r.tem(T("pagamento.aprovado")) and "participante/bilhete" in r.final, r.final)
    r = p.post("participante/pagar", {"metodo": "cartao"}, id=iid)
    teste("UC11 RN08", "não é possível pagar duas vezes (inscrição já não está pendente)",
          r.tem(T("erro.INSCRICAO_NAO_PENDENTE")))
    n = sql(args, "SELECT CONCAT(SUM(resultado='aprovado'),'/',SUM(resultado='recusado')) FROM pagamento WHERE id_inscricao=%s" % iid)
    if n is not None:
        teste("RN08", "base de dados: 1 pagamento aprovado e 1 recusado registados", n == "1/1", n)

    r = p.get("participante/bilhete", id=iid)
    codigo = codigo_do_bilhete(p, iid)
    teste("UC13 RN09", "bilhete tem código QR de 64 caracteres hexadecimais", bool(codigo))
    teste("UC13", "página do bilhete carrega a biblioteca de QR", "qrcode" in r.r.text.lower())

    # isolamento entre participantes (RN04-equivalente para participantes)
    r = p.get("participante/bilhete", id=1)
    teste("RNF acesso", "não se vê o bilhete de outro participante (404)", r.status == 404, str(r.status))
    r = p.get("participante/pagar", id=8)
    teste("RNF acesso", "não se paga a inscrição de outro participante (404)", r.status == 404, str(r.status))
    r = p.post("participante/cancelar", {"id": 2})
    teste("RNF acesso", "não se cancela a inscrição de outro participante", r.tem(T("erro.INSCRICAO_INEXISTENTE")))

    # cancelamento (UC14)
    r = p.post("participante/cancelar", {"id": iid})
    teste("UC14", "cancelamento dentro do prazo", r.tem(T("inscricao.cancelada_ok")))
    r = p.get("participante/bilhete", id=iid)
    teste("UC14 RN09", "o bilhete é revogado ao cancelar", r.tem(T("bilhete.indisponivel")))
    r = p.post("participante/cancelar", {"id": iid})
    teste("UC14", "cancelar duas vezes é recusado", r.tem(T("erro.INSCRICAO_JA_CANCELADA")))
    r = p.post("participante/inscrever", {"id_festival": 2})
    teste("UC10 RN06", "depois de cancelar pode inscrever-se de novo (histórico mantido)",
          "participante/pagar" in r.final and id_do_url(r) != iid, r.final)

    # regras de inscrição
    q, _, _ = registar_participante(base)
    r = q.post("participante/inscrever", {"id_festival": 1})
    teste("UC10 RN05", "inscrições fechadas (período terminou) são recusadas", r.tem(T("erro.INSCRICOES_FECHADAS")))
    r = q.post("participante/inscrever", {"id_festival": 3})
    teste("UC10 RN03", "festival em rascunho não aceita inscrições", r.tem(T("erro.INSCRICOES_FECHADAS")))
    r = q.post("participante/inscrever", {"id_festival": 5})
    teste("UC10 RN03", "festival desativado não aceita inscrições", r.tem(T("erro.INSCRICOES_FECHADAS")))
    r = q.post("participante/inscrever", {"id_festival": 4})
    teste("UC10", "festival terminado não aceita inscrições", r.tem(T("erro.INSCRICOES_FECHADAS")))
    r = q.post("participante/inscrever", {"id_festival": 999999})
    teste("UC10", "festival inexistente é recusado", r.tem(T("erro.FESTIVAL_INEXISTENTE")))
    r = q.post("participante/inscrever", {"id_festival": 6})
    teste("UC10 RN05", "lotação esgotada é recusada (festival 'Acústico no Jardim' com 3 lugares)",
          r.tem(T("erro.LOTACAO_ESGOTADA")))
    r = q.post("participante/inscrever", {}, csrf=False)
    teste("RNF CSRF", "inscrição sem token CSRF é rejeitada (419)", r.status == 419, str(r.status))
    r = q.get("participante/inscrever", id_festival=2, seguir=False)
    teste("UC10", "GET não cria inscrições", r.status in (301, 302, 303))

    # seed: cancelamento fora do prazo
    s = novo(base)
    s.login("participante1@festivais.pt")
    r = s.get("participante/index")
    teste("UC12", "participante de exemplo vê as suas inscrições", r.tem("Sons do Douro") and r.tem("Atlântico Fest"))
    r = s.post("participante/cancelar", {"id": 1})
    teste("UC14 RN10", "cancelamento depois do prazo é recusado", r.tem(T("erro.PRAZO_CANCELAMENTO_ULTRAPASSADO")))


def testes_ciclo_completo(base, args):
    """Organizador -> Participante -> Staff, num festival criado e a decorrer hoje."""
    secao("Organizador (UC15–UC21) e Staff (UC22–UC26): ciclo completo num festival a decorrer hoje")
    hoje = AGORA.replace(hour=0, minute=0, second=0, microsecond=0)
    ontem = hoje - timedelta(days=1)
    fim_hoje = hoje.replace(hour=23, minute=59)
    amanha = hoje + timedelta(days=1)
    fim_amanha = amanha.replace(hour=23, minute=59)

    org = novo(base)
    org.login("organizador1@festivais.pt")
    org2 = novo(base)
    org2.login("organizador2@festivais.pt")

    # ---------- UC15 criar ----------
    sufixo = uuid.uuid4().hex[:6]
    nome = "Festival Teste %s" % sufixo
    ok = dados_festival(nome, hoje, hoje, ontem, fim_hoje, fim_hoje, capacidade=3)
    r = org.post("organizador/novo", dict(ok, nome="X"))
    teste("UC15", "nome demasiado curto é recusado", r.tem(T("validacao.texto").replace("{min}", "2").replace("{max}", "160")))
    r = org.post("organizador/novo", dict(ok, data_fim=data(hoje - timedelta(days=2))))
    teste("UC15", "data de fim antes do início é recusada", r.tem(T("festival.erro_fim_antes_inicio")))
    r = org.post("organizador/novo", dict(ok, inscricoes_fecham=dh(fim_hoje + timedelta(days=3))))
    teste("UC15", "fecho das inscrições depois do fim do festival é recusado", r.tem(T("festival.erro_fecho_depois_fim")))
    r = org.post("organizador/novo", dict(ok, inscricoes_fecham=dh(ontem - timedelta(hours=1))))
    teste("UC15", "fecho das inscrições antes da abertura é recusado", r.tem(T("festival.erro_fecho_antes_abertura")))
    r = org.post("organizador/novo", dict(ok, cancelamento_ate=dh(fim_hoje + timedelta(days=3))))
    teste("UC15", "data limite de cancelamento depois do fim é recusada", r.tem(T("festival.erro_cancelamento_depois_fim")))
    r = org.post("organizador/novo", dict(ok, capacidade="0"))
    teste("UC15", "capacidade 0 é recusada", r.tem(T("validacao.inteiro_positivo")))
    r = org.post("organizador/novo", dict(ok, preco="-5"))
    teste("UC15", "preço negativo é recusado", r.tem(T("validacao.preco")))
    r = org.post("organizador/novo", dict(ok, data_inicio="31-02-2027"))
    teste("UC15", "data inválida é recusada", r.tem(T("validacao.data")))
    for local in ("Marte", "Mordor", "Casa do professor"):
        r = org.post("organizador/novo", dict(ok, localizacao=local))
        teste("UC15", "localização inexistente é recusada (%s)" % local, r.tem(T("validacao.localizacao")))
    r = org.post("organizador/novo", dict(ok, localizacao="Paris (Marte)"))
    teste("UC15", "país inexistente é recusado", r.tem(T("validacao.pais")))
    r = org.post("organizador/novo", dict(ok, localizacao="Lisboa (Alemanha)"))
    teste("UC15", "cidade que não pertence ao país é recusada", r.tem(T("validacao.localizacao")))
    r, fid_fora = criar_festival(org, dict(ok, nome=nome + " fora", localizacao="Mannheim (Alemanha)"))
    teste("UC15", "localização no estrangeiro com país é aceite", bool(fid_fora) and r.tem(T("festival.criado")), r.final)
    r, fid = criar_festival(org, ok)
    teste("UC15", "festival criado em rascunho e aberto para edição", bool(fid) and r.tem(T("festival.criado")), r.final)
    r = novo(base).get("festivais/ver", id=fid)
    teste("UC15 RN03", "festival em rascunho não é público", r.redirecionou and "festivais/index" in r.final)

    # ---------- RN04 ----------
    r = org2.get("organizador/festival", id=fid)
    teste("UC16 RN04", "outro organizador não vê este festival (404)", r.status == 404, str(r.status))
    r = org2.post("organizador/estado", {"acao": "publicar"}, id=fid)
    teste("UC16 RN04", "outro organizador não altera o estado (404)", r.status == 404, str(r.status))
    r = org2.post("organizador/palcos", {"nome": "Intruso"}, id=fid)
    teste("UC17 RN04", "outro organizador não cria palcos (404)", r.status == 404, str(r.status))
    r = org.get("organizador/festival", id=2)
    teste("UC16 RN04", "organizador não vê festivais de outro (festival 2 é do mesmo organizador mas festival 3 não)",
          org.get("organizador/festival", id=3).status == 404)

    # ---------- UC16 estado ----------
    r = org.post("organizador/estado", {"acao": "terminar"}, id=fid)
    teste("UC16", "rascunho não pode ser terminado", r.tem(T("erro.TRANSICAO_INVALIDA")))
    r = org.post("organizador/estado", {"acao": "inventar"}, id=fid)
    teste("UC16", "ação de estado desconhecida é recusada", r.tem(T("erro.TRANSICAO_INVALIDA")))

    # ---------- UC17 palcos ----------
    r = org.post("organizador/palcos", {"nome": "Palco A"}, id=fid)
    teste("UC17", "criar palco", r.tem(T("palco.guardado")) and r.tem("Palco A"))
    r = org.post("organizador/palcos", {"nome": "Palco A"}, id=fid)
    teste("UC17", "nome de palco repetido no mesmo festival é recusado", r.tem(T("erro.PALCO_REPETIDO")))
    r = org.post("organizador/palcos", {"nome": ""}, id=fid)
    teste("UC17", "nome de palco vazio é recusado", r.tem(T("erro.NOME_INVALIDO")))
    org.post("organizador/palcos", {"nome": "Palco B"}, id=fid)
    pagina = org.get("organizador/palcos", id=fid).r.text
    ids_palcos = [int(x) for x in re.findall(r'name="id_palco" value="(\d+)"', pagina)]
    ids_palcos = sorted(set(ids_palcos))
    teste("UC17", "os dois palcos aparecem na lista", len(ids_palcos) >= 2, str(ids_palcos))
    palco_a, palco_b = (ids_palcos + [0, 0])[:2]
    r = org.post("organizador/palcos", {"nome": "Palco A renomeado", "id_palco": palco_a}, id=fid)
    teste("UC17", "renomear palco", r.tem("Palco A renomeado"))

    # ---------- UC18 artistas ----------
    r = org.post("organizador/artistas", {"acao": "criar", "nome": "Artista Teste %s" % sufixo,
                                         "genero": "Teste", "biografia": "Biografia"}, id=fid)
    teste("UC18", "criar artista novo e associá-lo ao festival", r.tem("Artista Teste %s" % sufixo))
    r = org.post("organizador/artistas", {"acao": "criar", "nome": "", "genero": "", "biografia": ""}, id=fid)
    teste("UC18", "artista sem nome é recusado", r.tem(T("erro.NOME_INVALIDO")))
    r = org.post("organizador/artistas", {"acao": "associar", "id_artista": 1}, id=fid)
    teste("UC18", "associar artista existente do catálogo", r.tem(T("artista.atualizado")))
    r = org.post("organizador/artistas", {"acao": "associar", "id_artista": 1}, id=fid)
    teste("UC18", "artista já associado é recusado", r.tem(T("erro.ARTISTA_JA_ASSOCIADO")))
    r = org.post("organizador/artistas", {"acao": "associar", "id_artista": 999999}, id=fid)
    teste("UC18", "artista inexistente é recusado", r.tem(T("erro.ARTISTA_INEXISTENTE")))

    # US11 editar artista
    r = org.get("organizador/artistas", id=fid)
    m = re.search(r'id="nome-(\d+)" name="nome" value="Artista Teste %s"' % sufixo, r.texto)
    id_novo = int(m.group(1)) if m else 0
    teste("US11", "o artista criado pelo organizador tem formulário de edição", bool(id_novo))
    r = org.post("organizador/artistas", {"acao": "editar", "id_artista": id_novo, "nome": "Artista Editado %s" % sufixo,
                                         "genero": "Jazz", "biografia": "Nova biografia"}, id=fid)
    teste("US11", "editar nome, género e biografia do artista", r.tem(T("artista.atualizado")) and r.tem("Artista Editado %s" % sufixo))
    r = org.post("organizador/artistas", {"acao": "editar", "id_artista": id_novo, "nome": "", "genero": "", "biografia": ""}, id=fid)
    teste("US11", "editar com nome vazio é recusado", r.tem(T("erro.NOME_INVALIDO")))
    r = org.post("organizador/artistas", {"acao": "editar", "id_artista": 12, "nome": "Pirata", "genero": "", "biografia": ""}, id=fid)
    teste("US11", "artista que não está no festival não se edita", r.tem(T("erro.ARTISTA_INEXISTENTE")))
    org.post("organizador/artistas", {"acao": "associar", "id_artista": 9}, id=fid)
    r = org.post("organizador/artistas", {"acao": "editar", "id_artista": 9, "nome": "Pirata", "genero": "", "biografia": ""}, id=fid)
    teste("US11", "artista partilhado com festivais de outro organizador não se edita", r.tem(T("erro.ARTISTA_PARTILHADO")) and not r.tem("Pirata"))
    org.post("organizador/artistas", {"acao": "remover", "id_artista": 9}, id=fid)
    r = org2.post("organizador/artistas", {"acao": "editar", "id_artista": id_novo, "nome": "Pirata", "genero": "", "biografia": ""}, id=fid)
    teste("US11 RN04", "outro organizador não edita artistas deste festival (404)", r.status == 404, str(r.status))

    # ---------- UC19 programação ----------
    a1 = hoje.replace(hour=20)
    r = org.post("organizador/programacao", {"id_palco": palco_a, "id_artista": 1, "inicio": dh(a1), "fim": dh(a1 + timedelta(hours=2))}, id=fid)
    teste("UC19", "criar atuação", r.tem(T("atuacao.guardada")))
    r = org.post("organizador/programacao", {"id_palco": palco_a, "id_artista": 1,
                                             "inicio": dh(a1 + timedelta(hours=1)), "fim": dh(a1 + timedelta(hours=3))}, id=fid)
    teste("UC19 RN13", "atuação sobreposta no mesmo palco é recusada", r.tem(T("erro.ATUACAO_SOBREPOSTA")))
    r = org.post("organizador/programacao", {"id_palco": palco_b, "id_artista": 1,
                                             "inicio": dh(a1 + timedelta(hours=1)), "fim": dh(a1 + timedelta(hours=3))}, id=fid)
    teste("UC19 RN13", "o mesmo horário noutro palco é aceite", r.tem(T("atuacao.guardada")))
    r = org.post("organizador/programacao", {"id_palco": palco_a, "id_artista": 1,
                                             "inicio": dh(a1 + timedelta(hours=5)), "fim": dh(a1 + timedelta(hours=4))}, id=fid)
    teste("UC19", "fim antes do início é recusado", r.tem(T("erro.ATUACAO_FIM_ANTES_INICIO")))
    r = org.post("organizador/programacao", {"id_palco": palco_a, "id_artista": 1,
                                             "inicio": dh(a1 + timedelta(days=3)), "fim": dh(a1 + timedelta(days=3, hours=1))}, id=fid)
    teste("UC19 RN13", "atuação fora das datas do festival é recusada", r.tem(T("erro.ATUACAO_FORA_DATAS")))
    r = org.post("organizador/programacao", {"id_palco": palco_a, "id_artista": 2,
                                             "inicio": dh(a1 - timedelta(hours=3)), "fim": dh(a1 - timedelta(hours=2))}, id=fid)
    teste("UC19 RN13", "artista não associado ao festival é recusado", r.tem(T("erro.ARTISTA_NAO_ASSOCIADO")))
    r = org.post("organizador/programacao", {"id_palco": 1, "id_artista": 1,
                                             "inicio": dh(a1 - timedelta(hours=3)), "fim": dh(a1 - timedelta(hours=2))}, id=fid)
    teste("UC19 RN13", "palco de outro festival é recusado", r.tem(T("erro.PALCO_INEXISTENTE")))
    r = org.post("organizador/programacao", {"id_palco": palco_a, "id_artista": 1, "inicio": "", "fim": ""}, id=fid)
    teste("UC19", "dados incompletos são recusados", r.tem(T("erro.DADOS_INCOMPLETOS")))

    # RN14: não remover palco/artista com atuações
    r = org.post("organizador/palcos", {"acao": "remover", "id_palco": palco_a}, id=fid)
    teste("UC17 RN14", "palco com atuações não pode ser removido", r.tem(T("erro.PALCO_COM_ATUACOES")))
    r = org.post("organizador/artistas", {"acao": "remover", "id_artista": 1}, id=fid)
    teste("UC18 RN14", "artista com atuações não pode ser removido", r.tem(T("erro.ARTISTA_COM_ATUACOES")))

    # ---------- UC20 staff ----------
    r = org.post("organizador/staff", {"id_utilizador": 7}, id=fid)
    teste("UC20", "utilizador sem perfil Staff não pode ser associado", r.tem(T("erro.UTILIZADOR_NAO_STAFF")))
    r = org.post("organizador/staff", {"id_utilizador": 4}, id=fid)
    teste("UC20", "associar membro do Staff", r.tem(T("staff.atualizado")))
    r = org.post("organizador/staff", {"acao": "remover", "id_utilizador": 4}, id=fid)
    teste("UC20 RN12", "remover Staff (desativa a associação)", r.tem(T("staff.atualizado")))
    n = sql(args, "SELECT ativo FROM festival_staff WHERE id_festival=%s AND id_utilizador=4" % fid)
    if n is not None:
        teste("UC20 RN12", "a associação fica na BD com ativo=0 (histórico preservado)", n == "0", n)
    r = org.post("organizador/staff", {"id_utilizador": 4}, id=fid)
    teste("UC20", "reativar associação de Staff", r.tem(T("staff.atualizado")))

    # ---------- UC16 publicar / editar ----------
    r = org.post("organizador/estado", {"acao": "publicar"}, id=fid)
    teste("UC16", "publicar festival (rascunho -> publicado)", r.tem(T("festival.estado_alterado").replace("{estado}", T("estado.publicado"))))
    r = org.post("organizador/estado", {"acao": "publicar"}, id=fid)
    teste("UC16", "publicar um festival já publicado é recusado", r.tem(T("erro.TRANSICAO_INVALIDA")))
    r = novo(base).get("festivais/ver", id=fid)
    teste("UC05", "festival publicado é público e mostra a programação", r.status == 200 and r.tem(nome) and r.tem("Palco A renomeado"))
    r = novo(base).get("festivais/index", ajax=True, pesquisa=nome)
    teste("UC02", "o novo festival aparece na pesquisa pública", r.tem(nome))

    # ---------- Participantes e capacidade ----------
    ps = []
    codigos = []
    for i in range(3):
        c, em, _ = registar_participante(base)
        iid, rp = inscrever_e_pagar(c, fid)
        ps.append((c, iid, em))
        codigos.append(codigo_do_bilhete(c, iid) if iid else None)
    teste("UC10 UC11", "3 participantes inscritos e com bilhete (capacidade 3)", all(codigos), str(codigos))
    c4, _, _ = registar_participante(base)
    r = c4.post("participante/inscrever", {"id_festival": fid})
    teste("UC10 RN05", "4.º participante: lotação esgotada", r.tem(T("erro.LOTACAO_ESGOTADA")))
    r = org.post("organizador/festival", dict(ok, capacidade="2"), id=fid)
    teste("UC16", "capacidade abaixo das inscrições confirmadas é recusada", r.tem(T("erro.CAPACIDADE_ABAIXO_CONFIRMADAS")))
    r = org.post("organizador/festival", dict(ok, capacidade="3", descricao="Descrição alterada"), id=fid)
    teste("UC16", "editar dados do festival publicado", r.tem(T("festival.atualizado")))
    r = org.get("organizador/inscricoes", id=fid)
    teste("UC21", "organizador vê as 3 inscrições confirmadas", r.status == 200 and r.tem(T("inscricao.confirmada")))
    r = org.get("organizador/inscricoes", id=fid, estado="cancelada")
    teste("UC21", "filtro por estado funciona", r.status == 200)
    r = org2.get("organizador/inscricoes", id=fid)
    teste("UC21 RN04", "outro organizador não vê as inscrições (404)", r.status == 404, str(r.status))

    # cancelar um (para testar bilhete revogado)
    c3, iid3, _ = ps[2]
    r = c3.post("participante/cancelar", {"id": iid3})
    teste("UC14", "participante cancela dentro do prazo (festival a decorrer hoje)", r.tem(T("inscricao.cancelada_ok")))

    # ---------- US16 fechar/reabrir inscrições ----------
    r = org.post("organizador/inscricoesEstado", {"acao": "fechar"}, id=fid)
    teste("US16", "organizador fecha as inscrições à mão", r.tem(T("festival.inscricoes_fechadas_manual")))
    r = novo(base).get("festivais/ver", id=fid)
    teste("US16", "a página pública mostra que o organizador fechou as inscrições", r.tem(T("festival.inscricoes_fechadas_org")))
    c6, _, _ = registar_participante(base)
    r = c6.post("participante/inscrever", {"id_festival": fid})
    teste("US16", "com as inscrições fechadas ninguém se inscreve", r.tem(T("erro.INSCRICOES_FECHADAS")))
    r = org2.post("organizador/inscricoesEstado", {"acao": "abrir"}, id=fid)
    teste("US16 RN04", "outro organizador não mexe nas inscrições (404)", r.status == 404, str(r.status))
    r = org.post("organizador/inscricoesEstado", {"acao": "abrir"}, id=fid, csrf=False)
    teste("RNF CSRF", "reabrir inscrições sem CSRF é rejeitado (419)", r.status == 419, str(r.status))
    r = org.post("organizador/inscricoesEstado", {"acao": "abrir"}, id=fid)
    teste("US16", "organizador reabre as inscrições", r.tem(T("festival.inscricoes_reabertas")))
    r = c6.post("participante/inscrever", {"id_festival": fid})
    teste("US16", "depois de reabrir, a inscrição volta a ser aceite", bool(id_do_url(r)), r.final)

    # ---------- US15 pagamento registado pelo organizador ----------
    c5, _, _ = registar_participante(base)
    r = c5.post("participante/inscrever", {"id_festival": fid})
    iid5 = id_do_url(r)
    teste("US15", "novo participante fica com uma inscrição por pagar", bool(iid5), r.final)
    r = org.get("organizador/inscricoes", id=fid)
    teste("US15", "organizador vê o estado do pagamento de cada inscrição", r.tem(T("pagamento.por_pagar")) and r.tem(T("pagamento.pago")))
    r = c5.get("participante/index")
    teste("US06", "participante vê que a inscrição está por pagar", r.tem(T("pagamento.por_pagar")))
    r = org2.post("organizador/inscricoes", {"id_inscricao": iid5}, id=fid)
    teste("US15 RN04", "outro organizador não regista pagamentos (404)", r.status == 404, str(r.status))
    r = org.post("organizador/inscricoes", {"id_inscricao": iid5}, id=fid, csrf=False)
    teste("RNF CSRF", "registar pagamento sem CSRF é rejeitado (419)", r.status == 419, str(r.status))
    r = org.post("organizador/inscricoes", {"id_inscricao": 1}, id=fid)
    teste("US15", "inscrição de outro festival não é aceite", r.tem(T("erro.INSCRICAO_INEXISTENTE")))
    r = org.post("organizador/inscricoes", {"id_inscricao": iid5}, id=fid)
    teste("US15", "organizador regista o pagamento presencial", r.tem(T("pagamento.registado_organizador")))
    teste("US15", "a lista passa a mostrar o pagamento presencial", r.tem(T("pagamento.presencial")))
    teste("US15", "o participante passa a ter bilhete", bool(codigo_do_bilhete(c5, iid5)))
    r = c5.get("participante/index")
    teste("US15", "o participante vê a inscrição paga", r.tem(T("pagamento.pago")) and r.tem(T("pagamento.presencial")))
    r = org.post("organizador/inscricoes", {"id_inscricao": iid5}, id=fid)
    teste("US15", "registar outra vez o mesmo pagamento é recusado", r.tem(T("erro.INSCRICAO_NAO_PENDENTE")))
    if args.db_user:
        n = sql(args, "SELECT COUNT(*) FROM pagamento WHERE id_inscricao = %d AND metodo = 'presencial' AND resultado = 'aprovado'" % iid5)
        teste("US15 BD", "fica um único pagamento presencial aprovado na base de dados", n == "1", n)
    r = c5.post("participante/pagar", {"metodo": "presencial"}, id=iid5)
    teste("US15", "o participante não consegue escolher o método presencial", not r.tem(T("pagamento.aprovado")))

    # ---------- Staff ----------
    staff = novo(base)
    staff.login("staff1@festivais.pt")
    r = staff.get("staff/index")
    teste("UC22", "Staff vê o festival a que está associado", r.status == 200 and r.tem(nome))
    s3 = novo(base)
    s3.login("staff3@festivais.pt")
    r = s3.get("staff/index")
    teste("UC22 RN12", "Staff com associação inativa não vê esse festival (Atlântico Fest)", not r.tem("Atlântico Fest"))
    teste("UC22", "Staff vê apenas os seus festivais (Acústico no Jardim)", r.tem("Acústico no Jardim"))
    r = staff.get("staff/festival", id=fid)
    teste("UC24", "página de validação abre", r.status == 200)
    r = staff.get("staff/festival", id=6)
    teste("UC22 RN12", "Staff não abre festival a que não está associado (404)", r.status == 404, str(r.status))
    r = staff.get("staff/participantes", id=fid)
    teste("UC23", "lista de participantes do festival", r.status == 200)
    r = staff.get("staff/participantes", id=6)
    teste("UC23 RN12", "participantes de festival não associado: 404", r.status == 404, str(r.status))

    c1, iid1, em1 = ps[0]
    cod1 = codigos[0]
    csrf = staff.csrf(forcar=True)
    r = staff.get("staff/verificar", id=fid, codigo=cod1)
    teste("UC24", "verificação só aceita POST (405)", r.status == 405, str(r.status))
    r = staff.post("staff/verificar", {"codigo": cod1}, ajax=True, csrf=False, id=fid)
    teste("RNF CSRF", "verificação sem CSRF devolve 419", r.status == 419, str(r.status))
    r = staff.post("staff/verificar", {"codigo": cod1}, ajax=True, id=fid)
    j = r.json()
    teste("UC24", "bilhete válido é reconhecido sem registar entrada", j.get("resultado") == "VALIDO" and j.get("valido") is True, str(j))
    r = staff.post("staff/verificar", {"codigo": cod1}, ajax=True, id=fid)
    teste("UC24", "verificar duas vezes continua válido (nada foi registado)", r.json().get("resultado") == "VALIDO")
    r = staff.post("staff/verificar", {"codigo": cod1[:12]}, ajax=True, id=fid)
    teste("UC24", "código manual (12 caracteres) é aceite", r.json().get("resultado") == "VALIDO")
    r = staff.post("staff/verificar", {"codigo": "0" * 64}, ajax=True, id=fid)
    teste("UC24", "código inexistente", r.json().get("resultado") == "BILHETE_INEXISTENTE")
    r = staff.post("staff/verificar", {"codigo": "isto não é um código"}, ajax=True, id=fid)
    teste("UC24", "código com lixo é tratado como inexistente", r.json().get("resultado") == "BILHETE_INEXISTENTE")
    r = staff.post("staff/verificar", {"codigo": codigos[2]}, ajax=True, id=fid)
    teste("UC24", "bilhete revogado (inscrição cancelada) é recusado",
          r.json().get("resultado") in ("BILHETE_REVOGADO", "INSCRICAO_NAO_CONFIRMADA"), str(r.json()))

    r = staff.post("staff/validar", {"codigo": cod1}, ajax=True, id=fid)
    j = r.json()
    teste("UC25", "validar entrada regista a entrada", j.get("resultado") == "ENTRADA_REGISTADA" and j.get("valido") is True, str(j))
    r = staff.post("staff/validar", {"codigo": cod1}, ajax=True, id=fid)
    j = r.json()
    teste("UC25 RN11", "segunda leitura do mesmo bilhete é recusada", j.get("resultado") == "BILHETE_JA_UTILIZADO" and j.get("valido") is False, str(j))
    teste("UC25 RN11", "a resposta indica quando a primeira entrada foi registada", bool(j.get("entrada_em")))
    r = staff.post("staff/verificar", {"codigo": cod1}, ajax=True, id=fid)
    teste("UC24 RN11", "verificar um bilhete já usado indica 'já utilizado'", r.json().get("resultado") == "BILHETE_JA_UTILIZADO")
    r = c1.post("participante/cancelar", {"id": iid1})
    teste("UC14 RN10", "cancelar depois de a entrada estar registada é recusado",
          r.tem(T("erro.ENTRADA_JA_REGISTADA")) or r.tem(T("erro.PRAZO_CANCELAMENTO_ULTRAPASSADO")))

    # concorrência: vários postos validam o mesmo bilhete ao mesmo tempo
    cod2 = codigos[1]
    resultados = []
    sessoes = []
    for _ in range(6):
        s = novo(base)
        s.login("staff1@festivais.pt")
        s.csrf()
        sessoes.append(s)

    def disparar(s):
        try:
            resultados.append(s.post("staff/validar", {"codigo": cod2}, ajax=True, id=fid).json().get("resultado"))
        except Exception as e:                       # pragma: no cover
            resultados.append("ERRO " + str(e))
    fios = [threading.Thread(target=disparar, args=(s,)) for s in sessoes]
    [f.start() for f in fios]
    [f.join() for f in fios]
    teste("UC25 RN11", "6 validações simultâneas do mesmo bilhete: só uma regista entrada",
          resultados.count("ENTRADA_REGISTADA") == 1 and resultados.count("BILHETE_JA_UTILIZADO") == 5, str(resultados))
    n = sql(args, "SELECT COUNT(*) FROM entrada e JOIN bilhete b ON b.id_bilhete=e.id_bilhete "
                  "JOIN inscricao i ON i.id_inscricao=b.id_inscricao WHERE i.id_festival=%s" % fid)
    if n is not None:
        teste("RN11", "base de dados: exatamente 2 entradas no festival (UNIQUE por bilhete)", n == "2", n)

    # Staff não associado (RN12)
    s2 = novo(base)
    s2.login("staff2@festivais.pt")
    r = s2.post("staff/validar", {"codigo": codigos[1]}, ajax=True, id=fid)
    teste("UC25 RN12", "Staff não associado ao festival não valida entradas", r.json().get("resultado") == "STAFF_NAO_ASSOCIADO", str(r.json()))
    r = s2.get("staff/festival", id=fid)
    teste("UC25 RN12", "Staff não associado nem abre a página do festival (404)", r.status == 404, str(r.status))
    r = c1.post("staff/validar", {"codigo": cod1}, ajax=True, id=fid)
    teste("RNF acesso", "participante não usa a validação de entradas (403)", r.status == 403, str(r.status))
    r = novo(base).post("staff/validar", {"codigo": cod1}, ajax=True, csrf=False, id=fid, seguir=False)
    teste("RNF acesso", "visitante não usa a validação de entradas", r.status in (301, 302, 303, 403, 419), str(r.status))

    # bilhete de outro festival e festival que não decorre hoje
    r2, fid2 = criar_festival(org, dados_festival("Festival Outro %s" % sufixo, hoje, hoje, ontem, fim_hoje, fim_hoje))
    org.post("organizador/estado", {"acao": "publicar"}, id=fid2)
    cx, _, _ = registar_participante(base)
    iidx, _ = inscrever_e_pagar(cx, fid2)
    codx = codigo_do_bilhete(cx, iidx)
    r = staff.post("staff/validar", {"codigo": codx}, ajax=True, id=fid)
    teste("UC24", "bilhete de outro festival é recusado", r.json().get("resultado") == "BILHETE_OUTRO_FESTIVAL", str(r.json()))

    r3, fid3 = criar_festival(org, dados_festival("Festival Amanha %s" % sufixo, amanha, amanha, ontem, fim_amanha, fim_amanha))
    org.post("organizador/estado", {"acao": "publicar"}, id=fid3)
    org.post("organizador/staff", {"id_utilizador": 4}, id=fid3)
    cy, _, _ = registar_participante(base)
    iidy, _ = inscrever_e_pagar(cy, fid3)
    cody = codigo_do_bilhete(cy, iidy)
    r = staff.post("staff/validar", {"codigo": cody}, ajax=True, id=fid3)
    teste("UC24", "bilhete de festival que não decorre hoje é recusado", r.json().get("resultado") == "FESTIVAL_NAO_DECORRE", str(r.json()))

    # histórico e leitura do QR
    r = staff.get("staff/entradas", id=fid)
    teste("UC26", "histórico mostra as entradas registadas", r.status == 200 and r.tem("Participante Teste"))
    r = staff.get("staff/entradas", id=fid, pesquisa="Participante Teste")
    teste("UC26 US26", "pesquisa no histórico encontra o participante", r.status == 200 and r.tem("Participante Teste"))
    r = staff.get("staff/entradas", id=fid, pesquisa="Ninguem Com Este Nome")
    teste("UC26 US26", "pesquisa sem resultados avisa", r.tem(T("staff.sem_resultados_entradas")) and not r.tem("Participante Teste"))
    r = staff.get("staff/ler", c=cod1, seguir=False)
    teste("UC24", "endereço do QR leva o Staff associado à validação do festival",
          r.status in (301, 302, 303) and ("staff/festival" in unquote(r.r.headers.get("Location", ""))), r.r.headers.get("Location", ""))
    r = s2.get("staff/ler", c=cod1)
    teste("UC24 RN12", "endereço do QR com Staff não associado: recusa", r.tem(T("entrada.STAFF_NAO_ASSOCIADO")))
    r = c1.get("staff/ler", c=cod1)
    teste("UC13", "participante que abre o QR vê só a informação do bilhete", r.status == 200)
    r = novo(base).get("staff/ler", c=cod1, seguir=False)
    teste("UC24", "o endereço do QR sem sessão pede login", r.status in (301, 302, 303) and "auth/login" in unquote(r.r.headers.get("Location", "")))

    # ---------- cancelar festival: já não se edita ----------
    r = org.post("organizador/estado", {"acao": "cancelar"}, id=fid3)
    teste("UC16", "cancelar festival publicado", r.tem(T("festival.estado_alterado").replace("{estado}", T("estado.cancelado"))))
    r = org.post("organizador/palcos", {"nome": "Tarde demais"}, id=fid3)
    teste("UC17", "festival cancelado já não se edita", r.tem(T("erro.FESTIVAL_NAO_EDITAVEL")))
    r = org.post("organizador/estado", {"acao": "publicar"}, id=fid3)
    teste("UC16", "festival cancelado não volta a ser publicado", r.tem(T("erro.TRANSICAO_INVALIDA")))
    r = novo(base).get("festivais/ver", id=fid3)
    teste("UC04", "festival cancelado deixa de ser público", r.redirecionou)
    r = org.post("organizador/estado", {"acao": "terminar"}, id=fid)
    teste("UC16", "terminar festival publicado", r.tem(T("festival.estado_alterado").replace("{estado}", T("estado.terminado"))))
    cz, _, _ = registar_participante(base)
    r = cz.post("participante/inscrever", {"id_festival": fid})
    teste("UC10", "festival terminado não aceita inscrições", r.tem(T("erro.INSCRICOES_FECHADAS")))

    return fid


def testes_admin(base, args):
    secao("Administrador (UC27–UC31)")
    adm = novo(base)
    adm.login("admin@festivais.pt")
    r = adm.get("admin/index")
    teste("UC31", "dashboard de indicadores globais", r.status == 200)
    r = adm.get("admin/utilizadores")
    teste("UC27", "lista de utilizadores", r.status == 200 and r.tem("organizador1@festivais.pt"))
    r = adm.get("admin/utilizadores", perfil="STAFF")
    teste("UC27", "filtro por perfil", r.tem("staff1@festivais.pt") and not r.tem("participante1@festivais.pt"))
    r = adm.get("admin/utilizadores", pesquisa="organizador2")
    teste("UC27", "pesquisa por nome/email", r.tem("organizador2@festivais.pt") and not r.tem("staff1@festivais.pt"))

    for email, rota in (("participante1@festivais.pt", "admin/index"), ("organizador1@festivais.pt", "admin/utilizadores"),
                        ("staff1@festivais.pt", "admin/festivais")):
        x = novo(base)
        x.login(email)
        teste("RNF acesso", "%s não acede a %s (403)" % (email.split("@")[0], rota), x.get(rota).status == 403)

    em = "novo_%s@teste.pt" % uuid.uuid4().hex[:8]
    r = adm.post("admin/novoUtilizador", {"nome": "Staff Novo", "email": em, "password": PASSWORD,
                                          "password_confirmacao": PASSWORD, "perfil_codigo": "STAFF", "idioma": "pt"})
    teste("UC27", "criar conta com perfil à escolha", "admin/utilizadores" in r.final, r.final)
    r = adm.post("admin/novoUtilizador", {"nome": "Staff Novo", "email": em, "password": PASSWORD,
                                          "password_confirmacao": PASSWORD, "perfil_codigo": "STAFF", "idioma": "pt"})
    teste("UC27 RN01", "email repetido é recusado", r.tem(T("erro.EMAIL_JA_REGISTADO")))
    r = adm.post("admin/novoUtilizador", {"nome": "Perfil Mau", "email": "mau_%s@teste.pt" % uuid.uuid4().hex[:6],
                                          "password": PASSWORD, "password_confirmacao": PASSWORD,
                                          "perfil_codigo": "SUPERMAN", "idioma": "pt"})
    teste("UC27", "perfil inexistente é recusado", r.tem(T("erro.PERFIL_INVALIDO")))
    n = sql(args, "SELECT password_hash FROM utilizador WHERE email='%s'" % em)
    if n is not None:
        teste("RNF02", "a palavra-passe é guardada como hash (nunca em texto)", n.startswith("$") and PASSWORD not in n)
    n = sql(args, "SELECT id_utilizador FROM utilizador WHERE email='%s'" % em)
    if n is None:
        pag = adm.get("admin/utilizadores", pesquisa=em).r.text
        m = re.search(r"editarUtilizador&(?:amp;)?id=(\d+)", pag)
        n = m.group(1) if m else None
    uid = int(n) if n else None
    if uid:
        r = adm.post("admin/editarUtilizador", {"nome": "Staff Novo", "email": em, "perfil_codigo": "STAFF", "idioma": "pt"}, id=uid)
        r2 = novo(base).login(em)
        teste("UC27 RN02", "conta desativada (checkbox desligado) deixa de iniciar sessão", r2.tem(T("erro.CONTA_DESATIVADA")))
        r = adm.post("admin/editarUtilizador", {"nome": "Staff Novo", "email": em, "perfil_codigo": "PARTICIPANTE",
                                                "ativo": "1", "idioma": "pt"}, id=uid)
        r2 = novo(base).login(em)
        teste("UC28", "atribuir perfil Participante: a conta passa a entrar na área do participante",
              "participante/index" in r2.final, r2.final)
    r = adm.post("admin/editarUtilizador", {"nome": "Admin", "email": "admin@festivais.pt", "perfil_codigo": "ADMIN",
                                            "idioma": "pt"}, id=1)
    teste("UC27", "o administrador não pode desativar a própria conta", r.tem(T("erro.NAO_PODE_ALTERAR_PROPRIA_CONTA")))
    r = adm.post("admin/editarUtilizador", {"nome": "Org", "email": "organizador1@festivais.pt", "perfil_codigo": "PARTICIPANTE",
                                            "ativo": "1", "idioma": "pt"}, id=2)
    teste("UC28", "retirar o perfil Organizador a quem tem festivais publicados é recusado",
          r.tem(T("erro.ORGANIZADOR_COM_FESTIVAIS")))

    r = adm.get("admin/festivais")
    teste("UC29", "lista todos os festivais, em qualquer estado", r.tem("Noites de Jazz de Braga") and r.tem("Eletrónica Algarve"))
    r = adm.get("admin/festivais", estado="rascunho")
    teste("UC29", "filtro por estado", r.tem("Noites de Jazz de Braga") and not r.tem("Sons do Douro"))
    r = adm.post("admin/ativarFestival", {"id": 2, "ativo": ""})
    teste("UC30", "desativar festival", r.tem(T("admin.festival_desativado")))
    r = novo(base).get("festivais/index")
    teste("UC30 RN03", "festival desativado desaparece da lista pública", not r.tem("Atlântico Fest"))
    r = novo(base).get("festivais/ver", id=2)
    teste("UC30 RN03", "festival desativado deixa de abrir ao público", r.redirecionou)
    p, _, _ = registar_participante(base)
    r = p.post("participante/inscrever", {"id_festival": 2})
    teste("UC30 RN03", "festival desativado não aceita inscrições", r.tem(T("erro.INSCRICOES_FECHADAS")))
    r = adm.post("admin/ativarFestival", {"id": 2, "ativo": "1"})
    teste("UC30", "reativar festival", r.tem(T("admin.festival_ativado")))
    r = novo(base).get("festivais/index")
    teste("UC30", "festival reativado volta à lista pública", r.tem("Atlântico Fest"))
    r = adm.post("admin/ativarFestival", {"id": 2, "ativo": "1"}, csrf=False)
    teste("RNF CSRF", "ativar/desativar sem CSRF é rejeitado (419)", r.status == 419, str(r.status))
    r = adm.get("admin/index")
    teste("UC31", "indicadores continuam a carregar com os dados criados nos testes", r.status == 200)


def testes_seguranca(base):
    secao("Segurança transversal")
    r = novo(base).get("festivais/index")
    cab = r.r.headers
    teste("RNF Segurança", "páginas declaram charset UTF-8", "utf-8" in cab.get("Content-Type", "").lower())
    for caminho in ("app/config/config.php", "app/core/App.php", "app/lang/pt.php", ".htaccess"):
        x = requests.get(base.rstrip("/") + "/" + caminho, timeout=20)
        teste("RNF Segurança", "ficheiro interno '%s' não é descarregável" % caminho,
              x.status_code in (301, 302, 403, 404) or "<?php" not in x.text, str(x.status_code))
    x = requests.get(base.rstrip("/") + "/app/", timeout=20)
    teste("RNF Segurança", "listagem de diretórios desativada", "Index of" not in x.text)
    v = novo(base)
    p = v.get("festivais/ver", id="1 OR 1=1")
    teste("RNF Segurança", "parâmetro id com SQL é tratado como inválido", p.status != 500)
    r = v.get("festivais/index", lang="en")
    teste("RNF08", "?lang=en muda a interface para inglês", r.status == 200 and r.r.text != v.get("festivais/index", lang="pt").r.text)


# ----------------------------------------------------------------------------
def main():
    ap = argparse.ArgumentParser(description="Testes HTTP da Plataforma de Gestão de Festivais")
    ap.add_argument("--base-url", default="http://localhost:8000/")
    ap.add_argument("--reset", action="store_true", help="repõe a BD (bd/01, 02, 03) antes de testar")
    ap.add_argument("--db-user", default=os.environ.get("TESTES_DB_USER", ""),
                    help="utilizador MySQL (ativa --reset e as verificações diretas à BD)")
    ap.add_argument("--db-pass", default=os.environ.get("TESTES_DB_PASS", ""))
    ap.add_argument("--db-host", default=os.environ.get("TESTES_DB_HOST", "127.0.0.1"))
    ap.add_argument("--db-name", default=os.environ.get("TESTES_DB_NAME", "festivais"))
    ap.add_argument("--saida", default="", help="ficheiro onde guardar o resumo (ex.: testes/resultado.txt)")
    args = ap.parse_args()

    base = args.base_url if args.base_url.endswith("/") else args.base_url + "/"
    try:
        requests.get(base + "index.php", timeout=10)
    except Exception as e:
        sys.exit("A aplicação não responde em %s (%s)" % (base, e))
    if args.reset:
        if not args.db_user:
            sys.exit("--reset precisa de --db-user")
        repor_bd(args)

    inicio = time.time()
    print("Testes HTTP — %s — %s" % (base, AGORA.strftime("%Y-%m-%d %H:%M")))
    testes_router_e_publico(base)
    testes_autenticacao(base)
    testes_participante(base, args)
    testes_ciclo_completo(base, args)
    testes_admin(base, args)
    testes_seguranca(base)

    total = len(R.linhas)
    ok = sum(1 for l in R.linhas if l[3])
    falhas = [l for l in R.linhas if not l[3]]
    resumo = ["", "=" * 70, "Total: %d   OK: %d   FALHAS: %d   (%.1f s)" % (total, ok, len(falhas), time.time() - inicio)]
    for l in falhas:
        resumo.append("  FALHA %s [%s] %s -> %s" % (l[0], l[1], l[2], l[4]))
    print("\n".join(resumo))
    if args.saida:
        with open(args.saida, "w", encoding="utf-8") as f:
            f.write("Testes HTTP — %s — %s\n" % (base, AGORA.strftime("%Y-%m-%d %H:%M")))
            for i, uc, d, o, det in R.linhas:
                f.write("%s\t%s\t%s\t%s%s\n" % (i, uc, "OK" if o else "FALHA", d, "" if o else "  -> " + det))
            f.write("\n".join(resumo) + "\n")
    sys.exit(0 if not falhas else 1)


if __name__ == "__main__":
    main()
