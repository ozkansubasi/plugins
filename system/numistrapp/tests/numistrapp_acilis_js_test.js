/**
 * plg_system_numistrapp 1.4.0 — UTM'li açılış betiğinin davranış sınaması (sahte tarayıcı ortamı; ağ yok):
 *   node plugins/system/numistrapp/tests/numistrapp_acilis_js_test.js
 * Betik sayfa_uret.php ile üretilir (PlgSystemNumistrapp::acilisBetik()).
 */
const { execFileSync } = require('child_process');
const path = require('path');
const vm = require('vm');

const BETIK = JSON.parse(execFileSync('php', [path.join(__dirname, 'sayfa_uret.php')], { encoding: 'utf8', maxBuffer: 8 * 1024 * 1024 })).acilis_betik;
let gecti = 0, kaldi = 0;
function check(ad, kosul, ek) {
  if (kosul) { gecti++; console.log('  ok   ' + ad); } else { kaldi++; console.log('  FAIL ' + ad + (ek ? ' · ' + ek : '')); }
}

/**
 * Sahte ortam. secenek: {sorgu, yol, dil, webdriver, gezinme, performansYok, onIsleme, beacon: 'var'|'yok'|'hata'}
 */
function calistir(secenek) {
  const olay = [];                        // ['beacon', yol, gövde] | ['fetch', yol, ayar]
  const dinleyici = {};
  const navigator = { webdriver: !!secenek.webdriver };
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
    location: { search: secenek.sorgu === undefined ? '' : secenek.sorgu, pathname: secenek.yol === undefined ? '/en/' : secenek.yol },
    document: {
      documentElement: { lang: secenek.dil === undefined ? 'en-gb' : secenek.dil },
      prerendering: !!secenek.onIsleme,
      addEventListener(tur, f, ayar) { (dinleyici[tur] = dinleyici[tur] || []).push({ f, ayar }); },
    },
    fetch(yol, ayar) { olay.push(['fetch', yol, { method: ayar.method, keepalive: ayar.keepalive, credentials: ayar.credentials, body: String(ayar.body) }]); return Promise.resolve(); },
  };
  if (!secenek.performansYok) {
    kutu.performance = { getEntriesByType(tur) { return tur === 'navigation' ? [{ type: secenek.gezinme || 'navigate' }] : []; } };
  }
  kutu.window = kutu;
  let hata = null;
  try { vm.runInNewContext(BETIK, kutu); } catch (e) { hata = e; }
  return { olay, dinleyici, hata, kutu };
}
const govde = (o) => Object.fromEntries(new URLSearchParams(o[2]));

const UTM = '?utm_source=deneme&utm_medium=paid_social&utm_campaign=sayac-test';

// --- sayılan geliş ---
let r = calistir({ sorgu: UTM, yol: '/en/' });
check('UTM\'li geliş: tek bildirim, İngilizce uç', r.olay.length === 1 && r.olay[0][0] === 'beacon' && r.olay[0][1] === '/en/app/acilis' && !r.hata);
check('gövde: s, m, c, n, p', JSON.stringify(govde(r.olay[0])) === JSON.stringify({ s: 'deneme', m: 'paid_social', c: 'sayac-test', n: '', p: '/en/' }));
r = calistir({ sorgu: UTM + '&utm_content=klip-deneme', yol: '/tr/app', dil: 'tr' });
check('utm_content gönderilir', r.olay.length === 1 && govde(r.olay[0]).n === 'klip-deneme' && govde(r.olay[0]).c === 'sayac-test');
r = calistir({ sorgu: UTM, yol: '/tr/antik-yerlesimler', dil: 'tr-tr' });
check('Türkçe sayfa: Türkçe uç', r.olay.length === 1 && r.olay[0][1] === '/tr/app/acilis' && govde(r.olay[0]).p === '/tr/antik-yerlesimler');
r = calistir({ sorgu: UTM, yol: '/tr/app', dil: 'tr' });
check('uygulama sayfası (lang="tr")', r.olay.length === 1 && r.olay[0][1] === '/tr/app/acilis');
r = calistir({ sorgu: UTM, dil: '' });
check('dil belirtilmemişse İngilizce uç', r.olay.length === 1 && r.olay[0][1] === '/en/app/acilis');
r = calistir({ sorgu: '?utm_campaign=kis&x=1' });
check('yalnız kampanya da gönderilir', r.olay.length === 1 && JSON.stringify(govde(r.olay[0])) === JSON.stringify({ s: '', m: '', c: 'kis', n: '', p: '/en/' }));
r = calistir({ sorgu: '?gclid=abc&utm_source=google&utm_medium=cpc' });
check('tıklama kimliği gövdeye girmez', r.olay.length === 1 && !('gclid' in govde(r.olay[0])) && !r.olay[0][2].includes('abc'));
r = calistir({ sorgu: '?utm_source=' + encodeURIComponent('kış kampanyası') });
check('Türkçe ve boşluklu değer çözülerek gider (sunucu temizler)', r.olay.length === 1 && govde(r.olay[0]).s === 'kış kampanyası');

// --- sayılmayanlar ---
check('UTM\'siz geliş: bildirim yok', calistir({ sorgu: '' }).olay.length === 0);
check('başka parametreler: bildirim yok', calistir({ sorgu: '?q=utm&page=2' }).olay.length === 0);
check('yalnız utm_content / utm_term: bildirim yok', calistir({ sorgu: '?utm_content=bio&utm_term=sikke' }).olay.length === 0);
check('boş UTM değerleri: bildirim yok', calistir({ sorgu: '?utm_source=&utm_medium=' }).olay.length === 0);
check('otomasyonla sürülen tarayıcı: bildirim yok', calistir({ sorgu: UTM, webdriver: true }).olay.length === 0);
check('sayfa yenileme: bildirim yok', calistir({ sorgu: UTM, gezinme: 'reload' }).olay.length === 0);
check('geri / ileri gezinme: bildirim yok', calistir({ sorgu: UTM, gezinme: 'back_forward' }).olay.length === 0);

// --- ortam farkları ---
check('gezinme bilgisi olmayan tarayıcı: yine gönderir', calistir({ sorgu: UTM, performansYok: true }).olay.length === 1);
r = calistir({ sorgu: UTM, beacon: 'yok' });
check('sendBeacon yoksa çerezsiz fetch', r.olay.length === 1 && r.olay[0][0] === 'fetch' && r.olay[0][1] === '/en/app/acilis'
  && r.olay[0][2].method === 'POST' && r.olay[0][2].keepalive === true && r.olay[0][2].credentials === 'omit' && r.olay[0][2].body.includes('s=deneme'));
r = calistir({ sorgu: UTM, beacon: 'hata' });
check('bildirim hata verirse sayfa etkilenmez', r.hata === null && r.olay.length === 0);
r = calistir({ sorgu: UTM, onIsleme: true });
check('ön işleme (prerender): hemen gönderilmez, olay beklenir', r.olay.length === 0 && (r.dinleyici.prerenderingchange || []).length === 1
  && r.dinleyici.prerenderingchange[0].ayar && r.dinleyici.prerenderingchange[0].ayar.once === true);
r.dinleyici.prerenderingchange[0].f();
check('sayfa görünür olunca bir kez gönderilir', r.olay.length === 1 && r.olay[0][1] === '/en/app/acilis');

// --- sınırlar ---
r = calistir({ sorgu: '?utm_source=' + 'a'.repeat(500) + '&utm_medium=' + 'b'.repeat(500) + '&utm_campaign=' + 'c'.repeat(500) + '&utm_content=' + 'n'.repeat(500), yol: '/en/' + 'x'.repeat(900) });
const g = govde(r.olay[0]);
check('uzun değerler 120, yol 300 karakterde kırpılır', g.s.length === 120 && g.m.length === 120 && g.c.length === 120 && g.n.length === 120 && g.p.length === 300);
check('betik çerez ve depolama okumaz', !/cookie|localStorage|sessionStorage|indexedDB/i.test(BETIK));

console.log(`\n${gecti} passed, ${kaldi} failed`);
process.exit(kaldi > 0 ? 1 : 0);
