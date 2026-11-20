<?php

require_once __DIR__ . '/cLayoutExtratoInterface.php';

class cLayoutExtratoBancoBrasilOfxV01 implements cLayoutExtratoInterface
{
    public function getCodigo(): string { return 'bb_ofx_v01'; }
    public function getNome(): string { return 'Banco do Brasil OFX v01'; }
    public function getCodigoBanco(): string { return '001'; }
    public function getExtensoes(): array { return ['ofx']; }

    public function importar(string $arquivo): array
    {
        if (strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)) !== 'ofx') {
            throw new RuntimeException('O layout Banco do Brasil OFX v01 aceita somente arquivos OFX.');
        }

        $conteudo = file_get_contents($arquivo);
        if ($conteudo === false || trim($conteudo) === '') {
            throw new RuntimeException('Nao foi possivel ler o arquivo OFX do Banco do Brasil.');
        }
        $conteudo = $this->converterParaUtf8($conteudo);

        $bankId = $this->campo($conteudo, 'BANKID');
        if ($bankId !== null && (int)$bankId !== 1) {
            throw new RuntimeException('O arquivo OFX informado nao pertence ao Banco do Brasil.');
        }

        if (!preg_match_all('/<STMTTRN\b[^>]*>(.*?)<\/STMTTRN>/is', $conteudo, $matches)) {
            throw new RuntimeException('Nenhum movimento foi encontrado no OFX do Banco do Brasil.');
        }

        $items = [];
        $identificadores = [];
        foreach ($matches[1] as $index => $bloco) {
            $linha = $index + 1;
            $fitid = trim((string)$this->campo($bloco, 'FITID'));
            if ($fitid === '' || strlen($fitid) > 255 || preg_match('/[^\x20-\x7E]/', $fitid)) {
                throw new RuntimeException('FITID invalido no movimento ' . $linha . ' do OFX.');
            }
            if (isset($identificadores[$fitid])) {
                throw new RuntimeException('FITID duplicado no OFX: ' . $fitid . '.');
            }
            $identificadores[$fitid] = true;

            $dataMovimento = $this->dataMovimento((string)$this->campo($bloco, 'DTPOSTED'));
            if ($dataMovimento === null) {
                throw new RuntimeException('Data invalida no movimento ' . $linha . ' do OFX.');
            }

            $valor = $this->valor((string)$this->campo($bloco, 'TRNAMT'));
            if ($valor === null) {
                throw new RuntimeException('Valor invalido no movimento ' . $linha . ' do OFX.');
            }

            $tipoOfx = trim((string)$this->campo($bloco, 'TRNTYPE'));
            $nome = trim((string)$this->campo($bloco, 'NAME'));
            $memo = trim((string)$this->campo($bloco, 'MEMO'));
            $descricao = $nome;
            if ($memo !== '' && mb_strtolower($memo) !== mb_strtolower($nome)) {
                $descricao .= ($descricao !== '' ? ' - ' : '') . $memo;
            }
            if ($descricao === '') {
                $descricao = $tipoOfx !== '' ? $tipoOfx : 'Movimento OFX';
            }

            $detalhes = implode(' | ', array_filter([
                $tipoOfx !== '' ? 'Tipo OFX: ' . $tipoOfx : null,
                $nome !== '' ? 'Nome: ' . $nome : null,
                $memo !== '' ? 'Memo: ' . $memo : null,
            ]));
            $documento = trim((string)($this->campo($bloco, 'CHECKNUM') ?? $this->campo($bloco, 'REFNUM') ?? ''));

            $items[] = [
                'linha_origem' => $linha,
                'identificador_origem' => $fitid,
                'data_movimento' => $dataMovimento,
                'descricao' => mb_substr($descricao, 0, 255),
                'detalhes' => $detalhes !== '' ? $detalhes : null,
                'documento' => $documento !== '' ? mb_substr($documento, 0, 120) : null,
                'valor' => abs($valor),
                'tipo' => $valor >= 0 ? 'receita' : 'despesa',
            ];
        }

        return $items;
    }

    private function converterParaUtf8(string $conteudo): string
    {
        $conteudo = str_replace("\0", '', $conteudo);
        if (mb_check_encoding($conteudo, 'UTF-8')) {
            return $conteudo;
        }

        return mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
    }

    private function campo(string $conteudo, string $tag): ?string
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

    private function dataMovimento(string $value): ?string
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

    private function valor(string $value): ?float
    {
        $value = trim(str_replace([' ', ','], ['', '.'], $value));
        return $value !== '' && is_numeric($value) ? (float)$value : null;
    }
}
