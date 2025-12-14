# Telefon Numarası Doğrulama Servisi (Mikroservis Mimarisi)

Bu proje, 6 basamaklı telefon numaralarını belirli matematiksel kurallara göre doğrulayan
ve geçerli numaraları MySQL veritabanına kaydeden bir mikroservis mimarisidir.

## Mimari

- **db**: MySQL konteyneri
- **api**: PHP ile yazılmış RESTful API
- **frontend**:basit HTML/JS arayüzü

Tüm servisler `docker-compose` ile ayağa kaldırılır.

## Çalıştırma

Proje kök dizininde:

```bash
docker-compose up --build
```

Ardından:

- Frontend arayüzü: http://localhost:3000
- API: http://localhost:8080

## Endpointler

### 1. POST /api/phone/validate

Telefon numarasını sadece kontrol eder (DB'ye kaydetmez).

İstek gövdesi (JSON):

```json
{
  "number": "054153"
}
```

Örnek yanıt:

```json
{
  "number": "054153",
  "rules": {
    "hasNonZeroDigit": true,
    "sumFirstEqualsLast": true,
    "sumOddEqualsEven": true
  },
  "isValid": true
}
```

Geçersiz formatlarda (6 basamak değil, rakam değil vb.) `400 Bad Request` döner.

### 2. POST /api/registration

Telefon numarasını doğrular ve geçerliyse veritabanına kaydeder.

İstek gövdesi:

```json
{
  "name": "Ali Veli",
  "email": "ali@example.com",
  "phone": "054153"
}
```

Başarılı yanıt (`201 Created`):

```json
{
  "status": "accepted",
  "message": "Telefon numarası geçerli, kayıt başarıyla oluşturuldu.",
  "data": {
    "id": 1,
    "name": "Ali Veli",
    "email": "ali@example.com",
    "phone": "054153",
    "createdAt": "2025-11-17T12:34:56+03:00"
  }
}
```

Geçersiz numara için (`422 Unprocessable Entity`):

```json
{
  "status": "denied",
  "message": "Geçersiz telefon numarası. Lütfen yeni bir numara deneyin.",
  "isValid": false
}
```

Aynı telefon numarası tekrar kaydedilmek istenirse:

```json
{
  "status": "denied",
  "message": "Bu telefon numarası zaten kayıtlı.",
  "isValid": false
}
```

### 3. GET /api/phone/count

Kasaba kurallarına uyan toplam farklı telefon numarası sayısını algoritmik olarak hesaplar:

```json
{
  "validPhoneCount": 1234
}
```

## Veritabanı Şeması

Tablo: `registrations`

- `id` – INT, AUTO_INCREMENT, PRIMARY KEY
- `name` – VARCHAR(100)
- `email` – VARCHAR(150)
- `phone` – CHAR(6), UNIQUE
- `created_at` – TIMESTAMP, varsayılan CURRENT_TIMESTAMP

Tablo tanımı `db/init.sql` içerisinde otomatik olarak oluşturulur.
