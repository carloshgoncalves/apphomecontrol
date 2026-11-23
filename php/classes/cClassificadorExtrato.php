<?php

require_once __DIR__ . '/cDataBase.php';
require_once __DIR__ . '/cCategoria.php';

class cClassificadorExtrato
{
    private const CATEGORY_DEFINITIONS = [
        'receita' => [
            'Salário' => ['#28786b', 'briefcase'],
            'Reembolso' => ['#3b82a0', 'rotate'],
            'Renda extra' => ['#2f855a', 'plus'],
            'Não identificado' => ['#6b7280', 'tag'],
        ],
        'despesa' => [
            'Alimentação' => ['#d97745', 'food'],
            'Animais' => ['#8b6f47', 'heart'],
            'Assinaturas' => ['#64748b', 'repeat'],
            'Beleza' => ['#b779a1', 'heart'],
            'Cartão de Crédito' => ['#64748b', 'card'],
            'Diarista' => ['#8b5e3c', 'home'],
            'Dízimo e Oferta' => ['#8b5e3c', 'heart'],
            'Educação' => ['#6d5cae', 'book'],
            'Empréstimos' => ['#9a5d51', 'bank'],
            'Farmácia' => ['#b4535a', 'heart'],
            'Impostos' => ['#9a5d51', 'bank'],
            'Internet' => ['#64748b', 'repeat'],
            'Lazer' => ['#b7791f', 'party'],
            'Luz' => ['#d97745', 'home'],
            'Mesadas' => ['#3b82a0', 'plus'],
            'Moradia' => ['#8b5e3c', 'home'],
            'Não identificado' => ['#6b7280', 'tag'],
            'Presentes e Doações' => ['#b7791f', 'heart'],
            'Previdência Jr' => ['#28786b', 'chart'],
            'Reforma da Casa' => ['#8b5e3c', 'home'],
            'Roupas' => ['#b779a1', 'tag'],
            'Saúde' => ['#b4535a', 'heart'],
            'Seguros' => ['#3b82a0', 'shield'],
            'Suplementos' => ['#2f855a', 'heart'],
            'Tarifas' => ['#9a5d51', 'bank'],
            'Telefone' => ['#64748b', 'repeat'],
            'Transporte' => ['#3b82a0', 'car'],
            'Transferência CHG PJ - BB' => ['#28786b', 'rotate'],
            'Tunac' => ['#28786b', 'rotate'],
            'Utensílios e Decoração' => ['#8b5e3c', 'home'],
            'Água' => ['#3b82a0', 'home'],
            'Aplicação/Investimentos' => ['#28786b', 'chart'],
        ],
    ];

    public function classifyImports(array $importIds): array
    {
        $importIds = array_values(array_unique(array_filter(array_map('intval', $importIds), static fn(int $id): bool => $id > 0)));
        if ($importIds === []) {
            throw new InvalidArgumentException('Informe ao menos um lote para classificar.');
        }

        $db = cDataBase::getConnection();
        $placeholders = implode(',', array_fill(0, count($importIds), '?'));
        $stmt = $db->prepare(
            'SELECT x.id, x.tipo, x.descricao, x.detalhes, i.id_usuario, i.tipo_documento
             FROM hc_extrato_item x
             INNER JOIN hc_extrato_importacao i ON i.id = x.id_importacao
             WHERE x.id_importacao IN (' . $placeholders . ')
             ORDER BY x.id'
        );
        $stmt->execute($importIds);
        $items = $stmt->fetchAll() ?: [];
        if ($items === []) {
            throw new RuntimeException('Nenhum item foi encontrado nos lotes informados.');
        }

        $categoryIds = [];
        foreach (array_unique(array_map(static fn(array $item): int => (int)$item['id_usuario'], $items)) as $userId) {
            $categoryIds[$userId] = $this->ensureCategories($userId);
        }

        $summary = [];
        $db->beginTransaction();
        try {
            $update = $db->prepare('UPDATE hc_extrato_item SET id_categoria = :id_categoria, atualizado_em = NOW() WHERE id = :id');
            foreach ($items as $item) {
                $category = $item['tipo_documento'] === 'fatura' && $item['tipo'] === 'receita'
                    ? 'Reembolso'
                    : $this->classifyItem($item['tipo'], $item['descricao'] . ' ' . ($item['detalhes'] ?? ''));
                $userId = (int)$item['id_usuario'];
                $categoryId = $categoryIds[$userId][$item['tipo']][$category] ?? null;
                if ($categoryId === null) {
                    throw new RuntimeException('Categoria indisponivel para classificacao: ' . $category . '.');
                }
                $update->execute(['id_categoria' => $categoryId, 'id' => (int)$item['id']]);
                $key = $item['tipo'] . '|' . $category;
                $summary[$key] = ($summary[$key] ?? 0) + 1;
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        ksort($summary);
        return ['total' => count($items), 'categories' => $summary];
    }

    public function classifyItem(string $type, string $description): string
    {
        $text = $this->normalize($description);
        if ($type === 'receita') {
            return $this->classifyIncome($text);
        }
        return $this->classifyExpense($text);
    }

    private function classifyIncome(string $text): string
    {
        if ($this->contains($text, ['SALDO ANTERIOR'])) return 'Saldo Anterior';
        if ($this->contains($text, ['BB RENDE FACIL', 'RESGATE', 'CDB'])) return 'Resgate Aplicação';
        if ($this->contains($text, ['CHG CONSULTORIA'])) return 'Transferência CHG PJ - BB';
        if ($this->contains($text, ['FERNANDA ALVES'])) return 'Transferência Conta PF - Nubank';
        if ($this->contains($text, ['FERIAS'])) return 'Férias';
        if ($this->contains($text, ['PLR'])) return 'PLR';
        if ($this->contains($text, ['BENEFICIO'])) return 'Benefício';
        if ($this->contains($text, ['RECEBIMENTO DE PROVENTOS', 'ADIANTAMENTO', 'SALARIO'])) return 'Salário';
        if ($this->contains($text, ['REMUNERACAO SOBRE ACOES', 'RENDIMENTO', 'JCP ', 'AJCP'])) return 'Rendimentos';
        if ($this->contains($text, ['CREDITO SISTEMA CDA', 'CREDITO CASSI', 'CASHBACK', 'DEVOLU', 'ESTORNO', 'REJEITADO', 'LIVELO'])) return 'Reembolso';
        if ($this->contains($text, ['PREMIACAO'])) return 'Renda extra';
        if ($this->contains($text, ['PIX - RECEBIDO', 'SECR. DA RE'])) return 'Reembolso';
        if ($this->contains($text, ['DEP DINHEIRO', 'DEP DISPONIVEL', 'RECEBIMENTO FORNECEDOR'])) return 'Renda extra';
        return 'Não identificado';
    }

    private function classifyExpense(string $text): string
    {
        if ($this->contains($text, ['BB RENDE FACIL', 'APLICACAO BB', 'APLICACAO POUPANCA', 'APLICACAO CDB'])) return 'Aplicação/Investimentos';
        if ($this->contains($text, ['BRASILPREV'])) return 'Previdência Jr';
        if ($this->contains($text, ['PAGTO CARTAO CREDITO', 'ITAU UNIBANCO HOLDING'])) return 'Cartão de Crédito';
        if ($this->contains($text, ['ASSOC.EDUC', 'ASSOC EDUC', 'MARIA HELENA DE MIRANDA', 'MUSICAL SONORA', 'CENTRO FEDERAL DE EDUCAC', 'CASA PUBLICADORA BRASILEI', 'CASA PUBLICAD', 'CPB MATRIZ', 'SERVICO EDUCACIONAL', 'EQUIPE TIO GABRIEL', 'PAPELARIA'])) return 'Educação';
        if ($this->contains($text, ['MISSAO MINEIRA', 'ASSOC DA UNIAO ESTE', 'DIZIMO', 'IGREJA'])) return 'Dízimo e Oferta';
        if ($this->contains($text, ['CEMIG', 'ENERGIA ELETRICA'])) return 'Luz';
        if ($this->contains($text, ['SANEAMENTO', 'COPASA', 'CONTA AGUA'])) return 'Água';
        if ($this->contains($text, ['GIGA MAIS', 'SUMICITY', 'FIBRA TELECOM', 'PAGAMENTO DE INTERNET'])) return 'Internet';
        if ($this->contains($text, ['VIVO', 'PAGAMENTO DE TELEFONE', 'CONTA TELEFONE', 'TELEFONE PRE-PAGO', 'RECARG CEL', 'CLARO', 'TIM S.A'])) return 'Telefone';
        if ($this->contains($text, ['PRESTA CRED IMOBILI', 'SEGURO RESIDENCIAL', 'CONDOMINIO', 'ALUGUEL'])) return 'Moradia';
        if ($this->contains($text, ['PGTO CDC', 'PAGAMENTO PARCELA FINANCI', 'CREDITO ACESSIBILIDADE', 'CREDITO RENOVACAO', 'CREDITO SALARIO'])) return 'Empréstimos';
        if ($this->contains($text, ['IOF', 'I.O.F', 'PAGAMENTO DE IMPOSTOS', 'SECRET. FAZENDA', 'PREF MUNIC', 'MUNICIPIO DE ARAXA'])) return 'Impostos';
        if ($this->contains($text, ['COBRANCA DE JUROS', 'JUROS SALDO', 'JUROS PAGAMENTO', 'ENCARGOS FINANC', 'TARIFA'])) return 'Tarifas';
        if ($this->contains($text, ['BB SEGUROS', 'MENSALIDADE SEGURO', 'MAPFRE SEGURO'])) return 'Seguros';
        if ($this->contains($text, ['CHG CONSULTORIA'])) return 'Transferência CHG PJ - BB';
        if ($this->contains($text, ['FERNANDA ALVES DE OLIVEIR', 'FERNANDA A O GONCALVES', 'TUNA PAGAMENTOS'])) return 'Tunac';
        if ($this->contains($text, ['LETICIA DE OLIVEIRA', 'CICERA MARIA DA SILVA'])) return 'Diarista';
        if ($this->contains($text, ['MATEUS ALVES GONCALVES'])) return 'Mesadas';
        if ($this->contains($text, ['NATURA', 'COSMETIC', 'IZAMARIS', 'SALAO', 'CABELEIRE', 'BELEZA NA', 'BELLE ALENCAR', 'OZILENE STUDI'])) return 'Beleza';
        if ($this->contains($text, ['DROGA', 'FARMAC', 'MORANE FARMA', 'PAGUE MENOS', 'ARAUJO LOJA', 'ENTREFARMA', 'FARMELHOR', 'CALLFARMA', 'MAXI POPULAR', 'RAIA DROGASIL', 'UNISAUDE'])) return 'Farmácia';
        if ($this->contains($text, ['SUPLEMENT', 'GROWTHSUPPL'])) return 'Suplementos';
        if ($this->contains($text, ['SHEIN', 'FISIA NIKE', 'PRIVALIA', 'HAVAIANAS', 'CALCAD', 'VESTUARIO', 'ROUPAS', 'MODA ', 'MODAEMFORMA', 'MODA INTIMA', 'CONFECCOES', 'CASA DAS LINHAS', 'LOJAS REDE', 'TROPZZ', 'MALHAS', 'CAMISETAS', 'FOR MEN', 'LOJAS STELA', 'CASAS PERNAMBUCANAS', 'TECIDOS'])) return 'Roupas';
        if ($this->contains($text, ['MATERIAIS DE CO', 'MATERIAL DE CONSTRU', 'CONSTRUMAIS', 'M E R MAT CONSTRUCAO', 'MADEIREIRA', 'PARAFUS', 'FERRAG', 'FERRO ACO', 'MANFIL', 'PATROFERRO', 'ISMAFER', 'BG ELETRICA', 'RC DISTRIBUIDORA DE PIS', 'OCONSTRUTOR', 'REPARA', 'VIDROLAR', 'GESSO', 'TINTAS', 'MAFRO FERRAGENS', 'ESTRUTURA METALICA'])) return 'Reforma da Casa';
        if ($this->contains($text, ['BHM PET', 'BAHAPET', 'PET LAVOURA', 'BICHO MANIA', 'AGROVET', 'AGRO CAMPO', 'AGRO JPR', 'CASA DA LAVOURA', 'CASA DO FAZENDEIRO', 'MILA AGRO', 'CONSTRUPET'])) return 'Animais';
        if ($this->contains($text, ['FLORICULTURA', 'FLORA URCIANO', 'ARTESANATO', 'SOUVENIR', 'LUD FESTAS'])) return 'Presentes e Doações';
        if ($this->contains($text, ['COZINE', 'MERCADOLIVRE', 'MERCADO LIVRE', 'MP MERCADOLIVRE', 'AMAZON BR', 'AMAZON MARKET', 'AMAZONMKTPLC', 'SHOPEE', 'ALIEXPRESS', 'CASASBAHIA', 'LOJAS AMERICANAS', 'MERCADAO DOS IMPORTADOS', 'KAMEL MEGA MIX', 'MELIMAIS', 'MEGA UTIL', 'MEGAWANY', 'MAXSHOP', 'HAVAN ', 'MUNDO DAS UTILIDAD', 'JN PRECO UNIC', 'PTY PRECO UNI', 'MAGALUPAY', 'VAPT VUPT EQUIPAMENTOS', 'LINDA CASA', 'LINDACASA', 'DECORACASA', 'DECORTEXTIL'])) return 'Utensílios e Decoração';
        if ($this->contains($text, ['PETRO BULL', 'PETROBOM', 'BULL PETROLEO', 'BULL EXPRESS', 'CAMARGO COMBUSTIVEIS', 'IBIA GAS', 'RLM COMBUSTIVEIS', 'DECIO ', 'BUFFON', 'POSTO', 'EPR TRIANGULO', 'TAXI', 'UBER', 'DREAM MOTORS', 'ARAXA DRIVE', 'CONTRA MAO ACESSORIOS', 'MOTOCENTER', 'AUTOZONE', 'AUTO ELETRICA', 'EURO RP VEICU', 'BATERIAS', 'PNEUS', 'PARABRISAS', 'BORRACHARIA', 'JETSHR', 'COOPERATIVA ROTA', 'COOPERATIVA R ARAXA', 'SEM PARAR', 'SEMPARAR', 'REAL EXPRESSO', 'GONTIJO', 'AZUL LINHAS', 'ORINTER TOUR', 'LOCALIZA', 'VIAGENS E TURISMO', 'ESTACIONAMENTO', 'PARKING', 'NEXTOR PARK', 'LAVAJ'])) return 'Transporte';
        if ($this->contains($text, ['WELLHUB', 'GYMPASS', 'ACADEMIA', 'DENTAL', 'CONSULTORIO', 'LABORATOR', 'DRA ', 'DR ', 'RDSAUDE', 'TELAVITA', 'REPOSTURE', 'SEMPRE FIT', 'ALWAYSFIT', 'OTICA', 'OCULOS'])) return 'Saúde';
        if ($this->contains($text, ['BAHAMAS', 'MIX ARAXA', 'ACOUGUE', 'KIBIG', 'CASA DE CARNES', 'SUPERMERC', 'SUPERMECADO', 'ATACAD', 'ECONOMART', 'MERCADO OFICIAL', 'MERCADO DIAS', 'MERCEARIA', 'VERDURAO', 'FRUTIBOM', 'COMERCIAL PIMENTA', 'MART MINAS', 'BARBOSAO', 'SACOLAO', 'RESTAURANTE', 'CHURRASC', 'PIZZ', 'BURGUER', 'LANCH', 'PASTEL', 'PADARIA', 'PAO ', 'BOLOS', 'BISCOITO', 'ALIMENT', 'FOOD', 'SUSHI', 'ACAI', 'SORVET', 'GELAT', 'CHOCOLAT', 'CACAU', 'PAMONHARIA', 'DOCES', 'CONVENIENCIA', 'ESPET', 'TEMPERO', 'EMPORIO', 'FRANGO', 'PANDURATA', 'SABOR', 'RODOSNACK', 'DISTRIBUIDORA BEB', 'JIN JIN', 'KI KITANDAS', 'COMERCIAL PERDIGUEIR', 'BOM NEGOCIO', 'GUANABARA', 'PODEROSO CHICKEN'])) return 'Alimentação';
        if ($this->contains($text, ['NETFLIX', 'SPOTIFY', 'GOOGLE', 'APPLE.COM', 'APPLECOM', 'APPLE COM', 'AMAZON PRIME', 'AMAZONPRIME', 'AMAZON MUSIC', 'AMAZON AD FREE', 'OPENAI', 'CHATGPT', 'INTELLIJ', 'JETBRAINS', 'CRUNCHYROLL', 'INKARNATE', 'MESHY', 'HITEM3D', 'PLAYSTATION', 'PLAYSTATI', 'SONYPLAY', 'STEAM', 'DISNEY PLUS', 'HBO MAX', 'HELPHBOMAX', 'VIACOMCBS', 'MICROSOFT', 'DNH*DOMAINS', 'HOSTGATOR', 'FRENTETECH'])) return 'Assinaturas';
        if ($this->contains($text, ['SHOPPING', 'CINEMA', 'BAR E REST', 'PARQUE', 'TERMAS', 'CALDAS NOVAS', 'PASSEIOS', 'HOTEL', 'MOTEL', 'ASSOCIACAO ATLETICA', 'ASSOCIACAO CULTURAL'])) return 'Lazer';
        return 'Não identificado';
    }

    private function ensureCategories(int $userId): array
    {
        $db = cDataBase::getConnection();
        $existingStmt = $db->prepare('SELECT id, tipo, nome FROM hc_categoria WHERE id_usuario = :id_usuario');
        $existingStmt->execute(['id_usuario' => $userId]);
        $result = ['receita' => [], 'despesa' => []];
        foreach ($existingStmt->fetchAll() ?: [] as $row) {
            $result[$row['tipo']][$row['nome']] = (int)$row['id'];
        }

        foreach (self::CATEGORY_DEFINITIONS as $type => $definitions) {
            foreach ($definitions as $name => [$color, $icon]) {
                if (isset($result[$type][$name])) continue;
                $category = new cCategoria();
                $category->setIdUsuario($userId);
                $category->setTipo($type);
                $category->setNome($name);
                $category->setCor($color);
                $category->setIcone($icon);
                $category->setAtivo(1);
                $category->save();
                $result[$type][$name] = (int)$category->getId();
            }
        }

        return $result;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtoupper($value, 'UTF-8');
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        return preg_replace('/\s+/', ' ', $ascii !== false ? $ascii : $value) ?: '';
    }

    private function contains(string $text, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($text, $needle)) return true;
        }
        return false;
    }
}
