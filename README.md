# MezunNet: Mezunlar Ağı ve Mentorluk Portalı

Öğrencileri mezun mentorlarla buluşturan web uygulaması.

## Özellikler
- Öğrenci, mentor ve yönetici rolleri
- Mentor arama, mentorluk talebi, kabul/red ve e-posta bildirimi
- Profil, fotoğraf ve PDF CV yükleme (yetki kontrollü indirme)
- Etkinlik yönetimi, yönetici istatistik paneli
- Yapay zekâ asistanı (Groq API), Türkçe/İngilizce, açık/koyu tema
- JSON/XML mentor API'si

## Teknolojiler
PHP, MySQL (PDO), JavaScript, HTML/CSS, PHPMailer, Smalot PdfParser

## Güvenlik
Parola hash'leme, prepared statement, CSRF koruması, hatalı girişte hesap kilitleme, dosya türü doğrulama

## Kurulum
1. Klasörü `wamp64/www/mezunlar_portali` içine koyun.
2. `composer install` çalıştırın.
3. `database.sql` dosyasını phpMyAdmin'den içe aktarın.
4. `config/ai_key.example.php` ve `config/mail.example.php` dosyalarını `.example` olmadan kopyalayıp doldurun.
5. `http://localhost/mezunlar_portali/` adresini açın.

Yönetici hesabı için kayıt olduktan sonra: `UPDATE users SET role='admin' WHERE email='...';`
