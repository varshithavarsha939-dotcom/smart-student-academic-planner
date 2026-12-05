
<?php
session_start();
require_once "db.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['full_name'] ?? 'Student';
// Fetch logged-in student's profile details
$profile_stmt = $conn->prepare(
    "SELECT full_name, email FROM users WHERE id = ?"
);
$profile_stmt->bind_param("i", $user_id);
$profile_stmt->execute();

$profile_data = $profile_stmt->get_result()->fetch_assoc();
$profile_stmt->close();

if ($profile_data) {
    $name = $profile_data['full_name'];
}

$email = $profile_data['email'] ?? 'Email not available';

// Count assignments
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM assignments WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$assignment_count = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// ===== UPCOMING EXAM COUNTDOWN =====

$exam_stmt = $conn->prepare(
    "SELECT
        subject,
        exam_date,
        start_time,
        venue,
        DATEDIFF(exam_date, CURDATE()) AS days_left
     FROM examinations
     WHERE user_id = ?
       AND exam_date >= CURDATE()
     ORDER BY exam_date ASC, start_time ASC
     LIMIT 1"
);

$exam_stmt->bind_param("i", $user_id);
$exam_stmt->execute();

$upcoming_exam = $exam_stmt->get_result()->fetch_assoc();

$exam_stmt->close();


// Assignment Progress Chart Data

$stmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'Pending' AND due_date < CURDATE()
            THEN 1 ELSE 0 END) AS overdue
     FROM assignments
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$progress_data = $stmt->get_result()->fetch_assoc();

$progress_total = (int)($progress_data['total'] ?? 0);
$progress_completed = (int)($progress_data['completed'] ?? 0);
$progress_pending = (int)($progress_data['pending'] ?? 0);
$progress_overdue = (int)($progress_data['overdue'] ?? 0);

// Pending assignments excluding overdue
$progress_normal_pending = max(0, $progress_pending - $progress_overdue);

// Calculate chart percentages
if ($progress_total > 0) {

    $completed_angle = ($progress_completed / $progress_total) * 100;

    $pending_angle = (
        ($progress_completed + $progress_normal_pending)
        / $progress_total
    ) * 100;

    $overdue_angle = 100;

    $progress_percentage = round($completed_angle);

} else {

    $completed_angle = 0;
    $pending_angle = 0;
    $overdue_angle = 100;
    $progress_percentage = 0;

}

$stmt->close();


// Count examinations
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM examinations WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$exam_count = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Count activities
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM activities WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$activity_count = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Count reminders
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM reminders WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$reminder_count = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Fetch upcoming assignments
$stmt = $conn->prepare(
    "SELECT title, subject, due_date, status
     FROM assignments
     WHERE user_id = ? AND due_date >= CURDATE()
     ORDER BY due_date ASC LIMIT 5"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$upcoming_assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch upcoming examinations
$stmt = $conn->prepare(
    "SELECT subject, exam_date, start_time, venue
     FROM examinations
     WHERE user_id = ? AND exam_date >= CURDATE()
     ORDER BY exam_date ASC LIMIT 5"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$upcoming_exams = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch timetable
$stmt = $conn->prepare(
    "SELECT subject, class_day, start_time, end_time, room
     FROM timetable
     WHERE user_id = ?
     ORDER BY FIELD(class_day,
     'Monday','Tuesday','Wednesday','Thursday',
     'Friday','Saturday','Sunday'), start_time
     LIMIT 5"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$timetable_preview = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch upcoming activities
$stmt = $conn->prepare(
    "SELECT title, description, activity_date, start_time
     FROM activities
     WHERE user_id = ? AND activity_date >= CURDATE()
     ORDER BY activity_date ASC, start_time ASC
     LIMIT 5"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$upcoming_activities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch upcoming reminders
$stmt = $conn->prepare(
    "SELECT title, message, remind_at, is_read
     FROM reminders
     WHERE user_id = ? AND remind_at >= NOW()
     ORDER BY remind_at ASC
     LIMIT 5"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$upcoming_reminders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard | Smart Student Academic Planner</title>


<style>
:root {
    --forest: #10291f;
    --forest-light: #193b2d;
    --forest-card: #204735;
    --forest-hover: #2b5942;
    --saffron: #f2b544;
    --saffron-dark: #d99520;
    --cream: #fff2d6;
    --muted: #c2cdbf;
    --border: rgba(242,181,68,0.20);
    --red: #ef7770;
    --green: #8bc99b;
    --blue: #80c5d2;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Arial, sans-serif;
}

body {
    background: var(--forest);
    color: var(--cream);
}

/* SIDEBAR */

.sidebar {
    width: 255px;
    height: 100vh;
    background: #0b2118;
    color: var(--cream);
    position: fixed;
    top: 0;
    left: 0;
    padding: 28px 17px;
    display: flex;
    flex-direction: column;
    z-index: 10;
    border-right: 1px solid var(--border);
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 5px 10px 38px;
    font-size: 21px;
    font-weight: 800;
    color: var(--saffron);
}

.brand-icon {
    width: 42px;
    height: 42px;
    background: var(--saffron);
    color: var(--forest);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
}

.nav-title {
    color: #8fa998;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.7px;
    padding: 0 13px;
    margin-bottom: 14px;
}

.sidebar nav a {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 14px 13px;
    margin-bottom: 8px;
    border-radius: 10px;
    color: #d6e2d8;
    text-decoration: none;
    font-size: 14px;
    transition: 0.25s;
}

.sidebar nav a:hover,
.sidebar nav a.active {
    background: var(--saffron);
    color: #182a1c;
    font-weight: 700;
    transform: translateX(3px);
}

.nav-icon {
    font-size: 19px;
    width: 23px;
    text-align: center;
}

.logout {
    margin-top: auto;
    border-top: 1px solid var(--border);
    padding-top: 18px;
}

.logout a {
    display: block;
    color: #ffd6c8;
    text-decoration: none;
    padding: 13px;
    border-radius: 9px;
}

.logout a:hover {
    background: #58352b;
}

/* MAIN */

.main {
    margin-left: 255px;
    padding: 30px 35px;
    max-width: 1700px;
}

/* TOPBAR */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 27px;
    gap: 15px;
}

.topbar p {
    color: #a8bcae;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
}

.profile-menu {
    position: relative;
}

.profile-button {
    display: flex;
    align-items: center;
    gap: 10px;
    border: 1px solid var(--border);
    background: var(--forest-light);
    color: var(--cream);
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    padding: 8px 13px;
    border-radius: 12px;
}

.profile-button:hover {
    background: var(--forest-hover);
    border-color: var(--saffron);
}

.profile-icon {
    width: 39px;
    height: 39px;
    background: var(--saffron);
    color: var(--forest);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

.profile-dropdown {
    display: none;
    position: absolute;
    right: 0;
    top: 58px;
    width: 250px;
    background: #193b2d;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.35);
    z-index: 100;
}

.profile-dropdown.show {
    display: block;
}

.profile-dropdown h3 {
    color: var(--saffron);
    font-size: 17px;
    margin-bottom: 12px;
}

.profile-dropdown p {
    color: var(--cream);
    font-size: 12px;
    margin: 8px 0;
    overflow-wrap: anywhere;
}

.profile-dropdown a {
    display: block;
    margin-top: 15px;
    padding: 11px;
    background: #56362b;
    color: #ffd9c7;
    text-decoration: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
}

.profile-dropdown a:hover {
    background: #744331;
}

/* WELCOME */

.welcome {
    background: linear-gradient(115deg, #28563d, #173729 65%, #4b4328);
    padding: 38px;
    border-radius: 18px;
    margin-bottom: 28px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.18);
    border: 1px solid var(--border);
    position: relative;
    overflow: hidden;
}

.welcome::after {
    content: "✦";
    position: absolute;
    right: 45px;
    top: 10px;
    font-size: 110px;
    color: rgba(242,181,68,0.12);
}

.welcome h1 {
    font-size: 30px;
    color: var(--saffron);
    margin-bottom: 12px;
    position: relative;
    z-index: 1;
}

.welcome p {
    color: #e0e9dd;
    font-size: 14px;
    line-height: 1.8;
    position: relative;
    z-index: 1;
}

.welcome-date {
    display: inline-block;
    margin-top: 18px;
    background: var(--saffron);
    color: #25351e;
    padding: 10px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 800;
}

/* STAT CARDS */

.cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}

.stat-card {
    background: var(--forest-light);
    padding: 23px;
    border-radius: 15px;
    border: 1px solid var(--border);
    box-shadow: 0 6px 18px rgba(0,0,0,0.13);
    transition: 0.25s;
}

.stat-card:hover {
    transform: translateY(-5px);
    border-color: var(--saffron);
    box-shadow: 0 12px 25px rgba(0,0,0,0.22);
}

.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 19px;
}

.stat-top h3 {
    font-size: 13px;
    color: var(--muted);
    font-weight: 700;
}

.stat-icon {
    width: 44px;
    height: 44px;
    background: rgba(242,181,68,0.15);
    border: 1px solid var(--border);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
}

.number {
    font-size: 34px;
    color: var(--saffron);
    font-weight: 800;
}

/* GENERAL SECTIONS */

.section,
.exam-countdown-section,
.pomodoro-section {
    background: var(--forest-light);
    padding: 26px;
    border-radius: 16px;
    margin-bottom: 25px;
    border: 1px solid var(--border);
    box-shadow: 0 5px 18px rgba(0,0,0,0.12);
}

.section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 22px;
}

.section-header h2 {
    font-size: 19px;
    color: var(--saffron);
}

.view-link,
.section-footer {
    color: #f5c96e;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}

.view-link:hover,
.section-footer:hover {
    color: white;
    text-decoration: underline;
}

/* PROGRESS CHART */

.progress-layout {
    display: grid;
    grid-template-columns: 260px 1fr;
    align-items: center;
    gap: 35px;
    padding: 20px;
}

.progress-chart-section {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 18px;
}

.progress-chart {
    width: 210px;
    height: 210px;
    min-width: 210px;
    border-radius: 50%;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}

.progress-chart-center {
    width: 145px;
    height: 145px;
    border-radius: 50%;
    background: var(--forest);
    border: 2px solid var(--border);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    position: relative;
    z-index: 2;
}

.progress-percent {
    font-size: 32px;
    font-weight: 800;
    color: var(--saffron);
}

.progress-chart-center p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 5px;
}

.chart-legend {
    width: 100%;
    max-width: 240px;
    display: flex;
    flex-direction: column;
    gap: 11px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 13px;
    color: var(--cream);
}

.legend-item strong {
    margin-left: auto;
    color: var(--saffron);
}

.legend-dot {
    width: 12px;
    height: 12px;
    min-width: 12px;
    border-radius: 50%;
}

.progress-details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    width: 100%;
}

.progress-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    border-radius: 13px;
    border: 1px solid transparent;
    transition: 0.2s;
}

.progress-card:hover {
    transform: translateY(-3px);
}

.progress-card-icon {
    font-size: 27px;
}

.progress-card h3 {
    font-size: 25px;
    margin-bottom: 5px;
    font-weight: 800;
}

.progress-card p {
    font-size: 13px;
    font-weight: 700;
}

.total-card {
    background: #294b3c;
    border-color: #52745b;
    color: #c9e3cf;
}

.completed-card {
    background: #28543c;
    border-color: #65986d;
    color: #a8e5b0;
}

.pending-card {
    background: #594724;
    border-color: #a88436;
    color: #ffdb85;
}

.overdue-card {
    background: #592f2a;
    border-color: #a85c4c;
    color: #ffb2a4;
}

/* EXAM COUNTDOWN */

.exam-countdown-section {
    padding: 25px;
}

.exam-countdown-card {
    display: flex;
    align-items: center;
    gap: 22px;
    padding: 22px;
    background: #244b37;
    border-radius: 14px;
    border: 1px solid var(--border);
}

.exam-countdown-icon {
    font-size: 38px;
}

.exam-countdown-info {
    flex: 1;
}

.exam-countdown-info h3 {
    color: var(--saffron);
    font-size: 21px;
    margin-bottom: 12px;
}

.exam-countdown-info p {
    color: var(--cream);
    font-size: 14px;
    margin: 8px 0;
}

.exam-days-box {
    background: var(--saffron);
    color: #24351f;
    padding: 18px 25px;
    border-radius: 13px;
    text-align: center;
    min-width: 110px;
}

.exam-days-box h2 {
    font-size: 32px;
}

.exam-days-box p {
    font-size: 13px;
    margin-top: 5px;
}

.exam-days-box.exam-upcoming {
    background: #78bd82;
    color: #143522;
}

.exam-days-box.exam-prepare {
    background: #f1c65f;
    color: #493600;
}

.exam-days-box.exam-near {
    background: #ed9145;
    color: #34200e;
}

.exam-days-box.exam-today {
    background: #e76a60;
    color: #351412;
}

/* POMODORO */

.pomodoro-section {
    text-align: center;
}

.pomodoro-section h2 {
    color: var(--saffron);
    margin-bottom: 20px;
}

.pomodoro-timer {
    background: #0e2a1e;
    border: 1px solid var(--border);
    padding: 28px;
    border-radius: 15px;
}

#timer {
    font-size: 58px;
    color: var(--saffron);
    margin: 0;
    font-weight: 800;
}

#timer-mode {
    color: var(--muted);
    font-size: 16px;
    margin-top: 8px;
}

.pomodoro-buttons {
    margin-top: 20px;
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 12px;
}

.pomodoro-buttons button {
    background: var(--saffron);
    color: #1b2c1e;
    border: none;
    padding: 12px 25px;
    border-radius: 9px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 800;
    transition: 0.2s;
}

.pomodoro-buttons button:hover {
    background: #ffd274;
    transform: translateY(-2px);
}

/* QUICK LINKS */

.quick-links {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 13px;
}

.quick-links a {
    background: #244b37;
    padding: 21px 10px;
    text-align: center;
    border-radius: 12px;
    border: 1px solid var(--border);
    text-decoration: none;
    color: var(--cream);
    font-size: 13px;
    font-weight: 700;
    transition: 0.25s;
}

.quick-links a:hover {
    background: var(--saffron);
    color: #172b1d;
    transform: translateY(-4px);
}

.quick-links span {
    display: block;
    font-size: 26px;
    margin-bottom: 10px;
}

/* TABLE */

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 500px;
}

th {
    background: #2a543e;
    color: var(--saffron);
    text-align: left;
    padding: 15px;
    font-size: 12px;
    font-weight: 800;
}

td {
    padding: 15px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
    color: var(--cream);
}

td:first-child {
    color: var(--saffron);
    font-weight: 700;
}

tr:hover td {
    background: rgba(242,181,68,0.06);
}

tr:last-child td {
    border-bottom: none;
}

/* TWO COLUMN SECTIONS */

.content-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
    align-items: start;
}

/* PREVIEW ITEMS */

.item {
    background: #244b37;
    border: 1px solid var(--border);
    border-left: 4px solid var(--saffron);
    padding: 17px;
    margin-bottom: 13px;
    border-radius: 10px;
    transition: 0.2s;
}

.item:hover {
    background: #2b5942;
    transform: translateX(3px);
}

.item h3 {
    color: var(--saffron);
    font-size: 15px;
    margin-bottom: 10px;
}

.item p {
    color: #d2dfd3;
    font-size: 13px;
    margin-top: 7px;
    line-height: 1.6;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
}

.status.completed {
    background: #d8f3dc;
    color: #237a3b;
}

.status.pending {
    background: #fff0bd;
    color: #8a6200;
}

.empty {
    color: #a8bcae;
    font-size: 13px;
    padding: 13px 0;
}

.section-footer {
    display: inline-block;
    margin-top: 10px;
}

/* FOOTER */

.page-footer {
    text-align: center;
    color: #9cb09f;
    font-size: 12px;
    padding: 22px 0 7px;
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }

    .quick-links {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 750px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        padding: 17px;
    }

    .brand {
        padding: 5px 5px 20px;
    }

    .nav-title {
        display: none;
    }

    .sidebar nav {
        display: flex;
        overflow-x: auto;
        gap: 7px;
    }

    .sidebar nav a {
        white-space: nowrap;
        margin: 0;
        padding: 11px;
    }

    .logout {
        margin-top: 12px;
        padding-top: 10px;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .content-grid {
        grid-template-columns: 1fr;
    }

    .welcome h1 {
        font-size: 24px;
    }

    .progress-layout {
        grid-template-columns: 1fr;
        gap: 25px;
    }

    .progress-chart {
        width: 180px;
        height: 180px;
        min-width: 180px;
    }

    .progress-chart-center {
        width: 125px;
        height: 125px;
    }

    .exam-countdown-card {
        flex-wrap: wrap;
    }

    .exam-days-box {
        width: 100%;
    }
}

@media (max-width: 480px) {
    .cards {
        grid-template-columns: 1fr;
    }

    .quick-links {
        grid-template-columns: repeat(2, 1fr);
    }

    .progress-details {
        grid-template-columns: 1fr;
    }

    .welcome {
        padding: 25px;
    }

    .section,
    .exam-countdown-section,
    .pomodoro-section {
        padding: 18px;
    }

    .topbar {
        align-items: flex-start;
        flex-wrap: wrap;
    }
}

/* PASTEL DASHBOARD THEME */

:root {
    --forest: #e8eaff;
    --forest-light: #dce8fa;
    --forest-card: #ffffff;
    --forest-hover: #f4ddec;
    --saffron: #a58bd4;
    --saffron-dark: #8970bd;
    --cream: #343653;
    --muted: #747895;
    --border: #dedcf2;
    --red: #e88b9b;
    --green: #78b99a;
    --blue: #79b8df;
}

body {
    background: #edf3fc !important;
    color: #343653 !important;
}

.sidebar {
    background: #e4e9fb !important;
    border-right: 1px solid #d5daf0 !important;
}

.sidebar .brand,
.sidebar a {
    color: #454565 !important;
}

.sidebar a:hover,
.sidebar a.active {
    background: #d4c9f0 !important;
    color: #393451 !important;
}

.main-content {
    background: #edf3fc !important;
}

.topbar {
    background: #edf3fc !important;
    color: #454565 !important;
}

.welcome,
.welcome-banner,
.welcome-section {
    background: linear-gradient(120deg, #d9eaff, #f5ddec, #fbe8d8) !important;
    color: #454565 !important;
    border: 1px solid #dedcf2 !important;
}

.welcome h1,
.welcome-banner h1,
.welcome-section h1 {
    color: #65518e !important;
}

.stat-card,
.section,
.progress-section,
.exam-countdown-section,
.pomodoro-section,
.quick-link,
.content-card {
    background: #ffffff !important;
    color: #454565 !important;
    border: 1px solid #dedcf2 !important;
    box-shadow: 0 4px 14px rgba(120, 110, 160, 0.08) !important;
}

h1, h2, h3, h4,
.section-title {
    color: #65518e !important;
}

button,
.btn,
.primary-btn {
    background: #a58bd4 !important;
    color: #ffffff !important;
    border: none !important;
}

button:hover,
.btn:hover,
.primary-btn:hover {
    background: #8970bd !important;
}

table th {
    background: #e8e5f8 !important;
    color: #51466f !important;
}

table td {
    color: #454565 !important;
}

.progress-details > div,
.progress-card {
    background: #f0effb !important;
    color: #454565 !important;
}

input, select, textarea {
    background: #ffffff !important;
    color: #343653 !important;
    border: 1px solid #d8d3ee !important;
}

footer {
    color: #747895 !important;
}


/* REMOVE REMAINING DARK GREEN COLORS */

.exam-countdown-section > div,
.exam-countdown-section .countdown-card,
.exam-countdown-section .exam-card,
.exam-countdown-section .exam-countdown-card {
    background: linear-gradient(120deg, #dceaff, #f5ddec) !important;
    color: #454565 !important;
}

.exam-countdown-section h3,
.exam-countdown-section h2,
.exam-countdown-section p {
    color: #51466f !important;
}

.pomodoro-section > div,
.pomodoro-section .timer-display,
.pomodoro-section .pomodoro-timer,
.pomodoro-section .timer-box {
    background: linear-gradient(120deg, #e4e0fa, #dceeff) !important;
    color: #51466f !important;
}

.pomodoro-section h1,
.pomodoro-section h2,
.pomodoro-section p {
    color: #51466f !important;
}

.quick-link,
.quick-card,
.planner-card,
.planner-link {
    background: #f6e2ed !important;
    color: #51466f !important;
    border: 1px solid #e5d2ed !important;
}


/* PASTEL UPCOMING ASSIGNMENT & EXAM CARDS */

.content-grid .item {
    background: linear-gradient(135deg, #e4eaff, #f9e3ef) !important;
    color: #454565 !important;
    border: 1px solid #d9d3f0 !important;
    border-left: 5px solid #b49bdc !important;
    border-radius: 12px !important;
    box-shadow: 0 4px 12px rgba(150, 130, 190, 0.10) !important;
}

.content-grid .item h3 {
    color: #765a9f !important;
}

.content-grid .item p {
    color: #50516e !important;
}

.content-grid .item span {
    color: #50516e !important;
}

/* MY ACADEMIC PLANNER - PASTEL CARDS */

.quick-links a {
    background: linear-gradient(135deg, #dceaff, #f6ddeb) !important;
    color: #51466f !important;
    border: 1px solid #d8d3ee !important;
    border-radius: 14px !important;
    box-shadow: 0 4px 12px rgba(120, 110, 160, 0.10) !important;
}

.quick-links a:hover {
    background: linear-gradient(135deg, #d8d0f3, #f8dce8) !important;
    color: #51466f !important;
}

</style>
</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="brand">
        <div class="brand-icon">🎓</div>
        <span>Smart Planner</span>
    </div>

    <div class="nav-title">MAIN MENU</div>

    <nav>

        <a href="dashboard.php" class="active">
            <span class="nav-icon">⌂</span> Dashboard
        </a>

        <a href="timetable.php">
            <span class="nav-icon">▦</span> My Timetable
        </a>

        <a href="assignments.php">
            <span class="nav-icon">▤</span> Assignments
        </a>

        <a href="examinations.php">
            <span class="nav-icon">▣</span> Examinations
        </a>

        <a href="activities.php">
            <span class="nav-icon">◎</span> Activities
        </a>

        <a href="reminders.php">
            <span class="nav-icon">♧</span> Reminders
        </a>

    </nav>

    <div class="logout">
        <a href="logout.php">↪ &nbsp; Logout</a>
    </div>

</aside>


<!-- MAIN CONTENT -->

<main class="main">

    <!-- TOP BAR -->

    <div class="topbar">

        <p>MY ACADEMIC WORKSPACE &nbsp; / &nbsp; DASHBOARD</p>

        <div class="profile-menu">

    <button type="button"
            class="profile-button"
            onclick="toggleProfile(event)">

        <div class="profile-icon">👤</div>

        <?php echo htmlspecialchars($name); ?>

        <span>⌄</span>

    </button>

    <div class="profile-dropdown" id="profileDropdown">

        <h3>My Profile</h3>

        <p>
            Name:
            <?php echo htmlspecialchars($name); ?>
        </p>

        <p>
            Email:
            <?php echo htmlspecialchars($email); ?>
        </p>

        <a href="logout.php">↪ Logout</a>

    </div>

</div>

    </div>


    <!-- WELCOME BANNER -->

    <section class="welcome">

        <h1>
            Welcome back, <?php echo htmlspecialchars($name); ?>! 👋
        </h1>

        <p>
            Your academic journey, organized in one place.
            Stay focused and make every day productive.
        </p>

        <div class="welcome-date">
            📅 &nbsp; <?php echo date("l, d F Y"); ?>
        </div>

    </section>


    <!-- STATISTICS CARDS -->

    <div class="cards">

        <div class="stat-card">
            <div class="stat-top">
                <h3>Total Assignments</h3>
                <div class="stat-icon">📝</div>
            </div>
            <div class="number"><?php echo $assignment_count; ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <h3>Total Examinations</h3>
                <div class="stat-icon">📚</div>
            </div>
            <div class="number"><?php echo $exam_count; ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <h3>Total Activities</h3>
                <div class="stat-icon">🎯</div>
            </div>
            <div class="number"><?php echo $activity_count; ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <h3>Total Reminders</h3>
                <div class="stat-icon">🔔</div>
            </div>
            <div class="number"><?php echo $reminder_count; ?></div>
        </div>

    </div>


    <!-- ASSIGNMENT PROGRESS CHART -->

    <section class="section">
    
<section class="progress-section">

    <div class="section-header">
        <h2>📊 Assignment Progress</h2>
        <a href="assignments.php" class="view-link">
            View Assignments →
        </a>
    </div>

    <?php if ($progress_total > 0): ?>

    <div class="progress-layout">

        <!-- LEFT SIDE: DONUT CHART -->


<!-- ASSIGNMENT DONUT CHART -->
<div class="progress-chart-section">

    <div class="progress-chart"
        style="background: conic-gradient(
            #36a269 0% <?php echo $completed_angle; ?>%,
            #7774b5 <?php echo $completed_angle; ?>% <?php echo $pending_angle; ?>%,
            #e58b8b <?php echo $pending_angle; ?>% 100%
        );">

        <div class="progress-chart-center">
            <div class="progress-percent">
                <?php echo $progress_percentage; ?>%
            </div>
            <p>Completed</p>
        </div>

    </div>

    <div class="chart-legend">

        <div class="legend-item">
            <span class="legend-dot" style="background:#36a269;"></span>
            <span>Completed</span>
            <strong><?php echo $progress_completed; ?></strong>
        </div>

        <div class="legend-item">
            <span class="legend-dot" style="background:#79b8df;"></span>
            <span>Pending</span>
            <strong><?php echo $progress_normal_pending; ?></strong>
        </div>

        <div class="legend-item">
            <span class="legend-dot" style="background:#e58b8b;"></span>
            <span>Overdue</span>
            <strong><?php echo $progress_overdue; ?></strong>
        </div>

    </div>

</div>



<!-- RIGHT SIDE: COLOURFUL ASSIGNMENT CARDS -->
<div class="progress-details">

    <div class="progress-card total-card">
        <span class="progress-card-icon">📝</span>
        <div>
            <h3><?php echo $progress_total; ?></h3>
            <p>Total Assignments</p>
        </div>
    </div>

    <div class="progress-card completed-card">
        <span class="progress-card-icon">✅</span>
        <div>
            <h3><?php echo $progress_completed; ?></h3>
            <p>Completed</p>
        </div>
    </div>

    <div class="progress-card pending-card">
        <span class="progress-card-icon">⏳</span>
        <div>
            <h3><?php echo $progress_normal_pending; ?></h3>
            <p>Pending</p>
        </div>
    </div>

    <div class="progress-card overdue-card">
        <span class="progress-card-icon">⚠️</span>
        <div>
            <h3><?php echo $progress_overdue; ?></h3>
            <p>Overdue</p>
        </div>
    </div>

</div>


        

            

    <?php else: ?>

        <p class="empty">
            No assignments available. Add assignments to see your progress chart.
        </p>

    <?php endif; ?>

</section>

<!-- UPCOMING EXAM COUNTDOWN -->

<section class="exam-countdown-section">

    <div class="section-header">
        <h2>⏳ Exam Countdown</h2>
        <a href="examinations.php" class="view-link">
            View Exams →
        </a>
    </div>

    <?php if ($upcoming_exam): ?>

        <div class="exam-countdown-card">

            <div class="exam-countdown-icon">
                📚
            </div>

            <div class="exam-countdown-info">

                <h3>
                    <?php echo htmlspecialchars($upcoming_exam['subject']); ?>
                </h3>

                <p>
                    📅
                    <?php echo date('d M Y', strtotime($upcoming_exam['exam_date'])); ?>
                </p>

                <p>
                    🕒
                    <?php echo $upcoming_exam['start_time']
                        ? date('h:i A', strtotime($upcoming_exam['start_time']))
                        : 'Time not specified'; ?>
                </p>

                <p>
                    📍
                    <?php echo htmlspecialchars($upcoming_exam['venue'] ?: 'Venue not specified'); ?>
                </p>

            </div>

        
    <div class="exam-days-box
    <?php
        if ($upcoming_exam['days_left'] == 0) {
            echo 'exam-today';
        } elseif ($upcoming_exam['days_left'] <= 6) {
            echo 'exam-near';
        } elseif ($upcoming_exam['days_left'] <= 15) {
            echo 'exam-prepare';
        } else {
            echo 'exam-upcoming';
        }
    ?>">

                <?php if ($upcoming_exam['days_left'] == 0): ?>

                    <h2>TODAY!</h2>
                    <p>Exam Day</p>

                <?php else: ?>

                    <h2>
                        <?php echo (int)$upcoming_exam['days_left']; ?>
                    </h2>
                    <p>Days Left</p>

                <?php endif; ?>

            </div>

        </div>

    <?php else: ?>

        <p class="empty">
            No upcoming exams. Add an examination to see your countdown.
        </p>

    <?php endif; ?>

</section>
<!-- POMODORO STUDY TIMER -->

<section class="pomodoro-section">

    <h2>🍅 Pomodoro Study Timer</h2>

    <div class="pomodoro-timer">
        <h1 id="timer">25:00</h1>
        <p id="timer-mode">Study Time</p>
    </div>

    <div class="pomodoro-buttons">
        <button onclick="startTimer()">Start</button>
        <button onclick="pauseTimer()">Pause</button>
        <button onclick="resetTimer()">Reset</button>
    </div>

</section>
    <!-- QUICK ACCESS -->

    <section class="section">

        <div class="section-header">
            <h2>My Academic Planner</h2>
        </div>

        <div class="quick-links">

            <a href="timetable.php">
                <span>📅</span>
                My Timetable
            </a>

            <a href="assignments.php">
                <span>📝</span>
                Assignments
            </a>

            <a href="examinations.php">
                <span>📚</span>
                Examinations
            </a>

            <a href="activities.php">
                <span>🎯</span>
                Activities
            </a>

            <a href="reminders.php">
                <span>🔔</span>
                Reminders
            </a>

        </div>

    </section>


    <!-- TIMETABLE PREVIEW -->

    <section class="section">

        <div class="section-header">
            <h2>📅 My Timetable Preview</h2>
            <a href="timetable.php" class="view-link">View All →</a>
        </div>

        <?php if (count($timetable_preview) > 0): ?>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Day</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Room</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($timetable_preview as $row): ?>

                    <tr>
                        <td><?php echo htmlspecialchars($row['subject']); ?></td>
                        <td><?php echo htmlspecialchars($row['class_day']); ?></td>
                        <td><?php echo date("h:i A", strtotime($row['start_time'])); ?></td>
                        <td><?php echo date("h:i A", strtotime($row['end_time'])); ?></td>
                        <td><?php echo htmlspecialchars($row['room'] ?? 'Not specified'); ?></td>
                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <?php else: ?>

            <p class="empty">No timetable added yet.</p>

        <?php endif; ?>

    </section>


    <!-- UPCOMING ASSIGNMENTS AND EXAMINATIONS -->

    <div class="content-grid">

        <section class="section">

            <div class="section-header">
                <h2>📝 Upcoming Assignments</h2>
                <a href="assignments.php" class="view-link">View All →</a>
            </div>

            <?php if (count($upcoming_assignments) > 0): ?>

                <?php foreach ($upcoming_assignments as $row): ?>

                    <div class="item">

                        <h3><?php echo htmlspecialchars($row['title']); ?></h3>

                        <p>Subject: <?php echo htmlspecialchars($row['subject']); ?></p>

                        <p>Due Date: <?php echo date("d M Y", strtotime($row['due_date'])); ?></p>

                        <p>
                            Status:
                            <span class="status">
                                <?php echo htmlspecialchars($row['status']); ?>
                            </span>
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty">No upcoming assignments.</p>

            <?php endif; ?>

        </section>


        <section class="section">

            <div class="section-header">
                <h2>📚 Upcoming Examinations</h2>
                <a href="examinations.php" class="view-link">View All →</a>
            </div>

            <?php if (count($upcoming_exams) > 0): ?>

                <?php foreach ($upcoming_exams as $row): ?>

                    <div class="item">

                        <h3><?php echo htmlspecialchars($row['subject']); ?></h3>

                        <p>Exam Date: <?php echo date("d M Y", strtotime($row['exam_date'])); ?></p>

                        <p>
                            Time:
                            <?php
                            echo !empty($row['start_time'])
                                ? date("h:i A", strtotime($row['start_time']))
                                : "Not specified";
                            ?>
                        </p>

                        <p>
                            Venue:
                            <?php echo !empty($row['venue'])
                                ? htmlspecialchars($row['venue'])
                                : "Not specified"; ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty">No upcoming examinations.</p>

            <?php endif; ?>

        </section>

    </div>


    <!-- UPCOMING ACTIVITIES AND REMINDERS -->

    <div class="content-grid">

        <section class="section">

            <div class="section-header">
                <h2>🎯 Upcoming Activities</h2>
                <a href="activities.php" class="view-link">View All →</a>
            </div>

            <?php if (count($upcoming_activities) > 0): ?>

                <?php foreach ($upcoming_activities as $row): ?>

                    <div class="item">

                        <h3><?php echo htmlspecialchars($row['title']); ?></h3>

                        <p>
                            <?php echo htmlspecialchars($row['description'] ?? ''); ?>
                        </p>

                        <p>
                            Date:
                            <?php echo date("d M Y", strtotime($row['activity_date'])); ?>
                        </p>

                        <p>
                            Time:
                            <?php
                            echo !empty($row['start_time'])
                                ? date("h:i A", strtotime($row['start_time']))
                                : "Not specified";
                            ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty">No upcoming activities.</p>

            <?php endif; ?>

        </section>


        <section class="section">

            <div class="section-header">
                <h2>🔔 Upcoming Reminders</h2>
                <a href="reminders.php" class="view-link">View All →</a>
            </div>

            <?php if (count($upcoming_reminders) > 0): ?>

                <?php foreach ($upcoming_reminders as $row): ?>

                    <div class="item">

                        <h3><?php echo htmlspecialchars($row['title']); ?></h3>

                        <p>
                            <?php echo htmlspecialchars($row['message'] ?? ''); ?>
                        </p>

                        <p>
                            Reminder:
                            <?php echo date("d M Y, h:i A", strtotime($row['remind_at'])); ?>
                        </p>

                        <p>
                            Status:
                            <span class="status">
                                <?php echo $row['is_read'] ? "Read" : "Unread"; ?>
                            </span>
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty">No upcoming reminders.</p>

            <?php endif; ?>

        </section>

    </div>


    <!-- FOOTER -->

    <footer class="page-footer">
        © 2026 Smart Student Academic Planner | All Rights Reserved
    </footer>

</main>

<script>
// ===== POMODORO TIMER =====
// PROFILE DROPDOWN

function toggleProfile(event) {
    event.stopPropagation();

    document.getElementById("profileDropdown")
        .classList.toggle("show");
}

document.addEventListener("click", function(event) {
    const profileMenu = document.querySelector(".profile-menu");
    const dropdown = document.getElementById("profileDropdown");

    if (profileMenu && !profileMenu.contains(event.target)) {
        dropdown.classList.remove("show");
            }
});

let studyTime = 25 * 60;
let breakTime = 5 * 60;

let timeLeft = studyTime;
let isStudyMode = true;
let timerInterval = null;
let endTime = null;
let audioContext = null;

function updateTimerDisplay() {
    let minutes = Math.floor(timeLeft / 60);
    let seconds = timeLeft % 60;

    document.getElementById("timer").textContent =
        String(minutes).padStart(2, "0") + ":" +
        String(seconds).padStart(2, "0");

    document.getElementById("timer-mode").textContent =
        isStudyMode ? "📚 Study Time" : "☕ Break Time";
}

function playTimerSound() {
    try {
        audioContext = audioContext ||
            new (window.AudioContext || window.webkitAudioContext)();

        if (audioContext.state === "suspended") {
            audioContext.resume();
        }

        for (let i = 0; i < 3; i++) {
            let oscillator = audioContext.createOscillator();
            let gain = audioContext.createGain();

            oscillator.connect(gain);
            gain.connect(audioContext.destination);

            oscillator.frequency.value = 800;
            gain.gain.value = 0.2;

            let start = audioContext.currentTime + i * 0.4;

            oscillator.start(start);
            oscillator.stop(start + 0.2);
        }
    } catch (error) {
        console.log("Sound could not play.");
    }
}

function startTimer() {
    if (timerInterval !== null) return;

    audioContext = audioContext ||
        new (window.AudioContext || window.webkitAudioContext)();

    if (audioContext.state === "suspended") {
        audioContext.resume();
    }

    endTime = Date.now() + timeLeft * 1000;

    timerInterval = setInterval(function () {
        timeLeft = Math.max(
            0,
            Math.ceil((endTime - Date.now()) / 1000)
        );

        updateTimerDisplay();

        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            timerInterval = null;

            playTimerSound();

            if (isStudyMode) {
                alert("Study time completed! Take a 5-minute break.");
                isStudyMode = false;
                timeLeft = breakTime;
            } else {
                alert("Break time completed! Start studying again.");
                isStudyMode = true;
                timeLeft = studyTime;
            }

            updateTimerDisplay();
        }
    }, 250);
}

function pauseTimer() {
    if (timerInterval !== null) {
        clearInterval(timerInterval);
        timerInterval = null;

        timeLeft = Math.max(
            0,
            Math.ceil((endTime - Date.now()) / 1000)
        );

        updateTimerDisplay();
    }
}

function resetTimer() {
    clearInterval(timerInterval);
    timerInterval = null;

    isStudyMode = true;
    timeLeft = studyTime;
    endTime = null;

    updateTimerDisplay();
}

updateTimerDisplay();

</script>

 </body>
</html>

