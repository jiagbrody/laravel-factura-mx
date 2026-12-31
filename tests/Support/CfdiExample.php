<?php

declare(strict_types=1);

namespace JiagBrody\LaravelFacturaMx\Tests\Support;

use JiagBrody\LaravelFacturaMx\Models\InvoiceCompany;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\CfdiRelacionadosAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ComprobanteAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ConceptoAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ImpuestoTrasladoAtributos;
use JiagBrody\LaravelFacturaMx\Sat\InvoiceSatData\ReceptorAtributos;
use RuntimeException;
use SimpleXMLElement;

/**
 * Piezas de CFDI con datos ficticios para armar los casos de prueba.
 */
final class CfdiExample
{
    public const UUID_A = '00000000-0000-4000-8000-00000000000A';

    public const UUID_B = '00000000-0000-4000-8000-00000000000B';

    public static function company(): InvoiceCompany
    {
        return InvoiceCompany::factory()->create(SatTestCsd::companyAttributes());
    }

    public static function comprobante(string $tipo = 'I', string $formaPago = '03', string $metodoPago = 'PUE', string $moneda = 'MXN', string $tipoCambio = '1'): ComprobanteAtributos
    {
        $atributos = new ComprobanteAtributos;
        $atributos->setSerie('A');
        $atributos->setFolio('1');
        $atributos->setTipoDeComprobante($tipo);
        $atributos->setFormaPago($formaPago);
        $atributos->setMetodoPago($metodoPago);
        $atributos->setMoneda($moneda);
        $atributos->setTipoCambio($tipoCambio);
        $atributos->setExportacion('01');
        $atributos->setLugarExpedicion('63732');

        return $atributos;
    }

    public static function receptor(string $usoCfdi = 'G03'): ReceptorAtributos
    {
        $receptor = new ReceptorAtributos;
        $receptor->setRfc('EJE010203AB4');
        $receptor->setNombre('EMPRESA EJEMPLO FICTICIA');
        $receptor->setDomicilioFiscalReceptor('44100');
        $receptor->setRegimenFiscalReceptor('601');
        $receptor->setUsoCFDI($usoCfdi);

        return $receptor;
    }

    /** Concepto con objeto de impuesto 02 e IVA al 16 %. */
    public static function conceptoIva16(float $precio, float $cantidad = 1.0, float $descuento = 0.0): ConceptoAtributos
    {
        $concepto = self::concepto('02', $precio, $cantidad, $descuento);
        $base = $precio * $cantidad - $descuento;

        $traslado = new ImpuestoTrasladoAtributos;
        $traslado->setBase($base);
        $traslado->setImpuesto('002');
        $traslado->setTipoFactor('Tasa');
        $traslado->setTasaOCuota('0.160000');
        $traslado->setImporte($base * 0.16);
        $concepto->addImpuestoTraslado($traslado);

        return $concepto;
    }

    /** Concepto con objeto de impuesto 02 exento de IVA. */
    public static function conceptoExento(float $precio): ConceptoAtributos
    {
        $traslado = new ImpuestoTrasladoAtributos;
        $traslado->setBase($precio);
        $traslado->setImpuesto('002');
        $traslado->setTipoFactor('Exento');

        $concepto = self::concepto('02', $precio);
        $concepto->addImpuestoTraslado($traslado);

        return $concepto;
    }

    /** Concepto que no es objeto de impuesto (01). */
    public static function conceptoSinObjeto(float $precio): ConceptoAtributos
    {
        return self::concepto('01', $precio);
    }

    public static function relacion(string $tipo, string ...$uuids): CfdiRelacionadosAtributos
    {
        $relacion = new CfdiRelacionadosAtributos;
        $relacion->setTipoRelacion($tipo);
        foreach ($uuids as $uuid) {
            $relacion->setPushCfdiRelacionado(collect(['UUID' => $uuid]));
        }

        return $relacion;
    }

    /**
     * Valores que encuentra un XPath en el CFDI, como texto.
     *
     * @return array<int, string>
     */
    public static function values(string $xml, string $xpath): array
    {
        return array_map(strval(...), self::nodes($xml, $xpath));
    }

    /**
     * Atributos de cada nodo que encuentra un XPath.
     *
     * @return array<int, array<string, string>>
     */
    public static function attributes(string $xml, string $xpath): array
    {
        return array_map(
            fn (SimpleXMLElement $node): array => array_map(strval(...), iterator_to_array($node->attributes() ?? [])),
            self::nodes($xml, $xpath)
        );
    }

    /**
     * @return array<int, SimpleXMLElement>
     */
    private static function nodes(string $xml, string $xpath): array
    {
        $document = simplexml_load_string($xml);
        if ($document === false) {
            throw new RuntimeException('El CFDI generado no es XML valido.');
        }
        $document->registerXPathNamespace('cfdi', 'http://www.sat.gob.mx/cfd/4');
        $document->registerXPathNamespace('implocal', 'http://www.sat.gob.mx/implocal');
        $document->registerXPathNamespace('pago20', 'http://www.sat.gob.mx/Pagos20');

        return $document->xpath($xpath) ?: [];
    }

    private static function concepto(string $objetoImp, float $precio, float $cantidad = 1.0, float $descuento = 0.0): ConceptoAtributos
    {
        $concepto = new ConceptoAtributos;
        $concepto->setClaveProdServ('81111500');
        $concepto->setNoIdentificacion('SERV-001');
        $concepto->setCantidad($cantidad);
        $concepto->setClaveUnidad('E48');
        $concepto->setUnidad('Unidad de servicio');
        $concepto->setDescripcion('SERVICIO DE EJEMPLO');
        $concepto->setValorUnitario($precio);
        $concepto->setImporte($precio * $cantidad);
        $concepto->setDescuento($descuento);
        $concepto->setObjetoImp($objetoImp);

        return $concepto;
    }
}
