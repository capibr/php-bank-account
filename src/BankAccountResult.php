<?php

declare(strict_types=1);

namespace Capibr\BankAccount;

/**
 * Resultado completo de {@see BankAccount::validate()}.
 *
 * Espelha o formato `BankAccountResult` do TypeScript, para paridade.
 *
 * @api
 */
final readonly class BankAccountResult
{
    /**
     * @param bool $valid True quando a agência e a conta são válidas, dígitos verificadores incluídos.
     * @param string|null $reason Null quando válido; senão, invalid_format, wrong_length ou
     *                            bad_check_digit (os valores do ReasonCode do core), ou
     *                            unsupported_bank quando a regra do banco não é implementada.
     * @param string|null $field A entrada a que o motivo se refere (bank, branch ou account); null
     *                           quando válido.
     * @param string|null $bank O código COMPE de três dígitos do banco ('001'), ou null quando o
     *                          código não tem esse formato.
     * @param string $branch A agência como {@see BankAccount::strip()} a devolve.
     * @param string $account A conta como {@see BankAccount::strip()} a devolve.
     */
    public function __construct(
        public bool $valid,
        public ?string $reason,
        public ?string $field,
        public ?string $bank,
        public string $branch,
        public string $account,
    ) {
    }
}
