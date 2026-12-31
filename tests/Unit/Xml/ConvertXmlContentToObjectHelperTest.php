<?php

declare(strict_types=1);

use JiagBrody\LaravelFacturaMx\Exceptions\FacturaMxException;
use JiagBrody\LaravelFacturaMx\Sat\Helper\ConvertXmlContentToObjectHelper;

/*
 * Characterization tests: fijan la forma en que phpcfdi/cfdi-to-json entrega el
 * CFDI. El paquete (y el PDF) dependen de que nodos llegan como lista aunque
 * solo haya uno, asi que un cambio aqui rompe a los consumidores.
 */

function sampleIngresoXml(): string
{
    return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:tfd="http://www.sat.gob.mx/TimbreFiscalDigital" Version="4.0" SubTotal="1996.45" Descuento="199.65" Total="2084.29">
  <cfdi:Emisor Rfc="EKU9003173C9" Nombre="ESCUELA KEMPER URGATE &amp; ASOCIADOS"/>
  <cfdi:Conceptos>
    <cfdi:Concepto Descripcion="Atención médica" Importe="918.150000">
      <cfdi:Impuestos>
        <cfdi:Traslados>
          <cfdi:Traslado Base="826.335000" Impuesto="002" TasaOCuota="0.160000"/>
        </cfdi:Traslados>
      </cfdi:Impuestos>
    </cfdi:Concepto>
  </cfdi:Conceptos>
  <cfdi:Impuestos TotalImpuestosTrasladados="287.49">
    <cfdi:Traslados>
      <cfdi:Traslado Base="1796.81" Impuesto="002" Importe="287.49"/>
    </cfdi:Traslados>
  </cfdi:Impuestos>
  <cfdi:Complemento>
    <tfd:TimbreFiscalDigital Version="1.1" UUID="8BC5C440-B346-5FFC-BD36-A49D0A9944E9"/>
  </cfdi:Complemento>
</cfdi:Comprobante>
XML;
}

it('convierte un CFDI de ingreso conservando atributos como texto y nodos repetibles como lista', function () {
    expect(ConvertXmlContentToObjectHelper::make(sampleIngresoXml(), true))->toEqual([
        'Version' => '4.0',
        'SubTotal' => '1996.45',
        'Descuento' => '199.65',
        'Total' => '2084.29',
        'Emisor' => ['Rfc' => 'EKU9003173C9', 'Nombre' => 'ESCUELA KEMPER URGATE & ASOCIADOS'],
        'Conceptos' => ['Concepto' => [[
            'Descripcion' => 'Atención médica',
            'Importe' => '918.150000',
            'Impuestos' => ['Traslados' => ['Traslado' => [
                ['Base' => '826.335000', 'Impuesto' => '002', 'TasaOCuota' => '0.160000'],
            ]]],
        ]]],
        'Impuestos' => [
            'TotalImpuestosTrasladados' => '287.49',
            'Traslados' => ['Traslado' => [['Base' => '1796.81', 'Impuesto' => '002', 'Importe' => '287.49']]],
        ],
        'Complemento' => [
            'TimbreFiscalDigital' => ['Version' => '1.1', 'UUID' => '8BC5C440-B346-5FFC-BD36-A49D0A9944E9'],
        ],
    ]);
});

it('entrega objetos y arreglos equivalentes', function () {
    $helper = new ConvertXmlContentToObjectHelper(sampleIngresoXml());
    $object = $helper->makeObject();

    expect($object->Total)->toBe('2084.29')
        ->and($object->Complemento->TimbreFiscalDigital->UUID)->toBe('8BC5C440-B346-5FFC-BD36-A49D0A9944E9')
        ->and(json_decode((string) json_encode($object), true))->toBe($helper->makeArray());
});

it('entrega los pagos y sus documentos relacionados como lista', function () {
    $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:pago20="http://www.sat.gob.mx/Pagos20" Version="4.0">
  <cfdi:Complemento>
    <pago20:Pagos Version="2.0">
      <pago20:Pago Monto="100.00"><pago20:DoctoRelacionado IdDocumento="A" ImpPagado="100.00"/></pago20:Pago>
    </pago20:Pagos>
  </cfdi:Complemento>
</cfdi:Comprobante>
XML;

    $pagos = ConvertXmlContentToObjectHelper::make($xml, true)['Complemento']['Pagos'];

    expect($pagos['Pago'])->toEqual([
        ['Monto' => '100.00', 'DoctoRelacionado' => [['IdDocumento' => 'A', 'ImpPagado' => '100.00']]],
    ]);
});

it('lanza FacturaMxException con XML vacio o invalido', function (string $xml) {
    ConvertXmlContentToObjectHelper::make($xml);
})->with(['vacio' => '  ', 'malformado' => '<cfdi:Comprobante'])->throws(FacturaMxException::class);
