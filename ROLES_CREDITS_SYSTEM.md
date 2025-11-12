# Role & Credits System - Complete Setup ✅

## 📋 Overview

تم إضافة نظام الأدوار (Roles) ونقاط الرصيد (Credit Points) بنجاح!

---

## ✅ التغييرات المنفذة:

### 1️⃣ قاعدة البيانات
- ✅ إضافة حقل `role` (admin/user)
- ✅ إضافة حقل `credit_points` (decimal)
- ✅ القيمة الافتراضية: role='user', credits=0

### 2️⃣ User Model
- ✅ إضافة الحقول إلى `$fillable`
- ✅ Helper methods:
  - `isAdmin()` - التحقق من صلاحية المدير
  - `hasCredits($amount)` - التحقق من كفاية الرصيد
  - `addCredits($amount)` - إضافة نقاط
  - `deductCredits($amount)` - خصم نقاط

### 3️⃣ Filament Admin Panel
- ✅ تحديث UserForm لإضافة Role و Credits
- ✅ تحديث UsersTable لعرض Role و Credits
- ✅ Filter حسب الدور
- ✅ Badge ملون للأدوار
- ✅ الوصول محصور على Admin فقط

### 4️⃣ API Endpoints
- ✅ Register يعطي 100 نقطة للمستخدمين الجدد
- ✅ Credit Management Endpoints
- ✅ Admin-only endpoints

---

## 🎯 الأدوار (Roles)

### Admin
- الوصول الكامل للوحة التحكم `/admin`
- إدارة المستخدمين
- إضافة/حذف النقاط لأي مستخدم
- عرض جميع المستخدمين

### User
- الوصول للـ API فقط
- عرض رصيد النقاط الخاص
- استخدام النقاط
- **لا يستطيع الوصول لـ /admin**

---

## 🔐 Admin Panel Access

### URL:
```
http://127.0.0.1:8000/admin
```

### Admin User:
- **Email:** admin@aipod.art
- **Role:** admin
- **Credits:** 1000 points

### ⚠️ محمي بـ:
1. Authentication Middleware
2. EnsureUserIsAdmin Middleware
3. Users بدور 'user' سيتم رفض وصولهم (403)

---

## 📡 API Endpoints

### Public Endpoints

#### 1. Register
```bash
POST /api/v1/register
Content-Type: application/json

{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123"
}
```

**Response:**
```json
{
    "user": {
        "id": 2,
        "name": "John Doe",
        "email": "john@example.com",
        "role": "user",
        "credit_points": "100.00"
    },
    "token": "2|xxxxxxxxxxxxx"
}
```

---

### Protected Endpoints (Require Bearer Token)

#### 2. Get Credit Balance
```bash
GET /api/v1/credits/balance
Authorization: Bearer {token}
```

**Response:**
```json
{
    "credit_points": "100.00",
    "formatted": "100.00 points"
}
```

#### 3. Deduct Credits
```bash
POST /api/v1/credits/deduct
Authorization: Bearer {token}
Content-Type: application/json

{
    "amount": 10.50
}
```

**Response:**
```json
{
    "message": "Credits deducted successfully",
    "remaining_balance": "89.50"
}
```

**Error Response (Insufficient Credits):**
```json
{
    "message": "Insufficient credits",
    "current_balance": "5.00"
}
```

---

### Admin Only Endpoints

#### 4. Add Credits to User
```bash
POST /api/v1/credits/add
Authorization: Bearer {admin-token}
Content-Type: application/json

{
    "user_id": 2,
    "amount": 50.00
}
```

**Response:**
```json
{
    "message": "Credits added successfully",
    "user": {
        "id": 2,
        "name": "John Doe",
        "email": "john@example.com",
        "role": "user",
        "credit_points": "150.00"
    }
}
```

**Error Response (Non-Admin):**
```json
{
    "message": "Unauthorized. Admin access required."
}
```

#### 5. Get All Users (Admin Only)
```bash
GET /api/v1/users
Authorization: Bearer {admin-token}
```

---

## 🎨 Filament Features

### User Management
- **List View:** عرض جميع المستخدمين مع الأدوار والنقاط
- **Create:** إضافة مستخدم جديد مع تحديد الدور والنقاط
- **Edit:** تعديل بيانات المستخدم
- **Filter:** فلترة حسب الدور (Admin/User)
- **Search:** البحث بالاسم والبريد
- **Sort:** ترتيب حسب أي عمود

### Visual Features
- ✅ Badge ملون للأدوار:
  - 🔴 Admin (Red/Danger)
  - 🟢 User (Green/Success)
- ✅ عرض النقاط بتنسيق جميل
- ✅ أيقونات للأدوار
- ✅ Copyable email addresses

---

## 💾 Database Schema

### users table
```sql
- id (bigint)
- name (varchar)
- email (varchar) UNIQUE
- role (enum: 'admin', 'user') DEFAULT 'user'
- credit_points (decimal(10,2)) DEFAULT 0.00
- email_verified_at (timestamp)
- password (varchar)
- remember_token (varchar)
- created_at (timestamp)
- updated_at (timestamp)
```

---

## 🧪 Testing Examples

### 1. Create a new user via API
```bash
curl -X POST http://127.0.0.1:8000/api/v1/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123"
  }'
```

### 2. Check credit balance
```bash
curl -X GET http://127.0.0.1:8000/api/v1/credits/balance \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### 3. Admin adds credits
```bash
curl -X POST http://127.0.0.1:8000/api/v1/credits/add \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 2,
    "amount": 100
  }'
```

---

## 🔧 Helper Methods Usage (في الكود)

```php
// Check if user is admin
if (auth()->user()->isAdmin()) {
    // Admin specific code
}

// Check if user has enough credits
if (auth()->user()->hasCredits(50)) {
    // Process transaction
}

// Add credits
auth()->user()->addCredits(100);

// Deduct credits
if (auth()->user()->deductCredits(25)) {
    // Success
} else {
    // Insufficient credits
}
```

---

## 📁 الملفات المُضافة/المُعدّلة:

### Migrations
- `2025_11_12_134555_add_role_and_credits_to_users_table.php`

### Models
- `app/Models/User.php` (updated)

### Middleware
- `app/Http/Middleware/EnsureUserIsAdmin.php` (new)

### Controllers
- `app/Http/Controllers/Api/AuthController.php` (updated)
- `app/Http/Controllers/Api/CreditController.php` (new)

### Filament
- `app/Filament/Resources/Users/Schemas/UserForm.php` (updated)
- `app/Filament/Resources/Users/Tables/UsersTable.php` (updated)
- `app/Providers/Filament/AdminPanelProvider.php` (updated)

### Routes
- `routes/api.php` (updated)

### Seeders
- `database/seeders/UpdateAdminUserSeeder.php` (new)

---

## 🚀 الخطوات التالية المقترحة:

1. **Credit History:** إنشاء جدول لتتبع تاريخ المعاملات
2. **Packages:** إضافة باقات شراء النقاط
3. **Notifications:** إشعارات عند إضافة/خصم النقاط
4. **Email Alerts:** تنبيهات عند انخفاض الرصيد
5. **API Rate Limiting:** تحديد استخدام API حسب النقاط

---

تم بنجاح! 🎉
النظام جاهز للاستخدام!
