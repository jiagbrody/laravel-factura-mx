<?php

declare(strict_types=1);

use CfdiUtils\CfdiCreator40;
use CfdiUtils\Elements\Cfdi40\Comprobante;
use CfdiUtils\Elements\ImpLocal10\ImpuestosLocales;
use JiagBrody\LaravelFacturaMx\Sat\AttributeAssembly;
use JiagBrody\LaravelFacturaMx\Sat\Create\Helpers\GenericCreator;
use JiagBrody\LaravelFacturaMx\Sat\Create\SumasConceptosSinResiduo;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceCompanyHelper;
use PhpCfdi\Credentials\Credential;

/** Caso real rechazado por el PAC: los descuentos suman 199.645 exactos. */
function addHalfCentConceptos(Comprobante $comprobante): Comprobante
{
    foreach ([
        ['918.150000', '91.815000', '826.335000', '132.213600'],
        ['1078.300000', '107.830000', '970.470000', '155.275200'],
    ] as [$importe, $descuento, $base, $iva]) {
        $comprobante->addConcepto(['Importe' => $importe, 'Descuento' => $descuento])->addTraslado([
            'Base' => $base, 'Impuesto' => '002', 'TipoFactor' => 'Tasa', 'TasaOCuota' => '0.160000', 'Importe' => $iva,
        ]);
    }

    return $comprobante;
}

/** Redondeo exacto a centavos, sin float. Los importes van en millonesimas. */
function exactCents(int $millionths): float
{
    return intdiv($millionths + 5000, 10000) / 100;
}

function millionthsToString(int $millionths): string
{
    return sprintf('%d.%06d', intdiv($millionths, 1000000), $millionths % 1000000);
}

it('redondea hacia arriba el medio centavo exacto del descuento', function () {
    $sumas = new SumasConceptosSinResiduo(addHalfCentConceptos(new Comprobante));

    expect($sumas->getSubTotal())->toBe(1996.45)
        ->and($sumas->getDescuento())->toBe(199.65)
        ->and($sumas->getImpuestosTrasladados())->toBe(287.49)
        ->and($sumas->getTotal())->toBe(2084.29);
});

it('redondea sin residuo subtotal, traslados, exentos, retenciones e impuestos locales', function () {
    $comprobante = new Comprobante;
    foreach (['91.815000', '107.830000'] as $value) {
        $concepto = $comprobante->addConcepto(['Importe' => $value]);
        $concepto->addTraslado([
            'Base' => $value, 'Impuesto' => '002', 'TipoFactor' => 'Tasa', 'TasaOCuota' => '0.160000', 'Importe' => $value,
        ]);
        $concepto->addTraslado(['Base' => $value, 'Impuesto' => '002', 'TipoFactor' => 'Exento']);
        $concepto->addRetencion([
            'Base' => $value, 'Impuesto' => '001', 'TipoFactor' => 'Tasa', 'TasaOCuota' => '0.100000', 'Importe' => $value,
        ]);
    }
    $locales = new ImpuestosLocales;
    foreach (['91.815000', '107.830000'] as $value) {
        $locales->addTrasladoLocal(['ImpLocTrasladado' => 'ISH', 'TasadeTraslado' => '3.00', 'Importe' => $value]);
        $locales->addRetencionLocal(['ImpLocRetenido' => 'Cedular', 'TasadeRetencion' => '3.00', 'Importe' => $value]);
    }
    $comprobante->addComplemento($locales);

    $sumas = new SumasConceptosSinResiduo($comprobante);

    expect($sumas->getSubTotal())->toBe(199.65)
        ->and(array_values($sumas->getTraslados())[0])->toMatchArray(['Base' => 199.65, 'Importe' => 199.65])
        ->and(array_values($sumas->getExentos())[0]['Base'])->toBe(199.65)
        ->and(array_values($sumas->getRetenciones())[0]['Importe'])->toBe(199.65)
        ->and($sumas->getImpuestosTrasladados())->toBe(199.65)
        ->and($sumas->getImpuestosRetenidos())->toBe(199.65)
        ->and($sumas->getLocalesImpuestosTrasladados())->toBe(199.65)
        ->and($sumas->getLocalesImpuestosRetenidos())->toBe(199.65)
        ->and($sumas->getTotal())->toBe(199.65);
});

it('coincide con la aritmetica exacta en comprobantes al azar', function () {
    mt_srand(2026);
    $failures = 0;

    for ($i = 0; $i < 2000; $i++) {
        $comprobante = new Comprobante;
        $sums = ['importe' => 0, 'descuento' => 0, 'base' => 0, 'iva' => 0];
        for ($j = mt_rand(2, 12); $j > 0; $j--) {
            $importe = mt_rand(1000, 500000) * 10000;
            $descuento = intdiv($importe, 10);
            $base = $importe - $descuento;
            $iva = intdiv($base * 16, 100);
            $comprobante->addConcepto([
                'Importe' => millionthsToString($importe), 'Descuento' => millionthsToString($descuento),
            ])->addTraslado([
                'Base' => millionthsToString($base), 'Impuesto' => '002', 'TipoFactor' => 'Tasa',
                'TasaOCuota' => '0.160000', 'Importe' => millionthsToString($iva),
            ]);
            $sums['importe'] += $importe;
            $sums['descuento'] += $descuento;
            $sums['base'] += $base;
            $sums['iva'] += $iva;
        }

        $sumas = new SumasConceptosSinResiduo($comprobante);
        $traslado = array_values($sumas->getTraslados())[0];
        $actual = [$sumas->getSubTotal(), $sumas->getDescuento(), $traslado['Base'], $traslado['Importe']];
        $failures += $actual === array_map(exactCents(...), array_values($sums)) ? 0 : 1;
    }

    expect($failures)->toBe(0);
});

it('GenericCreator escribe en el XML los totales sin residuo', function () {
    // Se omite solo el sellado: requiere un CSD y los XSLT del SAT.
    $cfdi = Mockery::mock(CfdiCreator40::class)->makePartial();
    $cfdi->__construct();
    $cfdi->shouldReceive('addSello')->once();
    addHalfCentConceptos($cfdi->comprobante());
    $credential = Mockery::mock(Credential::class);
    $credential->shouldReceive('privateKey->pem')->andReturn('');
    $credential->shouldReceive('privateKey->passPhrase')->andReturn('');

    $creator = new class($cfdi, $credential, Mockery::mock(InvoiceCompanyHelper::class)) extends GenericCreator
    {
        public function __construct(CfdiCreator40 $cfdi, Credential $credential, InvoiceCompanyHelper $company)
        {
            $this->creatorCfdi = $cfdi;
            $this->credential = $credential;
            $this->companyHelper = $company;
            $this->attributeAssembly = new AttributeAssembly;
        }
    };
    $creator->build(validate: false);

    expect($cfdi->comprobante()['SubTotal'])->toBe('1996.45')
        ->and($cfdi->comprobante()['Descuento'])->toBe('199.65')
        ->and($cfdi->comprobante()['Total'])->toBe('2084.29');
});
