<?php

declare(strict_types=1);

namespace JiagBrody\LaravelFacturaMx\Tests\Support;

use CfdiUtils\Certificado\Certificado;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Localiza el CSD de pruebas del SAT que cada quien descarga (ver workbench/private/README.md).
 *
 * No depende de nombres de archivo ni de carpetas: el SAT los cambia en cada renovacion. Busca
 * en todo "sat_files_path" y, si hay varios, usa el de vencimiento mas lejano.
 */
final class SatTestCsd
{
    public const RFC = 'EKU9003173C9';

    /**
     * Atributos para InvoiceCompany::factory(), o null si no se ha descargado el CSD.
     *
     * @return array{certificate_path: string, key_path: string, serial_number: string}|null
     */
    public static function companyAttributes(): ?array
    {
        $base = (string) config('jiagbrody-laravel-factura-mx.sat_files_path');
        if (! is_dir($base)) {
            return null;
        }

        $found = null;
        $latestExpiration = 0;
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            // El ZIP del SAT trae tambien la e.firma (FIEL), que no sirve para sellar: su .cer no empieza con "CSD_".
            if (! preg_match('/^CSD_.*'.self::RFC.'.*\.cer$/i', $file->getFilename())) {
                continue;
            }

            $certificatePath = $file->getPathname();
            $keyPath = substr($certificatePath, 0, -4).'.key';
            if (! is_file($keyPath)) {
                continue;
            }

            $certificate = new Certificado($certificatePath);
            if ($certificate->getValidTo() <= $latestExpiration) {
                continue;
            }

            $latestExpiration = $certificate->getValidTo();
            $found = [
                'certificate_path' => substr($certificatePath, strlen($base)),
                'key_path' => substr($keyPath, strlen($base)),
                'serial_number' => $certificate->getSerial(),
            ];
        }

        return $found;
    }
}
