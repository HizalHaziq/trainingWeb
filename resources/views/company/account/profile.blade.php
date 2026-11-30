<x-company-layout title="Company Profile" :coordinator="$coordinator" :company="$company">
    <div class="max-w-2xl rounded-xl bg-white border border-slate-200 p-6 space-y-6">
        <div class="border-b border-slate-200 pb-4">
            <h2 class="text-base font-bold text-[#1f2328]">Verified Organization Profile</h2>
            <p class="mt-1 text-sm text-slate-600">Legal company name and SSM registration number are governed by MIROS verification. Contact MIROS Training Secretariat to update legal entity details.</p>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm">
            <div>
                <dt class="text-xs font-semibold text-slate-500">Registered Company Name</dt>
                <dd class="mt-0.5 font-bold text-[#1f2328]">{{ $company->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500">SSM / Registration Number</dt>
                <dd class="mt-0.5 font-mono text-[#1f2328]">{{ $company->registration_number ?: 'Not recorded' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500">Verification Status</dt>
                <dd class="mt-0.5"><span class="inline-flex rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">{{ $company->resolvedVerificationStatus()->label() }}</span></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500">Verified On</dt>
                <dd class="mt-0.5 text-slate-700">{{ $company->verified_at?->timezone(config('training.display_timezone'))->format('d M Y') ?? 'Verified' }}</dd>
            </div>
        </dl>

        @if($coordinator->role->canEditCompanyProfile())
            <form method="POST" action="{{ route('company.profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="contact_person" class="block text-sm font-semibold text-[#1f2328] mb-1">Primary Contact Person *</label>
                        <input id="contact_person" name="contact_person" type="text" value="{{ old('contact_person', $company->contact_person) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-semibold text-[#1f2328] mb-1">Telephone Number *</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone', $company->phone) }}" required maxlength="32" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="billing_email" class="block text-sm font-semibold text-[#1f2328] mb-1">Company Contact / Billing Email *</label>
                        <input id="billing_email" name="billing_email" type="email" value="{{ old('billing_email', $company->billing_email) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="billing_address" class="block text-sm font-semibold text-[#1f2328] mb-1">Company / Billing Address</label>
                        <textarea id="billing_address" name="billing_address" rows="3" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">{{ old('billing_address', $company->billing_address) }}</textarea>
                    </div>
                </div>
                <button type="submit" class="rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-5 py-2.5 text-sm font-bold text-[#101010] min-h-[44px]">
                    Save Contact Details
                </button>
            </form>
        @else
            <p class="text-xs text-slate-500">Only the Primary Coordinator can update company billing and contact details.</p>
        @endif
    </div>
</x-company-layout>
