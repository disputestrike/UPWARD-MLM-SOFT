<?php
session_start();

// Generate a random mix of numbers and characters
$characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
$randomString = '';

for ($i = 0; $i < 6; $i++) { 
    $randomChar = $characters[rand(0, strlen($characters) - 1)];
    $randomString .= $randomChar;
}


$_SESSION['captcha_answer'] = $randomString;


$captchaText = " $randomString";
$font = 100;
$imageWidth = 120;
$imageHeight = 40;

$image = imagecreate($imageWidth, $imageHeight);
$bgColor = imagecolorallocate($image, 246, 228, 204);
$textColor = imagecolorallocate($image, 0, 0, 0);

imagestring($image, $font, 10, 12, $captchaText, $textColor);

header("Content-type: image/png");
imagepng($image);
imagedestroy($image);
?>
