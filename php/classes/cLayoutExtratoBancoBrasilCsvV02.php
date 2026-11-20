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

        foreach (['data_hora', 'data_e_hora', 'data_do_lancamento'] as $aliasData) {
            if (!array_key_exists('data', $columns) && array_key_exists($aliasData, $columns)) {
                $columns['data'] = $columns[$aliasData];
            }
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
            $dependencia = trim($this->converterParaUtf8((string)($row[$columns['dependencia_origem']] ?? '')));
            $balancete = trim($this->converterParaUtf8((string)($row[$columns['data_do_balancete']] ?? '')));
            $detalhes = implode(' | ', array_filter([
                $dependencia !== '' ? 'Dependencia: ' . $dependencia : null,
                $balancete !== '' ? 'Balancete: ' . $balancete : null,
            ]));
            $horaIndex = $columns['hora'] ?? $columns['horario'] ?? null;
            $hora = $horaIndex !== null ? trim($this->converterParaUtf8((string)($row[$horaIndex] ?? ''))) : '';
            $dataMovimento = $this->dataMovimento($data, $hora, $historico . ' ' . $detalhes);

            if ($dataMovimento === null || $this->isLinhaSaldo($historico)) {
                continue;
            }

            $valor = $this->valor($this->converterParaUtf8((string)($row[$columns['valor']] ?? '')));
            if ($valor === null) {
                continue;
            }

            $documento = trim($this->converterParaUtf8((string)($row[$columns['numero_do_documento']] ?? '')));
            $items[] = [
                'linha_origem' => $linha,
                'data_movimento' => $dataMovimento,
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

    private function dataMovimento(string $data, string $hora = '', string $textoHorario = ''): ?string
    {
        $dataConvertida = null;
        $temHorarioExplicito = $hora !== '' || preg_match('/\d{1,2}:\d{2}/', $data) === 1;

        if (is_numeric($data)) {
            $serial = (float)$data;
            $temHorarioExplicito = $temHorarioExplicito || abs($serial - floor($serial)) > 0.0000001;
            if ($hora !== '' && is_numeric($hora) && floor($serial) === $serial) {
                $serial += (float)$hora;
            }

            if ($serial > 0) {
                $base = new DateTimeImmutable('1899-12-30 00:00:00', new DateTimeZone('UTC'));
                $dataConvertida = $base->modify('+' . (int)round($serial * 86400) . ' seconds')->format('Y-m-d H:i:s');
            }
        }

        if ($hora !== '' && is_numeric($hora)) {
            $segundos = (int)round((float)$hora * 86400) % 86400;
            $hora = sprintf('%02d:%02d:%02d', intdiv($segundos, 3600), intdiv($segundos % 3600, 60), $segundos % 60);
        }

        if ($dataConvertida === null) {
            $valor = trim($data . ($hora !== '' && !preg_match('/\d{1,2}:\d{2}/', $data) ? ' ' . $hora : ''));
            foreach (['!d/m/Y H:i:s', '!d/m/Y H:i', '!d/m/Y', '!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d'] as $formato) {
                $date = DateTimeImmutable::createFromFormat($formato, $valor);
                $erros = DateTimeImmutable::getLastErrors();
                if ($date !== false && ($erros === false || ($erros['warning_count'] === 0 && $erros['error_count'] === 0))) {
                    $dataConvertida = $date->format('Y-m-d H:i:s');
                    break;
                }
            }
        }

        if ($dataConvertida === null || $temHorarioExplicito || !preg_match('/(?<!\d)(\d{1,2})\/(\d{1,2})\s+(\d{1,2}):(\d{2})(?::(\d{2}))?/', $textoHorario, $matches)) {
            return $dataConvertida;
        }

        $valorDetalhes = sprintf(
            '%02d/%02d/%s %02d:%02d:%02d',
            (int)$matches[1],
            (int)$matches[2],
            substr($dataConvertida, 0, 4),
            (int)$matches[3],
            (int)$matches[4],
            (int)($matches[5] ?? 0)
        );
        $date = DateTimeImmutable::createFromFormat('!d/m/Y H:i:s', $valorDetalhes);
        $erros = DateTimeImmutable::getLastErrors();

        return $date !== false && ($erros === false || ($erros['warning_count'] === 0 && $erros['error_count'] === 0))
            ? $date->format('Y-m-d H:i:s')
            : $dataConvertida;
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
