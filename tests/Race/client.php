<?php

// Tokens arrive over stdin, never via command-line arguments.
[$port, $token, $slot] = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$curl = curl_init("http://127.0.0.1:$port/api/bookings");
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer '.$token],
    CURLOPT_POSTFIELDS => json_encode(['slotId' => $slot]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_PROXY => '',
    CURLOPT_TIMEOUT => 65,
]);
curl_exec($curl);
echo curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
