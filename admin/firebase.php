<?php
require '../vendor/autoload.php';

use Kreait\Firebase\Factory;

$serviceAccountPath = 'final-tikmool-c8ae4-6b2064d7f1af.json';

$firebase = (new Factory)
    ->withServiceAccount($serviceAccountPath)
    ->create();
