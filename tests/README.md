# Email Guard — functional tests

[English](#english) · [Русский](#русский)

---

## English

Functional tests run against a live WordPress install: settings, the Postalon client, and registration / comment / email-change hooks.

### How to run

From the project root (Docker):

```bash
docker compose exec -T php php /var/www/html/wp-content/plugins/email-guard/tests/run.php
```

Requirements: running stack, database access. The runner activates Email Guard when it is inactive.

Exit code: `0` — all passed, `1` — failures.

Postalon answers are stubbed, except one live check of `mailinator.com` and `example.com`. Tests use the same database as the local site. Do not run them on production. Created users, posts, and comments are removed. Plugin settings are restored.

---

## Русский

Проверяют поведение плагина на живом WordPress: настройки, клиент Postalon и хуки регистрации, комментария и смены почты.

### Запуск

Из корня проекта (Docker):

```bash
docker compose exec -T php php /var/www/html/wp-content/plugins/email-guard/tests/run.php
```

Нужны поднятый стек и доступ к БД. Если плагин выключен, запуск его активирует.

Код выхода: `0` — все тесты зелёные, `1` — есть ошибки.

Ответы Postalon подменяются, кроме одной живой проверки `mailinator.com` и `example.com`. Тесты пишут в ту же базу, что и локальный сайт. На проде не запускать. Созданные пользователи, посты и комментарии удаляются. Настройки плагина возвращаются как были.
