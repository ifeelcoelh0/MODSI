<?php
/**
 * Validação da localização de um festival.
 *
 * Só aceita sítios que existem: uma localidade portuguesa ("Porto") ou,
 * fora de Portugal, "Cidade (País)" / "Cidade, País" ("Mannheim (Alemanha)").
 *
 * As listas estão em app/dados/ e foram geradas a partir do GeoNames
 * (todas as localidades com 1000 ou mais habitantes, e em Portugal a
 * partir de 500) e da norma ISO 3166 (nomes dos países em português e
 * em inglês). Não depende de nenhum serviço externo, por isso funciona
 * também no servidor do DEE sem acesso à internet.
 *
 * Cada linha dos ficheiros é uma chave já normalizada: minúsculas, sem
 * acentos e com hífenes e apóstrofos trocados por espaços.
 *   cidades.txt  "PT|peso da regua"
 *   paises.txt   "alemanha|DE"
 */
class Localizacao
{
    /** Letras acentuadas => equivalente sem acento (mesma tabela usada para gerar os ficheiros). */
    private const SEM_ACENTO = [
        'ß' => 'ss', 'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c', 'è' => 'e',
        'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ð' => 'd', 'ñ' => 'n', 'ò' => 'o',
        'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y',
        'þ' => 'th', 'ÿ' => 'y', 'ā' => 'a', 'ă' => 'a', 'ą' => 'a', 'ć' => 'c', 'ĉ' => 'c', 'ċ' => 'c', 'č' => 'c', 'ď' => 'd',
        'đ' => 'd', 'ē' => 'e', 'ĕ' => 'e', 'ė' => 'e', 'ę' => 'e', 'ě' => 'e', 'ĝ' => 'g', 'ğ' => 'g', 'ġ' => 'g', 'ģ' => 'g',
        'ĥ' => 'h', 'ħ' => 'h', 'ĩ' => 'i', 'ī' => 'i', 'ĭ' => 'i', 'į' => 'i', 'ı' => 'i', 'ĳ' => 'ij', 'ĵ' => 'j', 'ķ' => 'k',
        'ĸ' => 'k', 'ĺ' => 'l', 'ļ' => 'l', 'ľ' => 'l', 'ŀ' => 'l', 'ł' => 'l', 'ń' => 'n', 'ņ' => 'n', 'ň' => 'n', 'ŋ' => 'n',
        'ō' => 'o', 'ŏ' => 'o', 'ő' => 'o', 'œ' => 'oe', 'ŕ' => 'r', 'ŗ' => 'r', 'ř' => 'r', 'ś' => 's', 'ŝ' => 's', 'ş' => 's',
        'š' => 's', 'ţ' => 't', 'ť' => 't', 'ŧ' => 't', 'ũ' => 'u', 'ū' => 'u', 'ŭ' => 'u', 'ů' => 'u', 'ű' => 'u', 'ų' => 'u',
        'ŵ' => 'w', 'ŷ' => 'y', 'ź' => 'z', 'ż' => 'z', 'ž' => 'z', 'ſ' => 's', 'ƒ' => 'f', 'ơ' => 'o', 'ư' => 'u', 'ǆ' => 'dz',
        'ǉ' => 'lj', 'ǌ' => 'nj', 'ǎ' => 'a', 'ǐ' => 'i', 'ǒ' => 'o', 'ǔ' => 'u', 'ǖ' => 'u', 'ǘ' => 'u', 'ǚ' => 'u', 'ǜ' => 'u',
        'ǝ' => 'e', 'ǟ' => 'a', 'ǡ' => 'a', 'ǧ' => 'g', 'ǩ' => 'k', 'ǫ' => 'o', 'ǭ' => 'o', 'ǰ' => 'j', 'ǳ' => 'dz', 'ǵ' => 'g',
        'ǹ' => 'n', 'ǻ' => 'a', 'ȁ' => 'a', 'ȃ' => 'a', 'ȅ' => 'e', 'ȇ' => 'e', 'ȉ' => 'i', 'ȋ' => 'i', 'ȍ' => 'o', 'ȏ' => 'o',
        'ȑ' => 'r', 'ȓ' => 'r', 'ȕ' => 'u', 'ȗ' => 'u', 'ș' => 's', 'ț' => 't', 'ȟ' => 'h', 'ȧ' => 'a', 'ȩ' => 'e', 'ȫ' => 'o',
        'ȭ' => 'o', 'ȯ' => 'o', 'ȱ' => 'o', 'ȳ' => 'y', 'ə' => 'e',
    ];

    private static ?string $cidades = null;
    private static ?string $paises = null;

    public static function normalizar(string $texto): string
    {
        $s = strtr(mb_strtolower($texto, 'UTF-8'), self::SEM_ACENTO);
        $s = preg_replace("/[-'\u{2019}`.]/u", ' ', $s);
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    /**
     * Devolve null se a localização existir, ou a chave do erro de
     * validação ('validacao.localizacao' ou 'validacao.pais').
     */
    public static function erro(string $localizacao): ?string
    {
        $localizacao = trim($localizacao);
        $pais = 'PT';
        if (preg_match('/^(.+?)\s*\(([^()]+)\)$/u', $localizacao, $m)
            || preg_match('/^([^,]+),([^,]+)$/u', $localizacao, $m)) {
            $cidade = $m[1];
            $pais = self::codigoPais($m[2]);
            if ($pais === null) {
                return 'validacao.pais';
            }
        } else {
            $cidade = $localizacao;
        }
        return self::existe($pais, $cidade) ? null : 'validacao.localizacao';
    }

    /** Código ISO do país (ex.: "Países Baixos" => "NL"), ou null se não existir. */
    public static function codigoPais(string $nome): ?string
    {
        $chave = self::normalizar($nome);
        if ($chave === '') {
            return null;
        }
        self::$paises ??= "\n" . file_get_contents(APP . '/dados/paises.txt');
        $pos = strpos(self::$paises, "\n" . $chave . '|');
        return $pos === false ? null : substr(self::$paises, $pos + strlen($chave) + 2, 2);
    }

    public static function existe(string $codigoPais, string $cidade): bool
    {
        $chave = self::normalizar($cidade);
        if ($chave === '') {
            return false;
        }
        self::$cidades ??= "\n" . file_get_contents(APP . '/dados/cidades.txt');
        return strpos(self::$cidades, "\n" . $codigoPais . '|' . $chave . "\n") !== false;
    }
}
