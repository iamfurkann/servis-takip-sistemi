<?php require __DIR__ . '/site_ust.php'; ?>
<main id="icerik" class="giris-alani">
    <div class="genislik giris-icerik">
        <section class="giris-kutusu">
            <h1><?= guvenli($sayfa_basligi) ?></h1>
            <p class="aciklama"><?= guvenli($aciklama) ?></p>
            <?php require __DIR__ . '/form_hatalari.php'; ?>
            <?php if ($giris_turu === 'yonetici' && isset($_SESSION['veli_id'])): ?>
                <p class="mesaj bilgi">Yönetici olarak giriş yaptığınızda bu tarayıcıdaki veli oturumu kapanır.</p>
            <?php elseif ($giris_turu === 'veli' && isset($_SESSION['yonetici_id'])): ?>
                <p class="mesaj bilgi">Veli olarak giriş yaptığınızda bu tarayıcıdaki yönetici oturumu kapanır.</p>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= guvenli($_SESSION['csrf']) ?>">
                <div class="alan">
                    <label for="kullanici_adi">Kullanıcı adı</label>
                    <input id="kullanici_adi" name="kullanici_adi" value="<?= guvenli($kullanici_adi) ?>" maxlength="50" autocomplete="username" required>
                </div>
                <div class="alan">
                    <label for="sifre">Şifre</label>
                    <div class="sifre-alani">
                        <input id="sifre" name="sifre" type="password" autocomplete="current-password" required>
                        <button id="sifre-goster" type="button" aria-controls="sifre" aria-label="Şifreyi göster" hidden>Göster</button>
                    </div>
                </div>
                <button class="buton" type="submit">Giriş yap</button>
            </form>
            <?php if ($giris_turu === 'yonetici'): ?>
                <p class="hesap-yardim">Veli misiniz? <a href="veli_giris.php">Veli girişine geçin</a></p>
            <?php else: ?>
                <p class="hesap-yardim">Giriş yapamıyor musunuz? <a href="index.php#basvuru">İletişim formundan hesap desteği isteyin</a>.</p>
            <?php endif; ?>
        </section>
        <img class="okul-yolu" src="assets/okul-yolu.svg" width="640" height="430" alt="">
    </div>
</main>
<script>
    const sifre = document.getElementById('sifre');
    const goster = document.getElementById('sifre-goster');
    goster.hidden = false;
    goster.addEventListener('click', function () {
        const gizli = sifre.type === 'password';
        sifre.type = gizli ? 'text' : 'password';
        goster.textContent = gizli ? 'Gizle' : 'Göster';
        goster.setAttribute('aria-label', gizli ? 'Şifreyi gizle' : 'Şifreyi göster');
    });
</script>
<?php require __DIR__ . '/site_alt.php'; ?>
