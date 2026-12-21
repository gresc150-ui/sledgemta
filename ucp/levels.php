<?php

function getCharacterLevel($playedMinutes) {
    if ($playedMinutes === null || $playedMinutes < 0) {
        return 1;
    }

    $hours = $playedMinutes / 60;
    $level = 1;

    $thresholds = [
        5 => 1, 10 => 2, 15 => 3, 20 => 4, 30 => 5, 40 => 6, 50 => 7, 60 => 8, 70 => 9, 90 => 10,
        110 => 11, 120 => 12, 140 => 13, 160 => 14, 190 => 15, 220 => 16, 250 => 17, 280 => 18, 310 => 19, 350 => 20,
        390 => 21, 430 => 22, 470 => 23, 500 => 24, 550 => 25, 600 => 26, 650 => 27, 700 => 28, 750 => 29, 800 => 30,
        850 => 31, 900 => 32, 950 => 33, 1000 => 34, 1050 => 35, 1100 => 36, 1150 => 37, 1200 => 38, 1250 => 39, 1350 => 40,
        1400 => 41, 1450 => 42, 1500 => 43, 1600 => 44, 1700 => 45, 1800 => 46, 1900 => 47, 2000 => 48, 2100 => 49, 2200 => 50,
        2300 => 51, 2400 => 52, 2500 => 53, 2600 => 54, 2700 => 55, 2800 => 56, 2900 => 57, 3000 => 58, 3100 => 59, 3200 => 60,
        3300 => 61, 3400 => 62, 3500 => 63, 3600 => 64, 3700 => 65, 3800 => 66, 3900 => 67, 4000 => 68, 4200 => 69, 4400 => 70,
        4600 => 71, 4800 => 72, 5000 => 73, 5500 => 74, 6000 => 75, 6500 => 76, 7000 => 77, 7500 => 78, 8500 => 79, 9500 => 80,
        10500 => 81, 11500 => 82, 12500 => 83, 13500 => 84, 14500 => 85, 15500 => 86, 16500 => 87, 17500 => 88, 18500 => 89, 19500 => 90,
        20500 => 91, 21500 => 92, 22500 => 93, 23500 => 94, 24500 => 95, 25500 => 96, 30000 => 97, 30001 => 98
    ];
    
    if ($hours < 5) return 1;
    if ($hours < 10) return 2;
    if ($hours < 15) return 3;
    if ($hours < 20) return 4;
    if ($hours < 30) return 5;
    if ($hours < 40) return 6;
    if ($hours < 50) return 7;
    if ($hours < 60) return 8;
    if ($hours < 70) return 9;
    if ($hours < 90) return 10;
    if ($hours < 110) return 11;
    if ($hours < 120) return 12;
    if ($hours < 140) return 13;
    if ($hours < 160) return 14;
    if ($hours < 190) return 15;
    if ($hours < 220) return 16;
    if ($hours < 250) return 17;
    if ($hours < 280) return 18;
    if ($hours < 310) return 19;
    if ($hours < 350) return 20;
    if ($hours < 390) return 21;
    if ($hours < 430) return 22;
    if ($hours < 470) return 23;
    if ($hours < 500) return 24;
    if ($hours < 550) return 25;
    if ($hours < 600) return 26;
    if ($hours < 650) return 27;
    if ($hours < 700) return 28;
    if ($hours < 750) return 29;
    if ($hours < 800) return 30;
    if ($hours < 850) return 31;
    if ($hours < 900) return 32;
    if ($hours < 950) return 33;
    if ($hours < 1000) return 34;
    if ($hours < 1050) return 35;
    if ($hours < 1100) return 36;
    if ($hours < 1150) return 37;
    if ($hours < 1200) return 38;
    if ($hours < 1250) return 39;
    if ($hours < 1350) return 41;
    if ($hours < 1400) return 42;
    if ($hours < 1450) return 43;
    if ($hours < 1500) return 44;
    if ($hours < 1600) return 45;
    if ($hours < 1700) return 46;
    if ($hours < 1800) return 47;
    if ($hours < 1900) return 48;
    if ($hours < 2000) return 49;
    if ($hours < 2100) return 50;
    if ($hours < 2200) return 51;
    if ($hours < 2300) return 52;
    if ($hours < 2400) return 53;
    if ($hours < 2500) return 54;
    if ($hours < 2600) return 55;
    if ($hours < 2700) return 56;
    if ($hours < 2800) return 57;
    if ($hours < 2900) return 58;
    if ($hours < 3000) return 59;
    if ($hours < 3100) return 60;
    if ($hours < 3200) return 61;
    if ($hours < 3300) return 62;
    if ($hours < 3400) return 63;
    if ($hours < 3500) return 64;
    if ($hours < 3600) return 65;
    if ($hours < 3700) return 66;
    if ($hours < 3800) return 67;
    if ($hours < 3900) return 68;
    if ($hours < 4000) return 69;
    if ($hours < 4200) return 70;
    if ($hours < 4400) return 71;
    if ($hours < 4600) return 72;
    if ($hours < 4800) return 73;
    if ($hours < 5000) return 74;
    if ($hours < 5500) return 75;
    if ($hours < 6000) return 76;
    if ($hours < 6500) return 77;
    if ($hours < 7000) return 78;
    if ($hours < 7500) return 79;
    if ($hours < 8500) return 80;
    if ($hours < 9500) return 81;
    if ($hours < 10500) return 82;
    if ($hours < 11500) return 83;
    if ($hours < 12500) return 84;
    if ($hours < 13500) return 85;
    if ($hours < 14500) return 86;
    if ($hours < 15500) return 87;
    if ($hours < 16500) return 88;
    if ($hours < 17500) return 89;
    if ($hours < 18500) return 90;
    if ($hours < 19500) return 91;
    if ($hours < 20500) return 92;
    if ($hours < 21500) return 93;
    if ($hours < 22500) return 94;
    if ($hours < 23500) return 95;
    if ($hours < 24500) return 96;
    if ($hours < 25500) return 97;
    if ($hours < 30000) return 98;
    
    return 99;
}
