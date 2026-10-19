<?php

// Published bank-specific format ranges:
// https://docs.xendit.co/docs/payout-coverage-indonesia
// CIMB Niaga: https://branchlessbanking.cimbniaga.co.id/?s=octoclicks
// Other banks use a permissive application format check (7–20 digits),
// which does not verify that an account exists or belongs to a recipient.
return [
    'BCA' => ['label' => 'BCA (Bank Central Asia)', 'min_digits' => 10, 'max_digits' => 10],
    'BRI' => ['label' => 'BRI (Bank Rakyat Indonesia)', 'min_digits' => 13, 'max_digits' => 17],
    'BNI' => ['label' => 'BNI (Bank Negara Indonesia)', 'min_digits' => 7, 'max_digits' => 11],
    'Mandiri' => ['label' => 'Bank Mandiri', 'min_digits' => 12, 'max_digits' => 17],
    'Permata' => ['label' => 'Bank Permata', 'min_digits' => 7, 'max_digits' => 16],
    'CIMB Niaga' => ['label' => 'CIMB Niaga', 'min_digits' => 12, 'max_digits' => 13],
    'BSI' => ['label' => 'BSI (Bank Syariah Indonesia)', 'min_digits' => 7, 'max_digits' => 20],
    'BTN' => ['label' => 'BTN (Bank Tabungan Negara)', 'min_digits' => 7, 'max_digits' => 20],
    'Danamon' => ['label' => 'Bank Danamon', 'min_digits' => 7, 'max_digits' => 20],
    'Maybank' => ['label' => 'Maybank Indonesia', 'min_digits' => 7, 'max_digits' => 20],
    'OCBC' => ['label' => 'OCBC', 'min_digits' => 7, 'max_digits' => 20],
    'Panin' => ['label' => 'Panin Bank', 'min_digits' => 7, 'max_digits' => 20],
    'Mega' => ['label' => 'Bank Mega', 'min_digits' => 7, 'max_digits' => 20],
    'Sinarmas' => ['label' => 'Bank Sinarmas', 'min_digits' => 7, 'max_digits' => 20],
    'BPD DIY' => ['label' => 'Bank BPD DIY', 'min_digits' => 7, 'max_digits' => 20],
    'Bank Jateng' => ['label' => 'Bank Jateng', 'min_digits' => 7, 'max_digits' => 20],
    'Bank Jatim' => ['label' => 'Bank Jatim', 'min_digits' => 7, 'max_digits' => 20],
    'Bank BJB' => ['label' => 'Bank BJB', 'min_digits' => 7, 'max_digits' => 20],
    'Bank DKI' => ['label' => 'Bank DKI', 'min_digits' => 7, 'max_digits' => 20],
    'Bank Jago' => ['label' => 'Bank Jago', 'min_digits' => 7, 'max_digits' => 20],
    'SeaBank' => ['label' => 'SeaBank Indonesia', 'min_digits' => 7, 'max_digits' => 20],
    'BCA Digital' => ['label' => 'BCA Digital (blu)', 'min_digits' => 7, 'max_digits' => 20],
];
