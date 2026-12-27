<?php
// Ortak dil sistemi: Türkçe/İngilizce. Oturum seçimi tüm sayfalarda korunur.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['tr', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$currentLang = $_SESSION['lang'] ?? 'tr';

function trn(string $key): string {
    global $currentLang;
    $words = [
        'turkish' => ['tr' => 'Türkçe', 'en' => 'Turkish'],
        'english' => ['tr' => 'İngilizce', 'en' => 'English'],
        'language' => ['tr' => 'Dil', 'en' => 'Language'],
        'home' => ['tr' => 'Ana Sayfa', 'en' => 'Home'],
        'mentors' => ['tr' => 'Mentorlar', 'en' => 'Mentors'],
        'requests' => ['tr' => 'Talepler', 'en' => 'Requests'],
        'logout' => ['tr' => 'Çıkış Yap', 'en' => 'Log Out'],
        'profile_title' => ['tr' => 'Profilimi düzenle', 'en' => 'Edit My Profile'],
        'profile_intro' => ['tr' => 'Bilgilerini güncelle ve kariyer profilini tamamla.', 'en' => 'Update your details and complete your career profile.'],
        'name' => ['tr' => 'Ad Soyad', 'en' => 'Full Name'],
        'required' => ['tr' => 'zorunludur', 'en' => 'required'],
        'email' => ['tr' => 'E-posta', 'en' => 'Email'],
        'email_note' => ['tr' => 'E-posta adresi bu sayfadan değiştirilemez.', 'en' => 'Your email address cannot be changed on this page.'],
        'university' => ['tr' => 'Üniversite', 'en' => 'University'],
        'department' => ['tr' => 'Bölüm', 'en' => 'Department'],
        'graduation_year' => ['tr' => 'Mezuniyet yılı', 'en' => 'Graduation Year'],
        'job_title' => ['tr' => 'Meslek / Pozisyon', 'en' => 'Job Title / Position'],
        'company' => ['tr' => 'Şirket', 'en' => 'Company'],
        'city' => ['tr' => 'Şehir', 'en' => 'City'],
        'bio' => ['tr' => 'Hakkımda', 'en' => 'About Me'],
        'photo' => ['tr' => 'Profil fotoğrafı (JPG, PNG, WEBP; en fazla 5 MB)', 'en' => 'Profile photo (JPG, PNG, WEBP; up to 5 MB)'],
        'cv' => ['tr' => 'CV yükle (PDF; en fazla 5 MB)', 'en' => 'Upload CV (PDF; up to 5 MB)'],
        'saved_cv' => ['tr' => 'Kayıtlı CV’yi görüntüle', 'en' => 'View saved CV'],
        'save_profile' => ['tr' => 'Profili Kaydet', 'en' => 'Save Profile'],
        'success_profile' => ['tr' => 'Profilin başarıyla güncellendi.', 'en' => 'Your profile was updated successfully.'],
        'view_cv' => ['tr' => 'Bir CV dosyası kayıtlı.', 'en' => 'A CV file is saved.'],
    ];
    return $words[$key][$currentLang] ?? $words[$key]['tr'] ?? $key;
}

function languageSwitcher(): string {
    $uri = $_SERVER['REQUEST_URI'] ?? 'index.php';
    $path = strtok($uri, '?');
    $trUrl = htmlspecialchars($path . '?lang=tr', ENT_QUOTES, 'UTF-8');
    $enUrl = htmlspecialchars($path . '?lang=en', ENT_QUOTES, 'UTF-8');
    $label = htmlspecialchars(trn('language'), ENT_QUOTES, 'UTF-8');

return '<style>
.language-switcher {
    position: static;
    display: inline-flex;
    gap: 10px;
    align-items: center;
    margin: 0 12px;
    padding: 9px 13px;
    background: #fff;
    border: 1px solid #dbe3ef;
    border-radius: 999px;
    box-shadow: 0 4px 18px rgba(20,40,80,.12);
    font: 600 14px Arial, sans-serif;
}

.language-switcher a,
.language-switcher a:link,
.language-switcher a:visited {
    color: #2457d6 !important;
    text-decoration: none !important;
    opacity: 1 !important;
    -webkit-text-fill-color: #2457d6 !important;
    transition: color 0.2s ease;
}

.language-switcher span {
    color: #334155 !important;
}

.language-switcher a:hover,
.language-switcher a:focus-visible {
    color: #ff7a00 !important;
    -webkit-text-fill-color: #ff7a00 !important;
    text-decoration: none !important;
}
</style>
<div class="language-switcher" aria-label="' . $label . '">
    <a href="' . $trUrl . '" lang="tr">Türkçe</a>
    <span>|</span>
    <a href="' . $enUrl . '" lang="en">English</a>
</div>';
}

function translatePageOutput(string $html): string {
    global $currentLang;
    if ($currentLang !== 'en') {
    return $html;
}

    $translations = [
        'lang="tr"' => 'lang="en"',
        'Mezunlar Ağı ve Mentorluk Portalı' => 'Alumni Network and Mentorship Portal',
        'Mezunlar Ağı' => 'Alumni Network',
        'MezunNet topluluğuna katıl.' => 'Join the MezunNet community.',
        'Ana Sayfa' => 'Home',
        'Mentorları Keşfet' => 'Explore Mentors',
        'Mentorları keşfet' => 'Explore mentors',
        'Mentorlar' => 'Mentors',
        'Taleplerim' => 'My Requests',
        'Talepler' => 'Requests',
        'Etkinlikler' => 'Events',
        'Profilim' => 'My Profile',
        'Profilimi düzenle' => 'Edit My Profile',
        'Çıkış Yap' => 'Log Out',
        'Çıkış' => 'Log Out',
        'Giriş Yap' => 'Log In',
        'Giriş yap' => 'Log in',
        'Kayıt Ol' => 'Sign Up',
        'Kayıt ol' => 'Sign up',
        'Ücretsiz Kayıt Ol' => 'Sign Up for Free',
        'Tekrar hoş geldin!' => 'Welcome back!',
        'Hesabına giriş yap.' => 'Log in to your account.',
        'Kayıt oluştur' => 'Create an account',
        'Ad Soyad' => 'Full Name',
        'E-posta' => 'Email',
        'Şifre (en az 8 karakter)' => 'Password (at least 8 characters)',
        'Şifre' => 'Password',
        'Hesap türü' => 'Account type',
        'Öğrenci' => 'Student',
        'Mezun / Mentor' => 'Alumnus / Mentor',
        'Hesabın yok mu?' => "Don't have an account?",
        'Zaten hesabın var mı?' => 'Already have an account?',
        'KARİYERİNİ GELİŞTİR' => 'GROW YOUR CAREER',
        'Deneyimli mezunları bul ve mentorluk talebini gönder.' => 'Find experienced alumni and send a mentorship request.',
        'İsim, bölüm, şirket veya uzmanlık ara...' => 'Search name, department, company, or expertise...',
        'Ara' => 'Search',
        'Temizle' => 'Clear',
        'Henüz eşleşen mentor bulunamadı. Daha sonra tekrar deneyebilirsin.' => 'No matching mentors found. Please try again later.',
        'Konu' => 'Subject',
        'Mesajın' => 'Your message',
        'Mentorluk İste' => 'Request Mentorship',
        'Mentorluk Talepleri' => 'Mentorship Requests',
        'Gönderdiğim Talepler' => 'Requests I Sent',
        'Gelen Mentorluk Talepleri' => 'Incoming Mentorship Requests',
        'Mentorluk talebin başarıyla gönderildi.' => 'Your mentorship request was sent successfully.',
        'Talep durumu güncellendi.' => 'Request status updated.',
        'Henüz mentorluk talebi bulunmuyor.' => 'There are no mentorship requests yet.',
        'Mentorları keşfet →' => 'Explore mentors →',
        'Tarih:' => 'Date:',
        'Durum:' => 'Status:',
        'Birlikte öğren, birlikte geliş' => 'Learn together, grow together',
        'Etkinlikleri Keşfet' => 'Explore Events',
        'Etkinlik Ara' => 'Search Events',
        'Etkinlik, açıklama veya konum ara...' => 'Search event, description, or location...',
        'Tüm Etkinlikler' => 'All Events',
        'Arama Sonuçları' => 'Search Results',
        'Konum:' => 'Location:',
        'Oluşturan:' => 'Created by:',
        'Henüz etkinlik bulunamadı' => 'No events found yet',
        'Aramanla eşleşen etkinlik yok. Farklı bir kelime deneyebilirsin.' => 'No events match your search. Try a different keyword.',
        'Yeni etkinlikler eklendiğinde burada görüntülenecek.' => 'New events will appear here when added.',
        'Tüm etkinlikleri göster' => 'Show all events',
        'Hoş geldin,' => 'Welcome,',
        'Mezunlarla geleceğini birlikte şekillendir.' => 'Shape your future together with alumni.',
        'Hemen Katıl' => 'Join Now',
        'Portal özellikleri' => 'Portal features',
        'Mezunlar ağında seni neler bekliyor?' => 'What awaits you in the alumni network?',
        'Mezun topluluğu' => 'Alumni community',
        'Ortak deneyimler ve yeni bağlantılar keşfet.' => 'Discover shared experiences and new connections.',
        'Kariyer buluşmalarını ve organizasyonları takip et.' => 'Follow career meetups and events.',
        'Çevrimiçi erişim' => 'Online access',
        'Portalın sundukları' => 'What the portal offers',
        'Kariyer yolculuğunu güçlendir' => 'Strengthen your career journey',
        'İhtiyacın olan bağlantılara tek yerden ulaş.' => 'Find the connections you need in one place.',
        'Etkinliklere katıl' => 'Join events',
        'Etkinlikleri görüntüle →' => 'View events →',
        'Profilini oluştur' => 'Create your profile',
        'Profilime git' => 'Go to my profile',
        'Üye ol' => 'Sign up',
        'Yaklaşan etkinlikler' => 'Upcoming events',
        'Topluluğumuzdaki güncel etkinlikleri keşfet.' => 'Discover current events in our community.',
        'bu sayfadan' => 'on this page',
        'Mezunlar ağının parçası ol.' => 'Become part of the alumni network.',
        'Yeni bağlantılar kur, deneyimini paylaş ve birlikte geliş.' => 'Make new connections, share your experience, and grow together.',
        'Panelime Git' => 'Go to Dashboard',
        'Hemen Üye Ol' => 'Join Now',
        'Profilimi düzenle' => 'Edit My Profile',
        'Bilgilerini güncelle ve kariyer profilini tamamla.' => 'Update your details and complete your career profile.',
        'E-posta adresi bu sayfadan değiştirilemez.' => 'Your email address cannot be changed on this page.',
        'Üniversite' => 'University',
        'Bölüm' => 'Department',
        'Mezuniyet yılı' => 'Graduation Year',
        'Meslek / Pozisyon' => 'Job Title / Position',
        'Şirket' => 'Company',
        'Şehir' => 'City',
        'Hakkımda' => 'About Me',
        'Profil fotoğrafı (JPG, PNG, WEBP; en fazla 5 MB)' => 'Profile photo (JPG, PNG, WEBP; up to 5 MB)',
        'CV yükle (PDF; en fazla 5 MB)' => 'Upload CV (PDF; up to 5 MB)',
        'Kayıtlı CV’yi görüntüle' => 'View saved CV',
        'Bir CV dosyası kayıtlı.' => 'A CV file is saved.',
        'Profili Kaydet' => 'Save Profile',
        'Etkinlik Yönetimi' => 'Event Management',
        '← Siteye dön' => '← Back to site',
        'Etkinlik oluştur, mevcut etkinlikleri düzenle veya sil.' => 'Create, edit, or delete events.',
        'Etkinlik başlığı' => 'Event title',
        'Açıklama' => 'Description',
        'Konum / adres' => 'Location / address',
        'Tarih ve saat' => 'Date and time',
        'Etkinlik görseli (JPG, PNG veya WEBP; en fazla 5 MB)' => 'Event image (JPG, PNG, or WEBP; up to 5 MB)',
        'Mevcut görsel:' => 'Current image:',
        'Etkinliği düzenle' => 'Edit event',
        'Yeni etkinlik oluştur' => 'Create new event',
        'Değişiklikleri kaydet' => 'Save changes',
        'Etkinlik oluştur' => 'Create event',
        'Vazgeç' => 'Cancel',
        'Mevcut etkinlikler (' => 'Current events (',
        'Henüz etkinlik oluşturulmadı.' => 'No events have been created yet.',
        'Düzenle' => 'Edit',
        'Sil' => 'Delete',
        'Yönetim Paneli' => 'Admin Dashboard',
        'Öğrenci Paneli' => 'Student Dashboard',
        'Mentor Paneli' => 'Mentor Dashboard',
        'Öğrenci paneline hoş geldin.' => 'Welcome to the student dashboard.',
        'Mentor paneline hoş geldin.' => 'Welcome to the mentor dashboard.',
        'Mentorları keşfet →' => 'Explore mentors →',
        'Mentorluk taleplerim →' => 'My mentorship requests →',
        'Gelen mentorluk talepleri →' => 'Incoming mentorship requests →',
        'Profilimi düzenle →' => 'Edit my profile →',
        'Çıkış yap' => 'Log out',
        'E-posta veya şifre hatalı.' => 'Incorrect email or password.',
        'Hesabınız devre dışı bırakılmış.' => 'Your account has been disabled.',
        'Adınızı ve geçerli bir e-posta adresini girin.' => 'Enter your name and a valid email address.',
        'Şifreniz en az 8 karakter olmalıdır.' => 'Your password must be at least 8 characters long.',
        'Geçersiz kullanıcı türü.' => 'Invalid account type.',
        'Bu e-posta adresi zaten kayıtlı.' => 'This email address is already registered.',
        'Kayıt sırasında bir hata oluştu.' => 'An error occurred during registration.',
        'Oturum doğrulanamadı. Sayfayı yenileyip tekrar deneyin.' => 'Session verification failed. Refresh the page and try again.',
        'Oturum doğrulanamadı. Sayfayı yenileyin.' => 'Session verification failed. Refresh the page.',
        'Mentorluk talebini yalnızca öğrenciler gönderebilir.' => 'Only students can send mentorship requests.',
        'Geçersiz mentor seçimi.' => 'Invalid mentor selection.',
        'Mentor bulunamadı veya hesabı aktif değil.' => 'Mentor not found or the account is inactive.',
        'Talep gönderilemedi. Tekrar deneyin.' => 'Could not send the request. Please try again.',
        'Talepleri yalnızca ilgili mentor yönetebilir.' => 'Only the assigned mentor can manage requests.',
        'Geçersiz işlem.' => 'Invalid action.',
        'Talep bulunamadı veya daha önce işlenmiş.' => 'Request not found or already processed.',
        'Talep güncellenemedi. Yenileyip tekrar deneyin.' => 'Could not update the request. Refresh and try again.',
        'İşlem sırasında hata oluştu.' => 'An error occurred while processing the request.',
        'Güvenlik doğrulaması başarısız. Sayfayı yenileyin.' => 'Security verification failed. Refresh the page.',
        'Etkinlik oluşturuldu.' => 'Event created.',
        'Etkinlik güncellendi.' => 'Event updated.',
        'Bu etkinliği silmek istediğine emin misin?' => 'Are you sure you want to delete this event?',
        '© ' => '© ',
        'Ad soyad zorunludur ve en fazla 100 karakter olabilir.' => 'Full name is required and may not exceed 100 characters.',
        'Alanlardan biri izin verilen uzunluğu aşıyor.' => 'One of the fields exceeds the allowed length.',
        'Geçerli bir mezuniyet yılı girin.' => 'Enter a valid graduation year.',
        'Fotoğraf yüklenemedi.' => 'Photo upload failed.',
        'Fotoğraf en fazla 5 MB olabilir.' => 'The photo must not exceed 5 MB.',
        'Geçersiz dosya.' => 'Invalid file.',
        'JPG, PNG veya WEBP fotoğraf yükleyin.' => 'Upload a JPG, PNG, or WEBP photo.',
        'Fotoğrafın boyutları çok büyük.' => 'The photo dimensions are too large.',
        'WampServer üzerinde GD eklentisini etkinleştirin.' => 'Enable the GD extension in WampServer.',
        'Fotoğraf işlenemedi.' => 'The photo could not be processed.',
        'Fotoğraf klasörü oluşturulamadı.' => 'Could not create the photo folder.',
        'Fotoğraf kaydedilemedi.' => 'Could not save the photo.',
        'CV yüklenemedi.' => 'CV upload failed.',
        'CV dosyası en fazla 5 MB olabilir.' => 'The CV file must not exceed 5 MB.',
        'Yüklenecek CV dosyası seçilmedi.' => 'No CV file was selected.',
        'Yalnızca geçerli PDF CV dosyası yükleyin.' => 'Upload a valid PDF CV file only.',
        'CV klasörü oluşturulamadı.' => 'Could not create the CV folder.',
        'CV kaydedilemedi.' => 'Could not save the CV.',
        'Profil kaydedilemedi. Tekrar deneyin.' => 'Could not save the profile. Please try again.',
        'Profilin başarıyla güncellendi.' => 'Your profile was updated successfully.',
        'Kullanıcı bulunamadı.' => 'User not found.',
        'Bu sayfaya erişim yetkiniz yok.' => 'You are not authorized to access this page.',
        'Etkinlikler yüklenemedi. Veritabanı ayarlarını kontrol edin.' => 'Could not load events. Check the database settings.',
        'Görsel yüklenemedi.' => 'Image upload failed.',
        'Görsel en fazla 5 MB olabilir.' => 'The image must not exceed 5 MB.',
        'JPG, PNG veya WEBP kullanın.' => 'Use JPG, PNG, or WEBP.',
        'Görsel boyutları geçersiz.' => 'Image dimensions are invalid.',
        'Görsel işlenemedi.' => 'The image could not be processed.',
        'Etkinlik oluşturulamadı.' => 'Could not create the event.',
        'Etkinlik güncellenemedi.' => 'Could not update the event.',
        'Etkinlik silinemedi.' => 'Could not delete the event.',
        'İsim, bölüm, şirket veya uzmanlık ara...' => 'Search name, department, company, or expertise...',
        'Örn. Kariyer tavsiyesi' => 'e.g. Career advice',
        'Mesaj en fazla 3000 karakter olabilir.' => 'The message may not exceed 3000 characters.',
        'Tamamlandı' => 'Completed',
        'Beklemede' => 'Pending',
        'Kabul edildi' => 'Accepted',
        'Reddedildi' => 'Rejected',
        'Bekleyen' => 'Pending',

        // Genel arayüz ve yeni eklenen sayfalar
        'Etkinlik Oluştur' => 'Create Event',
        'Etkinliği Oluştur' => 'Create Event',
        'Etkinlik başarıyla oluşturuldu!' => 'The event was created successfully!',
        'Etkinlik görseli' => 'Event image',
        'Etkinlik Ara' => 'Search Events',
        'Etkinlik bulunamadı.' => 'No event found.',
        'Detayları Gör' => 'View Details',
        'Daha fazla bilgi' => 'More information',
        'Geri dön' => 'Go back',
        'Kaydet' => 'Save',
        'Güncelle' => 'Update',
        'Gönder' => 'Submit',
        'İptal' => 'Cancel',
        'Evet' => 'Yes',
        'Hayır' => 'No',
        'Yükleniyor...' => 'Loading...',
        'Sonuç bulunamadı.' => 'No results found.',
        'Bir hata oluştu.' => 'An error occurred.',
        'Başarılı' => 'Successful',
        'Başarısız' => 'Failed',
        'Mesaj gönder' => 'Send message',
        'Mesaj gönderildi.' => 'Message sent.',
        'Bildirimler' => 'Notifications',
        'Ayarlar' => 'Settings',
        'Güvenli çıkış' => 'Secure logout',
        'Kariyer hedefi' => 'Career goal',
        'Kariyer hedefin' => 'Your career goal',
        'Kariyer hedefini yaz...' => 'Enter your career goal...',
        'Kariyer hedefi güncellendi.' => 'Career goal updated.',
        'PDF dosyasını metne dönüştür' => 'Convert PDF to text',
        'PDF seç' => 'Choose PDF',
        'Metne dönüştür' => 'Convert to text',
        'Dönüştürülen metin' => 'Converted text',
        'WhatsApp ile iletişime geç' => 'Contact via WhatsApp',
        'Bize ulaşın' => 'Contact us',
        'E-posta gönder' => 'Send email',
        'Yapay zekâ asistanı' => 'AI Assistant',
        'Merhaba! Sana nasıl yardımcı olabilirim?' => 'Hello! How can I help you?',
        'Mesajınızı yazın...' => 'Type your message...',
        'Yanıt hazırlanıyor...' => 'Preparing a response...',
        'CV görüntüle' => 'View CV',
        'Profil fotoğrafını değiştir' => 'Change profile photo',
        'Henüz bilgi eklenmemiş.' => 'No information has been added yet.',
        'Bu alan boş bırakılamaz.' => 'This field cannot be left blank.',
        'Geçersiz tarih.' => 'Invalid date.',
        'Lütfen tekrar deneyin.' => 'Please try again.',
        'Oturumunuz sona erdi. Tekrar giriş yapın.' => 'Your session has expired. Please log in again.',
    ];

    $html = str_replace('</html>', '</html>', $html);
    $html = strtr($html, $translations);
    return $html;
}

if (!defined('MEZUNNET_LANGUAGE_BUFFER_STARTED')) {
    define('MEZUNNET_LANGUAGE_BUFFER_STARTED', true);
    ob_start('translatePageOutput');
}
