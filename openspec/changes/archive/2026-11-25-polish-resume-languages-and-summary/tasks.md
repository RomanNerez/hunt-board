# Tasks

Тести запускати з `DB_DATABASE=hunt-board_testing`.

## 1. Короткий опис як форматований текст

- [x] 1.1 У `Schemas/ResumeForm` замінити `Textarea::make('summary')` на `RichEditor` з тулбаром і `fileAttachments(false)`, як в описі освіти. Перевірка: у `EditResumeTest` поле `summary` є, а збереження опису з `<strong>` і списком зберігає й відновлює цей HTML.
- [x] 1.2 У `Tables/ResumesTable` додати `->html()` до колонки `summary`. Перевірка: тест списку резюме бачить «Laravel» у картці, а екранованого `&lt;strong&gt;` там немає.
- [x] 1.3 Перейменувати `ResumeDocument::$summary` на `summaryHtml` і будувати його через `html()` у `BuildResumeDocumentTask`. Перевірка: `BuildResumeDocumentTaskTest` перевіряє HTML-рендеринг опису з жирним текстом, а для `''` і `<p></p>` очікує `null`.
- [x] 1.4 У `sections/summary.blade.php` виводити `{!! $resume->summaryHtml !!}`. У `styles.blade.php` прибрати `white-space: pre-line` з `.summary` і додати `.summary` до правил `p`/`ul`/`ol`/`li`/`li p` поряд із `.card__description`. Перевірка: `ClassicResumePdfTemplateTest` бачить у секції опису `<strong>` і `<ul>` без екранування.

## 2. Мови в стилі навичок

- [x] 2.1 Перейменувати класи `.skills*` на `.pairs`, `.pairs__label`, `.pairs__value` у `styles.blade.php` і `sections/skills.blade.php`, а стилі `.languages` видалити. Перевірка: оновлені перевірки класів у `ClassicResumePdfTemplateTest` для навичок проходять.
- [x] 2.2 Замінити в `Values/Pdf/ResumeDocumentLanguage` поле `line` на `language` і `level` (обидва `string`). У `BuildResumeDocumentTask::languages()` пропускати записи без рівня й підпису. Перевірка: `BuildResumeDocumentTaskTest` покриває власний підпис, рівень без підпису мовою резюме й відкинуту мову без рівня.
- [x] 2.3 Переписати `sections/languages.blade.php` на `table.pairs` з рядками «Мова:» | рівень. Перевірка: `ClassicResumePdfTemplateTest` бачить `pairs__label` «English:» і `pairs__value` «Fluent», немає `<ul class="languages">`, а при порожньому списку немає секції «Мови».

## 3. Перевірка

- [x] 3.1 Прогнати тести контейнера (`DB_DATABASE=hunt-board_testing vendor/bin/phpunit app/Containers/AppSection/Resume`), `vendor/bin/phpstan analyse` і `composer fixer`. Перевірка: тести зелені, нових помилок phpstan немає.
- [x] 3.2 Вручну: зберегти короткий опис із жирним текстом і списком, додати мову без рівня, відкрити вкладку «Перегляд». Перевірка: опис відформатований, мови показані таблицею як навички, мови без рівня немає.

## Workflow follow-up

- Після перевірки архівувати зміну через `openspec archive polish-resume-languages-and-summary`.
