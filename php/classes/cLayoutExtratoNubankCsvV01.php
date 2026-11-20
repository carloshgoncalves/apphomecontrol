<?php

require_once __DIR__ . '/cLayoutExtratoInterface.php';

class cLayoutExtratoNubankCsvV01 implements cLayoutExtratoInterface
{
    public function getCodigo(): string { return 'nubank_csv_v01'; }
    public function getNome(): string { return 'Nubank CSV v01'; }
    public function getCodigoBanco(): string { return '260'; }
    public function getExtensoes(): array { return ['csv']; }

    public function importar(string $arquivo): array
    {
        if (strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)) !== 'csv') {
            throw new RuntimeException('O layout Nubank CSV v01 aceita somente arquivos CSV.');
        }

        $handle = fopen($arquivo, 'r');
        if ($handle === false) {
            throw new RuntimeException('Nao foi possivel ler o CSV do Nubank.');
        }

        try {
            $delimiter = $this->detectarDelimitador($handle);
            $header = fgetcsv($handle, 0, $delimiter);
            if ($header === false) {
                throw new RuntimeException('O CSV do Nubank esta vazio.');
            }

            $columns = [];
            foreach ($header as $index => $name) {
                $columns[$this->normalizarCabecalho($this->converterParaUtf8((string)$name))] = $index;
            }

            foreach (['data_hora', 'data_e_hora'] as $aliasData) {
                if (!array_key_exists('data', $columns) && array_key_exists($aliasData, $columns)) {
                    $columns['data'] = $columns[$aliasData];
                }
            }

            foreach (['data', 'valor', 'identificador', 'descricao'] as $required) {
                if (!array_key_exists($required, $columns)) {
                    throw new RuntimeException('O arquivo nao corresponde ao layout CSV do Nubank. Coluna ausente: ' . $required . '.');
                }
            }

            $items = [];
            $identificadores = [];
            $linha = 1;
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $linha++;
                if ($row === [] || count(array_filter($row, static fn($value): bool => trim((string)$value) !== '')) === 0) {
                    continue;
                }

                $data = trim($this->converterParaUtf8((string)($row[$columns['data']] ?? '')));
                $horaIndex = $columns['hora'] ?? $columns['horario'] ?? null;
                $hora = $horaIndex !== null ? trim($this->converterParaUtf8((string)($row[$horaIndex] ?? ''))) : '';
                $dataMovimento = $this->dataMovimento($data, $hora);
                if ($dataMovimento === null) {
                    throw new RuntimeException('Data invalida na linha ' . $linha . ' do CSV do Nubank.');
                }

                $valor = $this->valor($this->converterParaUtf8((string)($row[$columns['valor']] ?? '')));
                if ($valor === null) {
                    throw new RuntimeException('Valor invalido na linha ' . $linha . ' do CSV do Nubank.');
                }

                $identificador = trim($this->converterParaUtf8((string)($row[$columns['identificador']] ?? '')));
                if ($identificador === '' || strlen($identificador) > 255 || preg_match('/[^\x20-\x7E]/', $identificador)) {
                    throw new RuntimeException('Identificador invalido na linha ' . $linha . ' do CSV do Nubank.');
                }
                if (isset($identificadores[$identificador])) {
                    throw new RuntimeException('Identificador duplicado no CSV do Nubank: ' . $identificador . '.');
                }
                $identificadores[$identificador] = true;

                $descricao = trim($this->converterParaUtf8((string)($row[$columns['descricao']] ?? '')));
                $items[] = [
                    'linha_origem' => $linha,
                    'identificador_origem' => $identificador,
                    'data_movimento' => $dataMovimento,
                    'descricao' => mb_substr($descricao !== '' ? $descricao : 'Movimento Nubank', 0, 255),
                    'detalhes' => null,
                    'documento' => null,
                    'valor' => abs($valor),
                    'tipo' => $valor >= 0 ? 'receita' : 'despesa',
                ];
            }

            return $items;
        } finally {
            fclose($handle);
        }
    }

    private function detectarDelimitador($handle): string
    {
        $line = fgets($handle);
        rewind($handle);
        if ($line === false) {
            return ',';
        }

        return count(str_getcsv($line, ';')) > count(str_getcsv($line, ',')) ? ';' : ',';
    }

    private function converterParaUtf8(string $value): string
    {
        if (str_starts_with($value, "\xEF\xBB\xBF")) {
            $value = substr($value, 3);
        }
        return mb_check_encoding($value, 'UTF-8') ? $value : mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
    }

    private function normalizarCabecalho(string $value): string
    {
        $value = trim(mb_strtolower($value));
        $value = strtr($value, [
            'ç' => 'c', 'ã' => 'a', 'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ì' => 'i',
            'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ö' => 'o', 'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        ]);
        return preg_replace('/[^a-z0-9]+/', '_', $value) ?: '';
    }

    private function dataMovimento(string $data, string $hora = ''): ?string
    {
        $data = str_replace('T', ' ', trim($data));
        $valor = trim($data . ($hora !== '' && !preg_match('/\d{1,2}:\d{2}/', $data) ? ' ' . $hora : ''));
        foreach (['!d/m/Y H:i:s', '!d/m/Y H:i', '!d/m/Y', '!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d'] as $formato) {
            $date = DateTimeImmutable::createFromFormat($formato, $valor);
            $erros = DateTimeImmutable::getLastErrors();
            if ($date !== false && ($erros === false || ($erros['warning_count'] === 0 && $erros['error_count'] === 0))) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        return null;
    }

    private function valor(string $value): ?float
    {
        $value = trim(str_replace(['R$', "\xc2\xa0", ' '], '', $value));
        if ($value === '') {
            return null;
        }

        $ultimaVirgula = strrpos($value, ',');
        $ultimoPonto = strrpos($value, '.');
        if ($ultimaVirgula !== false && ($ultimoPonto === false || $ultimaVirgula > $ultimoPonto)) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif ($ultimoPonto !== false && $ultimaVirgula !== false) {
            $value = str_replace(',', '', $value);
        }

        return is_numeric($value) ? (float)$value : null;
    }
}
