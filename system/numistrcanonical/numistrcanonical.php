<?php
/**
 * @package     NumisTR Canonical
 * @subpackage  plg_system_numistrcanonical
 * @version     1.2.0
 * @copyright   Copyright (C) 2026 NumisTR. All rights reserved.
 * @license     GNU General Public License version 2 or later
 *
 * BACKLOG C11 — sorgusuz `canonical`. Joomla'nın "System - SEF" eklentisi (Site Domain dolu) canonical'a
 * sorgu dizgesini de koyuyor: `/tr/?utm_source=x` kendi kendini canonical gösteriyor. Bu eklenti sayfa başı
 * derlenmeden hemen önce (onBeforeCompileHead, SEF eklentisinden sonra) var olan canonical'ı siler ve
 * `alan adı + yol` yazar. Sorgudan yalnız sayfalama parametreleri (ayar `keep_params`) kalır.
 *
 * Dokunmadığı durumlar: yönetim, HTML olmayan belge (hata sayfası, raw, json), SEF'siz adres
 * (sorguda `option` varsa — `/index.php?option=…` hepsi aynı yola düşmesin; SEF eklentisinin canonical'ı kalır).
 *
 * 1.1.0 (1 Ara 2026, NT-261201-173809ua, Search Console "kopya" bulguları) — iki kalıcı yönlendirme (onAfterRoute,
 * yalnız site + GET/HEAD + HTML; ikisi de ayardan kapatılabilir):
 *  - `component_redirect`: `/tr|en/component/content/article|category/…` ve `?option=com_content` adresleri, makalenin /
 *    kategorinin SEF adresine 301 (Joomla'nın kendi `RouteHelper` + `Route::_` adresi = sayfanın canonical'ı). Yalnız yayında
 *    ve ziyaretçinin görebildiği kayıt; SEF adresi yoksa (menü yolu yok, sonuç yine `component/` ya da sorgulu) dokunmaz.
 *  - `trailing_slash`: sondaki `/` tek biçim — `/tr/anatolian-coins/caria-coins/` → `…/caria-coins`; dil ana sayfası
 *    tersine `/tr` → `/tr/` (Joomla'nın kurduğu ana sayfa adresi). `component/` yolları ve `/index.php…` hariç.
 * 1.2.0 (27 Ara 2026, NT-261227-011656f7) — `section_redirect`: makale başka bir bölümün yolu altında istenirse
 * (`/en/coin-stories/33991-…`, doğrusu `/en/anatolian-atlas/33991-…`) site haritasındaki adresine tek 301; sorgu (utm_*) kalır.
 * Hedef, istekteki menüden bağımsız kurulur (haritadaki gibi). Sikke sayfaları kapsam dışı.
 *
 * Görsel ucu (`index.php?option=com_numistr&view=gorsel&format=raw`) ve `/api/` etkilenmez: biri HTML değil, öteki site
 * uygulaması değil.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

class PlgSystemNumistrcanonical extends CMSPlugin
{
    /** @var \Joomla\CMS\Application\CMSApplication */
    protected $app;

    protected $autoloadLanguage = true;

    /** Yönlendirmede atılan yönlendirme (routing) parametreleri; ötekiler (utm_*, start …) hedefe taşınır. */
    const YONLENDIRME_PARAMETRELERI = array('option', 'view', 'id', 'catid', 'Itemid', 'lang', 'layout', 'format');

    public function onAfterRoute()
    {
        if (!$this->app->isClient('site') || !$this->app->get('sef')) {
            return;
        }

        $in = $this->app->getInput();

        if (!in_array($in->getMethod(), array('GET', 'HEAD'), true) || $in->get('format', 'html') !== 'html') {
            return;
        }

        $uri   = Uri::getInstance();
        $path  = (string) $uri->getPath();
        $query = $uri->getQuery(true);

        if ((int) $this->params->get('trailing_slash', 1)) {
            $yeni = self::sondakiEgik($path);

            if ($yeni !== null) {
                $sorgu = (string) $uri->getQuery();
                $this->app->redirect($yeni . ($sorgu !== '' ? '?' . $sorgu : ''), 301);

                return;
            }
        }

        if ((int) $this->params->get('component_redirect', 1) && self::bilesenAdresi($path, $query)) {
            try {
                $hedef = $this->bilesenHedefi($in->getCmd('view'), $in->getInt('id'), $query);
            } catch (\Throwable $e) {
                $hedef = null;   // yönlendirme yoksa sayfa eskisi gibi açılır
            }

            if ($hedef !== null && $hedef !== $uri->toString(array('path', 'query'))) {
                $this->app->redirect($hedef, 301);
            }

            return;
        }

        if ((int) $this->params->get('section_redirect', 1) && $in->getCmd('option') === 'com_content'
            && $in->getCmd('view') === 'article' && $in->getCmd('task', '') === '' && self::bolumAdresi($path, $query)) {
            try {
                $hedef = $this->bolumHedefi($in->getInt('id'), $query);
            } catch (\Throwable $e) {
                $hedef = null;
            }

            if ($hedef !== null && self::bolumFarkli($path, $hedef)) {
                $this->app->redirect($hedef, 301);
            }
        }
    }

    /**
     * Makalenin haritadaki adresi. Joomla, kategorisinin menüsü olmayan makalede o anki menüye düşer ve yanlış bölümü
     * geri verir; bu yüzden adres kurulurken etkin menü geçici olarak ana sayfa yapılır (haritayı üreten betikle aynı sonuç).
     */
    private function bolumHedefi($id, array $query)
    {
        $menu  = $this->app->getMenu();
        $etkin = $menu->getActive();
        $ana   = $menu->getDefault($this->app->getLanguage()->getTag());

        if (!$ana) {
            return null;
        }

        $menu->setActive($ana->id);

        try {
            return $this->bilesenHedefi('article', $id, $query);
        } finally {
            if ($etkin) {
                $menu->setActive($etkin->id);
            }
        }
    }

    /**
     * Makale / kategori için Joomla'nın SEF adresi (yayında ve görülebilir kayıt), yoksa null.
     */
    private function bilesenHedefi($view, $id, array $query)
    {
        if ($id <= 0 || !in_array($view, array('article', 'category'), true)) {
            return null;
        }

        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $levels = array_map('intval', $this->app->getIdentity()->getAuthorisedViewLevels() ?: array(1));
        $now    = Factory::getDate()->toSql();

        if ($view === 'article') {
            $q = $db->getQuery(true)
                ->select($db->quoteName(array('id', 'alias', 'catid', 'language')))
                ->from($db->quoteName('#__content'))
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('state') . ' = 1')
                ->whereIn($db->quoteName('access'), $levels)
                ->where('(' . $db->quoteName('publish_up') . ' IS NULL OR ' . $db->quoteName('publish_up') . ' <= :n1)')
                ->where('(' . $db->quoteName('publish_down') . ' IS NULL OR ' . $db->quoteName('publish_down') . ' > :n2)')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':n1', $now)
                ->bind(':n2', $now);
            $k = $db->setQuery($q)->loadObject();

            if (!$k) {
                return null;
            }

            // `*` dilli kayıtlar (TR sikkeler) TR yolunda kanonik (numistrseo ile aynı kural)
            $route = Route::_(RouteHelper::getArticleRoute($k->id . ':' . $k->alias, (int) $k->catid, self::dil($k->language)), false);
        } else {
            $q = $db->getQuery(true)
                ->select($db->quoteName(array('id', 'language')))
                ->from($db->quoteName('#__categories'))
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('extension') . ' = ' . $db->quote('com_content'))
                ->where($db->quoteName('published') . ' = 1')
                ->whereIn($db->quoteName('access'), $levels)
                ->bind(':id', $id, ParameterType::INTEGER);
            $k = $db->setQuery($q)->loadObject();

            if (!$k) {
                return null;
            }

            $route = Route::_(RouteHelper::getCategoryRoute((int) $k->id, self::dil($k->language)), false);
        }

        return self::hedef((string) $route, self::kalanSorgu($query));
    }

    /** `*` → tr-TR (sitenin varsayılan dili, TR sikkeler `*`). */
    public static function dil($language)
    {
        return ($language === '*' || $language === '') ? 'tr-TR' : (string) $language;
    }

    /**
     * Sondaki `/` için hedef yol, gerekmiyorsa null. Dil ana sayfası `/tr/`, `/en/` biçiminde kalır (`/tr` → `/tr/`).
     */
    public static function sondakiEgik($path)
    {
        $path = (string) $path;

        if (preg_match('~^/(tr|en)$~', $path, $m)) {
            return '/' . $m[1] . '/';
        }

        if ($path === '' || $path === '/' || substr($path, -1) !== '/'
            || preg_match('~^/(tr|en)/$~', $path)
            || stripos($path, '/component/') !== false
            || stripos($path, '/index.php') === 0) {
            return null;
        }

        $yeni = rtrim($path, '/');

        return $yeni === '' ? null : $yeni;
    }

    /** `/tr|en/component/content/…` yolu ya da `option=com_content` sorgulu SEF'siz adres mi? (`tmpl` varsa hayır.) */
    public static function bilesenAdresi($path, array $query)
    {
        if (isset($query['tmpl'])) {
            return false;
        }

        return (bool) preg_match('~^/(tr|en)/component/content/~i', (string) $path)
            || (isset($query['option']) && $query['option'] === 'com_content');
    }

    /** `/tr|en/<bölüm…>/<kimlik>-<ad>` biçiminde SEF makale adresi mi? (`component/`, `tmpl`, `option` sorgusu hariç.) */
    public static function bolumAdresi($path, array $query)
    {
        return !isset($query['tmpl']) && !isset($query['option'])
            && stripos((string) $path, '/component/') === false
            && (bool) preg_match('~^/(tr|en)/(?:[^/]+/)+\d+-[^/]+$~', (string) $path);
    }

    /** Hedef başka bir yol mu? Sikke sayfaları (`/anatolian-coins/`) ve bölümsüz hedef kapsam dışı. */
    public static function bolumFarkli($path, $hedef)
    {
        $yol = (string) strtok((string) $hedef, '?');

        return self::bolumAdresi($yol, array()) && strpos($yol, '/anatolian-coins/') === false
            && rawurldecode($yol) !== rawurldecode((string) $path);
    }

    /** Hedefe taşınacak sorgu: yönlendirme parametreleri atılır, ötekiler (utm_*, start) kalır. */
    public static function kalanSorgu(array $query)
    {
        foreach (self::YONLENDIRME_PARAMETRELERI as $ad) {
            unset($query[$ad]);
        }

        return $query;
    }

    /** SEF hedefi: yol `component/` içeriyor ya da sorgulu (menü yolu yok) ise null. */
    public static function hedef($route, array $kalan)
    {
        $route = (string) $route;

        if ($route === '' || $route[0] !== '/' || strpos($route, '?') !== false || stripos($route, '/component/') !== false) {
            return null;
        }

        return $route . ($kalan ? '?' . http_build_query($kalan) : '');
    }

    public function onBeforeCompileHead()
    {
        if (!$this->app->isClient('site')) {
            return;
        }

        $doc = $this->app->getDocument();

        if (!$doc || $doc->getType() !== 'html') {
            return;
        }

        $uri  = Uri::getInstance();
        $keep = array_filter(array_map('trim', explode(',', (string) $this->params->get('keep_params', 'start,limitstart'))));
        $href = self::kanonik((string) $this->params->get('domain', 'https://www.numistr.org'), $uri->getPath(), $uri->getQuery(true), $keep);

        if ($href === null) {
            return;
        }

        foreach ($doc->_links as $adres => $baglanti) {
            if (isset($baglanti['relation']) && $baglanti['relation'] === 'canonical') {
                unset($doc->_links[$adres]);
            }
        }

        $doc->addHeadLink(htmlspecialchars($href, ENT_QUOTES, 'UTF-8'), 'canonical');
    }

    /**
     * Canonical adresi: alan adı + yol + (yalnız izinli, anlamlı sayfalama parametreleri).
     *
     * @param   string  $domain  https://alan.adi (sonda / olmadan da olur)
     * @param   string  $path    istek yolu (/tr/…)
     * @param   array   $query   istek sorgusu (ayrıştırılmış)
     * @param   array   $keep    korunacak parametre adları
     *
     * @return  string|null  null → dokunma
     */
    public static function kanonik($domain, $path, array $query, array $keep)
    {
        $domain = rtrim(trim((string) $domain), '/');

        if (!preg_match('~^https://[a-z0-9.-]+$~i', $domain)) {
            return null;
        }

        // SEF'siz adres: yol hep /index.php olur; sorgusuz canonical bütün sayfaları tek adrese bağlardı.
        if (isset($query['option'])) {
            return null;
        }

        $path = '/' . ltrim((string) $path, '/');

        $tut = array();

        foreach ($keep as $ad) {
            if (!isset($query[$ad]) || !is_scalar($query[$ad])) {
                continue;
            }

            $deger = (string) $query[$ad];

            // Sayfalama: yalnız pozitif tam sayı; 0 ilk sayfadır (sorgusuz adresle aynı).
            if (!ctype_digit($deger) || (int) $deger === 0) {
                continue;
            }

            $tut[$ad] = (string) (int) $deger;
        }

        ksort($tut);

        return $domain . $path . ($tut ? '?' . http_build_query($tut) : '');
    }
}
