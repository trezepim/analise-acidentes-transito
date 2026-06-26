<?php

// Habilita CORS para facilitar testes locais (ex.: Live Server do VS Code)
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$db_path = __DIR__ . '/dados.db';

// Verifica se o banco existe
if (!file_exists($db_path)) {
    http_response_code(500);
    echo json_encode(['erro' => 'Banco de dados não encontrado. Execute criar_banco.php primeiro.']);
    exit;
}

try {
    $pdo = new PDO('sqlite:' . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $secao = $_GET['secao'] ?? 'todos';

    function consultarEvolucao(PDO $pdo): array {
        // Óbitos + motos por ano (ordenado cronologicamente)
        $rows = $pdo->query("SELECT ano, obitos, moto_pct FROM obitos_por_ano ORDER BY rowid")
                    ->fetchAll(PDO::FETCH_ASSOC);

        $anos     = [];
        $obitos   = [];
        $moto_pct = [];
        $outro_pct = [];

        foreach ($rows as $r) {
            $anos[]      = $r['ano'];
            $obitos[]    = (int)$r['obitos'];
            $pct         = (float)$r['moto_pct'];
            $moto_pct[]  = $pct;
            $outro_pct[] = round(100 - $pct, 1);
        }

        // Tendência linear (regressão)
        $tendRows = $pdo->query("SELECT valor FROM tendencia_linear ORDER BY rowid")
                        ->fetchAll(PDO::FETCH_COLUMN);
        $tendencia = array_map('intval', $tendRows);

        return compact('anos', 'obitos', 'moto_pct', 'outro_pct', 'tendencia');
    }

    function consultarPerfil(PDO $pdo): array {
        // Gênero
        $generoRows = $pdo->query("SELECT genero, pct FROM perfil_genero ORDER BY pct DESC")
                          ->fetchAll(PDO::FETCH_ASSOC);
        $genero_labels = array_column($generoRows, 'genero');
        $genero_pct    = array_map('floatval', array_column($generoRows, 'pct'));

        // Faixa etária
        $faixaRows = $pdo->query("SELECT faixa, indice FROM perfil_faixa_etaria ORDER BY rowid")
                         ->fetchAll(PDO::FETCH_ASSOC);
        $faixa_labels  = array_column($faixaRows, 'faixa');
        $faixa_indices = array_map('intval', array_column($faixaRows, 'indice'));

        // Horário
        $horarioRows = $pdo->query("SELECT label, indice FROM gravidade_horario ORDER BY rowid")
                           ->fetchAll(PDO::FETCH_ASSOC);
        $horario_labels  = array_column($horarioRows, 'label');
        $horario_indices = array_map('intval', array_column($horarioRows, 'indice'));

        return compact('genero_labels', 'genero_pct', 'faixa_labels', 'faixa_indices', 'horario_labels', 'horario_indices');
    }

    function consultarModelo(PDO $pdo): array {
        $rows = $pdo->query("SELECT chave, label, valor FROM modelo_regressao ORDER BY rowid")
                    ->fetchAll(PDO::FETCH_ASSOC);
        // Indexa por chave para facilitar o uso no JS
        $modelo = [];
        foreach ($rows as $r) {
            $modelo[$r['chave']] = ['label' => $r['label'], 'valor' => $r['valor']];
        }
        return $modelo;
    }

    function consultarKpis(PDO $pdo): array {
        $rows = $pdo->query("SELECT chave, valor, detalhe FROM kpis ORDER BY rowid")
                    ->fetchAll(PDO::FETCH_ASSOC);
        $kpis = [];
        foreach ($rows as $r) {
            $kpis[$r['chave']] = ['valor' => $r['valor'], 'detalhe' => $r['detalhe']];
        }
        return $kpis;
    }

    switch ($secao) {
        case 'evolucao':
            echo json_encode(consultarEvolucao($pdo), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'perfil':
            echo json_encode(consultarPerfil($pdo), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'modelo':
            echo json_encode(consultarModelo($pdo), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'kpis':
            echo json_encode(consultarKpis($pdo), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'todos':
        default:
            // Retorna tudo em um único payload — reduz número de requisições HTTP
            $payload = [
                'evolucao' => consultarEvolucao($pdo),
                'perfil'   => consultarPerfil($pdo),
                'modelo'   => consultarModelo($pdo),
                'kpis'     => consultarKpis($pdo),
            ];
            echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro no banco de dados: ' . $e->getMessage()]);
}
