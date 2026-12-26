<?php

declare(strict_types=1);

namespace Capibr\BankAccount;

/**
 * A regra de dígito verificador de cada banco suportado. Interna: {@see BankAccount} a lê.
 *
 * Toda regra abaixo vem de um documento publicado pelo próprio banco; veja no README os
 * documentos e suas datas. Um banco só entra quando sua regra está escrita lá.
 *
 * @internal
 */
final class Rules
{
    /**
     * Os bancos suportados, por código COMPE (o PHP transforma '237' e '341' em chaves inteiras):
     * os dígitos do número da conta sem o dígito verificador (números mais curtos são completados
     * com zeros), a letra que o banco usa como dígito verificador além de 0 a 9 e se a agência
     * de 4 dígitos tem dígito verificador.
     *
     * @var array<int|string, array{accountLength: int, letter: string|null, branchHasDv: bool}>
     */
    public const BANKS = [
        '001' => ['accountLength' => 8, 'letter' => 'X', 'branchHasDv' => true],
        '033' => ['accountLength' => 8, 'letter' => null, 'branchHasDv' => false],
        '237' => ['accountLength' => 7, 'letter' => 'P', 'branchHasDv' => true],
        '341' => ['accountLength' => 5, 'letter' => null, 'branchHasDv' => false],
    ];

    /** Pesos do Santander para agência (4) + 00 + conta (8), em ordem. */
    private const SANTANDER_WEIGHTS = [9, 7, 3, 1, 0, 0, 9, 7, 1, 3, 1, 9, 7, 3];

    /**
     * Os dígitos verificadores aceitos de uma agência de 4 dígitos de um banco cuja agência tem
     * um (Banco do Brasil e Bradesco).
     *
     * @return list<string>
     */
    public static function branchDv(string $bank, string $branch): array
    {
        return $bank === '001' ? [self::mod11BancoDoBrasil($branch)] : self::mod11Bradesco($branch);
    }

    /**
     * Os dígitos verificadores aceitos de uma conta, dados a agência e a conta completada com zeros.
     *
     * @return list<string>
     */
    public static function accountDv(string $bank, string $branch, string $account): array
    {
        return match ($bank) {
            '001' => [self::mod11BancoDoBrasil($account)],
            '033' => [self::santander($branch, $account)],
            '237' => self::mod11Bradesco($account),
            default => [self::mod10Itau($branch . $account)],
        };
    }

    /**
     * Módulo 11 do Banco do Brasil: pesos de 9 a 2 a partir do dígito mais à direita
     * (recomeçando em 9 depois do 2); o dígito verificador é o resto da soma por 11, e resto 10
     * é X. Usado no prefixo da agência e na conta ("código do cedente").
     */
    public static function mod11BancoDoBrasil(string $digits): string
    {
        $sum = 0;
        $weight = 9;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $sum += intval($digits[$i]) * $weight;
            $weight = $weight === 2 ? 9 : $weight - 1;
        }
        $rest = $sum % 11;

        return $rest === 10 ? 'X' : (string) $rest;
    }

    /**
     * Módulo 11 do Bradesco: pesos de 2 a 7 a partir do dígito mais à direita (recomeçando em 2
     * depois do 7); o dígito verificador é 11 menos o resto da soma por 11; resto 0 dá 0, e
     * resto 1 dá 0 ou P (o manual aceita os dois).
     *
     * @return list<string>
     */
    public static function mod11Bradesco(string $digits): array
    {
        $sum = 0;
        $weight = 2;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $sum += intval($digits[$i]) * $weight;
            $weight = $weight === 7 ? 2 : $weight + 1;
        }
        $rest = $sum % 11;
        if ($rest === 1) {
            return ['0', 'P'];
        }

        return [$rest === 0 ? '0' : (string) (11 - $rest)];
    }

    /**
     * Módulo 10 do Itaú: pesos 2 e 1 alternados a partir do dígito mais à direita, os
     * algarismos de cada produto somados, e o dígito verificador é 10 menos o resto da soma
     * por 10 (0 quando o resto é 0).
     */
    public static function mod10Itau(string $digits): string
    {
        $sum = 0;
        $weight = 2;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $product = intval($digits[$i]) * $weight;
            $sum += intdiv($product, 10) + $product % 10;
            $weight = 3 - $weight;
        }

        return (string) ((10 - $sum % 10) % 10);
    }

    /**
     * Dígito verificador da conta no Santander: agência, 00 e a conta de 8 dígitos
     * multiplicados por 9,7,3,1,0,0,9,7,1,3,1,9,7,3, guardando a unidade de cada produto; o
     * dígito verificador é 10 menos a unidade do total (0 quando ela é 0).
     */
    public static function santander(string $branch, string $account): string
    {
        $digits = $branch . '00' . $account;
        $sum = 0;
        foreach (self::SANTANDER_WEIGHTS as $i => $weight) {
            $sum += (intval($digits[$i]) * $weight) % 10;
        }

        return (string) ((10 - $sum % 10) % 10);
    }
}
