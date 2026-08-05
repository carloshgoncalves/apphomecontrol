<?php

require_once __DIR__ . '/cLayoutExtratoInterface.php';

class cLayoutExtratoBancoBrasilCsvV02 implements cLayoutExtratoInterface
{
    public function getCodigo(): string { return 'bb_csv_v02'; }
    public function getNome(): string { return 'BB CSV v02'; }
    public function getCodigoBanco(): string { return '001'; }
    public function getExtensoes(): array { return ['csv']; }

    public function importar(string $arquivo): array
    {
        if (strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)) !== 'csv') {
            throw new RuntimeException('O layout BB CSV v02 aceita somente arquivos CSV.');
        }

        $handle = fopen($arquivo, 'r');
        if ($handle === false) {
            throw new RuntimeException('Nao foi possivel ler o arquivo CSV.');
        }

        $header = fgetcsv($handle, 0, ',');
        if ($header === false) {
            fclose($handle);
            throw new RuntimeException('O CSV esta vazio.');
        }

        $columns = [];
        foreach ($header as $index => $name) {
            $columns[$this->normalizarCabecalho($this->converterParaUtf8((string)$name))] = $index;
        }

        foreach (['data', 'historico', 'numero_do_documento', 'valor'] as $required) {
            if (!array_key_exists($required, $columns)) {
                fclose($handle);
                throw new RuntimeException('O arquivo nao corresponde ao BB CSV v02.');
            }
        }

        $items = [];
        $linha = 1;
        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            $linha++;
            $data = trim($this->converterParaUtf8((string)($row[$columns['data']] ?? '')));
            $historico = trim($this->converterParaUtf8((string)($row[$columns['historico']] ?? '')));

            if (!$this->isDataValida($data) || $this->isLinhaSaldo($historico)) {
                continue;
            }

            $valor = $this->valor($this->converterParaUtf8((string)($row[$columns['valor']] ?? '')));
            if ($valor === null) {
                continue;
            }

            $documento = trim($this->converterParaUtf8((string)($row[$columns['numero_do_documento']] ?? '')));
            $dependencia = trim($this->converterParaUtf8((string)($row[$columns['dependencia_origem']] ?? '')));
            $balancete = trim($this->converterParaUtf8((string)($row[$columns['data_do_balancete']] ?? '')));
            $detalhes = implode(' | ', array_filter([
                $dependencia !== '' ? 'Dependencia: ' . $dependencia : null,
                $balancete !== '' ? 'Balancete: ' . $balancete : null,
            ]));
            $items[] = [
                'linha_origem' => $linha,
                'data_movimento' => DateTime::createFromFormat('d/m/Y', $data)->format('Y-m-d'),
                'descricao' => mb_substr($historico, 0, 255),
                'detalhes' => $detalhes ?: null,
                'documento' => $documento ?: null,
                'valor' => abs($valor),
                'tipo' => $valor >= 0 ? 'receita' : 'despesa',
            ];
        }

        fclose($handle);
        return $items;
    }

    private function converterParaUtf8(string $value): string
    {
        return mb_check_encoding($value, 'UTF-8') ? $value : mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');
    }

    private function normalizarCabecalho(string $value): string
    {
        $value = trim(mb_strtolower(ltrim($value, "\xEF\xBB\xBF")));
        $value = strtr($value, ['ç' => 'c', 'ã' => 'a', 'á' => 'a', 'à' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', '°' => '']);
        return preg_replace('/[^a-z0-9]+/', '_', $value) ?: '';
    }

    private function isDataValida(string $data): bool
    {
        $date = DateTime::createFromFormat('d/m/Y', $data);
        return $date !== false && $date->format('d/m/Y') === $data;
    }

    private function isLinhaSaldo(string $historico): bool
    {
        $normalizado = preg_replace('/\s+/', '', mb_strtolower($historico));
        return in_array($normalizado, ['saldo', 'saldoanterior', 'saldododia'], true);
    }

    private function valor(string $value): ?float
    {
        $value = trim(str_replace(['R$', ' '], '', $value));
        if ($value === '') {
            return null;
        }

        if (str_contains($value, ',')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        }

        return is_numeric($value) ? (float)$value : null;
    }
}
