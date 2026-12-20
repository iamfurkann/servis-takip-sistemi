<?php if ($hatalar): ?>
    <div class="mesaj hata" role="alert">
        <?php foreach ($hatalar as $alan => $hata): ?>
            <?php if (is_string($alan) && $alan !== ''): ?>
                <p id="<?= guvenli($alan) ?>-hata" data-alan="<?= guvenli($alan) ?>"><?= guvenli($hata) ?></p>
            <?php else: ?>
                <p><?= guvenli($hata) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
