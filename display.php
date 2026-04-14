<?php
$host = "localhost";
$user = "root";
$pass = "";

// CONNECT TO MYSQL
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// SELECT THE DATABASE
$conn->select_db("employee_db");

$search = "";

// CHECK IF SEARCH IS SET
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    // INNER JOIN with SEARCH
    $result = $conn->query("
        SELECT 
            employees.id,
            employees.firstname,
            employees.lastname,
            employees.gender,
            departments.id AS dept_id,
            departments.dept_name,
            departments.dept_description
        FROM employees 
        INNER JOIN departments ON employees.department_id = departments.id 
        WHERE employees.firstname LIKE '%$search%' 
           OR employees.lastname LIKE '%$search%'
           OR departments.dept_name LIKE '%$search%'
        ORDER BY employees.id ASC
    ");
} else {
    // INNER JOIN to show only employees with departments
    $result = $conn->query("
        SELECT 
            employees.id,
            employees.firstname,
            employees.lastname,
            employees.gender,
            departments.id AS dept_id,
            departments.dept_name,
            departments.dept_description
        FROM employees 
        INNER JOIN departments ON employees.department_id = departments.id 
        ORDER BY employees.id ASC
    ");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Complete Employee Report</title>
</head>
<body>

<h2>Complete Employee Report</h2>

<!-- Search Form -->
<form method="GET" style="margin-bottom: 20px;">
    <input type="text" name="search" placeholder="Search by firstname, lastname or department name" value="<?php echo htmlspecialchars($search); ?>" size="50">
    <button type="submit">Search</button>
    <a href="<?php echo $_SERVER['PHP_SELF']; ?>">Show All</a>
</form>

<div style="max-height:300px; overflow-y:auto;">
    <table border="1" cellpadding="10" width="100%">
        <tr>
            <th>ID</th>
            <th>First Name</th>
            <th>Last Name</th>
            <th>Gender</th>
            <th>Department Name</th>
            <th>Department Description</th>
        </tr>

        <?php
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . htmlspecialchars($row['firstname']) . "</td>";
                echo "<td>" . htmlspecialchars($row['lastname']) . "</td>";
                echo "<td>" . htmlspecialchars($row['gender']) . "</td>";
                echo "<td>" . htmlspecialchars($row['dept_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['dept_description']) . "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='6'>No records found. Make sure employees have assigned departments.</td><td";
        }
        ?>
    </table>
</div>

<br>
<a href="index.html">Back to Main Menu</a>

</body>
</html>