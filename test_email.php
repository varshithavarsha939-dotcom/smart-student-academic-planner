<?php
require_once "email_helper.php";

$result = sendNotificationEmail(
    "varshithavarsha939@gmail.com",
    "Varshitha",
    "Test Email - Smart Student Planner",
    "<h2>Hello Varshitha!</h2><p>Your Smart Student Planner email notification is working!</p>"
);

echo $result ? "Email sent successfully!" : "Email sending failed. Check Apache error log.";
?>