# Proposal

## Why

Секція мов у PDF зараз виглядає як маркований список «English (B2 Upper-Intermediate)», а навички над нею показані таблицею «Категорія: значення». Через це сусідні секції мають різний стиль. Короткий опис резюме можна ввести лише звичайним текстом, тому в ньому не виділиш жирним важливе й не зробиш список, хоча в описах освіти й проєктів це вже можна.

## What Changes

- Секція «Мови» в PDF стає таблицею в стилі навичок: назва мови жирним із двокрапкою зліва, рівень справа.
- Мова без рівня й без власного підпису рівня більше не потрапляє в PDF.
- Поле «Короткий опис» (`summary`) на вкладці «Загальне» стає `RichEditor` з тим самим набором кнопок, що й опис освіти: жирний, курсив, посилання, маркований і нумерований списки, скасувати й повторити. Вкладення файлів вимкнено.
- PDF рендерить короткий опис як HTML через `RichContentRenderer`, так само як описи освіти й проєктів.
- Картка резюме в списку показує короткий опис як відформатований HTML, а не сирі теги.

Не входить у зміну:

- Міграція наявних коротких описів, збережених звичайним текстом. Вони рендеряться як є, і переноси рядків у них можуть злитися.
- Зміни форми чи валідації мов, порядок секцій PDF, короткий опис у профілі (`UserProfile::summary` контейнера `Profile`).
- Зміна стилю інших секцій PDF.

## Capabilities

### New Capabilities

### Modified Capabilities
- `resumes`: короткий опис стає форматованим текстом, а картка в списку показує його відформатованим.
- `resume-preview`: короткий опис у PDF рендериться як HTML, мови показуються таблицею «Мова: рівень», а мови без рівня приховуються.

## Impact

- Контейнер `app/Containers/AppSection/Resume`:
  - `UI/Filament/Resources/Resumes/Schemas/ResumeForm.php` (`Textarea` замінюється на `RichEditor`), `UI/Filament/Resources/Resumes/Tables/ResumesTable.php` (колонка `summary` з `->html()`);
  - `Tasks/BuildResumeDocumentTask.php`, `Values/Pdf/ResumeDocument.php` (`summary` стає `summaryHtml`), `Values/Pdf/ResumeDocumentLanguage.php` (`line` замінюється на `language` + `level`);
  - `UI/WEB/Views/pdf/sections/{summary,languages,skills,styles}.blade.php`;
  - тести в `Tests/Unit/Tasks/BuildResumeDocumentTaskTest.php` і `Tests/Functional/UI/WEB/Views/ClassicResumePdfTemplateTest.php`.
- Схема БД не змінюється: колонка `summary` уже має тип `text`.
