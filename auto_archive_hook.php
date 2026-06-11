<?php
/**
 * auto_archive_hook.php  — Pure PHP, saves HTML archive files
 * Place at: inven/auto_archive_hook.php
 */

if (!defined('ARC_HOOK_LOADED')) {
    define('ARC_HOOK_LOADED', true);

    function autoArchive(mysqli $conn, int $requestId, string $trigger = 'manual'): void {
        if ($requestId <= 0) return;

        // Fetch request
        $stmt = $conn->prepare("SELECT sr.*, u.position AS requester_position FROM section_requests sr LEFT JOIN users u ON u.fullname=sr.requested_by AND u.role='section_user' WHERE sr.id=?");
        if (!$stmt) return;
        $stmt->bind_param("i", $requestId);
        $stmt->execute();
        $req = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$req) return;

        // Enrich items with live balance
        $items = json_decode($req['items_json'] ?? '[]', true) ?: [];
        foreach ($items as &$it) {
            $itemName = $it['item_name'] ?? '';
            $bs = $conn->prepare("SELECT quantity FROM inventory WHERE item_name=? LIMIT 1");
            if ($bs) {
                $bs->bind_param("s", $itemName);
                $bs->execute();
                $bs->bind_result($q);
                $it['balance'] = $bs->fetch() ? (int)$q : 0;
                $bs->close();
            }
        }
        unset($it);

        // Approver info
        $req['approver_name'] = '';
        $req['approver_desig'] = '';
        if (!empty($req['approved_by'])) {
            $approvedBy = (int)$req['approved_by'];
            $ap = $conn->prepare("SELECT fullname, position FROM users WHERE id=? LIMIT 1");
            if ($ap) {
                $ap->bind_param("i", $approvedBy);
                $ap->execute();
                $ap->bind_result($an, $ap2);
                if ($ap->fetch()) {
                    $req['approver_name']  = $an;
                    $req['approver_desig'] = $ap2;
                }
                $ap->close();
            }
        }
        // Always prefer live position from users table over stored designation
        // (stored designation often contains section name, not actual job title)
        if (!empty($req['requester_position'])) {
            $req['designation'] = $req['requester_position'];
        } elseif (empty($req['designation'])) {
            $req['designation'] = $req['section'] ?? '';
        }

        // Folder setup
        $root = realpath(__DIR__) . DIRECTORY_SEPARATOR . 'Request_Archives';
        foreach ([$root, "$root/Section", "$root/Office", "$root/Unit", "$root/Users"] as $d) {
            if (!is_dir($d)) @mkdir($d, 0755, true);
        }

        $section  = $req['section']      ?? 'General';
        $username = $req['requested_by'] ?? 'Unknown';
        $reqDate  = $req['req_date']     ?? date('Y-m-d');

        $safeSec  = trim(str_replace(' ', '_', preg_replace('/[^a-zA-Z0-9_\-\. ]/', '', $section)));
        $safeUser = trim(str_replace(' ', '_', preg_replace('/[^a-zA-Z0-9_\-\. ]/', '', $username)));

        $secDir  = "$root/Section/$safeSec";
        $userDir = "$root/Users/$safeUser";
        @mkdir($secDir,  0755, true);
        @mkdir($userDir, 0755, true);

        $reqNo    = preg_replace('/[^a-zA-Z0-9\-]/', '', $req['req_number'] ?? 'REQ');
        $monthDay = date('MdY', strtotime($reqDate));

        // Unique filename
        // Overwrite existing archive for same request (e.g. on re-backfill)
        $secPath  = "$secDir/$reqNo-$safeSec-$monthDay.html";
        $userPath = "$userDir/$reqNo-$safeUser-$monthDay.html";

        // Build & save HTML
        $assetsPath = realpath(__DIR__ . '/assets') ?: '';
        $html = arcBuildHtmlContent($req, $items, $assetsPath);

        file_put_contents($secPath,  $html);
        file_put_contents($userPath, $html);

        // DB record
        $relPath  = 'Request_Archives/Section/' . $safeSec . '/' . basename($secPath);
        $reqNum   = $req['req_number'];
        $ins = $conn->prepare("INSERT INTO request_archives (request_id, req_number, section, requested_by, file_path, trigger_event, generated_at) VALUES (?, ?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE file_path=VALUES(file_path), generated_at=NOW()");
        if ($ins) {
            $ins->bind_param("isssss", $requestId, $reqNum, $section, $username, $relPath, $trigger);
            $ins->execute();
            $ins->close();
        }
    }

    function arcBuildHtmlContent($req, $items, $assetsPath) {
        $no    = htmlspecialchars($req['req_number']   ?? '');
        $date  = htmlspecialchars($req['req_date']     ?? date('Y-m-d'));
        $sec   = htmlspecialchars($req['section']      ?? '');
        $by    = htmlspecialchars($req['requested_by'] ?? '');
        $desig = htmlspecialchars($req['designation']  ?? $req['requester_position'] ?? '');
        $purp  = htmlspecialchars($req['purpose']      ?? '');
        $stat  = htmlspecialchars($req['status']       ?? '');
        $appN  = htmlspecialchars($req['approver_name']  ?? '');
        $appP  = htmlspecialchars($req['approver_desig'] ?? '');

        try { $dateFmt = (new DateTime($date))->format('F d, Y'); }
        catch (Exception $e) { $dateFmt = $date; }

        // Inline logos as base64
        $dpwh = $bagong = '';
        foreach (['DPWH' => 'dpwh', 'BAGONGPILIPINAS' => 'bagong'] as $nm => $var) {
            foreach (['png', 'PNG', 'jpg', 'JPG'] as $ext) {
                $f = $assetsPath . DIRECTORY_SEPARATOR . $nm . '.' . $ext;
                if (file_exists($f)) {
                    $d = base64_encode(file_get_contents($f));
                    $m = (strtolower($ext) === 'jpg') ? 'image/jpeg' : 'image/png';
                    $$var = "<img src='data:$m;base64,$d' style='height:60px;width:auto'>";
                    break;
                }
            }
        }

        // Item rows
        $rows  = '';
        $total = max(10, count($items));
        for ($i = 0; $i < $total; $i++) {
            $it = $items[$i] ?? null;
            if ($it) {
                $desc  = htmlspecialchars(($it['item_name'] ?? '') . (!empty($it['description']) ? ', ' . $it['description'] : ''));
                $unit  = htmlspecialchars($it['unit'] ?? '');
                $qty   = intval($it['quantity'] ?? 0);
                $bal   = isset($it['balance']) ? intval($it['balance']) : '';
                $avail = ($bal !== '') ? ($bal > 0 ? 'Yes' : 'No') : '';
                $as    = $avail === 'No' ? 'color:#c00;font-weight:bold' : ($avail === 'Yes' ? 'color:#006400;font-weight:bold' : '');
                $rem   = htmlspecialchars($it['remarks'] ?? '');
                $rows .= "<tr><td class='c'>" . ($i + 1) . "</td><td class='c'>N/A</td><td>$desc</td><td class='c'>$unit</td><td class='c'>" . ($bal !== '' ? $bal : '') . "</td><td class='c'>$qty</td><td class='c' style='$as'>$avail</td><td>$rem</td></tr>";
            } else {
                $rows .= "<tr><td class='c'>&nbsp;</td><td class='c'>&nbsp;</td><td>&nbsp;</td><td class='c'>&nbsp;</td><td class='c'>&nbsp;</td><td class='c'>&nbsp;</td><td class='c'>&nbsp;</td><td>&nbsp;</td></tr>";
            }
        }

        $gen = date('F d, Y h:i A');

        return "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>$no</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Times New Roman',serif;font-size:10.5pt;color:#000;background:#fff;padding:14mm}
.logos{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
.hdr{text-align:center;flex:1;padding:0 8px}
.hdr .r{font-size:8.5pt}.hdr .d{font-size:9.5pt;font-weight:bold}
.hdr .o{font-size:10pt;font-weight:bold}.hdr .a{font-size:8pt}
hr.t{border:none;border-top:2.5px solid #000;margin:5px 0 2px}
hr.b{border:none;border-top:1px solid #000;margin:2px 0 7px}
.title{text-align:center;font-size:13pt;font-weight:bold;text-decoration:underline;margin:8px 0 12px;text-transform:uppercase;letter-spacing:1px}
.meta{display:flex;justify-content:space-between;margin-bottom:5px;font-size:9.5pt}
table{width:100%;border-collapse:collapse;font-size:9pt;margin-bottom:8px}
th{border:1px solid #000;padding:4px 5px;text-align:center;font-weight:bold;background:#f0f0f0;font-size:8.5pt}
td{border:1px solid #000;padding:3px 5px;vertical-align:middle;height:20px}
td.c{text-align:center}
.pbox{border:1px solid #000;padding:6px 8px;min-height:36px;font-size:9.5pt;margin-top:4px}
.sigs{margin-top:18px;display:grid;grid-template-columns:1fr 1fr;gap:30px}
.sc{font-size:9.5pt}.sl{font-weight:bold;margin-bottom:32px}
.sln{border-top:1px solid #000;margin-bottom:3px}
.sn{text-align:center;font-weight:bold;font-size:10pt}
.sp{text-align:center;font-size:9pt}
.foot{margin-top:12px;font-size:7.5pt;color:#888;text-align:center;border-top:1px solid #ddd;padding-top:4px}
@media print{body{padding:0}@page{size:A4 portrait;margin:14mm}}
</style></head><body>
<div class='logos'>$dpwh<div class='hdr'><div class='r'>Republic of the Philippines</div><div class='d'>DEPARTMENT OF PUBLIC WORKS AND HIGHWAYS</div><div class='o'>NUEVA VIZCAYA 2ND DISTRICT ENGINEERING OFFICE</div><div class='a'>Sitio Model, Dupax del Norte, Nueva Vizcaya</div></div>$bagong</div>
<hr class='t'><hr class='b'>
<div class='title'>Requested Items</div>
<div class='meta'><span><b>Request No.:</b> $no</span><span><b>Date:</b> $dateFmt</span><span><b>Section:</b> $sec</span></div>
<div class='meta' style='margin-bottom:10px'><span><b>Requested By:</b> $by</span><span><b>Designation:</b> $desig</span><span><b>Status:</b> $stat</span></div>
<table><thead><tr>
<th style='width:4%'>No.</th><th style='width:8%'>Stock No.</th>
<th style='width:32%'>Item Description</th><th style='width:9%'>Unit</th>
<th style='width:9%'>Balance</th><th style='width:9%'>Qty</th>
<th style='width:9%'>Available</th><th style='width:20%'>Remarks</th>
</tr></thead><tbody>$rows</tbody></table>
<div><b>Purpose:</b></div><div class='pbox'>$purp</div>
<div class='sigs'>
<div class='sc'><div class='sl'>Requested by:</div><div class='sln'></div><div class='sn'>$by</div><div class='sp'>$desig</div></div>
<div class='sc'><div class='sl'>Approved by:</div><div class='sln'></div><div class='sn'>$appN</div><div class='sp'>$appP</div></div>
</div>
<div class='foot'>Generated: $gen &nbsp;|&nbsp; DPWH NV 2nd DEO — Inventory Management System</div>
</body></html>";
    }
}