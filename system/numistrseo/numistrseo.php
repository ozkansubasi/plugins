<?php
/**
 * @package     plg_system_numistrseo
 * @copyright   Copyright (C) 2026 NumisTR. All rights reserved.
 * @license     GNU General Public License version 2 or later
 *
 * M4-b / M4-c (ADR-011, 2026-10-16) — sikke sayfalarında TR ↔ EN eşi `coin-id` alanından bulunur:
 *  - <link rel="canonical"> sayfanın kendi dilindeki adresi (TR kopya `*` dilli olduğu için /en/ yolunda da açılıyor →
 *    yinelenen içerik; canonical TR yolunu gösterir),
 *  - <link rel="alternate" hreflang> tr-TR / en-GB / x-default (eş varsa),
 *  - dil değiştirici (YOOtheme `mod-languages`) karşı dilde ana sayfa yerine aynı sikkenin kopyasına gider.
 * Joomla ilişkilendirmesi (#__associations) KULLANILMAZ: TR sikkeler `*` dilli, Joomla `*` makaleyi ilişkilendiremez;
 * tr-TR'ye geçmek mevcut /en/…/<TR kimliği> adreslerini 404 yapar (ölçüldü). Dil ve veri değişmez.
 *
 * 1.1.0 (6 Ara 2026; kullanıcı kararı "İkisi de İngilizce", pano NT-261206-042638mp) — hedef okur Türkiye dışı:
 *  - sikke sayfalarında x-default İngilizce eşi gösterir (sikke dışı sayfalarda aynı şey dil süzgeci eklentisinin
 *    "x-default dili" ayarıyla yapılır);
 *  - kök adres (/) tarayıcının ilk tercihi Türkçe değilse İngilizce ana sayfaya 302 ile gider; Türkçeyse ya da ziyaretçi
 *    daha önce dil seçtiyse (dil çerezi) Joomla'nın kendi yönlendirmesi çalışır (/tr/). /tr/ ve /en/ adresleri değişmez;
 *  - sikke dışı sayfalarda canonical satırının ezdiği KENDİ dil hreflang satırı özel etiketle yeniden basılır.
 *
 * 1.2.0 (6 Ara 2026; kullanıcı kararı "Sitede paylaş düğmesi") — bağlantı önizlemesinde sayfanın kendi görseli:
 *  - sikke sayfası: sikkenin serbest lisanslı (license_ok = 1), kaynağı erişilebilir ilk görselinin küçük hali
 *    (EN kopyada aynı coin-id'li TR kopyanın görseli; galeriyle aynı eşleme);
 *  - blog yazısı: yazının giriş görseli (sikke görseliyse aynı lisans kapısından geçer; dosyaysa kendisi);
 *  - uygun görsel yoksa sitenin genel görseli kalır. Etiketleri tema basar (templates/yootheme/index.php, elle eklenmiş
 *    blok); eklenti yalnız görsel etiketlerinin değerini değiştirir. Tema bloğu yoksa hiçbir şey yapmaz.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;

require_once __DIR__ . '/helper.php';

class PlgSystemNumistrseo extends CMSPlugin
{
    /** @var \Joomla\CMS\Application\CMSApplication */
    protected $app;

    /** @var \Joomla\Database\DatabaseDriver */
    protected $db;

    /** @var array|null ['canonical' => url, 'alternates' => [hreflang => url], 'xdefault' => url|null, 'switcher' => [KOD => url]] */
    private $es = null;

    /** @var array|null 1.2.0 — bağlantı önizlemesi: PlgNumistrSeoHelper::onizlemeVerisi() çıktısı */
    private $og = null;

    /** 1.1.0 — kök adres: tarayıcı Türkçe değilse İngilizce ana sayfa (bkz. dosya başlığı). */
    public function onAfterInitialise()
    {
        $hedef = null;

        try {
            $hedef = $this->kokHedefi();
        } catch (\Throwable $e) {
            $hedef = null;   // karar verilemezse Joomla'nın kendi yönlendirmesi çalışır
        }

        if ($hedef === null) {
            return;
        }

        // yanıt tarayıcı diline bağlı: kalıcı (301) değil geçici yönlendirme, önbelleğe alınmaz
        $this->app->setHeader('Cache-Control', 'no-store, max-age=0', true);
        $this->app->setHeader('Vary', 'Accept-Language', true);
        $this->app->redirect($hedef, 302);
    }

    /** Kök adres isteğinde İngilizce ana sayfanın adresi; yönlendirme gerekmiyorsa null. */
    private function kokHedefi()
    {
        if (!$this->app->isClient('site') || !in_array($this->app->getInput()->getMethod(), array('GET', 'HEAD'), true)) {
            return null;
        }

        $uri = Uri::getInstance();
        $kok = rtrim(Uri::base(true), '/');
        $yol = rtrim((string) $uri->getPath(), '/');

        // yalnız kök adres; "/index.php?option=…" gibi adresler ve dili belirtilmiş istekler Joomla'ya kalır
        if ($yol !== $kok || $uri->hasVar('option') || $uri->hasVar('lang') || $uri->hasVar('Itemid') || $uri->hasVar('view')) {
            return null;
        }

        // ziyaretçi daha önce dil seçtiyse (dil süzgecinin çerezi) o seçim geçerlidir
        if ((string) $this->app->getInput()->cookie->getString(ApplicationHelper::getHash('language'), '') !== '') {
            return null;
        }

        if (PlgNumistrSeoHelper::tarayiciTurkce($this->app->getInput()->server->getString('HTTP_ACCEPT_LANGUAGE', ''))) {
            return null;   // Joomla /tr/ adresine yollar
        }

        $sorgu = (string) $uri->getQuery();

        return $kok . '/en/' . ($sorgu !== '' ? '?' . $sorgu : '');
    }

    public function onAfterDispatch()
    {
        if (!$this->app->isClient('site') || $this->app->getDocument()->getType() !== 'html') {
            return;
        }

        $in = $this->app->getInput();

        if ($in->getCmd('option') !== 'com_content' || $in->getCmd('view') !== 'article' || $in->getInt('id') <= 0) {
            return;
        }

        try {
            $this->es = $this->hesapla($in->getInt('id'));
        } catch (\Throwable $e) {
            $this->es = null;   // SEO etiketi yoksa sayfa yine çalışır
        }

        try {
            $this->og = $this->onizlemeBul($in->getInt('id'));
        } catch (\Throwable $e) {
            $this->og = null;   // önizleme görseli bulunamazsa sitenin genel görseli kalır
        }
    }

    /** 1.2.0 — sayfanın önizleme görseli (bkz. dosya başlığı); yoksa null. */
    private function onizlemeBul(int $id)
    {
        $db  = $this->db ?: \Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $kok = rtrim(Uri::root(), '/');

        // lisans kapısı: yalnız serbest lisanslı ve kaynağı erişilebilir görsel (blog figürleriyle aynı kural)
        $kapi = function ($q) use ($db) {
            return $q->where($db->quoteName('license_ok') . ' = 1')->where($db->quoteName('source_unavailable') . ' = 0');
        };

        if ($this->es) {
            $sahipler = array_filter(array_map('intval', (array) ($this->es['sahipler'] ?? array())));

            if (!$sahipler) {
                return null;
            }

            $gid = (int) $db->setQuery($kapi($db->getQuery(true)
                ->select($db->quoteName('image_id'))
                ->from($db->quoteName('coins_images'))
                ->where($db->quoteName('coin_id') . ' IN (' . implode(',', $sahipler) . ')'))
                ->order($db->quoteName('coin_id') . ' ASC, ' . $db->quoteName('ordering') . ' ASC'), 0, 1)->loadResult();

            return $gid > 0
                ? PlgNumistrSeoHelper::onizlemeVerisi(PlgNumistrSeoHelper::sikkeGorselAdresi($kok, $gid), (string) ($this->es['baslik'] ?? ''))
                : null;
        }

        $m = $db->setQuery($db->getQuery(true)
            ->select($db->quoteName(array('title', 'images', 'state')))
            ->from($db->quoteName('#__content'))
            ->where($db->quoteName('id') . ' = ' . $id))->loadObject();

        if (!$m || (int) $m->state !== 1) {
            return null;
        }

        $g = PlgNumistrSeoHelper::girisGorseli($m->images);

        if ($g === null) {
            return null;
        }

        if ($g['tur'] === 'sikke') {
            $gid = (int) $db->setQuery($kapi($db->getQuery(true)
                ->select($db->quoteName('image_id'))
                ->from($db->quoteName('coins_images'))
                ->where($db->quoteName('image_id') . ' = ' . (int) $g['id'])))->loadResult();

            return $gid > 0
                ? PlgNumistrSeoHelper::onizlemeVerisi(PlgNumistrSeoHelper::sikkeGorselAdresi($kok, $gid), (string) $m->title)
                : null;
        }

        if (!is_file(JPATH_ROOT . '/' . $g['dosya'])) {
            return null;
        }

        return PlgNumistrSeoHelper::onizlemeVerisi($kok . '/' . $g['yol'], (string) $m->title, $g['w'], $g['h'], $g['mime']);
    }

    public function onBeforeCompileHead()
    {
        if (!$this->es) {
            $this->kendiDil();

            return;
        }

        $doc = $this->app->getDocument();

        foreach ($doc->_links as $href => $l) {
            if (($l['relation'] ?? '') === 'canonical'
                || (($l['relation'] ?? '') === 'alternate' && isset($l['attribs']['hreflang']))) {
                unset($doc->_links[$href]);
            }
        }

        // canonical çoğu zaman hreflang tr-TR ile aynı adres; addHeadLink adres başına tek etiket tuttuğu için (1.0.0'da canonical
        // ezildi) canonical ve x-default dil süzgeci eklentisi gibi özel etiketle basılır
        $doc->addCustomTag('<link href="' . htmlspecialchars($this->es['canonical'], ENT_QUOTES, 'UTF-8') . '" rel="canonical">');

        foreach ($this->es['alternates'] as $hreflang => $url) {
            $doc->addHeadLink(htmlspecialchars($url, ENT_QUOTES, 'UTF-8'), 'alternate', 'rel', array('hreflang' => $hreflang));
        }

        if ($this->es['xdefault']) {
            $doc->addCustomTag('<link href="' . htmlspecialchars($this->es['xdefault'], ENT_QUOTES, 'UTF-8') . '" rel="alternate" hreflang="x-default">');
        }
    }

    /** 1.1.0 — sikke dışı sayfa: canonical'ın ezdiği kendi dil hreflang satırı (bkz. dosya başlığı). */
    private function kendiDil()
    {
        try {
            if (!$this->app->isClient('site')) {
                return;
            }

            $doc = $this->app->getDocument();

            if ($doc->getType() !== 'html' || !is_array($doc->_links)) {
                return;
            }

            $etiket = PlgNumistrSeoHelper::kendiDilEtiketi($doc->_links, (string) $this->app->getLanguage()->getTag(),
                Uri::getInstance()->toString(array('scheme', 'host', 'port', 'path')));

            if ($etiket !== null) {
                $doc->addCustomTag($etiket);
            }
        } catch (\Throwable $e) {
            // SEO etiketi yoksa sayfa yine çalışır
        }
    }

    public function onAfterRender()
    {
        $dil = $this->es && !empty($this->es['switcher']);

        if (!$dil && !$this->og) {
            return;
        }

        $govde = (string) $this->app->getBody();

        if ($dil) {
            $govde = PlgNumistrSeoHelper::dilDegistirici($govde, $this->es['switcher']);
        }

        if ($this->og) {
            $govde = PlgNumistrSeoHelper::onizleme($govde, $this->og);
        }

        $this->app->setBody($govde);
    }

    private function hesapla(int $id)
    {
        $db  = $this->db ?: \Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $fid = (int) $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__fields'))
            ->where($db->quoteName('name') . ' = ' . $db->quote('coin-id'))
            ->where($db->quoteName('context') . ' = ' . $db->quote('com_content.article')))->loadResult();

        if ($fid <= 0) {
            return null;
        }

        $cur = $db->setQuery($db->getQuery(true)
            ->select($db->quoteName(array('id', 'title', 'alias', 'catid', 'language', 'state')))
            ->from($db->quoteName('#__content'))
            ->where($db->quoteName('id') . ' = ' . $id))->loadObject();

        if (!$cur || (int) $cur->state !== 1) {
            return null;
        }

        $coin = trim((string) $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('value'))
            ->from($db->quoteName('#__fields_values'))
            ->where($db->quoteName('field_id') . ' = ' . $fid)
            ->where($db->quoteName('item_id') . ' = ' . $db->quote((string) $id)))->loadResult());

        if ($coin === '') {
            return null;   // sikke değil (coin-id yalnız sikkelerde)
        }

        if ($cur->language === 'en-GB') {
            $benim = 'en-GB';
            $karsi = array('*', 'tr-TR');
        } elseif ($cur->language === '*' || $cur->language === 'tr-TR') {
            $benim = 'tr-TR';
            $karsi = array('en-GB');
        } else {
            return null;
        }

        // aynı coin-id'li tüm yayındaki kopyalar (iki dil, kendisi dahil) — karşılıklılık denetimi için
        $hepsi = $db->setQuery($db->getQuery(true)
            ->select('c.id, c.title, c.alias, c.catid, c.language')
            ->from($db->quoteName('#__content', 'c'))
            ->join('INNER', $db->quoteName('#__fields_values', 'v') . ' ON v.item_id = CAST(c.id AS CHAR) COLLATE utf8mb4_unicode_ci')
            ->where('v.field_id = ' . $fid)
            ->where('v.value = ' . $db->quote($coin))
            ->where('c.state = 1')
            ->where('c.language IN (' . implode(',', array_map(array($db, 'quote'), array('*', 'tr-TR', 'en-GB'))) . ')'))->loadAssocList() ?: array();

        $adaylar = array_values(array_filter($hepsi, function ($a) use ($karsi, $id) {
            return (int) $a['id'] !== $id && in_array($a['language'], $karsi, true);
        }));
        $es = PlgNumistrSeoHelper::esSec($adaylar, (string) $cur->title);
        // 1.0.2: hreflang yalnız karşılıklı çiftte — mükerrer EN kopyalardan (822 grup) seçilmeyen kopya TR'yi gösterse de TR onu
        // göstermez; tek yönlü hreflang arama motorunca yok sayılır, basılmaz (canonical ve dil değiştirici kalır)
        $karsilikli = $es !== null && PlgNumistrSeoHelper::karsilikliMi($hepsi, $es, (int) $cur->id);
        $ben = $this->url((int) $cur->id, (string) $cur->alias, (int) $cur->catid, $benim);
        // dil değiştirici: kendi dili de verilir — TR kopya /en/ yolunda açıldığında TR bağlantısı da sikkede kalsın
        $out = array('canonical' => $ben, 'alternates' => array(), 'xdefault' => null,
            'switcher' => array($benim === 'tr-TR' ? 'TR' : 'EN' => $ben),
            // 1.2.0: önizleme görseli — görseller Türkçe kopyaya bağlıdır (coins_images.coin_id): TR sayfada kendi görseli,
            // EN sayfada aynı coin-id'li TR kopyaların görseli (galeri modülüyle aynı eşleme)
            'baslik'   => (string) $cur->title,
            'sahipler' => $benim === 'tr-TR'
                ? array((int) $cur->id)
                : array_values(array_map('intval', array_column(array_filter($hepsi, function ($a) {
                    return $a['language'] !== 'en-GB';
                }), 'id'))));

        if ($es) {
            $esDil = $benim === 'tr-TR' ? 'en-GB' : 'tr-TR';
            $o     = $this->url((int) $es['id'], (string) $es['alias'], (int) $es['catid'], $esDil);
            $tr    = $benim === 'tr-TR' ? $ben : $o;
            $out['switcher'][$esDil === 'en-GB' ? 'EN' : 'TR'] = $o;

            if ($karsilikli) {
                $en                = $benim === 'en-GB' ? $ben : $o;
                $out['alternates'] = array('tr-TR' => $tr, 'en-GB' => $en);
                $out['xdefault']   = $en;   // 1.1.0: varsayılan dil İngilizce (önce TR'ydi)
            }
        }

        return $out;
    }

    private function url(int $id, string $alias, int $catid, string $lang)
    {
        return Route::link('site', RouteHelper::getArticleRoute($id . ':' . $alias, $catid, $lang), false, Route::TLS_IGNORE, true);
    }
}
