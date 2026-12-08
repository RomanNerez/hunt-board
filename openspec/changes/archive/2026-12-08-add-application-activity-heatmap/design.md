## Context

- Дашборд — стандартна `Filament\Pages\Dashboard`, зареєстрована в `AdminPanelProvider` разом з `AccountWidget` (`$sort = -3`) і `FilamentInfoWidget` (`$sort = -2`). `discoverContainerComponents()` уже реєструє віджети з `app/Containers/*/*/UI/Filament/Widgets`, тож новий віджет потрапить на дашборд без змін у провайдері.
- Дата відгуку вакансії обчислюється з `vacancy_resume.sent_at` (тип `date`) копій резюме поточного користувача (`resumes.user_id`) як `min(sent_at)` (`Vacancy::appliedAtFor()`, `scopeWithAppliedAt()`). Вакансії спільні, резюме мають власника.
- Filament `ChartWidget` малює Chart.js зі свого бандла. Плагін `chartjs-chart-matrix` з окремої збірки до нього не підключити: реєстр Chart.js визначає тип компонента через `isPrototypeOf` щодо **власного** `DatasetController`, тож контролер, успадкований від іншої копії Chart.js, реєструється як плагін, і графік падає з `"matrix" is not a registered controller` (перевірено на двох екземплярах `chart.js` 4.5.1).
- Шаблони контейнерів лежать у `UI/WEB/Views` і доступні як `appSection@<container>::...` (наприклад, `appSection@status::badge`).
- Кастомні стилі в проєкті — звичайний CSS у `UI/WEB/Assets/css/` контейнера, зареєстрований через `FilamentAsset::register([Css::make(...)])` у сервіс-провайдері. Окремої Filament-теми з Tailwind-збіркою немає. Filament виставляє палітру панелі як CSS-змінні `--primary-50` … `--primary-950` і `--gray-*`.
- `app.timezone` = `UTC`; `sent_at` зберігається як дата без часу.

## Goals / Non-Goals

**Goals:**
- Один агрегатний запит на рендер віджета, без N+1.
- Логіку побудови сітки (межі періоду, тижні, рівні, підписи, тексти) винести в чистий PHP-клас, який можна перевірити unit-тестом без БД і браузера.
- Жодних нових npm-залежностей і JS: карта — це HTML і CSS, тому працює без `npm run build`.

**Non-Goals:**
- Кешування агрегату: обсяг даних малий (сотні рядків на рік).
- Live-оновлення віджета.
- Власна Filament-тема з Tailwind.
- Кастомні спливні підказки: вистачає нативного `title`.

## Decisions

### 1. Віджет живе в контейнері `Vacancy`
`app/Containers/AppSection/Vacancy/UI/Filament/Widgets/ApplicationActivityWidget.php`.
- Чому `Vacancy`: «відгук на вакансію» — поняття цього контейнера, і саме тут живе `appliedAtFor()`. `Resume` лише зберігає `sent_at`.
- Альтернатива — окремий контейнер `Dashboard`: для одного віджета це зайва структура.

### 2. Дані: Task `GetApplicationCountsByDayTask`
`app/Containers/AppSection/Vacancy/Tasks/GetApplicationCountsByDayTask.php`, `run(int $userId, CarbonImmutable $from, CarbonImmutable $to): array<string, int>` (ключ `Y-m-d`). Запит:

```sql
select applied_on, count(*) from (
  select vr.vacancy_id, min(vr.sent_at) as applied_on
  from vacancy_resume vr join resumes r on r.id = vr.resume_id
  where r.user_id = ? and vr.sent_at is not null
  group by vr.vacancy_id
) t where applied_on between ? and ? group by applied_on
```

Його будують через query builder (`DB::query()->fromSub(...)`), а не сирим SQL.
- Чому підзапит з `min` по вакансії, а не `count` копій з `sent_at`: так кількість збігається з «Датою відгуку» вакансії навіть для старих даних з кількома надісланими копіями.
- Чому фільтр періоду ззовні підзапиту: відгук, зроблений до початку періоду, не повинен «переїхати» в період через пізнішу повторну копію.
- Чому Task, а не метод моделі: це агрегат по кількох таблицях, не повʼязаний з одним записом `Vacancy`. Віджет викликає Task через `app(...)`, бо читання з Filament напряму дозволено AGENTS.md.
- Альтернатива — `Vacancy::query()->withAppliedAt()` з групуванням у PHP: тягне всі вакансії замість агрегату.

### 3. Побудова сітки: клас `ApplicationActivityCalendar`
`app/Containers/AppSection/Vacancy/UI/Filament/Widgets/Support/ApplicationActivityCalendar.php` — чистий клас без БД. На вхід `CarbonImmutable $today` і `array<string, int> $counts`, на вихід:
- `periodStart(CarbonImmutable $today)` (статичний, щоб віджет знав межу запиту до побудови календаря) і `from()`: понеділок поточного тижня мінус 52 тижні; `to()`: `$today`;
- `points(): list<array{x: int, y: int, v: int, l: int, t: string}>`: точка на кожен день періоду до `$today` включно, де `x` — індекс тижня 0–52, `y` — день тижня 0–6 (Пн–Нд), `v` — кількість, `l` — рівень, `t` — текст тултіпа;
- `monthLabels(): array<int, string>`: індекс колонки → «Груд.», для першого тижня, що містить перше число місяця. Перша колонка отримує підпис свого місяця лише тоді, коли до наступного підпису принаймні 2 колонки, щоб підписи не накладалися;
- `total(): int`, `level(int $count): int` = `0` або `min(4, (int) ceil(4 * $count / $max))`;
- `pluralizeApplications(int $count): string`: «Немає відгуків» для 0, далі українське правило — `n % 10 == 1 && n % 100 != 11` → «відгук», `n % 10` у 2–4 і `n % 100` не в 12–14 → «відгуки», інакше «відгуків». `trans_choice` з діапазонами на кшталт `[2,4]` не покриває 21, 22, 111, а lang-файлів для цього в проєкті немає;
- `summary(): string` («42 відгуки за останній рік»), `activeDays(): list<string>` («10 груд. 2026: 1 відгук», хронологічно).

Дата форматується як `j` + скорочення місяця + `Y`, де скорочення береться з власного списку класу («січ.», «лют.», …, «груд.»): Carbon для `uk` дає «гру» без крапки, а специфікація вимагає «груд.». Підпис колонки — те саме скорочення з великої літери (`mb_ucfirst`). `$today` = `CarbonImmutable::today()` у часовому поясі застосунку; у тестах час фіксується `$this->travelTo(...)`.
- Чому окремий клас: правила меж і рівнів — головна ризикова логіка, і її простіше перевірити unit-тестом на фіксованій даті. Тексти підказок готуються в PHP, тож шаблон лише виводить `t` в атрибут `title`.

### 4. Рендер: власний Blade-віджет з CSS Grid
`final class ApplicationActivityWidget extends Filament\Widgets\Widget`:
- `$view = 'appSection@vacancy::filament.widgets.application-activity'` (файл `UI/WEB/Views/filament/widgets/application-activity.blade.php`), `$columnSpan = 'full'`, `$sort = 1`, `$isLazyLoaded = false` (запит дешевий, тож карта рендериться разом зі сторінкою без плейсхолдера);
- `getViewData()` повертає `['calendar' => ApplicationActivityCalendar]`, побудований з `GetApplicationCountsByDayTask` для `Auth::id()` за період від `ApplicationActivityCalendar::periodStart($today)` до `CarbonImmutable::today()`.

Шаблон: `<x-filament-widgets::widget>` з `<x-filament::section>`, де `heading` — «Активність відгуків», `description` — `summary()`, а легенда «Менше ▢▢▢▢▢ Більше» — у слоті `afterHeader`. Під шапкою:
- сітка `.hb-activity-grid` (`display: grid`, перша колонка й перший рядок — під підписи, далі `repeat(53, 12px)` × `repeat(7, 12px)`, `gap: 3px`); кожна клітинка — `<span class="hb-activity-cell" data-level="{{ l }}" title="{{ t }}">` з інлайн-`grid-column: x + 2; grid-row: y + 2`, тож дні після сьогодні просто не мають клітинок;
- підписи місяців з `monthLabels()` у першому рядку над своєю колонкою, підписи «Пн», «Ср», «Пт» у першій колонці рядків 2, 4, 6;
- сітка має `aria-hidden="true"`, а поруч — блок `fi-sr-only` з `summary()` і списком `activeDays()`.
- Чому не `ChartWidget`: див. Context — `chartjs-chart-matrix` не реєструється в Chart.js бандла Filament, а запасний варіант (перезбирати Alpine-компонент графіка Filament із власним Chart.js) додає дві залежності й прив'язку до внутрішніх файлів Filament. Користувач обрав простий HTML.
- Чому `title`, а не власні підказки: нуль JS, доступно з клавіатури через текстову альтернативу; на дотикових екранах підказки немає — прийнятно.

### 5. CSS
`app/Containers/AppSection/Vacancy/UI/WEB/Assets/css/application-activity.css`, зареєстрований у `VacancyServiceProvider` через `Css::make('application-activity', ...)`:
- кольори рівнів — лише в CSS через змінні палітри панелі: світла тема `0 → --gray-100`, `1 → --primary-200`, `2 → --primary-400`, `3 → --primary-600`, `4 → --primary-800`; темна (`.dark`) `0 → --gray-800`, `1 → --primary-900`, `2 → --primary-700`, `3 → --primary-500`, `4 → --primary-300`. Легенда використовує ті самі класи `.hb-activity-cell[data-level]`, тож кольори легенди й карти збігаються автоматично, а перемикання теми не потребує перемальовування;
- горизонтальна прокрутка: `.hb-activity-scroll { overflow-x: auto; direction: rtl; }`, а сітка — `direction: ltr; width: max-content; margin-right: auto`. Клітинки мають фіксований розмір і не стискаються; `rtl` ставить початкову прокрутку на найновіші тижні, а `margin-right: auto` притискає сітку ліворуч, коли місця досить.

## Risks / Trade-offs

- [Часовий пояс] `today()` рахується в UTC, тож пізно ввечері за київським часом останньою клітинкою ще може бути вчорашній день → прийнятно. Виправлення — `APP_TIMEZONE=Europe/Kyiv`, поза цією зміною.
- [Рівні відносно максимуму] Один «вибуховий» день робить решту блідими → так само поводиться GitHub.
- [`direction: rtl` для прокрутки] Нестандартний прийом → якщо заважатиме, замінити на `x-init="$el.scrollLeft = $el.scrollWidth"`.
- [Нативний `title`] З'являється із затримкою й не працює на дотикових екранах → дані дублює текстова альтернатива; власні підказки — окрема зміна.
- [~370 елементів у DOM] Незначно для однієї сторінки.

## Migration Plan

Міграцій немає. Під час деплою: `php artisan filament:assets`. Відкат — видалити віджет, шаблон, CSS і його реєстрацію.
