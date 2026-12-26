<?php

declare(strict_types=1);

use Capibr\BankAccount\BankAccount;
use Capibr\BankAccount\BranchAndAccount;
use Capibr\Core\Support\Random;

function bankAccountReason(int|string $bank, string $branch, string $account): ?string
{
    $result = BankAccount::validate($bank, $branch, $account);

    return $result->reason === null ? null : $result->field . ':' . $result->reason;
}

afterEach(function () {
    Random::useSource(null);
});

describe('BankAccount bank', function () {
    it('reads the COMPE code as an integer or as 1 to 3 digits, padded to 3', function () {
        foreach ([1, '1', '01', '001', ' 001 ', "\t1\n", "\v1\f\r"] as $bank) {
            expect(BankAccount::validate($bank, '1234-3', '12345678-9')->bank)->toBe('001')
                ->and(BankAccount::isSupported($bank))->toBeTrue();
        }
    });

    it('reports a bank that is not supported, or not shaped like a code, as unsupported_bank', function () {
        foreach (['104', 104, '260', '0001', 1000, -1, '', 'abc', '1a', '0-01'] as $bank) {
            expect(bankAccountReason($bank, '1234', '1'))->toBe('bank:unsupported_bank')
                ->and(BankAccount::isSupported($bank))->toBeFalse();
        }
        expect(BankAccount::validate('abc', '1', '2')->bank)->toBeNull()
            ->and(BankAccount::validate('a1', '1', '2')->bank)->toBeNull()
            ->and(BankAccount::validate('1a', '1', '2')->bank)->toBeNull()
            ->and(BankAccount::validate(104, '1', '2')->bank)->toBe('104')
            ->and(BankAccount::UNSUPPORTED_BANK)->toBe('unsupported_bank');
    });

    it('lists the supported banks as strings', function () {
        expect(BankAccount::supportedBanks())->toBe(['001', '033', '237', '341']);
    });
});

describe('BankAccount validation order', function () {
    it('checks the branch before the account', function () {
        expect(bankAccountReason('001', '1234-4', '12345678-0'))->toBe('branch:bad_check_digit')
            ->and(bankAccountReason('001', '12A4-3', '12345678-0'))->toBe('branch:invalid_format')
            ->and(bankAccountReason('001', '1234-3', '1A'))->toBe('account:invalid_format');
    });

    it('checks the format and the length of both fields before the check digits', function () {
        expect(bankAccountReason('001', '1234-4', '1A'))->toBe('account:invalid_format')
            ->and(bankAccountReason('001', '1234-4', ''))->toBe('account:wrong_length');
    });

    it('checks the format before the length', function () {
        expect(bankAccountReason('001', '12A', '1-9'))->toBe('branch:invalid_format')
            ->and(bankAccountReason('341', '0057', '1234567A-0'))->toBe('account:invalid_format');
    });
});

describe('BankAccount fields', function () {
    it('takes the branch as exactly 4 digits, plus the check digit when the bank has one', function () {
        expect(bankAccountReason('341', '0057', '72192-0'))->toBeNull()
            ->and(bankAccountReason('341', '057', '72192-0'))->toBe('branch:wrong_length')
            ->and(bankAccountReason('341', '00057', '72192-0'))->toBe('branch:wrong_length')
            ->and(bankAccountReason('341', '', '72192-0'))->toBe('branch:wrong_length')
            ->and(bankAccountReason('001', '1234-3', '1-9'))->toBeNull()
            ->and(bankAccountReason('001', '234-3', '1-9'))->toBe('branch:wrong_length')
            ->and(bankAccountReason('001', '01234-3', '1-9'))->toBe('branch:wrong_length');
    });

    it('takes the account with 1 digit up to the bank length, plus the check digit', function () {
        expect(bankAccountReason('341', '0057', '0'))->toBe('account:wrong_length')
            ->and(bankAccountReason('341', '0057', '00072192-0'))->toBe('account:wrong_length')
            ->and(bankAccountReason('341', '0057', '072192-0'))->toBe('account:wrong_length')
            ->and(bankAccountReason('237', '9999-6', '01234567-4'))->toBe('account:wrong_length')
            ->and(bankAccountReason('033', '2001', '001038237-7'))->toBe('account:wrong_length')
            ->and(bankAccountReason('001', '1234-3', '012345678-9'))->toBe('account:wrong_length');
    });

    it('takes the letter as a check digit only where the bank uses it', function () {
        expect(bankAccountReason('001', '0006-X', '1-9'))->toBeNull()
            ->and(bankAccountReason('001', '0006-P', '1-9'))->toBe('branch:invalid_format')
            ->and(bankAccountReason('237', '0006-P', '1-8'))->toBe('account:bad_check_digit')
            ->and(bankAccountReason('237', '0006-X', '1-9'))->toBe('branch:invalid_format')
            ->and(bankAccountReason('341', '0057', '72192-X'))->toBe('account:invalid_format')
            ->and(bankAccountReason('033', '2001', '01038237-P'))->toBe('account:invalid_format')
            ->and(bankAccountReason('341', '0057', '72192-S'))->toBe('account:invalid_format')
            ->and(bankAccountReason('341', '0057', '72192-e'))->toBe('account:invalid_format')
            ->and(bankAccountReason('001', 'X006-X', '1-9'))->toBe('branch:invalid_format')
            ->and(bankAccountReason('001', '0006-X', 'X1-9'))->toBe('account:invalid_format');
    });

    it('rejects characters that strip() keeps', function () {
        expect(bankAccountReason('001', '1234/3', '1-9'))->toBe('branch:invalid_format')
            ->and(bankAccountReason('001', '1234-3', '1_9'))->toBe('account:invalid_format')
            ->and(bankAccountReason('001', '1234-3', '١-9'))->toBe('account:invalid_format');
    });
});

describe('BankAccount check digits', function () {
    it('accepts 0 or P for a Bradesco remainder of 1, and only that digit otherwise', function () {
        expect(BankAccount::isValid('237', '0006-P', '0000006-P'))->toBeTrue()
            ->and(BankAccount::isValid('237', '0006-0', '0000006-0'))->toBeTrue()
            ->and(BankAccount::isValid('237', '0006-1', '0000006-0'))->toBeFalse()
            ->and(BankAccount::isValid('237', '9999-6', '0000014-0'))->toBeTrue()
            ->and(BankAccount::isValid('237', '9999-P', '0000014-0'))->toBeFalse();
    });

    it('computes Itaú and Santander over the branch and the account', function () {
        expect(BankAccount::isValid('341', '0057', '72192-0'))->toBeTrue()
            ->and(BankAccount::isValid('341', '0058', '72192-0'))->toBeFalse()
            ->and(BankAccount::isValid('341', '0058', '72192-9'))->toBeTrue()
            ->and(BankAccount::isValid('033', '2001', '01038237-7'))->toBeTrue()
            ->and(BankAccount::isValid('033', '2002', '01038237-7'))->toBeFalse();
    });

    it('computes Banco do Brasil and Bradesco over the account alone', function () {
        expect(BankAccount::isValid('001', '1234-3', '12345678-9'))->toBeTrue()
            ->and(BankAccount::isValid('001', '0001-9', '12345678-9'))->toBeTrue()
            ->and(BankAccount::isValid('237', '9999-6', '1234567-4'))->toBeTrue()
            ->and(BankAccount::isValid('237', '0001-9', '1234567-4'))->toBeTrue();
    });
});

describe('BankAccount strip and format', function () {
    it('drops ASCII whitespace, dots and hyphens and upper-cases ASCII letters', function () {
        expect(BankAccount::strip(" 12.345-x\t"))->toBe('12345X')
            ->and(BankAccount::strip("\v1\n2\f3\r"))->toBe('123')
            ->and(BankAccount::strip('1234-p'))->toBe('1234P')
            ->and(BankAccount::strip('ñ1'))->toBe('ñ1');
    });

    it('pads the number to the bank length and puts the check digit after a hyphen', function () {
        expect(BankAccount::format('001', '1234-3', '1-9'))->toEqual(new BranchAndAccount('1234-3', '00000001-9'))
            ->and(BankAccount::format('341', '57', '72192-0'))->toEqual(new BranchAndAccount('57', '72192-0'))
            ->and(BankAccount::format('237', '9999-6', '14-0'))->toEqual(new BranchAndAccount('9999-6', '0000014-0'))
            ->and(BankAccount::format('033', '2001', '1038237-7'))->toEqual(new BranchAndAccount('2001', '01038237-7'));
    });

    it('does not check the digits, and leaves a field it cannot read stripped', function () {
        expect(BankAccount::format('001', '1234-0', '1-0'))->toEqual(new BranchAndAccount('1234-0', '00000001-0'))
            ->and(BankAccount::format('001', '12', '1A-0'))->toEqual(new BranchAndAccount('12', '1A0'))
            ->and(BankAccount::format('104', '1234', '1-0'))->toEqual(new BranchAndAccount('1234', '10'));
    });
});

describe('BankAccount generate', function () {
    it('gives a valid branch and account of each supported bank', function () {
        foreach (BankAccount::supportedBanks() as $bank) {
            for ($i = 0; $i < 50; $i++) {
                $generated = BankAccount::generate($bank);
                expect(BankAccount::isValid($bank, $generated->branch, $generated->account))->toBeTrue()
                    ->and($generated->branch)->toMatch('/^\d{4}[\dXP]?$/')
                    ->and($generated->account)->toMatch('/^\d+[\dXP]$/');
            }
        }
    });

    it('draws the branch and the full-length account, then appends the check digits', function () {
        Random::useSource(fn (int $min, int $max): int => $min);
        expect(BankAccount::generate('001'))->toEqual(new BranchAndAccount('00000', '000000000'))
            ->and(BankAccount::generate(1, true))->toEqual(new BranchAndAccount('0000-0', '00000000-0'))
            ->and(BankAccount::generate('033'))->toEqual(new BranchAndAccount('0000', '000000000'))
            ->and(BankAccount::generate('237', true))->toEqual(new BranchAndAccount('0000-0', '0000000-0'))
            ->and(BankAccount::generate('341', true))->toEqual(new BranchAndAccount('0000', '00000-0'));
    });

    it('gives a Bradesco remainder of 1 as 0, and appends the letter X where it comes out', function () {
        $draws = [0, 0, 0, 6, 0, 0, 0, 0, 0, 0, 6];
        $i = 0;
        Random::useSource(function (int $min, int $max) use ($draws, &$i): int {
            return $draws[$i++ % count($draws)];
        });
        expect(BankAccount::generate('237'))->toEqual(new BranchAndAccount('00060', '00000060'));
        $i = 0;
        expect(BankAccount::generate('001', true))->toEqual(new BranchAndAccount('0006-X', '00000060-4'));
    });

    it('throws for a bank that is not supported', function () {
        expect(fn () => BankAccount::generate('104'))
            ->toThrow(InvalidArgumentException::class, 'bank-account: unsupported bank "104"')
            ->and(fn () => BankAccount::generate(104))
            ->toThrow(InvalidArgumentException::class, 'bank-account: unsupported bank 104');
    });
});

describe('BankAccount without optional extensions', function () {
    it('validates with only the PHP core loaded (php -n, no ctype, mbstring or intl)', function () {
        // Roda num processo à parte com php -n, como num PHP sem extensões opcionais. O autoload
        // do Composer fica de fora porque traz os polyfills das dependências de desenvolvimento,
        // que esconderiam a extensão que falta.
        $roots = [
            'Capibr\\BankAccount\\' => dirname(__DIR__, 2) . '/src/',
            'Capibr\\Core\\' => dirname(__DIR__, 2) . '/vendor/capibr/core/src/',
        ];
        $script = <<<'PHP'
            <?php
            spl_autoload_register(function (string $class) use ($roots): void {
                foreach ($roots as $prefix => $dir) {
                    if (str_starts_with($class, $prefix)) {
                        require $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                    }
                }
            });
            $cases = [['001', '1234-3', '12345678-9'], ['001', '0006-X', '00000060-4'], ['001', '123A-3', '1']];
            $out = [];
            foreach ($cases as [$bank, $branch, $account]) {
                $r = Capibr\BankAccount\BankAccount::validate($bank, $branch, $account);
                $out[] = [$r->valid, $r->field, $r->reason];
            }
            echo json_encode($out);
            PHP;
        $file = (string) tempnam(sys_get_temp_dir(), 'capibr');
        file_put_contents($file, str_replace('<?php', '<?php $roots = ' . var_export($roots, true) . ';', $script));
        $output = shell_exec(escapeshellarg(PHP_BINARY) . ' -n ' . escapeshellarg($file) . ' 2>&1');
        unlink($file);

        expect($output)->toBe('[[true,null,null],[true,null,null],[false,"branch","invalid_format"]]');
    });
});
