<?php
// Toplam kayıt sayısına göre son sayfayı ve atlanacak satır sayısını bul.
$son_sayfa = max(1, (int) ceil($toplam / 20));
$sayfa = min($sayfa, $son_sayfa);
$atla = ($sayfa - 1) * 20;

function sayfa_baglantilari($sayfa, $son_sayfa, $filtreler, $alan = 'sayfa')
{
    if ($son_sayfa <= 1) {
        return;
    }
    ?>
    <nav class="sayfalama" aria-label="<?= $alan === 'borc_sayfa' ? 'Açık borç sayfaları' : 'Liste sayfaları' ?>">
        <?php if ($sayfa > 1): ?>
            <a class="buton ikincil" rel="prev" href="?<?= guvenli(http_build_query($filtreler + [$alan => $sayfa - 1])) ?>">Önceki</a>
        <?php endif; ?>
        <span>Sayfa <?= $sayfa ?> / <?= $son_sayfa ?></span>
        <?php if ($sayfa < $son_sayfa): ?>
            <a class="buton ikincil" rel="next" href="?<?= guvenli(http_build_query($filtreler + [$alan => $sayfa + 1])) ?>">Sonraki</a>
        <?php endif; ?>
    </nav>
    <?php
}
