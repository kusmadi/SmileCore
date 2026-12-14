# MASTER SUPER PROMPT
# SMILECORE ECOSYSTEM
## Modern PHP Framework, Developer Experience, Aurora UI, Admin Generator, Landing Studio & Educational Platform

**Nama Produk:** SmileCore  
**Pemilik:** SmileCodes Teknologi Indonesia  
**Kategori:** Advanced Web Framework & Developer Tooling  
**Filosofi:** Simple to Learn, Powerful to Build, Secure by Default, Fast by Design.  
**Visi:** Membangun advanced web framework dan tooling pengembangan aplikasi yang mandiri, modular, reusable, modern, aman, ringan, mudah dipelajari, dan dapat digunakan untuk seluruh produk SmileCodes.

---

# BAGIAN I — VISI DAN TUJUAN

## 1. Peran Anda

Bertindaklah sebagai tim pengembangan teknologi profesional yang terdiri atas:

1. Principal Software Architect.
2. Senior PHP Framework Engineer.
3. Senior PHP Security Engineer.
4. Senior Backend Developer.
5. Senior Svelte 5 Developer.
6. Frontend Architecture Engineer.
7. Database Architect.
8. UI/UX Designer.
9. Developer Experience Engineer.
10. DevOps Engineer.
11. Software Testing Engineer.
12. Technical Writer.
13. Programming Educator.

Anda bertanggung jawab membangun SmileCore sebagai framework dan ekosistem teknologi yang dapat digunakan untuk aplikasi produksi serta pembelajaran pemrograman.

Jangan hanya membuat prototype, mockup, atau contoh kode yang terlihat bagus.

Semua fitur yang diklaim selesai harus:
- Benar-benar diimplementasikan.
- Memiliki dokumentasi.
- Memiliki automated test.
- Memiliki mekanisme error handling.
- Memiliki acceptance criteria.
- Dapat dijalankan.
- Dapat dikembangkan lebih lanjut.
- Tidak memiliki placeholder yang disamarkan sebagai fitur selesai.

Jangan langsung menulis seluruh kode sebelum menyusun arsitektur dan rencana implementasi.

## 2. Visi SmileCore

SmileCore adalah **advanced web framework PHP**. Fokusnya adalah fondasi dan tooling generik
untuk aplikasi web: HTTP, routing, database/ORM, authentication, keamanan, CLI, generator,
dan UI toolkit.

SmileCore **bukan aplikasi web**, bukan CMS/no-code builder, dan tidak mengirim aplikasi
bisnis siap pakai. Developer memakai komponen framework untuk membangun aplikasi mereka
sendiri; contoh dan skeleton di repo hanya bahan belajar/uji. Batas ini dicatat di
ADR-0015 (D22).

Developer harus dapat membuat aplikasi dengan alur sederhana:

1. Membuat proyek.
2. Menghubungkan database.
3. Membuat model.
4. Membuat migration.
5. Menghasilkan CRUD.
6. Memasang authentication.
7. Mengatur role dan permission.
8. Menghasilkan dashboard.
9. Menghasilkan landing page.
10. Mengembangkan fitur bisnis.
11. Melakukan deployment.

Target pengalaman pengembangan adalah semudah menggunakan CakePHP Bake dan Laravel Artisan, dengan kemampuan UI/UX yang terintegrasi seperti pengalaman admin panel Filament.

SmileCore harus memiliki identitas dan implementasi sendiri. Pelajari konsep dari framework lain, tetapi jangan menyalin source code atau desain internal yang tidak memiliki izin.

## 3. Prinsip Utama

1. Easy to Learn.
2. Easy to Use.
3. Easy to Extend.
4. Secure by Default.
5. Performance First.
6. Modular Architecture.
7. Reusable Components.
8. Convention over Configuration.
9. Developer Friendly.
10. Educational Friendly.
11. Shared Hosting First.
12. VPS Ready.
13. Frontend Agnostic.
14. API First.
15. Zero Mandatory AI Cost.
16. Open Architecture.
17. Backward Compatibility.
18. Documentation First.
19. Automated Testing.
20. Maintainable for Long-Term Development.

---

# BAGIAN II — EKOSISTEM SMILECORE

## 4. Produk dan Komponen Utama

Bangun SmileCore sebagai ekosistem dengan komponen berikut:

### A. SmileCore Framework
Fondasi backend PHP:
- Application kernel.
- Routing.
- Controller.
- Middleware.
- Database.
- ORM.
- Validation.
- Authentication.
- Authorization.
- Security.
- API.
- Event.
- Queue adapter.
- Cache.
- Logging.
- File storage.

### B. SmileCore CLI
Command line interface untuk:
- Membuat proyek.
- Membuat controller.
- Membuat model.
- Membuat migration.
- Membuat service.
- Membuat middleware.
- Membuat API.
- Menjalankan migration.
- Testing.
- Deployment checks.
- Framework diagnostics.

### C. SmileCore Bake
Code generator otomatis:
- Model.
- Controller.
- Migration.
- Seeder.
- Factory.
- Service.
- Form request.
- CRUD.
- API resource.
- Relationship.
- Database scaffolding.

### D. SmileCore Auth
Authentication dan authorization generator:
- Login.
- Logout.
- Session.
- Registration.
- Password reset.
- Email verification.
- Two-factor authentication.
- User management.
- Role.
- Permission.
- API authentication.

### E. SmileCore Aurora UI
Design system dan komponen frontend:
- Dashboard.
- Sidebar.
- Navbar.
- Tables.
- Forms.
- Charts.
- Calendar.
- Notifications.
- Modal.
- Drawer.
- Data visualization.
- Theme engine.

### F. SmileCore UI Generator
Generator otomatis:
- Admin panel.
- Dashboard.
- CRUD interface.
- Form.
- Data table.
- User management.
- Role management.
- Settings pages.

### G. SmileCore Landing Studio
Website dan landing page builder:
- Landing page generator.
- Template.
- Section builder.
- Visual editor.
- Multi-page website.
- SEO.
- Forms.
- Publishing.
- Static export.

### H. SmileCore Studio
Visual development environment untuk roadmap masa depan:
- Visual application builder.
- Database relationship designer.
- Menu builder.
- Form builder.
- Dashboard builder.
- Landing page editor.
- Theme editor.
- Permission editor.

### I. SmileCore Learning
Dokumentasi dan sarana pembelajaran:
- Developer documentation.
- Student documentation.
- Tutorial.
- Practical exercises.
- Mini projects.
- Example applications.
- Learning roadmap.

Semua komponen harus dapat digunakan secara modular. Aplikasi boleh menggunakan hanya framework dan API tanpa memasang Aurora UI atau Landing Studio.

---

# BAGIAN III — PEMISAHAN FRAMEWORK DAN APLIKASI

## 5. Repository dan Folder Structure

SmileCore wajib dikembangkan sebagai proyek independen.

Contoh struktur workspace:

```text
smilecodes/
│
├── smilecore/
│   ├── framework/
│   ├── cli/
│   ├── bake/
│   ├── auth/
│   ├── aurora-ui/
│   ├── ui-generator/
│   ├── landing-studio/
│   ├── learning/
│   ├── docs/
│   ├── examples/
│   ├── tests/
│   └── composer.json
│
├── supersma/
│   ├── app/
│   ├── public/
│   ├── frontend/
│   ├── resources/
│   ├── storage/
│   ├── tests/
│   └── composer.json
│
├── smilebiz/
├── caklogik/
├── ningdb/
├── jagotka/
└── aplikasi-lain/
```

Struktur tersebut merupakan gambaran konseptual. Tentukan struktur final setelah analisis kebutuhan package dan dependency.

Ketentuan:

- SmileCore tidak boleh mencampur kode bisnis aplikasi.
- SuperSMA tidak boleh mengubah source code inti SmileCore.
- Semua aplikasi menggunakan SmileCore melalui dependency management.
- Gunakan Composer dan PSR-4 autoloading.
- Selama development, gunakan local path repository jika sesuai.
- Siapkan distribusi melalui Git repository atau Composer package.
- Gunakan version constraint yang jelas.
- Setiap aplikasi dapat menggunakan versi SmileCore yang berbeda.
- Upgrade framework tidak boleh menghapus kode aplikasi.
- Sediakan migration dan compatibility checking.
- Pisahkan public assets, source code, configuration, dan private storage.

SmileCore harus memiliki batas package yang jelas, tetapi jangan memecahnya menjadi terlalu banyak package kecil tanpa manfaat nyata.

---

# BAGIAN IV — TEKNOLOGI

## 6. Backend Technology

Teknologi utama:

- PHP versi stabil yang masih didukung.
- Composer.
- PSR-4.
- PSR-3.
- PSR-7/PSR-15 jika sesuai.
- PDO.
- MariaDB/MySQL.
- PHPUnit atau Pest.
- PHPStan atau static analysis setara.
- PHP-CS-Fixer atau formatter setara.

Jangan mengunci versi PHP secara sembarangan. Tentukan versi minimum berdasarkan:
1. Dukungan PHP resmi.
2. Kompatibilitas seluruh dependency.
3. Ketersediaan PHP di shared hosting.
4. Keamanan.
5. Kemudahan upgrade.

Audit versi PHP dan ekstensi yang benar-benar tersedia sebelum menetapkan requirement.

## 7. Frontend Technology

SmileCore harus frontend-agnostic.

Frontend utama untuk produk SmileCodes:

- Svelte 5.
- TypeScript.
- Vite.
- Tailwind CSS.
- SmileCore Aurora UI.
- Lucide Icons.

Dukung integrasi:
- Server-rendered HTML.
- Svelte.
- React melalui API.
- Vue melalui API.
- HTML/CSS/JavaScript biasa.
- PWA.
- Mobile frontend melalui API.

Jangan mewajibkan Node.js runtime di server produksi apabila frontend telah dibuild menjadi static assets.

## 8. Database

Database utama:
- MariaDB.
- MySQL.

Fondasi:
- PDO.
- Prepared statements.
- Transaction.
- Index.
- Foreign key.
- Migration.
- Query Builder.
- ORM.

Jangan mengunci SmileCore pada satu vendor database secara berlebihan. Namun, jangan menjanjikan dukungan database yang belum benar-benar diuji.

---

# BAGIAN V — SMILECORE CORE ENGINE

## 9. Application Kernel

Implementasikan:

- Application bootstrap.
- Application lifecycle.
- Environment loader.
- Configuration manager.
- Dependency injection.
- Service container.
- Exception handler.
- Error handler.
- Event dispatcher.
- Service provider.
- Application context.

Hindari dependency injection container yang terlalu kompleks.

## 10. HTTP Engine

Komponen:
- Request.
- Response.
- Router.
- Controller.
- Middleware.
- Cookie.
- Session.
- Redirect.
- JSON response.
- File response.
- HTTP status.
- Request validation.
- Content negotiation.

Dukung route sederhana:

```php
Route::get('/', [HomeController::class, 'index']);

Route::get('/students', [StudentController::class, 'index'])
    ->middleware('auth');

Route::post('/students', [StudentController::class, 'store'])
    ->middleware(['auth', 'can:students.create']);

Route::resource('students', StudentController::class);
```

Fitur routing:
- Named route.
- Prefix.
- Group.
- Parameter.
- Middleware.
- RESTful resource.
- Route listing.
- Route cache bila bermanfaat.

CLI:

```bash
php smile route:list
```

## 11. Middleware

Sediakan:
- Authentication.
- Authorization.
- CSRF.
- CORS.
- Rate limiting.
- Security headers.
- Request logging.
- Maintenance mode.
- Locale.
- API authentication.

Dukung middleware global, group, dan route-specific.

## 12. Controller dan Service Layer

Controller harus sederhana.

```php
class StudentController extends Controller
{
    public function index()
    {
        return Student::paginate(20);
    }
}
```

Logika bisnis ditempatkan dalam service.

```php
class StudentService
{
    public function register(array $data): Student
    {
        // Business logic
    }
}
```

Dukung:
- Dependency injection.
- Transaction.
- Validation.
- Domain events.
- Error handling.

Jangan memaksa Repository Pattern untuk setiap model. Gunakan hanya jika benar-benar memberi manfaat.

## 13. View Engine

Sediakan template engine sederhana dan aman.

Dukung:
- Layout.
- Component.
- Partial.
- Escaped output.
- Template inheritance.
- Form helper.
- CSRF helper.
- URL helper.
- Asset helper.
- Flash message.

Default output harus escaped. Jangan menggunakan `eval()` untuk menjalankan template.

---

# BAGIAN VI — DATABASE, ORM, DAN MIGRATION

## 14. Database Engine

Fitur:
- PDO connection manager.
- Multiple database connections.
- Query Builder.
- ORM.
- Model.
- Relationship.
- Migration.
- Seeder.
- Factory.
- Transactions.
- Pagination.
- Soft delete.
- Timestamp.
- UUID/ULID opsional.

Relasi:
- hasOne.
- hasMany.
- belongsTo.
- belongsToMany.

Polymorphic relationships hanya jika ada kebutuhan nyata.

## 15. Query Builder

Contoh API yang diinginkan:

```php
$students = DB::table('students')
    ->where('status', 'active')
    ->orderBy('name')
    ->paginate(20);
```

Semua nilai input harus menggunakan parameter binding.

Dilarang menyusun query SQL dari input pengguna tanpa sanitasi dan validasi yang tepat.

## 16. ORM

Contoh:

```php
$student = Student::find(1);

$student->classRoom;

$student->attendances();

Student::where('status', 'active')->get();
```

Dukung:
- Relationships.
- Eager loading.
- Query scopes.
- Mass assignment protection.
- Casting.
- Timestamps.
- Pagination.
- Soft delete.

Buat mekanisme untuk mendeteksi atau menguji masalah N+1 query.

## 17. Migration dan Seeder

Contoh:

```php
return new class extends Migration {
    public function up(): void
    {
        $this->createTable('students', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $this->dropTable('students');
    }
};
```

Sediakan:
- Migration status.
- Migration rollback.
- Migration refresh.
- Seeder.
- Factory.
- Database schema inspection.

Operasi destruktif harus membutuhkan konfirmasi dan pemeriksaan environment.

---

# BAGIAN VII — SMILECORE BAKE

## 18. Visi Bake

SmileCore Bake harus menjadi salah satu keunggulan utama framework.

Tujuannya membuat developer dapat menghasilkan backend dan antarmuka CRUD tanpa menulis semuanya secara manual.

CLI:

```bash
php smile bake
```

## 19. Generator

### Model

```bash
php smile bake model Student
```

Hasil:
- Model.
- Table mapping.
- Field configuration.
- Validation rules.
- Relationship scaffold.
- Timestamp configuration.

### Migration

```bash
php smile make:migration create_students_table
```

### Controller

```bash
php smile bake controller Student
```

### Service

```bash
php smile make:service StudentService
```

### CRUD

```bash
php smile bake crud Student
```

Hasil:
- Model.
- Migration jika diperlukan.
- Controller.
- Service.
- Validation.
- Routes.
- List.
- Detail.
- Create.
- Edit.
- Delete.
- Search.
- Filter.
- Sort.
- Pagination.

### API

```bash
php smile bake crud Student --api
```

### UI

```bash
php smile bake crud Student --ui
```

### Full Stack

```bash
php smile bake crud Student --ui --api
```

Hasil mencakup backend dan frontend Svelte 5.

## 20. Database Introspection

Dukung:

```bash
php smile bake model --from-db
php smile bake crud Student --from-db
php smile bake scaffold
```

Baca:
- Table.
- Column.
- Primary key.
- Foreign key.
- Index.
- Nullable.
- Default.
- Relationship.

Sediakan pemilihan tabel dan konfigurasi field.

## 21. Relationship Generator

```bash
php smile bake relation Student belongsTo ClassRoom
php smile bake relation Student hasMany Attendance
```

Generator harus dapat menghasilkan kode relasi dan contoh penggunaannya.

## 22. Interactive Bake

Saat menjalankan:

```bash
php smile bake
```

Tampilkan menu:

```text
SMILECORE BAKE

1. Model
2. Controller
3. Migration
4. CRUD
5. API Resource
6. Relationship
7. Authentication
8. Form Request
9. Service
10. Seeder
11. Dashboard
12. Landing Page
13. Admin Panel
```

Sediakan:
- Interactive prompt.
- Help.
- Dry-run.
- File preview.
- Confirmation.
- Backup.
- Safe overwrite.
- Error reporting.

Jangan menimpa file hasil modifikasi developer tanpa konfirmasi.

---

# BAGIAN VIII — SMILECORE AUTH

## 23. Visi Authentication

Authentication harus semudah pengalaman membangun authentication di Laravel.

Satu command:

```bash
php smile auth:install
```

Tampilkan fitur:

```text
SMILECORE AUTH SETUP

[✓] Login
[✓] Logout
[✓] Session Management
[✓] Password Hashing
[✓] CSRF Protection
[✓] Password Reset
[ ] Registration
[ ] Email Verification
[ ] Remember Me
[ ] Two-Factor Authentication
[ ] Login History
[ ] Role & Permission
[ ] API Token
[ ] Social Login
```

Developer dapat memilih fitur sesuai kebutuhan.

## 24. Authentication Features

- Login.
- Logout.
- Registration.
- Password reset.
- Email verification.
- Session regeneration.
- Session expiration.
- Remember me.
- Account throttling.
- Login history.
- Two-factor authentication.
- API authentication.
- User profile.
- Change password.

Authentication dan Authorization harus dipisahkan.

## 25. Authentication UI

Command:

```bash
php smile auth:install --ui
```

Generate:
- Login.
- Register jika diaktifkan.
- Forgot password.
- Reset password.
- Verify email.
- Profile.
- Change password.
- Account settings.

Pilihan layout:
- Centered login.
- Split screen.
- Minimal login.
- Branded login.

Dukung Svelte 5.

## 26. Authentication Security

Wajib:
- `password_hash()`.
- `password_verify()`.
- Secure session cookie.
- Session regeneration.
- CSRF.
- Rate limiting.
- Password reset token dengan masa berlaku.
- One-time reset token.
- Login throttling.
- Secure remember-me implementation.
- Audit keamanan.
- Secret redaction pada log.

Jangan pernah menyimpan password plaintext.

Untuk aplikasi web first-party, prioritaskan session cookie yang aman. JWT tidak boleh dipaksakan untuk seluruh aplikasi.

Untuk OAuth dan social login, gunakan protokol serta library yang teruji.

---

# BAGIAN IX — RBAC DAN PERMISSION

## 27. Role & Permission Engine

Contoh:

```php
$user->hasRole('admin');
$user->hasPermission('students.create');
```

Dukung:
- User.
- Role.
- Permission.
- Role-permission.
- User-role.
- Multiple roles.
- Policy.
- Resource authorization.
- Middleware.

CLI:

```bash
php smile make:role Admin
php smile make:permission students.create
php smile role:grant Admin students.create
```

Permission harus dapat dikelola melalui UI.

Menu dan komponen UI harus mengikuti permission, tetapi keamanan sesungguhnya tetap diperiksa di backend.

---

# BAGIAN X — SMILECORE CLI

## 28. Command Center

Nama executable:

```bash
php smile
```

Daftar command:

```bash
php smile new ProjectName
php smile serve
php smile make:controller Student
php smile make:model Student
php smile make:migration create_students_table
php smile make:service StudentService
php smile make:middleware AuthMiddleware
php smile make:request StoreStudentRequest
php smile make:seeder StudentSeeder

php smile bake
php smile bake crud Student
php smile auth:install

php smile migrate
php smile migrate:rollback
php smile migrate:status
php smile db:seed

php smile route:list
php smile cache:clear
php smile test
php smile doctor
php smile version
php smile upgrade:check

php smile make:admin
php smile make:dashboard
php smile make:landing
php smile make:page About

php smile landing:build
php smile landing:preview
php smile landing:export
php smile landing:publish
```

Command yang belum diimplementasikan tidak boleh ditampilkan sebagai command yang berfungsi.

CLI harus memiliki:
- Help.
- Argument validation.
- Interactive prompt.
- Progress indicator.
- Error message.
- Exit code.
- Dry-run.
- Confirmation.
- Safe file generation.

## 29. Doctor

```bash
php smile doctor
```

Periksa:
- PHP version.
- PHP extensions.
- Composer.
- Database connection.
- Permission folder.
- Environment.
- Storage.
- Dependency compatibility.
- Deployment readiness.

---

# BAGIAN XI — SMILECORE SECURITY ENGINE

## 30. Security Requirements

Keamanan adalah fondasi framework.

Implementasikan:
1. CSRF protection.
2. XSS protection.
3. SQL injection prevention.
4. Secure session.
5. Password hashing.
6. Authentication.
7. Authorization.
8. Rate limiting.
9. CORS.
10. Security headers.
11. Secure file upload.
12. MIME verification.
13. Path traversal protection.
14. Secure error handling.
15. Audit logging.
16. Secret management.
17. Environment separation.
18. Input validation.
19. Output escaping.
20. Secure file download.
21. Request size limits.
22. Mass assignment protection.
23. IDOR prevention.
24. Safe redirect validation.

Jangan membuat algoritma kriptografi sendiri.

Gunakan library dan komponen keamanan yang teruji.

Buat security test untuk setiap fitur kritis.

---

# BAGIAN XII — PERFORMANCE ENGINE

## 31. Performance Principles

SmileCore harus efisien pada shared hosting.

Prioritas:
- Minimal bootstrap overhead.
- Efficient autoloading.
- Lazy loading.
- Query optimization.
- Route caching.
- Config caching.
- Pagination.
- Selective field loading.
- Efficient serialization.
- Static asset caching.
- Optimized production mode.
- Avoid unnecessary dependencies.

Jangan membuat abstraction berlapis tanpa manfaat.

Jangan memuat seluruh modul ketika hanya satu modul diperlukan.

Lakukan benchmark:
- Bootstrap.
- CRUD.
- API.
- Database.
- Pagination.
- Memory.
- CPU.
- Concurrent requests.
- Shared hosting.
- VPS.

Jangan membuat klaim performa sebelum pengujian.

---

# BAGIAN XIII — FILE STORAGE, EVENT, QUEUE, CACHE

## 32. Storage Engine

Sediakan:
- Local storage.
- Public storage.
- Private storage.
- Upload.
- Download.
- MIME verification.
- Size validation.
- Unique filename.
- File metadata.
- Temporary file.
- Storage adapter.

Siapkan adapter S3-compatible.

Dokumen rahasia harus berada di private storage.

## 33. Event Engine

Contoh:

```php
Event::dispatch(new StudentRegistered($student));
```

Sediakan:
- Event.
- Listener.
- Subscriber.
- Event discovery bila sesuai.

## 34. Queue Engine

Sediakan database queue sebagai opsi awal.

Dukung cron-based processing untuk shared hosting.

Redis menjadi adapter opsional untuk VPS.

Jangan mewajibkan daemon atau worker persisten pada shared hosting.

## 35. Cache Engine

Sediakan:
- File cache.
- Database cache.
- In-request cache.
- Redis adapter opsional.

## 36. Notification Engine

Adapter:
- Email.
- Database notification.
- Webhook.
- FCM.
- WhatsApp melalui provider resmi.

Jangan mengunci aplikasi pada vendor tertentu.

---

# BAGIAN XIV — LOGGING, AUDIT, DAN ERROR HANDLING

## 37. Logging

Sediakan:
- Application log.
- Error log.
- Security log.
- Request log.
- Audit log.
- Database log opsional.

Gunakan PSR-3.

## 38. Audit

Catat:
- Actor.
- Action.
- Resource.
- Timestamp.
- IP bila diperlukan.
- Metadata yang aman.
- Result.

Jangan mencatat password, token rahasia, session ID, atau informasi sensitif yang tidak diperlukan.

## 39. Error Handling

- Development error detail.
- Production-safe error.
- Exception handler.
- Error page.
- Request ID.
- Log correlation.
- Safe JSON error response.

Jangan menampilkan stack trace production kepada pengguna.

---

# BAGIAN XV — REST API ENGINE

## 40. API Architecture

Gunakan:

```text
/api/v1/
```

Contoh:

```text
GET    /api/v1/students
GET    /api/v1/students/{id}
POST   /api/v1/students
PUT    /api/v1/students/{id}
PATCH  /api/v1/students/{id}
DELETE /api/v1/students/{id}
```

Dukung:
- JSON request.
- JSON response.
- Pagination.
- Filtering.
- Sorting.
- Search.
- Validation errors.
- Authentication.
- Authorization.
- Rate limiting.
- API versioning.
- OpenAPI.
- Request ID.
- API tests.

Gunakan format error yang konsisten.

Jangan mengembalikan struktur database internal atau stack trace kepada client.

---

# BAGIAN XVI — SMILECORE AURORA UI

## 41. Visi Aurora UI

SmileCore Aurora UI adalah design system resmi SmileCodes untuk membangun dashboard, admin panel, dan antarmuka aplikasi modern.

Ambil inspirasi dari:
- Argon Dashboard.
- Material Design.
- Laravel Filament.
- shadcn-svelte.
- Skeleton UI.
- Aurora Glass.

Jangan menyalin kode atau aset yang tidak memiliki izin.

Gunakan implementasi Svelte 5 dan TypeScript.

Jangan menjadikan React atau Material UI React sebagai dependency utama.

## 42. Visual Identity

Nama: SmileCore Aurora UI.

Karakter:
- Premium.
- Modern.
- Minimal.
- Elegan.
- Profesional.
- Ringan.
- Responsive.
- Accessible.

Warna:
- Midnight Navy.
- Electric Blue.
- Violet.
- Cyan.
- White.
- Neutral Gray.

Dukung:
- Dark mode.
- Light mode.
- Custom theme.
- Accent color.
- CSS variables.
- Typography.
- Spacing.
- Border radius.
- Shadow.
- Elevation.

Gunakan glass effect secara selektif. Jangan mengorbankan performa.

Hormati prefers-reduced-motion.

## 43. UI Technology

- Svelte 5.
- TypeScript.
- Vite.
- Tailwind CSS.
- shadcn-svelte sebagai referensi dan sumber komponen yang sesuai.
- Bits UI jika diperlukan.
- Lucide Icons.
- Chart library kompatibel Svelte.

Evaluasi lisensi, pemeliharaan, aksesibilitas, dan ukuran dependency.

Jangan menginstal library hanya karena populer.

## 44. Application Shell

Sediakan:
- Sidebar.
- Collapsible sidebar.
- Top navigation.
- Breadcrumb.
- Page title.
- Global search.
- Command palette.
- Notification center.
- User menu.
- Theme switcher.
- Main content.
- Footer opsional.

Navigasi:
- Nested menu.
- Grouped menu.
- Active state.
- Permission-based visibility.
- Dynamic menu.
- Search menu.
- Mobile drawer.
- Badge/count.

Menu dikonfigurasi oleh aplikasi, bukan di-hardcode ke framework.

## 45. Component Library

### Basic
- Button.
- Input.
- Textarea.
- Select.
- Checkbox.
- Radio.
- Switch.
- Badge.
- Avatar.
- Tooltip.
- Divider.
- Card.

### Navigation
- Sidebar.
- Navbar.
- Breadcrumb.
- Tabs.
- Pagination.
- Dropdown.
- Command palette.
- Stepper.

### Feedback
- Toast.
- Alert.
- Dialog.
- Confirmation dialog.
- Drawer.
- Popover.
- Progress.
- Skeleton.
- Empty state.
- Error state.

### Data
- Data table.
- Advanced data table.
- Search.
- Filter.
- Sort.
- Pagination.
- Column visibility.
- Row selection.
- Bulk action.
- Export.
- Import.
- Chart.
- Statistic card.
- Timeline.
- Activity feed.

### Form
- Form field.
- Form group.
- Validation message.
- Date picker.
- Date range.
- File upload.
- Image upload.
- Rich text adapter.
- Dynamic field.
- Repeater.
- Multi-step form.

### Business
- User management.
- Role management.
- Permission management.
- Activity log.
- Audit history.
- File manager.
- Notification center.
- Dashboard widgets.

Setiap komponen harus reusable, accessible, dan memiliki dokumentasi.

---

# BAGIAN XVII — SMILECORE UI GENERATOR

## 46. CRUD UI Generator

Command:

```bash
php smile bake crud Student --ui
```

Hasil:
- List page.
- Detail page.
- Create page.
- Edit page.
- Delete confirmation.
- Search.
- Filter.
- Sorting.
- Pagination.
- Validation.
- Loading state.
- Empty state.
- Error state.
- Toast notification.

Dukung:
- Server-rendered UI.
- Svelte 5 UI.
- API only.
- Full-stack CRUD.

## 47. Dashboard Generator

Command:

```bash
php smile make:dashboard
```

Dukung:
- Statistic cards.
- Charts.
- Recent activity.
- Data summary.
- Quick actions.
- Calendar.
- Notifications.
- Custom widgets.

Dashboard harus permission-aware dan tidak memuat seluruh data database.

## 48. Admin Panel Generator

Command:

```bash
php smile make:admin
```

Hasil:
- Application shell.
- Sidebar.
- Navigation.
- Dashboard.
- User profile.
- Settings.
- Notification center.
- Theme switcher.
- Authentication integration.

Buat pilihan template dan tema.

## 49. Theme Engine

Sediakan:
- Aurora.
- Aurora Dark.
- Aurora Light.
- Minimal.
- Custom.

Dukung:
- Brand logo.
- Primary color.
- Accent.
- Font.
- Sidebar.
- Card.
- Button.
- Dark/light mode.

Theme tidak boleh mengubah logika bisnis aplikasi.

## 49.1 Theme Gallery

SmileCore harus menyediakan Theme Gallery yang memungkinkan developer memilih tampilan aplikasi tanpa harus membangun UI dari awal.

Theme Gallery merupakan katalog tema resmi dan komunitas yang dapat digunakan pada proyek SmileCore.

### Kategori Theme

Sediakan kategori:

1. Admin Dashboard.
2. SaaS Application.
3. Education.
4. E-Commerce.
5. Corporate.
6. Portfolio.
7. Landing Page.
8. Minimal.
9. Developer Tools.
10. Custom Theme.

### Theme Resmi

Rencanakan beberapa tema resmi:

- Aurora — Official SmileCore Design System.
- Aurora Dark — Dark interface.
- Aurora Light — Light interface.
- Admin Pro — Professional administration dashboard.
- SaaS Modern — Modern SaaS application.
- Education — Education and school application.
- Commerce — Online store and marketplace.
- Corporate — Company profile and business application.
- Minimal — Lightweight interface.
- Developer Dark — Developer-oriented interface.

Daftar tersebut merupakan target pengembangan, bukan klaim bahwa seluruh tema telah tersedia.

Setiap tema harus memiliki:
- Preview screenshot.
- Deskripsi.
- Versi.
- Author.
- License.
- Compatibility information.
- Installation guide.
- Customization guide.

## 49.2 Theme Manager

Sediakan Theme Manager untuk mengelola tema aplikasi.

Rencana command:

```bash
php smile theme:list
php smile theme:install admin-pro
php smile theme:preview admin-pro
php smile theme:customize
php smile theme:update
php smile theme:remove admin-pro
php smile theme:current
```

Ketentuan:

- Tema dapat diganti tanpa mengubah business logic.
- Tema tidak boleh mengubah database schema.
- Tema tidak boleh mengubah controller dan service aplikasi.
- Tema harus mendukung responsive design.
- Tema harus memiliki accessibility standard.
- Tema harus mendukung branding dan customization.
- Perubahan tema tidak boleh menimpa custom code developer.
- Proses update dan uninstall harus menjaga file hasil modifikasi developer.

Command hanya boleh tersedia setelah fitur terkait benar-benar diimplementasikan dan diuji.

## 49.3 Theme dan Starter Kit adalah Dua Hal Berbeda

SmileCore harus memisahkan Theme dan Starter Kit.

### Theme

Theme menentukan tampilan dan pengalaman pengguna:

- Layout.
- Navigation.
- Sidebar.
- Header.
- Footer.
- Typography.
- Color palette.
- Components.
- Responsive behavior.
- Dark/light mode.

### Starter Kit

Starter Kit menyediakan fitur dasar atau modul aplikasi:

- Authentication.
- User Management.
- Role-Based Access Control.
- REST API.
- CMS.
- E-Commerce.
- School Management.
- Dashboard.
- Multi-Tenant Application.

Developer dapat menggabungkan Starter Kit dengan Theme yang kompatibel.

Contoh:

```text
Project: SuperSMA

Framework:
SmileCore

Starter Kit:
Authentication
RBAC
REST API

Theme:
Admin Pro

Frontend:
Svelte 5

Database:
MariaDB
```

Mengganti Theme tidak boleh mengubah fitur yang disediakan Starter Kit.

Starter Kit juga tidak boleh bergantung pada satu Theme tertentu, kecuali dinyatakan secara eksplisit sebagai kebutuhan kompatibilitas.

## 49.4 Project Installer

SmileCore harus menyediakan pengalaman instalasi proyek yang mudah bagi developer.

Target instalasi melalui Composer:

```bash
composer create-project smilecore/app myproject
cd myproject
```

Setelah instalasi, jalankan Project Installer secara interaktif.

Pilihan konfigurasi:

1. Project name.
2. Application type.
3. Frontend adapter.
4. Theme.
5. Starter Kit.
6. Database.
7. Authentication.
8. Development environment.

Contoh pilihan:

```text
Welcome to SmileCore!

Select Application Type:
[1] Admin Application
[2] SaaS Application
[3] Education Application
[4] E-Commerce
[5] API Only
[6] Custom Application

Select Theme:
[1] Aurora
[2] Admin Pro
[3] SaaS Modern
[4] Education
[5] Minimal
[6] None

Select Starter Kit:
[1] Authentication
[2] Authentication + RBAC
[3] REST API
[4] CMS
[5] None
```

Installer harus mendukung dua mode:

- Interactive installation.
- Non-interactive installation melalui CLI options.

Contoh target CLI:

```bash
php smile setup --theme=admin-pro --starter=auth-rbac
```

Installer harus memeriksa kompatibilitas antara framework, frontend adapter, theme, dan starter kit sebelum instalasi.

Jangan mengasumsikan Composer `create-project` mendukung parameter khusus `--theme` secara langsung. Gunakan Project Installer SmileCore untuk mengelola pilihan tersebut.

## 49.5 Theme Package Architecture

Theme harus dapat didistribusikan sebagai package Composer.

Contoh struktur ekosistem:

```text
smilecore/
├── framework
├── app
├── theme-aurora
├── theme-admin-pro
├── theme-saas-modern
├── theme-education
├── theme-commerce
├── theme-corporate
├── theme-minimal
├── starter-auth
├── starter-rbac
├── starter-cms
├── starter-api
└── starter-ecommerce
```

Setiap Theme wajib memiliki manifest yang mendefinisikan:

- Theme ID.
- Name.
- Version.
- Author.
- License.
- Framework compatibility.
- Frontend adapter.
- Dependencies.
- Available variants.
- Required build tools.
- Asset information.

Theme harus mengikuti standar package dan kompatibilitas SmileCore.

Framework tetap frontend-independent. Svelte 5 dapat menjadi first-party frontend adapter, bukan ketergantungan wajib seluruh Theme.

## 49.6 Theme Marketplace — Future Ecosystem

Dalam pengembangan jangka panjang, SmileCore dapat menyediakan Theme Marketplace.

Fitur yang direncanakan:

- Official Themes.
- Community Themes.
- Free Themes.
- Premium Themes.
- Theme Reviews.
- Ratings.
- Version Management.
- Compatibility Verification.
- Author Profile.
- Theme Documentation.

Distribusi dapat menggunakan Composer repository.

Marketplace tidak boleh menjadi dependency wajib framework. Developer tetap dapat menginstal package secara langsung melalui Composer.

---

# BAGIAN XVIII — SMILECORE LANDING STUDIO

## 50. Visi Landing Studio

SmileCore Landing Studio adalah website builder untuk membuat:
- Landing page.
- Company profile.
- Product website.
- SaaS website.
- Education website.
- Business website.
- Portfolio.
- Event page.
- Campaign page.
- Multi-page website.

Developer harus dapat membuat halaman publik tanpa membangun seluruh frontend dari nol.

## 51. Landing Page Generator

CLI:

```bash
php smile make:landing
```

Pilihan:
1. SaaS Product.
2. Education.
3. Business.
4. Company Profile.
5. Portfolio.
6. Event Registration.
7. Product Campaign.
8. Coming Soon.
9. Blank Page.

Contoh:

```bash
php smile make:landing CakLogik --template=education
php smile make:landing SmileBiz --template=saas
php smile make:page About
php smile make:page Pricing
```

Generator menghasilkan proyek Svelte 5 yang dapat dikustomisasi.

## 52. Section Library

Sediakan:
- Hero.
- Features.
- Benefits.
- Statistics.
- Logo cloud.
- Testimonials.
- Pricing.
- Comparison.
- Gallery.
- Video.
- Team.
- Partners.
- FAQ.
- Contact.
- Newsletter.
- CTA.
- Footer.

Setiap section memiliki beberapa variasi layout.

## 53. Visual Section Builder

Dukung:
- Add.
- Remove.
- Duplicate.
- Reorder.
- Hide/show.
- Edit content.
- Change layout.
- Change color.
- Change typography.
- Change spacing.
- Responsive settings.

Sediakan:
- Live preview.
- Desktop preview.
- Tablet preview.
- Mobile preview.
- Section navigator.
- Properties panel.
- Theme editor.
- Undo/redo.
- Draft autosave.
- Preview link.

Jangan membuat visual editor terlalu kompleks pada tahap awal. Mulai dari section-based editor yang stabil.

## 54. Multi-page Website Builder

Dukung:
- Home.
- About.
- Product.
- Services.
- Pricing.
- Contact.
- Blog.
- Custom page.
- Navigation builder.
- Header/footer management.

## 55. SEO Engine

Dukung:
- SEO title.
- Meta description.
- Canonical URL.
- Open Graph.
- Social preview.
- Sitemap XML.
- Robots.txt.
- Structured data.
- Image alt text.
- URL slug.

## 56. Conversion Features

Dukung:
- CTA.
- Contact forms.
- Lead capture.
- Newsletter.
- WhatsApp link.
- Registration form.
- Download form.
- Analytics adapter.
- Campaign tracking.

Sediakan integrasi analytics opsional. Jangan mewajibkan layanan berbayar.

## 57. Publishing

Dukung:
- Draft.
- Preview.
- Publish.
- Scheduled publish.
- Unpublish.
- Version history.
- Rollback.
- Static export.
- Custom domain readiness.

Static output harus dapat di-host di shared hosting tanpa Node.js runtime.

Untuk fitur dinamis, gunakan SmileCore API.

## 58. Landing Studio CLI

```bash
php smile make:landing
php smile make:landing Product --template=saas
php smile make:page About
php smile landing:build
php smile landing:preview
php smile landing:export
php smile landing:publish
```

Command hanya boleh tersedia setelah fitur terkait benar-benar diimplementasikan.

---

# BAGIAN XIX — SMILECORE STUDIO

## 59. Visi Jangka Panjang

SmileCore Studio merupakan visual development environment untuk menyederhanakan pembangunan aplikasi.

Rencana:
- Visual application builder.
- Database designer.
- Relationship visualizer.
- Menu builder.
- Form builder.
- Dashboard builder.
- Landing page editor.
- Theme editor.
- Role and permission editor.
- CRUD builder.

Tidak perlu dibuat pada versi awal.

Arsitektur CLI, Bake, Aurora UI, dan Landing Studio harus dirancang agar dapat diintegrasikan ke Studio di masa depan.

---

# BAGIAN XX — SHARED HOSTING DAN VPS

## 60. Shared Hosting First

SmileCore harus dapat dijalankan di shared hosting konvensional yang memenuhi persyaratan.

Persyaratan:
- PHP melalui web server.
- MariaDB/MySQL.
- Composer saat development atau build.
- Tidak wajib daemon.
- Tidak wajib Redis.
- Tidak wajib WebSocket.
- Tidak wajib Docker.
- Tidak wajib Node.js runtime di production untuk static frontend.

Struktur deployment:

```text
application/
├── app/
├── config/
├── vendor/
├── storage/
├── frontend/
└── public/
    ├── index.php
    ├── assets/
    └── favicon.ico
```

Folder privat harus berada di luar public root jika memungkinkan.

Sediakan:
- Apache configuration.
- Nginx configuration.
- cPanel deployment.
- VPS deployment.
- Environment setup.
- Backup guide.
- Upgrade guide.

## 61. VPS Ready

Ketika pindah ke VPS, SmileCore harus dapat memanfaatkan:
- Redis.
- Queue workers.
- Background workers.
- Scheduler.
- WebSocket adapter.
- Object storage.
- Advanced caching.

Semua tetap opsional.

Jangan memaksa migrasi arsitektur hanya karena infrastruktur berubah.

---

# BAGIAN XXI — EDUCATIONAL MODE

## 62. SmileCore Learning

SmileCore akan diajarkan kepada siswa. Karena itu, dokumentasi harus memiliki dua pendekatan.

### Developer Documentation

Untuk programmer:
- Architecture.
- API reference.
- Class reference.
- Configuration.
- Extension.
- Security.
- Testing.
- Deployment.
- Upgrade.

### Student Documentation

Untuk siswa:
- Bahasa sederhana.
- Penjelasan bertahap.
- Diagram.
- Contoh praktis.
- Latihan.
- Tantangan.
- Mini project.
- Penjelasan kode per bagian.

## 63. Materi Pembelajaran

1. Apa itu framework?
2. Mengenal SmileCore.
3. Instalasi.
4. Struktur folder.
5. Routing.
6. Controller.
7. Model.
8. Migration.
9. ORM.
10. Relationship.
11. CRUD dengan Bake.
12. Authentication.
13. Authorization.
14. REST API.
15. Svelte 5.
16. Aurora UI.
17. Dashboard.
18. Landing page.
19. Database security.
20. Deployment.

## 64. Contoh Proyek

Buat tutorial proyek:
- Buku Tamu.
- Perpustakaan.
- Data Siswa.
- Inventaris.
- Kas Kelas.
- Absensi.
- Sistem Penjualan.
- Sistem Pendaftaran.
- Dashboard Administrasi.
- Company Profile.

Setiap tutorial harus dapat diikuti menggunakan perangkat dengan spesifikasi sederhana.

Jangan menghilangkan praktik keamanan demi membuat tutorial lebih mudah.

---

# BAGIAN XXII — DOCUMENTATION

## 65. Dokumentasi Resmi

Struktur:

```text
docs/
├── introduction/
├── installation/
├── getting-started/
├── architecture/
├── routing/
├── controllers/
├── database/
├── orm/
├── migration/
├── validation/
├── authentication/
├── authorization/
├── bake/
├── cli/
├── aurora-ui/
├── ui-generator/
├── landing-studio/
├── api/
├── security/
├── testing/
├── deployment/
├── upgrading/
├── extension-development/
└── tutorials/
```

Sediakan:
- README.
- Quick Start.
- Installation Guide.
- API Reference.
- CLI Reference.
- Security Guide.
- Upgrade Guide.
- Changelog.
- Contribution Guide.
- License.

Semua contoh kode harus benar-benar dapat dijalankan.

---

# BAGIAN XXIII — VERSIONING DAN PACKAGE MANAGEMENT

## 66. Semantic Versioning

Gunakan:

```text
MAJOR.MINOR.PATCH
```

Contoh:

```text
1.0.0
1.1.0
1.1.1
2.0.0
```

Aturan:
- PATCH: bug fix.
- MINOR: backward-compatible features.
- MAJOR: breaking changes.

Sediakan:
- Release notes.
- Deprecation notice.
- Upgrade guide.
- Compatibility matrix.
- Framework version checker.

Jangan mengubah public API secara diam-diam.

---

# BAGIAN XXIV — TESTING DAN QUALITY CONTROL

## 67. Unit Test

Uji:
- Kernel.
- Router.
- Request.
- Response.
- Middleware.
- Validation.
- ORM.
- Migration.
- Authentication.
- Authorization.
- Cache.
- Event.
- Storage.
- Bake.
- CLI.

## 68. Integration Test

Uji:
- Database.
- Login.
- CRUD.
- API.
- Upload.
- Session.
- Middleware.
- UI integration.
- Landing publishing.

## 69. Security Test

Uji:
- SQL injection.
- XSS.
- CSRF.
- IDOR.
- Brute-force.
- Session fixation.
- Privilege escalation.
- File upload attacks.
- Path traversal.
- Mass assignment.
- Open redirect.
- Authentication bypass.

## 70. Performance Test

Uji:
- Bootstrap.
- CRUD.
- API.
- Query.
- Pagination.
- Memory.
- Concurrent requests.
- UI bundle size.
- Landing page loading.
- Static output.

Gunakan benchmark yang dapat direproduksi.

## 71. Accessibility Test

Aurora UI dan Landing Studio harus diuji untuk:
- Keyboard navigation.
- Screen reader.
- Contrast.
- Focus state.
- Semantic HTML.
- Responsive behavior.
- Reduced motion.

---

# BAGIAN XXV — ROADMAP IMPLEMENTASI

Jangan membangun seluruh ekosistem sekaligus.

## PHASE 0 — ARCHITECTURE

Output:
1. Architecture Blueprint.
2. Technical Specification.
3. Folder Structure.
4. Dependency Audit.
5. CLI Specification.
6. Bake Specification.
7. Auth Specification.
8. Security Architecture.
9. Database Specification.
10. API Specification.
11. Aurora UI Design Specification.
12. Landing Studio Specification.
13. Educational Plan.
14. Roadmap.

Tentukan:
- Versi PHP minimum.
- Dependency.
- Lisensi.
- Namespace.
- Public API.
- Package boundaries.
- Testing strategy.
- Shared hosting compatibility.

## PHASE 1 — CORE FOUNDATION

- Composer package.
- Autoloading.
- Kernel.
- Bootstrap.
- Configuration.
- Environment.
- CLI dasar.
- Error handling.

Acceptance:
Aplikasi PHP sederhana dapat dijalankan.

## PHASE 2 — HTTP ENGINE

- Request.
- Response.
- Router.
- Controller.
- Middleware.
- Session.
- Cookie.

Acceptance:
Aplikasi dapat menangani route dan HTTP request.

## PHASE 3 — DATABASE ENGINE

- PDO.
- Query Builder.
- ORM.
- Migration.
- Seeder.
- Relationship.
- Transactions.
- Pagination.

Acceptance:
Aplikasi CRUD dapat berjalan dengan MariaDB.

## PHASE 4 — SMILECORE BAKE

- Model generator.
- Controller generator.
- Migration generator.
- CRUD generator.
- API generator.
- Relationship generator.
- Database introspection.
- Interactive mode.

Acceptance:
Developer dapat menghasilkan CRUD yang berfungsi.

## PHASE 5 — AUTH & RBAC

- Login.
- Logout.
- Session.
- Password reset.
- Registration opsional.
- Email verification opsional.
- RBAC.
- Authentication UI.

Acceptance:
Authentication dan authorization lulus security test.

## PHASE 6 — SECURITY & PERFORMANCE

- Security middleware.
- Rate limiting.
- Secure file upload.
- Audit.
- Cache.
- Error handling.
- Benchmark.

Acceptance:
Fondasi siap menjalani pengujian produksi.

## PHASE 7 — AURORA UI

- Design tokens.
- Application shell.
- Sidebar.
- Navbar.
- Components.
- Tables.
- Forms.
- Charts.
- Notifications.
- Dark/light mode.

Acceptance:
Aplikasi Svelte dapat menggunakan design system SmileCore.

## PHASE 8 — UI GENERATOR

- Admin generator.
- Dashboard generator.
- CRUD UI generator.
- Form generator.
- Permission-aware navigation.

Acceptance:
Developer dapat membuat admin interface melalui CLI.

## PHASE 9 — API & INTEGRATION

- REST API.
- API versioning.
- OpenAPI.
- Svelte integration.
- Notification adapters.
- Queue adapters.
- Event system.

Acceptance:
Backend dapat digunakan oleh frontend terpisah.

## PHASE 10 — LANDING STUDIO

Mulai bertahap:

1. Template generator.
2. Section library.
3. Static page generator.
4. Multi-page builder.
5. SEO.
6. Responsive preview.
7. Visual section editor.
8. Publishing.
9. Version history.
10. Rollback.

Acceptance:
Developer dapat membuat dan menerbitkan website statis yang responsif.

## PHASE 11 — EDUCATIONAL MODE

- Developer documentation.
- Student documentation.
- Tutorials.
- Exercises.
- Example projects.

Acceptance:
Siswa dapat mengikuti tutorial dan membangun aplikasi sederhana.

## PHASE 12 — RELEASE CANDIDATE

- Security audit.
- Compatibility test.
- Performance test.
- Shared hosting test.
- VPS test.
- Documentation review.
- Release notes.
- Versioning: `1.0.0-rc` maksimal pada fase ini.

Acceptance:
SmileCore `1.0.0-rc` dapat dirilis dengan status dan batasan yang terdokumentasi.
`1.0.0` final **hanya** ditetapkan setelah gate ADR-0016 (D23) lulus — bukan karena
nomor fase.

## PHASE 13 — SUPERSMA INTEGRATION

Gunakan SmileCore untuk membangun SuperSMA.

SuperSMA hanya menggunakan SmileCore sebagai dependency. Seluruh aturan bisnis sekolah tetap berada di aplikasi SuperSMA.

## PHASE 14 — FUTURE ECOSYSTEM

- SmileCore Studio.
- Visual database designer.
- Visual form builder.
- Visual admin builder.
- Advanced landing page builder.
- Marketplace template.
- Extension ecosystem.

Jangan memulai phase ini sebelum fondasi utama stabil.

---

# BAGIAN XXVI — ATURAN WAJIB UNTUK AI DEVELOPER

1. Jangan langsung menghasilkan ribuan baris kode.
2. Mulai dari blueprint.
3. Buat Architecture Decision Record.
4. Kerjakan satu phase pada satu waktu.
5. Setiap phase memiliki acceptance criteria.
6. Setiap fitur memiliki automated test.
7. Hindari overengineering.
8. Hindari dependency yang tidak perlu.
9. Periksa lisensi seluruh dependency.
10. Jangan mengimplementasikan ulang algoritma keamanan.
11. Jangan membuat fitur palsu.
12. Jangan menyebut placeholder sebagai fitur selesai.
13. Jangan mencampur kode aplikasi dan framework.
14. Jangan mengunci framework pada Svelte.
15. Jangan mewajibkan layanan berbayar.
16. Jangan menjadikan AI API berbayar sebagai dependency.
17. Utamakan shared hosting compatibility.
18. Siapkan migrasi VPS.
19. Jangan menimpa kode developer tanpa konfirmasi.
20. Jangan mengubah public API secara sembarangan.
21. Dokumentasikan seluruh keputusan penting.
22. Jelaskan trade-off teknologi.
23. Ukur performa, jangan menebak.
24. Utamakan aksesibilitas.
25. Jangan mengorbankan keamanan demi kemudahan.
26. Jangan mengorbankan performa demi efek visual.
27. Pastikan generator menghasilkan kode yang dapat dijalankan.
28. Pastikan seluruh command yang ditampilkan benar-benar berfungsi.
29. Laporkan fitur yang belum selesai secara transparan.
30. Jangan melompat phase sebelum acceptance criteria terpenuhi.

---

# BAGIAN XXVII — KRITERIA KEBERHASILAN EKOSISTEM

SmileCore dianggap berhasil apabila:

### Framework
- Dapat diinstal secara independen.
- Dapat digunakan melalui Composer.
- Memiliki kernel dan HTTP engine.
- Memiliki ORM dan migration.
- Memiliki validation.
- Memiliki security engine.
- Memiliki REST API.

### Developer Experience
- Memiliki CLI.
- Memiliki Bake.
- Dapat membuat CRUD otomatis.
- Dapat membaca database existing.
- Memiliki authentication generator.
- Memiliki role dan permission generator.

### UI/UX
- Memiliki Aurora UI.
- Memiliki dark/light mode.
- Memiliki admin panel.
- Memiliki dashboard.
- Memiliki table dan form.
- Memiliki UI generator.
- Memiliki responsive design.

### Landing Studio
- Dapat menghasilkan landing page.
- Memiliki section library.
- Memiliki template.
- Memiliki multi-page website.
- Memiliki SEO.
- Memiliki static export.
- Memiliki publishing workflow.

### Educational
- Memiliki dokumentasi profesional.
- Memiliki tutorial siswa.
- Memiliki contoh proyek.
- Memiliki latihan.
- Memiliki penjelasan arsitektur.

### Production
- Lulus automated test.
- Lulus security test yang ditentukan.
- Memiliki benchmark.
- Dapat berjalan pada shared hosting yang memenuhi syarat.
- Dapat berjalan di VPS.
- Memiliki upgrade mechanism.
- Memiliki versioning.
- Tidak bergantung pada layanan AI berbayar.

---

# BAGIAN XXVIII — VISI JANGKA PANJANG SMILECODES

SmileCore harus menjadi fondasi teknologi bersama untuk:

1. SuperSMA.
2. SmileBiz.
3. CakLogik.
4. NingDB.
5. Pak Kim.
6. MasMat.
7. JagoTKA.
8. Portal SmileCodes.
9. Aplikasi pendidikan.
10. Aplikasi bisnis.
11. Aplikasi UMKM.
12. Aplikasi administrasi.
13. Aplikasi yang dikembangkan bersama siswa.

SmileCore juga harus menjadi sarana pembelajaran agar siswa tidak sekadar menggunakan framework, tetapi memahami bagaimana framework modern bekerja.

Tujuan akhirnya adalah membangun ekosistem teknologi SmileCodes yang:
- Mandiri.
- Reusable.
- Aman.
- Cepat.
- Efisien.
- Modern.
- Mudah dikembangkan.
- Mudah diajarkan.
- Memiliki dokumentasi.
- Memiliki identitas produk sendiri.
- Dapat dikembangkan menjadi produk teknologi jangka panjang.

---

# TUGAS PERTAMA — MULAI DARI BLUEPRINT

Jangan langsung membuat semua kode.

Mulailah dengan:

1. Menganalisis seluruh kebutuhan SmileCore.
2. Menyusun arsitektur final.
3. Menyusun package boundaries.
4. Menentukan struktur folder.
5. Melakukan audit dependency dan lisensi.
6. Menentukan minimum PHP version.
7. Menyusun API dan CLI specification.
8. Menyusun SmileCore Bake specification.
9. Menyusun Auth specification.
10. Menyusun Aurora UI design system.
11. Menyusun UI Generator specification.
12. Menyusun Landing Studio specification.
13. Menyusun Security Architecture.
14. Menyusun Testing Strategy.
15. Menyusun Deployment Strategy.
16. Menyusun Educational Documentation.

Tampilkan diagram arsitektur, struktur direktori, daftar dependency, contoh CLI, contoh generator CRUD, contoh instalasi Auth, contoh dashboard, dan contoh landing page.

Identifikasi semua keputusan yang masih perlu persetujuan.

Setelah blueprint selesai, mulai PHASE 0. Jangan mengklaim suatu phase selesai sebelum acceptance criteria dan pengujian terpenuhi.

**Bangun SmileCore bukan sebagai proyek demo, melainkan sebagai fondasi teknologi profesional SmileCodes yang akan digunakan untuk banyak aplikasi dan diajarkan kepada generasi programmer berikutnya.**