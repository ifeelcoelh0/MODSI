<?php
/** Contas de utilizador (UC06, UC07, UC09; mais tarde UC27, UC28). */
class Utilizador extends Model
{
    const CAMPOS = 'id_utilizador, nome, email, perfil_codigo, idioma, ativo, criado_em';

    public function porId(int $id): ?array
    {
        return $this->um('SELECT ' . self::CAMPOS . ' FROM utilizador WHERE id_utilizador = ?', [$id]);
    }

    /** Inclui o password_hash: usar só no login e na mudança de palavra-passe. */
    public function porEmailComHash(string $email): ?array
    {
        return $this->um('SELECT ' . self::CAMPOS . ', password_hash FROM utilizador WHERE email = ?', [$email]);
    }

    public function emailExiste(string $email, ?int $excetoId = null): bool
    {
        return (bool) $this->valor(
            'SELECT COUNT(*) FROM utilizador WHERE email = ? AND id_utilizador <> ?',
            [$email, $excetoId ?? 0]
        );
    }

    /** UC06 — o perfil fica PARTICIPANTE (valor por omissão da tabela, RN01). */
    public function registar(string $nome, string $email, string $password, string $idioma): int
    {
        try {
            $this->executar(
                'INSERT INTO utilizador (nome, email, password_hash, idioma) VALUES (?, ?, ?, ?)',
                [$nome, $email, password_hash($password, PASSWORD_DEFAULT), $idioma]
            );
        } catch (PDOException $e) {
            if ($this->eDuplicado($e)) {
                throw new NegocioException('EMAIL_JA_REGISTADO');
            }
            throw $e;
        }
        return (int) $this->pdo()->lastInsertId();
    }

    /** UC09 — o email continua único (UNIQUE na tabela). */
    public function atualizarPerfil(int $id, string $nome, string $email, string $idioma): void
    {
        try {
            $this->executar(
                'UPDATE utilizador SET nome = ?, email = ?, idioma = ? WHERE id_utilizador = ?',
                [$nome, $email, $idioma, $id]
            );
        } catch (PDOException $e) {
            if ($this->eDuplicado($e)) {
                throw new NegocioException('EMAIL_JA_REGISTADO');
            }
            throw $e;
        }
    }

    public function definirIdioma(int $id, string $idioma): void
    {
        $this->executar('UPDATE utilizador SET idioma = ? WHERE id_utilizador = ?', [$idioma, $id]);
    }

    /** UC09 — exige a palavra-passe atual. */
    public function alterarPassword(int $id, string $atual, string $nova): void
    {
        $hash = $this->valor('SELECT password_hash FROM utilizador WHERE id_utilizador = ?', [$id]);
        if (!$hash || !password_verify($atual, $hash)) {
            throw new NegocioException('PASSWORD_ATUAL_ERRADA');
        }
        $this->executar(
            'UPDATE utilizador SET password_hash = ? WHERE id_utilizador = ?',
            [password_hash($nova, PASSWORD_DEFAULT), $id]
        );
    }

    /**
     * UC07 — devolve o utilizador se email e palavra-passe estiverem certos.
     * Conta desativada => NegocioException CONTA_DESATIVADA (RN02).
     */
    public function autenticar(string $email, string $password): ?array
    {
        $u = $this->porEmailComHash($email);
        if (!$u || !password_verify($password, $u['password_hash'])) {
            return null;
        }
        if (!$u['ativo']) {
            throw new NegocioException('CONTA_DESATIVADA');
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            $this->executar(
                'UPDATE utilizador SET password_hash = ? WHERE id_utilizador = ?',
                [password_hash($password, PASSWORD_DEFAULT), $u['id_utilizador']]
            );
        }
        unset($u['password_hash']);
        return $u;
    }
}
