
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$message = "";
$message_type = "success";

$edit_id = 0;
$edit_data = [
    "title" => "",
    "subject" => "",
    "due_date" => ""
];

$upload_folder = __DIR__ . "/uploads/";

if (!is_dir($upload_folder)) {
    mkdir($upload_folder, 0755, true);
}

// Upload file helper
function uploadAssignmentFile($field, $upload_folder) {
    if (!isset($_FILES[$field]) ||
        $_FILES[$field]["error"] === UPLOAD_ERR_NO_FILE) {
        return ["success" => true, "name" => null, "path" => null];
    }

    $file = $_FILES[$field];
    $extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $allowed = ["pdf", "doc", "docx"];

    if ($file["error"] !== UPLOAD_ERR_OK) {
        return ["success" => false, "error" => "File upload failed."];
    }

    if (!in_array($extension, $allowed, true)) {
        return ["success" => false, "error" => "Only PDF, DOC and DOCX files are allowed."];
    }

    if ($file["size"] > 10 * 1024 * 1024) {
        return ["success" => false, "error" => "File size must be below 10 MB."];
    }

    $new_name = bin2hex(random_bytes(12)) . "." . $extension;
    $destination = $upload_folder . $new_name;

    if (!move_uploaded_file($file["tmp_name"], $destination)) {
        return ["success" => false, "error" => "Unable to save uploaded file."];
    }

    return [
        "success" => true,
        "name" => basename($file["name"]),
        "path" => "uploads/" . $new_name
    ];
}

// Delete stored file helper
function removeAssignmentFile($path) {
    if (!$path) {
        return;
    }

    $base = realpath(__DIR__ . "/uploads");
    $file = realpath(__DIR__ . "/" . $path);

    if ($base && $file &&
        strpos($file, $base . DIRECTORY_SEPARATOR) === 0 &&
        is_file($file)) {
        unlink($file);
    }
}

// Add assignment
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["add"])) {

    $title = trim($_POST["title"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $due_date = $_POST["due_date"] ?? "";

    if ($title === "" || $due_date === "") {
        $message = "Please enter assignment title and due date.";
        $message_type = "error";
    } else {
        $upload = uploadAssignmentFile("assignment_file", $upload_folder);

        if (!$upload["success"]) {
            $message = $upload["error"];
            $message_type = "error";
        } else {
            $file_name = $upload["name"];
            $file_path = $upload["path"];

            $stmt = $conn->prepare(
                "INSERT INTO assignments
                (user_id, title, subject, due_date, status, file_name, file_path)
                VALUES (?, ?, ?, ?, 'Pending', ?, ?)"
            );

            $stmt->bind_param(
                "isssss",
                $user_id,
                $title,
                $subject,
                $due_date,
                $file_name,
                $file_path
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: assignments.php?added=1");
                exit;
            } else {
                removeAssignmentFile($file_path);
                $message = "Unable to add assignment.";
                $message_type = "error";
                $stmt->close();
            }
        }
    }
}

// Update assignment
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["update"])) {

    $id = (int)$_POST["id"];
    $title = trim($_POST["title"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $due_date = $_POST["due_date"] ?? "";

    if ($title === "" || $due_date === "") {
        $message = "Please enter assignment title and due date.";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare(
            "SELECT file_path FROM assignments
             WHERE id = ? AND user_id = ?"
        );
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        $old = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$old) {
            $message = "Assignment not found.";
            $message_type = "error";
        } else {
            $upload = uploadAssignmentFile("assignment_file", $upload_folder);

            if (!$upload["success"]) {
                $message = $upload["error"];
                $message_type = "error";
            } else {
                if ($upload["path"] !== null) {
                    $file_name = $upload["name"];
                    $file_path = $upload["path"];

                    $stmt = $conn->prepare(
                        "UPDATE assignments
                         SET title = ?, subject = ?, due_date = ?,
                             file_name = ?, file_path = ?
                         WHERE id = ? AND user_id = ?"
                    );

                    $stmt->bind_param(
                        "sssssii",
                        $title,
                        $subject,
                        $due_date,
                        $file_name,
                        $file_path,
                        $id,
                        $user_id
                    );
                } else {
                    $stmt = $conn->prepare(
                        "UPDATE assignments
                         SET title = ?, subject = ?, due_date = ?
                         WHERE id = ? AND user_id = ?"
                    );

                    $stmt->bind_param(
                        "sssii",
                        $title,
                        $subject,
                        $due_date,
                        $id,
                        $user_id
                    );
                }

                if ($stmt->execute()) {
                    $stmt->close();

                    if ($upload["path"] !== null) {
                        removeAssignmentFile($old["file_path"]);
                    }

                    header("Location: assignments.php?updated=1");
                    exit;
                } else {
                    if ($upload["path"] !== null) {
                        removeAssignmentFile($upload["path"]);
                    }

                    $message = "Unable to update assignment.";
                    $message_type = "error";
                    $stmt->close();
                }
            }
        }
    }
}

// Mark assignment completed
if (isset($_GET["complete"])) {
    $id = (int)$_GET["complete"];

    $stmt = $conn->prepare(
        "UPDATE assignments SET status = 'Completed'
         WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: assignments.php");
    exit;
}

// Delete assignment
if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];

    $stmt = $conn->prepare(
        "SELECT file_path FROM assignments
         WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $old = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare(
        "DELETE FROM assignments WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $stmt->close();

    if ($old) {
        removeAssignmentFile($old["file_path"]);
    }

    header("Location: assignments.php");
    exit;
}

// Load assignment for editing
if (isset($_GET["edit"])) {
    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT title, subject, due_date
         FROM assignments
         WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $edit_data = $result->fetch_assoc();
    } else {
        $edit_id = 0;
        $message = "Assignment not found.";
        $message_type = "error";
    }

    $stmt->close();
}

// Success messages
if (isset($_GET["added"])) {
    $message = "Assignment added successfully!";
}
if (isset($_GET["updated"])) {
    $message = "Assignment updated successfully!";
}

// Fetch assignments
$stmt = $conn->prepare(
    "SELECT id, title, subject, due_date, status, file_name, file_path
     FROM assignments
     WHERE user_id = ?
     ORDER BY due_date ASC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$assignments = $stmt->get_result();

// Today's date
$today = new DateTime("today");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Assignments</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    font-family: Arial, sans-serif;
    background: #fff7fb;
    color: #444;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h1 {
    color: #8064bb;
    margin-bottom: 8px;
}

.subtitle {
    color: #888;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 15px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(150, 120, 180, 0.10);
}

h2 {
    color: #8064bb;
    margin-top: 0;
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

label {
    margin-bottom: 8px;
    font-weight: bold;
    color: #666;
}

input {
    padding: 12px;
    border: 1px solid #e2d8ef;
    border-radius: 8px;
    font-size: 14px;
    width: 100%;
}

input:focus {
    outline: none;
    border-color: #a68bd3;
}

.full {
    grid-column: 1 / -1;
}

button, .btn {
    display: inline-block;
    border: none;
    padding: 10px 15px;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
    margin: 3px;
}

.primary {
    background: #a68bd3;
    color: white;
}

.edit {
    background: #e9ddfa;
    color: #7657a8;
}

.complete {
    background: #d9f2df;
    color: #287a42;
}

.delete {
    background: #ffe0e5;
    color: #c34b62;
}

.download {
    color: #8064bb;
    font-weight: bold;
    text-decoration: none;
}

.message {
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 20px;
    background: #e2f5e6;
    color: #287a42;
}

.error {
    background: #ffe4e8;
    color: #b8324b;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #f1eafb;
    color: #72569f;
    padding: 14px;
    text-align: left;
}

td {
    padding: 14px;
    border-bottom: 1px solid #eee8f4;
}

/* Assignment deadline row colours */
tr.overdue {
    background: #ffe3e6;
}

tr.due-soon {
    background: #fff4cf;
}

tr.completed-row {
    background: #e1f5e6;
}

tr.normal-pending {
    background: #e5f0ff;
}

/* Keep colours visible on hover */
tr.overdue:hover {
    background: #ffd5db;
}

tr.due-soon:hover {
    background: #ffedb5;
}

tr.completed-row:hover {
    background: #d1edd8;
}

tr.normal-pending:hover {
    background: #d5e7ff;
}

/* Status labels */
.status {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    background: #dceaff;
    color: #2860a0;
}

.status.done {
    background: #c9eed3;
    color: #287a42;
}

.status.overdue-label {
    background: #ffcbd2;
    color: #b4233b;
}

.status.soon-label {
    background: #ffe6a3;
    color: #8a5c00;
}

.legend {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin: 15px 0 20px;
}

.legend span {
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.legend-red {
    background: #ffe3e6;
    color: #b4233b;
}

.legend-yellow {
    background: #fff4cf;
    color: #8a5c00;
}

.legend-green {
    background: #e1f5e6;
    color: #287a42;
}

.legend-blue {
    background: #e5f0ff;
    color: #2860a0;
}

.empty {
    text-align: center;
    color: #999;
    padding: 25px;
}

@media(max-width: 650px) {
    body {
        padding: 15px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
    }
}
</style>
</head>

<body>

<div class="container">

    <h1>📝 My Assignments</h1>
    <p class="subtitle">Organize your assignments and keep track of deadlines.</p>

    <?php if ($message !== "") { ?>
        <div class="message <?php echo $message_type === 'error' ? 'error' : ''; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php } ?>

    <div class="card">

        <h2>
            <?php echo $edit_id ? "✏️ Edit Assignment" : "➕ Add New Assignment"; ?>
        </h2>

        <form method="POST" enctype="multipart/form-data">

            <?php if ($edit_id) { ?>
                <input type="hidden" name="id"
                       value="<?php echo $edit_id; ?>">
            <?php } ?>

            <div class="form-grid">

                <div class="form-group">
                    <label>Assignment Title *</label>
                    <input type="text" name="title"
                           value="<?php echo htmlspecialchars($edit_data["title"]); ?>"
                           placeholder="Enter assignment title" required>
                </div>

                <div class="form-group">
                    <label>Subject</label>
                    <input type="text" name="subject"
                           value="<?php echo htmlspecialchars($edit_data["subject"]); ?>"
                           placeholder="Enter subject">
                </div>

                <div class="form-group">
                    <label>Due Date *</label>
                    <input type="date" name="due_date"
                           value="<?php echo htmlspecialchars($edit_data["due_date"]); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Upload Assignment (PDF / DOC / DOCX)</label>
                    <input type="file" name="assignment_file"
                           accept=".pdf,.doc,.docx">
                </div>

                <div class="form-group full">
                    <button type="submit"
                            name="<?php echo $edit_id ? 'update' : 'add'; ?>"
                            class="primary">
                        <?php echo $edit_id ? "Update Assignment" : "Add Assignment"; ?>
                    </button>

                    <?php if ($edit_id) { ?>
                        <a href="assignments.php" class="btn edit">
                            Cancel
                        </a>
                    <?php } ?>
                </div>

            </div>
        </form>

        <p style="color:#999; font-size:12px;">
            Maximum file size: 10 MB.
        </p>

    </div>

    <div class="card">

        <h2>📚 Assignment List</h2>

        <div class="legend">
            <span class="legend-red">🔴 Overdue</span>
            <span class="legend-yellow">🟡 Due Soon</span>
            <span class="legend-green">🟢 Completed</span>
            <span class="legend-blue">🔵 Pending</span>
        </div>

        <div class="table-wrap">

            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Subject</th>
                        <th>Due Date</th>
                        <th>File</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($assignments->num_rows > 0) { ?>

                    <?php while ($row = $assignments->fetch_assoc()) {

                        $due_date = new DateTime($row["due_date"]);
                        $days_remaining = (int)$today->diff($due_date)->format("%r%a");

                        if ($row["status"] === "Completed") {
                            $row_class = "completed-row";
                            $status_class = "done";
                            $status_text = "Completed";

                        } elseif ($days_remaining < 0) {
                            $row_class = "overdue";
                            $status_class = "overdue-label";
                            $status_text = "Overdue";

                        } elseif ($days_remaining <= 3) {
                            $row_class = "due-soon";
                            $status_class = "soon-label";
                            $status_text = "Due Soon";

                        } else {
                            $row_class = "normal-pending";
                            $status_class = "";
                            $status_text = "Pending";
                        }
                    ?>

                        <tr class="<?php echo $row_class; ?>">

                            <td>
                                <?php echo htmlspecialchars($row["title"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["subject"]); ?>
                            </td>

                            <td>
                                <?php echo date("d M Y", strtotime($row["due_date"])); ?>
                            </td>

                            <td>
                                <?php if (!empty($row["file_path"]) && !empty($row["file_name"])) { ?>

                                    <a class="download"
                                       href="<?php echo htmlspecialchars($row["file_path"], ENT_QUOTES); ?>"
                                       download="<?php echo htmlspecialchars($row["file_name"], ENT_QUOTES); ?>">
                                        ⬇ Download
                                    </a>

                                <?php } else { ?>

                                    <span style="color:#999;">No file</span>

                                <?php } ?>
                            </td>

                            <td>
                                <span class="status <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>

                                <?php if ($row["status"] !== "Completed" && $days_remaining >= 0) { ?>
                                    <br>
                                    <small style="color:#777;">
                                        <?php
                                        echo $days_remaining === 0
                                            ? "Due today"
                                            : $days_remaining . " days left";
                                        ?>
                                    </small>
                                <?php } ?>
                            </td>

                            <td>

                                <a class="btn edit"
                                   href="assignments.php?edit=<?php echo $row["id"]; ?>">
                                    Edit
                                </a>

                                <?php if ($row["status"] !== "Completed") { ?>
                                    <a class="btn complete"
                                       href="assignments.php?complete=<?php echo $row["id"]; ?>"
                                       onclick="return confirm('Mark this assignment as completed?');">
                                        Complete
                                    </a>
                                <?php } ?>

                                <a class="btn delete"
                                   href="assignments.php?delete=<?php echo $row["id"]; ?>"
                                   onclick="return confirm('Are you sure you want to delete this assignment?');">
                                    Delete
                                </a>

                            </td>
                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No assignments added yet.
                        </td>
                    </tr>

                <?php } ?>

                </tbody>
            </table>

        </div>

    </div>

    <a href="dashboard.php" class="btn edit">← Back to Dashboard</a>

</div>

</body>
</html>

<?php
$stmt->close();
?>
