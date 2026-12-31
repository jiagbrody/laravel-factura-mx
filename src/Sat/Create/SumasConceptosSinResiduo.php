<?php

declare(strict_types=1);

namespace JiagBrody\LaravelFacturaMx\Sat\Create;

use CfdiUtils\Nodes\NodeInterface;
use CfdiUtils\SumasConceptos\SumasConceptos;

/**
 * Sumas de los conceptos sin el residuo binario de acumular importes en float.
 *
 * NOTA: solucion temporal a un defecto de eclipxe/cfdiutils (presente en 3.0.4),
 * ya reportado a su autor. SumasConceptos acumula en float y redondea
 * directo a centavos: 91.815 + 107.83 queda en 199.64499999999998 y, desde
 * PHP 8.4 (round() ya no hace "pre-rounding"), da 199.64 en vez de 199.65. El
 * PAC rechaza ese CFDI con CFDI40111. Cuando cfdiutils publique la correccion:
 * subir su version minima en composer.json, borrar esta clase y volver a
 * addSumasConceptos(null, 2) en GenericCreator. Sus tests deben seguir pasando.
 *
 * Los importes de un CFDI llevan como maximo 6 decimales, asi que la suma exacta
 * tambien. Redondear primero a 6 elimina el residuo; despues se redondea a centavos.
 */
final class SumasConceptosSinResiduo extends SumasConceptos
{
    private const DECIMALES_IMPORTE = 6;

    private const DECIMALES_TOTALES = 2;

    public function __construct(NodeInterface $comprobante)
    {
        parent::__construct($comprobante, self::DECIMALES_IMPORTE);
    }

    public function getSubTotal(): float
    {
        return $this->toCents(parent::getSubTotal());
    }

    public function getDescuento(): float
    {
        return $this->toCents(parent::getDescuento());
    }

    /** Se calcula con los totales ya redondeados, que son los que se imprimen en el CFDI. */
    public function getTotal(): float
    {
        return $this->toCents(
            $this->getSubTotal()
            - $this->getDescuento()
            + $this->getImpuestosTrasladados()
            - $this->getImpuestosRetenidos()
            + $this->getLocalesImpuestosTrasladados()
            - $this->getLocalesImpuestosRetenidos()
        );
    }

    public function getTraslados(): array
    {
        return array_map(function (array $traslado): array {
            $traslado['Base'] = $this->toCents($traslado['Base']);
            $traslado['Importe'] = $this->toCents($traslado['Importe']);

            return $traslado;
        }, parent::getTraslados());
    }

    public function getExentos(): array
    {
        return array_map(function (array $exento): array {
            $exento['Base'] = $this->toCents($exento['Base']);

            return $exento;
        }, parent::getExentos());
    }

    public function getRetenciones(): array
    {
        return array_map(function (array $retencion): array {
            $retencion['Importe'] = $this->toCents($retencion['Importe']);

            return $retencion;
        }, parent::getRetenciones());
    }

    public function getImpuestosTrasladados(): float
    {
        return $this->toCents(array_sum(array_column($this->getTraslados(), 'Importe')));
    }

    public function getImpuestosRetenidos(): float
    {
        return $this->toCents(array_sum(array_column($this->getRetenciones(), 'Importe')));
    }

    public function getLocalesImpuestosTrasladados(): float
    {
        return $this->toCents(parent::getLocalesImpuestosTrasladados());
    }

    public function getLocalesImpuestosRetenidos(): float
    {
        return $this->toCents(parent::getLocalesImpuestosRetenidos());
    }

    private function toCents(float $value): float
    {
        return round(round($value, self::DECIMALES_IMPORTE), self::DECIMALES_TOTALES);
    }
}
