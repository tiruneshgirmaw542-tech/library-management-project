<?php
require_once 'connection.php';

$sql = 'DESCRIBE admins';
$result = mysqli_query($conn, $sql);
echo 'Admins table structure:' . PHP_EOL;
while ($row = mysqli_fetch_assoc($result)) {
    echo $row['Field'] . ' - ' . $row['Type'] . PHP_EOL;
}

echo PHP_EOL . 'Admin users:' . PHP_EOL;
$sql = 'SELECT id, username FROM admins';
$result = mysqli_query($conn, $sql);
while ($row = mysqli_fetch_assoc($result)) {
    echo '- ' . $row['username'] . ' (ID: ' . $row['id'] . ')' . PHP_EOL;
}
?>