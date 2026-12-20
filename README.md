# وقتك / Waqtak

تطبيق تنظيم وقت: يومك كبلوكات وقت، أسبوعك في نظرة واحدة، ومهام ليها موعد نهائي
وتذكير بيوصل في وقته. عربي أول، وإنجليزي من الإعدادات.

A time-organisation app: the day as time blocks, the week in one view, tasks with
deadlines, and reminders that actually arrive. Arabic first, English in settings.

## اللي في النسخة دي

- **بلوكات وقت** — «من 3 لـ5 هعمل كذا»، بتصنيف ولون، وتذكير قبل البداية.
- **تكرار** — يومي، أو أسبوعي على أيام تختارها. السلسلة بتتولّد 120 يوم قدام وبتتطوّل لوحدها.
- **مهام** — موعد نهائي، أولوية، «خلصت» مع ملاحظة إنجاز، وتأخير واضح في العرض.
- **أسبوع كامل** — سبع أيام، البلوكات والمواعيد ظاهرة، والنهاردة متحدد.
- **إشعارات على مسارين** — إشعارات محلية من الموبايل للـ48 ساعة الجاية (بتشتغل أوفلاين
  وبـ exact alarm)، و FCM من السيرفر للباقي.
- **لوحة أدمن على الويب** — كل المستخدمين، خططهم، استخدامهم، إيقاف/تفعيل، وجدول أي
  مستخدم للقراءة فقط.
- **توقيت صح** — كل حاجة مخزّنة UTC وبتتعرض بتوقيت المستخدم، ومعالجة تغيير التوقيت
  الصيفي متختبرة (القاهرة 24 أبريل 2026).

الفلوس (الدخل والمصروفات) مؤجّلة لنسخة 2 — لكن جدول `reminders` فيه `type` جاهز
(`block` / `task` / `bill`) عشان تتضاف من غير إعادة بناء.

## المحتويات

```
waqtak/
  server/          Laravel 13: الـ API + الويب + لوحة الأدمن
  mobile_app/      Flutter: تطبيق الأندرويد
  .github/workflows/android.yml   بناء الـ APK مع كل push على main
  INSTALL-WINDOWS.md   التشغيل على XAMPP خطوة بخطوة
  API.md               كل endpoints الـ API
  DESIGN.md            التوكنز والتصميم
```

## بسرعة

```cmd
cd server
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

وفي تيرمنال تاني (عشان التذكيرات):

```cmd
php artisan schedule:work
```

حسابات جاهزة: `admin@waqtak.test` / `password` و `mo@waqtak.test` / `password`.

التفاصيل الكاملة في [INSTALL-WINDOWS.md](INSTALL-WINDOWS.md).

## التطبيق

```cmd
cd mobile_app
flutter pub get
flutter build apk --release
```

الـ APK في `build/app/outputs/flutter-apk/app-release.apk`. أو سيب GitHub Actions يبنيه
ويرفعه كـ artifact مع كل push على `main`.

## الاختبارات

- السيرفر: `php artisan test` — 36 اختبار (135 assertion) بتغطي المصادقة، التحويل بين
  التوقيتات و DST، التكرار، التذكيرات (إرسال/متأخر/بدون جهاز)، لوحة الأدمن، والويب.
- التطبيق: `flutter analyze` و `flutter test`.
