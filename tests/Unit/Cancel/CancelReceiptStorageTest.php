<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use JiagBrody\LaravelFacturaMx\Actions\UpdateRecordsIfTheInvoiceHasBeenSentByThePacToCancelAction;
use JiagBrody\LaravelFacturaMx\Enums\InvoiceCfdiCancelTypeEnum;
use JiagBrody\LaravelFacturaMx\Models\Invoice;
use JiagBrody\LaravelFacturaMx\Models\InvoiceCfdi;
use JiagBrody\LaravelFacturaMx\Models\InvoiceDocument;

// El acuse lleva RFC y UUID: va al mismo disco que el XML timbrado, nunca a uno publico por default.
function saveCancelReceipt(): InvoiceDocument
{
    $cfdi = new InvoiceCfdi;
    $cfdi->invoice_id = Invoice::factory()->create()->id;
    $cfdi->uuid = '00000000-0000-4000-8000-000000000001';
    $cfdi->save();

    (new UpdateRecordsIfTheInvoiceHasBeenSentByThePacToCancelAction)->make(
        invoiceCfdi: $cfdi,
        cancelTypeEnum: InvoiceCfdiCancelTypeEnum::NEW_NOT_EXECUTED,
        replacementInvoiceCfdi: null,
        xmlFile: '<Acuse/>',
        fileName: 'acuse-cancelacion-de-prueba',
    );

    return InvoiceDocument::sole();
}

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    Storage::fake('cfdi');
});

it('guarda el acuse en el disco privado por default', function () {
    $document = saveCancelReceipt();

    expect($document->storage)->toBe('local')
        ->and($document->file)->toBe('files/acuses/acuse-cancelacion-de-prueba.xml')
        ->and(Storage::disk('local')->get($document->file))->toBe('<Acuse/>')
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('guarda el acuse en el disco configurado', function () {
    config()->set('jiagbrody-laravel-factura-mx.filesystem_disk', 'cfdi');

    $document = saveCancelReceipt();

    expect($document->storage)->toBe('cfdi')
        ->and(Storage::disk('cfdi')->exists($document->file))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});
