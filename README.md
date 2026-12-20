# VYRON | Dönem Sonu Teslimi

VYRON, C# Windows Forms ile geliştirilmiş bir kullanıcı yönetimi uygulamasıdır. Masaüstü uygulaması, PHP API üzerinden MySQL veritabanına bağlanır.

- `desktop/`: Masaüstü kaynak kodu ve Visual Studio çözümü
- `api/` ve `includes/`: PHP API ve yardımcı kod
- `database/schema.sql`: Veritabanı tablo yapısı; kullanıcı kaydı veya hesap bilgisi içermez
- `database.example.php`: Şifresiz bağlantı ayarı şablonu

## Yerel kurulum

1. Apache ve MySQL'i başlatın. PHP kaynaklarını XAMPP altında `htdocs/vyron` konumuna yerleştirin.
2. `vyron_db` adında bir veritabanı oluşturun ve `database/schema.sql` dosyasını bu veritabanına içe aktarın.
3. `database.example.php` dosyasını `config/database.php` olarak kopyalayıp kendi yerel MySQL bağlantı bilgilerinizi girin. Bu dosyayı Git'e eklemeyin.
4. `desktop/VYRON.Desktop.sln` dosyasını Visual Studio'da açın. Masaüstü uygulaması `http://localhost/vyron/api/` adresini kullanır.

Şema örnek hesap, rol veya yetki kayıtları eklemez. Sıfırdan kurulumda giriş ve yetkili işlemler için yerel demo hesabı, roller ve izinler hazırlanmalıdır. Çalışan demo sunumda kendi yerel ortamımda gösterilecektir.

## Gösterilecek akış

Giriş → kullanıcı listeleme → kayıt ekleme → güncelleme → silme. Kayıt ve güncelleme kontrolleri Validator katmanında, işlemler Service ve Repository katmanlarında ele alınır.
