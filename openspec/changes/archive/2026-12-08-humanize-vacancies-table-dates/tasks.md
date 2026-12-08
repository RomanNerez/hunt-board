# Tasks

## 1. Відносні дати в таблиці вакансій

- [x] 1.1 У `Vacancy` змінити каст `applied_at` з `date` на `datetime`
- [x] 1.2 У `VacanciesTable` колонки `applied_at` і `created_at` показують `ResumesTable::dateForHumans($state)` замість `date()` / `dateTime()` і мають `->tooltip()` з `d.m.Y H:i`; плейсхолдер «—» для порожньої дати відгуку лишається
- [x] 1.3 У `ListVacanciesTest` оновити `testTableShowsAppliedDateFromSentCopy` і додати тести сценаріїв «Відносна дата відгуку» та «Відносна дата створення»; прогнати тести контейнера Vacancy на `hunt-board_testing` — усі зелені

## 2. Перевірка якості

- [x] 2.1 Прогнати `vendor/bin/phpstan analyse` на змінених файлах без нових помилок
- [x] 2.2 Прогнати `composer fixer` і переконатися, що змінені файли не містять коментарів, а PHPDoc лишився лише з тегами
