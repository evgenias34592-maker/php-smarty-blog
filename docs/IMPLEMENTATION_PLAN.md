# План реализации простого блога (PHP 8.1+, MySQL, Smarty)

## Исходные допущения

В репозитории нет текста ТЗ — план опирается на ваше описание и типичные поля тестовых заданий. При расхождении с официальным PDF скорректируйте:

| Сущность | Поля (минимум) |
|----------|----------------|
| **Категория** | название, описание (опционально), slug для URL |
| **Статья** | название, краткое описание (анонс), полный текст, изображение (URL), счётчик просмотров, дата публикации |
| **Связь** | статья может принадлежать нескольким категориям (M:N) |

Если в ТЗ статья привязана только к одной категории — таблицу `post_category` можно заменить на `posts.category_id` (FK); архитектура репозиториев почти не меняется.

### Зафиксированные решения (уточнения к плану)

1. **Главная страница** — без пагинации: список категорий, в которых есть хотя бы один пост; под каждой категорией ровно **3 последних поста** по `published_at`.
2. **Похожие статьи** на странице поста — строго **LIMIT 3**.
3. **Сидинг изображений** — только внешние URL, например `https://picsum.photos/seed/{post_id}/600/400`; локальные файлы в `public/uploads/` не используются.

---

## 1. Проектирование БД

### 1.1 ER-схема

```mermaid
erDiagram
    categories ||--o{ post_category : has
    posts ||--o{ post_category : has
    categories {
        int id PK
        varchar name
        varchar slug UK
        text description
        datetime created_at
    }
    posts {
        int id PK
        varchar title
        varchar slug UK
        text excerpt
        mediumtext body
        varchar image
        int views
        datetime published_at
        datetime created_at
        datetime updated_at
    }
    post_category {
        int post_id PK_FK
        int category_id PK_FK
    }
```

### 1.2 Таблица `categories`

| Колонка | Тип | Ограничения |
|---------|-----|-------------|
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT |
| `name` | `VARCHAR(255)` | NOT NULL |
| `slug` | `VARCHAR(255)` | NOT NULL, UNIQUE |
| `description` | `TEXT` | NULL |
| `created_at` | `DATETIME` | NOT NULL, DEFAULT CURRENT_TIMESTAMP |

Индексы: `UNIQUE (slug)`.

### 1.3 Таблица `posts`

| Колонка | Тип | Ограничения |
|---------|-----|-------------|
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT |
| `title` | `VARCHAR(500)` | NOT NULL |
| `slug` | `VARCHAR(500)` | NOT NULL, UNIQUE |
| `excerpt` | `TEXT` | NULL — краткое описание для списков |
| `body` | `MEDIUMTEXT` | NOT NULL — полный текст статьи |
| `image` | `VARCHAR(500)` | NULL — **полный HTTPS-URL** превью, напр. `https://picsum.photos/seed/42/600/400` |
| `views` | `INT UNSIGNED` | NOT NULL, DEFAULT 0 |
| `published_at` | `DATETIME` | NOT NULL — дата публикации для сортировки и вывода |
| `created_at` | `DATETIME` | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| `updated_at` | `DATETIME` | NULL ON UPDATE CURRENT_TIMESTAMP |

Индексы:

- `UNIQUE (slug)`
- `INDEX (published_at DESC)` — главная и сортировка по дате
- `INDEX (views DESC)` — сортировка по популярности на странице категории

Черновики: если в ТЗ нужны неопубликованные записи — добавить `status ENUM('draft','published')` и фильтр `WHERE status = 'published'` во всех публичных запросах.

### 1.4 Таблица `post_category` (M:N)

| Колонка | Тип | Ограничения |
|---------|-----|-------------|
| `post_id` | `INT UNSIGNED` | PK, FK → `posts(id)` ON DELETE CASCADE |
| `category_id` | `INT UNSIGNED` | PK, FK → `categories(id)` ON DELETE CASCADE |

Индексы: `PRIMARY (post_id, category_id)`, `INDEX (category_id, post_id)` — для выборки статей категории, блока на главной и похожих статей.

### 1.5 SQL-артефакты в репозитории

- [`database/schema.sql`](database/schema.sql) — DDL (CREATE TABLE + индексы + FK).
- PHP-сидер [`database/seeds/SeedRunner.php`](database/seeds/SeedRunner.php) — см. раздел 6.

Кодировка: `utf8mb4` / `utf8mb4_unicode_ci` для корректного русского текста.

---

## 2. Структура директорий проекта

```
test_task/
├── docs/
│   └── IMPLEMENTATION_PLAN.md      # этот документ
├── docker/
│   ├── php/
│   │   └── Dockerfile              # PHP 8.1+, pdo_mysql
│   └── nginx/
│       └── default.conf            # document root → /var/www/public
├── public/
│   ├── index.php                   # front controller
│   └── .htaccess                   # если Apache: rewrite на index.php
├── config/
│   ├── app.php                     # base_url, per_page (категория), home_posts_per_category=3, similar_posts_limit=3
│   └── database.php                # DSN, user, pass (из env)
├── src/
│   ├── Bootstrap.php
│   ├── Database/
│   │   └── Connection.php
│   ├── Http/
│   │   ├── Router.php
│   │   └── Request.php
│   ├── Repository/
│   │   ├── CategoryRepository.php
│   │   └── PostRepository.php
│   ├── Service/
│   │   ├── PostViewService.php
│   │   └── Pagination.php          # только страница категории
│   └── Controller/
│       ├── HomeController.php
│       ├── CategoryController.php
│       └── PostController.php
├── templates/
│   ├── layouts/
│   │   └── base.tpl
│   ├── home/
│   │   └── index.tpl               # секции по категориям, по 3 поста
│   ├── category/
│   │   └── show.tpl
│   ├── post/
│   │   └── show.tpl
│   └── partials/
│       ├── pagination.tpl          # только category
│       ├── post-card.tpl
│       ├── category-section.tpl    # заголовок категории + 3 карточки + ссылка «все статьи»
│       └── similar-posts.tpl       # до 3 карточек
├── database/
│   ├── schema.sql
│   └── seeds/
│       └── SeedRunner.php
├── storage/
│   ├── cache/                      # Smarty compile + cache (writable)
│   └── logs/
├── composer.json
├── .env.example
├── .env
├── docker-compose.yml
└── README.md
```

Принципы:

- Весь исполняемый PHP вне `public/`.
- Логика выборки — в `Repository`; шаблоны — только отображение.
- Локальное хранилище картинок не предусмотрено; поле `posts.image` — доверенный URL из сидера (в проде — из админки).

---

## 3. Пошаговый план реализации

### Этап 0 — Окружение (Docker)

1. **`docker-compose.yml`**: `app` (php-fpm), `web` (nginx), `db` (mysql:8).
2. Volume для кода, volume для данных MySQL.
3. Переменные: `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`, `DB_HOST=db`.
4. Проброс: `8080:80`, при необходимости `3306`.
5. Инициализация БД: mount [`database/schema.sql`](database/schema.sql) в `/docker-entrypoint-initdb.d/`.

### Этап 1 — Composer и bootstrap

1. `composer require smarty/smarty:^4`, `vlucas/phpdotenv` (опционально).
2. PSR-4: `App\` → `src/`.
3. Bootstrap: `.env`, timezone из `config/app.php`.
4. PDO: `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES => false`.

### Этап 2 — Роутинг

| Маршрут | Handler | Назначение |
|---------|---------|------------|
| `GET /` | `HomeController@index` | категории с постами + по 3 последних поста в каждой |
| `GET /category/{slug}` | `CategoryController@show` | все посты категории: сортировка + пагинация |
| `GET /post/{slug}` | `PostController@show` | статья + до 3 похожих |

Несуществующий маршрут/slug → HTTP 404, `errors/404.tpl`.

### Этап 3 — Smarty

Compile/cache в `storage/cache/`. Общий layout: меню категорий (`findAll` или компактный список), `{block name=content}`.

### Этап 4 — Репозитории

**CategoryRepository**

- `findAll()` — меню в шапке (все категории или только с постами — по ТЗ; для меню удобно `findAll()`).
- `findBySlug(string $slug): ?array` — страница категории.
- `findAllHavingPosts(): array` — **главная**: категории, у которых `EXISTS` связь в `post_category` (с `id`, `name`, `slug`, `description`).

**PostRepository**

- `findLatestByCategoryId(int $categoryId, int $limit = 3): array` — **главная**: последние посты категории, `ORDER BY p.published_at DESC, p.id DESC`, `LIMIT 3` (константа из конфига).
- `countByCategoryId(int $categoryId): int` — пагинация на странице категории.
- `findByCategoryId(...)` — список на странице категории с sort + offset/limit.
- `findBySlug(string $slug): ?array`.
- `findCategoriesByPostId(int $postId): array`.
- `incrementViews(int $postId): void`.
- `findSimilar(int $postId, array $categoryIds, int $limit = 3): array` — **жёстко `LIMIT 3`** (значение из `config/app.php` → `similar_posts_limit`).

**Оптимизация главной (на выбор):**

- Простой вариант: в `HomeController` цикл `findAllHavingPosts()` + для каждой `findLatestByCategoryId($id, 3)` — до N+1 запросов, для тестового задания допустимо.
- Альтернатива: один SQL с оконной функцией `ROW_NUMBER() OVER (PARTITION BY category_id ORDER BY published_at DESC)` и фильтр `rn <= 3` — меньше round-trip’ов.

**M:N на главной:** пост может быть в нескольких категориях — он может появиться под несколькими секциями. Это ожидаемо при связи many-to-many.

### Этап 5 — Страницы

**Главная (`HomeController`) — без пагинации**

1. `$categories = $categoryRepository->findAllHavingPosts()`.
2. Для каждой категории: `$posts = $postRepository->findLatestByCategoryId($category['id'], config('home_posts_per_category'))` — всегда **3**.
3. В шаблон передать массив вида `[ ['category' => ..., 'posts' => [...]], ... ]`.
4. Секции без постов не попадают в выборку (`findAllHavingPosts`).
5. Пустые категории на главной не показываются; если постов в проекте нет — пустое состояние в `home/index.tpl`.
6. Partial `category-section.tpl`: название категории (ссылка на `/category/{slug}`), три `post-card`, опционально «Смотреть все».

**Категория (`CategoryController`)**

- Пагинация и сортировка только здесь: `?page=1&sort=date|title|views&order=asc|desc`.
- Partial `pagination.tpl`.

**Статья (`PostController`)**

- `incrementViews` один раз за запрос.
- `findSimilar($postId, $categoryIds, 3)` — не больше трёх записей.
- Если похожих 0 — блок скрыть или короткое сообщение.

### Этап 6 — Сидинг

1. **Объём**: 5–10 категорий, 30–50 статей, 1–3 категории на статью.
2. **Изображения** — только внешние URL, без записи файлов на диск:

```php
$imageUrl = sprintf('https://picsum.photos/seed/%d/600/400', $postId);
```

   - Стабильный `seed` по `id` поста даёт повторяемые картинки при пересиде.
   - Убедиться, что в сидере после INSERT поста известен `id` (или заранее задать id, или UPDATE image после insert).

3. `SeedRunner.php`: транзакция, очистка таблиц, slug, случайные `published_at` и `views`.
4. README: `docker compose exec app php database/seeds/SeedRunner.php`.
5. **Сеть**: для отображения картинок в браузере нужен доступ к `picsum.photos` (не блокировать на уровне CSP без разрешения `img-src https://picsum.photos`).

### Этап 7 — Финализация

- README, проверка 404, пустая категория, поведение `page` вне диапазона на **странице категории**.
- Чеклист из раздела 6.

---

## 4. Безопасность (PDO, XSS, прочее)

### 4.1 SQL-инъекции

- Только `prepare()` + bound parameters.
- `ORDER BY` — whitelist колонок; `LIMIT`/`OFFSET` — целые числа из PHP.
- `slug` — bound parameter в `WHERE slug = ?`.

### 4.2 XSS в Smarty

- `{$post.title|escape}`, категории, excerpt.
- Body: plain text → `{$post.body|escape|nl2br}` (или эквивалент без сырого HTML).
- **`src` для изображений:**
  - `{$post.image|escape:'html'}` в атрибуте.
  - В PHP опционально валидировать URL перед выводом: только `https`, хост из allowlist (для демо: `picsum.photos`) — защита от подмены URL в БД.

### 4.3 Прочее

- Секреты в `.env`.
- `display_errors=0` в production-окружении Docker.

---

## 5. Сортировка, пагинация (категория), похожие статьи

### 5.1 Главная — логика «3 поста на категорию»

| Параметр | Значение |
|----------|----------|
| Пагинация | **нет** |
| Постов под категорией | **3** (`home_posts_per_category` в config) |
| Сортировка постов | `published_at DESC`, затем `id DESC` |

Запрос для одной категории:

```sql
SELECT p.id, p.title, p.slug, p.excerpt, p.image, p.views, p.published_at
FROM posts p
INNER JOIN post_category pc ON pc.post_id = p.id
WHERE pc.category_id = :category_id
ORDER BY p.published_at DESC, p.id DESC
LIMIT 3
```

Категории с постами:

```sql
SELECT DISTINCT c.id, c.name, c.slug, c.description
FROM categories c
INNER JOIN post_category pc ON pc.category_id = c.id
ORDER BY c.name ASC
```

### 5.2 Сортировка и пагинация — только страница категории

Параметры: `/category/tech?page=2&sort=views&order=desc`.

| `sort` | Колонка |
|--------|---------|
| `date` | `p.published_at` |
| `title` | `p.title` |
| `views` | `p.views` |

`Pagination`: `per_page` из конфига; ссылки сохраняют `sort` и `order`.

### 5.3 Блок «Похожие статьи» — LIMIT 3

| Правило | Значение |
|---------|----------|
| Связь | общая категория с текущим постом |
| Исключение | `p.id <> :current_post_id` |
| Лимит | **строго 3** (`similar_posts_limit`) |
| Сортировка | `published_at DESC`, `id DESC` |

```sql
SELECT DISTINCT p.id, p.title, p.slug, p.image, p.excerpt, p.views, p.published_at
FROM posts p
INNER JOIN post_category pc ON pc.post_id = p.id
WHERE pc.category_id IN (:cat_ids...)
  AND p.id <> :current_post_id
ORDER BY p.published_at DESC, p.id DESC
LIMIT 3
```

В `PostController` всегда передавать `3` в `findSimilar` (или читать из конфига, по умолчанию 3).

---

## 6. Чеклист приёмки

- [ ] PHP 8.1+, без фреймворков.
- [ ] MySQL: `categories`, `posts`, `post_category`.
- [ ] Smarty, общий layout.
- [ ] **Главная**: категории с постами, под каждой ровно 3 последних поста, **без пагинации**.
- [ ] **Категория**: сортировка + пагинация.
- [ ] **Пост**: инкремент просмотров, **не более 3 похожих**.
- [ ] **Сидер**: `image` = внешний URL (picsum), локальные upload-файлы не требуются.
- [ ] Docker + README + сидинг.
- [ ] PDO prepared statements; ORDER BY через whitelist.
- [ ] Экранирование в шаблонах.
- [ ] 404 для неверных slug.

---

## 7. Порядок работ

```mermaid
flowchart LR
    docker[Docker_и_schema] --> core[Bootstrap_PDO_Router]
    core --> repos[Repositories]
    repos --> pages[Controllers_и_Smarty]
    pages --> seed[SeedRunner_picsum]
    seed --> qa[Безопасность_и_чеклист]
```

1. Docker + `schema.sql`
2. Composer + Connection + Router + Smarty layout
3. Repositories (в т.ч. `findAllHavingPosts`, `findLatestByCategoryId(..., 3)`, `findSimilar(..., 3)`)
4. Home (секции категорий) → Category → Post
5. Sort + pagination на категории
6. SeedRunner с picsum URL + README
7. Чеклист безопасности и приёмки

Следующий шаг после утверждения — реализация по этапам 0–7.