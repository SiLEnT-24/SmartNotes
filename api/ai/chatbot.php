<?php
require_once __DIR__ . '/../../config/ai.php';
if (($_POST['action'] ?? '') === 'clear') {
    header('Content-Type: application/json');
    $u = current_user();
    if ($u && verify_csrf()) { db()->prepare("DELETE FROM ai_history WHERE user_id=? AND feature='chat'")->execute([$u['id']]); exit(json_encode(['ok' => true])); }
    exit(json_encode(['ok' => false, 'error' => 'Session expired.']));
}
ai_run('chat', function (array $in) {
    $msg = ai_clean_text($in['message'] ?? '', 1000);
    if (mb_strlen($msg) < 2) return ['error' => 'Type a question first.'];
    $u = current_user();
    $h = db()->prepare("SELECT prompt_text, response_text FROM ai_history WHERE user_id=? AND feature='chat' ORDER BY id DESC LIMIT 4"); $h->execute([$u['id']]);
    $messages = [];
    foreach (array_reverse($h->fetchAll()) as $r) { $messages[] = ['role' => 'user', 'text' => $r['prompt_text']]; $messages[] = ['role' => 'model', 'text' => mb_substr($r['response_text'], 0, 1500)]; }
    $messages[] = ['role' => 'user', 'text' => $msg];
    return ['messages' => $messages, 'prompt' => $msg];
});
