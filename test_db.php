<?php
$conn = new mysqli('localhost', 'root', '', 'mvc_budget');
$res = $conn->query('SELECT username, preferences FROM user');
while($row = $res->fetch_assoc()) {
    print_r($row);
}
