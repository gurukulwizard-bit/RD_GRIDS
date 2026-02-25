<?php

function sanitizeInput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Secure Session - October 25
session_start();
$idusr=sanitizeInput($_SESSION['uid']);
$unaam=sanitizeInput($_SESSION['user_name']);
$urole=sanitizeInput($_SESSION['usr_role']);
$utype=sanitizeInput($_SESSION['usr_access_type']);
// $admin=sanitizeInput($_SESSION['admin']);

if($idusr=="" || $urole==""){

print "<script>";
print " self.location='../index.php'"; // Comment this line if you don't want to redirect
print "</script>";

}
?>
<?php
// Clean output buffer and set proper headers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ob_clean();
    error_reporting(0);
    ini_set('display_errors', 0);
}


date_default_timezone_set('Asia/Kolkata');




$host = 'localhost';
$username = 'GisDev';
$password = 'P@ssw0rd';
$database = 'grids_test';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }
    $db_error = true;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {
            case 'get_records':
                $stmt = $pdo->query("SELECT cable_detail_id, cable_short_code FROM ofc_cable WHERE data_mod_act != 'DEACTIVATED' OR data_mod_act IS NULL ORDER BY cable_detail_id");
                $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'data' => $records]);
                break;

            case 'get_record':
                $id = $_POST['cable_detail_id'];
                // Modified query to join tables and get FMS details for source and destination
                $sql = "
                    SELECT
                        c.*,
                        -- Source details
                        src_zone.zone_id AS src_zone_id,
                        src_zone.zone_name AS src_zone_name,
                        src_stn.station_id AS src_station_id,
                        src_stn.station_name AS src_station_name,
                        src_fms.fms_id AS src_fms_id,
                        src_fms.fms_code AS src_fms_name,
                        -- Destination details
                        dest_zone.zone_id AS dest_zone_id,
                        dest_zone.zone_name AS dest_zone_name,
                        dest_stn.station_id AS dest_station_id,
                        dest_stn.station_name AS dest_station_name,
                        dest_fms.fms_id AS dest_fms_id,
                        dest_fms.fms_code AS dest_fms_name
                    FROM ofc_cable c
                    LEFT JOIN ofc_fms src_fms ON c.source_fms = src_fms.fms_id
                    LEFT JOIN ofc_station src_stn ON src_fms.station_id = src_stn.station_id
                    LEFT JOIN zone_master src_zone ON src_stn.zone_id = src_zone.zone_id
                    LEFT JOIN ofc_fms dest_fms ON c.destination_fms = dest_fms.fms_id
                    LEFT JOIN ofc_station dest_stn ON dest_fms.station_id = dest_stn.station_id
                    LEFT JOIN zone_master dest_zone ON dest_stn.zone_id = dest_zone.zone_id
                    WHERE c.cable_detail_id = ?
                ";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id]);
                $record = $stmt->fetch(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'data' => $record]);
                break;

            case 'get_next_id':
                $stmt = $pdo->query("SELECT COALESCE(MAX(cable_detail_id), 0) + 1 as next_id FROM ofc_cable");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'next_id' => $result['next_id']]);
                break;

            case 'save_record':
                $mode = $_POST['mode'];
                $data = $_POST;
                unset($data['action'], $data['mode']);

                // Remove the additional detail fields that are not part of the database table
                unset($data['src_zone_name'], $data['src_station_name'], $data['src_fms_name']);
                unset($data['dest_zone_name'], $data['dest_station_name'], $data['dest_fms_name']);

                $data['data_mod_by'] = '888888';
                $data['data_mod_on'] = date('Y-m-d H:i:s');

                if ($mode === 'add') {
                    if (empty($data['cable_detail_id']) || $data['cable_detail_id'] == '0') {
                        $stmt = $pdo->query("SELECT COALESCE(MAX(cable_detail_id), 0) + 1 as next_id FROM ofc_cable");
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                        $data['cable_detail_id'] = $result['next_id'];
                    }

                    $data['data_mod_act'] = 'INSERTED';

                    $fields = array_keys($data);
                    $placeholders = ':' . implode(', :', $fields);
                    $fieldList = implode(', ', $fields);

                    $sql = "INSERT INTO ofc_cable ($fieldList) VALUES ($placeholders)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($data);

                    echo json_encode(['success' => true, 'message' => 'Cable record added successfully!']);

                } elseif ($mode === 'edit') {
                    $data['data_mod_act'] = 'EDITED';
                    $id = $data['cable_detail_id'];
                    unset($data['cable_detail_id']);

                    $setClause = [];
                    foreach ($data as $key => $value) {
                        $setClause[] = "$key = :$key";
                    }
                    $setClause = implode(', ', $setClause);

                    $sql = "UPDATE ofc_cable SET $setClause WHERE cable_detail_id = :id";
                    $data['id'] = $id;
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($data);

                    echo json_encode(['success' => true, 'message' => 'Cable record updated successfully!']);

                } elseif ($mode === 'delete') {
                    $id = $data['cable_detail_id'];
                    $sql = "UPDATE ofc_cable SET data_mod_act = 'DEACTIVATED', data_mod_by = '888888', data_mod_on = NOW() WHERE cable_detail_id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id]);

                    echo json_encode(['success' => true, 'message' => 'Cable record deactivated successfully!']);
                }
                break;

            case 'get_zones':
                $stmt = $pdo->query("SELECT zone_id, zone_name FROM zone_master ORDER BY zone_id");
                $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'data' => $zones]);
                break;

            case 'get_stations_by_zone':
                $zone_id = $_POST['zone_id'];
                $stmt = $pdo->prepare("SELECT station_id, station_name FROM ofc_station WHERE zone_id = ? ORDER BY station_name");
                $stmt->execute([$zone_id]);
                $stations = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'data' => $stations]);
                break;

            case 'get_fms_by_station':
              $station_id = $_POST['station_id'];
				//$station_id = $_POST['source_station_id'];
                $stmt = $pdo->prepare("SELECT fms_id, fms_code FROM ofc_fms WHERE station_id = ? ORDER BY fms_code");
                $stmt->execute([$station_id]);
                $fms_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'data' => $fms_list]);
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GRIDS - Edit OFC Cable V3</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #2196F3, #1976D2);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: bold;
        }

        .header .asset-info {
            margin-top: 10px;
            font-size: 14px;
            opacity: 0.9;
        }

        .content {
            padding: 30px;
        }

        .buttons {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            justify-content: center;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        .btn-add { background: #4CAF50; color: white; }
        .btn-edit { background: #2196F3; color: white; }
        .btn-delete { background: #f44336; color: white; }
        .btn-save { background: #FF9800; color: white; }
        .btn-refresh { background: #9C27B0; color: white; }

        /* Blinking animation */
        @keyframes blink {
            0% { opacity: 1; }
            50% { opacity: 0.3; }
            100% { opacity: 1; }
        }

        .btn-blinking {
            animation: blink 1s infinite;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .selection-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
        }

        .selection-section label {
            display: block;
            margin-bottom: 10px;
            font-weight: bold;
            font-size: 16px;
            color: #2196F3;
        }

        .selection-section select {
            width: 100%;
            max-width: 600px;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            background: white;
        }

        .form-container {
            background: #f8f9fa;
            border: 3px solid #2196F3;
            border-radius: 15px;
            padding: 25px;
        }

        .form-section-title {
            background: linear-gradient(135deg, #2196F3, #1976D2);
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 16px;
            font-weight: bold;
        }

        .form-row {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            gap: 15px;
        }

        .form-row label {
            width: 200px;
            font-weight: bold;
            color: #2196F3;
            flex-shrink: 0;
        }

        .form-row label .required {
            color: #f44336;
        }

        .form-row select,
        .form-row input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-row select:focus,
        .form-row input:focus {
            outline: none;
            border-color: #2196F3;
            box-shadow: 0 0 5px rgba(33, 150, 243, 0.3);
        }

        .form-row input[readonly],
        .form-row input:disabled,
        .form-row select:disabled {
            background: #e9ecef;
            cursor: not-allowed;
        }

        .form-row.readonly {
            background: rgba(33, 150, 243, 0.1);
            padding: 8px;
            border-radius: 5px;
        }

        .restriction {
            color: #f44336;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
        }

        .system-field {
            color: #6c757d;
            font-size: 12px;
            font-style: italic;
            margin-left: 10px;
        }

        .message {
            padding: 15px;
            margin: 15px 0;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .message.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .message.warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .hidden {
            display: none;
        }

        /* Validation error styles */
        .field-error {
            border-color: #dc3545 !important;
            background-color: #ffe6e6 !important;
            box-shadow: 0 0 5px rgba(220, 53, 69, 0.3) !important;
        }

        .validation-error-text {
            color: #dc3545;
            font-size: 12px;
            margin-top: 4px;
            display: block;
            font-weight: bold;
        }

        .error-summary {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 15px;
            margin: 15px 0;
            border-radius: 8px;
        }

        .error-summary h4 {
            margin: 0 0 10px 0;
            font-size: 16px;
        }

        /* Loading spinner */
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #2196F3;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-left: 8px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                align-items: stretch;
            }

            .form-row label {
                width: 100%;
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>GRIDS DATA MODIFICATION - EDIT OFC CABLE V3</h1>
            <div class="asset-info">
                Asset Name: OFC CABLE | Edited by: 8888 | Total OFC: &nbsp; <b><?php echo $total_ofc; ?></b> &nbsp;| &nbsp; <span style="font-family: 'Arial', sans-serif; color: yellow;">GIS Pending:&nbsp;<?php echo $gis_pending; ?> </span>
            </div>
        </div>
        <div class="content">
            <div class="buttons">
                <button id="addBtn" class="btn btn-add">ADD RECORD</button>
                <button id="editBtn" class="btn btn-edit">EDIT RECORD</button>
                <button id="deleteBtn" class="btn btn-delete">DELETE RECORD</button>
                <button id="saveBtn" class="btn btn-save" disabled>SAVE RECORD</button>
                <button id="refreshBtn" class="btn btn-refresh">REFRESH FORM</button>
            </div>

            <div id="selectionSection" class="selection-section">
                <label id="selectLabel">SELECT CABLE by SHORT CODE</label>
                <select id="recordSelect">
                    <option value="">Choose a cable...</option>
                </select>
            </div>

            <div id="messageArea"></div>

            <div class="form-container">
                <form id="cableForm">
                    <!-- Section 1: Zone Selection -->
                    <div class="form-section-title">Zone & Cable ID</div>

                    <div class="form-row">
                        <label>Select Zone <span class="required">*</span></label>
                        <select name="zone_id" id="zone_id" required>
                            <option value="">Select Zone...</option>
                        </select>
                    </div>

                    <div class="form-row readonly">
                        <label>Cable Detail ID <span class="system-field">(Auto)</span></label>
                        <input type="number" name="cable_detail_id" id="cable_detail_id" readonly>
                        <span class="restriction">AUTO NUMBER</span>
                    </div>

                    <!-- Section 2: Source Details -->
                    <div class="form-section-title">Source Details</div>

                    <div class="form-row">
                        <label>Source Station <span class="required">*</span></label>
                        <select name="source_station_id" id="source_station_id" required disabled>
                            <option value="">Select Station...</option>
                        </select>
                    </div>

                    <div class="form-row">
                        <label>Source FMS <span class="required">*</span></label>
                        <select name="source_fms" id="source_fms" required disabled>
                            <option value="">Select FMS...</option>
                        </select>
                    </div>

                    <!-- Section 3: Destination Details -->
                    <div class="form-section-title">Destination Details</div>

                    <div class="form-row">
                        <label>Destination Station <span class="required">*</span></label>
                        <select name="dest_station_id" id="dest_station_id" required disabled>
                            <option value="">Select Station...</option>
                        </select>
                    </div>

                    <div class="form-row">
                        <label>Destination FMS <span class="required">*</span></label>
                        <select name="destination_fms" id="destination_fms" required disabled>
                            <option value="">Select FMS...</option>
                        </select>
                    </div>

                    <!-- Section 4: Cable Details -->
                    <div class="form-section-title">Cable Details</div>

                    <div class="form-row">
                        <label>Cable Short Code <span class="required">*</span></label>
                        <input type="text" name="cable_short_code" id="cable_short_code" maxlength="109" required>
                    </div>

                    <div class="form-row">
                        <label>Cable Actual Length <span class="required">*</span></label>
                        <input type="number" name="cable_actual_length" id="cable_actual_length" required>
                    </div>

                    <div class="form-row">
                        <label>Cable Strength <span class="required">*</span></label>
                        <input type="text" name="cable_strength" id="cable_strength" maxlength="2" required>
                    </div>

                    <div class="form-row">
                        <label>Cable Type <span class="required">*</span></label>
                        <input type="text" name="cable_type" id="cable_type" maxlength="14" required>
                    </div>

                    <div class="form-row">
                        <label>Cable Fibre Type <span class="required">*</span></label>
                        <input type="text" name="cable_fibre_type" id="cable_fibre_type" maxlength="2" required>
                    </div>

                    <!-- Section 5: System Fields -->
                    <div class="form-section-title">System Information</div>

                    <div class="form-row readonly">
                        <label>GIS ID <span class="system-field">(System)</span></label>
                        <input type="text" name="cable_gis_id" id="cable_gis_id" maxlength="7" disabled>
                        <span class="restriction">DISABLED</span>
                    </div>

                    <div class="form-row readonly">
                        <label>Entry Done by <span class="system-field">(System)</span></label>
                        <input type="text" name="entry_done_by" id="entry_done_by" readonly>
                        <span class="system-field">LOGGED IN USER</span>
                    </div>

                    <div class="form-row readonly">
                        <label>Entry Done on <span class="system-field">(System)</span></label>
                        <input type="text" name="entry_done_on" id="entry_done_on" readonly>
                        <span class="system-field">SYSTEM DATE</span>
                    </div>

                    <!-- Additional fields for backward compatibility -->
                    <div class="form-row" style="display:none;">
                        <label>Cable Colour</label>
                        <input type="text" name="cable_colour" id="cable_colour" maxlength="10" value="">
                    </div>

                    <div class="form-row" style="display:none;">
                        <label>Cable Description</label>
                        <input type="text" name="cable_description" id="cable_description" maxlength="10" value="">
                    </div>

                    <div class="form-row" style="display:none;">
                        <label>Cable Make</label>
                        <input type="text" name="cable_make" id="cable_make" maxlength="14" value="">
                    </div>

                    <div class="form-row" style="display:none;">
                        <label>Cost per Unit</label>
                        <input type="text" name="cost_per_unit" id="cost_per_unit" maxlength="1" value="">
                    </div>

                    <div class="form-row readonly" style="display:none;">
                        <label>Data mod act</label>
                        <input type="text" name="data_mod_act" id="data_mod_act" maxlength="15" readonly>
                    </div>

                    <div class="form-row readonly" style="display:none;">
                        <label>Data Update by</label>
                        <input type="text" name="data_mod_by" id="data_mod_by" maxlength="7" readonly>
                    </div>

                    <div class="form-row readonly" style="display:none;">
                        <label>Data Update on</label>
                        <input type="text" name="data_mod_on" id="data_mod_on" readonly>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        class CableFormManagerV3 {
            constructor() {
                this.currentMode = null;
                this.currentRecord = null;
                this.isFormDirty = false;
                this.initializeElements();
                this.bindEvents();
                this.loadRecords();
                this.initializeDropdowns();
                this.disableForm();
            }

            initializeElements() {
                this.addBtn = document.getElementById('addBtn');
                this.editBtn = document.getElementById('editBtn');
                this.deleteBtn = document.getElementById('deleteBtn');
                this.saveBtn = document.getElementById('saveBtn');
                this.refreshBtn = document.getElementById('refreshBtn');
                this.recordSelect = document.getElementById('recordSelect');
                this.selectionSection = document.getElementById('selectionSection');
                this.messageArea = document.getElementById('messageArea');
                this.cableForm = document.getElementById('cableForm');

                // Dropdown elements
                this.zoneSelect = document.getElementById('zone_id');
                this.sourceStationSelect = document.getElementById('source_station_id');
                this.sourceFmsSelect = document.getElementById('source_fms');
                this.destStationSelect = document.getElementById('dest_station_id');
                this.destFmsSelect = document.getElementById('destination_fms');
            }

            bindEvents() {
                this.addBtn.addEventListener('click', () => this.startAddMode());
                this.editBtn.addEventListener('click', () => this.startEditMode());
                this.deleteBtn.addEventListener('click', () => this.startDeleteMode());
                this.saveBtn.addEventListener('click', () => this.saveRecord());
                this.refreshBtn.addEventListener('click', () => this.refreshForm());
                this.recordSelect.addEventListener('change', () => this.loadSelectedRecord());

                // Cascading dropdown events
                this.zoneSelect.addEventListener('change', () => this.onZoneChange());
                this.sourceStationSelect.addEventListener('change', () => this.onSourceStationChange());
                this.destStationSelect.addEventListener('change', () => this.onDestStationChange());

                this.cableForm.addEventListener('input', () => {
                    this.isFormDirty = true;
                    this.saveBtn.disabled = false;
                });

                // Add real-time validation clearing when user starts typing
                this.cableForm.addEventListener('input', (e) => {
                    if (e.target.classList.contains('field-error')) {
                        e.target.classList.remove('field-error');
                        const errorSpan = e.target.parentNode.querySelector('.validation-error-text');
                        if (errorSpan) {
                            errorSpan.remove();
                        }
                    }
                });

                // Add input filtering for digits-only fields
                const digitsOnlyFields = ['cable_detail_id', 'cable_actual_length', 'cable_strength'];
                digitsOnlyFields.forEach(fieldId => {
                    const field = document.getElementById(fieldId);
                    if (field) {
                        field.addEventListener('keypress', (e) => {
                            const allowedKeys = ['Backspace', 'Delete', 'Tab', 'Enter', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'];
                            if (!allowedKeys.includes(e.key) && !/^\d$/.test(e.key)) {
                                e.preventDefault();
                            }
                        });

                        field.addEventListener('input', (e) => {
                            const value = e.target.value;
                            const numericValue = value.replace(/\D/g, '');
                            if (value !== numericValue) {
                                e.target.value = numericValue;
                            }
                        });

                        field.addEventListener('paste', (e) => {
                            e.preventDefault();
                            const paste = (e.clipboardData || window.clipboardData).getData('text');
                            const numericPaste = paste.replace(/\D/g, '');
                            e.target.value = numericPaste;
                            e.target.dispatchEvent(new Event('input'));
                        });
                    }
                });
            }

            async makeRequest(action, data = {}) {
                const formData = new FormData();
                formData.append('action', action);
                for (const [key, value] of Object.entries(data)) {
                    formData.append(key, value);
                }

                const response = await fetch('revised_edit_ofc_v3.php', {
                    method: 'POST',
                    body: formData
                });

                return await response.json();
            }

            async initializeDropdowns() {
                try {
                    // Load zones
                    const zonesResponse = await this.makeRequest('get_zones');
                    if (zonesResponse.success) {
                        this.zoneSelect.innerHTML = '<option value="">Select Zone...</option>';
                        zonesResponse.data.forEach(zone => {
                            const option = document.createElement('option');
                            option.value = zone.zone_id;
                            option.textContent = `${zone.zone_name}`;
                            this.zoneSelect.appendChild(option);
                        });
                    }
                } catch (error) {
                    console.error('Error loading dropdown data:', error);
                    this.showMessage('Error loading dropdown data', 'error');
                }
            }

            async onZoneChange() {
                const zoneId = this.zoneSelect.value;

                // Reset dependent dropdowns first
                this.resetDependentDropdowns('source');
                this.resetDependentDropdowns('dest');

                if (!zoneId) {
                    // If no zone selected, keep station dropdowns disabled
                    return;
                }

                // Show loading state
                this.sourceStationSelect.style.opacity = '0.7';
                this.destStationSelect.style.opacity = '0.7';

                try {
                    const response = await this.makeRequest('get_stations_by_zone', { zone_id: zoneId });

                    if (response.success && response.data.length > 0) {
                        // Populate both source and destination station dropdowns
                        this.populateStationDropdown(this.sourceStationSelect, response.data);
                        this.populateStationDropdown(this.destStationSelect, response.data);

                        // CRITICAL: Enable the dropdowns after populating
                        this.sourceStationSelect.disabled = false;
                        this.destStationSelect.disabled = false;

                        console.log('Stations loaded and dropdowns enabled');
                    } else {
                        // No stations found for this zone
                        this.showMessage('No stations found for the selected zone', 'warning');
                    }
                } catch (error) {
                    console.error('Error loading stations:', error);
                    this.showMessage('Error loading stations', 'error');
                } finally {
                    this.sourceStationSelect.style.opacity = '1';
                    this.destStationSelect.style.opacity = '1';
                }
            }

            async onSourceStationChange() {
                const stationId = this.sourceStationSelect.value;

                // Reset dependent dropdown
                this.sourceFmsSelect.innerHTML = '<option value="">Select FMS...</option>';
                this.sourceFmsSelect.disabled = true;

                if (!stationId) {
                    return;
                }

                // Show loading state
                this.sourceFmsSelect.style.opacity = '0.7';

                try {
                    const response = await this.makeRequest('get_fms_by_station', { station_id: stationId });

                    if (response.success && response.data.length > 0) {
                        this.populateFmsDropdown(this.sourceFmsSelect, response.data);
                        this.sourceFmsSelect.disabled = false;
                        console.log('Source FMS loaded and dropdown enabled');
                    } else {
                        this.showMessage('No FMS found for the selected station', 'warning');
                    }
                } catch (error) {
                    console.error('Error loading source FMS:', error);
                    this.showMessage('Error loading source FMS', 'error');
                } finally {
                    this.sourceFmsSelect.style.opacity = '1';
                }
            }

            async onDestStationChange() {
                const stationId = this.destStationSelect.value;

                // Reset dependent dropdown
                this.destFmsSelect.innerHTML = '<option value="">Select FMS...</option>';
                this.destFmsSelect.disabled = true;

                if (!stationId) {
                    return;
                }

                // Show loading state
                this.destFmsSelect.style.opacity = '0.7';

                try {
                    const response = await this.makeRequest('get_fms_by_station', { station_id: stationId });

                    if (response.success && response.data.length > 0) {
                        this.populateFmsDropdown(this.destFmsSelect, response.data);
                        this.destFmsSelect.disabled = false;
                        console.log('Destination FMS loaded and dropdown enabled');
                    } else {
                        this.showMessage('No FMS found for the selected station', 'warning');
                    }
                } catch (error) {
                    console.error('Error loading destination FMS:', error);
                    this.showMessage('Error loading destination FMS', 'error');
                } finally {
                    this.destFmsSelect.style.opacity = '1';
                }
            }

            populateStationDropdown(dropdown, stations) {
                dropdown.innerHTML = '<option value="">Select Station...</option>';
                stations.forEach(station => {
                    const option = document.createElement('option');
                    option.value = station.station_id;
                    option.textContent = station.station_name;
                    dropdown.appendChild(option);
                });
            }

            populateFmsDropdown(dropdown, fmsList) {
                dropdown.innerHTML = '<option value="">Select FMS...</option>';
                fmsList.forEach(fms => {
                    const option = document.createElement('option');
                    option.value = fms.fms_id;
                    option.textContent = fms.fms_code;
                    dropdown.appendChild(option);
                });
            }

            resetDependentDropdowns(type) {
                if (type === 'source') {
                    this.sourceStationSelect.innerHTML = '<option value="">Select Station...</option>';
                    this.sourceStationSelect.disabled = true;
                    this.sourceFmsSelect.innerHTML = '<option value="">Select FMS...</option>';
                    this.sourceFmsSelect.disabled = true;
                } else if (type === 'dest') {
                    this.destStationSelect.innerHTML = '<option value="">Select Station...</option>';
                    this.destStationSelect.disabled = true;
                    this.destFmsSelect.innerHTML = '<option value="">Select FMS...</option>';
                    this.destFmsSelect.disabled = true;
                }
            }

            async loadRecords() {
                try {
                    const response = await this.makeRequest('get_records');
                    if (response.success) {
                        this.populateRecordSelect(response.data);
                    }
                } catch (error) {
                    this.showMessage('Error loading records: ' + error.message, 'error');
                }
            }

            populateRecordSelect(records) {
                this.recordSelect.innerHTML = '<option value="">Choose a cable...</option>';
                records.forEach(record => {
                    const option = document.createElement('option');
                    option.value = record.cable_detail_id;
                    option.textContent = `${record.cable_detail_id} - ${record.cable_short_code || 'N/A'}`;
                    this.recordSelect.appendChild(option);
                });
            }

            async loadSelectedRecord() {
                const selectedId = this.recordSelect.value;
                if (!selectedId) {
                    this.clearForm();
                    this.disableForm();
                    return;
                }

                try {
                    const response = await this.makeRequest('get_record', { cable_detail_id: selectedId });
                    if (response.success) {
                        this.populateForm(response.data);
                        this.currentRecord = response.data;

                        if (this.currentMode === 'edit') {
                            this.enableForm();
                            this.showMessage('Record loaded. Make changes and click SAVE.', 'info');
                        } else if (this.currentMode === 'delete') {
                            this.disableForm();
                            this.saveBtn.disabled = false;
                            this.showMessage('Record loaded. Click SAVE to deactivate this record.', 'warning');
                        }
                    }
                } catch (error) {
                    this.showMessage('Error loading record: ' + error.message, 'error');
                }
            }

            populateForm(data) {
                // Set Cable Detail ID
                document.getElementById('cable_detail_id').value = data.cable_detail_id || '';

                // Set Cable Details
                document.getElementById('cable_short_code').value = data.cable_short_code || '';
                document.getElementById('cable_actual_length').value = data.cable_actual_length || '';
                document.getElementById('cable_strength').value = data.cable_strength || '';
                document.getElementById('cable_type').value = data.cable_type || '';
                document.getElementById('cable_fibre_type').value = data.cable_fibre_type || '';
                document.getElementById('cable_gis_id').value = data.cable_gis_id || '';

                // Set hidden fields
                document.getElementById('cable_colour').value = data.cable_colour || '';
                document.getElementById('cable_description').value = data.cable_description || '';
                document.getElementById('cable_make').value = data.cable_make || '';
                document.getElementById('cost_per_unit').value = data.cable_cost_per_unit || '';
                document.getElementById('data_mod_act').value = data.data_mod_act || '';
                document.getElementById('data_mod_by').value = data.data_mod_by || '';
                document.getElementById('data_mod_on').value = data.data_mod_on || '';

                // Handle cascading dropdowns for editing
                this.handleEditModeDropdowns(data);

                // Set Entry Done by and Entry Done on
                document.getElementById('entry_done_by').value = data.entry_done_by || data.data_mod_by || '';
                document.getElementById('entry_done_on').value = data.entry_done_on || data.data_mod_on || '';

                this.isFormDirty = false;
            }

            async handleEditModeDropdowns(data) {
                // For edit mode, we need to populate the cascading dropdowns with existing data

                // First, select the zone
                if (data.src_zone_id) {
                    this.zoneSelect.value = data.src_zone_id;

                    // Load stations for this zone
                    try {
                        const stationsResponse = await this.makeRequest('get_stations_by_zone', { zone_id: data.src_zone_id });
                        if (stationsResponse.success) {
                            this.populateStationDropdown(this.sourceStationSelect, stationsResponse.data);
                            this.populateStationDropdown(this.destStationSelect, stationsResponse.data);
                            this.sourceStationSelect.disabled = false;
                            this.destStationSelect.disabled = false;
                        }
                    } catch (error) {
                        console.error('Error loading stations for edit:', error);
                    }
                }

                // Set source station and load FMS
                if (data.src_station_id) {
                    this.sourceStationSelect.value = data.src_station_id;

                    try {
                        const fmsResponse = await this.makeRequest('get_fms_by_station', { station_id: data.src_station_id });
                        if (fmsResponse.success) {
                            this.populateFmsDropdown(this.sourceFmsSelect, fmsResponse.data);
                            this.sourceFmsSelect.disabled = false;
                        }
                    } catch (error) {
                        console.error('Error loading source FMS for edit:', error);
                    }
                }

                // Set destination station and load FMS
                if (data.dest_station_id) {
                    this.destStationSelect.value = data.dest_station_id;

                    try {
                        const fmsResponse = await this.makeRequest('get_fms_by_station', { station_id: data.dest_station_id });
                        if (fmsResponse.success) {
                            this.populateFmsDropdown(this.destFmsSelect, fmsResponse.data);
                            this.destFmsSelect.disabled = false;
                        }
                    } catch (error) {
                        console.error('Error loading destination FMS for edit:', error);
                    }
                }

                // Set FMS values
                if (data.source_fms) {
                    this.sourceFmsSelect.value = data.source_fms;
                }
                if (data.destination_fms) {
                    this.destFmsSelect.value = data.destination_fms;
                }
            }

            clearForm() {
                // Clear all input fields
                const inputs = this.cableForm.querySelectorAll('input');
                inputs.forEach(input => input.value = '');

                // Reset all select elements to default
                const selects = this.cableForm.querySelectorAll('select');
                selects.forEach(select => {
                    select.selectedIndex = 0;
                    select.disabled = true;
                });

                // Keep zone enabled
                this.zoneSelect.disabled = false;

                this.isFormDirty = false;
                this.saveBtn.disabled = true;
            }

            enableForm() {
                // Enable zone dropdown
                this.zoneSelect.disabled = false;

                // Enable station and FMS dropdowns (they will be populated when zone is selected)
                this.sourceStationSelect.disabled = false;
                this.destStationSelect.disabled = false;
                this.sourceFmsSelect.disabled = false;
                this.destFmsSelect.disabled = false;

                // Enable text inputs
                const inputs = this.cableForm.querySelectorAll('input:not([readonly]):not(:disabled)');
                inputs.forEach(input => input.disabled = false);
            }

            disableForm() {
                // Disable all inputs
                const inputs = this.cableForm.querySelectorAll('input');
                inputs.forEach(input => input.disabled = true);

                // Disable all selects
                const selects = this.cableForm.querySelectorAll('select');
                selects.forEach(select => select.disabled = true);
            }

            async startAddMode() {
                this.stopAllBlinking();
                this.startBlinking(this.addBtn);
                this.currentMode = 'add';

                // Clear and setup form
                this.clearForm();

                // Hide selection section
                this.hideSelection();

                // Enable zone dropdown
                this.zoneSelect.disabled = false;

                // Reset dependent dropdowns to ensure they're disabled
                this.resetDependentDropdowns('source');
                this.resetDependentDropdowns('dest');

                try {
                    const response = await this.makeRequest('get_next_id');
                    if (response.success) {
                        document.getElementById('cable_detail_id').value = response.next_id;
                        document.getElementById('entry_done_by').value = '<?php echo $unaam; ?>';
                        document.getElementById('entry_done_on').value = new Date().toLocaleString();
                        document.getElementById('data_mod_by').value = '888888';
                        document.getElementById('data_mod_on').value = new Date().toLocaleString();

                        this.showMessage('Ready to add new cable record. Select Zone first, then fill in the details and click SAVE.', 'info');
                        this.saveBtn.disabled = false;
                    }
                } catch (error) {
                    this.showMessage('Error starting add mode: ' + error.message, 'error');
                }
            }

            startEditMode() {
                this.stopAllBlinking();
                this.startBlinking(this.editBtn);
                this.currentMode = 'edit';
                this.showSelection();
                this.showMessage('Select a cable record to edit.', 'info');
            }

            startDeleteMode() {
                this.stopAllBlinking();
                this.startBlinking(this.deleteBtn);
                this.currentMode = 'delete';
                this.showSelection();
                this.showMessage('Select a cable record to deactivate.', 'warning');
            }

            async saveRecord() {
                if (!this.currentMode) return;

                // Clear any existing validation errors first
                this.clearFieldErrors();

                // Validate form before saving
                const validation = this.validateForm();
                if (!validation.isValid) {
                    const errorList = validation.errors.join('\n');
                    alert(`Following fields are left blank or have invalid data!\n\n${errorList}\n\nData cannot be saved!`);

                    const errorHtml = `
                        <div class="error-summary">
                            <h4>Validation Errors Found</h4>
                            <div>Please correct the following issues:</div>
                            <ul style="margin: 10px 0 0 20px; padding: 0;">
                                ${validation.errors.map(error => `<li>${error}</li>`).join('')}
                            </ul>
                        </div>
                    `;
                    this.messageArea.innerHTML = errorHtml;

                    return;
                }

                const formData = this.getFormData();

                try {
                    const response = await this.makeRequest('save_record', {
                        ...formData,
                        mode: this.currentMode
                    });

                    if (response.success) {
                        this.stopAllBlinking();
                        this.showMessage(response.message, 'success');
                        this.resetForm();
                        this.loadRecords();
                    } else {
                        this.showMessage(response.message, 'error');
                    }
                } catch (error) {
                    this.showMessage('Error saving record: ' + error.message, 'error');
                }
            }

            getFormData() {
                const formData = {};

                // Get all input values
                const inputs = this.cableForm.querySelectorAll('input');
                inputs.forEach(input => {
                    formData[input.name] = input.value;
                });

                // Get all select values
                const selects = this.cableForm.querySelectorAll('select');
                selects.forEach(select => {
                    formData[select.name] = select.value;
                });

                return formData;
            }

            validateForm() {
                const errors = [];
                const fieldErrors = {};

                // REQUIRED fields
                const requiredFields = [
                    { id: 'zone_id', name: 'Zone' },
                    { id: 'source_station_id', name: 'Source Station' },
                    { id: 'source_fms', name: 'Source FMS' },
                    { id: 'dest_station_id', name: 'Destination Station' },
                    { id: 'destination_fms', name: 'Destination FMS' },
                    { id: 'cable_short_code', name: 'Cable Short Code' },
                    { id: 'cable_actual_length', name: 'Cable Actual Length' },
                    { id: 'cable_strength', name: 'Cable Strength' },
                    { id: 'cable_type', name: 'Cable Type' },
                    { id: 'cable_fibre_type', name: 'Cable Fibre Type' }
                ];

                // Validate REQUIRED fields
                requiredFields.forEach(field => {
                    const element = document.getElementById(field.id);
                    if (element) {
                        const value = element.value.trim();
                        if (value === '') {
                            errors.push(`• ${field.name} - Field is required and cannot be blank`);
                            fieldErrors[field.id] = 'Field is required and cannot be blank';
                        }
                    }
                });

                // Highlight fields with errors
                this.highlightFieldErrors(fieldErrors);

                return {
                    isValid: errors.length === 0,
                    errors: errors
                };
            }

            clearFieldErrors() {
                const inputs = this.cableForm.querySelectorAll('input, select');
                inputs.forEach(input => {
                    input.classList.remove('field-error');
                    const errorSpan = input.parentNode.querySelector('.validation-error-text');
                    if (errorSpan) {
                        errorSpan.remove();
                    }
                });
            }

            highlightFieldErrors(fieldErrors) {
                for (const [fieldName, errorMessage] of Object.entries(fieldErrors)) {
                    const input = document.getElementById(fieldName);
                    if (input) {
                        input.classList.add('field-error');

                        const errorSpan = document.createElement('span');
                        errorSpan.className = 'validation-error-text';
                        errorSpan.textContent = errorMessage;
                        input.parentNode.appendChild(errorSpan);
                    }
                }
            }

            resetForm() {
                this.currentMode = null;
                this.currentRecord = null;
                this.isFormDirty = false;
                this.clearForm();
                this.clearFieldErrors();
                this.disableForm();
                this.showSelection();
                this.recordSelect.value = '';
                this.stopAllBlinking();
            }

            startBlinking(button) {
                button.classList.add('btn-blinking');
            }

            stopAllBlinking() {
                this.addBtn.classList.remove('btn-blinking');
                this.editBtn.classList.remove('btn-blinking');
                this.deleteBtn.classList.remove('btn-blinking');
            }

            refreshForm() {
                this.stopAllBlinking();
                this.resetForm();
                this.showMessage('Form refreshed successfully.', 'info');
            }

            showSelection() {
                this.selectionSection.classList.remove('hidden');
            }

            hideSelection() {
                this.selectionSection.classList.add('hidden');
            }

            showMessage(message, type) {
                this.messageArea.innerHTML = `<div class="message ${type}">${message}</div>`;
                setTimeout(() => {
                    this.messageArea.innerHTML = '';
                }, 5000);
            }
        }

        // Initialize the form manager when page loads
        document.addEventListener('DOMContentLoaded', () => {
            new CableFormManagerV3();
        });
    </script>
</body>
</html>
