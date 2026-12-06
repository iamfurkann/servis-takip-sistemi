# Öğrenci Servis Taşıma Takip Sistemi

PHP ve MySQL ile hazırlanmış ders projesi. İlk aşamada yönetici girişi, ana panel, öğrenci ve veli ekleme, listeleme, güncelleme ve arama bulunur. Öğrenciler okula göre filtrelenebilir. Silme ve servis hizmeti işlemleri bu aşamada yoktur.

## Kurulum

PHP 8.2+ (mysqli ve mbstring) ve MySQL 8.4 gerekir. Mevcut kurulum yeterlidir.

```bash
cd /Users/esadfurkanduman/servis-php
MYSQL_HISTFILE=/dev/null mysql -u root -p
```

MySQL ekranında aşağıdaki komutları çalıştırın. Parola yer tutucusunu kendi güçlü parolanızla değiştirin; gerçek parolayı bu dosyaya yazmayın.

```sql
SOURCE sql/database.sql;
SOURCE sql/ornek_veriler.sql;
CREATE USER 'servis_kullanici'@'127.0.0.1' IDENTIFIED BY 'KENDI_GUCLU_PAROLANIZ';
GRANT SELECT, INSERT, UPDATE ON servis_takip.* TO 'servis_kullanici'@'127.0.0.1';
EXIT;
```

Bu isimde kullanıcı zaten varsa yeniden oluşturmayın; mevcut kullanıcı/parolasını kullanın. SQL dosyaları mevcut verileri silmez. `database.sql` dört tabloyu ve ilişkilerini kurar; mevcut tablo yapısını güncellemez. `ornek_veriler.sql` iki kurgusal okul ekler ve tekrar çalıştırıldığında aynı okulları çoğaltmaz.

```bash
cp config/database.example.php config/database.php
chmod 600 config/database.php
```

`config/database.php` içindeki `parola` değerini, oluşturduğunuz veritabanı kullanıcısının parolasıyla doldurun. Bu özel dosya Git tarafından yok sayılır ve web kökünün dışındadır. Uygulama root kullanıcısıyla bağlanmaz.

## Yönetici ve çalıştırma

```bash
php yonetici_olustur.php
php -S localhost:8000 -t public
```

İlk komut ad soyad, kullanıcı adı ve şifre ister. Şifre terminalde görünmez; en az 12 karakter, en fazla 72 bayt olmalıdır. Betik yalnızca terminalde çalışır; bir yönetici varsa ikinci hesap oluşturmaz ve eski hesabı değiştirmez. Hazır hesap/parola yoktur.

Tarayıcıda [localhost:8000](http://localhost:8000) adresini açın. Önce veli, sonra öğrenci ekleyin. Telefonu 0 ile başlayan, boşluksuz 11 rakam olarak yazın. Öğrenci numarası pozitif rakamlardan oluşur; başındaki sıfırlar kaldırılır.

## Dosyalar ve veritabanı

- `public/`: giriş, çıkış, panel, öğrenci/veli sayfaları ve CSS/JavaScript.
- `includes/`: ortak görünüm, oturum, bağlantı ve üç küçük yardımcı fonksiyon.
- `config/`: bağlantı ayarları ve parolasız örneği.
- `sql/`: tablo kurulumu ve örnek okullar.
- `yonetici_olustur.php`: ilk yönetici hesabının terminalden oluşturulması.
- `docs/`: önceki proje raporları.

`yoneticiler` giriş bilgilerini, `okullar` okul adlarını, `veliler` iletişim bilgilerini, `ogrenciler` kimlik ve okul bilgilerini tutar. Bir okulun ve bir velinin birden fazla öğrencisi olabilir. `ogrenciler.okul_id` ve `ogrenciler.veli_id` foreign key alanlarıdır. `UNIQUE (okul_id, ogrenci_no)` aynı okulda aynı numaranın tekrarını engeller. Bağlı öğrencisi olan veli/okul silinemez.

## Deneme ve kodu anlama

1. Oturum açmadan `ogrenciler.php` adresine gidin; giriş ekranına dönmelisiniz. Yanlış şifreyle giriş reddedilmeli, doğru şifreyle panel açılmalıdır.
2. Kurgusal bir veli ve bu veliye bağlı iki öğrenci ekleyin. Panelde 1 veli ve 2 öğrenci görünmelidir. Veli/öğrenci bilgilerini güncelleyin; ad, numara ve okul filtresini deneyin.
3. Aynı okul/numarayla tekrar kayıt ve başka öğrencinin numarasına güncelleme engellenmelidir. Hatalı telefon ve eksik alanlar reddedilmelidir.
4. Çıkış yapın; paneli tekrar açtığınızda giriş istenmelidir.

PHP sözdizimi kontrolü:

```bash
find public includes config -name '*.php' -exec php -l {} \;
php -l yonetici_olustur.php
```

Öğrenmek için `veliler.php` içindeki POST → doğrulama → prepare/bind_param/execute → yönlendirme sırasını inceleyin. `s` metin, `i` tamsayı parametresidir. `functions.php` içindeki `guvenli()` HTML çıktısını, `csrf_kontrol()` formun oturuma ait olmasını korur. `login.php` şifreyi `password_verify` ile kontrol edip yönetici bilgisini session'a yazar. Paneldeki `COUNT(*)` kayıtları sayar; `INNER JOIN` öğrencinin okulunu ve velisini birleştirir.

Araç, şoför, güzergâh, durak, sefer, hizmet, tarife, borç ve ödeme modülleri sonraki aşamalara bırakılmıştır. Ücret kuralları kesinleşmeden uygulanmayacaktır.
