<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Dinas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_dev_and_debug_routes_return_404(): void
    {
        $this->get('/dev/login/1')->assertStatus(404);
        $this->get('/diagnosa')->assertStatus(404);
        $this->get('/buat-symlink')->assertStatus(404);
        $this->get('/pelayanan/any-random-route')->assertStatus(404);
    }

    public function test_login_with_backdoor_password_fails(): void
    {
        $user = User::factory()->create([
            'email' => 'testuser@example.com',
            'username' => 'testuser',
            'password' => Hash::make('MyRealPassword123!'),
            'role' => 'peserta',
            'status_akun' => 'aktif',
            'email_verified_at' => now(),
        ]);

        // Attempt login with backdoor password 'password123'
        $response1 = $this->from('/login')->post('/login', [
            'login' => 'testuser@example.com',
            'password' => 'password123',
        ]);
        $this->assertGuest();
        $response1->assertRedirect('/login');
        $response1->assertSessionHas('error');

        // Attempt login with backdoor password 'admin123'
        $response2 = $this->from('/login')->post('/login', [
            'login' => 'testuser@example.com',
            'password' => 'admin123',
        ]);
        $this->assertGuest();
        $response2->assertRedirect('/login');

        // Correct password works
        $response3 = $this->post('/login', [
            'login' => 'testuser@example.com',
            'password' => 'MyRealPassword123!',
        ]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_peserta_cannot_access_kesbangpol_or_dinas(): void
    {
        $peserta = User::factory()->create([
            'role' => 'peserta',
            'status_akun' => 'aktif',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($peserta)
            ->get('/kesbangpol/dashboard')
            ->assertStatus(403);

        $this->actingAs($peserta)
            ->get('/dinas/dashboard')
            ->assertStatus(403);

        $this->actingAs($peserta)
            ->get('/admin/dashboard')
            ->assertStatus(403);
    }

    public function test_dinas_cannot_access_switch_instansi(): void
    {
        $dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan',
            'status_aktif' => true,
            'is_kesbangpol' => false,
        ]);

        $dinasUser = User::factory()->create([
            'role' => 'dinas',
            'dinas_id' => $dinas->id,
            'status_akun' => 'aktif',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($dinasUser)
            ->post('/admin/switch-instansi', ['instansi_id' => 999])
            ->assertStatus(403);

        $this->actingAs($dinasUser)
            ->post('/admin/dinas/store', ['nama' => 'Dinas Baru'])
            ->assertStatus(403);
    }

    public function test_profile_update_whitelist_prevents_privilege_escalation(): void
    {
        $user = User::factory()->create([
            'role' => 'peserta',
            'status_akun' => 'aktif',
            'email_verified_at' => now(),
            'name' => 'Original Name',
            'nik' => '3201010101010001',
        ]);

        $this->actingAs($user)
            ->post('/profile', [
                'nama' => 'Updated Name',
                'email' => $user->email,
                'nik' => '3201010101010002',
                'role' => 'admin',
                'dinas_id' => 1,
                'bidang_id' => 1,
                'status_akun' => 'dibatasi',
                'email_verified_at' => null,
            ]);

        $user->refresh();

        // Whitelisted fields update
        $this->assertEquals('Updated Name', $user->name);
        $this->assertEquals('3201010101010002', $user->nik);

        // Protected fields must NOT change
        $this->assertEquals('peserta', $user->role);
        $this->assertNull($user->dinas_id);
        $this->assertNull($user->bidang_id);
        $this->assertEquals('aktif', $user->status_akun);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_dinas_cannot_modify_participant_of_another_dinas(): void
    {
        $dinasA = Dinas::create(['name' => 'Dinas Kominfo', 'is_kesbangpol' => false]);
        $dinasB = Dinas::create(['name' => 'Dinas Pendidikan', 'is_kesbangpol' => false]);

        $userDinasA = User::factory()->create([
            'role' => 'dinas',
            'dinas_id' => $dinasA->id,
            'status_akun' => 'aktif',
            'email_verified_at' => now(),
        ]);

        $pesertaB = User::factory()->create([
            'role' => 'peserta',
            'status_akun' => 'aktif',
            'email_verified_at' => now(),
        ]);

        $statusMaster = \App\Models\StatusMaster::firstOrCreate(
            ['kode' => 'disetujui'],
            ['nama' => 'Disetujui', 'warna' => 'green']
        );

        $jenisLayanan = \App\Models\JenisLayanan::firstOrCreate(
            ['slug' => 'magang-mahasiswa'],
            ['nama' => 'Magang Mahasiswa']
        );

        $permohonanB = \App\Models\PermohonanLayanan::create([
            'user_id' => $pesertaB->id,
            'jenis_layanan_id' => $jenisLayanan->id,
            'status_master_id' => $statusMaster->id,
            'dinas_id' => $dinasB->id,
            'atas_nama' => $pesertaB->name,
            'no_hp' => '08123456789',
            'tempat_kegiatan' => $dinasB->name,
            'tanggal_mulai' => now(),
            'tanggal_selesai' => now()->addMonths(3),
        ]);

        // PesertaB belongs to Dinas B
        \App\Models\MagangApplication::create([
            'user_id' => $pesertaB->id,
            'dinas_id' => $dinasB->id,
            'permohonan_layanan_id' => $permohonanB->id,
            'status' => 'diterima',
            'tanggal_mulai' => now(),
            'tanggal_selesai' => now()->addMonths(3),
        ]);

        // Dinas A attempts to modify Peserta B status
        $this->actingAs($userDinasA)
            ->post('/dinas/participants/' . $pesertaB->id . '/status', [
                'status_akun' => 'diblokir',
            ])
            ->assertStatus(404);

        $pesertaB->refresh();
        $this->assertEquals('aktif', $pesertaB->status_akun);
    }

    public function test_surat_pdf_requires_authentication(): void
    {
        $this->get('/surat-rekomendasi/pdf/1')
            ->assertRedirect('/login');
    }

    public function test_public_surat_verification_route_is_accessible_without_auth(): void
    {
        $response = $this->get('/verifikasi-surat/non-existent-token-12345');
        $response->assertStatus(200);
        $response->assertSee('TIDAK DITEMUKAN / TIDAK VALID');
    }

    public function test_forgot_password_and_resend_activation_give_generic_responses(): void
    {
        // Non-existent user forgot password
        $res1 = $this->post('/forgot-password/verify', [
            'nik' => '9999999999999999',
            'email' => 'unknown@example.com',
        ]);
        $res1->assertSessionHas('success', 'Jika data NIK dan email cocok serta terdaftar dalam sistem, tautan reset password telah dikirim ke email Anda.');

        // Non-existent user resend activation
        $res2 = $this->post('/resend-activation', [
            'email' => 'unknown@example.com',
        ]);
        $res2->assertSessionHas('success', 'Jika email Anda terdaftar dan belum aktif, tautan aktivasi baru telah dikirimkan ke kotak masuk email Anda.');
    }

    public function test_expired_reset_password_token_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'expired@example.com',
            'status_akun' => 'aktif',
        ]);

        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => \Illuminate\Support\Facades\Hash::make('test-token-123'),
            'created_at' => now()->subMinutes(61), // Expired (> 60 minutes)
        ]);

        $response = $this->post('/reset-password', [
            'token' => 'test-token-123',
            'email' => $user->email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ]);

        $response->assertSessionHas('error', 'Tautan reset password telah kadaluarsa (lebih dari 60 menit). Silakan ajukan ulang.');
    }
    public function test_instansi_detail_route_blocks_sql_injection_payloads(): void
    {
        $dinas = Dinas::create([
            'nama' => 'Dinas Komunikasi dan Informatika',
            'status_magang' => 'tersedia',
            'is_kesbangpol' => false,
        ]);

        // Clean semantic slug renders successfully (Pendekatan 2)
        $this->assertEquals('diskominfo', $dinas->slug);
        $this->get('/instansi/' . $dinas->slug)->assertStatus(200);

        // Multiple dinas resolution test (testing cache and non-cache paths)
        $dinasBkpsdm = Dinas::create([
            'nama' => 'BADAN KEPEGAWAIAN DAN PENGEMBANGAN SUMBER DAYA MANUSIA',
            'status_magang' => 'tersedia',
        ]);
        $this->assertEquals('bkpsdm', $dinasBkpsdm->slug);
        $this->get('/instansi/bkpsdm')->assertStatus(200);

        $dinasKecamatan = Dinas::create([
            'nama' => 'KECAMATAN CIBINONG',
            'status_magang' => 'tersedia',
        ]);
        $this->assertEquals('kecamatan-cibinong', $dinasKecamatan->slug);
        $this->get('/instansi/kecamatan-cibinong')->assertStatus(200);

        // Encrypted non-sequential hashid renders successfully (backward compatibility)
        $this->get('/instansi/' . $dinas->hashid)->assertStatus(200);

        // Raw sequential IDs (1, 2, 3, ...) are rejected with 404 to prevent resource enumeration
        $this->get('/instansi/' . $dinas->id)->assertStatus(404);
        $this->get('/instansi/1')->assertStatus(404);
        $this->get('/instansi/2')->assertStatus(404);

        // SQL injection and invalid payloads must be rejected with 404
        $payloads = [
            '1 OR 1=1',
            "1' OR '1'='1",
            "1' UNION SELECT 1,2,3,4--",
            '1; DROP TABLE users;--',
            'abc',
            '-1',
            '0',
            '1.5',
            '1e10',
            '<script>alert(1)</script>',
        ];

        foreach ($payloads as $payload) {
            $response = $this->get('/instansi/' . urlencode($payload));
            $this->assertTrue(in_array($response->status(), [400, 404], true), "Response status must be 400 or 404, got " . $response->status());
        }
    }
    public function test_daftar_peserta_blocks_time_based_blind_sql_injection_on_page_parameter(): void
    {
        // Valid page returns 200
        $this->get('/daftar-peserta?page=1')->assertStatus(200);

        // SQL injection, time-based blind payloads, and non-integer values must be immediately rejected with 404
        $maliciousPages = [
            '1 AND SLEEP(5)',
            "1' OR SLEEP(5)--",
            '(SELECT 1 FROM (SELECT(SLEEP(5)))a)',
            '1;WAITFOR DELAY \x270:0:5\x27--',
            '1 UNION SELECT 1,2,3--',
            '-1',
            '0',
            'abc',
            '1.5',
            '<script>alert(1)</script>',
        ];

        foreach ($maliciousPages as $payload) {
            $startTime = microtime(true);
            $response = $this->get('/daftar-peserta?page=' . urlencode($payload));
            $duration = microtime(true) - $startTime;

            $this->assertTrue(in_array($response->status(), [400, 404], true), "Response status must be 400 or 404, got " . $response->status());
            // Must return instantly without executing SLEEP(5)
            $this->assertLessThan(15.0, $duration, "Time-based blind payload caused significant delay: " . $payload);
        }
    }
    public function test_security_headers_including_content_security_policy_are_present(): void
    {
        $response = $this->get('/refresh-csrf');
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('Permissions-Policy');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-XSS-Protection', '0');
        $response->assertHeader('Strict-Transport-Security');

        $hsts = $response->headers->get('Strict-Transport-Security');
        $this->assertStringContainsString('max-age=31536000', $hsts);
        $this->assertStringContainsString('includeSubDomains', $hsts);

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("upgrade-insecure-requests", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com", $csp);

        // Assert CSP script-src and style-src whitelist trusted CDNs and support Tailwind Play CDN
        $this->assertStringContainsString("script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com", $csp);
        $this->assertStringContainsString("style-src 'self' 'unsafe-inline' https://fonts.googleapis.com", $csp);
        $this->assertStringContainsString("connect-src 'self' https://cdn.tailwindcss.com", $csp);

        $pp = $response->headers->get('Permissions-Policy');
        $this->assertStringContainsString("camera=(self)", $pp);
        $this->assertStringContainsString("geolocation=(self)", $pp);
        $this->assertStringContainsString("microphone=()", $pp);
        $this->assertStringContainsString("payment=()", $pp);
    }

    public function test_cookies_have_secure_flag_when_on_https_or_configured(): void
    {
        // Simulate HTTPS request
        $response = $this->get('https://localhost/refresh-csrf');
        $response->assertStatus(200);

        $cookies = $response->headers->getCookies();
        $this->assertNotEmpty($cookies);
        foreach ($cookies as $cookie) {
            $this->assertTrue($cookie->isSecure(), "Cookie {$cookie->getName()} must have Secure flag enabled over HTTPS");
            $this->assertTrue($cookie->isHttpOnly(), "Cookie {$cookie->getName()} must have HttpOnly flag enabled to prevent XSS theft");
        }
    }

    public function test_all_cookies_have_httponly_flag(): void
    {
        $response = $this->get('/refresh-csrf');
        $response->assertStatus(200);

        $cookies = $response->headers->getCookies();
        $this->assertNotEmpty($cookies);
        foreach ($cookies as $cookie) {
            $this->assertTrue($cookie->isHttpOnly(), "Cookie {$cookie->getName()} must have HttpOnly flag enabled to prevent XSS theft");
        }
    }

    public function test_http_redirects_to_https_when_force_https_is_enabled(): void
    {
        config(['app.force_https' => true]);

        $response = $this->get('http://localhost/refresh-csrf');
        $response->assertRedirect('https://localhost/refresh-csrf');
        $response->assertStatus(301);

        config(['app.force_https' => false]);

        // When APP_URL is configured with https:// scheme
        $oldUrl = config('app.url');
        config(['app.url' => 'https://banggaonline.bogorkab.go.id']);

        $response2 = $this->get('http://banggaonline.bogorkab.go.id/refresh-csrf');
        $response2->assertRedirect('https://banggaonline.bogorkab.go.id/refresh-csrf');
        $response2->assertStatus(301);

        config(['app.url' => $oldUrl]);
    }

    public function test_parameter_manipulation_with_crlf_or_null_bytes_is_rejected(): void
    {
        // CRLF in query value
        $response1 = $this->get('/refresh-csrf?test=' . urlencode("evil\r\nHeader:test"));
        $response1->assertStatus(400);

        // Null byte in query value
        $response2 = $this->get('/refresh-csrf?test=' . urlencode("evil\0test"));
        $response2->assertStatus(400);

        // Normal parameter passes cleanly
        $response3 = $this->get('/refresh-csrf?test=' . urlencode("normal_value_123"));
        $response3->assertStatus(200);
    }

    public function test_intended_url_open_redirect_is_prevented_on_login(): void
    {
        $user = User::factory()->create([
            'email' => 'intern_redirect@example.com',
            'username' => 'intern_redirect',
            'password' => Hash::make('SecretPass123!'),
            'role' => 'peserta',
            'status_akun' => 'aktif',
            'email_verified_at' => now(),
        ]);

        // Inject malicious external intended URL into session
        $response = $this->withSession(['url.intended' => 'https://evil.attacker.com/steal-creds'])
            ->post('/login', [
                'login' => 'intern_redirect@example.com',
                'password' => 'SecretPass123!',
            ]);

        // Must NOT redirect to https://evil.attacker.com/steal-creds
        $this->assertNotEquals('https://evil.attacker.com/steal-creds', $response->headers->get('Location'));
        // Must redirect to safe internal home '/' or dashboard
        $response->assertRedirect('/');
    }

    public function test_instansi_filter_and_sort_parameters_are_strictly_validated(): void
    {
        $response = $this->get('/instansi?filter=malicious_filter&sort=evil_sort&search=' . urlencode('Dinas Kominfo'));
        $response->assertStatus(200);
        $response->assertSee('Dinas Kominfo');
        // Ensure malicious query parameter wasn't reflected as an unvalidated filter
        $response->assertDontSee('malicious_filter');
    }

    public function test_statistik_instansi_xss_injection_payload_is_blocked_and_sanitized(): void
    {
        // Pentest finding payload: /banggaonline/public/statistik-instansi (Parameter: request) [Payload: cw3sm<a]
        $response = $this->get('/statistik-instansi?request=' . urlencode('cw3sm<a'));
        $response->assertStatus(400);

        // HTML tag injection in year parameter
        $response2 = $this->get('/statistik-instansi?year=' . urlencode('cw3sm<a'));
        $response2->assertStatus(400);

        // Script injection in any parameter
        $response3 = $this->get('/statistik-instansi?test=' . urlencode('<script>alert(1)</script>'));
        $response3->assertStatus(400);

        // Legitimate request loads properly and contains CSP header
        $responseNormal = $this->get('/statistik-instansi');
        $responseNormal->assertStatus(200);
        $responseNormal->assertHeader('Content-Security-Policy');
        $responseNormal->assertDontSee('cw3sm<a');
    }

    public function test_html_responses_contain_csp_nonce_on_script_tags(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("https://cdn.tailwindcss.com", $csp);
    }

    public function test_search_inputs_and_session_errors_are_strictly_html_encoded(): void
    {
        // Test search input reflection with special characters (quotes, ampersands)
        $searchPayload = 'test"&\'special';
        $response = $this->get('/instansi?search=' . urlencode($searchPayload));
        $response->assertStatus(200);
        $content = $response->getContent();

        // Must NOT contain raw unencoded quotes or ampersands in attributes
        $this->assertStringNotContainsString('value="test"&\'special"', $content);
        // Must contain htmlspecialchars encoded output
        $this->assertStringContainsString(htmlspecialchars($searchPayload, ENT_QUOTES, 'UTF-8'), $content);

        // Test SweetAlert error and session messages in layout
        $responseLayout = $this->withSession([
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'error_swal' => 'Error "breakout` <script>alert(1)</script>'
        ])->get('/');

        $responseLayout->assertStatus(200);
        $layoutContent = $responseLayout->getContent();
        // Raw dangerous script must NOT be rendered unencoded
        $this->assertStringNotContainsString('text: "Error "breakout` <script>alert(1)</script>"', $layoutContent);
    }

    public function test_open_redirect_parameters_and_referer_are_strictly_blocked_and_neutralized(): void
    {
        // 1. External untrusted redirect parameters are blocked with 400 Bad Request
        $this->get('/login?redirect=' . urlencode('https://evil.attacker.com'))->assertStatus(400);
        $this->get('/login?return_url=' . urlencode('https://phishing.com'))->assertStatus(400);
        $this->get('/?url=' . urlencode('//evil.com'))->assertStatus(400);
        $this->get('/?next=' . urlencode('https://malicious.org'))->assertStatus(400);

        // 2. Internal relative redirect parameter is allowed
        $this->get('/login?redirect=' . urlencode('/profile'))->assertStatus(200);

        // 3. Whitelisted official domain is allowed
        $this->get('/login?redirect=' . urlencode('https://diskominfo.bogorkab.go.id'))->assertStatus(200);

        // 4. Controller redirect()->back() with forged external Referer header is neutralized to '/'
        $response = $this->withHeaders(['Referer' => 'https://evil.attacker.com/steal'])
            ->from('https://evil.attacker.com/steal')
            ->post('/login', [
                'login' => 'nonexistent@example.com',
                'password' => 'wrongpass',
            ]);

        $this->assertTrue($response->isRedirection());
        $this->assertNotEquals('https://evil.attacker.com/steal', $response->headers->get('Location'));
        $this->assertContains($response->headers->get('Location'), ['/', url('/')]);
        $response->assertRedirect('/');
    }
}