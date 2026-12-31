<?php

declare(strict_types=1);

use CfdiUtils\Cfdi;
use JiagBrody\LaravelFacturaMx\Enums\InvoiceStatusEnum;
use JiagBrody\LaravelFacturaMx\LaravelFacturaMx;
use JiagBrody\LaravelFacturaMx\Models\InvoiceCompany;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ComprobanteAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ConceptoAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ImpuestoTrasladoAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ReceptorAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\RetencionesLocalesAtributos;
use JiagBrody\LaravelFacturaMx\Tests\Support\SatTestCsd;

// La validacion local (XSD + reglas del SAT) corre dentro de build(): si el CFDI o su sello
// fueran invalidos, lanzaria CfdiPreValidationException. La primera vez descarga los recursos del SAT.
it('crea, sella y guarda el borrador de un ingreso con IVA e impuesto local', function () {
    $csd = SatTestCsd::companyAttributes();
    $company = InvoiceCompany::factory()->create($csd);

    $voucher = (new LaravelFacturaMx)->create()->ingreso()->custom($company);

    $atributos = new ComprobanteAtributos;
    $atributos->setSerie('PATIENT');
    $atributos->setFolio('2');
    $atributos->setFormaPago('01');
    $atributos->setMetodoPago('PUE');
    $atributos->setMoneda('MXN');
    $atributos->setTipoDeComprobante('I');
    $atributos->setExportacion('01');
    $atributos->setLugarExpedicion('63732');
    $voucher->addAtributos($atributos);

    $receptor = new ReceptorAtributos;
    $receptor->setRfc('URE180429TM6');
    $receptor->setNombre('UNIVERSIDAD ROBOTICA ESPAÑOLA');
    $receptor->setDomicilioFiscalReceptor('86991');
    $receptor->setRegimenFiscalReceptor('601');
    $receptor->setUsoCFDI('G03');
    $voucher->addReceptor($receptor);

    $traslado = new ImpuestoTrasladoAtributos;
    $traslado->setBase(1000);
    $traslado->setImpuesto('002');
    $traslado->setTipoFactor('Tasa');
    $traslado->setTasaOCuota('0.160000');
    $traslado->setImporte(160);

    $concepto = new ConceptoAtributos;
    $concepto->setClaveProdServ('85121808');
    $concepto->setNoIdentificacion('ES-1');
    $concepto->setCantidad(2);
    $concepto->setClaveUnidad('E48');
    $concepto->setDescripcion('RX ABDOMEN 1 POS.');
    $concepto->setValorUnitario(500);
    $concepto->setImporte(1000);
    $concepto->setObjetoImp('02');
    $concepto->addImpuestoTraslado($traslado);
    $voucher->addConceptos(collect([$concepto]));

    $cedular = new RetencionesLocalesAtributos;
    $cedular->setImpLocRetenido('Impuesto Cedular');
    $cedular->setTasaDeRetencion('3.00');
    $cedular->setImporte('30.00');
    $voucher->addComplementoImpuestosLocales(collect([$cedular]));

    $build = $voucher->build();
    $comprobante = Cfdi::newFromString($build->getXmlContent())->getQuickReader();

    expect($comprobante['Sello'])->not->toBeEmpty()
        ->and($comprobante['NoCertificado'])->toBe($csd['serial_number'])
        ->and($comprobante['SubTotal'])->toBe('1000.00')
        ->and($comprobante['Total'])->toBe('1130.00');

    $invoice = $build->createNewInvoice();

    expect($invoice->exists)->toBeTrue()
        ->and($invoice->invoice_company_id)->toBe($company->id)
        ->and($invoice->invoice_status_id)->toBe(InvoiceStatusEnum::DRAFT->value)
        ->and($invoice->serie)->toBe('PATIENT')
        ->and($invoice->folio)->toBe('2');
})->skip(fn (): bool => ! satTestCsdFilesExist(), SAT_TEST_CSD_MISSING);
