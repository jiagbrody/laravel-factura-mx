<?php

use JiagBrody\LaravelFacturaMx\Tests\Support\SatTestCsd;
use JiagBrody\LaravelFacturaMx\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

const SAT_TEST_CSD_MISSING = 'Falta el CSD de pruebas del SAT (EKU9003173C9); ver workbench/private/README.md';

/*
 * Los tests que sellan un CFDI necesitan el CSD de pruebas del SAT. No se versiona porque el SAT
 * lo renueva: cada quien lo descarga siguiendo workbench/private/README.md.
 */
function satTestCsdFilesExist(): bool
{
    return SatTestCsd::companyAttributes() !== null;
}
