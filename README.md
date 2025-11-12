# AI POD - Laravel API

<p align="center">
  <img src="public/images/logo.png" width="200" alt="AI POD Logo">
</p>

<p align="center">
  <strong>AI-Powered Content Management Platform</strong>
</p>

---

## 🚀 Overview

**AI POD** is a comprehensive content management system built with Laravel 11, featuring a powerful REST API with Laravel Sanctum authentication and a professional admin panel using Filament.

---

## ✨ Features

### 🔐 Authentication System
- ✅ Laravel Sanctum API Authentication
- ✅ Token-based authentication
- ✅ Secure login/logout/register
- ✅ New users receive 100 credits automatically

### 👥 Role System
- ✅ **Admin** - Full access to admin panel
- ✅ **User** - API access only
- ✅ Middleware-based permission control

### 💰 Credit Points System
- ✅ User credit management
- ✅ Add/deduct credits
- ✅ Balance tracking
- ✅ API endpoints for credit operations

### 🎨 Filament Admin Panel
- ✅ Professional admin interface
- ✅ User management (CRUD)
- ✅ Dashboard with widgets
- ✅ Dark Mode support
- ✅ Responsive Design
- ✅ Custom branding with logo

---

## 📋 Requirements

- PHP >= 8.2
- Composer
- MySQL/MariaDB
- Node.js & NPM
- PHP Extensions:
  - intl
  - zip
  - pdo_mysql
  - mbstring
  - openssl
  - json

---

## 🛠️ Installation

### 1. Clone the project
```bash
git clone <repository-url>
cd AiPod-Laravel-API
```

### 2. Install dependencies
```bash
composer install
npm install
```

### 3. Setup environment
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configure `.env`
```env
APP_NAME="AI POD"
DB_DATABASE=aipod-laravel-api
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Create database
```sql
CREATE DATABASE `aipod-laravel-api`;
```

### 6. Run migrations
```bash
php artisan migrate
```

### 7. Create admin user
```bash
php artisan make:filament-user
```

### 8. Add logo files
Place your logo files in:
- `public/images/logo.png`
- `public/images/favicon.png`

### 9. Start server
```bash
php artisan serve
```

---

## 🌐 Access

### Admin Panel
```
URL: http://127.0.0.1:8000/admin
Default Email: admin@aipod.art
Role: admin
```

### API Base URL
```
http://127.0.0.1:8000/api/v1
```

---

## 📡 API Documentation

See full API documentation in [API_SETUP.md](API_SETUP.md)

### Quick Examples

#### Register
```http
POST /api/v1/register
Content-Type: application/json

{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123"
}
```

#### Get Credit Balance
```http
GET /api/v1/credits/balance
Authorization: Bearer {token}
```

---

## 📚 Documentation

- [API Setup Guide](API_SETUP.md)
- [Filament Installation](FILAMENT_INSTALLATION.md)
- [Roles & Credits System](ROLES_CREDITS_SYSTEM.md)
- [Logo Setup Instructions](LOGO_SETUP.md)

---

## 🔧 Useful Commands

```bash
# Clear cache
php artisan optimize:clear

# View routes
php artisan route:list

# Create Filament resource
php artisan make:filament-resource Post --generate
```

---

## 🎨 Customization

### Change Primary Color
Edit `app/Providers/Filament/AdminPanelProvider.php`:
```php
->colors([
    'primary' => Color::Blue,
])
```

### Change Logo
```php
->brandLogo(asset('images/your-logo.png'))
->brandLogoHeight('3rem')
```

---

## 🛡️ Security

- ✅ CSRF Protection
- ✅ Password Hashing (bcrypt)
- ✅ API Token Authentication
- ✅ Role-based Access Control
- ✅ SQL Injection Protection
- ✅ XSS Protection

---

## 📝 License

This project is licensed under the [MIT License](LICENSE)

---

**Built with ❤️ using Laravel & Filament**

🚀 **AI POD** - Your AI-Powered Platform
