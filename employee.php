<?php
$host = "localhost";
$user = "root";
$pass = "";

// CONNECT TO MYSQL
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// CREATE DATABASE IF NOT EXISTS
$conn->query("CREATE DATABASE IF NOT EXISTS employee_db");
$conn->select_db("employee_db");

// CREATE DEPARTMENT TABLE IF NOT EXISTS
$conn->query("CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dept_name VARCHAR(100) NOT NULL,
    dept_description TEXT
)");

// CREATE EMPLOYEES TABLE IF NOT EXISTS
$conn->query("CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    gender VARCHAR(20) NOT NULL,
    department_id INT,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
)");

// DEFAULT VALUES
$id = "";
$firstname = "";
$lastname = "";
$gender = "";
$department_id = "";
$edit_mode = false;
$search = "";

// DELETE
if (isset($_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    $conn->query("DELETE FROM employees WHERE id = $delete_id");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// EDIT
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $result_edit = $conn->query("SELECT * FROM employees WHERE id = $edit_id");

    if ($result_edit && $result_edit->num_rows > 0) {
        $row = $result_edit->fetch_assoc();
        $id = $row['id'];
        $firstname = $row['firstname'];
        $lastname = $row['lastname'];
        $gender = $row['gender'];
        $department_id = $row['department_id'];
        $edit_mode = true;
    }
}

// SAVE
if (isset($_POST['save'])) {
    $firstname = $conn->real_escape_string($_POST['firstname']);
    $lastname = $conn->real_escape_string($_POST['lastname']);
    $gender = $conn->real_escape_string($_POST['gender']);
    $department_id = $_POST['department_id'] != '' ? (int) $_POST['department_id'] : NULL;

    $conn->query("INSERT INTO employees (firstname, lastname, gender, department_id)
                  VALUES ('$firstname', '$lastname', '$gender', " . ($department_id ? $department_id : "NULL") . ")");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// UPDATE
if (isset($_POST['update'])) {
    $id = (int) $_POST['id'];
    $firstname = $conn->real_escape_string($_POST['firstname']);
    $lastname = $conn->real_escape_string($_POST['lastname']);
    $gender = $conn->real_escape_string($_POST['gender']);
    $department_id = $_POST['department_id'] != '' ? (int) $_POST['department_id'] : NULL;

    $conn->query("UPDATE employees 
                  SET firstname='$firstname',
                      lastname='$lastname',
                      gender='$gender',
                      department_id=" . ($department_id ? $department_id : "NULL") . "
                  WHERE id=$id");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// SEARCH - USING INNER JOIN
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $result = $conn->query("
        SELECT employees.*, departments.dept_name, departments.dept_description 
        FROM employees 
        INNER JOIN departments ON employees.department_id = departments.id 
        WHERE employees.firstname LIKE '%$search%' 
           OR employees.lastname LIKE '%$search%'
           OR departments.dept_name LIKE '%$search%'
        ORDER BY employees.id DESC
    ");
} else {
    // FETCH EMPLOYEES WITH DEPARTMENT INFO USING LEFT JOIN
    $result = $conn->query("
        SELECT employees.*, departments.dept_name, departments.dept_description 
        FROM employees 
        LEFT JOIN departments ON employees.department_id = departments.id 
        ORDER BY employees.id DESC
    ");
}

// FETCH DEPARTMENTS FOR DROPDOWN
$departments = $conn->query("SELECT id, dept_name FROM departments ORDER BY dept_name ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Employee System</title>
</head>
<body>

<h2>Employee Registration</h2>

<form method="POST">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">

    First Name:<br>
    <input type="text" name="firstname" required value="<?php echo htmlspecialchars($firstname); ?>"><br><br>

    Last Name:<br>
    <input type="text" name="lastname" required value="<?php echo htmlspecialchars($lastname); ?>"><br><br>

    Gender:<br>
    <select name="gender" required>
        <option value="">Select</option>
        <option value="Male" <?php if ($gender == "Male") echo "selected"; ?>>Male</option>
        <option value="Female" <?php if ($gender == "Female") echo "selected"; ?>>Female</option>
    </select><br><br>

    Department:<br>
    <select name="department_id">
        <option value="">Select Department</option>
        <?php
        if ($departments && $departments->num_rows > 0) {
            while ($dept = $departments->fetch_assoc()) {
                $selected = ($department_id == $dept['id']) ? "selected" : "";
                echo "<option value='" . $dept['id'] . "' $selected>" . htmlspecialchars($dept['dept_name']) . "</option>";
            }
        } else {
            echo "<option value=''>No departments available - Add departments first</option>";
        }
        ?>
    </select><br><br>

    <?php if ($edit_mode) { ?>
        <button type="submit" name="update">Update</button>
        <a href="<?php echo $_SERVER['PHP_SELF']; ?>">Cancel</a>
    <?php } else { ?>
        <button type="submit" name="save">Save</button>
    <?php } ?>
</form>

<hr>

<h2>Search Employee</h2>
<form method="GET">
    <input type="text" name="search" placeholder="Search by firstname, lastname or department name" value="<?php echo htmlspecialchars($search); ?>" size="50">
    <button type="submit">Search</button>
    <a href="<?php echo $_SERVER['PHP_SELF']; ?>">Reset</a>
</form>

<hr>

<h2>Employee List</h2>

<div style="max-height:400px; overflow-y:auto;">
    <table border="1" cellpadding="10" width="100%">
        <tr>
            <th>ID</th>
            <th>First Name</th>
            <th>Last Name</th>
            <th>Gender</th>
            <th>Department Name</th>
            <th>Action</th>
        </tr>

        <?php
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . htmlspecialchars($row['firstname']) . "</td>";
                echo "<td>" . htmlspecialchars($row['lastname']) . "</td>";
                echo "<td>" . htmlspecialchars($row['gender']) . "</td>";
                echo "<td>" . htmlspecialchars($row['dept_name'] ?? 'No Department') . "</td>";
                echo "<td>
                        <a href='?edit=" . $row['id'] . "'>Update</a> |
                        <a href='?delete=" . $row['id'] . "' onclick=\"return confirm('Are you sure you want to delete this employee?')\">Delete</a>
                       </td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='6'>No employees found</td><td";
        }
        ?>
    </table>
</div>

<br>
<a href="index.html">Back to Main Menu</a>

</body>
</html>