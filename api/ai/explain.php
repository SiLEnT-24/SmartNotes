<?php
require_once __DIR__ . '/../../config/ai.php';
ai_run('explain', function (array $in) {
    $t = ai_clean_text($in["topic"] ?? "", 300); $lvl = in_array($in["level"] ?? "", ["beginner","intermediate","advanced"], true) ? $in["level"] : "beginner";
    if (mb_strlen($t) < 3) return ["error" => "Enter the topic you want explained."];
    $p = "Explain this academic topic at $lvl level in simple language, with a short real-world analogy and one worked example. Topic: <<<DOC\n$t\nDOC>>>";
    return ["messages" => [["role" => "user", "text" => $p]], "prompt" => "Explain: $t"];
});
