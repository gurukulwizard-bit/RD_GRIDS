<?php
/**
 * ajax_handlers_v5.php – OFC Fiber Service Management
 * V5 Enhancement: Edit Service with CHECKBOXES, PAIRED service_id logic, and EDITABLE ferules
 */

if (!isset($pdo)) {
    try {
        $host   = defined('DB_HOST') ? DB_HOST : 'localhost';
        $dbname = defined('DB_NAME') ? DB_NAME : 'grids_test';
        $user   = defined('DB_USER') ? DB_USER : 'GisDev';
        $pass   = defined('DB_PASS') ? DB_PASS : 'P@ssw0rd';
        $pdo = new PDO(
            "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
            $user, $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        http_response_code(500);
        echo "<p class='no-data'>DB Connection Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        exit;
    }
}

function esc($v)   { return htmlspecialchars($v ?? '', ENT_QUOTES); }
function badge($t) { return "<span class='colour-badge'>" . esc($t) . "</span>"; }
function opt($v,$l){ return "<option value='" . esc($v) . "'>" . esc($l) . "</option>"; }

$action = trim($_POST['action'] ?? '');

switch ($action) {

/* ═══════════════════════════════════════════════════════════════════════════
   CASCADING DROPDOWNS
   ═══════════════════════════════════════════════════════════════════════════ */

case 'getStations':
    $zone_id = intval($_POST['zone_id'] ?? 0);
    $st = $pdo->prepare(
        "SELECT station_id, station_name FROM ofc_station
          WHERE zone_id=? AND station_status='ACTIVE' ORDER BY station_name"
    );
    $st->execute([$zone_id]);
    echo "<option value=''>-- Select Station --</option>";
    foreach ($st->fetchAll() as $r) echo opt($r['station_id'], $r['station_name']);
    break;

case 'getFMS':
    $station_id = intval($_POST['station_id'] ?? 0);
    $st = $pdo->prepare(
        "SELECT fms_id, fms_code FROM ofc_fms
          WHERE station_id=? ORDER BY fms_code"
    );
    $st->execute([$station_id]);
    echo "<option value=''>-- Select FMS --</option>";
    foreach ($st->fetchAll() as $r) echo opt($r['fms_id'], $r['fms_code']);
    break;

case 'getCables':
    $fms_id = trim($_POST['fms_id'] ?? '');
    $st = $pdo->prepare(
        "SELECT cable_detail_id, cable_short_code FROM ofc_cable
          WHERE source_fms=? ORDER BY cable_short_code"
    );
    $st->execute([$fms_id]);
    echo "<option value=''>-- Select Cable --</option>";
    foreach ($st->fetchAll() as $r) echo opt($r['cable_detail_id'], $r['cable_short_code']);
    break;

case 'getCablesByStation':
    $station_id = intval($_POST['station_id'] ?? 0);
    $st = $pdo->prepare(
        "SELECT DISTINCT c.cable_detail_id, c.cable_short_code 
           FROM ofc_cable c
           INNER JOIN ofc_fms f ON c.source_fms = f.fms_id
          WHERE f.station_id = ?
          ORDER BY c.cable_short_code"
    );
    $st->execute([$station_id]);
    echo "<option value=''>-- Select Cable --</option>";
    foreach ($st->fetchAll() as $r) echo opt($r['cable_detail_id'], $r['cable_short_code']);
    break;

/* ═══════════════════════════════════════════════════════════════════════════
   ADD SERVICE - DUAL FIBER (RX/TX)
   ═══════════════════════════════════════════════════════════════════════════ */

case 'getSpareFibers':
    $fms_id = trim($_POST['fms_id'] ?? '');
    $cable  = trim($_POST['cable_detail_id'] ?? '');
    $st = $pdo->prepare(
        "SELECT fibre_impl_id, tube_colour, fibre_colour, fibre_status,
                ferule_name1, ferule_name2
           FROM ofc_fiber
          WHERE service_type='SPARE'  
            AND fms_id=? AND cable_detail_id=?
          ORDER BY tube_colour, fibre_colour"
    );
    $st->execute([$fms_id, $cable]);
    $rows = $st->fetchAll();
    if (!$rows) {
        echo "<p class='no-data'>⚠️ No SPARE fibres found for this cable.</p>";
    } else {
        echo "<table class='fiber-table' id='spare-fibers-table'>
                <thead>
                  <tr>
                    <th style='width:60px'>Select<br><small style='font-weight:400'>(Max 2)</small></th>
                    <th>Tube Colour</th>
                    <th>Fibre Colour</th>
                    <th>Status</th>
                    <th style='min-width:140px'>Ferule-1 <span class='req-star'>*</span></th>
                    <th style='min-width:140px'>Ferule-2 <span class='req-star'>*</span></th>
                  </tr>
                </thead>
                <tbody>";
        foreach ($rows as $r) {
            $id  = esc($r['fibre_impl_id']);
            $f1  = esc($r['ferule_name1'] ?? '');
            $f2  = esc($r['ferule_name2'] ?? '');
            echo "<tr data-fiber-id='{$id}'>
                    <td class='chk-cell'>
                      <input type='checkbox' class='fiber-checkbox' 
                             name='fibre_impl_ids[]' value='{$id}'>
                    </td>
                    <td>" . badge($r['tube_colour'])  . "</td>
                    <td>" . badge($r['fibre_colour']) . "</td>
                    <td>" . esc($r['fibre_status'])   . "</td>
                    <td class='ferule-cell'>
                      <input type='text' class='ferule-input' 
                             name='ferule1_{$id}' 
                             value='{$f1}' 
                             placeholder='Enter Ferule-1'
                             data-fiber-id='{$id}'
                             data-ferule='1'
                             disabled>
                    </td>
                    <td class='ferule-cell'>
                      <input type='text' class='ferule-input' 
                             name='ferule2_{$id}' 
                             value='{$f2}' 
                             placeholder='Enter Ferule-2'
                             data-fiber-id='{$id}'
                             data-ferule='2'
                             disabled>
                    </td>
                  </tr>";
        }
        echo "</tbody></table>
              <p class='fiber-hint'>
                <span class='hint-icon'>💡</span> 
                <strong>Select exactly 2 fibres</strong> (one for RX, one for TX). 
                Ferule fields will be enabled after selection.
              </p>";
    }
    break;

case 'saveService':
    try {
        $fiber_ids = $_POST['fibre_impl_ids'] ?? [];
        $desc      = trim($_POST['service_desc'] ?? '');
        $impl_type = trim($_POST['service_impl_type'] ?? '');

        if (count($fiber_ids) !== 2) {
            echo json_encode(['status'=>'error','msg'=>'Please select exactly 2 fibres (RX and TX).']);
            break;
        }
        if (!$desc) {
            echo json_encode(['status'=>'error','msg'=>'Service description is required.']);
            break;
        }

        $ferules = [];
        foreach ($fiber_ids as $fid) {
            $f1 = trim($_POST["ferule1_{$fid}"] ?? '');
            $f2 = trim($_POST["ferule2_{$fid}"] ?? '');
            if (!$f1 || !$f2) {
                echo json_encode(['status'=>'error',
                    'msg'=>'Both Ferule-1 and Ferule-2 must be filled for all selected fibres.']);
                break 2;
            }
            $ferules[$fid] = ['f1' => $f1, 'f2' => $f2];
        }

        $maxId = intval($pdo->query(
            "SELECT MAX(CAST(service_id AS UNSIGNED)) FROM ofc_fiber"
        )->fetchColumn()) + 1;

        $pdo->beginTransaction();

        foreach ($fiber_ids as $fid) {
            $upd = $pdo->prepare(
                "UPDATE ofc_fiber
                    SET service_id        = ?,
                        service_desc      = ?,
                        service_impl_type = ?,
                        fibre_type        = 'SM',
                        adapter_type      = 'FC',
                        fibre_status      = 'TERMINATED',
                        service_type      = 'IN-SERVICE',
                        ferule_name1      = ?,
                        ferule_name2      = ?,
                        updated_at        = NOW()
                  WHERE fibre_impl_id = ?"
            );
            $upd->execute([
                $maxId, 
                $desc, 
                $impl_type,
                $ferules[$fid]['f1'],
                $ferules[$fid]['f2'],
                $fid
            ]);
        }

        $pdo->commit();
        echo json_encode([
            'status' => 'success',
            'msg' => "✅ Service saved! Service ID: <strong>{$maxId}</strong><br>
                      <small>Both fibres (RX/TX) assigned successfully.</small>"
        ]);

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['status'=>'error','msg'=>'DB Error: '.$e->getMessage()]);
    }
    break;

/* ═══════════════════════════════════════════════════════════════════════════
   EDIT SERVICE - V5 with CHECKBOXES and PAIRED service_id logic
   ═══════════════════════════════════════════════════════════════════════════ */

case 'getServiceFibers':
    $fms_id = trim($_POST['fms_id'] ?? '');
    $cable  = trim($_POST['cable_detail_id'] ?? '');
    $st = $pdo->prepare(
        "SELECT fibre_impl_id, tube_colour, fibre_colour, fibre_status,
                ferule_name1, ferule_name2, service_id, service_desc, service_impl_type
           FROM ofc_fiber
          WHERE service_type='IN-SERVICE'
            AND fms_id=? AND cable_detail_id=?
          ORDER BY CAST(service_id AS UNSIGNED), tube_colour"
    );
    $st->execute([$fms_id, $cable]);
    $rows = $st->fetchAll();
    if (!$rows) {
        echo "<p class='no-data'>⚠️ No SERVICE fibres found for this cable.</p>";
    } else {
        echo "<table class='fiber-table' id='edit-service-table'>
                <thead><tr>
                  <th style='width:70px'>Select<br><small style='font-weight:400'>(Paired)</small></th>
                  <th>Svc ID</th><th>Tube</th><th>Fibre</th><th>Status</th>
                  <th style='min-width:140px'>Ferule-1 <span class='req-star'>*</span></th>
                  <th style='min-width:140px'>Ferule-2 <span class='req-star'>*</span></th>
                  <th>Description</th><th>Impl Type</th>
                </tr></thead><tbody>";
        foreach ($rows as $r) {
            $id   = esc($r['fibre_impl_id']);
            $sid  = esc($r['service_id']);
            $desc = esc($r['service_desc']);
            $impl = esc($r['service_impl_type']);
            $f1   = esc($r['ferule_name1']);
            $f2   = esc($r['ferule_name2']);
            echo "<tr data-fiber-id='{$id}' data-service-id='{$sid}'>
                    <td class='chk-cell'>
                      <input type='checkbox' class='edit-fiber-checkbox' 
                             name='edit_fibre_ids[]' value='{$id}'
                             data-service-id='{$sid}'
                             data-desc='{$desc}' data-impltype='{$impl}' 
                             data-f1='{$f1}' data-f2='{$f2}'>
                    </td>
                    <td><strong>{$sid}</strong></td>
                    <td>" . badge($r['tube_colour'])  . "</td>
                    <td>" . badge($r['fibre_colour']) . "</td>
                    <td>" . esc($r['fibre_status'])   . "</td>
                    <td class='ferule-cell'>
                      <input type='text' class='ferule-input edit-ferule' 
                             name='edit_ferule1_{$id}' 
                             value='{$f1}' 
                             placeholder='Ferule-1' disabled>
                    </td>
                    <td class='ferule-cell'>
                      <input type='text' class='ferule-input edit-ferule' 
                             name='edit_ferule2_{$id}' 
                             value='{$f2}' 
                             placeholder='Ferule-2' disabled>
                    </td>
                    <td>{$desc}</td><td>{$impl}</td>
                  </tr>";
        }
        echo "</tbody></table>
              <p class='fiber-hint'>
                <span class='hint-icon'>💡</span> 
                <strong>Select service to edit</strong>. Only paired fibres (same service_id) can be selected together.
              </p>";
    }
    break;

case 'getEditSpareFibers':
    $fms_id = trim($_POST['fms_id'] ?? '');
    $cable  = trim($_POST['cable_detail_id'] ?? '');
    $st = $pdo->prepare(
        "SELECT fibre_impl_id, tube_colour, fibre_colour, fibre_status,
                ferule_name1, ferule_name2
           FROM ofc_fiber
          WHERE service_type='SPARE'
            AND fms_id=? AND cable_detail_id=?
          ORDER BY tube_colour, fibre_colour"
    );
    $st->execute([$fms_id, $cable]);
    $rows = $st->fetchAll();
    if (!$rows) {
        echo "<p class='no-data'>⚠️ No SPARE fibres available for re-assignment.</p>";
    } else {
        echo "<table class='fiber-table' id='edit-spare-table'>
                <thead><tr>
                  <th style='width:70px'>Select<br><small style='font-weight:400'>(Max 2)</small></th>
                  <th>Tube</th><th>Fibre</th><th>Status</th>
                  <th style='min-width:140px'>Ferule-1 <span class='req-star'>*</span></th>
                  <th style='min-width:140px'>Ferule-2 <span class='req-star'>*</span></th>
                </tr></thead><tbody>";
        foreach ($rows as $r) {
            $id = esc($r['fibre_impl_id']);
            $f1 = esc($r['ferule_name1'] ?? '');
            $f2 = esc($r['ferule_name2'] ?? '');
            echo "<tr data-fiber-id='{$id}'>
                    <td class='chk-cell'>
                      <input type='checkbox' class='spare-fiber-checkbox' 
                             name='new_fibre_ids[]' value='{$id}'>
                    </td>
                    <td>" . badge($r['tube_colour'])  . "</td>
                    <td>" . badge($r['fibre_colour']) . "</td>
                    <td>" . esc($r['fibre_status'])   . "</td>
                    <td class='ferule-cell'>
                      <input type='text' class='ferule-input spare-ferule' 
                             name='new_ferule1_{$id}' 
                             value='{$f1}' 
                             placeholder='Ferule-1' disabled>
                    </td>
                    <td class='ferule-cell'>
                      <input type='text' class='ferule-input spare-ferule' 
                             name='new_ferule2_{$id}' 
                             value='{$f2}' 
                             placeholder='Ferule-2' disabled>
                    </td>
                  </tr>";
        }
        echo "</tbody></table>
              <p class='fiber-hint'>
                <span class='hint-icon'>💡</span> 
                <strong>Optional: Select 1-2 SPARE fibres</strong> for re-assignment. Leave unselected to keep current fibres.
              </p>";
    }
    break;

case 'updateService':
    try {
        $old_ids = $_POST['edit_fibre_ids'] ?? [];
        $new_ids = $_POST['new_fibre_ids'] ?? [];
        $desc    = trim($_POST['edit_service_desc'] ?? '');
        $impl    = trim($_POST['edit_service_impl_type'] ?? '');
        
        if (empty($old_ids) || !$desc) {
            echo json_encode(['status'=>'error','msg'=>'Select at least one service and enter description.']);
            break;
        }
        
        if (count($old_ids) > 2) {
            echo json_encode(['status'=>'error','msg'=>'Maximum 2 services can be edited at once.']);
            break;
        }
        
        // Validate ferules for selected services
        $old_ferules = [];
        foreach ($old_ids as $fid) {
            $f1 = trim($_POST["edit_ferule1_{$fid}"] ?? '');
            $f2 = trim($_POST["edit_ferule2_{$fid}"] ?? '');
            if (!$f1 || !$f2) {
                echo json_encode(['status'=>'error',
                    'msg'=>'Both Ferule-1 and Ferule-2 must be filled for selected services.']);
                break 2;
            }
            $old_ferules[$fid] = ['f1' => $f1, 'f2' => $f2];
        }
        
        // If re-assigning, validate new fibers
        $new_ferules = [];
        if (!empty($new_ids)) {
            if (count($new_ids) !== count($old_ids)) {
                echo json_encode(['status'=>'error',
                    'msg'=>'Number of new fibres must match number of services being edited.']);
                break;
            }
            foreach ($new_ids as $fid) {
                $f1 = trim($_POST["new_ferule1_{$fid}"] ?? '');
                $f2 = trim($_POST["new_ferule2_{$fid}"] ?? '');
                if (!$f1 || !$f2) {
                    echo json_encode(['status'=>'error',
                        'msg'=>'Both Ferule-1 and Ferule-2 must be filled for new fibres.']);
                    break 2;
                }
                $new_ferules[$fid] = ['f1' => $f1, 'f2' => $f2];
            }
        }
        
        $pdo->beginTransaction();
        
        if (!empty($new_ids)) {
            // Re-assignment: move services to new fibers
            foreach (array_values($old_ids) as $idx => $old_id) {
                $new_id = $new_ids[$idx];
                
                $stmt = $pdo->prepare("SELECT service_id FROM ofc_fiber WHERE fibre_impl_id=?");
                $stmt->execute([$old_id]);
                $rec = $stmt->fetch();
                if (!$rec) continue;
                $svc_id = $rec['service_id'];
                
                // Move to new fiber
                $pdo->prepare(
                    "UPDATE ofc_fiber 
                        SET service_id=?, service_desc=?, service_impl_type=?,
                            ferule_name1=?, ferule_name2=?,
                            service_type='IN-SERVICE', fibre_status='TERMINATED',
                            fibre_type='SM', adapter_type='FC', updated_at=NOW()
                      WHERE fibre_impl_id=?"
                )->execute([
                    $svc_id, $desc, $impl,
                    $new_ferules[$new_id]['f1'],
                    $new_ferules[$new_id]['f2'],
                    $new_id
                ]);
                
                // Free old fiber
                $pdo->prepare(
                    "UPDATE ofc_fiber 
                        SET service_id=NULL, service_desc=NULL, service_impl_type=NULL,
                            service_type='SPARE', fibre_status='SPARE', updated_at=NOW()
                      WHERE fibre_impl_id=?"
                )->execute([$old_id]);
            }
            $msg = "✅ " . count($old_ids) . " service(s) updated and re-assigned!";
        } else {
            // Update in place
            foreach ($old_ids as $old_id) {
                $pdo->prepare(
                    "UPDATE ofc_fiber 
                        SET service_desc=?, service_impl_type=?,
                            ferule_name1=?, ferule_name2=?, updated_at=NOW()
                      WHERE fibre_impl_id=?"
                )->execute([
                    $desc, $impl,
                    $old_ferules[$old_id]['f1'],
                    $old_ferules[$old_id]['f2'],
                    $old_id
                ]);
            }
            $msg = "✅ " . count($old_ids) . " service(s) updated!";
        }
        
        $pdo->commit();
        echo json_encode(['status'=>'success', 'msg'=>$msg]);
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['status'=>'error','msg'=>'DB Error: '.$e->getMessage()]);
    }
    break;

/* REMOVE SERVICE */
case 'getRemoveFibers':
    $fms_id = trim($_POST['fms_id'] ?? '');
    $cable  = trim($_POST['cable_detail_id'] ?? '');
    $st = $pdo->prepare(
        "SELECT fibre_impl_id, tube_colour, fibre_colour, fibre_status,
                ferule_name1, ferule_name2, service_id, service_desc, service_impl_type
           FROM ofc_fiber
          WHERE service_type='IN-SERVICE'
            AND fms_id=? AND cable_detail_id=?
          ORDER BY CAST(service_id AS UNSIGNED), tube_colour"
    );
    $st->execute([$fms_id, $cable]);
    $rows = $st->fetchAll();
    if (!$rows) {
        echo "<p class='no-data'>⚠️ No active SERVICE fibres found for this cable.</p>";
    } else {
        echo "<table class='fiber-table'><thead><tr>
                <th>Select</th><th>Svc ID</th><th>Tube</th><th>Fibre</th>
                <th>Status</th><th>Ferule-1</th><th>Ferule-2</th>
                <th>Description</th><th>Impl Type</th>
              </tr></thead><tbody>";
        foreach ($rows as $r) {
            $id   = esc($r['fibre_impl_id']);
            $sid  = esc($r['service_id']);
            $desc = esc($r['service_desc']);
            $impl = esc($r['service_impl_type']);
            echo "<tr>
                  <td><input type='radio' name='remove_fibre_impl_id' value='{$id}'
                       data-svcid='{$sid}' data-desc='{$desc}'></td>
                  <td><strong>{$sid}</strong></td>
                  <td>" . badge($r['tube_colour'])  . "</td>
                  <td>" . badge($r['fibre_colour']) . "</td>
                  <td>" . esc($r['fibre_status'])   . "</td>
                  <td>" . esc($r['ferule_name1'])   . "</td>
                  <td>" . esc($r['ferule_name2'])   . "</td>
                  <td>{$desc}</td><td>{$impl}</td></tr>";
        }
        echo "</tbody></table>";
    }
    break;

case 'removeService':
    try {
        $impl_id = trim($_POST['fibre_impl_id'] ?? '');
        if (!$impl_id) {
            echo json_encode(['status'=>'error','msg'=>'No fibre selected.']);
            break;
        }
        $sel = $pdo->prepare("SELECT service_id FROM ofc_fiber WHERE fibre_impl_id=?");
        $sel->execute([$impl_id]);
        $rec = $sel->fetch();
        $pdo->prepare(
            "UPDATE ofc_fiber
                SET service_type='SPARE', fibre_status='SPARE',
                    service_desc=NULL, service_id=NULL, service_impl_type=NULL,
                    updated_at=NOW()
              WHERE fibre_impl_id=?"
        )->execute([$impl_id]);
        $sid = esc($rec['service_id'] ?? '?');
        echo json_encode(['status'=>'success',
            'msg'=>"🗑️ Service ID <strong>{$sid}</strong> removed. Fibre returned to SPARE pool."]);
    } catch (PDOException $e) {
        echo json_encode(['status'=>'error','msg'=>'DB Error: '.$e->getMessage()]);
    }
    break;

/* VIEW SERVICES */
case 'viewFibers':
    $fms_id = trim($_POST['fms_id'] ?? '');
    $cable  = trim($_POST['cable_detail_id'] ?? '');
    $st = $pdo->prepare(
        "SELECT fibre_impl_id, tube_colour, fibre_colour, fibre_type,
                fibre_status, ferule_name1, ferule_name2,
                service_id, service_desc, service_impl_type, service_type
           FROM ofc_fiber
          WHERE fms_id=? AND cable_detail_id=?
          ORDER BY CAST(service_id AS UNSIGNED), tube_colour, fibre_colour"
    );
    $st->execute([$fms_id, $cable]);
    $rows = $st->fetchAll();
    if (!$rows) {
        echo "<p class='no-data'>⚠️ No fibre records found for the selected cable.</p>";
    } else {
        $svc = $spare = 0;
        foreach ($rows as $r) {
            ($r['service_type']==='IN-SERVICE') ? $svc++ : $spare++;
        }
        echo "<div class='view-summary'>
                <span class='badge badge-info'>Total: " . count($rows) . "</span>
                <span class='badge badge-success'>IN-SERVICE: {$svc}</span>
                <span class='badge badge-spare'>SPARE: {$spare}</span>
              </div>";
        echo "<table class='fiber-table'><thead><tr>
                <th>#</th><th>Fibre ID</th><th>Tube</th><th>Fibre</th>
                <th>Type</th><th>Status</th><th>Ferule-1</th><th>Ferule-2</th>
                <th>Svc ID</th><th>Service Type</th><th>Description</th><th>Impl Type</th>
              </tr></thead><tbody>";
        foreach ($rows as $i => $r) {
            $isS = ($r['service_type']==='IN-SERVICE');
            $rc  = $isS ? 'row-service' : 'row-spare';
            echo "<tr class='{$rc}'>
                  <td>" . ($i+1) . "</td>
                  <td>" . esc($r['fibre_impl_id'])    . "</td>
                  <td>" . badge($r['tube_colour'])     . "</td>
                  <td>" . badge($r['fibre_colour'])    . "</td>
                  <td>" . esc($r['fibre_type'])        . "</td>
                  <td>" . esc($r['fibre_status'])      . "</td>
                  <td>" . esc($r['ferule_name1'])      . "</td>
                  <td>" . esc($r['ferule_name2'])      . "</td>
                  <td><strong>" . esc($r['service_id']) . "</strong></td>
				  <td>" . esc($r['service_type'])      . "</td>
                  <td>" . esc($r['service_desc'])      . "</td>
                  <td>" . esc($r['service_impl_type']) . "</td></tr>";
        }
        echo "</tbody></table>";
    }
    break;

/* QUICK VIEW */
case 'quickViewCable':
    $cable_id = trim($_POST['cable_detail_id'] ?? '');
    
    if (!$cable_id) {
        echo "<p class='no-data'>⚠️ Please select a cable.</p>";
        break;
    }

    $st = $pdo->prepare(
        "SELECT fibre_impl_id, tube_colour, fibre_colour, fibre_type,
                fibre_status, ferule_name1, ferule_name2,
                service_id, service_desc, service_impl_type, service_type,
                fms_id
           FROM ofc_fiber
          WHERE cable_detail_id=?
          ORDER BY CAST(service_id AS UNSIGNED), tube_colour, fibre_colour"
    );
    $st->execute([$cable_id]);
    $rows = $st->fetchAll();
    
    if (!$rows) {
        echo "<p class='no-data'>⚠️ No fibre records found for the selected cable.</p>";
    } else {
        $svc = $spare = 0;
        foreach ($rows as $r) {
            ($r['service_type']==='IN-SERVICE') ? $svc++ : $spare++;
        }
        
        echo "<div class='view-summary'>
                <span class='badge badge-info'>Total: " . count($rows) . "</span>
                <span class='badge badge-success'>IN-SERVICE: {$svc}</span>
                <span class='badge badge-spare'>SPARE: {$spare}</span>
              </div>";
        
        echo "<div class='search-container'>
                <input type='text' id='globalSearch' class='search-input' 
                       placeholder='🔍 Search by Fibre ID, Tube, Fibre Colour, Service ID, Description...' 
                       autocomplete='off'>
                <span class='search-hint' id='searchResultCount'></span>
              </div>";
        
        echo "<table class='fiber-table' id='quick-view-table'>
                <thead><tr>
                  <th>#</th><th>Fibre ID</th><th>Tube</th><th>Fibre</th>
                  <th>Type</th><th>Status</th><th>Ferule-1</th><th>Ferule-2</th>
                  <th>Svc ID</th><th>Service Type</th><th>Description</th><th>Impl Type</th>
                </tr></thead>
                <tbody>";
        
        foreach ($rows as $i => $r) {
            $isS = ($r['service_type']==='IN-SERVICE');
            $rc  = $isS ? 'row-service' : 'row-spare';
            
            $searchText = implode(' ', [
                $r['fibre_impl_id'],
                $r['tube_colour'],
                $r['fibre_colour'],
                $r['fibre_type'],
                $r['fibre_status'],
                $r['ferule_name1'],
                $r['ferule_name2'],
                $r['service_id'],
                $r['service_type'],
                $r['service_desc'],
                $r['service_impl_type']
            ]);
            
            echo "<tr class='{$rc} searchable-row' data-search='" . strtolower(esc($searchText)) . "'>
                    <td>" . ($i+1) . "</td>
                    <td>" . esc($r['fibre_impl_id'])    . "</td>
                    <td>" . badge($r['tube_colour'])     . "</td>
                    <td>" . badge($r['fibre_colour'])    . "</td>
                    <td>" . esc($r['fibre_type'])        . "</td>
                    <td>" . esc($r['fibre_status'])      . "</td>
                    <td>" . esc($r['ferule_name1'])      . "</td>
                    <td>" . esc($r['ferule_name2'])      . "</td>
                    <td><strong>" . esc($r['service_id']) . "</strong></td>
                    <td>" . esc($r['service_type'])      . "</td>
                    <td>" . esc($r['service_desc'])      . "</td>
                    <td>" . esc($r['service_impl_type']) . "</td>
                  </tr>";
        }
        echo "</tbody></table>";
    }
    break;

default:
    http_response_code(400);
    echo "<p class='no-data'>Unknown action: " . esc($action) . "</p>";
    break;
}
?>