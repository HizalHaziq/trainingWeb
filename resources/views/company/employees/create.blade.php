<x-company-layout title="Add Employee" :coordinator="$coordinator" :company="$company">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-xl bg-white border border-slate-200 p-6">
            <h2 class="text-base font-bold text-[#1f2328]">Add Individual Employee</h2>
            <p class="mt-1 text-sm text-slate-600">Employees added here can be selected repeatedly for annual MIROS training programmes without creating duplicate participant records.</p>

            <form method="POST" action="{{ route('company.employees.store') }}" class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @csrf
                <div class="sm:col-span-2">
                    <label for="full_name" class="block text-sm font-semibold text-[#1f2328] mb-1">Full Name (as printed on certificate) *</label>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>
                <div>
                    <label for="email" class="block text-sm font-semibold text-[#1f2328] mb-1">Email Address *</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-semibold text-[#1f2328] mb-1">Phone Number</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="32" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>
                <div>
                    <label for="id_number" class="block text-sm font-semibold text-[#1f2328] mb-1">NRIC / Passport Number</label>
                    <input id="id_number" name="id_number" type="text" value="{{ old('id_number') }}" maxlength="64" placeholder="Helps prevent duplicate participant records" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>
                <div>
                    <label for="employee_code" class="block text-sm font-semibold text-[#1f2328] mb-1">Company Staff ID / Code</label>
                    <input id="employee_code" name="employee_code" type="text" value="{{ old('employee_code') }}" maxlength="64" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>
                <div>
                    <label for="job_title" class="block text-sm font-semibold text-[#1f2328] mb-1">Job Title</label>
                    <input id="job_title" name="job_title" type="text" value="{{ old('job_title') }}" maxlength="150" placeholder="e.g., Fleet Driver, Safety Officer" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>
                <div>
                    <label for="department" class="block text-sm font-semibold text-[#1f2328] mb-1">Department</label>
                    <input id="department" name="department" type="text" value="{{ old('department') }}" maxlength="120" placeholder="e.g., Logistics Operations" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>
                <div>
                    <label for="started_at" class="block text-sm font-semibold text-[#1f2328] mb-1">Employment Start Date</label>
                    <input id="started_at" name="started_at" type="date" value="{{ old('started_at', now()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm min-h-[44px]">
                </div>

                <div class="sm:col-span-2 flex items-center gap-3 pt-2">
                    <button type="submit" class="rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-5 py-2.5 text-sm font-bold text-[#101010] min-h-[44px]">Save Employee</button>
                    <a href="{{ route('company.employees.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 min-h-[44px] inline-flex items-center">Cancel</a>
                </div>
            </form>
        </div>

        <!-- Bulk CSV Import Card -->
        <div class="rounded-xl bg-white border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-bold text-[#1f2328]">Bulk Import via CSV</h2>
            <p class="text-xs text-slate-600 leading-relaxed">Upload a UTF-8 CSV file (max 200 rows, 2 MB) to add multiple employees at once.</p>
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 text-xs font-mono text-slate-700 overflow-x-auto">
                full_name,email,phone,id_number,job_title,department,employee_code
            </div>
            <form method="POST" action="{{ route('company.employees.import-csv') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div>
                    <label for="csv_file" class="block text-xs font-semibold text-[#1f2328] mb-1">Select CSV File</label>
                    <input id="csv_file" name="csv_file" type="file" accept=".csv,text/csv" required class="block w-full text-xs text-slate-700 border border-slate-300 rounded-lg p-2">
                </div>
                <button type="submit" class="w-full rounded-lg bg-[#141618] hover:bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white min-h-[44px]">
                    Import Employees CSV
                </button>
            </form>
        </div>
    </div>
</x-company-layout>
