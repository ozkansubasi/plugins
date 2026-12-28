<?php
/** 1.35.1: site route keeps only site topics; empty Gemini answers are retried once with a reason. */

require_once $root . '/helpers/Assistant/LLMClient.php';
require_once $root . '/controllers/AssistantController.php';

$cfg = include $root . '/config/assistant.php';
$re  = (string) $cfg['site_topic'];

check('site_topic pattern compiles', @preg_match($re, 'x') !== false);

foreach ([
    'Veni vidi vici hangi kentte söylendi?', 'Zela hakkında bilgi ver', 'Zela hakkında bilgi verir misin?',
    'Sezar nasıl kazandı?', 'Bursa\'nın adı nereden geliyor?', 'Karun kimdir?', 'Midas nasıl öldü?',
    'Tell me about Zela', 'Who was Croesus?', 'How did Midas die?', 'Persler Anadolu\'yu nasıl aldı?',
] as $q) {
    check('history question leaves the site route: ' . $q, AssistantController::groundedRoute('site', $q, $re) === 'explain');
}

foreach ([
    'Pro üyelik ne kadar?', 'Uygulamayı nereden indiririm?', 'NumisTR nedir?', 'Aboneliğimi nasıl iptal ederim?',
    'Hesabımı silmek istiyorum', 'Günde kaç tarama yapabilirim?', 'Verilerim nerede saklanıyor?', 'Size nasıl e-posta atarım?',
    'Şifremi unuttum', 'Sen kimsin?', 'Görselleri kullanabilir miyim, telif var mı?', 'How do I cancel my subscription?',
    'Is the app free?', 'Can I log in with Google?', 'Do you store my photo?', 'What is NumisTR?',
] as $q) {
    check('site question stays: ' . $q, AssistantController::groundedRoute('site', $q, $re) === 'site');
}

check('other labels untouched', AssistantController::groundedRoute('settlement', 'Zela', $re) === 'settlement');
check('no pattern -> unchanged', AssistantController::groundedRoute('site', 'Zela', '') === 'site');
check('broken pattern -> unchanged', AssistantController::groundedRoute('site', 'Zela', '/(/') === 'site');

check('emptyReason finish + thoughts', NumisTRLLMClient::emptyReason([
    'candidates' => [['finishReason' => 'MAX_TOKENS']], 'usageMetadata' => ['thoughtsTokenCount' => 396],
]) === 'finish=MAX_TOKENS thoughts=396');
check('emptyReason block', NumisTRLLMClient::emptyReason(['promptFeedback' => ['blockReason' => 'SAFETY']]) === 'block=SAFETY finish=none');

// Scripted transport: no network
if (!class_exists('ScriptedGemini1351')) {
    class ScriptedGemini1351 extends NumisTRLLMClient
    {
        public $queue = [];
        public $calls = 0;

        protected function httpJson(string $url, array $body, array $headers, int $timeout): array
        {
            $this->calls++;

            return array_shift($this->queue);
        }
    }
}

$bos  = ['http' => 200, 'error' => '', 'json' => ['candidates' => [['finishReason' => 'STOP']], 'usageMetadata' => ['promptTokenCount' => 100]]];
$dolu = ['http' => 200, 'error' => '', 'json' => ['candidates' => [['content' => ['parts' => [['text' => 'Zela']]]]], 'usageMetadata' => ['promptTokenCount' => 100, 'candidatesTokenCount' => 5]]];

$run = static function (array $queue) use ($cfg) {
    $c = new ScriptedGemini1351($cfg, ['GEMINI_API_KEY' => 'x']);
    $c->queue = $queue;

    return [$c->geminiGenerate('m', 's', [], 'q'), $c->calls];
};

[$r, $n] = $run([$dolu]);
check('normal answer: one call, no error', $n === 1 && $r['ok'] && $r['error'] === '' && $r['tokens_in'] === 100);
[$r, $n] = $run([$bos, $dolu]);
check('empty then text: retried, tokens summed, reason kept', $n === 2 && $r['ok'] && $r['text'] === 'Zela' && $r['tokens_in'] === 200 && strpos($r['error'], 'finish=STOP') !== false, json_encode($r));
[$r, $n] = $run([$bos, $bos]);
check('empty twice: two calls only, not ok', $n === 2 && !$r['ok'] && $r['error'] !== '');
[$r, $n] = $run([['http' => 500, 'error' => 'boom', 'json' => []]]);
check('http error is not retried here', $n === 1 && !$r['ok']);

// ---- 1.35.2: thinking level + headroom, classifier reason, billed tokens ----
check('thinking tokens are billed output', NumisTRLLMClient::outputTokens(['candidatesTokenCount' => 1, 'thoughtsTokenCount' => 85]) === 86);

if (!class_exists('RecordingGemini1352')) {
    class RecordingGemini1352 extends ScriptedGemini1351
    {
        public $bodies = [];

        protected function httpJson(string $url, array $body, array $headers, int $timeout): array
        {
            $this->bodies[] = $body;

            return parent::httpJson($url, $body, $headers, $timeout);
        }
    }
}

$c = new RecordingGemini1352($cfg, ['GEMINI_API_KEY' => 'x']);
$c->queue = [['http' => 200, 'error' => '', 'json' => ['candidates' => [['finishReason' => 'MAX_TOKENS']], 'usageMetadata' => ['thoughtsTokenCount' => 5]]], $dolu];
$r = $c->classify('m', 's', 'q', ['explain']);
check('classifier says why it has no label', $r['label'] === null && strpos($r['error'], 'finish=MAX_TOKENS') !== false && $r['tokens_out'] === 5);
$c->geminiGenerate('m', 's', [], 'q', ['max_output' => 400]);
foreach ($c->bodies as $i => $b) {
    $g = $b['generationConfig'];
    check('request ' . $i . ' uses thinkingLevel only', $g['thinkingConfig'] === ['thinkingLevel' => 'low']);
    check('request ' . $i . ' leaves room for thinking', $g['maxOutputTokens'] >= 512);
}

foreach (['tr', 'en'] as $l) {
    $kb = file_get_contents($root . '/assistant/core-kb.' . $l . '.md');
    check('core KB ' . $l . ' knows the iOS app', strpos($kb, 'App Store') !== false && !preg_match('/iOS (is planned|planlanmaktad)/u', $kb));
}
check('no FAQ reply says iOS is planned', !preg_match('/planlanmaktad|is planned|100\/day/u', json_encode($cfg['keyword_map'], JSON_UNESCAPED_UNICODE)));
