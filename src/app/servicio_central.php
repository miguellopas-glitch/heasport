<?php

function registrarErroresXml(): void
{
    foreach (libxml_get_errors() as $error) {
        error_log('XML inválido: ' . trim($error->message));
    }

    libxml_clear_errors();
}

function cargarXmlValidado(string $origen, string $xsdPath)
{
    $estadoAnterior = libxml_use_internal_errors(true);
    libxml_clear_errors();

    $contexto = stream_context_create([
        'http' => [
            'timeout' => 5,
            'follow_location' => 1,
            'user_agent' => 'HeaSport/1.0',
        ],
    ]);

    if (filter_var($origen, FILTER_VALIDATE_URL)) {
        $contenido = @file_get_contents($origen, false, $contexto);
    } else {
        $contenido = @file_get_contents($origen);
    }

    if ($contenido === false) {
        error_log('No se pudo cargar el XML: ' . $origen);
        libxml_use_internal_errors($estadoAnterior);
        return false;
    }

    $doc = new DOMDocument();

    if (!$doc->loadXML($contenido, LIBXML_NONET | LIBXML_NOBLANKS)) {
        registrarErroresXml();
        libxml_use_internal_errors($estadoAnterior);
        return false;
    }

    if (!is_file($xsdPath)) {
        error_log('No se encontró el XSD: ' . $xsdPath);
        libxml_use_internal_errors($estadoAnterior);
        return false;
    }

    if (!$doc->schemaValidate($xsdPath)) {
        registrarErroresXml();
        libxml_use_internal_errors($estadoAnterior);
        return false;
    }

    $xml = simplexml_import_dom($doc);

    if ($xml === false) {
        error_log('No se pudo convertir el documento XML validado.');
    }

    libxml_clear_errors();
    libxml_use_internal_errors($estadoAnterior);

    return $xml;
}

function validarXml(string $origen, string $xsdPath): bool
{
    return cargarXmlValidado($origen, $xsdPath) !== false;
}