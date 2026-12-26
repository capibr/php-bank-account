<?php

declare(strict_types=1);

namespace Capibr\BankAccount;

/**
 * Uma agência e uma conta, como {@see BankAccount::format()} e
 * {@see BankAccount::generate()} as devolvem.
 *
 * Espelha o formato `BranchAndAccount` do TypeScript, para paridade.
 *
 * @api
 */
final readonly class BranchAndAccount
{
    public function __construct(
        public string $branch,
        public string $account,
    ) {
    }
}
