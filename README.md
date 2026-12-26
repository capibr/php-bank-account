<p align="center">
  <a href="https://capibr.github.io/bibliotecas/bank-account"><img src="https://raw.githubusercontent.com/capibr/.github/main/assets/brand/logo.svg" width="96" alt="Capi, a capivara da Capibr"></a>
</p>

<h1 align="center">capibr/bank-account</h1>

<p align="center">
  <strong>Agência e conta com dígito verificador do Banco do Brasil, Santander, Bradesco e Itaú para PHP.</strong><br>
  Offline, sem dependências de terceiros e com a mesma API em TypeScript, Python e Java.
</p>

<p align="center">
  <a href="https://packagist.org/packages/capibr/bank-account"><img src="https://img.shields.io/packagist/v/capibr/bank-account?style=flat-square&color=1F9D55&label=packagist" alt="Versão no Packagist"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/github/actions/workflow/status/capibr/br/ci.yml?branch=main&style=flat-square&label=CI" alt="CI"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/badge/cobertura-100%25-1F9D55?style=flat-square" alt="Cobertura 100%"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/packagist/dependency-v/capibr/bank-account/php?style=flat-square&color=15402A&label=php" alt="PHP"></a>
  <a href="https://github.com/capibr/br/blob/main/packages/php/bank-account/LICENSE"><img src="https://img.shields.io/badge/licen%C3%A7a-MIT-0E2A1B?style=flat-square" alt="Licença MIT"></a>
</p>

<p align="center">
  <a href="https://capibr.github.io/bibliotecas/bank-account"><b>Documentação</b></a> ·
  <a href="https://capibr.github.io/ferramentas/#bank-account">Testar no navegador</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/js/bank-account">TypeScript</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/python/bank-account">Python</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/java/bank-account">Java</a>
</p>

<br>

Valida, formata e gera agência e conta corrente pelas regras que os próprios bancos publicam: Banco
do Brasil (001), Santander (033), Bradesco (237) e Itaú (341). Um banco fora dessa lista nunca é
dado como válido: a validação responde `unsupported_bank`.

## Instalação

```sh
composer require capibr/bank-account
```

PHP 8.3 ou mais recente. Sem dependências além de
[`capibr/core`](https://github.com/capibr/br/tree/main/packages/php/core).

## Uso

```php
use Capibr\BankAccount\BankAccount;

BankAccount::isValid('001', '1234-3', '12345678-9'); // true
BankAccount::isValid(341, '0057', '72192-0');        // true, o Itaú calcula o dígito sobre agência e conta
BankAccount::isValid('237', '9999-6', '0000006-P');  // true, no Bradesco o resto 1 vale 0 ou P

$result = BankAccount::validate('033', '2001', '01038237-8');
$result->valid;  // false
$result->reason; // 'bad_check_digit'
$result->field;  // 'account'

BankAccount::validate('104', '1234', '00100005123-0')->reason; // 'unsupported_bank'

$formatted = BankAccount::format('001', '1234-3', '12345-5');
$formatted->branch;  // '1234-3'
$formatted->account; // '00012345-5'

BankAccount::generate('341'); // BranchAndAccount('4821', '193077'), aleatório
```

## API

| Método                                            | Devolve             | O que faz                                                                        |
| ------------------------------------------------- | ------------------- | -------------------------------------------------------------------------------- |
| `BankAccount::validate($bank, $branch, $account)` | `BankAccountResult` | `valid`, `reason`, `field`, `bank`, `branch`, `account`                          |
| `BankAccount::isValid($bank, $branch, $account)`  | `bool`              | `true` quando agência e conta são válidas, dígitos incluídos                     |
| `BankAccount::format($bank, $branch, $account)`   | `BranchAndAccount`  | `branch` e `account` no leiaute do banco, com zeros à esquerda e hífen no dígito |
| `BankAccount::strip($value)`                      | `string`            | Tira espaços, pontos e hífens e põe as letras em maiúscula                       |
| `BankAccount::generate($bank, $formatted)`        | `BranchAndAccount`  | Agência e conta válidas, para testes                                             |
| `BankAccount::supportedBanks()`                   | `list<string>`      | `['001', '033', '237', '341']`                                                   |
| `BankAccount::isSupported($bank)`                 | `bool`              | `true` para um banco da lista acima                                              |

`$bank` é o código COMPE, como inteiro (`1`) ou texto (`'001'`). `generate()` lança
`InvalidArgumentException` para um banco fora da lista.

A agência tem 4 dígitos, mais o dígito verificador (DV) no Banco do Brasil e no Bradesco. A conta
vai com o dígito verificador e pode vir sem os zeros à esquerda.

Motivos (`reason`), na ordem em que são verificados: `unsupported_bank` (o banco não está na
lista ou o código não tem a forma de um), depois a agência e a conta, cada uma com
`invalid_format` (caractere que não cabe), `wrong_length` (quantidade de dígitos errada) e
`bad_check_digit`. `field` diz a qual entrada o motivo se refere: `bank`, `branch` ou `account`.

| Banco               | Agência        | Conta                    | Letra no dígito |
| ------------------- | -------------- | ------------------------ | --------------- |
| 001 Banco do Brasil | 4 dígitos + DV | até 8 dígitos + DV       | `X`             |
| 033 Santander       | 4 dígitos      | até 8 dígitos + DV       | não             |
| 237 Bradesco        | 4 dígitos + DV | até 7 dígitos + DV       | `P`             |
| 341 Itaú            | 4 dígitos      | até 5 dígitos + DV (DAC) | não             |

A validação confere a forma e os dígitos, não se a conta existe.

## Fontes

Só entram bancos cuja regra está escrita num documento do próprio banco.

- **Banco do Brasil**: _Especificações Técnicas para Confecção de Bloqueto de Cobrança do Banco
  do Brasil_, versão 1, 30/05/2007, Anexo 9 (módulo 11, usado para o "código do cedente", que é
  a conta, e para o prefixo da agência; pesos de 9 a 2 da direita para a esquerda, o dígito é o
  resto da divisão por 11 e o resto 10 vira `X`). Lido na
  [cópia publicada pela TOTVS](https://tdn.totvs.com/download/attachments/271857827/Doc5175Bloqueto.pdf?api=v2).
- **Bradesco**: [_Manual de Procedimentos Pag-For Bradesco_](https://banco.bradesco/assets/pessoajuridica/pdf/4008-523-0096-MP-Pag-For-Bradesco-Pagamento-Escritural-a-Fornecedores.pdf),
  nº 4008-523-0096, versão 15, 16/06/2017, "Cálculo do dígito de controle da agência e C/C
  Bradesco" (módulo 11 com pesos de 2 a 7; resto 0 dá 0 e resto 1 dá 0 ou `P`; exemplo da
  agência 9999-6).
- **Itaú**: [_Cobrança Bancária, Layout de Arquivos CNAB 400_](https://download.itau.com.br/bankline/layout_cobranca_400bytes_cnab_itau.pdf),
  janeiro de 2017: o campo "DAC [Agência/Conta Corrente]" do código de barras, pelo módulo 10
  do manual (nota 23: pesos 2 e 1 da direita para a esquerda, soma dos algarismos dos produtos,
  10 menos o resto da divisão por 10).
- **Santander**: [_Layout de Arquivo, Débito Automático 150 posições_](https://cms.santander.com.br/sites/WPS/documentos/arq-layout-de-arquivos-download-debito-v5/26-05-19_191016_layout+_+debito-automatico-150-santander-febraban-%28versao-05-de-04-2026%29.pdf),
  versão 05, abril de 2026, "Cálculo do dígito verificador (DV) da conta corrente" (agência,
  `00` e conta pelos pesos 9,7,3,1,0,0,9,7,1,3,1,9,7,3; exemplo 2001 / 01038237-7).

A Caixa (104) ficou de fora: não encontramos a regra do dígito da conta num documento da
própria Caixa.

## Licença

[MIT](https://github.com/capibr/br/blob/main/packages/php/bank-account/LICENSE) · Parte da
[Capibr](https://github.com/capibr), ferramentas abertas para o que só existe no Brasil.
