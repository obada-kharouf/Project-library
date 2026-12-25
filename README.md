# مشروع استعارة الكتب (Backend API)

واجهة برمجية فقط (Laravel 12 + Sanctum + MySQL) لتطبيق الموبايل المبني بـ Flutter. لا توجد واجهة ويب. كل المسارات تحت `/api`.

- توثيق الـAPI: [docs/API-contract.txt](docs/API-contract.txt)
- مجموعة Postman: [docs/Library.postman_collection.json](docs/Library.postman_collection.json)

## الإعداد على Windows مع MySQL

المتطلبات: PHP 8.3 مع `pdo_mysql`، وComposer، وMySQL 8.4. شغّل خدمة `MySQL84` أولاً. نفّذ الأوامر من PowerShell داخل المشروع.

1. أنشئ قاعدة البيانات:

```powershell
mysql -u root -p -e "CREATE DATABASE project_library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

2. انسخ ملف الإعدادات (مرة واحدة فقط):

```powershell
Copy-Item .env.example .env
```

3. عدّل في `.env` (القيمة الافتراضية `sqlite`، فغيّرها وأزل `#` من أسطر `DB_`):

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=project_library
DB_USERNAME=root
DB_PASSWORD=كلمة_مرور_MySQL
```

ولبيانات التحويل البنكي المعروضة للقارئ: `PAYMENT_BANK_NAME` و`PAYMENT_ACCOUNT_NUMBER` و`PAYMENT_ACCOUNT_HOLDER`.

4. ثبّت وشغّل:

```powershell
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve
```

العنوان المحلي: `http://127.0.0.1:8000/api`. يضيف `db:seed` بيانات تجريبية: 6 تصنيفات و30 كتاباً وحسابات وطلبات ومفضلة (انظر [الحسابات التجريبية](#الحسابات-التجريبية)). الأمر `storage:link` ضروري لظهور صور الأغلفة وإثباتات الدفع.

## البديل: XAMPP

شغّل MySQL من لوحة XAMPP، ثم:

```powershell
composer install
php artisan config:clear
php artisan library:setup-xampp
php artisan db:seed
php artisan storage:link
php artisan serve
```

ينشئ `library:setup-xampp` ملف `.env` إن لم يوجد، ويضبط الاتصال `mariadb` وقاعدة `project_library` ومفتاح التطبيق إن كان فارغاً، وينفّذ الترحيلات المعلقة. يحفظ نسخة من `.env` السابق قبل تغييره. إذا كان لحساب `root` كلمة مرور فاضبط `DB_USERNAME` و`DB_PASSWORD` في `.env` قبل تشغيله.

## الحسابات التجريبية

ينشئها `php artisan db:seed`، وكلمة المرور لكل منها `password`، والدخول برقم الهاتف:

- القارئ الأول: `0930000001` (`reader1@example.com`)، وله ستة طلبات تغطي كل الحالات.
- القارئ الثاني: `0930000002` (`reader2@example.com`)، وله ثمانية طلبات.
- المالك: `0930000009` (`owner@example.com`)، ويُنشأ فقط إن لم يوجد أي مالك.

إعادة التشغيل لا تكرر البيانات: تعيد طلبات القارئين التجريبيين ومفضلتهما فقط، وتعيد كتب العرض إلى قيمها الأصلية (ومنها المخزون). التواريخ محسوبة نسبةً إلى يوم التشغيل، فأعد تشغيله يوم العرض. هذه الحسابات للتطوير والعرض فقط.

إذا أنشأ الـSeeder المالك التجريبي فاستخدم بريداً آخر مع الأمر `library:owner` أدناه.

## إنشاء حساب المالك

```powershell
php artisan library:owner 0991000000 owner@example.com --generate
```

يطبع `--generate` كلمة مرور عشوائية مرة واحدة، فاحفظها. من دونه يطلب الأمر كلمة المرور (8 أحرف على الأقل). يمكن تحديد الاسم بـ `--name="..."`. الرقم بصيغة `09XXXXXXXX`، والرقم والبريد يجب ألا يكونا مستخدمين. المالك يسجّل الدخول من `POST /api/auth/login`.

## رمز التحقق (OTP)

البريد في التطوير لا يُرسل فعلياً (`MAIL_MAILER=log`): يظهر الرمز في `storage/logs/laravel.log`. وعندما يكون `APP_ENV=local` يعود أيضاً في الحقل `debug_otp` في ردّي التسجيل وإعادة الإرسال.

## نسيت كلمة المرور

ثلاث نقاط عامة (كل منها بحدّ 10 طلبات في الدقيقة):

- `POST /api/auth/password/forgot` مع `{email}`: يردّ دائماً 200 برسالة واحدة. يُرسل الرمز فقط لحساب موثّق وبفارق 45 ثانية على الأقل بين الرموز. لا يعود `debug_otp` هنا في أي بيئة، ففي التطوير اقرأ الرمز من `storage/logs/laravel.log`.
- `POST /api/auth/password/verify` مع `{email, code}`: يتحقق من الرمز دون استهلاكه.
- `POST /api/auth/password/reset` مع `{email, code, password, password_confirmation}`: يغيّر كلمة المرور ويحذف كل رموز الدخول (tokens) دون إرجاع رمز جديد، فيسجّل المستخدم الدخول من جديد.

الرمز صالح 10 دقائق، و5 محاولات خاطئة (في verify وreset معاً) تقفله حتى طلب رمز جديد. لإرسال البريد فعلياً عبر Gmail فعّل أسطر `MAIL_*` المعلّقة في `.env.example` وضع بريدك وكلمة مرور التطبيق (App Password) في `.env` فقط.

## تذكيرات مواعيد الإرجاع

الأمر `library:remind` مجدول يومياً الساعة 09:00 بتوقيت UTC. لتعمل الجدولة أبقِ هذا الأمر مفتوحاً في نافذة مستقلة:

```powershell
php artisan schedule:work
```

وللتجربة فوراً: `php artisan library:remind`. ينشئ إشعاراً داخل التطبيق لكل طلب مُستلَم فيه كتاب لم يُرجَع وبقي على موعد إرجاعه 3 أيام أو أقل: إشعار واحد لكل طلب في اليوم، ويستمر يومياً بعد الموعد حتى إرجاع الكتب المستحقة. لا يتكرر الإشعار عند إعادة التشغيل في اليوم نفسه، ولا يُنشأ تذكير عند الشحن.

## وصول مطوّر الموبايل إلى الخادم

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

- محاكي Android على نفس الحاسوب: `http://10.0.2.2:8000/api`
- هاتف حقيقي على نفس شبكة Wi-Fi: `http://<IP الحاسوب>:8000/api`، ويظهر العنوان بالأمر `ipconfig` (IPv4 Address).
- يجب أن يسمح جدار حماية Windows بالمنفذ 8000. من PowerShell بصلاحية المسؤول، وعلى شبكة مصنّفة Private:

```powershell
New-NetFirewallRule -DisplayName "Library API 8000" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow -Profile Private
```

أرسل مع كل طلب `Accept: application/json`، ومعه `Accept-Language: ar` أو `en`.

## الاختبارات

```powershell
php artisan test
```
