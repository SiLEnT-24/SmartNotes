<?php
require_once __DIR__ . '/../../config/ai.php';
ai_run('summary', function (array $in) {
    $s = ai_source($in); if (isset($s["error"])) return $s;
    $p = "Using ONLY the document below, write: 1) SHORT SUMMARY (3-4 sentences), 2) DETAILED SUMMARY (bulleted, grouped by topic), 3) KEY CONCEPTS (term - one-line meaning).\n\n<<<DOC\n{$s["text"]}\nDOC>>>";
    return ["messages" => [["role" => "user", "text" => $p]], "prompt" => "Summarize note text (" . mb_strlen($s["text"]) . " chars)"];
});
