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

### Лицензия

GPLv2 или позднее. См. `license.txt`.
