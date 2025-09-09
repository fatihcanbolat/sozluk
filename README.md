# Ekşi Sözlük Tarzı Site

Bu proje, Ekşi Sözlük benzeri bir platform oluşturmak için geliştirilmiştir. Kullanıcılar konular oluşturabilir, entry yazabilir ve arama yapabilir.

## Özellikler

- **Kullanıcı Sistemi**: Kayıt olma, giriş yapma, çıkış yapma
- **Konu Sistemi**: Yeni konular oluşturma, konuları listeleme
- **Entry Sistemi**: Konulara entry yazma, entryleri görüntüleme
- **Kategori Sistemi**: Konuları kategorilere ayırma
- **Arama Sistemi**: Konu arama, arama sonuçlarında yeni konu oluşturma
- **Responsive Tasarım**: Mobil ve masaüstü uyumlu
- **AJAX İşlemleri**: Sayfa yenilenmeden işlem yapma

## Teknolojiler

- **Frontend**: HTML5, CSS3, JavaScript (jQuery)
- **Backend**: PHP 7.4+
- **Veritabanı**: MySQL 5.7+
- **Stil**: Font Awesome ikonları

## Kurulum

### 1. Gereksinimler

- PHP 7.4 veya üzeri
- MySQL 5.7 veya üzeri
- Apache/Nginx web sunucusu
- PDO MySQL extension

### 2. Dosyaları Yükleme

1. Proje dosyalarını web sunucunuzun root dizinine kopyalayın
2. `config/database.php` dosyasındaki veritabanı ayarlarını düzenleyin:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'eksisozluk');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 3. Veritabanı Kurulumu

1. MySQL'de yeni bir veritabanı oluşturun:
```sql
CREATE DATABASE eksisozluk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. `database.sql` dosyasını çalıştırarak tabloları oluşturun:
```bash
mysql -u root -p eksisozluk < database.sql
```

### 4. İzinler

Web sunucusunun yazma izni olan klasörlere gerekli izinleri verin:
```bash
chmod 755 assets/
chmod 755 ajax/
```

## Kullanım

### Ana Sayfa
- Sol panelde konular listelenir
- Sağ panelde seçilen konunun entryleri görüntülenir
- Üst menüde kategoriler bulunur

### Kullanıcı İşlemleri
- **Kayıt Ol**: Yeni hesap oluşturma
- **Giriş Yap**: Mevcut hesapla giriş
- **Çıkış Yap**: Oturumu sonlandırma

### Konu İşlemleri
- **Yeni Konu**: Giriş yapmış kullanıcılar yeni konu oluşturabilir
- **Konu Seçme**: Sol panelden konu seçerek entryleri görüntüleme
- **Kategori Filtreleme**: Üst menüden kategori seçerek konuları filtreleme

### Entry İşlemleri
- **Entry Yazma**: Giriş yapmış kullanıcılar entry yazabilir
- **Entry Görüntüleme**: Tüm entryler kronolojik sırada görüntülenir

### Arama
- **Konu Arama**: Üst menüdeki arama kutusu ile konu arama
- **Yeni Konu Oluşturma**: Arama sonucu bulunamazsa yeni konu oluşturma

## Dosya Yapısı

```
fcan.tr/
├── assets/
│   ├── css/
│   │   ├── style.css          # Ana stil dosyası
│   │   └── auth.css           # Giriş/kayıt sayfaları stilleri
│   └── js/
│       └── script.js          # JavaScript dosyası
├── ajax/
│   ├── create_topic.php       # AJAX konu oluşturma
│   ├── create_entry.php       # AJAX entry oluşturma
│   └── search_suggestions.php # Arama önerileri
├── classes/
│   ├── User.php               # Kullanıcı sınıfı
│   ├── Topic.php              # Konu sınıfı
│   ├── Entry.php              # Entry sınıfı
│   └── Category.php           # Kategori sınıfı
├── config/
│   ├── config.php             # Genel ayarlar
│   └── database.php           # Veritabanı bağlantısı
├── index.php                  # Ana sayfa
├── login.php                  # Giriş sayfası
├── register.php               # Kayıt sayfası
├── logout.php                 # Çıkış işlemi
├── search.php                 # Arama sayfası
├── database.sql               # Veritabanı yapısı
└── README.md                  # Bu dosya
```

## Güvenlik

- Tüm kullanıcı girdileri sanitize edilir
- SQL injection koruması için prepared statements kullanılır
- Şifreler password_hash() ile hashlenir
- Session güvenliği sağlanır
- CSRF koruması eklenebilir

## Geliştirme

### Yeni Özellik Ekleme
1. İlgili sınıf dosyasını düzenleyin
2. Gerekirse yeni AJAX endpoint'i oluşturun
3. Frontend JavaScript'ini güncelleyin
4. CSS stillerini ekleyin

### Veritabanı Değişiklikleri
1. `database.sql` dosyasını güncelleyin
2. İlgili sınıf dosyalarını düzenleyin
3. Migration script'i oluşturun

## Sorun Giderme

### Yaygın Sorunlar

1. **Veritabanı Bağlantı Hatası**
   - `config/database.php` dosyasındaki ayarları kontrol edin
   - MySQL servisinin çalıştığından emin olun

2. **AJAX İstekleri Çalışmıyor**
   - Browser console'da hata mesajlarını kontrol edin
   - PHP error log'larını inceleyin

3. **Stil Sorunları**
   - CSS dosyalarının doğru yüklendiğinden emin olun
   - Browser cache'ini temizleyin

## Lisans

Bu proje eğitim amaçlı geliştirilmiştir.

## İletişim

Herhangi bir sorun veya öneri için issue açabilirsiniz.