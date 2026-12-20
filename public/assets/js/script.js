// PHP tüm hataları üstte listeler. Alanı belli olanları ilgili kutunun altına taşı.
const hataKutusu = document.querySelector('.mesaj.hata');
if (hataKutusu) {
    for (const mesaj of hataKutusu.querySelectorAll('p[data-alan]')) {
        const alan = document.getElementById(mesaj.dataset.alan);
        if (!alan) continue;
        mesaj.className = 'alan-hata';
        const etiket = alan.closest('label');
        if (etiket) etiket.after(mesaj);
        else alan.after(mesaj);
    }
    if (!hataKutusu.textContent.trim()) {
        hataKutusu.textContent = 'İşaretli alanları kontrol edip tekrar deneyin.';
    }
}

const hataliAlan = document.querySelector('[aria-invalid="true"]');
if (hataliAlan) {
    hataliAlan.focus();
}

const menuDugmesi = document.getElementById('menu-dugmesi');
if (menuDugmesi) {
    const yanMenu = document.querySelector('.yan-menu');
    const menu = document.getElementById('ana-menu');
    const secili = menu.querySelector('[aria-current="page"]');
    menuDugmesi.hidden = false;
    yanMenu.classList.add('menu-hazir');

    function menuGoster(acik) {
        menu.classList.toggle('acik', acik);
        menuDugmesi.setAttribute('aria-expanded', acik ? 'true' : 'false');
        menuDugmesi.querySelector('span').textContent = acik ? 'Kapat' : 'Menü';
        if (secili && menu.offsetHeight) secili.scrollIntoView({block: 'nearest'});
    }

    menuGoster(false);
    window.matchMedia('(max-width: 1080px)').addEventListener('change', function () {
        menuGoster(false);
    });
    menuDugmesi.addEventListener('click', function () {
        menuGoster(!menu.classList.contains('acik'));
    });
    menu.addEventListener('click', function (olay) {
        if (olay.target.closest('a') && menu.classList.contains('acik')) menuGoster(false);
    });
    document.addEventListener('keydown', function (olay) {
        if (olay.key === 'Escape' && menu.classList.contains('acik')) {
            menuGoster(false);
            menuDugmesi.focus();
        }
    });

    function menuDisindaKapat(olay) {
        if (menu.classList.contains('acik') && !yanMenu.contains(olay.target)) menuGoster(false);
    }
    document.addEventListener('click', menuDisindaKapat);
    document.addEventListener('focusin', menuDisindaKapat);
}

const donem = document.querySelector('.donem-secimi #donem');
if (donem && document.getElementById('borc-olustur')) {
    // Ay değiştirilince ekranda hâlâ eski ayın kayıtları bulunur.
    function donemiKontrolEt() {
        const degisti = donem.value !== donem.defaultValue;
        document.getElementById('donem-uyarisi').hidden = !degisti;
        document.getElementById('borc-olustur').disabled = degisti;
        for (const dugme of document.querySelectorAll('.bekleyenler button')) {
            dugme.disabled = degisti;
        }
    }
    donem.addEventListener('input', donemiKontrolEt);
    donem.addEventListener('change', donemiKontrolEt);
    window.addEventListener('pageshow', donemiKontrolEt);
    donem.readOnly = false;
    donem.required = true;
    document.getElementById('ay-sec').hidden = true;
    document.getElementById('donem-goster').hidden = false;
    donemiKontrolEt();
}

const borc = document.getElementById('borc');
if (borc) {
    function borcuGoster() {
        const secim = borc.selectedOptions[0].dataset;
        document.getElementById('borc-bilgisi').hidden = !borc.value;
        document.getElementById('borc-ogrenci').textContent = secim.ogrenci || '';
        document.getElementById('borc-okul').textContent = secim.okul || '';
        document.getElementById('borc-donem').textContent = secim.donem || '';
        document.getElementById('borc-kalan').textContent = secim.kalan || '';
    }
    borc.addEventListener('change', borcuGoster);
    window.addEventListener('pageshow', borcuGoster);
    borcuGoster();
}

const hizmet = document.getElementById('hizmet_id');
if (hizmet) {
    function secenekleriGoster() {
        if (!hizmet.selectedOptions.length) return;
        const secim = hizmet.selectedOptions[0].dataset;
        const secenekler = document.querySelectorAll('#sefer_id option, #guzergah_durak_id option');
        for (const secenek of secenekler) {
            if (!secenek.value) continue;
            const yon = secenek.dataset.yon;
            const farkliYon = yon && secim.tur !== 'gidis_donus' && secim.tur !== yon;
            const farkliHat = secenek.dataset.guzergah !== secim.guzergah;
            secenek.hidden = Boolean(secim.guzergah && (farkliHat || farkliYon));
            secenek.disabled = secenek.hidden;
            if (secenek.hidden && secenek.selected) secenek.parentElement.value = '';
        }
    }

    hizmet.addEventListener('change', secenekleriGoster);
    secenekleriGoster();
}

// Uzun seçimlerde telefonda kesilen güzergâh ve tarihleri de göster.
for (const alan of document.querySelectorAll('#hizmet_id, #sefer_id, #tarife_id')) {
    const bilgi = document.createElement('small');
    alan.after(bilgi);
    function secimiYaz() {
        const secenek = alan.selectedOptions[0];
        bilgi.textContent = alan.value && secenek.text.length > 35 ? secenek.text : '';
        bilgi.hidden = !bilgi.textContent;
    }
    alan.addEventListener('change', secimiYaz);
    if (hizmet) hizmet.addEventListener('change', secimiYaz);
    secimiYaz();
}
