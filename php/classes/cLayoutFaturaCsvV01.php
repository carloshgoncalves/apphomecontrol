<?php

require_once __DIR__ . '/cLayoutExtratoInterface.php';

class cLayoutFaturaCsvV01 implements cLayoutExtratoInterface
{
    public function getCodigo(): string { return 'fatura_csv_v01'; }
    public function getNome(): string { return 'Fatura generica CSV v01'; }
    public function getCodigoBanco(): string { return '*'; }
    public function getExtensoes(): array { return ['csv']; }

    public function importar(string $arquivo): array
    {
        if (strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)) !== 'csv') throw new RuntimeException('O layout de fatura aceita somente CSV.');
        $handle = fopen($arquivo, 'r');
        if (!$handle) throw new RuntimeException('Nao foi possivel abrir a fatura CSV.');
        try {
            $first = fgets($handle);
            rewind($handle);
            $delimiter = $first !== false && count(str_getcsv($first, ';')) > count(str_getcsv($first, ',')) ? ';' : ',';
            $header = fgetcsv($handle, 0, $delimiter);
            if (!$header) throw new RuntimeException('A fatura CSV esta vazia.');
            $columns = [];
            foreach ($header as $index => $name) $columns[$this->normalize((string)$name)] = $index;
            foreach (['data', 'descricao', 'valor'] as $required) if (!isset($columns[$required])) throw new RuntimeException('Coluna ausente na fatura CSV: ' . $required . '.');
            $items = [];
            $line = 1;
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $line++;
                if (count(array_filter($row, static fn($v): bool => trim((string)$v) !== '')) === 0) continue;
                $date = $this->date((string)($row[$columns['data']] ?? ''));
                $value = $this->value((string)($row[$columns['valor']] ?? ''));
                if ($date === null || $value === null) throw new RuntimeException('Data ou valor invalido na linha ' . $line . ' da fatura.');
                $description = trim((string)($row[$columns['descricao']] ?? ''));
                $installment = isset($columns['parcela']) ? trim((string)($row[$columns['parcela']] ?? '')) : '';
                $current = $total = null;
                if ($installment !== '' && preg_match('/(\d+)\s*[\/\-]\s*(\d+)/', $installment, $matches)) {
                    $current = (int)$matches[1]; $total = (int)$matches[2];
                }
                $identifier = isset($columns['identificador']) ? (trim((string)($row[$columns['identificador']] ?? '')) ?: null) : null;
                $estabelecimento = isset($columns['estabelecimento']) ? trim((string)($row[$columns['estabelecimento']] ?? '')) : '';
                $items[] = [
                    'linha_origem' => $line,
                    'identificador_origem' => $identifier,
                    'estabelecimento' => $estabelecimento ?: $description,
                    'parcela_atual' => $current,
                    'parcela_total' => $total,
                    'data_movimento' => $date,
                    'descricao' => mb_substr($description ?: 'Compra no cartao', 0, 255),
                    'detalhes' => $installment !== '' ? 'Parcela: ' . $installment : null,
                    'documento' => null,
                    'valor' => abs($value),
                    'tipo' => $value >= 0 ? 'despesa' : 'receita',
                ];
            }
            return $items;
        } finally { fclose($handle); }
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim(ltrim($value, "\xEF\xBB\xBF")));
        $value = strtr($value, ['ç'=>'c','ã'=>'a','á'=>'a','à'=>'a','â'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u']);
        return preg_replace('/[^a-z0-9]+/', '_', $value) ?: '';
    }

    private function date(string $value): ?string
    {
        $value = str_replace('T', ' ', trim($value));
        foreach (['!d/m/Y H:i:s','!d/m/Y H:i','!d/m/Y','!Y-m-d H:i:s','!Y-m-d H:i','!Y-m-d'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value); $errors = DateTimeImmutable::getLastErrors();
            if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) return $date->format('Y-m-d H:i:s');
        }
        return null;
    }

    private function value(string $value): ?float
    {
        $value = trim(str_replace(['R$',' '], '', $value));
        if (str_contains($value, ',')) $value = str_replace(',', '.', str_replace('.', '', $value));
        return is_numeric($value) ? (float)$value : null;
    }
}
