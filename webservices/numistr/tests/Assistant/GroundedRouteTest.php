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
