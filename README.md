# Простой блог (PHP 8.1+, MySQL, Smarty)

Тестовое приложение без фреймворков: главная с категориями и тремя последними постами в каждой, страница категории с сортировкой и пагинацией, страница поста с счётчиком просмотров и тремя похожими статьями.

## Требования

- Docker и Docker Compose
- Порт `8080` (HTTP) и опционально `3306` (MySQL)

## Быстрый старт

```bash
cp .env.example .env
docker compose up --build -d
docker compose exec app composer install
docker compose exec app php database/seeds/SeedRunner.php
```

Откройте [http://localhost:8080](http://localhost:8080).

## Структура

- `public/index.php` — front controller
- `src/` — контроллеры, репозитории, роутинг
- `templates/` — шаблоны Smarty
- `database/schema.sql` — схема БД (подхватывается при первом запуске MySQL)
- `database/seeds/SeedRunner.php` — демо-данные (картинки через `picsum.photos`)

## Переменные окружения

См. `.env.example`: `DB_*`, `APP_TIMEZONE`.

## Поведение

- **Главная** — категории с постами; под каждой категорией ровно 3 последних поста по дате.
- **Категория** — `?page=&sort=date|title|views&order=asc|desc`, по 10 постов на страницу.
- **Пост** — увеличение `views`, до 3 похожих по общей категории.

## Безопасность

- Запросы к БД через PDO prepared statements; `ORDER BY` только по whitelist.
- Вывод в шаблонах с экранированием; URL изображений проверяются на HTTPS и хост `picsum.photos`.

## Повторный сидинг

```bash
docker compose exec app php database/seeds/SeedRunner.php
```