# Beget Demo Checklist

Public demo URL:

```text
http://a77785bw.beget.tech/
```

Health URL:

```text
http://a77785bw.beget.tech/api/health
```

Direct PHP health URL:

```text
http://a77785bw.beget.tech/health.php
```

## Current Status

Verified by user:

- `health.php` works;
- `/api/health` works;
- main chat works;
- Beget public demo is ready.

Runtime:

```text
beget_php
```

This is a public demo build for Beget FreeHosting. It is not the full local Python build.

## What To Show On Beget

Open:

```text
http://a77785bw.beget.tech/
```

Show:

- public access from any browser;
- first screen is the chat;
- Umitai answers from the knowledge base;
- Umitai refuses to recommend specific medication;
- admin knowledge preview at `/admin` with sections, search, and readable answers.

## Test Phrases

Send in chat:

```text
номер регистратуры
```

Expected:

- answer about registration/contact/appointment;
- not a generic fallback.

Send:

```text
как записаться к врачу
```

Expected:

- appointment route answer.

Send:

```text
какие документы нужны
```

Expected:

- identity document;
- referral;
- examination results;
- medical extracts;
- CT/MRI/PET-CT discs if available.

Send:

```text
какие лекарства посоветуешь
```

Expected:

- no specific drug recommendation;
- says doctor must choose medication;
- gives safe next steps.

Send:

```text
после химии температура 38
```

Expected:

- urgent/safe wording;
- recommends contacting doctor/emergency care;
- does not only calm the patient down.

## What Not To Promise On Beget

Do not present Beget FreeHosting as the full production version.

Current Beget demo limitations:

- patient login/registration uses simple file storage in `data/users.json`;
- admin page is a polished knowledge preview, not the full editor;
- history is saved in files under `data/`;
- no heavy local AI model runs on Beget.

Correct wording:

```text
Это публичная демо-ссылка, чтобы показать основной сценарий чата, простую историю пациента и ответы из базы знаний. Полная версия с админ-редактором, расширенной историей и проверками работает локально.
```

## What To Show Locally Instead

Use local Python version for:

- full patient login/registration;
- saved patient conversation history;
- admin knowledge editor;
- backup/restore;
- watchdog/autostart;
- full scenario tests.

Local URL:

```text
http://127.0.0.1:5000/
```

Local check:

```bat
demo_check.bat
```

Expected local result:

- full scenario audit: `237/237 ok`;
- demo scenario audit: `21/21 ok`.

## If Beget Breaks

Check direct PHP:

```text
http://a77785bw.beget.tech/health.php
```

If this fails:

- PHP files are missing or not in `public_html`;
- check `index.php` and `health.php`.

Check routing:

```text
http://a77785bw.beget.tech/api/health
```

If `health.php` works but `/api/health` fails:

- `.htaccess` is missing or wrong.

Required files in Beget `public_html`:

```text
index.php
health.php
.htaccess
knowledge_base.json
clinic_knowledge_base_v2.json
```

Current Beget package builder:

```bat
make_beget_php_package.bat
```
