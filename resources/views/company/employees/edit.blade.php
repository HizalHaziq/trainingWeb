<x-company-layout title="Edit Employee" :coordinator="$coordinator" :company="$company">
    <div class="max-w-2xl rounded-xl bg-white border border-slate-200 p-6">
        <h2 class="text-base font-bold text-[#1f2328]">Edit Employee Details</h2>
        <p class="mt-1 text-sm text-slate-600">Updating current contact or position details does not alter previously issued MIROS training certificates.</p>

        <form method="POST" action="{{ route('company.employees.update', $employee) }}" class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
            @csrf
            @php($editableIdentity = $employee->canEditRosterIdentity())
            @method('PUT')
            @unless($editableIdentity)
                <p class="sm:col-span-2 text-sm">Contact MIROS to review changes to the name or identification on this employee record.</p>
            @endunless
            <div class="sm:col-span-2">
                <label for="full_name" class="block text-sm font-semibold text-[#1f2328] mb-1">Full Name *</label>
                <input id="full_name" name="full_name" @readonly(! $editableIdentity) type="text" value="{{ old('full_name', $employee->displayName()) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
            </div>
            <div>
                <label for="email" class="block text-sm font-semibold text-[#1f2328] mb-1">Work Email *</label>
                <input id="email" name="email" type="email" value="{{ old('email', $employee->displayEmail()) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
            </div>
            <div>
                <label for="phone" class="block text-sm font-semibold text-[#1f2328] mb-1">Phone Number</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $employee->displayPhone()) }}" maxlength="32" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
            </div>
            <div>
                <label for="id_number" class="block text-sm font-semibold text-[#1f2328] mb-1">NRIC / Passport Number</label>
                <input id="id_number" name="id_number" @disabled(! $editableIdentity) type="text" value="{{ $editableIdentity ? old('id_number', $employee->participant->id_number) : '' }}" maxlength="64" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
            </div>
            <div>
                <label for="employee_code" class="block text-sm font-semibold text-[#1f2328] mb-1">Staff ID / Code</label>
                <input id="employee_code" name="employee_code" type="text" value="{{ old('employee_code', $employee->employee_code) }}" maxlength="64" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
            </div>
            <div>
                <label for="job_title" class="block text-sm font-semibold text-[#1f2328] mb-1">Job Title</label>
                <input id="job_title" name="job_title" type="text" value="{{ old('job_title', $employee->displayJobTitle()) }}" maxlength="150" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
            </div>
            <div>
                <label for="department" class="block text-sm font-semibold text-[#1f2328] mb-1">Department</label>
                <input id="department" name="department" type="text" value="{{ old('department', $employee->department) }}" maxlength="120" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
            </div>

            <div class="sm:col-span-2 flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-5 py-2.5 text-sm font-bold text-[#101010] min-h-[44px]">Save Changes</button>
                <a href="{{ route('company.employees.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 min-h-[44px] inline-flex items-center">Cancel</a>
            </div>
        </form>
    </div>
</x-company-layout>
