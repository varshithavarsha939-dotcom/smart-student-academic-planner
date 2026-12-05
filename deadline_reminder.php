
<?php

date_default_timezone_set("Asia/Kolkata");

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/email_helper.php";

// Send reminders one day before the assignment deadline
$tomorrow = date("Y-m-d", strtotime("+1 day"));

$notification_email = "varshithavarsha939@gmail.com";

// Find pending assignments due tomorrow whose email is not sent
$stmt = $conn->prepare(
    "SELECT a.id, a.title, a.subject, a.due_date, u.full_name
     FROM assignments a
     JOIN users u ON a.user_id = u.id
     WHERE a.due_date = ?
       AND a.status = 'Pending'
       AND a.deadline_email_sent = 0"
);

$stmt->bind_param("s", $tomorrow);
$stmt->execute();

$result = $stmt->get_result();

$sent_count = 0;

while ($row = $result->fetch_assoc()) {

    $title = htmlspecialchars($row["title"]);
    $subject_name = htmlspecialchars($row["subject"] ?? "");
    $name = htmlspecialchars($row["full_name"]);
    $due_date = date("d-m-Y", strtotime($row["due_date"]));

    $subject = "Assignment Deadline Reminder - Smart Student Planner";

    $body = "
        <h2>Hello $name!</h2>

        <p>This is a reminder that your assignment deadline is tomorrow.</p>

        <p><strong>Assignment:</strong> $title</p>
        <p><strong>Subject:</strong> $subject_name</p>
        <p><strong>Due Date:</strong> $due_date</p>

        <p>Please complete your assignment before the deadline.</p>

        <br>
        <p>Regards,<br>Smart Student Academic Planner</p>
    ";

    // Send email
    $email_sent = sendNotificationEmail(
        $notification_email,
        $row["full_name"],
        $subject,
        $body
    );

    // Mark email as sent only after successful delivery
    if ($email_sent) {

        $update = $conn->prepare(
            "UPDATE assignments
             SET deadline_email_sent = 1
             WHERE id = ?"
        );

        $update->bind_param("i", $row["id"]);
        $update->execute();
        $update->close();

        $sent_count++;
    }
}

$stmt->close();

echo "Deadline reminder check completed!<br>";
echo "Emails sent: " . $sent_count;

?>
