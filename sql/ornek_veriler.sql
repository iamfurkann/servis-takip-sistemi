USE servis_takip;

INSERT INTO okullar (okul_adi)
SELECT 'Örnek Çınar İlkokulu'
WHERE NOT EXISTS (SELECT 1 FROM okullar WHERE okul_adi = 'Örnek Çınar İlkokulu');

INSERT INTO okullar (okul_adi)
SELECT 'Örnek Deniz Ortaokulu'
WHERE NOT EXISTS (SELECT 1 FROM okullar WHERE okul_adi = 'Örnek Deniz Ortaokulu');
