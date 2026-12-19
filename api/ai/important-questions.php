<?php
require_once __DIR__ . '/../../config/ai.php';
ai_run('questions', function (array $in) {
    $s = ai_source($in); if (isset($s["error"])) return $s;
    $p = "From the document below, write revision questions grouped under topic headings (short-answer and long-answer). These are practice questions for revision only; do NOT claim they will appear in any exam.\n\n<<<DOC\n{$s["text"]}\nDOC>>>";
    return ["messages" => [["role" => "user", "text" => $p]], "prompt" => "Revision questions from note text"];
});
