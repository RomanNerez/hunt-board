# Tasks

## 1. День відгуку з урахуванням часу надсилання

- [x] 1.1 У `GetApplicationCountsByDayTaskTest` додати тести: два відгуки 10.12.2026 о 09:15 і 18:40 дають `['2026-12-10' => 2]`; відгук 10.12.2026 о 13:03 при `$to = 2026-12-10` потрапляє в результат. Переконатися, що до виправлення вони падають (`DB_DATABASE=hunt-board_testing vendor/bin/phpunit --filter GetApplicationCountsByDayTaskTest`)
- [x] 1.2 У `GetApplicationCountsByDayTask::appliedOnPerVacancy()` привести `min(vacancy_resume.sent_at)` до дати (`cast(... as date) as applied_on`). Перевірка: усі тести `GetApplicationCountsByDayTaskTest` проходять
- [x] 1.3 У `ApplicationActivityWidgetTest` додати тест: копія, надіслана `2026-12-12 09:00:00` при `travelTo('2026-12-12 10:00:00')`, показує «1 відгук за останній рік» і підказку `1 відгук · 12 груд. 2026`. Перевірка: `--filter ApplicationActivityWidgetTest` проходить

## 2. Карта на всю ширину віджета

- [x] 2.1 В `app/Containers/AppSection/Vacancy/UI/WEB/Assets/css/application-activity.css` зробити колонки `1.5rem repeat(53, minmax(12px, 1fr))`, сітку `width: 100%; min-width: calc(1.5rem + 53 * 15px)` без `margin-right: auto`, рядки `auto`, клітинки сітки квадратні через `aspect-ratio: 1`, клітинки легенди фіксовані 12 × 12 px, підписи днів по центру рядка. Перевірка: файл відповідає рішенню 2 з `design.md`
- [x] 2.2 Опублікувати CSS (`docker compose exec app php artisan filament:assets`) і переконатися, що `public/css/app/application-activity.css` збігається з джерелом (`diff` без відмінностей)
- [x] 2.3 Перевірити дашборд у браузері: на широкому екрані карта займає всю ширину і має квадратні клітинки, на 375 px прокручується і показує поточний тиждень, а легенда й підписи вирівняні у світлій і темній темах

## 3. Перевірка

- [x] 3.1 Запустити `vendor/bin/phpstan analyse` і `composer fixer` для змінених PHP-файлів без нових помилок
- [x] 3.2 Запустити `openspec validate fix-application-activity-display --strict` без помилок
