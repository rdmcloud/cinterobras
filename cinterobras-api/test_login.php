<?php
// test_login.php

// Las importaciones 'use' deben ir aquí, en el ámbito global.
require_once 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

echo "Paso 1: El script se está ejecutando.<br>";

// --- TEST 1: Verificar archivos requeridos ---
echo "Paso 2: Verificando archivos requeridos...<br>";
if (file_exists('db_connect.php')) {
    echo "✅ db_connect.php existe.<br>";
} else {
    echo "❌ ERROR: db_connect.php NO existe.<br>";
    exit();
}

if (file_exists('vendor/autoload.php')) {
    echo "✅ vendor/autoload.php existe.<br>";
} else {
    echo "❌ ERROR: vendor/autoload.php NO existe. ¿Instalaste la librería JWT con Composer?<br>";
    exit();
}

// --- TEST 2: Intentar incluir los archivos ---
echo "Paso 3: Intentando incluir archivos...<br>";
try {
    require_once 'db_connect.php';
    echo "✅ db_connect.php incluido correctamente.<br>";
} catch (Throwable $e) {
    echo "❌ ERROR al incluir db_connect.php: " . $e->getMessage() . "<br>";
    exit();
}

echo "✅ vendor/autoload.php incluido correctamente.<br>";

// --- TEST 3: Verificar la clase de JWT ---
echo "Paso 4: Verificando la clase JWT...<br>";
if (class_exists('Firebase\JWT\JWT')) {
    echo "✅ La clase JWT está disponible.<br>";
} else {
    echo "❌ ERROR: La clase JWT NO está disponible.<br>";
    exit();
}

// --- TEST 4: Verificar conexión a la base de datos ---
echo "Paso 5: Verificando conexión a la base de datos...<br>";
try {
    // $pdo debería estar definido en db_connect.php
    $stmt = $pdo->query("SELECT 1");
    echo "✅ Conexión a la base de datos exitosa.<br>";
} catch (Throwable $e) {
    echo "❌ ERROR de conexión a la base de datos: " . $e->getMessage() . "<br>";
    exit();
}

echo "<br><h2>🎉 Todos los tests pasaron. El problema está en otro lugar.</h2>";

?>