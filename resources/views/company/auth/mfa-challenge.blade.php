<x-public-layout title="Multi-Factor Verification" :noindex="true">
    <section class="py-12 sm:py-16 bg-[#f5f6f7] min-h-[65vh] flex items-center">
        <div class="page-container max-w-md mx-auto w-full px-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <h1 class="text-2xl font-bold text-[#1f2328]">Two-Step Verification</h1>
                <p class="mt-2 text-sm text-slate-600">Enter the 6-digit code from your authenticator app or one of your single-use recovery codes for <strong>{{ $company->name }}</strong>.</p>

                <form method="POST" action="{{ route('company.mfa.verify') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="code" class="block text-sm font-semibold text-[#1f2328] mb-1">Verification or Recovery Code</label>
                        <input id="code" name="code" type="text" required autofocus autocomplete="one-time-code" placeholder="123456 or XXXXXX-XXXXXX" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm font-mono tracking-wider min-h-[44px]">
                        @error('code')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-4 py-3 text-sm font-bold text-[#101010] min-h-[46px]">
                        Verify & Continue
                    </button>
                </form>

                <form method="POST" action="{{ route('company.logout') }}" class="mt-4 text-center">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-slate-600 hover:underline">Sign out and use another account</button>
                </form>
            </div>
        </div>
    </section>
</x-public-layout>
