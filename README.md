# مشروع استعارة الكتب

تطبيق Laravel 12 مع MariaDB وواجهة ويب متجاوبة للمستعير ولوحة لصاحب المكتبة. الرابط المحلي بعد التشغيل هو http://127.0.0.1:8000 والـAPI تحت `/api/v1`. تعرض الواجهة العربية والإنكليزية حسب اختيار المستخدم. اختبر الهاتف على الشبكة المحلية عبر عنوان الحاسوب، أو افتح أدوات المطور لاختيار حجم شاشة هاتف.

## إعداد قاعدة المكتبة على XAMPP

شغّل MySQL من لوحة XAMPP لتشغيل MariaDB. لعرض القاعدة في phpMyAdmin شغّل Apache أيضاً. من PowerShell داخل المشروع نفّذ الأوامر التالية.

```powershell
composer install
php artisan config:clear
php artisan library:setup-xampp
```

يتصل أمر الإعداد بالخادم المحلي `127.0.0.1` على المنفذ `3306` افتراضياً. يستخدم بيانات دخول MariaDB من ملف `.env` أو حساب XAMPP الافتراضي `root` بكلمة مرور فارغة عند عدم تخصيصها. إذا كان الحساب محمياً اضبط `DB_USERNAME` و`DB_PASSWORD` في الملف المحلي قبل التشغيل. لإنشاء الملف يدوياً عند غيابه استخدم `Copy-Item .env.example .env` مرة واحدة فقط.

ينشئ الأمر قاعدة `project_library` إذا كانت مفقودة، ويطبق ترحيلات Laravel المعلقة فقط. يحافظ على مفتاح التطبيق الموجود ويحفظ نسخة احتياطية محلية من `.env` قبل تغييره. لا ينقل سجلات SQLite إلى MariaDB. لتحديث مشروع مرتبط بقاعدة أخرى راجع إعداداته قبل تشغيل هذا الأمر المخصص لـ XAMPP.

عند ظهور `Ready: project_library` افتح [phpMyAdmin](http://localhost/phpmyadmin/) وحدّث قائمة القواعد. وسّع `project_library` ثم اختر جدول `books` أو `orders`. لمراجعة الترحيلات وتشغيل الخادم استخدم الأمرين التاليين.

```powershell
php artisan migrate:status
php artisan serve
```

لإضافة كتابين تجريبيين تحت تصنيف «علوم» شغّل `php artisan db:seed --class=CatalogDemoSeeder`. تكرار الأمر يحافظ على الكميات الموجودة. تتضمن نسخة ZIP مجلد vendor لتشغيل PHP دون تنزيل الحزم. يمكن إضافة واجهة الموبايل إلى الشاشة الرئيسية من متصفح يدعم تثبيت تطبيقات الويب عند تقديمها عبر HTTPS أو localhost.

ينشئ الأمر التالي حساب مالك جديداً ويطلب كلمة مروره بشكل مخفي. اختر رقماً غير مستخدم. التسجيل العام ينشئ مستعيراً فقط. تُقبل الأرقام بصيغة دولية تبدأ بـ + أو 00 وتُوحّد قبل التحقق من التكرار. لإنشاء كلمة مرور عشوائية استخدم الخيار `--generate`.

```powershell
php artisan library:owner +963900000202
```

## خيارات قاعدة البيانات ولغة الردود

اختر اتصالاً واحداً في ملف `.env`. استخدم `DB_CONNECTION=mariadb` مع MariaDB أو `DB_CONNECTION=mysql` مع MySQL، واضبط اسم القاعدة والمضيف والمنفذ وبيانات الدخول. يحتاج الاتصالان إلى `pdo_mysql`. إذا اخترت الإعداد الافتراضي `DB_CONNECTION=sqlite`، فعّل `pdo_sqlite` وأنشئ ملف `database/database.sqlite` إن لم يكن موجوداً واترك `DB_DATABASE` غير معيّن. لا تنتقل البيانات تلقائياً عند تبديل الاتصال.

لتحديد لغة رسائل الخطأ أرسل الترويسة `Accept-Language: ar` أو `Accept-Language: en` مع الطلب. عند غيابها تُستخدم لغة التطبيق. يستقبل المالك مرجع التحويل في حقل `payment_reference` في قائمة الطلبات وتفاصيل الطلب.

## تجربة الـAPI عبر PowerShell

شغّل الخادم ثم نفّذ المثال في نافذة ثانية. استخدم رقم مالك موجود، واختر للمستعير رقماً جديداً عند إعادة التجربة. تبدأ الاستجابات المرقّمة بمفتاح `data` وتضم معلومات الصفحات. يرسل المثال JSON بترميز UTF-8.

```powershell
$base = 'http://127.0.0.1:8000/api/v1'
function Send-Library($method, $path, $data, $token) {
    $headers = @{ Accept = 'application/json' }
    if ($token) { $headers.Authorization = "Bearer $token" }
    $params = @{ Uri = "$base/$path"; Method = $method; Headers = $headers }
    if ($null -ne $data) {
        $params.ContentType = 'application/json; charset=utf-8'
        $params.Body = [Text.Encoding]::UTF8.GetBytes(($data | ConvertTo-Json -Depth 6))
    }
    Invoke-RestMethod @params
}
$ownerPhone = Read-Host 'Owner phone'
$ownerPassword = (Get-Credential -UserName $ownerPhone -Message 'Library owner password').GetNetworkCredential().Password
$owner = Send-Library POST 'auth/login' @{phone=$ownerPhone; password=$ownerPassword}
$demo = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds()
$readerData = @{name='Demo Reader'; phone="+44$demo"; password='Local-demo-2026'}
$reader = Send-Library POST 'auth/register' $readerData
Send-Library POST 'auth/logout' @{} $reader.token
$reader = Send-Library POST 'auth/login' $readerData
$category = Send-Library POST 'categories' @{name="Science $demo"} $owner.token
$book = Send-Library POST 'books' @{title='Optics'; author='A. Noor'; category_id=$category.id; quantity=2; price='8.50'; description='Light and lenses'} $owner.token
(Send-Library GET "books?category_id=$($category.id)").data
$items = @(@{book_id=$book.id; quantity=1; due_date=(Get-Date).AddDays(3).ToString('yyyy-MM-dd')})
$order = Send-Library POST 'orders' @{location='Campus'; payment_method='cash'; items=$items} $reader.token
Send-Library PATCH "orders/$($order.id)/status" @{status='shipped'} $owner.token
Send-Library PATCH "orders/$($order.id)/payment" @{payment_status='paid'} $owner.token
Send-Library PATCH "orders/$($order.id)/status" @{status='received'} $reader.token
Send-Library GET 'me/archive' $null $reader.token
```

## المسارات

| العملية | المسار بالنسبة إلى /api/v1 | الصلاحية أو البيانات |
|---|---|---|
| التسجيل والدخول والخروج | POST auth/register، POST auth/login، POST auth/logout | التسجيل يتطلب name وphone وpassword، والدخول phone وpassword. الخروج يلغي الرمز الحالي |
| الملف | GET me، PATCH me | قراءة الحساب أو تعديل name وphone |
| التصنيفات | GET categories?search=، POST categories | البحث عام، والإنشاء للمالك بحقل name |
| الكتالوج | GET books?search=&category_id=، GET books/{id} | البحث بالعنوان أو المؤلف وتصفية المتوفر حسب التصنيف |
| إضافة كتاب | POST books | المالك، بالحقول الستة في المثال |
| الطلبات | GET orders، GET orders/{id}، POST orders | المستعير يرى طلباته، والمالك يرى الجميع. إنشاء الطلب يتطلب موقعاً وبنداً أو أكثر وتاريخاً مستقبلياً لكل كتاب |
| تعديل موعد الإرجاع | PATCH orders/{id}/items/{item}/due-date | للمستعير صاحب الطلب أثناء التحضير فقط. يرسل تاريخاً مستقبلياً في الحقل `due_date` بصيغة `YYYY-MM-DD` |
| الدفع | PATCH orders/{id}/payment | المالك يرسل payment_status بقيمة paid أو unpaid. عند إنشاء طلب بتحويل transfer يلزم payment_reference |
| الشحن والاستلام | PATCH orders/{id}/status | يبدأ الطلب preparing، والمالك يشحن، والمستعير يؤكد استلام طلبه أو يؤكده المالك. يُخصم المخزون مرة واحدة عند الشحن |
| الإرجاع والأرشيف | POST orders/{id}/items/{item}/return، GET me/archive | المالك يؤكد رجوع نسخ البند بعد الاستلام، ويبقى تاريخ الاستعارة في سجل المستعير |
| المفضلة | GET favorites، PUT favorites/{book}، DELETE favorites/{book} | المستعير |
| الإشعارات | GET notifications | إشعارات الحساب داخل التطبيق، ومنها الطلب الجديد وتذكير كل كتاب |
| التقارير | GET reports/borrowed-books، GET reports/orders | المالك. أرسل from وto بصيغة YYYY-MM-DD. يشمل التقرير اليومين، ويحسب النسخ بتاريخ الشحن والطلبات بتاريخ الإنشاء |

عند الشحن يجب أن تكون كل مواعيد الإرجاع بعد يوم الشحن بتوقيت UTC. إذا حلّ أحدها أو انقضى، تعود الحالة 409 ويبقى الطلب قيد التحضير والمخزون دون تغيير. يستطيع المستعير تصحيح الموعد ثم يعيد المالك محاولة الشحن.

يعيد الـAPI الحالة 401 عند غياب الرمز أو إلغائه، و403 عند نقص الصلاحية، و422 للمدخلات المرفوضة، و409 لتعارض المخزون أو انتقال الحالة.

## التذكيرات والاختبارات والعرض

شغّل `php artisan schedule:work` في نافذة مستقلة لتشغيل التذكيرات يومياً الساعة 09:00 بتوقيت التطبيق (UTC). لتجربتها فوراً شغّل `php artisan library:remind`. تُسجّل للمستعير تذكيرات قبل ثلاثة أيام وقبل يوم للنسخ المرسلة غير المرجعة. إذا شُحن كتاب عند الساعة 09:00 أو بعدها وبقي يوم أو ثلاثة أيام على موعده، يُسجَّل التذكير فور الشحن ولا يتكرر عند إعادة تشغيل الأمر. تحفظ الإشعارات داخل التطبيق ويمكن عرضها من تبويب الإشعارات.

شغّل `php artisan test` للاختبار على SQLite في الذاكرة. للاختبار على MySQL أو MariaDB خصص قاعدة فارغة منفصلة باسم يبدأ بـ `project_library_test_` واضبط متغيري DB_CONNECTION وDB_DATABASE في جلسة الاختبار قبل تشغيل الأمر. تستخدم الاختبارات RefreshDatabase لإعادة إنشاء جداول قاعدة الاختبار.

للعرض افتح نافذتين مستقلتين. ادخل في الأولى كمالك وأضف تصنيفاً وكتاباً. في الثانية سجّل كمستعير، وابحث عن الكتاب، وافتح تفاصيله وأضفه إلى طلب مع موعد إرجاع. أرسل الطلب من سلة الاستعارة. افتح الطلبات في لوحة المالك، واشحن الطلب وسجّل الدفع، ثم أكّد الاستلام بحساب المستعير. راجع الأرشيف والتقارير والإشعارات وأكّد الإرجاع من حساب المالك.

للعرض على جهاز هاتف فعلي في شبكة محلية موثوقة شغّل `php artisan serve --host=0.0.0.0` وافتح عنوان الشبكة المحلية للحاسوب على المنفذ 8000 من الهاتف. واجهة المستعير تعمل في المتصفح. لم يُرفق عميل Android أو iOS مستقل.
