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

        foreach (['data', 'lancamento', 'valor'] as $required) {
            if (!array_key_exists($required, $columns)) {
                throw new RuntimeException('O arquivo nao corresponde ao Banco do Brasil Layout v01.');
            }
        }

        $items = [];
        foreach ($linhas as [$linha, $row]) {
            $data = trim((string)($row[$columns['data']] ?? ''));
            $lancamento = trim((string)($row[$columns['lancamento']] ?? ''));

            if (!$this->isDataValida($data) || $this->isLinhaSaldo($lancamento)) {
                continue;
            }

            $valor = $this->valor((string)($row[$columns['valor']] ?? ''));
            if ($valor === null) {
                continue;
            }

            $detalhes = trim((string)($row[$columns['detalhes']] ?? ''));
            $documento = trim((string)($row[$columns['n_documento']] ?? ''));
            $descricao = trim($lancamento . ($detalhes !== '' ? ' - ' . $detalhes : ''));
            $items[] = [
                'linha_origem' => $linha,
                'data_movimento' => DateTime::createFromFormat('d/m/Y', $data)->format('Y-m-d'),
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

    private function isDataValida(string $data): bool
    {
        $date = DateTime::createFromFormat('d/m/Y', $data);
        return $date !== false && $date->format('d/m/Y') === $data;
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
