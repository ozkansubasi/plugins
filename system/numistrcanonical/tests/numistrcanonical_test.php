<?php
/**
 * plg_system_numistrcanonical — Joomla'sız sınama: php plugins/system/numistrcanonical/tests/numistrcanonical_test.php
 */
namespace Joomla\CMS\Plugin {
    class CMSPlugin
    {
        public $params;
        protected $app;

        public function __construct($app, $params)
        {
            $this->app = $app;
            $this->params = $params;
        }
    }
}

namespace Joomla\CMS\Uri {
    class Uri
    {
        public static $path = '/';
        public static $query = array();

        public static function getInstance()
        {
            return new self();
        }

        public function getPath()
        {
            return self::$path;
        }

        public function getQuery($asArray = false)
        {
            return self::$query;
        }
    }
}

namespace {
    define('_JEXEC', 1);
    require __DIR__ . '/../numistrcanonical.php';

    use Joomla\CMS\Uri\Uri;

    class Ayar
    {
        public $a;
        public function __construct(array $a) { $this->a = $a; }
        public function get($k, $d = null) { return $this->a[$k] ?? $d; }
    }

    class Belge
    {
        public $_links = array();
        public $tur;
        public function __construct($tur) { $this->tur = $tur; }
        public function getType() { return $this->tur; }
        public function addHeadLink($href, $rel) { $this->_links[$href] = array('relation' => $rel, 'relType' => 'rel', 'attribs' => array()); }
    }

    class Uyg
    {
        public $belge;
        public $istemci;
        public function __construct($belge, $istemci = 'site') { $this->belge = $belge; $this->istemci = $istemci; }
        public function isClient($c) { return $c === $this->istemci; }
        public function getDocument() { return $this->belge; }
    }

    $ok = 0; $fail = 0;
    function check($ad, $kosul) { global $ok, $fail; if ($kosul) { $ok++; echo "  ok   $ad\n"; } else { $fail++; echo "  FAIL $ad\n"; } }

    $K = 'PlgSystemNumistrcanonical';
    $D = 'https://www.numistr.org';
    $keep = array('start', 'limitstart');

    // ------------------------------------------------------------ kanonik() ---
    check('ana sayfa', $K::kanonik($D, '/tr/', array(), $keep) === 'https://www.numistr.org/tr/');
    check('utm + gclid atılır', $K::kanonik($D, '/tr/', array('utm_source' => 'x', 'gclid' => 'abc', 'nc' => '5'), $keep) === 'https://www.numistr.org/tr/');
    check('sayfalama kalır', $K::kanonik($D, '/tr/sikke-hikayeleri', array('start' => '20', 'utm_medium' => 'e'), $keep) === 'https://www.numistr.org/tr/sikke-hikayeleri?start=20');
    check('start=0 atılır', $K::kanonik($D, '/tr/blog', array('start' => '0'), $keep) === 'https://www.numistr.org/tr/blog');
    check('sayısal olmayan start atılır', $K::kanonik($D, '/tr/blog', array('start' => '1 OR 1'), $keep) === 'https://www.numistr.org/tr/blog');
    check('dizi parametre atılır', $K::kanonik($D, '/tr/blog', array('start' => array('1')), $keep) === 'https://www.numistr.org/tr/blog');
    check('önde sıfır temizlenir', $K::kanonik($D, '/tr/blog', array('start' => '020'), $keep) === 'https://www.numistr.org/tr/blog?start=20');
    check('parametre sırası sabit', $K::kanonik($D, '/x', array('start' => '2', 'limitstart' => '4'), $keep) === 'https://www.numistr.org/x?limitstart=4&start=2');
    check('alan adı sonunda / olabilir', $K::kanonik($D . '/', '/en/', array(), $keep) === 'https://www.numistr.org/en/');
    check('yol başında / yoksa eklenir', $K::kanonik($D, 'en/coin-stories', array(), $keep) === 'https://www.numistr.org/en/coin-stories');
    check('SEF\'siz adres → dokunma', $K::kanonik($D, '/index.php', array('option' => 'com_content', 'id' => '5'), $keep) === null);
    check('http alan adı → dokunma', $K::kanonik('http://www.numistr.org', '/tr/', array(), $keep) === null);
    check('boş alan adı → dokunma', $K::kanonik('', '/tr/', array(), $keep) === null);

    // ------------------------------------------------- onBeforeCompileHead() ---
    $belge = new Belge('html');
    $belge->_links['https://www.numistr.org/tr/?utm_source=x'] = array('relation' => 'canonical', 'relType' => 'rel', 'attribs' => array());
    $belge->_links['https://www.numistr.org/en/'] = array('relation' => 'alternate', 'relType' => 'rel', 'attribs' => array('hreflang' => 'en-GB'));
    Uri::$path = '/tr/';
    Uri::$query = array('utm_source' => 'x');
    (new PlgSystemNumistrcanonical(new Uyg($belge), new Ayar(array())))->onBeforeCompileHead();
    $can = array_keys(array_filter($belge->_links, function ($l) { return $l['relation'] === 'canonical'; }));
    check('eski canonical silindi, tek yeni canonical', $can === array('https://www.numistr.org/tr/'));
    check('hreflang alternatif korunur', isset($belge->_links['https://www.numistr.org/en/']));

    $hata = new Belge('error');
    (new PlgSystemNumistrcanonical(new Uyg($hata), new Ayar(array())))->onBeforeCompileHead();
    check('hata belgesine dokunmaz', $hata->_links === array());

    $yonetim = new Belge('html');
    (new PlgSystemNumistrcanonical(new Uyg($yonetim, 'administrator'), new Ayar(array())))->onBeforeCompileHead();
    check('yönetimde çalışmaz', $yonetim->_links === array());

    $sefsiz = new Belge('html');
    $sefsiz->_links['https://www.numistr.org/index.php?option=com_content&amp;id=5'] = array('relation' => 'canonical', 'relType' => 'rel', 'attribs' => array());
    Uri::$path = '/index.php';
    Uri::$query = array('option' => 'com_content', 'id' => '5');
    (new PlgSystemNumistrcanonical(new Uyg($sefsiz), new Ayar(array())))->onBeforeCompileHead();
    check('SEF\'siz adreste SEF eklentisinin canonical\'ı kalır', count($sefsiz->_links) === 1);

    $ayarli = new Belge('html');
    Uri::$path = '/tr/liste';
    Uri::$query = array('page' => '3', 'start' => '10');
    (new PlgSystemNumistrcanonical(new Uyg($ayarli), new Ayar(array('keep_params' => 'page'))))->onBeforeCompileHead();
    check('keep_params ayarı uygulanır', isset($ayarli->_links['https://www.numistr.org/tr/liste?page=3']));

    // ------------------------------------------------- 1.1.0 yönlendirme yardımcıları ---
    check('sondaki / atılır', $K::sondakiEgik('/tr/anatolian-coins/caria-coins/') === '/tr/anatolian-coins/caria-coins');
    check('birden çok / atılır', $K::sondakiEgik('/en/coin-stories//') === '/en/coin-stories');
    check('/ yoksa dokunma', $K::sondakiEgik('/tr/anatolian-coins/caria-coins') === null);
    check('dil ana sayfası /tr/ kalır', $K::sondakiEgik('/tr/') === null && $K::sondakiEgik('/en/') === null);
    check('/tr → /tr/', $K::sondakiEgik('/tr') === '/tr/' && $K::sondakiEgik('/en') === '/en/');
    check('kök / dokunma', $K::sondakiEgik('/') === null && $K::sondakiEgik('') === null);
    check('component/ yolu dokunma', $K::sondakiEgik('/tr/component/numistr/') === null);
    check('/index.php… dokunma', $K::sondakiEgik('/index.php/') === null);
    check('/trx gibi yol dil sayılmaz', $K::sondakiEgik('/trx') === null);

    check('component/content makale adresi', $K::bilesenAdresi('/tr/component/content/article/31266-usi', array()) === true);
    check('component/content kategori adresi', $K::bilesenAdresi('/en/component/content/category/106-blog-en/111-blog-coins', array('Itemid' => '5')) === true);
    check('option=com_content sorgusu', $K::bilesenAdresi('/index.php', array('option' => 'com_content', 'view' => 'article', 'id' => '5')) === true);
    check('görsel ucu değil', $K::bilesenAdresi('/index.php', array('option' => 'com_numistr', 'view' => 'gorsel')) === false);
    check('component/numistr değil', $K::bilesenAdresi('/tr/component/numistr/', array('view' => 'gorsel')) === false);
    check('SEF makale adresi değil', $K::bilesenAdresi('/tr/diger-antik-bolgeler-yerlesimleri/31266-usi', array()) === false);
    check('tmpl varsa dokunma', $K::bilesenAdresi('/tr/component/content/article/5-x', array('tmpl' => 'component')) === false);

    check('yönlendirme parametreleri atılır, utm kalır', $K::kalanSorgu(array('option' => 'com_content', 'view' => 'article', 'id' => '5', 'catid' => '2', 'Itemid' => '9', 'layout' => 'blog', 'lang' => 'tr', 'utm_source' => 'x', 'start' => '18')) === array('utm_source' => 'x', 'start' => '18'));
    check('hedef: SEF yol', $K::hedef('/tr/diger-antik-bolgeler-yerlesimleri/31266-usi', array()) === '/tr/diger-antik-bolgeler-yerlesimleri/31266-usi');
    check('hedef: sorgu taşınır', $K::hedef('/en/coin-stories', array('start' => '18')) === '/en/coin-stories?start=18');
    check('hedef: menü yolu yok (sorgulu) → null', $K::hedef('/tr/?view=article&id=12924:x&catid=30', array()) === null);
    check('hedef: yine component/ → null', $K::hedef('/tr/component/content/article/5-x', array()) === null);
    check('hedef: boş / göreli → null', $K::hedef('', array()) === null && $K::hedef('tr/x', array()) === null);
    check('dil: * → tr-TR', $K::dil('*') === 'tr-TR' && $K::dil('en-GB') === 'en-GB' && $K::dil('tr-TR') === 'tr-TR');

    // ------------------------------------------------- 1.2.0 yanlış bölüm yolu ---
    $dogru = '/en/anatolian-atlas/33991-the-gold-staters-of-lampsacus';
    check('bölüm: SEF makale adresi', $K::bolumAdresi('/en/coin-stories/33991-x', array('utm_source' => 'a')) === true);
    check('bölüm: liste, ana sayfa, tek parçalı yol değil', !$K::bolumAdresi('/en/coin-stories', array()) && !$K::bolumAdresi('/tr/', array()) && !$K::bolumAdresi('/tr/33991-x', array()));
    check('bölüm: component/, tmpl, option hariç', !$K::bolumAdresi('/tr/component/content/article/5-x', array()) && !$K::bolumAdresi('/tr/a/5-x', array('tmpl' => 'component')) && !$K::bolumAdresi('/tr/a/5-x', array('option' => 'com_content')));
    check('bölüm: yanlış yol yönlenir, sorgu karşılaştırmayı bozmaz', $K::bolumFarkli('/en/coin-stories/33991-the-gold-staters-of-lampsacus', $dogru . '?utm_source=a') === true);
    check('bölüm: doğru yol yönlenmez (döngü yok)', $K::bolumFarkli($dogru, $dogru) === false && $K::bolumFarkli($dogru, $dogru . '?utm_source=a') === false);
    check('bölüm: kodlanmış yol aynı sayılır', $K::bolumFarkli('/tr/a/5-%C3%A7', '/tr/a/5-ç') === false);
    check('bölüm: sikke hedefi kapsam dışı', $K::bolumFarkli('/tr/semboller/14527-x', '/tr/anatolian-coins/paphlagonia-coins/14527-x') === false);
    check('bölüm: bölümsüz hedef yönlenmez', $K::bolumFarkli('/tr/a/5-x', '/tr/') === false);

    echo "\n$ok ok, $fail fail\n";
    exit($fail ? 1 : 0);
}
