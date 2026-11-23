<?php

require_once __DIR__ . '/cLayoutExtratoInterface.php';

class cLayoutFaturaBancoBrasilOfxV01 implements cLayoutExtratoInterface
{
    private array $payments = [];
    private array $metadata = [];

    public function getCodigo(): string { return 'fatura_bb_ofx_v01'; }
    public function getNome(): string { return 'Fatura Banco do Brasil OFX v01'; }
    public function getCodigoBanco(): string { return '001'; }
    public function getExtensoes(): array { return ['ofx']; }

    public function importar(string $arquivo): array
    {
        if (strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)) !== 'ofx') {
            throw new RuntimeException('O layout de fatura Banco do Brasil OFX v01 aceita somente arquivos OFX.');
        }

        $conteudo = file_get_contents($arquivo);
        if ($conteudo === false || trim($conteudo) === '') {
            throw new RuntimeException('Nao foi possivel ler a fatura OFX do Banco do Brasil.');
        }
        $conteudo = $this->convertToUtf8($conteudo);

        if (!preg_match('/<CCSTMTRS\b/i', $conteudo)) {
            throw new RuntimeException('O arquivo OFX informado nao possui uma fatura de cartao.');
        }

        $org = $this->normalize((string)$this->field($conteudo, 'ORG'));
        $fid = trim((string)$this->field($conteudo, 'FID'));
        if (($org !== '' && !str_contains($org, 'BANCO DO BRASIL')) || ($fid !== '' && (int)$fid !== 1)) {
            throw new RuntimeException('A fatura OFX informada nao pertence ao Banco do Brasil.');
        }

        $identificadorConta = trim((string)$this->field($conteudo, 'ACCTID'));
        if ($identificadorConta === '') {
            throw new RuntimeException('A fatura OFX nao possui identificador do cartao.');
        }

        if (!preg_match_all('/<STMTTRN\b[^>]*>(.*?)<\/STMTTRN>/is', $conteudo, $matches)) {
            throw new RuntimeException('Nenhum movimento foi encontrado na fatura OFX.');
        }

        $this->payments = [];
        $this->metadata = [
            'identificador_conta' => $identificadorConta,
            'moeda_base' => strtoupper(trim((string)($this->field($conteudo, 'CURDEF') ?: 'BRL'))),
            'data_inicio' => $this->ofxDate((string)$this->field($conteudo, 'DTSTART')),
            'data_fim' => $this->ofxDate((string)$this->field($conteudo, 'DTEND')),
            'data_referencia' => $this->ofxDate((string)$this->field($conteudo, 'DTASOF')),
            'valor_total' => abs((float)str_replace(',', '.', (string)$this->field($conteudo, 'BALAMT'))),
        ];

        $items = [];
        $identificadores = [];
        foreach ($matches[1] as $index => $bloco) {
            $linha = $index + 1;
            $fitid = trim((string)$this->field($bloco, 'FITID'));
            if ($fitid === '' || strlen($fitid) > 255 || preg_match('/[^\x20-\x7E]/', $fitid)) {
                throw new RuntimeException('FITID invalido no movimento ' . $linha . ' da fatura OFX.');
            }
            if (isset($identificadores[$fitid])) {
                throw new RuntimeException('FITID duplicado na mesma fatura OFX: ' . $fitid . '.');
            }
            $identificadores[$fitid] = true;

            $dataMovimento = $this->ofxDate((string)$this->field($bloco, 'DTPOSTED'));
            if ($dataMovimento === null) {
                throw new RuntimeException('Data invalida no movimento ' . $linha . ' da fatura OFX.');
            }

            $valorOfx = $this->parseValue((string)$this->field($bloco, 'TRNAMT'));
            if ($valorOfx === null) {
                throw new RuntimeException('Valor invalido no movimento ' . $linha . ' da fatura OFX.');
            }

            $tipoOfx = trim((string)$this->field($bloco, 'TRNTYPE'));
            $descricao = trim((string)$this->field($bloco, 'MEMO'));
            if ($descricao === '') {
                $descricao = $tipoOfx !== '' ? $tipoOfx : 'Movimento da fatura';
            }

            $moedaOrigem = strtoupper(trim((string)$this->field($bloco, 'CURSYM')));
            $taxaConversao = $this->parseValue((string)$this->field($bloco, 'CURRATE'));
            $valorOriginal = abs($valorOfx);
            $valorConvertido = $valorOriginal;
            if ($moedaOrigem !== '' && $moedaOrigem !== $this->metadata['moeda_base'] && $taxaConversao !== null && $taxaConversao > 0) {
                $valorConvertido = round($valorOriginal * $taxaConversao, 2);
            }

            $parcelaAtual = null;
            $parcelaTotal = null;
            if (preg_match('/\bPARC\s*(\d{1,2})\s*\/\s*(\d{1,2})\b/i', $descricao, $parcela)) {
                $parcelaAtual = (int)$parcela[1];
                $parcelaTotal = (int)$parcela[2];
            }

            $detalhes = array_filter([
                $tipoOfx !== '' ? 'Tipo OFX: ' . $tipoOfx : null,
                $parcelaAtual !== null ? 'Parcela: ' . $parcelaAtual . '/' . $parcelaTotal : null,
                $moedaOrigem !== '' ? 'Moeda original: ' . $moedaOrigem : null,
                $moedaOrigem !== '' ? 'Valor original: ' . number_format($valorOriginal, 2, '.', '') : null,
                $moedaOrigem !== '' && $taxaConversao !== null ? 'Cotacao: ' . number_format($taxaConversao, 6, '.', '') : null,
            ]);

            $movimento = [
                'linha_origem' => $linha,
                'identificador_origem' => $fitid,
                'estabelecimento' => mb_substr($descricao, 0, 180),
                'parcela_atual' => $parcelaAtual,
                'parcela_total' => $parcelaTotal,
                'data_movimento' => $dataMovimento,
                'descricao' => mb_substr($descricao, 0, 255),
                'detalhes' => $detalhes !== [] ? implode(' | ', $detalhes) : null,
                'documento' => null,
                'valor' => $valorConvertido,
                'moeda_origem' => $moedaOrigem !== '' ? $moedaOrigem : null,
                'valor_moeda_origem' => $moedaOrigem !== '' ? $valorOriginal : null,
                'taxa_conversao' => $moedaOrigem !== '' ? $taxaConversao : null,
            ];

            if ($valorOfx > 0 && $this->isInvoicePayment($descricao)) {
                $this->payments[] = $movimento;
                continue;
            }

            $movimento['tipo'] = $valorOfx < 0 ? 'despesa' : 'receita';
            $items[] = $movimento;
        }

        $this->metadata['total_itens'] = count($items);
        $this->metadata['total_pagamentos'] = count($this->payments);

        return $items;
    }

    public function getPayments(): array
    {
        return $this->payments;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    private function isInvoicePayment(string $descricao): bool
    {
        return preg_match('/\bPGTO\b/', $this->normalize($descricao)) === 1;
    }

    private function convertToUtf8(string $conteudo): string
    {
        $conteudo = str_replace("\0", '', $conteudo);
        if (mb_check_encoding($conteudo, 'UTF-8')) {
            return $conteudo;
        }

        return mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
    }

    private function field(string $conteudo, string $tag): ?string
    {
        $tagPattern = preg_quote($tag, '/');
        if (preg_match('/<' . $tagPattern . '\b[^>]*>\s*<!\[CDATA\[(.*?)\]\]>/is', $conteudo, $matches)) {
            return trim($matches[1]);
        }
        if (!preg_match('/<' . $tagPattern . '\b[^>]*>\s*([^<]*)/is', $conteudo, $matches)) {
            return null;
        }

        return trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_XML1, 'UTF-8'));
    }

    private function ofxDate(string $value): ?string
    {
        $value = trim($value);
        if (!preg_match('/^(\d{4})(\d{2})(\d{2})(?:(\d{2})(\d{2})(\d{2}))?/', $value, $matches)) {
            return null;
        }

        $data = sprintf(
            '%s-%s-%s %s:%s:%s',
            $matches[1],
            $matches[2],
            $matches[3],
            $matches[4] ?? '00',
            $matches[5] ?? '00',
            $matches[6] ?? '00'
        );
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $data);
        $erros = DateTimeImmutable::getLastErrors();

        return $date !== false && ($erros === false || ($erros['warning_count'] === 0 && $erros['error_count'] === 0))
            ? $date->format('Y-m-d H:i:s')
            : null;
    }

    private function parseValue(string $value): ?float
    {
        $value = trim(str_replace([' ', ','], ['', '.'], $value));
        return $value !== '' && is_numeric($value) ? (float)$value : null;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtoupper($value, 'UTF-8');
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        return preg_replace('/\s+/', ' ', $ascii !== false ? $ascii : $value) ?: '';
    }
}
