<?php

declare(strict_types=1);

use Capibr\BankAccount\Rules;

describe('Banco do Brasil modulo 11', function () {
    it('reproduces the example of the bank manual (nosso-número 05009401448-1)', function () {
        expect(Rules::mod11BancoDoBrasil('05009401448'))->toBe('1');
    });

    it('weighs from the right with 9 down to 2, starting over after 2', function () {
        foreach ([9, 8, 7, 6, 5, 4, 3, 2, 9] as $position => $weight) {
            $digits = '1' . str_repeat('0', $position);
            expect(Rules::mod11BancoDoBrasil($digits))->toBe((string) ($weight % 11));
        }
    });

    it('gives X for a remainder of 10 and 0 for a remainder of 0', function () {
        expect(Rules::mod11BancoDoBrasil('0006'))->toBe('X')
            ->and(Rules::mod11BancoDoBrasil('0000'))->toBe('0')
            ->and(Rules::mod11BancoDoBrasil(''))->toBe('0')
            ->and(Rules::mod11BancoDoBrasil('2'))->toBe('7');
    });
});

describe('Bradesco modulo 11', function () {
    it('reproduces the example of the bank manual (branch 9999-6)', function () {
        expect(Rules::mod11Bradesco('9999'))->toBe(['6']);
    });

    it('weighs from the right with 2 up to 7, starting over after 7', function () {
        foreach ([2, 3, 4, 5, 6, 7, 2] as $position => $weight) {
            $digits = '1' . str_repeat('0', $position);
            expect(Rules::mod11Bradesco($digits))->toBe([(string) (11 - $weight)]);
        }
    });

    it('gives 0 for a remainder of 0, and 0 or P for a remainder of 1', function () {
        expect(Rules::mod11Bradesco('0000'))->toBe(['0'])
            ->and(Rules::mod11Bradesco('6'))->toBe(['0', 'P'])
            ->and(Rules::mod11Bradesco('5'))->toBe(['1']);
    });
});

describe('Itaú modulo 10', function () {
    it('alternates the weights 2 and 1 from the right and sums the digits of the products', function () {
        expect(Rules::mod10Itau('1'))->toBe('8')
            ->and(Rules::mod10Itau('10'))->toBe('9')
            ->and(Rules::mod10Itau('100'))->toBe('8')
            ->and(Rules::mod10Itau('9'))->toBe('1')
            ->and(Rules::mod10Itau('5'))->toBe('9');
    });

    it('gives 0 when the sum is a multiple of 10', function () {
        expect(Rules::mod10Itau('0'))->toBe('0')
            ->and(Rules::mod10Itau('19'))->toBe('0');
    });
});

describe('Santander', function () {
    it('reproduces the example of the bank layout (2001, 01038237-7)', function () {
        expect(Rules::santander('2001', '01038237'))->toBe('7');
    });

    it('keeps only the units of each product and of the total', function () {
        expect(Rules::santander('9000', '00000000'))->toBe('9')
            ->and(Rules::santander('9900', '00000000'))->toBe('6')
            ->and(Rules::santander('0000', '00000000'))->toBe('0')
            ->and(Rules::santander('0000', '00000001'))->toBe('7')
            ->and(Rules::santander('0000', '10000000'))->toBe('1');
    });
});

describe('Rules', function () {
    it('covers Banco do Brasil, Santander, Bradesco and Itaú, with their layout', function () {
        expect(Rules::BANKS)->toBe([
            '001' => ['accountLength' => 8, 'letter' => 'X', 'branchHasDv' => true],
            '033' => ['accountLength' => 8, 'letter' => null, 'branchHasDv' => false],
            '237' => ['accountLength' => 7, 'letter' => 'P', 'branchHasDv' => true],
            '341' => ['accountLength' => 5, 'letter' => null, 'branchHasDv' => false],
        ]);
    });

    it('computes Itaú from branch + account and Santander from both, BB and Bradesco from the account', function () {
        expect(Rules::accountDv('341', '0057', '72192'))->toBe(['0'])
            ->and(Rules::accountDv('341', '0058', '72192'))->toBe(['9'])
            ->and(Rules::accountDv('033', '2001', '01038237'))->toBe(['7'])
            ->and(Rules::accountDv('001', '9999', '00000002'))->toBe(['7'])
            ->and(Rules::branchDv('001', '0006'))->toBe(['X'])
            ->and(Rules::accountDv('237', '9999', '0000006'))->toBe(['0', 'P'])
            ->and(Rules::branchDv('237', '9999'))->toBe(['6']);
    });
});
