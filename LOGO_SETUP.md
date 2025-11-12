# AI POD - Logo Setup Instructions

## 📋 إضافة اللوغو والـ Favicon

لقد تم تحديث النظام ليدعم اللوغو والـ Favicon. اتبع الخطوات التالية:

---

## 📁 المجلدات المطلوبة:

تم إنشاء المجلد: `public/images/`

---

## 🖼️ الملفات المطلوبة:

### 1. اللوغو الرئيسي
**الموقع:** `public/images/logo.png`

**المواصفات المقترحة:**
- الحجم: 512x512 بكسل أو أكبر
- التنسيق: PNG (مع خلفية شفافة مفضل)
- أو SVG للجودة العالية

**الاستخدام:**
- شاشة تسجيل الدخول
- Header في Dashboard
- Sidebar

---

### 2. الفافيكون (Favicon)
**الموقع:** `public/images/favicon.png`

**المواصفات:**
- الحجم: 32x32 بكسل أو 64x64 بكسل
- التنسيق: PNG أو ICO
- خلفية شفافة

**الاستخدام:**
- أيقونة التبويب في المتصفح
- Bookmarks
- Mobile shortcuts

---

## 🎨 خيارات إضافية (اختياري):

### لوغو الوضع الداكن (Dark Mode)
إذا كنت تريد لوغو مختلف للوضع الداكن:

```php
->brandLogo(asset('images/logo.png'))
->darkModeBrandLogo(asset('images/logo-dark.png'))
```

### لوغو مصغر للـ Sidebar
لوغو صغير عند طي الـ sidebar:

**الموقع:** `public/images/logo-mini.png`
**الحجم:** 40x40 بكسل

---

## ⚙️ التكوين الحالي:

```php
->brandName('AI POD')
->brandLogo(asset('images/logo.png'))
->brandLogoHeight('3rem')  // ارتفاع اللوغو
->favicon(asset('images/favicon.png'))
```

---

## 📝 كيفية إضافة الملفات:

### الطريقة 1: نسخ مباشر
1. افتح المجلد: `C:\Users\med\Desktop\mabrouk_dev\0CodeCanyon\AI_Pod_api\AiPod-Laravel-API\public\images\`
2. انسخ ملفات اللوغو:
   - `logo.png`
   - `favicon.png`

### الطريقة 2: من صورة موجودة
إذا كان لديك ملف الصورة من المرفق، احفظه باسم:
- `logo.png` في `public/images/`
- انسخ نفس الملف وصغّره إلى 32x32 واحفظه كـ `favicon.png`

---

## 🔧 تخصيصات إضافية:

### تغيير ارتفاع اللوغو:
```php
->brandLogoHeight('4rem')  // أكبر
->brandLogoHeight('2.5rem')  // أصغر
```

### تغيير اللون الأساسي:
اللون الحالي: **Amber (الكهرماني)**

يمكنك تغييره في `AdminPanelProvider.php`:
```php
->colors([
    'primary' => Color::Blue,     // أزرق
    'primary' => Color::Green,    // أخضر
    'primary' => Color::Purple,   // بنفسجي
    'primary' => Color::Red,      // أحمر
])
```

---

## ✅ التحقق من التثبيت:

بعد إضافة الملفات:

1. **امسح الـ Cache:**
```bash
php artisan optimize:clear
```

2. **افتح المتصفح:**
```
http://127.0.0.1:8000/admin
```

3. **تحقق من:**
   - ✅ اللوغو يظهر في شاشة تسجيل الدخول
   - ✅ اللوغو يظهر في الـ Dashboard
   - ✅ اسم "AI POD" يظهر بجانب اللوغو
   - ✅ الفافيكون يظهر في تبويب المتصفح

---

## 🎯 الملفات المُحدثة:

1. `.env` - تم تغيير APP_NAME إلى "AI POD"
2. `app/Providers/Filament/AdminPanelProvider.php` - تم إضافة اللوغو والاسم

---

## 📱 نصائح للتصميم:

### اللوغو الرئيسي:
- استخدم خلفية شفافة (PNG)
- تجنب النصوص الصغيرة جداً
- تأكد من وضوح اللوغو بأحجام مختلفة

### الفافيكون:
- يجب أن يكون بسيط وواضح
- يفضل استخدام الأيقونة فقط بدون نص
- تأكد من وضوحه في حجم 16x16 بكسل

---

## 🚀 جاهز!

بمجرد إضافة ملفات اللوغو، سيظهر تطبيق "AI POD" بكامل هويته البصرية! 🎨
