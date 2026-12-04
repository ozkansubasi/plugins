/**
 * plg_system_numistrapp — sayfadaki betiğin davranış sınaması (sahte tarayıcı ortamı; ağ yok):
 *   node plugins/system/numistrapp/tests/numistrapp_js_test.js
 * Sayfalar sayfa_uret.php ile üretilir; her senaryoda sayfanın SON betiği (yönlendirme + sayaç) çalıştırılır.
 */
const { execFileSync } = require('child_process');
const path = require('path');
const vm = require('vm');

const S = JSON.parse(execFileSync('php', [path.join(__dirname, 'sayfa_uret.php')], { encoding: 'utf8', maxBuffer: 8 * 1024 * 1024 }));
let gecti = 0, kaldi = 0;
function check(ad, kosul, ek) {
  if (kosul) { gecti++; console.log('  ok   ' + ad); } else { kaldi++; console.log('  FAIL ' + ad + (ek ? ' · ' + ek : '')); }
}
function sonBetik(html) {
  const m = [...html.matchAll(/<script>([\s\S]*?)<\/script>/g)];
  return m[m.length - 1][1];
}

const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
const ANDROID = 'Mozilla/5.0 (Linux; Android 13; 2209116AG) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';
const MASAUSTU = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15';

/** Sahte ortam. secenek: {ua, platform, dokunma, analitik, gtmHazir, beacon: 'var'|'yok'|'hata'} */
function ortam(secenek) {
  const olay = [];                       // sırayla: ['beacon', yol, gövde] | ['fetch', yol, ayar] | ['git', adres] | ['gtag', ad, ayar]
  const zamanlayici = [];
  let saat = 1000;
  const cipa = {};
  const rozet = (ad) => ({ addEventListener(tur, f) { (cipa[ad] = cipa[ad] || []).push([tur, f]); } });
  const rozetler = { '.rozet a.a': rozet('apple'), '.rozet a.g': rozet('google') };
  const navigator = { userAgent: secenek.ua, platform: secenek.platform || '', maxTouchPoints: secenek.dokunma || 0 };
  if (secenek.beacon !== 'yok') {
    navigator.sendBeacon = (yol, govde) => {
      if (secenek.beacon === 'hata') { throw new Error('engellendi'); }
      olay.push(['beacon', yol, String(govde)]);
      return true;
    };
  }
  const kutu = {
    navigator,
    URLSearchParams,
    location: { replace(adres) { olay.push(['git', adres]); } },
    document: { documentElement: { className: '' }, querySelector(secici) { return rozetler[secici] || null; } },
    fetch(yol, ayar) { olay.push(['fetch', yol, { method: ayar.method, keepalive: ayar.keepalive, credentials: ayar.credentials, body: String(ayar.body) }]); return Promise.resolve(); },
    setTimeout(f, ms) { zamanlayici.push({ f, an: saat + ms }); return zamanlayici.length; },
    Date: { now: () => saat },
    Object, JSON,
  };
  kutu.window = kutu;
  kutu.dataLayer = [];
  if (secenek.analitik !== undefined) { kutu.__nczAnalitik = secenek.analitik; }
  if (secenek.gtmHazir) {
    kutu.google_tag_manager = { 'G-SINAMA1': {} };
    kutu.gtag = function (tur, ad, ayar) { olay.push(['gtag', ad, { send_to: ayar.send_to, store: ayar.store }]); if (ayar && ayar.event_callback) { ayar.event_callback(); } };
  }
  return {
    kutu, olay, cipa,
    ilerlet(ms) {                         // sahte saat: zamanı gelen zamanlayıcılar sırayla çalışır
      const hedef = saat + ms;
      for (;;) {
        const sirada = zamanlayici.filter((z) => !z.bitti && z.an <= hedef).sort((a, b) => a.an - b.an)[0];
        if (!sirada) { break; }
        saat = sirada.an; sirada.bitti = true; sirada.f();
      }
      saat = hedef;
    },
    tikla(ad) { (cipa[ad] || []).forEach(([tur, f]) => { if (tur === 'click') { f(); } }); },
  };
}
function kos(html, secenek) {
  const o = ortam(secenek);
  vm.runInNewContext(sonBetik(html), o.kutu);
  return o;
}
const adlar = (o) => o.olay.map((x) => x[0]).join(',');
const BEKLENEN = 'e=instagram-sosyal-profil';

// 1) iPhone, analitik onayı yok (sosyal ağdan ilk kez gelen): beklemeden bildirim + yönlendirme
let o = kos(S.onayli, { ua: IPHONE, analitik: false });
check('iPhone, onay yok: önce bildirim, sonra yönlendirme', adlar(o) === 'beacon,git', adlar(o));
check('iPhone, onay yok: bildirim sayaç ucuna, yalnız mağaza + etiket', o.olay[0][1] === '/tr/app/say' && o.olay[0][2] === 'm=apple&' + BEKLENEN, JSON.stringify(o.olay[0]));
check('iPhone, onay yok: App Store adresine gider', o.olay[1][1] === S.adres.apple);
o.ilerlet(5000);
check('iPhone, onay yok: sonradan yinelenmez (tek bildirim, tek yönlendirme)', adlar(o) === 'beacon,git', adlar(o));
check('iPhone: yönlendirme sınıfı eklendi', o.kutu.document.documentElement.className.indexOf('yonlendir') !== -1);

// 2) Android, analitik onayı var, GA4 hedefi hazır: olay gönderilir, geri çağrıda bildirim + yönlendirme
o = kos(S.onayli, { ua: ANDROID, analitik: true, gtmHazir: true });
check('Android, onay var: GA4 olayı, bildirim, yönlendirme sırası', adlar(o) === 'gtag,beacon,git', adlar(o));
check('Android, onay var: bildirimde mağaza google', o.olay[1][2] === 'm=google&' + BEKLENEN && o.olay[2][1] === S.adres.google);
o.ilerlet(5000);
check('Android, onay var: yedek zamanlayıcı ikinci kez saymaz', adlar(o) === 'gtag,beacon,git', adlar(o));

// 3) Android, onay var ama GA4 hedefi hiç hazır olmuyor: 1,2 sn sonra bildirim + yönlendirme (tek sefer)
o = kos(S.onayli, { ua: ANDROID, analitik: true });
check('Android, GA4 hazır değil: hemen bir şey olmaz', adlar(o) === '', adlar(o));
o.ilerlet(1300);
check('Android, GA4 hazır değil: 1,2 sn sonra bildirim + yönlendirme', adlar(o) === 'beacon,git', adlar(o));
o.ilerlet(3000);
check('Android, GA4 hazır değil: 2,1 sn yedeği yinelemez', adlar(o) === 'beacon,git', adlar(o));

// 4) Masaüstü: yönlendirme yok, yüklemede bildirim yok; rozete tıklayınca sayılır
o = kos(S.onayli, { ua: MASAUSTU, platform: 'MacIntel', dokunma: 0, analitik: false });
check('masaüstü: yüklemede bildirim ve yönlendirme yok', adlar(o) === '', adlar(o));
o.tikla('apple');
check('masaüstü: App Store rozeti tıklaması sayılır', adlar(o) === 'beacon' && o.olay[0][2] === 'm=apple&' + BEKLENEN, JSON.stringify(o.olay));
o.tikla('google');
check('masaüstü: Play rozeti tıklaması sayılır', adlar(o) === 'beacon,beacon' && o.olay[1][2] === 'm=google&' + BEKLENEN);
check('masaüstü: tıklama yönlendirmeyi betikle yapmaz (bağlantının kendisi açar)', o.olay.every((x) => x[0] !== 'git'));

// 5) iPad (MacIntel + dokunmatik): App Store'a yönlendirilir ve sayılır
o = kos(S.onayli, { ua: MASAUSTU, platform: 'MacIntel', dokunma: 5, analitik: false });
check('iPad: bildirim (apple) + yönlendirme', adlar(o) === 'beacon,git' && o.olay[0][2] === 'm=apple&' + BEKLENEN, adlar(o));

// 6) Sayaç ayarı kapalı: bildirim yok, yönlendirme aynı
o = kos(S.sayimsiz, { ua: IPHONE, analitik: false });
check('sayaç kapalı: yalnız yönlendirme', adlar(o) === 'git' && o.olay[0][1] === S.adres.apple, adlar(o));
o.tikla('apple');
check('sayaç kapalı: rozet tıklaması da saymaz', adlar(o) === 'git', adlar(o));

// 7) sendBeacon yok: çerezsiz fetch yedeği
o = kos(S.onayli, { ua: IPHONE, analitik: false, beacon: 'yok' });
check('sendBeacon yok: fetch yedeği (POST, keepalive, çerezsiz), sonra yönlendirme', adlar(o) === 'fetch,git'
  && o.olay[0][1] === '/tr/app/say' && o.olay[0][2].method === 'POST' && o.olay[0][2].keepalive === true && o.olay[0][2].credentials === 'omit'
  && o.olay[0][2].body === 'm=apple&' + BEKLENEN, JSON.stringify(o.olay[0]));

// 8) Bildirim hata verirse yönlendirme yine olur
o = kos(S.onayli, { ua: ANDROID, analitik: false, beacon: 'hata' });
check('bildirim hata verirse yönlendirme engellenmez', adlar(o) === 'git' && o.olay[0][1] === S.adres.google, adlar(o));

// 9) Çerez eklentisi kapalı kip (onay kapısı yok): GA4 hazırsa olay + bildirim + yönlendirme
o = kos(S.onaysiz, { ua: IPHONE, gtmHazir: true });
check('çerez eklentisi kapalı: olay, bildirim, yönlendirme', adlar(o) === 'gtag,beacon,git', adlar(o));

// 10) Bildirimde yalnız iki alan var; adres, çerez ya da kimlik taşınmaz
o = kos(S.onayli, { ua: IPHONE, analitik: false });
const alanlar = [...new URLSearchParams(o.olay[0][2]).keys()];
check('bildirim gövdesi yalnız m ve e alanlarını taşır', JSON.stringify(alanlar) === '["m","e"]', JSON.stringify(alanlar));

console.log('\n' + gecti + ' passed, ' + kaldi + ' failed');
process.exit(kaldi > 0 ? 1 : 0);
