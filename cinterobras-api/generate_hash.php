<?php
// La contraseña que queremos usar
$password = 'Admin12345';

// Generamos el hash usando la función de PHP en tu servidor
$hash = password_hash($password, PASSWORD_DEFAULT);

// Mostramos el resultado
echo "Contraseña: " . $password . "<br>";
echo "Hash generado para la base de datos:<br>";
echo "<strong>" . $hash . "</strong>";
?>