# Laravel Sanctum API Setup - Complete ✅

## تم التثبيت بنجاح!

### 1️⃣ تثبيت Sanctum
- ✅ تم تثبيت Laravel Sanctum
- ✅ تم نشر ملفات التكوين
- ✅ تم إنشاء جدول personal_access_tokens

### 2️⃣ تكوين User Model
- ✅ تم إضافة `HasApiTokens` trait إلى User Model

### 3️⃣ تكوين Middleware
- ✅ تم إضافة Sanctum middleware في `bootstrap/app.php`
- ✅ تم تفعيل API routes

### 4️⃣ إنشاء Controllers
- ✅ AuthController - للتسجيل وتسجيل الدخول والخروج
- ✅ UserController - لإدارة المستخدمين

### 5️⃣ API Routes (مع Versioning)

جميع الـ routes تبدأ بـ `/api/v1`

#### Public Routes (لا تحتاج توثيق):
- `POST /api/v1/register` - تسجيل مستخدم جديد
- `POST /api/v1/login` - تسجيل الدخول

#### Protected Routes (تحتاج توثيق):
- `POST /api/v1/logout` - تسجيل الخروج
- `GET /api/v1/users` - الحصول على قائمة المستخدمين
- `GET /api/v1/user` - الحصول على بيانات المستخدم الحالي

---

## 📝 كيفية الاستخدام

### 1. تسجيل مستخدم جديد
```bash
POST http://localhost:8000/api/v1/register
Content-Type: application/json

{
    "name": "Ahmed Ali",
    "email": "ahmed@example.com",
    "password": "password123"
}
```

**الرد:**
```json
{
    "user": {
        "id": 1,
        "name": "Ahmed Ali",
        "email": "ahmed@example.com"
    },
    "token": "1|xxxxxxxxxxxxxxxxxxx"
}
```

### 2. تسجيل الدخول
```bash
POST http://localhost:8000/api/v1/login
Content-Type: application/json

{
    "email": "ahmed@example.com",
    "password": "password123"
}
```

**الرد:**
```json
{
    "user": {
        "id": 1,
        "name": "Ahmed Ali",
        "email": "ahmed@example.com"
    },
    "token": "2|xxxxxxxxxxxxxxxxxxx"
}
```

### 3. الوصول إلى Routes المحمية
استخدم الـ token في الـ Header:

```bash
GET http://localhost:8000/api/v1/users
Authorization: Bearer {your-token-here}
```

### 4. تسجيل الخروج
```bash
POST http://localhost:8000/api/v1/logout
Authorization: Bearer {your-token-here}
```

---

## 🔧 الملفات المُعدلة

1. **app/Models/User.php** - إضافة HasApiTokens
2. **bootstrap/app.php** - تكوين API routes و Sanctum middleware
3. **routes/api.php** - تعريف API routes مع versioning
4. **app/Http/Controllers/Api/AuthController.php** - Controller للتوثيق
5. **app/Http/Controllers/Api/UserController.php** - Controller للمستخدمين

---

## ✅ للتأكد من عمل كل شيء

تشغيل السيرفر:
```bash
php artisan serve
```

عرض جميع الـ routes:
```bash
php artisan route:list --path=api
```

---

## 📱 اختبار بـ Postman أو أي API Client

1. قم بتسجيل مستخدم جديد
2. احفظ الـ token الذي تحصل عليه
3. استخدم الـ token في Authorization Header للوصول إلى الـ routes المحمية
4. استخدم نوع Authorization: Bearer Token

---

## 🔐 ملاحظات أمنية

- تأكد من استخدام HTTPS في الإنتاج
- قم بتفعيل rate limiting على routes التوثيق
- احفظ الـ tokens بشكل آمن في التطبيق
- استخدم ENV variables للإعدادات الحساسة

---

تم بنجاح! 🎉
