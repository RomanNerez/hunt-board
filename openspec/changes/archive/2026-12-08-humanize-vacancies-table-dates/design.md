# Design

## Context

`VacanciesTable` (контейнер Vacancy) показує `applied_at` через `->date('d.m.Y')` і `created_at` через `->dateTime('d.m.Y H:i')`. `applied_at` — не колонка, а агрегат `withMin('vacancy_resume.sent_at')` зі скоупу `withAppliedAt`, приведений кастом `date` у моделі `Vacancy`. Після архівованої зміни `humanize-vacancy-resume-sent-date` `sent_at` має тип `timestamp`, а відносний формат уже реалізований у `ResumesTable::dateForHumans()` (контейнер Resume).

Вимоги — у `specs/vacancies/spec.md`.

## Goals / Non-Goals

**Goals:**
- Той самий вигляд дат, що й на картках резюме: відносний текст і `d.m.Y H:i` у підказці.

**Non-Goals:**
- Зміна інфолиста вакансії, сортування чи фільтрів.

## Decisions

### 1. Перевикористати `ResumesTable::dateForHumans()`
`VacancyResumesTable` у тому ж контейнері вже викликає `ResumesTable::dateForHumans()`, тож `VacanciesTable` робить так само: `->formatStateUsing(static fn (CarbonInterface $state): string => ResumesTable::dateForHumans($state))` і `->tooltip(static fn (CarbonInterface|null $state): string|null => $state?->format('d.m.Y H:i'))` для обох колонок. Плейсхолдер «—» для порожньої дати відгуку лишається (`formatStateUsing` не викликається для `null`).

Альтернатива — перенести хелпер у `app/Ship`: три споживачі вже є, але всі вони — таблиці, що працюють поруч із резюме; перенесення — окремий рефакторинг поза межами зміни.

### 2. Каст `applied_at` → `datetime`
Каст `date` обрізає час найранішого надсилання, і відлік ішов би від півночі. `datetime` зберігає час; `appliedAtFor()` (інфолист) не залежить від касту й далі повертає початок дня.

## Risks / Trade-offs

- [Часовий пояс `UTC`] → як і на картках резюме, час у підказці — в `APP_TIMEZONE`.
- [Колонка «Створено» прихована за замовчуванням] → поведінка перемикача не змінюється.
