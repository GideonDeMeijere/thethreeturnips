<?php
// Kopieer dit bestand naar config/config.php en pas het aan.
// config/config.php staat NIET in Git.
return [
    // Map met alle inhoud en foto's. Bij voorkeur BUITEN de publieke webmap.
    'data_dir' => __DIR__ . '/../data',
    // Stel deze twee in met: php bin/set-password.php <gebruikersnaam>
    'admin_user' => '',
    'admin_password_hash' => '',
    // Volledig webadres zonder / aan het eind, bijv. https://www.thethreeturnips.nl
    'base_url' => 'http://localhost:8080',
    // Altijd doorsturen naar https (aanzetten op de live site).
    'force_https' => false,
];
