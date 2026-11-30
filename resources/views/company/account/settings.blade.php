<x-company-layout title="Account Settings" :coordinator="$coordinator" :company="$company">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Multi-Factor Authentication (TOTP) -->
        <section class="rounded-xl bg-white border border-slate-200 p-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-[#1f2328]">Multi-Factor Authentication (MFA)</h2>
                @if($coordinator->hasMfaEnabled())
                    <span class="inline-flex rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Active</span>
                @else
                    <span class="inline-flex rounded-full bg-slate-100 border border-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Not Enabled</span>
                @endif
            </div>
            <p class="text-sm text-slate-600">Protect your corporate employee directory and training certificates with a 6-digit authenticator app code (Google Authenticator, Microsoft Authenticator, or Authy).</p>

            @if(session('new_mfa_recovery_codes'))
                <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 space-y-2">
                    <p class="text-xs font-bold text-amber-950">Save these one-time recovery codes in a secure place (shown once):</p>
                    <div class="grid grid-cols-2 gap-1.5 font-mono text-xs text-amber-950">
                        @foreach(session('new_mfa_recovery_codes') as $rc)
                            <span class="rounded bg-white px-2 py-1 border border-amber-200">{{ $rc }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($coordinator->hasMfaEnabled())
                <form method="POST" action="{{ route('company.settings.mfa.disable') }}" class="space-y-3 pt-2 border-t border-slate-200">
                    @csrf
                    <div>
                        <label for="disable_mfa_password" class="block text-xs font-semibold text-[#1f2328] mb-1">Confirm Current Password to Disable MFA</label>
                        <input id="disable_mfa_password" name="current_password" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm min-h-[42px]">
                    </div>
                    <button type="submit" class="rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 px-4 py-2 text-xs font-semibold text-red-700 min-h-[40px]">Disable MFA</button>
                </form>
            @elseif($pendingMfaSecret)
                <div class="space-y-4 pt-2 border-t border-slate-200">
                    <p class="text-xs font-semibold text-[#1f2328]">1. Scan this QR code in your authenticator app or enter the manual secret key:</p>
                    @if($pendingMfaQr)
                        <img src="{{ $pendingMfaQr }}" alt="Authenticator QR code" class="w-44 h-44 rounded-lg border border-slate-200 p-2 bg-white">
                    @endif
                    <p class="text-xs font-mono bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 break-all">{{ $pendingMfaSecret }}</p>
                    <form method="POST" action="{{ route('company.settings.mfa.confirm') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="mfa_code" class="block text-xs font-semibold text-[#1f2328] mb-1">2. Enter 6-Digit Code from App</label>
                            <input id="mfa_code" name="mfa_code" type="text" required autocomplete="one-time-code" placeholder="123456" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono min-h-[42px]">
                        </div>
                        <button type="submit" class="rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-4 py-2.5 text-sm font-bold text-[#101010] min-h-[44px]">Verify &amp; Activate MFA</button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('company.settings.mfa.begin') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-[#141618] hover:bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white min-h-[44px]">Set Up Authenticator App MFA</button>
                </form>
            @endif
        </section>

        <!-- Password Security -->
        <section class="rounded-xl bg-white border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-bold text-[#1f2328]">Change Account Password</h2>
            <p class="text-sm text-slate-600">Use a strong unique password of at least 12 characters containing uppercase, lowercase, numbers, and symbols.</p>

            <form method="POST" action="{{ route('company.settings.password') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="current_password" class="block text-sm font-semibold text-[#1f2328] mb-1">Current Password *</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>
                <div>
                    <label for="new_password" class="block text-sm font-semibold text-[#1f2328] mb-1">New Password *</label>
                    <input id="new_password" name="password" type="password" required autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>
                <div>
                    <label for="new_password_confirmation" class="block text-sm font-semibold text-[#1f2328] mb-1">Confirm New Password *</label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>
                <button type="submit" class="rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-5 py-2.5 text-sm font-bold text-[#101010] min-h-[44px]">Update Password</button>
            </form>
        </section>
    </div>
</x-company-layout>
