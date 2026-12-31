<?php

declare(strict_types=1);

use JiagBrody\LaravelFacturaMx\Exceptions\CfdiPreValidationException;
use JiagBrody\LaravelFacturaMx\LaravelFacturaMx;
use JiagBrody\LaravelFacturaMx\Sat\Create\Helpers\GenericCreator;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ComprobanteAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ImpuestoRetenidoAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ReceptorAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\RetencionesLocalesAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\TrasladosLocalesAtributos;
use JiagBrody\LaravelFacturaMx\Tests\Support\CfdiExample;

function ingreso(?ComprobanteAtributos $comprobante = null, ?ReceptorAtributos $receptor = null): GenericCreator
{
    $voucher = (new LaravelFacturaMx)->create()->ingreso()->custom(CfdiExample::company());
    $voucher->addAtributos($comprobante ?? CfdiExample::comprobante());
    $voucher->addReceptor($receptor ?? CfdiExample::receptor());

    return $voucher;
}

// build(validate: true) aplica el XSD y las reglas del SAT, incluido el sello: si algo no cuadra, lanza excepcion.
describe('ingreso', function () {
    it('PUE con descuento, IVA y un concepto que no es objeto de impuesto', function () {
        $voucher = ingreso();
        $voucher->addConceptos(collect([
            CfdiExample::conceptoIva16(precio: 1500.0, cantidad: 2.0, descuento: 300.0),
            CfdiExample::conceptoIva16(precio: 100.0, cantidad: 3.0),
            CfdiExample::conceptoSinObjeto(200.0),
        ]));
        $voucher->addRelacionados(collect());

        $xml = $voucher->build(validate: true)->getXmlContent();

        expect(CfdiExample::attributes($xml, '/cfdi:Comprobante')[0])->toMatchArray([
            'SubTotal' => '3500.00', 'Descuento' => '300.00', 'Total' => '3680.00', 'MetodoPago' => 'PUE',
        ])
            ->and(CfdiExample::attributes($xml, '/cfdi:Comprobante/cfdi:Impuestos/cfdi:Traslados/cfdi:Traslado'))->toHaveCount(1)->{0}->toMatchArray([
                'Base' => '3000.00', 'Impuesto' => '002', 'TipoFactor' => 'Tasa', 'TasaOCuota' => '0.160000', 'Importe' => '480.00',
            ])
            ->and(CfdiExample::values($xml, '//cfdi:Concepto/@Cantidad'))->toBe(['2.000000', '3.000000', '1.000000'])
            ->and(CfdiExample::values($xml, '//cfdi:Concepto[@ObjetoImp="01"]/cfdi:Impuestos'))->toBe([])
            ->and(CfdiExample::values($xml, '//cfdi:CfdiRelacionados'))->toBe([]);
    });

    it('PPD con un concepto gravado y otro exento', function () {
        $voucher = ingreso(CfdiExample::comprobante(formaPago: '99', metodoPago: 'PPD'));
        $voucher->addConceptos(collect([CfdiExample::conceptoIva16(1000.0), CfdiExample::conceptoExento(500.0)]));

        $xml = $voucher->build(validate: true)->getXmlContent();

        expect(CfdiExample::attributes($xml, '/cfdi:Comprobante')[0])->toMatchArray([
            'SubTotal' => '1500.00', 'Total' => '1660.00', 'FormaPago' => '99', 'MetodoPago' => 'PPD',
        ])
            ->and(CfdiExample::attributes($xml, '/cfdi:Comprobante/cfdi:Impuestos')[0])->toBe(['TotalImpuestosTrasladados' => '160.00'])
            ->and(CfdiExample::attributes($xml, '/cfdi:Comprobante/cfdi:Impuestos//cfdi:Traslado[@TipoFactor="Exento"]'))->toHaveCount(1)->{0}->toMatchArray([
                'Base' => '500.00', 'Impuesto' => '002', 'TipoFactor' => 'Exento',
            ]);
    });

    it('retencion local sobre un concepto exento', function () {
        $retencion = new RetencionesLocalesAtributos;
        $retencion->setImpLocRetenido('Impuesto Cedular');
        $retencion->setTasaDeRetencion('3.00');
        $retencion->setImporte('37.04');

        $voucher = ingreso();
        $voucher->addConceptos(collect([CfdiExample::conceptoExento(1234.56)]));
        $voucher->addComplementoImpuestosLocales(collect([$retencion]));

        $xml = $voucher->build(validate: true)->getXmlContent();

        expect(CfdiExample::values($xml, '/cfdi:Comprobante/@SubTotal'))->toBe(['1234.56'])
            ->and(CfdiExample::values($xml, '//implocal:ImpuestosLocales/@TotaldeRetenciones'))->toBe(['37.04'])
            ->and(CfdiExample::values($xml, '/cfdi:Comprobante/@Total'))->toBe(['1197.52']);
    });

    it('retencion federal y traslado local en la misma factura', function () {
        $isr = new ImpuestoRetenidoAtributos;
        $isr->setBase(1000.0);
        $isr->setImpuesto('001');
        $isr->setTipoFactor('Tasa');
        $isr->setTasaOCuota('0.100000');
        $isr->setImporte(100.0);
        $concepto = CfdiExample::conceptoIva16(1000.0);
        $concepto->addImpuestoRetenido($isr);

        $hospedaje = new TrasladosLocalesAtributos;
        $hospedaje->setImpLocTrasladado('ISH');
        $hospedaje->setTasadeTraslado('3.00');
        $hospedaje->setImporte('30.00');

        $voucher = ingreso();
        $voucher->addConceptos(collect([$concepto]));
        $voucher->addComplementoImpuestosLocales(collect([$hospedaje]));

        $xml = $voucher->build(validate: true)->getXmlContent();

        expect(CfdiExample::attributes($xml, '/cfdi:Comprobante/cfdi:Impuestos')[0])->toMatchArray([
            'TotalImpuestosTrasladados' => '160.00', 'TotalImpuestosRetenidos' => '100.00',
        ])
            ->and(CfdiExample::values($xml, '//implocal:ImpuestosLocales/@TotaldeTraslados'))->toBe(['30.00'])
            ->and(CfdiExample::values($xml, '/cfdi:Comprobante/@Total'))->toBe(['1090.00']);
    });

    it('dolares con receptor extranjero', function () {
        $receptor = new ReceptorAtributos;
        $receptor->setRfc('XEXX010101000');
        $receptor->setNombre('JOHN DOE');
        $receptor->setDomicilioFiscalReceptor('63732');
        $receptor->setRegimenFiscalReceptor('616');
        $receptor->setUsoCFDI('S01');
        $receptor->setNumRegIdTrib('123456789');
        $receptor->setResidenciaFiscal('USA');

        $voucher = ingreso(CfdiExample::comprobante(moneda: 'USD', tipoCambio: '18.500000'), $receptor);
        $voucher->addConceptos(collect([CfdiExample::conceptoIva16(100.0)]));

        $xml = $voucher->build(validate: true)->getXmlContent();

        expect(CfdiExample::attributes($xml, '/cfdi:Comprobante')[0])->toMatchArray([
            'Moneda' => 'USD', 'TipoCambio' => '18.500000', 'Total' => '116.00',
        ])
            ->and(CfdiExample::attributes($xml, '//cfdi:Receptor')[0])->toMatchArray([
                'ResidenciaFiscal' => 'USA', 'NumRegIdTrib' => '123456789',
            ]);
    });

    it('sustitucion de dos facturas en una misma relacion 04', function () {
        $voucher = ingreso();
        $voucher->addConceptos(collect([CfdiExample::conceptoIva16(100.0)]));
        $voucher->addRelacionados(collect([CfdiExample::relacion('04', CfdiExample::UUID_A, CfdiExample::UUID_B)]));

        $xml = $voucher->build(validate: true)->getXmlContent();

        expect(CfdiExample::values($xml, '//cfdi:CfdiRelacionados/@TipoRelacion'))->toBe(['04'])
            ->and(CfdiExample::values($xml, '//cfdi:CfdiRelacionado/@UUID'))->toBe([CfdiExample::UUID_A, CfdiExample::UUID_B]);
    });

    it('medio centavo exacto en el descuento', function () {
        $voucher = ingreso();
        $voucher->addConceptos(collect([
            CfdiExample::conceptoIva16(precio: 1335.91, descuento: 133.591),
            CfdiExample::conceptoIva16(precio: 31103.74, descuento: 3110.374),
        ]));

        $xml = $voucher->build(validate: true)->getXmlContent();

        expect(CfdiExample::values($xml, '/cfdi:Comprobante/@Descuento'))->toBe(['3243.97'])
            ->and(CfdiExample::values($xml, '/cfdi:Comprobante/@Total'))->toBe(['33866.99']);
    });

    it('un receptor incompleto solo se acepta sin validacion', function () {
        $incompleto = function (): GenericCreator {
            $receptor = new ReceptorAtributos;
            $receptor->setRfc('EJE010203AB4');
            $receptor->setNombre('EMPRESA EJEMPLO FICTICIA');
            $voucher = ingreso(receptor: $receptor);
            $voucher->addConceptos(collect([CfdiExample::conceptoIva16(100.0)]));

            return $voucher;
        };

        expect($incompleto()->build(validate: false)->getArrayOfXmlContentBeforeSaving()['Total'])->toBe('116.00')
            ->and(fn () => $incompleto()->build(validate: true))->toThrow(CfdiPreValidationException::class);
    });
})->skip(fn (): bool => ! satTestCsdFilesExist(), SAT_TEST_CSD_MISSING);
