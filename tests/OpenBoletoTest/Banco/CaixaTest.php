<?php

namespace OpenBoletoTest\Banco;

use OpenBoleto\Banco\Caixa;
use PHPUnit\Framework\Attributes\DataProvider;

class CaixaTest extends \PHPUnit\Framework\TestCase
{
    public function testInstantiateWithoutArgumentsShouldWork()
    {
        $this->assertInstanceOf('OpenBoleto\\Banco\\Caixa', new Caixa());
    }

    public function testInstantiateShouldWork()
    {
        $instance = new Caixa(array(
            'dataVencimento' => new \DateTime('2014-03-18'),
            'valor' => 810.94,
            'sequencial' => '5000000061',
            'agencia' => '0501',
            'carteira' => 'SR',
            'conta' => '433756',
            'codigoBeneficiario' => '433756',
        ));

        $this->assertInstanceOf('OpenBoleto\\Banco\\Caixa', $instance);
        $this->assertEquals('10494.33756 65000.200546 00000.006106 8 60060000081094', $instance->getLinhaDigitavel());
        $this->assertSame('24000005000000061-2', (string) $instance->getNossoNumero());
    }

    #[DataProvider('codigosBeneficiario')]
    public function testCampoLivreUsaCodigoDoBeneficiario($codigo, $inicioCampoLivre, $agenciaCodigo)
    {
        $instance = new Caixa(array(
            'dataVencimento' => new \DateTime('2026-12-23'),
            'valor' => 50,
            'sequencial' => 2,
            'agencia' => '12',
            'carteira' => 'RG',
            'conta' => '98765',
            'codigoBeneficiario' => $codigo,
        ));

        $this->assertSame(25, strlen($instance->getCampoLivre()));
        $this->assertSame(44, strlen($instance->getNumeroFebraban()));
        $this->assertStringStartsWith($inicioCampoLivre, $instance->getCampoLivre());
        $this->assertSame($agenciaCodigo, $instance->getAgenciaCodigoCedente());
    }

    public static function codigosBeneficiario()
    {
        return array(
            'sete digitos' => array('1234567', '1234567000', '0012 / 1234567-9'),
            'sete digitos com dv' => array('1234567-9', '1234567000', '0012 / 1234567-9'),
            'dv sem separador' => array('12345679', '1234567000', '0012 / 1234567-9'),
            'inicio da faixa de sete digitos' => array('1100000', '1100000000', '0012 / 1100000-7'),
            'seis digitos' => array('123456', '1234560000', '0012 / 123456-0'),
        );
    }

    #[DataProvider('codigosBeneficiarioInvalidos')]
    public function testCodigoDoBeneficiarioInvalidoLancaExcecao($codigo)
    {
        $instance = new Caixa(array(
            'dataVencimento' => new \DateTime('2026-12-23'),
            'valor' => 50,
            'sequencial' => 2,
            'agencia' => '12',
            'carteira' => 'RG',
            'conta' => '98765',
            'codigoBeneficiario' => $codigo,
        ));

        $this->expectException('OpenBoleto\\Exception');
        $this->expectExceptionMessage('Código do beneficiário da Caixa não informado ou inválido');

        $instance->getCampoLivre();
    }

    public static function codigosBeneficiarioInvalidos()
    {
        return array(
            'nao informado' => array(null),
            'vazio' => array(''),
            'so zeros' => array('000000'),
            'oito digitos sem dv valido' => array('12345678'),
            'mais de oito digitos' => array('123456789012'),
        );
    }
}

