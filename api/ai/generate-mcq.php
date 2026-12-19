<?php
require_once __DIR__ . '/../../config/ai.php';
ai_run('mcq', function (array $in) {
    $s = ai_source($in); if (isset($s["error"])) return $s;
    $n = max(3, min(10, (int)($in["count"] ?? 5)));
    $p = "Create $n multiple-choice questions from the document below. Respond with ONLY a JSON array, no markdown, in this exact form: [{\"q\":\"question\",\"options\":[\"A\",\"B\",\"C\",\"D\"],\"answer\":0,\"explanation\":\"short reason\"}] where answer is the 0-based index of the correct option and there are exactly four options.\n\n<<<DOC\n{$s["text"]}\nDOC>>>";
    return ["messages" => [["role" => "user", "text" => $p]], "prompt" => "MCQs x$n from note text"];
});
