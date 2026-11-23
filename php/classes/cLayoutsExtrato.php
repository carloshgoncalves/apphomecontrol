<?php

require_once __DIR__ . '/cLayoutExtratoBancoBrasilV01.php';
require_once __DIR__ . '/cLayoutExtratoBancoBrasilCsvV02.php';
require_once __DIR__ . '/cLayoutExtratoBancoBrasilOfxV01.php';
require_once __DIR__ . '/cLayoutExtratoNubankCsvV01.php';
require_once __DIR__ . '/cLayoutFaturaCsvV01.php';
require_once __DIR__ . '/cLayoutFaturaBancoBrasilOfxV01.php';

class cLayoutsExtrato
{
    public static function listarPorCodigoBanco(?string $codigoBanco = null): array
    {
        $layouts = [
            new cLayoutExtratoBancoBrasilV01(),
            new cLayoutExtratoBancoBrasilCsvV02(),
            new cLayoutExtratoBancoBrasilOfxV01(),
            new cLayoutExtratoNubankCsvV01(),
            new cLayoutFaturaCsvV01(),
            new cLayoutFaturaBancoBrasilOfxV01(),
        ];

        if ($codigoBanco === null) {
            return $layouts;
        }

        return array_values(array_filter($layouts, fn(cLayoutExtratoInterface $layout): bool => in_array($layout->getCodigoBanco(), [$codigoBanco, '*'], true)));
    }

    public static function initByCodigo(string $codigo): ?cLayoutExtratoInterface
    {
        foreach (self::listarPorCodigoBanco() as $layout) {
            if ($layout->getCodigo() === $codigo) {
                return $layout;
            }
        }

        return null;
    }

    public static function initByBancoEExtensao(?string $codigoBanco, string $extensao): ?cLayoutExtratoInterface
    {
        foreach (self::listarPorCodigoBanco($codigoBanco) as $layout) {
            if (in_array(strtolower($extensao), $layout->getExtensoes(), true)) {
                return $layout;
            }
        }

        return null;
    }
}
