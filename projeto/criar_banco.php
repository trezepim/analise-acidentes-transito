<?php

$db_path = __DIR__ . '/dados.db';

if (file_exists($db_path)) {
    unlink($db_path);
    echo "Banco anterior removido.\n";
}

try {
    $pdo = new PDO('sqlite:' . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Armazena o total de óbitos e a % de participação de motos por ano.
    // "parcial" indica se o dado é estimado/incompleto (ex.: 2025).

    $pdo->exec("
        CREATE TABLE obitos_por_ano (
            ano        TEXT    PRIMARY KEY,
            obitos     INTEGER NOT NULL,
            moto_pct   REAL    NOT NULL,
            parcial    INTEGER NOT NULL DEFAULT 0  -- 1 = dado parcial/projeção
        )
    ");

    // Valores da reta de regressão para cada ano (gráfico de tendência).

    $pdo->exec("
        CREATE TABLE tendencia_linear (
            ano        TEXT    PRIMARY KEY,
            valor      INTEGER NOT NULL
        )
    ");

    // Distribuição percentual de gênero das vítimas fatais.

    $pdo->exec("
        CREATE TABLE perfil_genero (
            genero     TEXT  PRIMARY KEY,
            pct        REAL  NOT NULL
        )
    ");

    // Índice relativo de vítimas por faixa etária (base 100 = 15-24 anos).

    $pdo->exec("
        CREATE TABLE perfil_faixa_etaria (
            faixa      TEXT    PRIMARY KEY,
            indice     INTEGER NOT NULL
        )
    ");

    // Índice de gravidade de acidentes por período do dia (base 100 = noturno).

    $pdo->exec("
        CREATE TABLE gravidade_horario (
            periodo    TEXT    PRIMARY KEY,
            label      TEXT    NOT NULL,
            indice     INTEGER NOT NULL
        )
    ");

    // Parâmetros e métricas do modelo de regressão linear.

    $pdo->exec("
        CREATE TABLE modelo_regressao (
            chave      TEXT  PRIMARY KEY,
            label      TEXT  NOT NULL,
            valor      TEXT  NOT NULL
        )
    ");

    // Indicadores-chave do painel (KPIs do cabeçalho).

    $pdo->exec("
        CREATE TABLE kpis (
            chave      TEXT  PRIMARY KEY,
            valor      TEXT  NOT NULL,
            detalhe    TEXT
        )
    ");

    echo "Tabelas criadas com sucesso.\n";

    // INSERÇÃO DE DADOS

    $stmt = $pdo->prepare("INSERT INTO obitos_por_ano VALUES (:ano, :obitos, :moto_pct, :parcial)");
    $dados_obitos = [
        ['2020', 718,  48.2, 0],
        ['2021', 804,  51.5, 0],
        ['2022', 825,  52.1, 0],
        ['2023', 856,  54.0, 0],
        ['2024', 985,  56.5, 0],
        ['2025*', 809, 57.2, 1],   // dado parcial (out/2025)
    ];
    foreach ($dados_obitos as [$ano, $obitos, $moto_pct, $parcial]) {
        $stmt->execute([':ano' => $ano, ':obitos' => $obitos, ':moto_pct' => $moto_pct, ':parcial' => $parcial]);
    }

    $stmt = $pdo->prepare("INSERT INTO tendencia_linear VALUES (:ano, :valor)");
    $tendencia = [
        ['2020',  730],
        ['2021',  790],
        ['2022',  843],
        ['2023',  897],
        ['2024',  951],
        ['2025*', 1004],
    ];
    foreach ($tendencia as [$ano, $valor]) {
        $stmt->execute([':ano' => $ano, ':valor' => $valor]);
    }

    $stmt = $pdo->prepare("INSERT INTO perfil_genero VALUES (:genero, :pct)");
    $stmt->execute([':genero' => 'Homens',   ':pct' => 83]);
    $stmt->execute([':genero' => 'Mulheres', ':pct' => 17]);

    $stmt = $pdo->prepare("INSERT INTO perfil_faixa_etaria VALUES (:faixa, :indice)");
    $faixas = [
        ['15–24', 100],
        ['25–34',  88],
        ['35–44',  64],
        ['45–54',  42],
        ['55+',    28],
    ];
    foreach ($faixas as [$faixa, $indice]) {
        $stmt->execute([':faixa' => $faixa, ':indice' => $indice]);
    }

    $stmt = $pdo->prepare("INSERT INTO gravidade_horario VALUES (:periodo, :label, :indice)");
    $horarios = [
        ['madrugada', "Madrugada\n(0h–6h)",   72],
        ['manha',     "Manhã\n(6h–12h)",       45],
        ['tarde',     "Tarde\n(12h–18h)",       55],
        ['noturno',   "Noturno\n(18h–00h)",    100],
    ];
    foreach ($horarios as [$periodo, $label, $indice]) {
        $stmt->execute([':periodo' => $periodo, ':label' => $label, ':indice' => $indice]);
    }

    $stmt = $pdo->prepare("INSERT INTO modelo_regressao VALUES (:chave, :label, :valor)");
    $modelo = [
        ['equacao',    'Equação do modelo',          'Ŷ = −106.120 + 53,4·X'],
        ['r2',         'R² (coef. determinação)',     '0,89'],
        ['pearson',    'Correlação de Pearson (r)',   '+0,94'],
        ['tendencia',  'Tendência anual média',       '+53 óbitos/ano'],
        ['projecao',   'Projeção 2026 (estimada)',    '~1.020 óbitos'],
    ];
    foreach ($modelo as [$chave, $label, $valor]) {
        $stmt->execute([':chave' => $chave, ':label' => $label, ':valor' => $valor]);
    }

    $stmt = $pdo->prepare("INSERT INTO kpis VALUES (:chave, :valor, :detalhe)");
    $kpis = [
        ['total_obitos',   '4.997',  '+37,2% vs 2020'],
        ['moto_pct_2025',  '57,2%',  '+9 p.p. desde 2020'],
        ['vitimas_homens', '83,5%',  'Média do período'],
        ['pior_ano',       '2024',   '985 óbitos registrados'],
    ];
    foreach ($kpis as [$chave, $valor, $detalhe]) {
        $stmt->execute([':chave' => $chave, ':valor' => $valor, ':detalhe' => $detalhe]);
    }

    echo "Dados inseridos com sucesso.\n";
    echo "Banco de dados criado em: {$db_path}\n";

} catch (PDOException $e) {
    echo "ERRO: " . $e->getMessage() . "\n";
    exit(1);
}
