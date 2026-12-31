<?php

declare(strict_types=1);

use Barryvdh\DomPDF\ServiceProvider as DomPdfServiceProvider;
use JiagBrody\LaravelFacturaMx\Sat\Helper\GeneratePdfDocumentFromXmlObjectForIngresoHelper;

function comprobanteParaPdf(): array
{
    return ['Total' => '1160.00', 'Emisor' => ['Nombre' => 'EMPRESA EJEMPLO FICTICIA'], 'Conceptos' => []];
}

function renderInvoiceView(): string
{
    return view('jiagbrody-laravel-factura-mx::pdf.invoices.invoice_ingreso', [
        'comprobante' => comprobanteParaPdf(),
        'episode' => null,
        'statement' => null,
        'readableText' => '',
        'qrCode' => '',
    ])->render();
}

it('sale sin logo por default', function () {
    expect(renderInvoiceView())->toContain('EMPRESA EJEMPLO FICTICIA')
        ->not->toContain('class="logo"');
});

it('sale sin logo si el archivo configurado no existe', function () {
    config()->set('jiagbrody-laravel-factura-mx.pdf_logo_path', __DIR__.'/no-existe.png');

    expect(renderInvoiceView())->not->toContain('class="logo"');
});

it('incrusta el logo configurado', function () {
    app()->register(DomPdfServiceProvider::class); // una app real lo descubre sola
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $path = tempnam(sys_get_temp_dir(), 'logo');
    file_put_contents($path, $png);
    config()->set('jiagbrody-laravel-factura-mx.pdf_logo_path', $path);

    try {
        expect(renderInvoiceView())->toContain('src="data:image/png;base64,'.base64_encode($png).'"')
            ->and((new GeneratePdfDocumentFromXmlObjectForIngresoHelper)(comprobanteParaPdf()))->toStartWith('%PDF');
    } finally {
        unlink($path);
    }
});
