#!/usr/bin/env bash
set -e

echo "==> Copiando .env para o backend..."
cp backend/.env.example backend/.env

echo "==> Instalando dependências do backend..."
composer install --working-dir=backend

echo "==> Gerando APP_KEY..."
docker compose run --rm backend php artisan key:generate --ansi

echo "==> Subindo containers..."
docker compose up -d

echo "==> Executando migrações e seeders..."
docker compose run --rm backend php artisan migrate:fresh --seed --force

echo "==> Gerando documentação da API..."
docker compose run --rm backend php artisan l5-swagger:generate

echo ""
echo "✅ Pronto!"
echo "   Frontend: http://localhost:5173"
echo "   Backend URL Base:  http://localhost:8000/api/v1/"
echo "   API Docs: http://localhost:8000/api/documentation"
