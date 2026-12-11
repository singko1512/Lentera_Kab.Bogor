<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Admin;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Login terpusat dan aman:
     * - Memeriksa tabel admins terlebih dahulu untuk akun Admin/Superadmin
     * - Memeriksa tabel users untuk akun Peserta/Dinas/Bidang
     * - Hash::check wajib
     * - Tanpa backdoor password atau fallback alias
     * - Regenerasi sesi saat berhasil
     */
    public function login(Request $request)
    {
        // Verifikasi Cloudflare Turnstile CAPTCHA
        $turnstileToken = $request->input('cf-turnstile-response');
        if (!\App\Services\TurnstileService::verify($turnstileToken, $request->ip())) {
            return back()
                ->withInput($request->only('login', 'email', 'username'))
                ->with('error', 'Verifikasi keamanan Cloudflare Turnstile gagal atau belum dicentang. Silakan coba lagi.');
        }

        $request->validate([
            'login' => 'nullable|string',
            'email' => 'nullable|string',
            'username' => 'nullable|string',
            'password' => 'required|string',
        ]);

        $loginInput = trim((string) ($request->input('login') ?? $request->input('email') ?? $request->input('username') ?? ''));

        if ($loginInput === '') {
            return back()
                ->withInput($request->only('login', 'email', 'username'))
                ->with('error', 'Username atau Email wajib diisi.');
        }

        $cleanLogin = strtolower($loginInput);
        $cleanNoSpace = str_replace(' ', '', $cleanLogin);
        $cleanUnderscore = str_replace(' ', '_', $cleanLogin);

        // 1. Cek autentikasi di tabel admins (Admin / Super Admin / Dinas)
        $admin = Admin::where(function($q) use ($cleanLogin, $loginInput, $cleanNoSpace, $cleanUnderscore) {
            $q->where('email', $cleanLogin)
              ->orWhere('username', $loginInput)
              ->orWhere('username', $cleanLogin)
              ->orWhereRaw('LOWER(username) = ?', [$cleanLogin])
              ->orWhereRaw('LOWER(email) = ?', [$cleanLogin])
              ->orWhereRaw('REPLACE(LOWER(username), " ", "") = ?', [$cleanNoSpace])
              ->orWhereRaw('REPLACE(LOWER(username), " ", "_") = ?', [$cleanUnderscore])
              ->orWhereHas('dinas', function($dq) use ($cleanLogin, $loginInput) {
                  $dq->whereRaw('LOWER(name) = ?', [$cleanLogin])
                     ->orWhere('name', $loginInput);
              });
        })->first();

        $passwordValid = false;
        if ($admin) {
            $passwordValid = Hash::check($request->password, $admin->password);
        }

        if ($admin && $passwordValid) {
            if ($admin->status_akun === 'diblokir' || $admin->status_akun === 'nonaktif') {
                return back()
                    ->withInput($request->only('login', 'email', 'username'))
                    ->with('error', 'Akun Administrator Anda telah dinonaktifkan.');
            }

            Auth::guard('admin')->login($admin, $request->boolean('remember'));
            Auth::shouldUse('admin');
            $request->session()->regenerate();
            $this->validateIntendedUrl($request);

            if ($admin->isKesbangpol()) {
                return redirect()->intended('/kesbangpol/dashboard');
            }

            if ($admin->isDinas()) {
                return redirect()->intended('/dinas/dashboard');
            }

            if ($admin->isBidang()) {
                return redirect()->intended('/bidang/dashboard');
            }

            return redirect()->intended('/kesbangpol/dashboard');
        }

        // 2. Cek autentikasi di tabel users (Peserta, Dinas, Bidang)
        $user = User::where('email', $cleanLogin)
            ->orWhere('username', $cleanLogin)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()
                ->withInput($request->only('login', 'email', 'username'))
                ->with('error', 'Username / Email atau password tidak valid.');
        }

        // Cek status aktivasi untuk peserta / user
        if ($user->isUser()) {
            if ($user->status_akun === 'inactive' || $user->status_akun === 'nonaktif' || is_null($user->email_verified_at)) {
                return back()
                    ->withInput($request->only('login', 'email', 'username'))
                    ->with('error', 'Akun Anda belum aktif. Silakan periksa inbox/spam email.')
                    ->with('resend_email', $user->email);
            }

            if ($user->status_akun === 'diblokir') {
                return back()
                    ->withInput($request->only('login', 'email', 'username'))
                    ->with('error', 'Akun Anda telah dinonaktifkan / diblokir oleh administrator.');
            }
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        Auth::shouldUse('web');
        $request->session()->regenerate();
        $this->validateIntendedUrl($request);

        if ($user->isKesbangpol() || $user->isAdmin()) {
            return redirect()->intended('/kesbangpol/dashboard');
        }

        if ($user->isDinas()) {
            return redirect()->intended('/dinas/dashboard');
        }

        if ($user->isBidang()) {
            return redirect()->intended('/bidang/dashboard');
        }

        return redirect()->intended('/');
    }

    public function register(Request $request)
    {
        // Verifikasi Cloudflare Turnstile CAPTCHA
        $turnstileToken = $request->input('cf-turnstile-response');
        if (!\App\Services\TurnstileService::verify($turnstileToken, $request->ip())) {
            return back()
                ->withInput()
                ->with('error', 'Verifikasi keamanan Cloudflare Turnstile gagal atau belum dicentang. Silakan coba lagi.');
        }

        $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'nik' => [
                'nullable',
                'string',
                'max:50',
                function ($attribute, $value, $fail) use ($request) {
                    $tglLahir = $request->input('tanggal_lahir');
                    if (!$tglLahir) return;
                    try {
                        $age = Carbon::parse($tglLahir)->age;
                        if ($age >= 17 && empty($value)) {
                            $fail('NIK wajib diisi untuk pemohon berusia 17 tahun atau lebih.');
                        }
                    } catch (\Exception $e) {}
                }
            ],
            'no_hp' => 'required|string|max:20',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'asal_instansi' => 'required|string|max:255',
            'program_studi' => 'required|string|max:255',
            'nim' => 'nullable|string|max:50',
            'alamat' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $activationToken = Str::random(60);

        $user = User::create([
            'name' => $request->nama,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'peserta',
            'status_akun' => 'inactive',
            'email_verified_at' => null,
            'activation_token' => $activationToken,
            'nik' => $request->nik,
            'no_hp' => $request->no_hp,
            'tempat_lahir' => $request->tempat_lahir,
            'tanggal_lahir' => $request->tanggal_lahir,
            'asal_instansi' => $request->asal_instansi,
            'program_studi' => $request->program_studi,
            'nim' => $request->nim,
            'alamat' => $request->alamat,
        ]);

        $activationUrl = route('account.activate', ['token' => rawurlencode($activationToken)]);

        // Send activation email
        $mailSent = false;
        $mailError = null;
        try {
            Mail::send('emails.activation', [
                'name' => $user->name,
                'activationUrl' => $activationUrl,
            ], function ($message) use ($user) {
                $message->to($user->email, $user->name)
                    ->subject('Aktivasi Akun Bangga Online Kabupaten Bogor');
            });
            $mailSent = true;
        } catch (\Exception $e) {
            $mailError = $e->getMessage();
            Log::error('Failed to send activation email: ' . $e->getMessage());
        }

        if (!$mailSent && app()->environment('local')) {
            return redirect()->route('login.form', ['mode' => 'login'])
                ->with('warning', 'Registrasi berhasil! Namun pengiriman email aktivasi gagal melalui SMTP lokal (' . $mailError . '). Untuk keperluan testing di lingkungan lokal, Anda dapat langsung mengaktifkan akun melalui tombol di bawah:')
                ->with('local_activation_url', $activationUrl);
        }

        return redirect()->route('login.form', ['mode' => 'login'])
            ->with('success', 'Registrasi akun berhasil! Email aktivasi telah dikirim ke ' . $user->email . '. Silakan periksa inbox/spam email Anda untuk melakukan aktivasi akun.');
    }

    public function activateAccount($token)
    {
        $user = User::where('activation_token', $token)->first();

        if (! $user) {
            return redirect()->route('login.form', ['mode' => 'login'])
                ->with('error', 'Tautan aktivasi tidak valid atau akun sudah diaktifkan sebelumnya.');
        }

        $user->update([
            'status_akun' => 'aktif',
            'email_verified_at' => now(),
            'activation_token' => null,
        ]);

        return view('pelayanan.auth.activated', compact('user'));
    }

    public function resendActivation(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        // Cari user HANYA dari email (bukan dari user_id)
        $user = User::where('email', $request->email)->first();

        if ($user && is_null($user->email_verified_at)) {
            $activationToken = Str::random(60);
            $user->update(['activation_token' => $activationToken]);

            $activationUrl = route('account.activate', ['token' => rawurlencode($activationToken)]);

            $mailSent = false;
            $mailError = null;
            try {
                Mail::send('emails.activation', [
                    'name' => $user->name,
                    'activationUrl' => $activationUrl,
                ], function ($message) use ($user) {
                    $message->to($user->email, $user->name)
                        ->subject('Aktivasi Akun Bangga Online Kabupaten Bogor');
                });
                $mailSent = true;
            } catch (\Exception $e) {
                $mailError = $e->getMessage();
                Log::error('Failed to resend activation email: ' . $e->getMessage());
            }

            if (!$mailSent && app()->environment('local')) {
                return redirect()->route('login.form', ['mode' => 'login'])
                    ->with('warning', 'Permintaan kirim ulang diterima, namun SMTP lokal gagal mengirim email (' . $mailError . '). Anda dapat langsung mengaktifkan akun melalui tautan di bawah:')
                    ->with('local_activation_url', $activationUrl);
            }
        }

        // Balasan generik agar tidak membocorkan keberadaan email
        return redirect()->route('login.form', ['mode' => 'login'])
            ->with('success', 'Jika email Anda terdaftar dan belum aktif, tautan aktivasi baru telah dikirimkan ke kotak masuk email Anda.');
    }

    public function forgotPasswordVerify(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'nik' => 'nullable|string',
        ]);

        $email = strtolower(trim($request->email));
        $nik = trim($request->nik ?? '');

        // 1. Cari pengguna di tabel users (peserta)
        $user = User::where('email', $email)->first();

        // Jika user memiliki NIK di DB dan pemohon menginput NIK, pastikan NIK cocok
        if ($user && !empty($user->nik) && !empty($nik)) {
            if ($user->nik !== $nik) {
                $user = null; // NIK di DB tidak cocok dengan yang diinput
            }
        }

        // 2. Jika tidak ditemukan di users, cari di tabel admins (SKPD / Kesbangpol / Superadmin)
        $admin = null;
        if (!$user) {
            $admin = Admin::where('email', $email)->first();
        }

        $targetAccount = $user ?: $admin;

        if ($targetAccount) {
            $token = Str::random(60);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $targetAccount->email],
                [
                    'token' => Hash::make($token),
                    'created_at' => now(),
                ]
            );

            $resetUrl = route('password.reset.form', [
                'token' => rawurlencode($token),
                'email' => rawurlencode($targetAccount->email)
            ]);

            $mailSent = false;
            $mailError = null;
            try {
                Mail::send('emails.reset_password', [
                    'name' => $targetAccount->name,
                    'resetUrl' => $resetUrl,
                ], function ($message) use ($targetAccount) {
                    $message->to($targetAccount->email, $targetAccount->name)
                        ->subject('Permintaan Reset Password Akun Bangga Online');
                });
                $mailSent = true;
            } catch (\Exception $e) {
                $mailError = $e->getMessage();
                Log::error('Failed to send reset password email: ' . $e->getMessage());
            }

            if (app()->environment('local')) {
                return redirect()->route('login.form', ['mode' => 'forgot'])
                    ->with('success', 'Jika data NIK dan email cocok serta terdaftar dalam sistem, tautan reset password telah dikirim ke email Anda.')
                    ->with('local_activation_url', $resetUrl);
            }
        }

        // Respon generik agar tidak membocorkan keberadaan akun
        return redirect()->route('login.form', ['mode' => 'forgot'])
            ->with('success', 'Jika data NIK dan email cocok serta terdaftar dalam sistem, tautan reset password telah dikirim ke email Anda.');
    }

    public function showResetPasswordForm($token, Request $request)
    {
        $email = $request->query('email');
        if ($email !== null && $email !== '') {
            $email = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
        }

        return view('pelayanan.auth.reset_password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (! $record || ! Hash::check($request->token, $record->token)) {
            return back()->with('error', 'Tautan reset password tidak valid atau telah kadaluarsa.');
        }

        // Cek TTL token (default 60 menit)
        $ttlMinutes = config('lentera.reset_token_ttl_minutes', 60);
        if ($record->created_at && Carbon::parse($record->created_at)->addMinutes($ttlMinutes)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return back()->with('error', 'Tautan reset password telah kadaluarsa (lebih dari ' . $ttlMinutes . ' menit). Silakan ajukan ulang.');
        }

        $user = User::where('email', $request->email)->first();
        $admin = null;
        if (! $user) {
            $admin = Admin::where('email', $request->email)->first();
            if (! $admin) {
                return back()->with('error', 'Pengguna tidak ditemukan.');
            }
        }

        if ($user) {
            $user->update([
                'password' => Hash::make($request->password),
            ]);
        } elseif ($admin) {
            $admin->update([
                'password' => Hash::make($request->password),
            ]);
        }

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return redirect()->route('login.form', ['mode' => 'login'])
            ->with('success', 'Password akun Anda berhasil diperbarui! Silakan login dengan password baru.');
    }

    /**
     * Validasi URL intended agar terhindar dari manipulasi Open Redirect (CWE-601).
     */
    protected function validateIntendedUrl(Request $request): void
    {
        $intended = session()->get('url.intended');
        if ($intended) {
            $parsed = parse_url($intended);
            if (isset($parsed['host'])) {
                $appHost = strtolower(parse_url(config('app.url'), PHP_URL_HOST) ?: $request->getHost());
                $host = strtolower($parsed['host']);
                $isAllowed = $host === $appHost 
                    || $host === strtolower($request->getHost()) 
                    || $host === 'bogorkab.go.id' 
                    || str_ends_with($host, '.bogorkab.go.id');

                if (! $isAllowed) {
                    session()->forget('url.intended');
                }
            } elseif (str_starts_with($intended, '//') || str_starts_with($intended, '/\\') || str_starts_with($intended, '\\/')) {
                session()->forget('url.intended');
            }
        }
    }
}
