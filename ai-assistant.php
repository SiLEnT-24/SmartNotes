<?php
require_once __DIR__ . '/config/ai.php';
$user = require_login();
$notes = db()->query("SELECT id,title FROM notes WHERE status='approved' ORDER BY id DESC LIMIT 100")->fetchAll();
$h = db()->prepare("SELECT prompt_text,response_text FROM ai_history WHERE user_id=? AND feature='chat' ORDER BY id DESC LIMIT 10"); $h->execute([$user['id']]); $chat = array_reverse($h->fetchAll());
$avail = ai_available();
$extraScripts = ['https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js', url('assets/js/ai-assistant.js')];
$pageTitle = 'AI Study Assistant'; require 'includes/dash_header.php';
?>
<h3 class="brand-grad mb-3">AI Study Assistant</h3>
<?php if (!$avail): ?><div class="alert alert-warning">AI features are not available right now (<?= ai_configured() ? 'turned off by the admin' : 'no API key configured in .env' ?>). The rest of SmartNotes works normally.</div><?php endif; ?>
<div id="aiApp" data-csrf="<?= e(csrf_token()) ?>" data-base="<?= e(url('')) ?>" data-worker="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js" data-enabled="<?= $avail ? '1' : '0' ?>">
<div class="glass p-3 mb-3"><h6>Source text <small class="text-muted-sn">(used by Summarizer, MCQs and Important Questions)</small></h6>
 <div class="d-flex gap-2 mb-2"><select id="noteSel" class="form-select"><option value="">Load text from an approved note...</option><?php foreach ($notes as $n) echo '<option value="'.$n['id'].'">'.e($n['title']).'</option>'; ?></select><button id="loadNote" class="btn btn-outline-light text-nowrap">Load text</button></div>
 <textarea id="src" class="form-control" rows="5" maxlength="12000" placeholder="Paste note text here (max 12,000 characters)..."></textarea>
 <div class="small text-muted-sn mt-1"><span id="cnt">0</span>/12000 · Only this text is sent to the AI provider – never your name or email. Scanned PDFs without selectable text cannot be read.</div></div>
<ul class="nav nav-pills mb-3 gap-1" id="tabs">
 <?php foreach (['summary'=>'Summarizer','mcq'=>'MCQ Generator','questions'=>'Important Questions','explain'=>'Topic Explainer','chat'=>'Chatbot'] as $k=>$l) echo '<li class="nav-item"><button class="nav-link'.($k==='summary'?' active':'').'" data-bs-toggle="pill" data-bs-target="#t-'.$k.'">'.$l.'</button></li>'; ?></ul>
<div class="tab-content glass p-3">
 <div class="tab-pane fade show active" id="t-summary"><button class="btn btn-grad" data-run="summary">Summarize</button><div class="out mt-3" id="o-summary"></div></div>
 <div class="tab-pane fade" id="t-mcq"><div class="d-flex gap-2 align-items-center"><select id="mcqN" class="form-select w-auto"><option>5</option><option>8</option><option>10</option></select><button class="btn btn-grad" data-run="mcq">Generate MCQs</button></div><div class="out mt-3" id="o-mcq"></div></div>
 <div class="tab-pane fade" id="t-questions"><button class="btn btn-grad" data-run="questions">Generate revision questions</button><div class="small text-muted-sn mt-1">Practice questions only – not predictions of real exam papers.</div><div class="out mt-3" id="o-questions"></div></div>
 <div class="tab-pane fade" id="t-explain"><div class="row g-2"><div class="col-md-7"><input id="topic" class="form-control" maxlength="300" placeholder="e.g. Normalization in DBMS"></div>
  <div class="col-md-3"><select id="level" class="form-select"><option>beginner</option><option>intermediate</option><option>advanced</option></select></div><div class="col-md-2"><button class="btn btn-grad w-100" data-run="explain">Explain</button></div></div><div class="out mt-3" id="o-explain"></div></div>
 <div class="tab-pane fade" id="t-chat"><div id="chatBox" class="mb-3" style="max-height:340px;overflow:auto">
  <?php foreach ($chat as $c) echo '<div class="text-end mb-1"><span class="badge bg-primary text-wrap text-start">'.e($c['prompt_text']).'</span></div><div class="mb-2 small" style="white-space:pre-wrap">'.e($c['response_text']).'</div>'; ?></div>
  <div class="d-flex gap-2"><input id="chatIn" class="form-control" maxlength="1000" placeholder="Ask a study question..."><button class="btn btn-grad" id="chatSend">Send</button><button class="btn btn-outline-danger" id="chatClear" title="Clear chat"><i class="bi bi-trash"></i></button></div></div>
</div></div>
<?php require 'includes/dash_footer.php'; ?>
