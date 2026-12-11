<?php
/**
 * Russian (ru_RU) translation for Email Guard.
 *
 * @package Email_Guard
 */

return [
	'project-id-version' => 'Email Guard 1.1.0',
	'language' => 'ru_RU',
	'plural-forms' => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);',
	'x-domain' => 'email-guard',
	'messages' => [
		'Email Guard' => 'Email Guard',
		'Blocks registration, comments, and email changes when the address is on the Postalon blacklist.' => 'Блокирует регистрацию, комментарии и смену почты, если адрес есть в чёрном списке Postalon.',
		'Settings' => 'Настройки',
		'Settings saved.' => 'Настройки сохранены.',
		'Save settings' => 'Сохранить настройки',
		'Registration' => 'Регистрация',
		'Site form' => 'Форма на сайте',
		'Registration form on the site.' => 'Форма регистрации на сайте.',
		'wp-login.php' => 'wp-login.php',
		'WordPress registration form at wp-login.php.' => 'Форма регистрации WordPress на wp-login.php.',
		'Social sign-up' => 'Соцвход',
		'Account created from a social sign-in.' => 'Пользователь, созданный через соцвход.',
		'Add new user' => 'Новый пользователь',
		'Users → Add New in the admin.' => 'Пользователи → Добавить нового.',
		'Comments' => 'Комментарии',
		'Author email on a comment. For a logged-in user this is the account email.' => 'Почта автора комментария. У вошедшего пользователя это почта аккаунта.',
		'Email change' => 'Смена почты',
		'Profile and user edit in the admin, and any other change of the account email.' => 'Профиль и редактирование пользователя в админке, и любое другое изменение почты аккаунта.',
		'Checks the address against the <a href="%s">Postalon blacklist</a>. A listed domain blocks every mailbox on it. If Postalon does not answer, the action is allowed. The answer is kept for one day.' => 'Проверяет адрес по <a href="%s">чёрному списку Postalon</a>. Домен из списка закрывает все ящики на нём. Если Postalon не ответил, действие разрешается. Ответ хранится сутки.',
		'<strong>Error:</strong> This email address cannot be used.' => '<strong>Ошибка:</strong> Этот адрес использовать нельзя.',
	],
];
