
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

// Success messages
if (isset($_GET['added'])) {
    $message = "Reminder added successfully!";
} elseif (isset($_GET['updated'])) {
    $message = "Reminder updated successfully!";
}

// Add reminder
if (isset($_POST['add_reminder'])) {

    $title = trim($_POST['title']);
    $description = trim($_POST['message']);
    $remind_at = $_POST['remind_at'];

    if ($title !== "" && $remind_at !== "") {

        $stmt = $conn->prepare(
            "INSERT INTO reminders (user_id, title, message, remind_at)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param("isss", $user_id, $title, $description, $remind_at);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: reminders.php?added=1");
            exit;
        } else {
            $message = "Unable to add reminder.";
        }

        $stmt->close();

    } else {
        $message = "Please enter a title and date/time.";
    }
}

// Update reminder
if (isset($_POST['update_reminder'])) {

    $id = (int)$_POST['id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['message']);
    $remind_at = $_POST['remind_at'];

    if ($title !== "" && $remind_at !== "") {

        $stmt = $conn->prepare(
            "UPDATE reminders
             SET title = ?, message = ?, remind_at = ?
             WHERE id = ? AND user_id = ?"
        );

        $stmt->bind_param(
            "sssii",
            $title,
            $description,
            $remind_at,
            $id,
            $user_id
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: reminders.php?updated=1");
            exit;
        } else {
            $message = "Unable to update reminder.";
        }

        $stmt->close();

    } else {
        $message = "Please enter a title and date/time.";
    }
}

// Mark reminder as read
if (isset($_GET['read'])) {

    $id = (int)$_GET['read'];

    $stmt = $conn->prepare(
        "UPDATE reminders SET is_read = 1
         WHERE id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: reminders.php");
    exit;
}

// Delete reminder
if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare(
        "DELETE FROM reminders WHERE id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: reminders.php");
    exit;
}

// Get reminder details for editing
$edit_reminder = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $edit_stmt = $conn->prepare(
        "SELECT * FROM reminders
         WHERE id = ? AND user_id = ?"
    );

    $edit_stmt->bind_param("ii", $id, $user_id);
    $edit_stmt->execute();

    $edit_result = $edit_stmt->get_result();
    $edit_reminder = $edit_result->fetch_assoc();

    $edit_stmt->close();
}

// Fetch reminders
$stmt = $conn->prepare(
    "SELECT * FROM reminders
     WHERE user_id = ?
     ORDER BY remind_at ASC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$reminders = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Reminders | Smart Student Planner</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #fff0f5, #f0eaff, #eaf5ff);
            min-height: 100vh;
            padding: 35px 20px;
            color: #51445f;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #c45d91;
            font-size: 32px;
            margin-bottom: 8px;
        }

        .header p {
            color: #82748e;
            font-size: 15px;
        }

        .card {
            background: rgba(255, 255, 255, 0.9);
            padding: 28px;
            border-radius: 18px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(150, 110, 160, 0.10);
        }

        .card h2 {
            color: #a65e9a;
            margin-bottom: 22px;
            font-size: 22px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #71617e;
        }

        input, textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid #ead6eb;
            border-radius: 10px;
            outline: none;
            font-size: 14px;
            background: #fffaff;
            color: #51445f;
        }

        input:focus, textarea:focus {
            border-color: #d28ac0;
            box-shadow: 0 0 5px rgba(210, 138, 192, 0.3);
        }

        textarea {
            resize: vertical;
            min-height: 90px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .add-btn {
            background: #d98bbd;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: 0.3s;
        }

        .add-btn:hover {
            background: #bd6da5;
            transform: translateY(-2px);
        }

        .cancel-btn {
            display: inline-block;
            background: #b9d9f5;
            color: #426b91;
            padding: 13px 22px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
        }

        .message {
            background: #ffe7ef;
            color: #a33c70;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 18px;
        }

        .reminder {
            border: 1px solid #f0e5f1;
            background: #fffaff;
            padding: 20px;
            margin-bottom: 16px;
            border-radius: 12px;
            transition: 0.3s;
        }

        .reminder:hover {
            background: #fff8fc;
            box-shadow: 0 3px 12px rgba(150, 110, 160, 0.08);
        }

        .reminder h3 {
            color: #a65e9a;
            font-size: 18px;
            margin-bottom: 10px;
        }

        .reminder p {
            color: #655a70;
            font-size: 14px;
            margin-bottom: 9px;
            line-height: 1.6;
        }

        .status {
            font-weight: 600;
        }

        .read {
            color: #479b78;
        }

        .unread {
            color: #d28a58;
        }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 14px;
        }

        .action-btn {
            display: inline-block;
            padding: 9px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.3s;
        }

        .read-btn {
            background: #d7f0e3;
            color: #438766;
        }

        .read-btn:hover {
            background: #bce4ce;
        }

        .edit-btn {
            background: #e9ddfa;
            color: #79569d;
        }

        .edit-btn:hover {
            background: #d9c6f1;
        }

        .delete-btn {
            background: #f7a5b5;
            color: white;
        }

        .delete-btn:hover {
            background: #e7839a;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #96889e;
        }

        .back-btn {
            display: inline-block;
            background: #b9d9f5;
            color: #426b91;
            padding: 12px 22px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
        }

        .back-btn:hover {
            background: #9fc9ed;
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 12px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }

            .card {
                padding: 20px;
            }

            .header h1 {
                font-size: 26px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>🔔 My Reminders</h1>
        <p>Never miss your important academic tasks and deadlines!</p>
    </div>

    <div class="card">

        <?php if ($edit_reminder) { ?>

            <h2>✏️ Edit Reminder</h2>

        <?php } else { ?>

            <h2>✨ Add New Reminder</h2>

        <?php } ?>

        <?php if ($message != "") { ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <?php if ($edit_reminder) { ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="id"
                    value="<?php echo (int)$edit_reminder['id']; ?>"
                >

                <div class="form-grid">

                    <div class="form-group">
                        <label>Reminder Title</label>

                        <input
                            type="text"
                            name="title"
                            value="<?php echo htmlspecialchars($edit_reminder['title']); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Reminder Date and Time</label>

                        <input
                            type="datetime-local"
                            name="remind_at"
                            value="<?php echo date('Y-m-d\TH:i', strtotime($edit_reminder['remind_at'])); ?>"
                            required
                        >
                    </div>

                    <div class="form-group full-width">
                        <label>Description</label>

                        <textarea
                            name="message"
                            placeholder="Enter reminder description"
                        ><?php echo htmlspecialchars($edit_reminder['message'] ?? ''); ?></textarea>
                    </div>

                    <div class="full-width actions">

                        <button
                            type="submit"
                            name="update_reminder"
                            class="add-btn"
                        >
                            Update Reminder
                        </button>

                        <a href="reminders.php" class="cancel-btn">
                            Cancel
                        </a>

                    </div>

                </div>

            </form>

        <?php } else { ?>

            <form method="POST">

                <div class="form-grid">

                    <div class="form-group">
                        <label>Reminder Title</label>

                        <input
                            type="text"
                            name="title"
                            placeholder="Enter reminder title"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Reminder Date and Time</label>

                        <input
                            type="datetime-local"
                            name="remind_at"
                            required
                        >
                    </div>

                    <div class="form-group full-width">
                        <label>Description</label>

                        <textarea
                            name="message"
                            placeholder="Enter reminder description"
                        ></textarea>
                    </div>

                    <div class="full-width">
                        <button
                            type="submit"
                            name="add_reminder"
                            class="add-btn"
                        >
                            + Add Reminder
                        </button>
                    </div>

                </div>

            </form>

        <?php } ?>

    </div>

    <div class="card">

        <h2>📝 Your Reminders</h2>

        <?php if ($reminders->num_rows > 0) { ?>

            <?php while ($row = $reminders->fetch_assoc()) { ?>

                <div class="reminder">

                    <h3>
                        <?php echo htmlspecialchars($row['title']); ?>
                    </h3>

                    <p>
                        <?php echo htmlspecialchars($row['message'] ?? ''); ?>
                    </p>

                    <p>
                        <strong>Date and Time:</strong>

                        <?php
                        echo date(
                            "d M Y, h:i A",
                            strtotime($row['remind_at'])
                        );
                        ?>
                    </p>

                    <p>
                        <strong>Status:</strong>

                        <?php if ($row['is_read']) { ?>

                            <span class="status read">Read</span>

                        <?php } else { ?>

                            <span class="status unread">Unread</span>

                        <?php } ?>
                    </p>

                    <div class="actions">

                        <a
                            href="reminders.php?edit=<?php echo (int)$row['id']; ?>"
                            class="action-btn edit-btn"
                        >
                            ✏️ Edit
                        </a>

                        <?php if (!$row['is_read']) { ?>

                            <a
                                href="reminders.php?read=<?php echo (int)$row['id']; ?>"
                                class="action-btn read-btn"
                            >
                                ✓ Mark as Read
                            </a>

                        <?php } ?>

                        <a
                            href="reminders.php?delete=<?php echo (int)$row['id']; ?>"
                            class="action-btn delete-btn"
                            onclick="return confirm('Are you sure you want to delete this reminder?');"
                        >
                            Delete
                        </a>

                    </div>

                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="empty">
                No reminders added yet. Add your first reminder!
            </div>

        <?php } ?>

    </div>

    <a href="dashboard.php" class="back-btn">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>

<?php
$stmt->close();
?>
