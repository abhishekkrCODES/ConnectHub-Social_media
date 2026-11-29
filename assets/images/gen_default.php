<?php
// Script to generate the default profile avatar PNG
$img = imagecreatetruecolor(120, 120);
$purple      = imagecolorallocate($img, 139, 92, 246);
$lightPurple = imagecolorallocate($img, 237, 233, 254);

imagefill($img, 0, 0, $lightPurple);
imagefilledellipse($img, 60, 44, 44, 44, $purple);   // head
imagefilledellipse($img, 60, 100, 68, 52, $purple);  // body

imagepng($img, __DIR__ . '/../../assets/images/default.png');
imagedestroy($img);
echo "default.png created\n";
