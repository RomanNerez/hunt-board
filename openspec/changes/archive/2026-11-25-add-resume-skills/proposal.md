# Proposal

## Why

Резюме вже має посилання, досвід, освіту й мови, але не має окремого блоку навичок. Без нього стек кандидата видно лише розкиданим по проєктах досвіду, а рекрутер шукає саме короткий згрупований перелік технологій на кшталт «Backend: PHP, Laravel».

## What Changes

- Резюме отримує впорядкований список груп навичок (`resume_skills`). Група має необовʼязкову категорію («Backend», «Бази даних», «DevOps», «Soft skills»), упорядкований набір технологій із довідника `Stack` і перемикач видимості.
- Нова вкладка «Навички» між «Посилання» і «Досвід» з повторюваним списком груп: додавання, видалення, перетягування, вибір і створення технологій з поля. Збереження вкладки повністю замінює список атомарно, як в інших розділах.
- PDF отримує секцію навичок одразу після короткого опису: кожна видима група одним рядком «Категорія: Технологія, Технологія». Група без категорії показується лише списком технологій.
- Нова міграція `create_resume_skills_table`.

Не входить у зміну:

- Імпорт або повʼязування з групами навичок профілю (`ProfileSkillGroup` у контейнері `Profile`).
- Рівні володіння, роки досвіду чи інші атрибути окремої технології в групі.
- Довідник категорій. Категорія лишається вільним текстом.
- Зміни контейнера `Stack` і інших розділів резюме.

## Capabilities

### New Capabilities
- `resume-skills`: групи навичок резюме, тобто поля, валідація, технології з довідника, порядок, видимість і редагування у вкладці «Навички».

### Modified Capabilities
- `resume-form-tabs`: у рядку вкладок зʼявляється «Навички» між «Посилання» і «Досвід».
- `resume-preview`: PDF містить секцію видимих навичок після короткого опису.

## Impact

- Контейнер `app/Containers/AppSection/Resume`:
  - `Data/Migrations` (нова `create_resume_skills_table`), `Models` (новий `ResumeSkill`, звʼязок `skills()` у `Resume`), `Data/Factories`, `Data/Repositories`;
  - `Tasks` (новий `ReplaceResumeSkillsTask`, зміни `DeleteResumeTask` і `FindUserResumeTask`, `BuildResumeDocumentTask`), `Actions/CreateResumeAction`, `Actions/UpdateResumeAction`;
  - `UI/Filament/Resources/Resumes` (нова сторінка `Pages/EditResumeSkills`, схема `Schemas/ResumeSkillsRepeater`, `ResumeResource`);
  - `Values/Pdf` (новий `ResumeDocumentSkill`, зміни `ResumeDocument`), `UI/WEB/Views/pdf` (нова секція `skills`), `Languages/{uk,en}/pdf.php`;
  - тести в `Tests/Unit` і `Tests/Functional`.
- Контейнер `app/Containers/AppSection/Stack`: використовується без змін (`HasStacks`, `stackables`, `SyncStacksTask`, `StackSelect`).
- Нова таблиця потребує лише `migrate`, наявні дані не змінюються.
