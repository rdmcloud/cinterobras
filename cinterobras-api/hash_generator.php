<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Generador de Hashes</title>
    <style>
        body { font-family: sans-serif; background-color: #f4f4f4; padding: 20px; }
        .container { background-color: white; padding: 20px; border-radius: 8px; max-width: 600px; margin: auto; }
        pre { background-color: #eee; padding: 15px; border-radius: 5px; word-wrap: break-word; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Hashes Generados</h2>
        <p>Copia y pega estos hashes en tu consulta SQL.</p>
        <pre>
<?php
    // Hash para 'Sanluis99!'
    echo "Ramiro Del Moral: " . password_hash('Sanluis99!', PASSWORD_DEFAULT) . "\n";

    // Hash para 'sup123'
    echo "Supervisor Cinterobras: " . password_hash('sup123', PASSWORD_DEFAULT) . "\n";

    // Hash para '123'
    echo "Usuario Inactivo: " . password_hash('123', PASSWORD_DEFAULT) . "\n";
?>
        </pre>
    </div>
</body>
</html>