# mttzzz/amoclient — правила проекта

Клиент amoCRM для Laravel, публичный пакет. Потребители — octane.pushka.biz и masterm.pushka.biz. История версий — `CHANGELOG.md`.

## Команды

Всё — в дорожке (`lane exec -- …`, контракт — `lanes/lane.toml`: тот же PHP, что у потребителей).

| Команда | Что делает |
| --- | --- |
| `composer check` | формат, PHPStan, тесты без сети: без зелёного `check` не пушат |
| `composer pint`, `composer pint:check` | формат всего кода, вместе с тестами; второй только проверяет |
| `composer phpstan` | `src`, `bin`, `config` и страховочная сетка тестов — level max (`phpstan.neon`); все тесты — level 8 (`phpstan.tests.neon`) |
| `composer test:offline` | всё, что живёт без сети: `tests/Support`, `tests/Resilience` (`Http::fake` и sqlite), тесты фасада, провайдера и исключения |

## Чего не делать

- **`composer test` не запускать без нужды и никогда — параллельно.** `tests/*Test.php` создают и удаляют сущности в настоящем аккаунте amo, а повторный
  лимит запросов amo закрывает API всего аккаунта. Правка типов в этих тестах проверяется PHPStan, правка поведения — прогоном одного файла.
- Телефоны, имена и почта в тестах — только выдуманные: репозиторий публичный.

## Выпуск

Пуш в `master` сам выпускает следующую версию (`.github/workflows/release.yml`): сначала `composer check`, потом тег `x.y.(z+1)` и релиз на GitHub, Packagist
забирает тег. Поэтому запись в `CHANGELOG.md` — в том же пуше. Потребители обновляются сами: `composer update mttzzz/amoclient`.
