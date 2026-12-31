<?php

declare(strict_types=1);

use Barryvdh\DomPDF\ServiceProvider as DomPdfServiceProvider;
use JiagBrody\LaravelFacturaMx\Sat\Helper\GeneratePdfDocumentFromXmlObjectForIngresoHelper;

function comprobanteTimbrado(): array
{
    return [
        'Total' => '116.00',
        'Sello' => 'SELLO-DEL-EMISOR-12345678',
        'Emisor' => ['Rfc' => 'EKU9003173C9', 'Nombre' => 'ESCUELA KEMPER URGATE'],
        'Receptor' => ['Rfc' => 'EJE010203AB4', 'Nombre' => 'EMPRESA EJEMPLO FICTICIA'],
        'Conceptos' => [],
        'Complemento' => ['TimbreFiscalDigital' => [
            'UUID' => '00000000-0000-4000-8000-000000000001',
            'FechaTimbrado' => '2026-01-15T10:00:00',
            'RfcProvCertif' => 'AAA010101AAA',
            'NoCertificadoSAT' => '00001000000000000000',
            'SelloCFD' => 'SELLO-DEL-EMISOR-12345678',
            'SelloSAT' => 'SELLO-DEL-SAT',
        ]],
    ];
}

it('genera el PDF de un CFDI timbrado', function () {
    app()->register(DomPdfServiceProvider::class); // una app real lo descubre sola

    expect((new GeneratePdfDocumentFromXmlObjectForIngresoHelper)(comprobanteTimbrado()))->toStartWith('%PDF');
});

it('muestra el QR que recibe la vista', function () {
    $html = view('jiagbrody-laravel-factura-mx::pdf.invoices.invoice_ingreso', [
        'comprobante' => comprobanteTimbrado(),
        'episode' => null,
        'statement' => null,
        'readableText' => '',
        'qrCode' => '<svg>qr</svg>',
    ])->render();

    expect($html)->toContain('src="data:image/svg+xml;base64,'.base64_encode('<svg>qr</svg>').'"');
});
