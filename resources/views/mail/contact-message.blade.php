<!DOCTYPE html>
<html lang="tr"><head><meta charset="utf-8"><title>Yeni iletişim mesajı</title></head>
<body style="font-family:Arial,sans-serif;color:#142b45;line-height:1.6">
    <h1>Yeni iletişim mesajı</h1>
    <p><strong>Ad soyad:</strong> {{ $details['full_name'] }}</p>
    <p><strong>E-posta:</strong> {{ $details['email'] }}</p>
    <p><strong>Telefon:</strong> {{ $details['phone'] ?? 'Belirtilmedi' }}</p>
    <p><strong>Konu:</strong> {{ $details['subject'] }}</p>
    <h2>Mesaj</h2><div style="white-space:pre-wrap">{{ $details['message'] }}</div>
    <p>Yanıtlamak için e-posta uygulamanızın Yanıtla özelliğini kullanabilirsiniz.</p>
</body></html>
