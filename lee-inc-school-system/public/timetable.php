<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/Timetable/Generator.php';

$schoolId = (int)($_SESSION['school_id'] ?? (defined('LEE_SCHOOL_ID') ? LEE_SCHOOL_ID : 0));
if ($schoolId < 1) { http_response_code(401); exit('Please sign in through the school account. Configure a school session before using this page.'); }
$notice=''; $error=''; $generated=null;
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='generate') {
    if (!hash_equals($_SESSION['csrf']??'', $_POST['csrf']??'')) { http_response_code(403); exit('Invalid request token.'); }
    try {
        $year=(int)($_POST['academic_year_id']??0);
        if($year<1) throw new RuntimeException('Choose an academic year first.');
        $generated=(new TimetableGenerator($pdo,$schoolId))->generate($year, trim($_POST['name']??'Generated timetable'));
        $notice='Draft timetable generated successfully. Review it before publishing.';
    } catch(Throwable $e) { $error=$e->getMessage(); }
}
$years=$pdo->prepare('SELECT id,name FROM academic_years WHERE school_id=? ORDER BY name DESC'); $years->execute([$schoolId]); $years=$years->fetchAll(PDO::FETCH_ASSOC);
$versions=$pdo->prepare("SELECT id,name,status,created_at FROM timetable_versions WHERE school_id=? ORDER BY id DESC LIMIT 10"); $versions->execute([$schoolId]); $versions=$versions->fetchAll(PDO::FETCH_ASSOC);
if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Timetable Generator | Lee Inc.</title><link rel="stylesheet" href="assets/style.css"><style>
.page{max-width:1100px;margin:30px auto;padding:0 18px}.panel{background:#fff;border:1px solid #e3e8ef;border-radius:16px;padding:22px;margin:18px 0}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px}.field label{display:block;font-weight:600;margin-bottom:6px}.field input,.field select{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:9px}.btn{background:#174ea6;color:#fff;padding:12px 18px;border:0;border-radius:9px;font-weight:700;cursor:pointer}.muted{color:#64748b}.alert{padding:13px;border-radius:10px;margin:12px 0}.ok{background:#ecfdf5;color:#065f46}.bad{background:#fef2f2;color:#991b1b}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:10px;border-bottom:1px solid #e2e8f0}
</style></head><body><main class="page"><p class="muted">LEE INC. SCHOOL SYSTEM / TIMETABLES</p><h1>Smart Timetable Generator</h1><p class="muted">Pilot settings: Monday–Friday · 8 teaching periods per day · variable period durations · double lessons enabled · single or multiple streams.</p>
<?php if($notice): ?><div class="alert ok"><?=htmlspecialchars($notice)?></div><?php endif ?><?php if($error): ?><div class="alert bad"><?=htmlspecialchars($error)?></div><?php endif ?>
<section class="panel"><h2>Generate a draft timetable</h2><p class="muted">The generator checks class, teacher and room clashes, teacher availability, daily/weekly limits, blocked slots and consecutive double lessons.</p><form method="post"><input type="hidden" name="action" value="generate"><input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['csrf'])?>"><div class="grid"><div class="field"><label>Academic year</label><select name="academic_year_id" required><option value="">Choose academic year</option><?php foreach($years as $y): ?><option value="<?=$y['id']?>"><?=htmlspecialchars($y['name'])?></option><?php endforeach ?></select></div><div class="field"><label>Timetable name</label><input name="name" value="Term timetable – Draft" required maxlength="100"></div></div><p><button class="btn" type="submit">Generate timetable</button></p></form></section>
<section class="panel"><h2>Recent timetable drafts</h2><?php if(!$versions): ?><p class="muted">No timetables generated yet.</p><?php else: ?><table><thead><tr><th>Name</th><th>Status</th><th>Created</th><th></th></tr></thead><tbody><?php foreach($versions as $v): ?><tr><td><?=htmlspecialchars($v['name'])?></td><td><?=htmlspecialchars($v['status'])?></td><td><?=htmlspecialchars($v['created_at'])?></td><td><a href="timetable-view.php?id=<?=$v['id']?>">View</a></td></tr><?php endforeach ?></tbody></table><?php endif ?></section>
<?php if($generated): ?><section class="panel"><h2>Generation result</h2><p><strong><?=$generated['entries']?></strong> lesson slots placed out of <strong><?=$generated['expected_entries']?></strong> required.</p><a class="btn" href="timetable-view.php?id=<?=$generated['version_id']?>">Review generated timetable</a></section><?php endif ?>
<p class="muted">Generated timetables are saved as drafts. A school administrator must review and publish them.</p></main></body></html>
