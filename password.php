<?php
// Generate hashed password
$user_password = password_hash('userpass123', PASSWORD_DEFAULT);
$user = md5('userpass123');

// SQL statement for regular user
$sql_statements = "
INSERT INTO users (username, email, password, user_type) 
VALUES ('Sujan Gaha', 'sujan@user.com', '$user', 'user');
";

echo $user_password . '<br>';
echo $sql_statements;
?>