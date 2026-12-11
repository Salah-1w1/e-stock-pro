# E-Stock Pro — Mini-projet Développement Web 2

تطبيق ويب ديال تسيير المخزن (gestion de stock) مبني بـ **PHP POO + MySQL + PDO**، مع واجهة بسيطة وواضحة، أدوار (ADMIN / GESTIONNAIRE)، إحصائيات، وتصدير CSV.

---

## 1. فين كاين المشروع وكيفاش تفتحو

- **المسار:** `C:\xampp\htdocs\e-stock-pro`
- **الرابط:** <http://localhost/e-stock-pro/login.php>

### خطوات التشغيل

1. حل **XAMPP Control Panel**.
2. شغّل **Apache** و **MySQL** (Start).
3. حل المتصفح ودخل للرابط: `http://localhost/e-stock-pro/login.php`
4. دخل بأحد الحسابات التجريبية (تحت).

> ملاحظة: المشروع كيخدم على Apache ديال XAMPP. إلا بدّلتي المنفذ (مثلاً 8080)، غادي يولي الرابط `http://localhost:8080/e-stock-pro/login.php`.

---

## 2. الحسابات التجريبية

| الدور | Email | Mot de passe |
|---|---|---|
| ADMIN | `admin@estock.ma` | `password` |
| GESTIONNAIRE | `stock@estock.ma` | `password` |

- **ADMIN**: كيقدر يشوف كلشي + يزيد + يعدل + يحذف + يصدّر CSV + يعدل الكميات.
- **GESTIONNAIRE**: كيقدر يشوف، يبحث، يفلتر، يعدل الكميات (+/-)، ويصدّر CSV. ما كيقدرش يزيد/يعدل/يحذف منتوج.

---

## 3. قاعدة البيانات

- **الاسم:** `gestion_stock_db`
- **الترميز:** `utf8mb4` / `utf8mb4_unicode_ci`
- **السكريبت:** `C:\xampp\htdocs\e-stock-pro\sql\gestion_stock_db.sql`
- **الحالة:** تم إنشاء القاعدة واستيراد السكريبت بنجاح.

### كيفاش تعاود تستورد القاعدة

1. حل phpMyAdmin: <http://localhost/phpmyadmin>
2. اختار `gestion_stock_db` من اليسار.
3. من فوق: **Importer** → اختار الملف `sql/gestion_stock_db.sql` → **Go**.

> تنبيه: السكريبت كيعاود يصايب الجداول، يعني إلا ستوردتيه مرة أخرى غادي تمسح البيانات اللي زدتي. استعملو غير فالأول ولا إلا بغيتي ترجع للبيانات التجريبية.

### إعدادات الاتصال

كاينين فـ `config/database.php`:

```php
private const DB_HOST = '127.0.0.1';
private const DB_NAME = 'gestion_stock_db';
private const DB_USER = 'root';
private const DB_PASS = '';
```

إلا درتي mot de passe لـ root فـ MySQL، بدّل `DB_PASS`.

---

## 4. شنو كاين فالمشروع (Features)

### Authentification
- `login.php`: تسجيل الدخول بـ `password_verify()`.
- تخزين المستخدم فـ `$_SESSION['user']`.
- `session_regenerate_id(true)` بعد الدخول (حماية من session fixation).
- `logout.php`: تدمير الجلسة والكوكي.

### Tableau de bord (`index.php`)
- 3 KPIs محسوبين من MySQL:
  - **Valeur totale du stock** = `SUM(prix * quantite)`.
  - **Nombre de références** = `COUNT(*)`.
  - **Produits en alerte** = عدد المنتجات اللي `quantite <= seuil_alerte`.
- بحث بالاسم + فلتر بالكاتيغوري.
- جدول المنتجات، والسطورة اللي فيها أليرت كتولي حمراء/برتقالية.
- أزرار `+` و `-` لتعديل الكمية مباشرة (POST + PRG).

### CRUD (ADMIN فقط)
- `ajouter.php`: إضافة منتوج مع validation côté serveur.
- `modifier.php`: تعديل منتوج.
- `supprimer.php`: حذف منتوج (POST فقط، مع CSRF).

### Export CSV
- `export.php`: كيولد `inventaire_YYYY-MM-DD.csv`.
- الهيدر: `ID;Libelle;Prix;Quantite;Statut;Categorie`
- الفاصل: `;`
- الحالة: `EN STOCK` ولا `ALERTE STOCK`
- كيستعمل `fputcsv()` + BOM UTF-8 باش Excel يبانو الحروف الفرنسية مزيان.

---

## 5. بنية الملفات

```text
e-stock-pro/
├── config/
│   ├── database.php        # ConnexionBDD (Singleton PDO) + e()
│   └── init.php            # Session, autoload, auth helpers, CSRF, flash
├── classes/
│   ├── Personne.php        # Classe abstraite (nom, prénom, email)
│   ├── Utilisateur.php     # Hérite Personne + motDePasse + role
│   ├── Produit.php         # Entité Produit (encapsulation + validation)
│   └── StockManager.php    # DAO : CRUD, KPIs, recherche, export CSV
├── assets/
│   └── css/
│       └── style.css       # Design (KPIs, tableaux, alertes, formulaires)
├── templates/
│   ├── header.php          # Header + navigation + messages flash
│   └── footer.php          # Footer
├── sql/
│   └── gestion_stock_db.sql
├── index.php               # Dashboard
├── login.php
├── ajouter.php             # Admin
├── modifier.php            # Admin
├── supprimer.php           # Admin (POST)
├── export.php
├── logout.php
└── README.md
```

---

## 6. الأمان المطبق

| الخطر | الحل فالمشروع |
|---|---|
| SQL Injection | Requêtes préparées PDO فكل بلاصة (`prepare` + `execute` / `bindValue`) |
| XSS | دالة `e()` = `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` فكل عرض |
| Validation | validation côté serveur بـ `$erreurs` (ماشي غير HTML) |
| Accès غير مصرح | `exigerConnexion()` و `exigerAdmin()` فكل صفحة محمية |
| PRG (F5) | بعد كل INSERT/UPDATE/DELETE كاين `header('Location: ...'); exit;` |
| CSRF | token فكل POST + `hash_equals()` |
| Session fixation | `session_regenerate_id(true)` بعد login |
| أخطاء PDO | `try/catch (PDOException)` + معالجة الخطأ 1062 (doublon) |
| كلمة السر | مخزنة hash بـ `password_hash()`، والتحقق بـ `password_verify()` |

---

## 7. كيفاش تشرح المشروع للبروف (نقاط سريعة)

1. **POO:**
   - `Personne` classe **abstraite** فيها الخصائص المشتركة.
   - `Utilisateur` كـ**يرث** منها (`extends`) وكيزيد `motDePasse` و `role`.
   - `Produit` فيها **encapsulation**: خصائص `private` + getters/setters + validation.
   - `Produit::estEnAlerte()` و `__toString()` (méthode magique).

2. **PDO:**
   - `ConnexionBDD` **Singleton**: اتصال واحد فقط.
   - `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES = false`.

3. **StockManager (DAO):**
   - كل SQL فبلاصة واحدة.
   - `getAllProduits()` كترجع **objets Produit** ماشي arrays.
   - `getStatistiques()` كتستعمل `SUM` و `COUNT`.

4. **PRG:**
   - مثلاً فـ `index.php`: بعد `+`/`-` كاين redirect باش F5 ما يعاودش العملية.

5. **Export CSV:**
   - `fputcsv($handle, [...], ';')` + headers HTTP + BOM.

---

## 8. سيناريوهات الاختبار

1. دخل بـ `admin@estock.ma / password`.
2. شوف الـ KPIs والمنتوجات اللي فيهم alerte (Souris + Écran).
3. زيد منتوج جديد من **Ajouter un produit**.
4. عدلو من **Modifier**.
5. حيدو من **Supprimer** (confirm).
6. جرب `+` و `-` فجدول المنتجات.
7. جرب البحث والفلتر.
8. صدّر CSV وشوفو فـ Excel.
9. خرج (Déconnexion) ودخل بـ `stock@estock.ma / password`:
   - ما غاديش تشوف أزرار الإضافة/التعديل/الحذف.
   - جرب تدخل مباشرة لـ `ajouter.php` → كيرجعك لـ `index.php`.
10. جرب كلمة سر غالطة → كيبان message d'erreur.
11. جرب تدخل `' OR '1'='1` فكلمة السر → ما كيدخلش (requêtes préparées).

---

## 9. ملاحظات

- التصميم كيستعمل خطوط النظام، يعني ما كاينش اعتماد على الإنترنت.
- التصميم بسيط بحال مشروع طالب: **بلا إيموجيز، بلا gradients، بلا ظلال (shadows)، بلا animations**.
- المشروع مبني على **البنية الأساسية** المطلوبة فالقسم 6 من الموضوع (ماشي MVC). MVC كان **atout اختياري**، ويمكن نزيدوه من بعد إلا بغيتي.
- إلا بغيتي تعرض المشروع، حسن حل XAMPP وقبل ما تبدا تأكد أن Apache و MySQL خدامين.
