<?php
// Crear una imagen simple para probar
$width = 200;
$height = 50;

$image = imagecreatetruecolor($width, $height);
$white = imagecolorallocate($image, 255, 255, 255);
$black = imagecolorallocate($image, 0, 0, 0);

// Fondo blanco
imagefill($image, 0, 0, $white);

// Texto simple
$text = "LOGO DE PRUEBA";
imagestring($image, 5, 20, 15, $text, $black);

// Guardar
imagepng($image, 'images/logo_simple.png');
imagedestroy($image);

echo "Logo simple creado: images/logo_simple.png\n";
?>