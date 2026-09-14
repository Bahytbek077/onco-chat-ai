# Beget FreeHosting: Публичная Demo-Версия

Фактический рабочий вариант на Beget:

```text
PHP demo
```

Публичная ссылка:

```text
http://a77785bw.beget.tech/
```

Health:

```text
http://a77785bw.beget.tech/api/health
```

## Почему PHP, А Не Python

На бесплатном Beget Python/Passenger начал запускаться, но падал без доступного SSH и нормальных логов. Поэтому для публичного демо сделан надежный PHP-адаптер.

Он показывает:

- публичный чат;
- простой вход и регистрацию пациента;
- историю пациента в файловом хранилище;
- ответы из `knowledge_base.json` и `clinic_knowledge_base_v2.json`;
- безопасную границу по лекарствам;
- аккуратную страницу `/admin` для просмотра базы знаний по разделам и поиска.

Полная Python-версия остается локально:

```text
http://127.0.0.1:5000/
```

В ней есть:

- полноценная авторизация пациента;
- история пациента;
- админ-редактор;
- backup/restore;
- watchdog;
- сценарные проверки.

## Как Обновить Beget Demo

На Windows собери новый PHP-архив:

```bat
C:\umitai\make_beget_php_package.bat
```

Он создаст zip в:

```text
C:\umitai\dist
```

Название будет примерно:

```text
umitai_beget_php_YYYYMMDD_HHMMSS.zip
```

Внутри архива:

```text
index.php
health.php
.htaccess
knowledge_base.json
clinic_knowledge_base_v2.json
```

## Как Загрузить На Beget

В панели Beget открой файловый менеджер.

Перейди в:

```text
/a77785bw.beget.tech/public_html
```

Загрузи свежий архив `umitai_beget_php_...zip`.

Распакуй архив прямо в `public_html` с заменой файлов.

После распаковки в `public_html` должны быть:

```text
index.php
health.php
.htaccess
knowledge_base.json
clinic_knowledge_base_v2.json
```

При первом входе/регистрации сайт сам создаст папку:

```text
data
```

В ней будут храниться demo-пользователи и история сообщений.

Старые Python/Passenger-файлы для Beget demo не нужны:

```text
passenger_wsgi.py
vendor
```

## Как Проверить

Открой:

```text
http://a77785bw.beget.tech/health.php
```

Должно быть:

```json
{"success":true,"service":"umitai","runtime":"beget_php_direct"}
```

Потом:

```text
http://a77785bw.beget.tech/api/health
```

Должно быть:

```json
{"success":true,"service":"umitai","runtime":"beget_php"}
```

Потом:

```text
http://a77785bw.beget.tech/
```

Должен открыться чат.

## Что Говорить На Демо

Правильная формулировка:

```text
Это публичная demo-ссылка на бесплатном Beget. Она показывает основной сценарий чата и ответы из базы знаний. Полная версия с личным кабинетом пациента, историей и админ-редактором работает локально.
```

Не обещать, что Beget FreeHosting - это полноценная production-инфраструктура.

## Если Что-То Сломалось

Если `health.php` не работает:

- проверь, что `health.php` лежит в `public_html`;
- проверь, что архив распакован не во вложенную папку.

Если `health.php` работает, но `/api/health` не работает:

- проверь файл `.htaccess`;
- распакуй архив заново с заменой.

Если чат открылся, но ответы странные:

- обнови `knowledge_base.json`;
- обнови `clinic_knowledge_base_v2.json`;
- собери новый архив через `make_beget_php_package.bat`;
- загрузи и распакуй на Beget.
