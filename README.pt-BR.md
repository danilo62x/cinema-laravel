# Cinema / Laravel

[Read in English](./README.md)

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE) ![Free](https://img.shields.io/badge/price-free-brightgreen)

Rede de cinemas com venda de ingresso online em Laravel 11 + Tailwind: site público onde o espectador escolhe filme, sessão e poltrona no mapa da sala — com tipo de assento (normal, PCD, acompanhante, obeso), corredor e limite por compra —, marca inteira ou meia por ingresso com o total recalculando na hora, e a meia respeitando o teto legal de 40% dos assentos da sessão, com a tela mostrando quantas ainda restam. Área do gerente com grade de sessões que recusa sobreposição na mesma sala dizendo com qual sessão bateu — o fim é início + duração do filme + intervalo de limpeza —, CRUD de filmes e salas, e ocupação derivada dos ingressos vendidos sobre a capacidade real. i18n pt-BR/en/es, PWA, dark mode.

## Destaques

- Mapa de poltronas com tipos e corredor
- Meia-entrada com teto de 40% por sessão
- Grade que recusa conflito de sala
- Ocupação derivada dos ingressos vendidos
- i18n pt-BR/en/es, PWA, dark mode

## Telas em destaque

- Mapa de poltronas: Seleção, tipos e corredor
- Sessão: Inteira, meia e total
- Grade: Conflito de sala
- Bilheteria: Ocupação e ranking

## Stack

- Laravel 11
- PHP 8.2+
- Blade
- Alpine.js
- Tailwind CSS v4
- ApexCharts
- Vite

## Requisitos

- PHP 8.2 ou mais novo, com Composer
- Node.js 20 ou mais novo, com npm

## Como rodar

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan serve
```

Não precisa de banco de dados: os dados de exemplo ficam em classes PHP e o login é simulado por middleware.

Durante o desenvolvimento, use `npm run dev` no lugar de `npm run build` para ter hot reload dos assets.

Conta de demonstração:

- `gerente@sessao.com` / `demo123`

## Estrutura do projeto

```
app/
├── Http/  Controllers, Middleware
├── Models/
├── Providers/
├── Support/
resources/  css/, js/, views/
routes/  console.php, web.php
```

## Outras tecnologias

Este template também existe em outras 4 tecnologias, com as mesmas telas e a mesma identidade visual. Todas são gratuitas:

- React 19: https://github.com/danilo62x/cinema-react
- Vue 3: https://github.com/danilo62x/cinema-vue3
- Angular 19: https://github.com/danilo62x/cinema-angular
- HTML estático: https://github.com/danilo62x/cinema-html

Mais templates gratuitos (painéis admin, sistemas por segmento e apps Flutter): https://github.com/danilo62x?tab=repositories

## Licença

[MIT](./LICENSE), copyright 2026 Danilo Quinelato.
