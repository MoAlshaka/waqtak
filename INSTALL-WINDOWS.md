# تشغيل وقتك على ويندوز (XAMPP)

المشروع فيه جزئين: `server/` (Laravel: الـ API + الويب) و`mobile_app/` (تطبيق Flutter).

## 1. السيرفر

### المتطلبات
- XAMPP (PHP 8.3 أو أحدث) — تأكد إن `php -v` بيشتغل من CMD.
- Composer مثبّت.

### الخطوات (CMD، من جوّه فولدر `server`)

```cmd
composer install
copy .env.example .env
php artisan key:generate
```

افتح phpMyAdmin (`http://localhost/phpmyadmin`) واعمل قاعدة بيانات اسمها `waqtak`،
وبعدين عدّل في `.env`:

```
DB_DATABASE=waqtak
DB_USERNAME=root
DB_PASSWORD=
```

(لو مش بتستخدم XAMPP: خلي `DB_CONNECTION=sqlite` وسيب الباقي فاضي.)

```cmd
php artisan migrate --seed
php artisan serve
```

افتح `http://127.0.0.1:8000`.

### التشغيل المستمر (مهم للإشعارات)

التذكيرات بتحتاج أمرين شغالين في نفس الوقت مع `php artisan serve`:

```cmd
php artisan schedule:work
```

`schedule:work` بيشغّل `reminders:dispatch` كل دقيقة (اللي بيحوّل صف التذكير لإشعار)،
وكمان `schedule:extend` كل يوم 1:10 صباحاً (بيطوّل البلوكات المتكررة 120 يوم قدام).

الـ queue الافتراضي `sync`، يعني الإشعار بيتبعت جوّه الأمر نفسه — مش محتاج `queue:work`.
لو حبيت retries: غيّر `QUEUE_CONNECTION=database` وشغّل `php artisan queue:work`.

### حسابات جاهزة بعد `--seed`

| الحساب | الإيميل | كلمة السر | الصلاحية |
| --- | --- | --- | --- |
| أدمن | `admin@waqtak.test` | `password` | لوحة الإدارة + جدوله |
| مستخدم | `mo@waqtak.test` | `password` | مستخدم عادي مع أسبوع مليان بيانات |
| مستخدم تاني | `sara@waqtak.test` | `password` | عشان تشوف الفرق في لوحة الإدارة |

## 2. الإشعارات (Firebase)

في الأول الإشعارات المحلية شغالة على الموبايل من غير أي إعداد (التطبيق بيجدول 48 ساعة
قدام بنفسه). لو عايز السيرفر يبعت الباقي:

1. اعمل مشروع Firebase وأضف تطبيق أندرويد بالـ package name `com.waqtak.waqtak`.
2. نزّل `google-services.json` وحطه في `mobile_app/android/app/`. لو الملف موجود،
   الـ Gradle بيضيف بلوجن Firebase لوحده؛ لو مش موجود التطبيق بيتبني عادي.
3. من Firebase: Project settings ← Service accounts ← Generate new private key،
   وحط الملف على السيرفر وعدّل `.env`:

```
FCM_DRIVER=fcm
FCM_PROJECT_ID=your-project-id
FCM_CREDENTIALS_PATH=C:\path\to\service-account.json
```

4. جرّب: `php artisan reminders:dispatch` وشوف اللوج في `storage/logs/laravel.log`.
   مع `FCM_DRIVER=log` الإشعار بيتكتب في اللوج بدل ما يتبعت.

## 3. التطبيق (Flutter)

```cmd
cd mobile_app
flutter pub get
flutter build apk --release
```

الـ APK في `mobile_app\build\app\outputs\flutter-apk\app-release.apk`.

أو ارفع الريبو على GitHub: `.github/workflows/android.yml` بيبني الـ APK مع كل push
على `main` ويطلّعه كـ Artifact اسمه `waqtak-apk`.

### عنوان السيرفر
- محاكي أندرويد على نفس الجهاز: `http://10.0.2.2:8000` (ده الافتراضي).
- موبايل حقيقي على نفس الشبكة: `http://192.168.x.x:8000` — اكتبه في خانة
  "عنوان السيرفر" في شاشة الدخول، أو ابني بـ:
  `flutter build apk --dart-define=API_BASE_URL=http://192.168.1.10:8000`
- على موبايل حقيقي، `php artisan serve` لازم يتشغّل بـ `--host=0.0.0.0` عشان الشبكة توصله.

## 4. اختبارات

```cmd
cd server
php artisan test
```

```cmd
cd mobile_app
flutter analyze
flutter test
```

## مشاكل شائعة

| المشكلة | الحل |
| --- | --- |
| `SQLSTATE[HY000] [1049] Unknown database` | اعمل قاعدة `waqtak` في phpMyAdmin |
| مفيش إشعارات والتطبيق مقفول | فعّل الإشعارات من الإعدادات في التطبيق، واسمح بـ "Alarms & reminders" |
| الإشعارات بتوصل متأخرة | شغّل `php artisan schedule:work` وسيبه مفتوح |
| التطبيق مش بيلاقي السيرفر | اكتب IP الجهاز في خانة السيرفر وشغّل serve بـ `--host=0.0.0.0` |
| الوقت غلط في التذكيرات | الإعدادات ← التوقيت، اختار `Africa/Cairo` |
