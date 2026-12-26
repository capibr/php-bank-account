<?php

declare(strict_types=1);

use Capibr\BankAccount\BankAccount;
use Capibr\BankAccount\BankAccountResult;
use Capibr\BankAccount\BranchAndAccount;

/*
 * Paridade entre linguagens: spec/bank-account.json, na raiz do repositório, é lido por este
 * arquivo, por packages/js/bank-account/tests/parity.test.ts e pelos testes de paridade de Python
 * e Java. Inclua ou altere casos só nesse JSON.
 */

/**
 * Sobe a partir de $start até o spec/$file mais próximo, para o teste funcionar em
 * qualquer cópia do pacote (o Infection o roda a partir de um diretório temporário).
 */
function bankAccountSpecPath(string $start, string $file): string
{
    $dir = $start;
    while (!is_file($dir . '/spec/' . $file)) {
        $parent = dirname($dir);
        if ($parent === $dir) {
            throw new RuntimeException("spec/{$file} not found above {$start}");
        }
        $dir = $parent;
    }

    return $dir . '/spec/' . $file;
}

/**
 * @var array{
 *     document: string,
 *     supportedBanks: list<string>,
 *     cases: list<array{
 *         bank: int|string,
 *         branch: string,
 *         account: string,
 *         valid: bool,
 *         reason?: string,
 *         field?: string,
 *         normalized: array{bank: string|null, branch: string, account: string},
 *         formatted: array{branch: string, account: string},
 *     }>,
 * } $spec
 */
$spec = json_decode((string) file_get_contents(bankAccountSpecPath(__DIR__, 'bank-account.json')), true, 512, JSON_THROW_ON_ERROR);

describe('Parity: spec/bank-account.json, same answers in PHP and TypeScript', function () use ($spec) {
    it('is the bank-account spec', function () use ($spec) {
        expect($spec['document'])->toBe('bank-account')
            ->and($spec['cases'])->not->toBeEmpty();
    });

    it('lists the supported banks', function () use ($spec) {
        expect(BankAccount::supportedBanks())->toBe($spec['supportedBanks']);
    });

    foreach ($spec['cases'] as $i => $case) {
        $verb = $case['valid'] ? 'accepts' : 'rejects';
        $name = sprintf(
            'case %d %s %s %s %s',
            $i,
            $verb,
            json_encode($case['bank'], JSON_THROW_ON_ERROR),
            json_encode($case['branch'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            json_encode($case['account'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        );

        it($name, function () use ($case) {
            $expected = new BankAccountResult(
                $case['valid'],
                $case['reason'] ?? null,
                $case['field'] ?? null,
                $case['normalized']['bank'],
                $case['normalized']['branch'],
                $case['normalized']['account'],
            );

            expect(BankAccount::validate($case['bank'], $case['branch'], $case['account']))->toEqual($expected)
                ->and(BankAccount::strip($case['branch']))->toBe($case['normalized']['branch'])
                ->and(BankAccount::strip($case['account']))->toBe($case['normalized']['account'])
                ->and(BankAccount::format($case['bank'], $case['branch'], $case['account']))
                ->toEqual(new BranchAndAccount($case['formatted']['branch'], $case['formatted']['account']));
        });
    }
});
