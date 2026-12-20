# Öğrenci Servis Taşıma Takip Sistemi

Öğrenci ve veli kayıtlarını, servis planını, aylık borçları ve ödemeleri yöneten PHP ders projesi. PHP 8.2 veya üstü (MySQLi, mysqlnd, mbstring) ve MySQL 8.0.16 veya üstü gerekir. Komutları proje klasöründe çalıştırın.

## Mevcut kurulumu güncelleme

Önce veritabanının yedeğini proje dışında saklayın. Aşağıdaki komutu tablo oluşturma yetkisi olan bir hesapla bir kez çalıştırın.

```bash
mysql -u root -p servis_takip < sql/guncelleme.sql
```

Bu dosya eksik tabloları ekler. Eski kayıtlar, bağlantı ayarları ve yönetici hesabı korunur. Güncellemeyi yaptıysanız doğrudan çalıştırma bölümüne geçin.

## Sıfırdan kurulum

```bash
mysql -u root -p < sql/database.sql
MYSQL_HISTFILE=/dev/null mysql -u root -p
```

MySQL ekranında örnek parola alanını değiştirin. Mevcut bir uygulama hesabınız varsa yalnızca yetkilerini kontrol edin.

```sql
CREATE USER 'servis_kullanici'@'127.0.0.1' IDENTIFIED BY 'BURAYA_YENI_PAROLA';
GRANT SELECT, INSERT, UPDATE ON servis_takip.* TO 'servis_kullanici'@'127.0.0.1';
EXIT;
```

```bash
cp config/database.example.php config/database.php
chmod 600 config/database.php
```

`config/database.php` içine uygulama hesabının bağlantı bilgilerini yazın. Bu dosya Git dışında tutulur. Uygulamada root kullanılmaz. İsterseniz iki kurgusal okul için `sql/ornek_veriler.sql` dosyasını içe aktarın.

İlk yönetici için terminalde `php yonetici_olustur.php` çalıştırın. Şifre en az 12 karakter ve en çok 72 bayt olmalıdır. Betik mevcut hesabı değiştirmez.

## Çalıştırma ve kullanım

```bash
php -S localhost:8000 -t public
```

- [Ana site](http://localhost:8000/) herkese açıktır. Servis başvuruları yönetici panelindeki **Başvurular** sayfasına düşer. Başvuru tek başına hesap açmaz.
- [Yönetici girişi](http://localhost:8000/login.php) ile yönetim paneline girin. Okul, veli ve öğrenci kayıtlarını oluşturun. **Veliler → Hesap aç** bölümünde bağlı öğrencileri kontrol edin ve veliye ayrı bir kullanıcı adı ve şifre verin. **Hesabı yönet** üzerinden şifreyi yenileyebilir veya erişimi kapatabilirsiniz.
- [Veli girişi](http://localhost:8000/veli_giris.php) sonrasında veli, çocuğunun adını seçerek seferlerini, borçlarını ve ödemelerini görür. Kayıtları değiştiremez. Aynı tarayıcıda diğer hesap türüne giriş yapıldığında önceki oturum kapanır.

Araç, şoför, güzergâh ve durak ekleyin. Durak sırasını belirleyip seferi açın. Güzergâha tarife tanımlayın, öğrenciye hizmet ekleyin ve her yön için ayrı atama yapın.

- Panelden bu ayın, **Aylık borçlar** sayfasından seçilen ayın borçlarını oluşturabilirsiniz. Terminalde bu ay için `php aylik_borc.php`, örneğin Aralık 2026 için `php aylik_borc.php 2026-12` çalıştırın.
- Tam ay aktif hizmette tarife tutarı borca kaydedilir. Vade günü o ayda yoksa ayın son günü kullanılır. Kısmi aylar, pasif hizmetler ve ay içi tarife değişiklikleri yönetici incelemesine kalır.
- Hizmeti sonlandırırken önce atamaların, sonra hizmetin bitiş tarihini düzenleyin. Son gün hizmete dahildir. Yeni fiyat için yeni tarife açın. Geçmiş borçlar kendiliğinden değişmez.
- **Ödemeler** bölümünde kısmi tahsilat girebilirsiniz. Yanlış ödemeyi gerekçeyle iptal edip doğru tutarı kaydedin. Borç düzeltmeleri ve iptaller geçmişte görünür.

## Hosting

1. PHP ve MySQL destekli hosting panelinde veritabanı ve kullanıcı oluşturun. phpMyAdmin'de bu veritabanını seçin. Yeni kurulumda `database.sql` dosyasını ilk `CREATE TABLE` satırından itibaren içe aktarın. Mevcut kurulumda yalnızca `guncelleme.sql` kullanın. Yerel demo hesaplarını ve verilerini sunucuya taşımayın.
2. Web kökünü **public/** olarak ayarlayın. Kök sabit ise `public/` içeriğini `public_html/` içine, `config/`, `includes/` ve terminal betiklerini onunla aynı üst klasöre koyun. `docs/`, `sql/`, yedekler ve Git klasörünü yayımlamayın.
3. Sunucuda ayrı bir `config/database.php` hazırlayın. Sunucu adı, port, veritabanı, kullanıcı ve parolayı panelden alın. Uygulama hesabına yalnızca SELECT, INSERT ve UPDATE verin.
4. İlk yöneticiyi hosting terminalinde proje klasöründen oluşturun. Terminal yoksa boş bir yerel kurulumda aynı betiği çalıştırın ve yalnızca oluşan yönetici satırını güvenli şekilde boş `yoneticiler` tablosuna aktarın.
5. Alan adını bağlayın, HTTPS'yi açın ve PHP hata gösterimini kapatın. Giriş ve çıkışı deneyin. `/config/database.php`, `/sql/database.sql` ve `/docs/` adresleri 403 veya 404 vermelidir. İsterseniz hosting zamanlayıcısında her ayın ilk günü proje klasöründen `php aylik_borc.php` çalıştırın. GitHub Pages PHP çalıştırmaz.

## Kayıt ve ödeme kontrolleri

- `public/veli_paneli.php` içinde `WHERE o.id = ? AND o.veli_id = ?` koşulu öğrencinin giriş yapan veliye bağlı olmasını sağlar. Öğrenci adres çubuğundan seçilebilir. Veli kimliği yalnızca sunucudaki oturumdan alınır.
- `public/veliler.php` formu POST ile alır, CSRF anahtarını ve alanları kontrol eder. `prepare`, `bind_param` ve `execute` kullanıcı verisini SQL'den ayırır. Yeni sayfalarda `execute_query` aynı işi tek çağrıda yapar. `guvenli()` metni HTML için hazırlar.
- `public/atamalar.php` hizmet, sefer ve durak ilişkisini kontrol eder. `includes/kurallar.php` başlangıç gününde bir koltuk ekler, bitişin ertesi günü çıkarır. En yüksek doluluk kapasiteyi aşarsa atama kaydedilmez.
- `includes/borc.php` her borca ait geçerli ödemeleri `GROUP BY` ve `SUM` ile toplar. `LEFT JOIN` henüz ödeme yapılmayan borçları da gösterir. Kalan tutar borçtan tahsilat çıkarılarak bulunur. `UNIQUE (ogrenci_id, yil, ay)` aynı ayın iki kez borçlandırılmasını engeller.

## Raporlar

Yönetici panelinde güzergâha göre öğrenci listesini, araç doluluğunu, borçlu öğrencileri ve aylık tahsilatı görebilirsiniz. Proje raporları `docs/` klasöründedir.
