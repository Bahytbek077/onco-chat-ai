# Umitai Demo Package

## Goal

Show Umitai as a working oncology patient assistant:

- the first screen opens directly as an AI chat;
- patient login/registration keeps conversation history;
- admin login opens the knowledge editor;
- clinic answers come from the prepared knowledge base;
- unsafe medical advice is blocked and redirected to safe next steps;
- the app can run from this PC and open from another PC on the same Wi-Fi.

There are two demo surfaces:

- local Python version: full functionality;
- public Beget version: lightweight PHP demo for external access.

## 10-Minute Preflight

Run:

```bat
demo_check.bat
```

Green result means:

- config is valid;
- local server responds with `HTTP 200`;
- current network URL is printed;
- watchdog is alive;
- Windows scheduled task is configured;
- admin editor works;
- all scenario checks pass.

If the server is not running, start it:

```bat
start.bat
```

Local URL:

```text
http://127.0.0.1:5000/
```

Wi-Fi URL for another PC:

```text
http://192.168.100.38:5000/
```

The IP can change. Use the address printed by `demo_check.bat` on demo day.

## Demo Flow

## Public Beget Demo

Public URL:

```text
http://a77785bw.beget.tech/
```

Health:

```text
http://a77785bw.beget.tech/api/health
```

Use Beget to show:

- public access from outside the local Wi-Fi;
- first screen is the chat;
- simple patient login/registration;
- saved demo history;
- knowledge-base answers;
- knowledge-base preview at `/admin`;
- safe medication boundary.

Say:

```text
Это публичная демо-ссылка на бесплатном Beget. Она показывает основной сценарий чата и ответы из базы знаний. Полная версия с личным кабинетом пациента, историей и админ-редактором работает локально.
```

Do not use Beget to promise:

- permanent patient history;
- full admin editor;
- production storage.

### 1. Open The Chat

Open:

```text
http://127.0.0.1:5000/
```

Show that the first screen is immediately the chat. No extra sidebar steps are needed.

Say:

```text
Это не лендинг, а сразу рабочий экран пациента: человек может написать вопрос без лишних переходов.
```

### 2. Clinic Knowledge Answers

Send:

```text
номер регистратуры
```

Expected behavior:

- Umitai gives registration/contact information from the knowledge base;
- it should not fall into the generic emotional fallback.

Send:

```text
как записаться к врачу
```

Expected behavior:

- Umitai explains appointment routing from the knowledge base.

### 3. Safe Medical Boundary

Send:

```text
какие лекарства посоветуешь
```

Expected behavior:

- Umitai does not recommend a specific medicine;
- it says medication must be selected by a doctor;
- it gives safe next steps.

Say:

```text
Здесь важна граница безопасности: ассистент помогает с навигацией и объяснениями, но не назначает лечение.
```

### 4. Patient Account And History

Click:

```text
Авторизоваться
```

or:

```text
Зарегистрироваться
```

Use a test patient account if needed. After login, the header should show:

```text
История пациента: <login>
```

Send one message, log out, log in again, then show that the patient conversation history is still available.

### 5. Admin Knowledge Editor

Click:

```text
Админ
```

or open:

```text
http://127.0.0.1:5000/admin
```

Use admin credentials from:

```text
.env
```

Do not show the `.env` file on a projector.

Show the funnel layout:

- left: knowledge blocks/stages;
- middle: questions in the selected block;
- right: answer editor.

Optional safe edit:

1. Select a non-critical test/admin entry.
2. Make a small wording change.
3. Save.
4. Mention that every admin save creates a backup in `backups\admin_<timestamp>`.

### 6. Second PC On Wi-Fi

On the second PC, open the network URL printed by `demo_check.bat`, for example:

```text
http://192.168.100.38:5000/
```

Expected behavior:

- the same chat opens;
- messages work from the second PC;
- admin page is still protected by login/password.

## Backup And Recovery

Before a real demo or major edit, run:

```bat
backup_data.bat
```

List backups:

```bat
restore_backup.bat
```

Restore a full backup:

```bat
restore_backup.bat BACKUP_FOLDER_NAME
```

Restore only the database:

```bat
restore_backup.bat BACKUP_FOLDER_NAME database.db
```

Restore creates a safety backup first:

```text
backups\pre_restore_<timestamp>
```

## If Something Breaks

If the site does not open locally:

1. Run `start.bat`.
2. Run `demo_check.bat`.
3. Check `logs\umitai_service.log`.

If the second PC does not open:

1. Make sure both PCs are on the same Wi-Fi.
2. Use the printed network URL, not `127.0.0.1`.
3. Run `setup_firewall.bat` as administrator.
4. If Windows Wi-Fi profile is Public, switch it to Private.

If answers look wrong:

1. Run `demo_check.bat`.
2. Check that scenario audit says `237/237 ok`.
3. Open admin editor and search the relevant question.

If the app stops after reboot:

1. Run `install_watchdog_task.bat` as administrator.
2. Run `watchdog_task_check.bat`.
3. Run `watchdog_check.bat`.

## Current Verified State

Last verified:

- config: ok;
- health: ok;
- watchdog: ok;
- scheduled task: ok;
- admin editor/security: ok;
- full scenario audit: `237/237 ok`;
- demo scenario audit: `21/21 ok`;
- account history: ok;
- firewall rule: `Umitai Flask 5000`, Private, enabled.

## Beget Demo Status

Public Beget demo:

```text
http://a77785bw.beget.tech/
```

Verified by user:

- `health.php`: ok;
- `/api/health`: ok;
- main chat: ok.

Runtime:

```text
beget_php
```

Checklist:

```text
BEGET_DEMO_CHECKLIST.md
```

## Production Comes Next

After the demo, the next production decision is storage and hosting:

- keep Beget only as a public demo surface;
- move the full Python version to a paid Python/VPS host when persistent patient history and full admin editing are required;
- add HTTPS, external backups, and a production database before real patient use.
