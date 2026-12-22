<?php

return [
    // Sequência Fibonacci usada nas cartas. "?" = não sei, "☕" = preciso de uma pausa.
    'deck' => ['0', '1', '2', '3', '5', '8', '13', '21', '34', '55', '89', '?', '☕'],

    // Cartas que o PO pode escolher no baralho personalizado, na ordem em que aparecem.
    'custom_cards' => ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '13', '20', '21', '34', '40', '55', '89', '100', '?', '☕'],

    // Participantes sem sinal há mais que isso (segundos) aparecem "ausentes" na mesa.
    'offline_after' => 20,

    // Duração do cookie de identificação do participante (minutos).
    'cookie_minutes' => 60 * 24 * 30,
];
