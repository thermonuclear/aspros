# Aspros — Order Management API

REST API для управления заказами интернет-магазина запчастей.

## Стек

- **Backend:** Laravel 12, PHP 8.4
- **Database:** MySQL 8
- **Cache/Queue:** Redis 7
- **Web Server:** Nginx 1.27 → PHP-FPM
- **Containerization:** Docker Compose

## Быстрый старт

### Развёртывание одной командой

```bash
# Windows
start.bat

# Linux/macOS
chmod +x start.sh && ./start.sh

# Или через Make
make up
```

После запуска:
- API: `http://localhost:8080`
- phpMyAdmin: `http://localhost:8081`

### Ручная установка

```bash
# 1. Поднять контейнеры
docker compose up -d --build

# 2. Установить зависимости
docker compose exec php composer install

# 3. Сгенерировать ключ
docker compose exec php php artisan key:generate

# 4. Применить миграции
docker compose exec php php artisan migrate --force

# 5. Заполнить тестовыми данными
docker compose exec php php artisan db:seed
```

## Основные команды

| Команда | Описание |
|---------|----------|
| `make up` | Поднять и настроить проект |
| `make down` | Остановить контейнеры |
| `make shell` | Войти в PHP-контейнер |
| `make migrate` | Применить миграции |
| `make migrate-fresh` | Пересоздать БД |
| `make seed` | Заполнить тестовыми данными |
| `make test` | Запустить тесты |
| `make queue` | Запустить воркер очереди |
| `make pint` | Форматировать код |
| `make clean` | Удалить контейнеры и volumes |

## Запуск очереди

Для обработки задач экспорта заказов:

```bash
make queue
# или
docker compose exec php php artisan queue:work --tries=3
```

## API Endpoints

Все маршруты имеют префикс `/api/v1/`.

### Products

```
GET /api/v1/products?category=Engine&search=brake&per_page=15
```

### Orders

```
POST   /api/v1/orders                    # Создание заказа
GET    /api/v1/orders?status=new         # Список заказов
GET    /api/v1/orders/{id}               # Детали заказа
PATCH  /api/v1/orders/{id}/status        # Смена статуса
```

### Создание заказа

```json
POST /api/v1/orders
{
  "customer_id": 1,
  "items": [
    { "product_id": 1, "quantity": 2 },
    { "product_id": 3, "quantity": 1 }
  ]
}
```

### Смена статуса

Допустимые переходы: `new → confirmed → processing → shipped → completed`
Отмена: `new → cancelled`, `confirmed → cancelled`

```json
PATCH /api/v1/orders/1/status
{
  "status": "confirmed"
}
```

## Очереди

Очереди работают через Redis. Job `ExportOrderJob` диспатчится при подтверждении заказа.

### Запуск воркера

```bash
make queue          # Запустить воркер
make queue-failed   # Показать неудачные job-ы
make queue-retry    # Повторить все неудачные job-ы
make queue-flush    # Очистить все job-ы из очереди
```

### Redis database mapping

| DB | Назначение |
|----|-----------|
| 0 | Default (сессии, rate limiting) |
| 1 | Cache |
| 2 | Queue |

## Тесты

```bash
make test
# или
docker compose exec php php artisan test
```

## Структура проекта

```
app/
├── app/
│   ├── DTO/              # Data Transfer Objects
│   ├── Enums/            # OrderStatus enum
│   ├── Events/           # OrderConfirmed event
│   ├── Jobs/             # ExportOrderJob
│   ├── Listeners/        # ExportOrderListener
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   ├── Requests/     # Form requests
│   │   └── Resources/    # API resources
│   ├── Models/           # Eloquent models
│   └── Services/         # Business logic
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── routes/
│   └── api.php
└── tests/
    ├── Feature/
    └── Unit/
```
