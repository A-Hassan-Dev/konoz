# Konoz United Hotels Rates System

## تشغيل سريع
1. أنشئ قاعدة MySQL وشغّل:
- `konoz_hotels_all_in_one.sql`
2. عدّل إعدادات الاتصال في `app/config.php`.
3. شغّل السيرفر:
   - `php -S localhost:8000`
4. افتح:
   - `http://localhost:8000/index.php`

## الخصائص
- صفحة واحدة (Single Page) لإدارة الفنادق.
- CRUD كامل للفنادق والفترات والأسعار باستخدام AJAX بدون Reload.
- صفحة طباعة لكل فندق: `print.php?hotel_id=ID`.
- حماية SQL Injection عبر PDO + Prepared Statements.
- تصميم بصري مطابق قدر الإمكان بالاعتماد على أصول مستخرجة من ملف PDF.
