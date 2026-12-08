# Tasks

## 1. Дані відгуків за днями

- [x] 1.1 Створити `app/Containers/AppSection/Vacancy/Tasks/GetApplicationCountsByDayTask.php` з `run(int $userId, CarbonImmutable $from, CarbonImmutable $to): array<string, int>`: підзапит `min(vacancy_resume.sent_at)` по `vacancy_id` для копій користувача з `sent_at`, фільтр періоду ззовні, групування за днем (design, рішення 2); PHPDoc лише з тегами
- [x] 1.2 Написати `app/Containers/AppSection/Vacancy/Tests/Unit/Tasks/GetApplicationCountsByDayTaskTest.php`: дві вакансії в один день → 2; ненадіслана копія не рахується; копія іншого користувача не рахується; вакансія з двома надісланими копіями рахується один раз за найранішою датою; відгук до початку періоду не потрапляє. Перевірка: `DB_DATABASE=hunt-board_testing vendor/bin/phpunit --filter GetApplicationCountsByDayTaskTest` зелений

## 2. Побудова сітки календаря

- [x] 2.1 Створити `app/Containers/AppSection/Vacancy/UI/Filament/Widgets/Support/ApplicationActivityCalendar.php` з методами `from()`, `to()`, `points()`, `monthLabels()`, `total()`, `level()`, `pluralizeApplications()`, `summary()`, `activeDays()` за design, рішення 3
- [x] 2.2 Написати `app/Containers/AppSection/Vacancy/Tests/Unit/UI/Filament/Widgets/ApplicationActivityCalendarTest.php`:
  - межі періоду для середи 09.12.2026: перша точка 08.12.2025 (`x = 0`, `y = 0`), остання точка 09.12.2026 (`x = 52`, `y = 2`), усього 367 точок;
  - межі для неділі 13.12.2026: остання точка `x = 52`, `y = 6`;
  - рівні для максимуму 8 (1→1, 4→2, 6→3, 8→4) і для єдиного відгуку (→4);
  - форми множини для 0, 1, 2, 5, 11, 21, 22, 112 через `#[DataProvider]`;
  - текст тултіпа `t` = «3 відгуки · 10 груд. 2026»;
  - підпис «Груд.» над колонкою з 01.12.2026;
  - `summary()` і хронологічний `activeDays()`.

  Перевірка: `vendor/bin/phpunit --filter ApplicationActivityCalendarTest` зелений

## 3. Віджет на дашборді

- [x] 3.1 Прибрати залишки варіанта з Chart.js: npm-пакети `chart.js` і `chartjs-chart-matrix`, `resources/js/filament/chart-matrix.js`, запис у `vite.config.js`, render hook у `VacancyServiceProvider` (design, Context). Перевірка: `git diff package.json package-lock.json vite.config.js` порожній
- [x] 3.2 Створити `app/Containers/AppSection/Vacancy/UI/Filament/Widgets/ApplicationActivityWidget.php` (`extends Widget`, `$view`, `$columnSpan = 'full'`, `$sort = 1`, `getViewData()` з календарем) і шаблон `app/Containers/AppSection/Vacancy/UI/WEB/Views/filament/widgets/application-activity.blade.php`: секція з заголовком, підсумком і легендою, сітка клітинок з `data-level` і `title`, підписи місяців і днів, `fi-sr-only` альтернатива (design, рішення 4)
- [x] 3.3 Створити `app/Containers/AppSection/Vacancy/UI/WEB/Assets/css/application-activity.css` (кольори рівнів через `--primary-*` / `--gray-*` для обох тем, сітка, легенда, горизонтальна прокрутка з `direction: rtl`, design, рішення 5), зареєструвати його в `VacancyServiceProvider` через `Css::make('application-activity', ...)` і виконати `docker compose exec app php artisan filament:assets`. Перевірка: файл зʼявився в `public/css/app/application-activity.css`
- [x] 3.4 Написати `app/Containers/AppSection/Vacancy/Tests/Functional/Filament/Widgets/ApplicationActivityWidgetTest.php` (`actingAs` у `setUp()`, віджет через `Livewire::test(ApplicationActivityWidget::class)`):
  - без відгуків видно «0 відгуків за останній рік» і жодної клітинки з рівнем вище 0;
  - з копією, надісланою 10.12.2026 (`travelTo` 12.12.2026), видно «1 відгук за останній рік», клітинку з `title="1 відгук · 10 груд. 2026"` і текстову альтернативу «10 груд. 2026: 1 відгук»;
  - відгук іншого користувача не показано;
  - `GET /admin` відповідає 200 і містить «Активність відгуків».

  Перевірка: `DB_DATABASE=hunt-board_testing vendor/bin/phpunit --filter ApplicationActivityWidgetTest` зелений

## 4. Перевірка якості

- [x] 4.1 Запустити `composer fixer`, `vendor/bin/phpstan analyse` і `DB_DATABASE=hunt-board_testing vendor/bin/phpunit app/Containers/AppSection/Vacancy`: без помилок, тести зелені
- [x] 4.2 Відкрити дашборд у браузері:
  - карта з 53 колонок і підписами місяців та днів показується;
  - підказка над клітинкою показує «N відгуків · дата»;
  - кольори рівнів у легенді й на карті збігаються у світлій і темній темах;
  - при ширині 375 px карта прокручується, і поточний тиждень видно без прокрутки.

## Workflow follow-up

- Після проходження тестів і перевірки — `openspec archive add-application-activity-heatmap`.
