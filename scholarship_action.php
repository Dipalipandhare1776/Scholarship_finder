<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/backend/db.php";
require_once __DIR__ . "/includes/security.php";
require_once __DIR__ . "/includes/matcher.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: scholarships.php");
    exit();
}

$redirect = safeLocalRedirect($_POST['redirect'] ?? 'scholarships.php', 'scholarships.php');

if (!verifyCsrf()) {
    setFlash('error', 'Invalid security token. Please try again.');
    header("Location: " . $redirect);
    exit();
}

$studentId = (int)$_SESSION['student_id'];
$scholarshipId = isset($_POST['scholarship_id']) ? (int)$_POST['scholarship_id'] : 0;
$action = trim((string)($_POST['action'] ?? ''));

if ($scholarshipId <= 0) {
    setFlash('error', 'Invalid scholarship selected.');
    header("Location: " . $redirect);
    exit();
}

// Verify scholarship exists
$existsStmt = $conn->prepare("SELECT id, scholarship_name FROM scholarships WHERE id = ?");
$existsStmt->bind_param("i", $scholarshipId);
$existsStmt->execute();
$scheme = $existsStmt->get_result()->fetch_assoc();
$existsStmt->close();

if (!$scheme) {
    setFlash('error', 'Scholarship not found.');
    header("Location: " . $redirect);
    exit();
}

if ($action === 'toggle_save') {
    $check = $conn->prepare("SELECT id FROM saved_scholarships WHERE student_id = ? AND scholarship_id = ?");
    $check->bind_param("ii", $studentId, $scholarshipId);
    $check->execute();
    $existing = $check->get_result()->fetch_assoc();
    $check->close();

    if ($existing) {
        $del = $conn->prepare("DELETE FROM saved_scholarships WHERE id = ?");
        $del->bind_param("i", $existing['id']);
        $del->execute();
        $del->close();
        setFlash('info', 'Removed "' . $scheme['scholarship_name'] . '" from Saved Scholarships.');
    } else {
        $ins = $conn->prepare("INSERT IGNORE INTO saved_scholarships (student_id, scholarship_id) VALUES (?, ?)");
        $ins->bind_param("ii", $studentId, $scholarshipId);
        $ins->execute();
        $ins->close();
        setFlash('success', 'Saved "' . $scheme['scholarship_name'] . '" to your bookmarks.');
    }
} elseif ($action === 'set_status') {
    $status = trim((string)($_POST['status'] ?? 'Interested'));
    $allowed = array_keys(getApplicationStatuses());

    if ($status === 'REMOVE') {
        $del = $conn->prepare("DELETE FROM applications WHERE student_id = ? AND scholarship_id = ?");
        $del->bind_param("ii", $studentId, $scholarshipId);
        $del->execute();
        $del->close();
        setFlash('info', 'Removed "' . $scheme['scholarship_name'] . '" from your application tracker.');
    } elseif (!in_array($status, $allowed, true)) {
        setFlash('error', 'Invalid application status.');
    } else {
        $check = $conn->prepare("SELECT id FROM applications WHERE student_id = ? AND scholarship_id = ? ORDER BY id DESC LIMIT 1");
        $check->bind_param("ii", $studentId, $scholarshipId);
        $check->execute();
        $existing = $check->get_result()->fetch_assoc();
        $check->close();

        if ($existing) {
            $upd = $conn->prepare("UPDATE applications SET status = ? WHERE id = ?");
            $upd->bind_param("si", $status, $existing['id']);
            $upd->execute();
            $upd->close();
            setFlash('success', 'Updated status for "' . $scheme['scholarship_name'] . '" to ' . $status . '.');
        } else {
            $ins = $conn->prepare("INSERT INTO applications (student_id, scholarship_id, status) VALUES (?, ?, ?)");
            $ins->bind_param("iis", $studentId, $scholarshipId, $status);
            $ins->execute();
            $ins->close();
            setFlash('success', 'Added "' . $scheme['scholarship_name'] . '" to your tracker (' . $status . ').');
        }
    }
} else {
    setFlash('error', 'Unknown action.');
}

header("Location: " . $redirect);
exit();
