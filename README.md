# Email Guard

WordPress plugin: block registration, comments, and email changes when the address is on the Postalon blacklist.

**Repository:** https://github.com/thalidzhokov/wp-email-guard  
**Author:** Albert Thalidzhokov  
**Requires:** WordPress 6.0+, PHP 8.0+

[English](#english) · [Русский](#русский)

---

## English

### Features

- Checks an address with `https://postalon.org/blacklist`
- A listed domain blocks every mailbox on it
- Separate switches: **Registration**, **Comments**, **Email change**
- All three are on until an administrator saves other values
- If Postalon does not answer, the action is allowed
- A definite answer is kept for one day
- Settings: users with `manage_options` only
- Multisite: settings are per site
- UI: Settings → Email Guard
- Languages: English (default), Russian (`ru_RU`)

Registration covers the site form, social sign-up, `wp-login.php`, and Users → Add New. The site form calls `wp_insert_user()` directly, so the visitor sees the theme’s generic create error. wp-login and the admin user screens show “This email address cannot be used.”

Comments use the author email. A logged-in user is checked by the account email. The site comment toast stays the theme’s generic error; the comment is still rejected.

### Installation

1. Copy the plugin to `wp-content/plugins/email-guard`
2. Activate **Email Guard**
3. Open **Settings → Email Guard**

Or clone:

```bash
git clone https://github.com/thalidzhokov/wp-email-guard.git wp-content/plugins/email-guard
```

### Tests

```bash
docker compose exec -T php php /var/www/html/wp-content/plugins/email-guard/tests/run.php
```

See [tests/README.md](tests/README.md).

### Release zip

Build a WordPress.org-ready archive (no `.git`, no `tests/`, no `bin/`):

```bash
php bin/build-zip.php
```

Output: `releases/email-guard-{version}.zip` (folder root inside the zip is `email-guard/`).

Upload that zip on https://wordpress.org/plugins/developers/add/

### Nested repository

This directory is its own Git repository and also lives inside the site repository. The site repository stores the plugin files as normal files. The plugin `.git` stays.

The site `.gitignore` ignores this plugin's `.git/`, `.gitignore`, `.gitattributes`, `bin/`, `tests/`, and `releases/`.

The first time the plugin files are not yet in the site index, add them from the site repository root like this. `git add` of this directory while `.git` is in place stores one gitlink (mode 160000) and does not store the file contents.

```bash
mv wordpress/wp-content/plugins/email-guard/.git /tmp/email-guard-dotgit
git add -- wordpress/wp-content/plugins/email-guard
mv /tmp/email-guard-dotgit wordpress/wp-content/plugins/email-guard/.git
```

On Windows PowerShell, use `Move-Item` and `$env:TEMP\email-guard-dotgit` instead of `mv` and `/tmp/email-guard-dotgit`.

Later commits of files already in the site index keep `.git` in place.

### License

GPLv2 or later. See `license.txt`.

---

## Русский

### Возможности

- Проверка адреса через `https://postalon.org/blacklist`
- Домен из списка закрывает все ящики на нём
- Отдельные галочки: **Регистрация**, **Комментарии**, **Смена почты**
- Пока администратор не сохранит другое, включены все три
- Если Postalon не ответил, действие разрешается
- Точный ответ хранится сутки
- Настройки: только с правом `manage_options`
- Multisite: настройки на каждый сайт
- UI: Настройки → Email Guard
- Языки: английский (по умолчанию), русский (`ru_RU`)

Регистрация — форма сайта, соцвход, `wp-login.php` и «Пользователи → Добавить нового». Форма сайта вызывает `wp_insert_user()` напрямую, поэтому посетитель видит общую ошибку темы. На wp-login и в экранах пользователя админки текст: «Этот адрес использовать нельзя.»

Комментарий проверяется по почте автора. У вошедшего это почта аккаунта. Тост на сайте остаётся общей фразой темы; комментарий при этом не сохраняется.

### Установка

1. Скопировать плагин в `wp-content/plugins/email-guard`
2. Активировать **Email Guard**
3. Открыть **Настройки → Email Guard**

Или клон:

```bash
git clone https://github.com/thalidzhokov/wp-email-guard.git wp-content/plugins/email-guard
```

### Тесты

```bash
docker compose exec -T php php /var/www/html/wp-content/plugins/email-guard/tests/run.php
```

См. [tests/README.md](tests/README.md).

### Релизный zip

Сборка архива для wordpress.org (без `.git`, без `tests/`, без `bin/`):

```bash
php bin/build-zip.php
```

Результат: `releases/email-guard-{version}.zip` (внутри корень папки `email-guard/`).

Этот zip загружают на https://ru.wordpress.org/plugins/developers/add/

### Вложенный репозиторий

Эта папка — отдельный git-репозиторий и одновременно часть репозитория сайта. Репозиторий сайта хранит файлы плагина как обычные файлы. `.git` плагина остаётся.

В `.gitignore` сайта игнорируются `.git/`, `.gitignore`, `.gitattributes`, `bin/`, `tests/` и `releases/` этого плагина.

Первый раз, когда файлов ещё нет в индексе сайта, их добавляют из корня репозитория сайта так. `git add` этого каталога при лежащем на месте `.git` записывает одну ссылку (режим 160000) и не сохраняет содержимое файлов.

```bash
mv wordpress/wp-content/plugins/email-guard/.git /tmp/email-guard-dotgit
git add -- wordpress/wp-content/plugins/email-guard
mv /tmp/email-guard-dotgit wordpress/wp-content/plugins/email-guard/.git
```

В Windows PowerShell вместо `mv` и `/tmp/email-guard-dotgit` — `Move-Item` и `$env:TEMP\email-guard-dotgit`.

Следующие коммиты файлов, которые уже есть в индексе сайта, делают с `.git` на месте.

### Лицензия

GPLv2 или позднее. См. `license.txt`.
