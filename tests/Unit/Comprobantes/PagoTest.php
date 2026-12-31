<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use JiagBrody\LaravelFacturaMx\LaravelFacturaMx;
use JiagBrody\LaravelFacturaMx\Models\Invoice;
use JiagBrody\LaravelFacturaMx\Models\InvoiceCfdi;
use JiagBrody\LaravelFacturaMx\Sat\Create\ComprobanteRecepcionDePagos\PagoCreator;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ComprobanteAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ConceptoAtributos;
use JiagBrody\LaravelFacturaMx\Tests\Support\CfdiExample;

function complementoDePago(): PagoCreator
{
    $atributos = new ComprobanteAtributos;
    $atributos->setTipoDeComprobante('P');
    $atributos->setSerie('P');
    $atributos->setFolio('1');
    $atributos->setMoneda('XXX');
    $atributos->setExportacion('01');
    $atributos->setLugarExpedicion('63732');

    $concepto = new ConceptoAtributos;
    $concepto->setClaveProdServ('84111506');
    $concepto->setCantidad('1');
    $concepto->setClaveUnidad('ACT');
    $concepto->setDescripcion('Pago');
    $concepto->setValorUnitario('0');
    $concepto->setImporte('0');
    $concepto->setObjetoImp('01');

    $voucher = (new LaravelFacturaMx)->create()->recepcionDePagos()->custom(CfdiExample::company());
    $voucher->addAtributos($atributos);
    $voucher->addReceptor(CfdiExample::receptor(usoCfdi: 'CP01'));
    $voucher->addConceptos(collect([$concepto]));

    return $voucher;
}

/**
 * @return array<string, string|float|null>
 */
function pago(string $monto, string $moneda = 'MXN', float $tipoCambio = 1.0): array
{
    return [
        'FechaPago' => '2026-01-15T10:00:00',
        'FormaDePagoP' => '03',
        'MonedaP' => $moneda,
        'TipoCambioP' => $tipoCambio,
        'Monto' => $monto,
        'NumOperacion' => 'REF-0001',
        'CtaOrdenante' => null, // los datos bancarios opcionales pueden ir en null
    ];
}

/**
 * @return array<string, string>
 */
function documento(string $saldoAnterior, string $pagado, string $insoluto, string $parcialidad = '1', string $moneda = 'MXN', string $equivalencia = '1', string $objetoImp = '02', string $uuid = CfdiExample::UUID_A): array
{
    return [
        'IdDocumento' => $uuid,
        'MonedaDR' => $moneda,
        'EquivalenciaDR' => $equivalencia,
        'NumParcialidad' => $parcialidad,
        'ImpSaldoAnt' => $saldoAnterior,
        'ImpPagado' => $pagado,
        'ImpSaldoInsoluto' => $insoluto,
        'ObjetoImpDR' => $objetoImp,
    ];
}

/**
 * @return array<string, string>
 */
function trasladoIva16(string $base, string $importe): array
{
    return ['BaseDR' => $base, 'ImpuestoDR' => '002', 'TipoFactorDR' => 'Tasa', 'TasaOCuotaDR' => '0.160000', 'ImporteDR' => $importe];
}

describe('complemento de pago', function () {
    it('calcula impuestos y totales', function (array $pago, array $documento, array $traslados, array $totales) {
        $voucher = complementoDePago();
        $trasladosDR = $voucher->addPay($pago)->addDoctoRelacionado($documento)->getImpuestosDR()->getTrasladosDR();
        foreach ($traslados as $traslado) {
            $trasladosDR->addTrasladoDR($traslado);
        }

        $xml = $voucher->build(validate: true)->getXmlContent();

        expect(CfdiExample::attributes($xml, '/cfdi:Comprobante')[0])->toMatchArray(['SubTotal' => '0', 'Total' => '0', 'Moneda' => 'XXX'])
            ->and(CfdiExample::attributes($xml, '//pago20:Totales')[0])->toMatchArray($totales)
            ->and(CfdiExample::values($xml, '//pago20:Pago/@Monto'))->toBe([$pago['Monto']])
            ->and(CfdiExample::attributes($xml, '//pago20:DoctoRelacionado')[0])->toMatchArray($documento)
            ->and(CfdiExample::values($xml, '//pago20:Pago/@CtaOrdenante'))->toBe([]);
    })->with([
        'MXN a factura MXN, parcialidad 1' => fn () => [
            pago('830.00'),
            documento('1660.00', '830.00', '830.00'),
            [trasladoIva16('500.00', '80.00'), ['BaseDR' => '250.00', 'ImpuestoDR' => '002', 'TipoFactorDR' => 'Exento']],
            ['TotalTrasladosBaseIVA16' => '500.00', 'TotalTrasladosImpuestoIVA16' => '80.00', 'TotalTrasladosBaseIVAExento' => '250.00', 'MontoTotalPagos' => '830.00'],
        ],
        'USD a factura MXN, parcialidad 2' => fn () => [
            pago('20.00', 'USD', 20.75),
            documento('830.00', '415.00', '415.00', parcialidad: '2', equivalencia: '20.7500000000'),
            [trasladoIva16('250.00', '40.00'), ['BaseDR' => '125.00', 'ImpuestoDR' => '002', 'TipoFactorDR' => 'Exento']],
            ['TotalTrasladosBaseIVA16' => '250.00', 'TotalTrasladosImpuestoIVA16' => '40.00', 'TotalTrasladosBaseIVAExento' => '125.00', 'MontoTotalPagos' => '415.00'],
        ],
        // El IVA convertido es 13.79 / 0.0540540541 = 255.115000 a 6 decimales, y de ahi 255.12.
        'MXN a factura USD' => fn () => [
            pago('1850.00'),
            documento('116.00', '100.00', '16.00', moneda: 'USD', equivalencia: '0.0540540541'),
            [trasladoIva16('86.21', '13.79')],
            ['TotalTrasladosBaseIVA16' => '1594.88', 'TotalTrasladosImpuestoIVA16' => '255.12', 'MontoTotalPagos' => '1850.00'],
        ],
    ]);

    it('un pago puede cubrir varias facturas, tambien sin impuestos', function () {
        $voucher = complementoDePago();
        $pago = $voucher->addPay(pago('316.00'));
        $pago->addDoctoRelacionado(documento('116.00', '116.00', '0.00'))
            ->getImpuestosDR()->getTrasladosDR()->addTrasladoDR(trasladoIva16('100.00', '16.00'));
        $pago->addDoctoRelacionado(documento('200.00', '200.00', '0.00', objetoImp: '01', uuid: CfdiExample::UUID_B));

        $xml = $voucher->build(validate: true)->getXmlContent();

        expect(CfdiExample::values($xml, '//pago20:DoctoRelacionado/@IdDocumento'))->toBe([CfdiExample::UUID_A, CfdiExample::UUID_B])
            ->and(CfdiExample::values($xml, '//pago20:DoctoRelacionado[@ObjetoImpDR="01"]/pago20:ImpuestosDR'))->toBe([])
            ->and(CfdiExample::attributes($xml, '//pago20:Totales')[0])->toMatchArray([
                'TotalTrasladosBaseIVA16' => '100.00', 'TotalTrasladosImpuestoIVA16' => '16.00', 'MontoTotalPagos' => '316.00',
            ]);
    });

    it('addDoctoRelacionadoToPay prorratea los impuestos desde la factura guardada', function () {
        Storage::fake('local');
        $ingreso = (new LaravelFacturaMx)->create()->ingreso()->custom(CfdiExample::company());
        $ingreso->addAtributos(CfdiExample::comprobante(formaPago: '99', metodoPago: 'PPD'));
        $ingreso->addReceptor(CfdiExample::receptor());
        $ingreso->addConceptos(collect([CfdiExample::conceptoIva16(1000.0), CfdiExample::conceptoExento(500.0)]));

        $cfdi = new InvoiceCfdi;
        $cfdi->invoice_id = Invoice::factory()->create()->id;
        $cfdi->uuid = CfdiExample::UUID_A;
        $cfdi->save();
        (new LaravelFacturaMx)->documentService()->createXmlDocument(
            modelToSave: $cfdi,
            filePath: 'cfdi',
            fileName: 'ingreso',
            storage: 'local',
            xmlContent: $ingreso->build(validate: true)->getXmlContent(),
        );

        $voucher = complementoDePago();
        $voucher->addDoctoRelacionadoToPay($voucher->addPay(pago('830.00')), documento('1660.00', '830.00', '830.00'));
        $xml = $voucher->build(validate: true)->getXmlContent();

        expect(CfdiExample::attributes($xml, '//pago20:TrasladoDR[@TipoFactorDR="Tasa"]'))->toHaveCount(1)
            ->{0}->toMatchArray(['BaseDR' => '500.000000', 'ImporteDR' => '80.000000'])
            ->and(CfdiExample::values($xml, '//pago20:TrasladoDR[@TipoFactorDR="Exento"]/@BaseDR'))->toBe(['250.000000'])
            ->and(CfdiExample::values($xml, '//pago20:Totales/@MontoTotalPagos'))->toBe(['830.00']);
    });
})->skip(fn (): bool => ! satTestCsdFilesExist(), SAT_TEST_CSD_MISSING);
