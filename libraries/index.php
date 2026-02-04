<?php 
require "phpqrcode/phpqrcode.php";
// créer un fichier
QRcode::png('123456', 'test.png');
// Afficher directement le qr code (dans le navigateur)
QRcode::png('123456');

 ?>