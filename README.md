# Telegram Mini App - Backend система

Backend система для Telegram Mini App приложений на базе Laravel 11. Полнофункциональная платформа с админ-панелью, системой поддержки, медиа-библиотекой и автоматическим деплоем.

## 🎯 Основные возможности

### 🔐 Система авторизации
- Регистрация и вход пользователей
- Восстановление пароля
- Защита API через Laravel Sanctum
- JWT токены для аутентификации

### 👨‍💼 Админ-панель
- Современный интерфейс на Vue 3 + TypeScript
- Адаптивный дизайн
- Система ролей и прав доступа (admin, manager, user)
- Динамическое меню с фильтрацией по ролям

### 📁 Медиа-библиотека
- Организация файлов в папки с древовидной структурой
- Поддержка различных типов файлов (изображения, документы, видео)
- Загрузка файлов через drag & drop
- Корзина для удаленных файлов с возможностью восстановления
- Фильтрация и поиск файлов
- Управление позициями папок

### 🔔 Система уведомлений
- Внутренние уведомления для пользователей админ-панели
- Отметка уведомлений как прочитанных
- Подсчет непрочитанных уведомлений
- История всех уведомлений

### 🎫 Система поддержки
- Создание тикетов с прикреплением файлов
- Обмен сообщениями в тикетах
- Интеграция с внешними CRM системами через webhooks
- Получение сообщений и изменение статусов от внешних систем
- Защита webhook'ов токеном

### 👥 Управление пользователями и ролями
- CRUD операции для пользователей
- Система ролей (admin, manager, user)
- Назначение ролей пользователям
- Фильтрация доступа к разделам админ-панели по ролям

### 💳 Проверка подписки
- Интеграция с внешними системами управления подписками
- Проверка статуса подписки через API
- Кеширование результатов проверки
- Блокировка доступа при истечении подписки

### 🚀 Автоматический деплой
- **GitHub Actions** - автоматический деплой при push в main
- **GitHub Webhook** - обработка push событий от GitHub
- **Git Hooks** - автоматический деплой при локальном push
- Обновление кода, миграций, оптимизация приложения

### 📱 Telegram интеграция
- Пакет `letoceiling-coder/telegram` для работы с Telegram Bot API
- Валидация Telegram initData
- Интеграция с Telegram Mini Apps

## 🛠 Технологический стек

**Backend:**
- Laravel 11
- PHP 8.2+
- MySQL/PostgreSQL
- Laravel Sanctum (авторизация)

**Frontend:**
- Vue 3 (админ-панель)
- TypeScript
- Vite (сборка)
- TailwindCSS

**Интеграции:**
- Telegram Bot API (через `letoceiling-coder/telegram`)
- Telegram Mini App API

**DevOps:**
- GitHub Actions
- Git Hooks
- Автоматический деплой

## 📁 Структура проекта

```
project/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/              # API контроллеры
│   │   │   │   ├── Admin/        # Контроллеры админ-панели
│   │   │   │   └── v1/           # Версионированные контроллеры
│   │   │   └── LogController.php # Просмотр логов
│   │   ├── Middleware/           # Middleware
│   │   └── Requests/             # Валидация запросов
│   ├── Models/                   # Eloquent модели
│   │   ├── Folder.php           # Модель папок
│   │   ├── Media.php            # Модель медиа-файлов
│   │   ├── Notification.php     # Модель уведомлений
│   │   ├── Role.php             # Модель ролей
│   │   ├── SupportTicket.php    # Модель тикетов
│   │   └── User.php             # Модель пользователей
│   ├── Services/                 # Бизнес-логика
│   │   ├── AdminMenu.php        # Генерация меню админ-панели
│   │   ├── SubscriptionService.php # Проверка подписки
│   │   ├── SupportService.php   # Логика поддержки
│   │   └── Integration/         # Интеграции с внешними системами
│   ├── Console/
│   │   └── Commands/            # Artisan команды
│   └── Providers/               # Service Providers
├── database/
│   ├── migrations/              # Миграции БД
│   └── seeders/                # Seeders
├── resources/
│   ├── js/
│   │   ├── pages/admin/        # Страницы админ-панели
│   │   ├── components/         # Vue компоненты
│   │   └── admin.js            # Точка входа Vue приложения
│   └── views/
│       ├── admin.blade.php     # Шаблон админ-панели
│       └── react.blade.php     # Шаблон пользовательского приложения
├── routes/
│   ├── api.php                 # API маршруты
│   ├── web.php                 # Web маршруты
│   └── console.php             # Консольные команды
├── .github/
│   └── workflows/
│       └── deploy.yml          # GitHub Actions для деплоя
└── public/                     # Публичная директория
```

## 🚀 Быстрый старт

### Требования

- PHP 8.2+
- Composer 2.0+
- Node.js 18.0+
- MySQL 8.0+ или PostgreSQL 13+
- SSL-сертификат (обязательно для Telegram Mini App)

### Установка

1. **Клонируйте репозиторий:**
```bash
git clone https://github.com/letoceiling-coder/empty-project.git
cd empty-project
```

**💡 Установка конкретной версии:**
Если вам нужна конкретная стабильная версия вместо последней версии из ветки main, используйте git теги. См. подробную документацию в [VERSIONING.md](VERSIONING.md).

```bash
# Клонировать сразу версию 1.0.0
git clone --branch v1.0.0 --depth 1 https://github.com/letoceiling-coder/empty-project.git

# Или в существующем репозитории
git fetch --tags
git checkout v1.0.0
```

2. **Установите зависимости:**
```bash
composer install
npm install
```

3. **Настройте окружение:**
```bash
cp .env.example .env
php artisan key:generate
```

4. **Настройте базу данных в `.env`:**
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

5. **Выполните миграции и seeders:**
```bash
php artisan migrate
php artisan db:seed
```

6. **Настройте Telegram бота в `.env`:**
```env
TELEGRAM_BOT_TOKEN=your_bot_token_here
```

7. **Настройте систему подписки (опционально):**
```env
SUBSCRIPTION_API_URL=https://crm.siteaccess.ru/api/v1/subscription/check
SUBSCRIPTION_API_TOKEN=your_subscription_api_token
```

8. **Настройте деплой (опционально):**
```env
DEPLOY_TOKEN=your_deploy_token
DEPLOY_SERVER_URL=https://your-domain.com
```

9. **Соберите фронтенд:**
```bash
npm run build:admin
```

10. **Настройте веб-сервер** (Apache/Nginx) и SSL-сертификат

## 📚 API Документация

### Авторизация

Все защищенные endpoints требуют Bearer токен в заголовке `Authorization`:

```
Authorization: Bearer {token}
```

Токен получается после успешного входа через `/api/auth/login`.

### Основные endpoints

#### Авторизация
- `POST /api/auth/register` - Регистрация
- `POST /api/auth/login` - Вход
- `POST /api/auth/logout` - Выход
- `GET /api/auth/user` - Текущий пользователь
- `POST /api/auth/forgot-password` - Запрос восстановления пароля
- `POST /api/auth/reset-password` - Сброс пароля

#### Медиа-библиотека
- `GET /api/v1/folders` - Список папок
- `POST /api/v1/folders` - Создать папку
- `GET /api/v1/folders/tree/all` - Дерево папок
- `GET /api/v1/media` - Список медиа-файлов
- `POST /api/v1/media` - Загрузить файл

#### Управление пользователями (только admin)
- `GET /api/v1/users` - Список пользователей
- `POST /api/v1/users` - Создать пользователя
- `GET /api/v1/roles` - Список ролей

#### Система поддержки (только admin)
- `GET /api/v1/support/tickets` - Список тикетов
- `POST /api/v1/support/ticket` - Создать тикет
- `POST /api/v1/support/message` - Отправить сообщение

Полный список API endpoints доступен в разделе документации админ-панели: `/admin/documentation`

## 🔐 Система ролей

Проект использует систему ролей для управления доступом:

- **admin** - Полный доступ ко всем разделам админ-панели
- **manager** - Доступ к Медиа, Уведомлениям, Поддержке, Подписке, Документации
- **user** - Доступ только к Документации

Роли назначаются через админ-панель в разделе "Роли" (только для администраторов).

## 🔄 Автоматический деплой

### GitHub Actions

При каждом push в ветку `main` автоматически запускается деплой на сервер.

**Настройка:**
1. Добавьте Secrets в GitHub:
   - `DEPLOY_SERVER_URL` - URL вашего сервера
   - `DEPLOY_TOKEN` - Токен для авторизации деплоя

2. Токен `DEPLOY_TOKEN` должен быть одинаковым в:
   - GitHub Secrets
   - `.env` файле на сервере

### GitHub Webhook

Настройте webhook в настройках репозитория GitHub:
- URL: `https://your-domain.com/api/webhook/github`
- Content type: `application/json`
- Secret (опционально): `GITHUB_WEBHOOK_SECRET`

### Процесс деплоя

При срабатывании деплоя выполняется:
1. Обновление кода из репозитория (`git pull`)
2. Установка зависимостей (`composer install`)
3. Выполнение миграций (`php artisan migrate`)
4. Очистка кешей
5. Оптимизация приложения

## 🔧 Конфигурация

### Переменные окружения

Основные переменные в `.env`:

```env
# Приложение
APP_NAME="Your App"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

# База данных
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password

# Telegram
TELEGRAM_BOT_TOKEN=your_bot_token

# Подписка (опционально)
SUBSCRIPTION_API_URL=https://crm.example.com/api/v1/subscription/check
SUBSCRIPTION_API_TOKEN=your_subscription_token

# Деплой (опционально)
DEPLOY_TOKEN=your_deploy_token
DEPLOY_SERVER_URL=https://your-domain.com

# GitHub Webhook (опционально)
GITHUB_WEBHOOK_SECRET=your_webhook_secret
```

## 📖 Документация

Полная техническая документация доступна в админ-панели по адресу `/admin/documentation`.

Документация включает:
- Обзор системы
- Описание всех API endpoints
- Руководство по админ-панели
- Инструкции по деплою

**Дополнительная документация:**
- [VERSIONING.md](VERSIONING.md) - Версионирование проекта и установка конкретных версий
- [DEPLOY_DOCUMENTATION.md](DEPLOY_DOCUMENTATION.md) - Документация по деплою
- [SUPPORT_API_DOCUMENTATION.md](SUPPORT_API_DOCUMENTATION.md) - Документация API поддержки

## 🔒 Безопасность

- Валидация всех входных данных
- Защита API endpoints через middleware
- SSL/TLS обязателен для production
- Защита от CSRF атак
- Безопасное хранение паролей (bcrypt)
- Защита webhook'ов токенами

## 📝 Лицензия

Проект разработан для использования в коммерческих целях.

## 🤝 Поддержка

При возникновении проблем:
1. Проверьте логи в `storage/logs/laravel.log`
2. Убедитесь, что все зависимости установлены
3. Проверьте настройки в `.env`
4. Посетите раздел документации в админ-панели

## 🔄 Обновление

### Обновление до последней версии (main)

При обновлении проекта до последней версии из ветки main:

```bash
git pull origin main
composer install
npm install
php artisan migrate
php artisan optimize:clear
npm run build:admin
php artisan optimize
```

### Обновление до конкретной версии

Для обновления до определенной стабильной версии используйте git теги. См. [VERSIONING.md](VERSIONING.md) для подробной информации.

```bash
# Получить все теги
git fetch --tags

# Переключиться на нужную версию
git checkout v1.0.0

# Выполнить стандартные шаги обновления
composer install
npm install
php artisan migrate
php artisan optimize:clear
npm run build:admin
php artisan optimize
```

---

**Версия:** 2.0  
**Последнее обновление:** Декабрь 2025  
**Репозиторий:** https://github.com/letoceiling-coder/empty-project
