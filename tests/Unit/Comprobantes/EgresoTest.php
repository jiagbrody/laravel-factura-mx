<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use JiagBrody\LaravelFacturaMx\LaravelFacturaMx;
use JiagBrody\LaravelFacturaMx\Tests\Support\CfdiExample;

function buildEgreso(Collection $relaciones): string
{
    $voucher = (new LaravelFacturaMx)->create()->egreso()->custom(CfdiExample::company());
    $voucher->addAtributos(CfdiExample::comprobante(tipo: 'E'));
    $voucher->addReceptor(CfdiExample::receptor(usoCfdi: 'G02'));
    $voucher->addConceptos(collect([CfdiExample::conceptoIva16(100.0)]));
    $voucher->addRelacionados($relaciones);

    return $voucher->build(validate: true)->getXmlContent();
}

describe('egreso', function () {
    it('nota de credito relacionada con su factura', function () {
        $xml = buildEgreso(collect([CfdiExample::relacion('01', CfdiExample::UUID_A)]));

        expect(CfdiExample::attributes($xml, '/cfdi:Comprobante')[0])->toMatchArray([
            'TipoDeComprobante' => 'E', 'SubTotal' => '100.00', 'Total' => '116.00',
        ])
            ->and(CfdiExample::values($xml, '//cfdi:CfdiRelacionados/@TipoRelacion'))->toBe(['01'])
            ->and(CfdiExample::values($xml, '//cfdi:CfdiRelacionado/@UUID'))->toBe([CfdiExample::UUID_A]);
    });

    it('la sustitucion de una nota lleva dos nodos de relacion', function () {
        $xml = buildEgreso(collect([
            CfdiExample::relacion('01', CfdiExample::UUID_A),
            CfdiExample::relacion('04', CfdiExample::UUID_B),
        ]));

        expect(CfdiExample::values($xml, '//cfdi:CfdiRelacionados/@TipoRelacion'))->toBe(['01', '04'])
            ->and(CfdiExample::values($xml, '//cfdi:CfdiRelacionados[@TipoRelacion="04"]/cfdi:CfdiRelacionado/@UUID'))->toBe([CfdiExample::UUID_B]);
    });
})->skip(fn (): bool => ! satTestCsdFilesExist(), SAT_TEST_CSD_MISSING);
