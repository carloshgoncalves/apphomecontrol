<?php

interface cLayoutExtratoInterface
{
    public function getCodigo(): string;
    public function getNome(): string;
    public function getCodigoBanco(): string;
    public function getExtensoes(): array;
    public function importar(string $arquivo): array;
}
