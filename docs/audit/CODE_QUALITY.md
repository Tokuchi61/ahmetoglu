# Kod kalitesi

Filament ürün formunda ilişkili ürünler aramayla en fazla 30 sonuç halinde getirilir. Önceden seçilen ilişkiler korunur. Kategori yolu için yalın sorgu kullanılır. Seçim yetkileri ve CRUD politikaları değiştirilmedi. Ürün özellikleri bağımsızdır. Şablon modülü kapsam dışıdır.

Ürün sayfası filtresinin sahibi Form Request, sayfalama sahibiyse liste servisidir. Arama sıralaması ve görünürlük tek sorgu sınıfında kaldı. Yeni bağımlılık, genel önbellek veya depo katmanı eklenmedi. PHPStan, Larastan ve Rector kurulu olmadığından tip analizi ve otomatik modernizasyon yapılmadı. PHP sözdizimi kontrolü tip analizi değildir.
