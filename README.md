# DropZeroStudio

Веб-приложение DropZeroStudio --- платформа авторских коллекционных
персонажей с регистрацией экземпляров, личным кабинетом,
административной частью и интеграциями Telegram и СДЭК.

Этот документ описывает локальную разработку на macOS.

## Содержание

-   [Технологический стек](#технологический-стек)
-   [Требования](#требования)
-   [Первоначальная установка](#первоначальная-установка)
-   [Настройка окружения](#настройка-окружения)
-   [База данных](#база-данных)
-   [Redis](#redis)
-   [Запуск приложения](#запуск-приложения)
-   [Дополнительные процессы](#дополнительные-процессы)
-   [Планировщик задач](#планировщик-задач)
-   [Интеграции](#интеграции)
-   [Резервное копирование](#резервное-копирование)
-   [Полезные команды](#полезные-команды)
-   [Типичные проблемы](#типичные-проблемы)

## Технологический стек

-   PHP 8.4
-   Laravel 12
-   MariaDB / MySQL
-   Redis 7 в Docker
-   React, TypeScript, Inertia.js
-   Vite
-   Tailwind CSS 4
-   Composer и npm

## Требования

Перед запуском установите:

Инструмент        Версия / назначение
  ----------------- ----------------------------------------------------
PHP               8.4 рекомендуется для текущего набора зависимостей
Composer          2.x
Node.js           24.x
npm               поставляется с Node.js
MariaDB / MySQL   локальный сервер БД
Docker Desktop    запуск Redis
Git               получение и обновление исходного кода

Для текущей проверенной локальной среды использовались PHP 8.4.28,
Composer 2.10.2, Node.js 24.18.0, npm 11.16.0 и MariaDB 10.4.28.

PHP должен быть доступен из терминала как `php`. Проверьте, что
используется PHP 8.4:

``` bash
php -v
which php
composer --version
node -v
npm -v
docker --version
docker compose version
```

В проекте используется расширение PHP `redis` (phpredis). Оно должно
быть включено, если в `.env` выбран `REDIS_CLIENT=phpredis`.

## Первоначальная установка

Перейдите в каталог проекта:

``` bash
cd "/путь/к/DropZeroStudio"
```

Установите PHP-зависимости:

``` bash
composer install
```

Установите JavaScript-зависимости:

``` bash
npm ci
```

Создайте локальный файл окружения, если его ещё нет:

``` bash
cp .env.example .env
```

Не перезаписывайте существующий `.env`: в нём находятся локальные
настройки и секреты.

Сгенерируйте ключ приложения:

``` bash
php artisan key:generate
```

## Настройка окружения

Откройте `.env` и заполните параметры локального окружения.

### Основные параметры

``` dotenv
APP_NAME=DropZeroStudio
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Irkutsk
```

`APP_KEY` должен быть сгенерирован командой `php artisan key:generate`.

### База данных

Пример конфигурации для локальной MariaDB / MySQL:

``` dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=DropZeroStudio
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password
```

Создайте базу данных и пользователя в MariaDB / MySQL заранее. Указанные
имя пользователя и пароль --- пример, замените их своими значениями.

### Redis

Для конфигурации Redis см. раздел [Redis](#redis). Для текущей локальной
конфигурации:

``` dotenv
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null
REDIS_DB=0
REDIS_CACHE_DB=1
```

В `.env.example` может быть указан `REDIS_CLIENT=predis`. Проект
содержит пакет Predis, но в проверенной локальной среде используется
расширение PHP `redis` и драйвер `phpredis`. Значение в `.env` должно
соответствовать установленному драйверу.

### Сессии, очередь и кеш

Текущая конфигурация проекта использует базу данных для сессий, очередей
и кеша:

``` dotenv
SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

Не меняйте эти значения на `redis` без предварительной настройки
соответствующих соединений и таблиц.

### Почта

Для отправки писем с кодами подтверждения заполните SMTP-параметры:

``` dotenv
MAIL_MAILER=smtp
MAIL_HOST=your_smtp_host
MAIL_PORT=587
MAIL_USERNAME=your_smtp_username
MAIL_PASSWORD=your_smtp_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your_sender_address
MAIL_FROM_NAME="${APP_NAME}"
```

Используйте параметры своего почтового провайдера. Не добавляйте
реальные пароли и токены в Git.

### Telegram и СДЭК

Переменные интеграций перечислены в разделе [Интеграции](#интеграции).
Для базового запуска приложения внешние интеграции можно настроить
позднее, если не тестируются соответствующие функции.

После изменения `.env` при необходимости очистите кеш конфигурации:

``` bash
php artisan config:clear
```

## База данных

Убедитесь, что сервер MariaDB / MySQL запущен, база данных создана, а
параметры подключения в `.env` корректны.

Выполните миграции:

``` bash
php artisan migrate
```

Проверить состояние миграций:

``` bash
php artisan migrate:status
```

### Тестовые данные

В проекте есть `DatabaseSeeder`, который создаёт тестовые записи:

-   скин `Test Skin`;
-   дроп `Test Drop`;
-   игрушку с кодом `XE-123`;
-   тестовый секрет игрушки --- `TEST-SECRET` (в базе сохраняется его
    хеш).

Запуск:

``` bash
php artisan db:seed
```

**Внимание:** основной сидер использует `create()`. Не запускайте его
повторно на уже заполненной базе без необходимости: он может создать
дубли или завершиться ошибкой из-за уникальных ограничений.

В каталоге `database/seeders` также находятся отдельные сидеры
`SkinSeeder`, `DropSeeder`, `ToySeeder`, `LegalDocumentSeeder` и
`LegalDocumentVersionSeeder`. Они не вызываются автоматически основным
`DatabaseSeeder`, если это явно не добавлено в него.

Запустить отдельный сидер можно так:

``` bash
php artisan db:seed --class=LegalDocumentSeeder
```

Перед запуском других сидеров проверьте их содержимое и зависимости.

## Redis

Redis используется приложением напрямую, в частности сервисом
авторизации для временных кодов и данных активации. Поэтому для
полноценной проверки авторизации Redis должен быть запущен.

Redis запускается отдельно от `composer run dev` через Docker Compose.

### Запуск

Убедитесь, что Docker Desktop запущен, затем из корня проекта выполните:

``` bash
docker compose up -d redis
```

Проверить состояние контейнера:

``` bash
docker compose ps
```

Проверить ответ Redis:

``` bash
docker exec dropzero-redis redis-cli PING
```

Ожидаемый ответ:

``` text
PONG
```

Посмотреть логи:

``` bash
docker compose logs -f redis
```

### Остановка

Остановить Redis, сохранив данные:

``` bash
docker compose stop redis
```

Снова запустить:

``` bash
docker compose start redis
```

### Данные Redis

В `compose.yaml` используется именованный Docker volume
`dropzero-redis-data`, а Redis запускается с включённым AOF persistence.

**Не используйте `docker compose down -v`, если не хотите удалить том с
данными Redis.** Для обычной остановки достаточно
`docker compose stop redis`.

Redis опубликован только на локальном интерфейсе `127.0.0.1:6379`.

## Запуск приложения

### 1. Запустить Redis

В отдельном терминале, из корня проекта:

``` bash
docker compose up -d redis
```

### 2. Запустить Laravel и фронтенд

``` bash
composer run dev
```

Composer-скрипт `dev` одновременно запускает четыре процесса:

-   Laravel development server (`php artisan serve`);
-   обработчик очереди (`php artisan queue:listen --tries=1`);
-   просмотрщик логов Laravel Pail (`php artisan pail --timeout=0`);
-   Vite (`npm run dev`).

После запуска приложение обычно доступно по адресу:

``` text
http://localhost:8000
```

Остановить все процессы можно сочетанием `Ctrl+C` в терминале, где
выполняется `composer run dev`.

`composer run dev` **не запускает Redis, Telegram polling или
планировщик Laravel**. Они запускаются отдельно при необходимости.

## Дополнительные процессы

### Telegram polling

Для получения обновлений Telegram-бота через long polling откройте
отдельный терминал:

``` bash
php artisan telegram:poll
```

Этот процесс должен продолжать работать, пока требуется получать
обновления бота. Остановить --- `Ctrl+C`.

После изменения кода обработчика или Telegram-сервисов перезапустите
polling-процесс.

### Планировщик Laravel

В отдельном терминале можно запустить локальный планировщик:

``` bash
php artisan schedule:work
```

Он проверяет расписание и запускает задачи в назначенное время. Для
локальной разработки это удобнее, чем настраивать системный cron.

### Очереди

`composer run dev` уже запускает:

``` bash
php artisan queue:listen --tries=1
```

Текущая конфигурация очередей использует соединение `database`, а не
Redis. Отдельно запускать ещё один обработчик очереди обычно не
требуется, если `composer run dev` уже работает.

## Планировщик задач

В `routes/console.php` зарегистрированы задачи:

Команда                 Расписание
  ----------------------- ------------------------------------------------
`cdek:sync-shipments`   каждые 15 минут
`backup:telegram`       ежедневно в 00:00, часовой пояс `Asia/Irkutsk`

Обе задачи используют `withoutOverlapping()`.

Для локального выполнения расписания запустите:

``` bash
php artisan schedule:work
```

Посмотреть зарегистрированные задачи:

``` bash
php artisan schedule:list
```

Если `schedule:work` не запущен и системный cron не настроен, задачи по
расписанию автоматически выполняться не будут. Для локальной разработки
достаточно держать `schedule:work` запущенным в отдельном терминале.

## Интеграции

### Telegram

В `config/services.php` используются следующие переменные:

``` dotenv
TELEGRAM_BOT_TOKEN=
TELEGRAM_BOT_USERNAME=
TELEGRAM_ADMIN_IDS=
TELEGRAM_ADMIN_GROUP_ID=
TELEGRAM_WEBHOOK_SECRET=
```

`TELEGRAM_ADMIN_IDS` --- список Telegram ID через запятую.

Для получения обновлений через long polling:

``` bash
php artisan telegram:poll
```

Для отправки резервной копии в Telegram также требуется корректно
настроенный бот и целевой чат.

### СДЭК

Для интеграции используются:

``` dotenv
CDEK_TEST_MODE=true
CDEK_CLIENT_ID=
CDEK_CLIENT_SECRET=
CDEK_API_URL=https://api.edu.cdek.ru/v2
CDEK_FILE_URL=https://gateway.edu.cdek.ru
CDEK_WEBHOOK_SECRET=
```

`CDEK_TEST_MODE=true` включает тестовый режим согласно конфигурации
проекта. Для реальной работы используйте выданные СДЭК учётные данные и
актуальные адреса API.

Синхронизация отправлений запускается планировщиком. Команду можно
выполнить вручную:

``` bash
php artisan cdek:sync-shipments
```

Не запускайте синхронизацию с реальными учётными данными, пока не
проверили режим и настройки интеграции.

### Почта

Параметры SMTP задаются через `MAIL_*` в `.env`. Для проверки отправки
писем используйте предусмотренный в приложении сценарий подтверждения
email.

## Резервное копирование

В проекте есть команда:

``` bash
php artisan backup:telegram
```

Она создаёт резервную копию базы данных и отправляет её в Telegram. Для
работы нужны:

-   доступная база данных;
-   корректные настройки Telegram;
-   установленный и доступный `mysqldump` в `PATH`, если он требуется
    текущей конфигурацией backup.

Проверить наличие `mysqldump`:

``` bash
which mysqldump
mysqldump --version
```

Посмотреть список резервных копий:

``` bash
php artisan backup:list
```

Выполнить стандартную резервную копию Spatie вручную:

``` bash
php artisan backup:run
```

Ежедневный запуск `backup:telegram` в 00:00 по Иркутску зарегистрирован
в Laravel Scheduler. Для локального выполнения расписания должен
работать `php artisan schedule:work`.

## Полезные команды

### Laravel

``` bash
php artisan about
php artisan route:list
php artisan migrate:status
php artisan schedule:list
php artisan optimize:clear
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### Frontend

Запуск Vite отдельно:

``` bash
npm run dev
```

Production-сборка:

``` bash
npm run build
```

Сборка SSR:

``` bash
npm run build:ssr
```

Проверка форматирования:

``` bash
npm run format:check
```

Автоматическое форматирование:

``` bash
npm run format
```

ESLint:

``` bash
npm run lint
```

Обрати внимание: скрипт `lint` в `package.json` запускает
`eslint . --fix`, то есть может автоматически изменять файлы.

### Redis

``` bash
docker compose up -d redis
docker compose stop redis
docker compose ps
docker compose logs -f redis
docker exec dropzero-redis redis-cli PING
```

## Типичные проблемы

### `php artisan` сообщает о неподдерживаемой версии PHP

Проверьте:

``` bash
which php
php -v
composer --version
```

Убедитесь, что терминал использует PHP 8.4 и Composer запускается под
той же версией PHP.

### Laravel не подключается к базе данных

Проверьте:

-   запущен ли MariaDB / MySQL;
-   существует ли база данных;
-   правильны ли `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` и
    `DB_PASSWORD`;
-   выполнены ли миграции.

После изменения `.env` выполните:

``` bash
php artisan config:clear
```

### Redis недоступен

Проверьте Docker Desktop и контейнер:

``` bash
docker compose ps
docker exec dropzero-redis redis-cli PING
```

Проверьте настройки `REDIS_HOST`, `REDIS_PORT` и `REDIS_CLIENT` в
`.env`. При `REDIS_CLIENT=phpredis` расширение PHP `redis` должно быть
включено:

``` bash
php -m | grep -i redis
```

### Изменения `.env` не применяются

Очистите кеш конфигурации:

``` bash
php artisan config:clear
```

### Не отображаются публичные файлы из storage

Проверьте символическую ссылку:

``` bash
ls -ld public/storage
```

Если ссылки нет, создайте её:

``` bash
php artisan storage:link
```

### Не выполняются задачи по расписанию

Убедитесь, что в отдельном терминале запущено:

``` bash
php artisan schedule:work
```

Посмотрите список задач:

``` bash
php artisan schedule:list
```

### Не приходят обновления Telegram

Убедитесь, что запущен отдельный процесс:

``` bash
php artisan telegram:poll
```

Проверьте `TELEGRAM_BOT_TOKEN`, настройки бота и доступность Telegram
API.

## Безопасность и Git

-   Не добавляйте `.env` в Git.
-   Не публикуйте токены Telegram, SMTP-пароли, ключи СДЭК и `APP_KEY`.
-   Не запускайте `php artisan migrate:fresh` на базе с нужными данными:
    команда удаляет таблицы и создаёт их заново.
-   Не запускайте тестовые сидеры на рабочей базе.
-   Не удаляйте Docker volume Redis, если нужно сохранить его данные.
-   Перед проверкой интеграций с реальными сервисами убедитесь, что
    включён правильный режим и используются нужные учётные данные.
