# Design

## Context

PDF будує `Tasks/BuildResumeDocumentTask` у value-обʼєкти `Values/Pdf/*`, а `UI/WEB/Views/pdf/classic.blade.php` підключає секції з `pdf/sections/*`. Для описів освіти й проєктів уже є готовий шлях форматованого тексту: у формі `RichEditor` з обмеженим тулбаром і `fileAttachments(false)` (`Schemas/ResumeEducationsRepeater`), а приватний метод `html()` у задачі рендерить їх через `RichContentRenderer` і повертає `null` для вмісту без тексту. Шаблон виводить результат через `{!! !!}`. Секція навичок у PDF це `table.skills` із класами `skills__category` (жирний, nowrap, ширина 1%) і `skills__stack`. Мови зараз виводяться як `ul.languages` з одним рядком `line` на запис. Мотивацію див. у proposal.md, розділ «Why».

## Goals / Non-Goals

**Goals:**
- Повторно використати шлях `RichEditor` → `html()` → `{!! !!}` для короткого опису, без нового коду рендерингу.
- Дати мовам і навичкам одні й ті самі стилі, щоб секції не розходилися надалі.

**Non-Goals:**
- Конвертація або міграція наявних коротких описів, збережених звичайним текстом.
- Зміни схеми БД чи збереження (`CreateResumeTask`, `UpdateResumeTask` вже приймають `summary`).

## Decisions

### 1. Короткий опис через наявний `html()`
- `Schemas/ResumeForm`: `Textarea::make('summary')` замінюється на `RichEditor::make('summary')` з тими самими `toolbarButtons` і `fileAttachments(false)`, що й в описі освіти, та `columnSpanFull()`. Підпис «Короткий опис» не змінюється.
- `Values/Pdf/ResumeDocument`: поле `summary` перейменовується на `summaryHtml`, за аналогією з `descriptionHtml` в освіті й проєктах. Так з назви видно, що це HTML, який виводиться без екранування.
- `BuildResumeDocumentTask::run()` передає `summaryHtml: $this->html($resume->summary)`.
- `sections/summary.blade.php`: `{!! $resume->summaryHtml !!}` замість `{{ $resume->summary }}`.
- `styles.blade.php`: з `.summary` прибирається `white-space: pre-line`, бо в HTML це додало б зайві відступи між тегами. `.summary` додається до селекторів `p`, `ul`/`ol`, `li`, `li p` поряд із `.card__description`, щоб абзаци й списки мали однакові відступи.

Альтернатива: окремий метод рендерингу для summary з `nl2br` для старого plain text. Її відкинуто за рішенням користувача: старих резюме небагато, і їх легко перезберегти.

### 2. Картка резюме: `->html()` на колонці
`Tables/ResumesTable`: `TextColumn::make('summary')` отримує `->html()`, тож Filament показує вміст як HTML і очищає його своїм санітайзером. `->wrap()` лишається.

Альтернатива: `->formatStateUsing(strip_tags)` з `->limit()`. Її відкинуто, бо специфікація вимагає повний опис, а показ форматування на картці нічого не коштує.

### 3. Спільний стиль таблиці для навичок і мов
- `styles.blade.php`: класи `.skills`, `.skills tr`, `.skills__category`, `.skills__stack` перейменовуються на нейтральні `.pairs`, `.pairs tr`, `.pairs__label`, `.pairs__value`. `ul.languages` і його стилі видаляються.
- `sections/skills.blade.php` використовує нові класи без зміни розмітки.
- `sections/languages.blade.php` стає `table.pairs`: `<th class="pairs__label" scope="row">{{ language }}:</th><td class="pairs__value">{{ level }}</td>`.

Альтернатива: окремі класи `.languages*`, що копіюють стилі навичок. Її відкинуто, бо дві копії однакового CSS розійдуться під час наступної правки.

### 4. `ResumeDocumentLanguage` з двома полями
`Values/Pdf/ResumeDocumentLanguage(string $language, string $level)`, де `$level` не може бути `null`. `BuildResumeDocumentTask::languages()` обчислює рівень за тим самим правилом (`filled(level_label) ?? level?->pdfLabel($locale)`) і пропускає запис через `continue`, якщо рівень `null`, так само як невидимі записи. Секцію мов приховує вже наявна перевірка `[] !== $resume->languages` у шаблоні.

Альтернатива: лишити `line` і розбирати рядок у шаблоні. Її відкинуто, бо розбір тексту за дужками крихкий, а приховування без рівня має жити в задачі, а не в шаблоні.

## Risks / Trade-offs

- [Наявний plain-text `summary` з `\n` рендериться одним абзацом: переноси рядків зливаються] → Прийнято свідомо. Користувач відкриває вкладку «Загальне», редактор показує текст, а після збереження опис стає HTML.
- [Мови без рівня зникають із PDF без попередження в UI] → Прийнято за рішенням користувача. Форма мов не змінюється. Підказку в UI можна додати окремою зміною, якщо знадобиться.
- [Перейменування `summary` → `summaryHtml` і `line` → `language`/`level` ламає наявні тести] → Тести оновлюються в межах цієї зміни (див. tasks.md).
