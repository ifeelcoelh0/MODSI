<?php
/** UC09 Editar perfil (dados, idioma e palavra-passe) — qualquer utilizador autenticado. */
class PerfilController extends Controller
{
    public function index(): void
    {
        $u = $this->exigirLogin();
        $dados = ['nome' => $u['nome'], 'email' => $u['email'], 'idioma' => $u['idioma']];
        $erros = [];

        if ($this->ePost()) {
            $dados = ['nome' => $this->texto('nome'), 'email' => $this->texto('email'), 'idioma' => $this->texto('idioma')];
            $modelo = new Utilizador();
            $erro = Validacao::nome($dados['nome']);
            if ($erro) {
                $erros['nome'] = $erro;
            }
            $erro = Validacao::email($dados['email']);
            if ($erro) {
                $erros['email'] = $erro;
            } elseif ($modelo->emailExiste($dados['email'], (int) $u['id_utilizador'])) {
                $erros['email'] = t('erro.EMAIL_JA_REGISTADO');
            }
            if (!Validacao::idioma($dados['idioma'])) {
                $erros['idioma'] = t('validacao.idioma');
            }
            if (!$erros) {
                try {
                    $modelo->atualizarPerfil((int) $u['id_utilizador'], $dados['nome'], $dados['email'], $dados['idioma']);
                    $_SESSION['idioma'] = $dados['idioma'];
                    Lang::iniciar();
                    flash('success', t('perfil.atualizado'));
                    redirecionar('perfil/index');
                } catch (NegocioException $e) {     // dois pedidos ao mesmo tempo com o mesmo email
                    $erros['email'] = $e->mensagem();
                }
            }
        }

        $this->render('perfil/index', [
            'titulo' => t('menu.meu_perfil'), 'u' => $u, 'dados' => $dados,
            'erros' => $erros, 'errosPassword' => [],
        ]);
    }

    public function password(): void
    {
        $u = $this->exigirLogin();
        if (!$this->ePost()) {
            redirecionar('perfil/index');
        }
        $nova = (string) ($_POST['password'] ?? '');
        $errosPassword = Validacao::password($nova, (string) ($_POST['password_confirmacao'] ?? ''));

        if (!$errosPassword) {
            try {
                (new Utilizador())->alterarPassword((int) $u['id_utilizador'], (string) ($_POST['password_atual'] ?? ''), $nova);
                flash('success', t('perfil.password_alterada'));
                redirecionar('perfil/index');
            } catch (NegocioException $e) {
                $errosPassword['password_atual'] = $e->mensagem();
            }
        }

        $this->render('perfil/index', [
            'titulo' => t('menu.meu_perfil'), 'u' => $u,
            'dados' => ['nome' => $u['nome'], 'email' => $u['email'], 'idioma' => $u['idioma']],
            'erros' => [], 'errosPassword' => $errosPassword,
        ]);
    }
}
