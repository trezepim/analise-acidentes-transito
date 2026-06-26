# Dashboard de Acidentes de Trânsito — Espírito Santo

Dashboard interativo de análise estatística de acidentes de trânsito no Espírito Santo entre 2020 e 2025, desenvolvido como Projeto Integrador dos cursos de Ciência da Computação e Sistemas de Informação.

## Sobre o projeto

Os dados são armazenados em um banco SQLite e servidos por uma API em PHP. O front-end consome essa API via `fetch()` e renderiza os gráficos com Chart.js.

**O dashboard apresenta:**
- Total de óbitos por ano com linha de tendência
- Participação de motociclistas nos óbitos
- Perfil das vítimas: gênero e faixa etária
- Gravidade de acidentes por período do dia
- Modelo de regressão linear com projeção para 2026
- Simulador interativo de risco por perfil de acidente

## Tecnologias

- PHP 8.4 + SQLite (back-end e banco de dados)
- HTML, CSS e JavaScript puro (front-end)
- [Chart.js](https://www.chartjs.org/) (gráficos)

## Estrutura

```
projeto/
├── index.html       # Dashboard
├── api.php          # API que retorna os dados em JSON
├── criar_banco.php  # Cria e popula o banco de dados
└── dados.db         # Banco SQLite (gerado pelo script)
```

## Como executar

**Pré-requisito:** PHP 8+ com as extensões `pdo` e `pdo_sqlite` habilitadas.

```bash
# 1. Crie o banco de dados
php criar_banco.php

# 2. Suba o servidor
php -S localhost:8000

# 3. Acesse no navegador
http://localhost:8000
```

## Fonte dos dados

SESP-ES / DETRAN-ES — dados históricos de óbitos em acidentes de trânsito no estado do Espírito Santo.
