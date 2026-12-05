
<?php
session_start();

require_once "db.php";
require_once "email_helper.php";

$user_id = $_SESSION["user_id"] ?? 0;
$full_name = $_SESSION["full_name"] ?? "Student";

// Send logout notification to your notification Gmail
$notification_email = "varshithavarsha939@gmail.com";

$subject = "Logout Alert - Smart Student Academic Planner";

$body = "
    <h2>Goodbye " . htmlspecialchars($full_name) . "!</h2>
    <p>You have successfully logged out of your Smart Student Academic Planner.</p>
    <p><strong>Logout time:</strong> " . date("d-m-Y h:i:s A") . "</p>
    <p>Thank you for using Smart Student Academic Planner.</p>
    <br>
    <p>Regards,<br>Smart Student Academic Planner</p>
";

sendNotificationEmail(
    $notification_email,
    $full_name,
    $subject,
    $body
);

// Destroy session
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

header("Location: login.php");
exit;
?>
