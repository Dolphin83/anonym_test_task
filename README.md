# User Management - Test Task

В репозитории реализован production-ориентированный слой работы с учетными записями пользователей из таблицы `users`.

Фокус решения: разделение ответственности, инварианты домена, тестируемость и возможность безболезненно заменить инфраструктуру (БД, аудит, списки запрещенных слов/доменов, более строгую проверку email).

## Архитектура

Стиль: Clean Architecture + tactical DDD.

Слои:

- `Domain` (ядро): бизнес-правила, инварианты, value objects, доменные события.
- `Application` (use-cases): сценарии (create/update/get/soft-delete/restore), проверки уникальности через репозиторий, публикация доменных событий.
- `Infrastructure` (адаптеры): in-memory реализации репозитория, dispatcher, провайдеров blacklists и audit log (для тестов/демо).

Зависимости направлены внутрь:

- Domain не знает ничего про БД/логгеры/фреймворки.
- Application зависит от портов (`UserRepository`, `Clock`, `DomainEventDispatcher`).
- Infrastructure реализует порты и может быть заменена без изменения Domain/Application.

## Что реализовано

### Доменные правила (инварианты)

Требования из `task.md` отражены в Domain и use-cases.

`name`:

- только `a-z` и `0-9`
- длина >= 8
- не содержит слов из списка запрещенных слов (whole-word по сегментам `a-z`)
- уникален (проверка в Application через `UserRepository`; в БД обеспечивается уникальным индексом)

`email`:

- корректный формат (в базе - `filter_var`)
- домен не входит в список "ненадежных" доменов (точное соответствие)
- уникален case-insensitive (нормализация `trim + strtolower`)

`deleted` (soft-delete):

- `deletedAt` выставляется только после `createdAt`
- повторный delete запрещен
- restore возможен только если пользователь удален
- update запрещен для удаленного пользователя

Журналирование:

- любое значимое изменение пользователя порождает доменное событие:
  - `UserCreated`
  - `UserUpdated` (с `changedFields`)
  - `UserSoftDeleted`
  - `UserRestored`

### Use-cases

- `CreateUser` (`src/Application/User/UseCase/CreateUser.php`)
- `UpdateUser` (`src/Application/User/UseCase/UpdateUser.php`)
- `GetUser` (`src/Application/User/UseCase/GetUser.php`)
- `SoftDeleteUser` (`src/Application/User/UseCase/SoftDeleteUser.php`)
- `RestoreUser` (`src/Application/User/UseCase/RestoreUser.php`)

### Тесты

Pest unit-тесты (Domain):

- `tests/Unit/Domain/UserNameTest.php`
- `tests/Unit/Domain/EmailAddressTest.php`
- `tests/Unit/Domain/UserTest.php`

Pest feature-тесты (Application, через in-memory адаптеры):

- `tests/Feature/Application/CreateUserTest.php`
- `tests/Feature/Application/UpdateUserTest.php`
- `tests/Feature/Application/GetUserTest.php`
- `tests/Feature/Application/SoftDeleteRestoreTest.php`
- `tests/Feature/Application/AuditLogTest.php`

## Структура проекта

Ключевые директории:

- `src/Domain/*` - доменные сущности, VO, события, исключения
- `src/Application/*` - use-cases, команды/DTO
- `src/Infrastructure/*` - in-memory адаптеры и подписчик аудита
- `tests/*` - Pest тесты

## Ограничения и упрощения

В рамках задания сознательно упрощено:

- нет реальной СУБД (используется `InMemoryUserRepository`)
- нет реального хранилища аудита (используется `InMemoryUserAuditLog`)
- списки запрещенных слов и ненадежных доменов реализованы in-memory
- формат email валидируется базово (`filter_var`)

При этом точки расширения и контракты для production-инфраструктуры предусмотрены.

## Как запустить проверки

Все команды описаны в `Makefile` и выполняются через Docker:

```bash
make test
make lint-check
make stat-analyse
```

## Стандарты кодирования и качество

Проект настроен так, чтобы демонстрировать production-ready подход к качеству кода.

### Стиль кода

- Базовый стандарт: PSR-12.
- Форматирование/линтинг: `friendsofphp/php-cs-fixer`.
- Во всех PHP-файлах включен строгий режим типов: `declare(strict_types=1);`.

Проверка стиля:

```bash
make lint-check
```

Автоисправление:

```bash
make lint-fix
```

### Статический анализ

- Инструмент: PHPStan (`phpstan.neon`, уровень `8`).

Запуск:

```bash
make stat-analyse
```

### Автоматические тесты

- Тестовый фреймворк: Pest v4.
- Подход: unit-тесты для Domain (VO/инварианты) + feature-тесты для Application use-cases через in-memory инфраструктуру.
- Особенность: audit log проверяется через подписчика на доменные события (`tests/Feature/Application/AuditLogTest.php`).

Запуск:

```bash
make test
make test-unit
make test-feature
```


## Дальнейшее развитие проекта

### 1) Подключение реальной БД

Заменяем `InMemoryUserRepository` на адаптер, который реализует порт:

- порт: `src/Application/Port/UserRepository.php`
- текущая реализация: `src/Infrastructure/Persistence/InMemoryUserRepository.php`

В реальном проекте можно реализовать, например:

- `PdoUserRepository implements UserRepository`
- или `DoctrineUserRepository implements UserRepository`

Каркас поведения репозитория:

- `nextId()` - в MySQL обычно будет не нужен (id auto_increment). Возможные варианты:
  - оставить `nextId()` как "заглушку" и получать id после insert (тогда `CreateUser` нужно будет скорректировать под модель сохранения)
  - или заменить порт на `saveNew(User $user): UserId` и инкапсулировать получение id внутри репозитория

В текущем демо-решении `nextId()` удобен для in-memory тестирования.

Проверка на уникальность:

- В Application есть предварительная проверка `existsByName/existsByEmail`.
- В production все равно нужно опираться на уникальные индексы в БД (как в задании) и обрабатывать гонки:
  - при нарушении уникального индекса маппить исключение драйвера в `UserNameNotUnique` / `EmailNotUnique`.

### 2) Реальное журналирование (audit log)

Сейчас:

- доменные события публикуются через `DomainEventDispatcher`
- `UserAuditLogSubscriber` пишет in-memory записи

В production среде обычно поступают одним из двух способов:

1) Синхронный обработчик
   - subscriber слушает события и пишет записи в таблицу `user_audit_log`
   - удобно для простых систем

2) Асинхронно через message bus
   - `DomainEventDispatcher` публикует события в очередь (RabbitMQ/Kafka/SQS)
   - воркер пишет в аудит

Важно: домен при этом не меняется, меняется только `Infrastructure`.

### 3) Подключение полноценной проверки email, например через библиотеку

Сейчас `EmailAddress::fromString()` проверяет формат через `filter_var`. Если в проекте появится библиотека (например, `egulias/email-validator` или аналог), есть как минимум два способа внедрения.

Вариант A (минимальные изменения):

- Оставить `EmailAddress` как value object нормализации и хранения.
- Добавить в Application отдельный порт, например:

```php
interface EmailValidator
{
    public function isValid(string $email): bool;
}
```

- В `CreateUser`/`UpdateUser` перед созданием `EmailAddress` вызывать `EmailValidator`.
- Инфраструктура предоставляет адаптер над библиотекой.

Вариант B (строго доменный подход):

- В Domain добавить интерфейс `EmailFormatValidator`.
- Изменить фабрику `EmailAddress::fromString()` так, чтобы она принимала валидатор.

Оба варианта сохраняют тестируемость и не тащат внешнюю библиотеку в Domain.

### 4) Источники blacklists (запрещенные слова/домены)

Порты уже выделены в Domain:

- `src/Domain/User/Policy/BannedWordsProvider.php`
- `src/Domain/User/Policy/UnreliableEmailDomainProvider.php`

В production эти провайдеры обычно берут данные из:

- конфигурации
- таблиц в БД
- Redis
- удаленного сервиса

Domain/Application при этом не меняются.

## Пример "composition root" (упрощенный вариант)

Показать, как собрать зависимости в реальном приложении:

```php
use MK\UserManagement\Application\User\UseCase\CreateUser;
use MK\UserManagement\Infrastructure\Time\SystemClock;
use MK\UserManagement\Infrastructure\DomainEvent\InMemoryDomainEventDispatcher;
use MK\UserManagement\Infrastructure\Policy\InMemoryBannedWordsProvider;
use MK\UserManagement\Infrastructure\Policy\InMemoryUnreliableEmailDomainProvider;
use MK\UserManagement\Infrastructure\Persistence\InMemoryUserRepository;

$users = new InMemoryUserRepository(); // в production: PdoUserRepository
$clock = new SystemClock();
$events = new InMemoryDomainEventDispatcher(); // в production: MessageBusDispatcher
$bannedWords = new InMemoryBannedWordsProvider(['admin', 'root']);
$unreliableDomains = new InMemoryUnreliableEmailDomainProvider(['mailinator.com']);

$createUser = new CreateUser($users, $clock, $events, $bannedWords, $unreliableDomains);
```
