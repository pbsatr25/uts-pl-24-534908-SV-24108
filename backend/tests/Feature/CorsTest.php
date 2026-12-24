<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Temuan OWASP ZAP "Cross-Domain Misconfiguration": API tidak boleh lagi membalas
 * Access-Control-Allow-Origin: * untuk situs mana pun.
 */
class CorsTest extends TestCase
{
    public function test_origin_asing_tidak_diberi_izin_cors(): void
    {
        $response = $this->getJson('/api/tugas', ['Origin' => 'https://situs-jahat.example']);

        $response->assertStatus(401);

        // Bila hanya satu origin diizinkan, Laravel selalu mengirim origin itu. Browser lalu
        // menolak karena tidak sama dengan origin peminta. Yang penting: bukan "*" dan
        // bukan origin asing.
        $izin = $response->headers->get('Access-Control-Allow-Origin');
        $this->assertNotSame('*', $izin);
        $this->assertNotSame('https://situs-jahat.example', $izin);
    }

    public function test_origin_frontend_sendiri_tetap_diizinkan(): void
    {
        $originSendiri = rtrim(config('app.url'), '/');

        $response = $this->getJson('/api/tugas', ['Origin' => $originSendiri]);

        $response->assertStatus(401);
        $response->assertHeader('Access-Control-Allow-Origin', $originSendiri);
    }
}
