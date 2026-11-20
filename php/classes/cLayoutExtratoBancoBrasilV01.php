<?php

require_once __DIR__ . '/cLayoutExtratoInterface.php';

class cLayoutExtratoBancoBrasilV01 implements cLayoutExtratoInterface
{
    public function getCodigo(): string { return 'bb_v01'; }
    public function getNome(): string { return 'BB Excell v01'; }
    public function getCodigoBanco(): string { return '001'; }
    public function getExtensoes(): array { return ['xlsx']; }

    public function importar(string $arquivo): array
    {
        $extension = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));
        if ($extension !== 'xlsx') {
            throw new RuntimeException('O layout BB Excell v01 aceita somente arquivos XLSX.');
        }

        $linhas = $this->lerXlsx($arquivo);

        if ($linhas === []) {
            throw new RuntimeException('O arquivo esta vazio.');
        }

        [$linhaCabecalho, $header] = array_shift($linhas);
        $columns = [];
        foreach ($header as $index => $name) {
            $columns[$this->normalizarCabecalho((string)$name)] = $index;
        }

        foreach (['data_hora', 'data_e_hora', 'data_do_lancamento'] as $aliasData) {
            if (!array_key_exists('data', $columns) && array_key_exists($aliasData, $columns)) {
                $columns['data'] = $columns[$aliasData];
            }
        }

        foreach (['data', 'lancamento', 'valor'] as $required) {
            if (!array_key_exists($required, $columns)) {
                throw new RuntimeException('O arquivo nao corresponde ao Banco do Brasil Layout v01.');
            }
        }

        $items = [];
        foreach ($linhas as [$linha, $row]) {
            $data = trim((string)($row[$columns['data']] ?? ''));
            $lancamento = trim((string)($row[$columns['lancamento']] ?? ''));
            $detalhes = trim((string)($row[$columns['detalhes']] ?? ''));
            $horaIndex = $columns['hora'] ?? $columns['horario'] ?? null;
            $hora = $horaIndex !== null ? trim((string)($row[$horaIndex] ?? '')) : '';
            $dataMovimento = $this->dataMovimento($data, $hora, $detalhes);

            if ($dataMovimento === null || $this->isLinhaSaldo($lancamento)) {
                continue;
            }

            $valor = $this->valor((string)($row[$columns['valor']] ?? ''));
            if ($valor === null) {
                continue;
            }

            $documento = trim((string)($row[$columns['n_documento']] ?? ''));
            $descricao = trim($lancamento . ($detalhes !== '' ? ' - ' . $detalhes : ''));
            $items[] = [
                'linha_origem' => $linha,
                'data_movimento' => $dataMovimento,
                'descricao' => mb_substr($descricao, 0, 255),
                'detalhes' => $detalhes ?: null,
                'documento' => $documento ?: null,
                'valor' => abs($valor),
                'tipo' => $valor >= 0 ? 'receita' : 'despesa',
            ];
        }

        return $items;
    }

    private function lerXlsx(string $arquivo): array
    {
        $zip = new ZipArchive();
        if ($zip->open($arquivo) !== true) {
            throw new RuntimeException('Nao foi possivel abrir o arquivo XLSX.');
        }

        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheet === false) {
            $zip->close();
            throw new RuntimeException('A primeira planilha do XLSX nao foi encontrada.');
        }

        $sharedStrings = $this->lerSharedStrings((string)$zip->getFromName('xl/sharedStrings.xml'));
        $zip->close();

        $document = new DOMDocument();
        if (!$document->loadXML($sheet, LIBXML_NONET)) {
            throw new RuntimeException('O conteudo da planilha XLSX e invalido.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $linhas = [];
        foreach ($xpath->query('/x:worksheet/x:sheetData/x:row') as $rowNode) {
            $linha = (int)$rowNode->getAttribute('r');
            $row = [];
            foreach ($xpath->query('./x:c', $rowNode) as $cellNode) {
                $reference = (string)$cellNode->getAttribute('r');
                $column = $this->indiceColuna($reference);
                $type = (string)$cellNode->getAttribute('t');
                $value = trim((string)$xpath->evaluate('string(./x:v)', $cellNode));

                if ($type === 's') {
                    $value = $sharedStrings[(int)$value] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string)$xpath->evaluate('string(./x:is/x:t)', $cellNode);
                }

                $row[$column] = $value;
            }

            if ($row !== []) {
                ksort($row);
                $values = array_fill(0, max(array_keys($row)) + 1, '');
                foreach ($row as $column => $value) {
                    $values[$column] = $value;
                }
                $linhas[] = [$linha, $values];
            }
        }

        return $linhas;
    }

    private function lerSharedStrings(string $xml): array
    {
        if ($xml === '') {
            return [];
        }

        $document = new DOMDocument();
        if (!$document->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('As strings do XLSX sao invalidas.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $strings = [];
        foreach ($xpath->query('/x:sst/x:si') as $item) {
            $strings[] = (string)$xpath->evaluate('string(.)', $item);
        }

        return $strings;
    }

    private function indiceColuna(string $reference): int
    {
        preg_match('/^[A-Z]+/', $reference, $matches);
        $letters = $matches[0] ?? '';
        $index = 0;
        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return $index - 1;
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

    private function isLinhaSaldo(string $lancamento): bool
    {
        $normalizado = preg_replace('/\s+/', '', mb_strtolower($lancamento));
        return in_array($normalizado, ['saldo', 'saldoanterior', 'saldododia'], true);
    }

    private function valor(string $value): ?float
    {
        $value = trim(str_replace(['R$', ' '], '', $value));
        if ($value === '') {
            return null;
        }

        return (float)str_replace(',', '.', str_replace('.', '', $value));
    }
}
