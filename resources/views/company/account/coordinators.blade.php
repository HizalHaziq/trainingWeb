<x-company-layout title="Authorized Coordinators" :coordinator="$coordinator" :company="$company">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-xl bg-white border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-bold text-[#1f2328]">Company Portal Representatives</h2>
                <p class="text-xs text-slate-500 mt-0.5">All new coordinators require MIROS staff verification before gaining portal access.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="py-3 px-4">Representative</th>
                            <th scope="col" class="py-3 px-4">Role</th>
                            <th scope="col" class="py-3 px-4">Status</th>
                            <th scope="col" class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($coordinators as $item)
                            <tr>
                                <td class="py-3.5 px-4">
                                    <p class="font-semibold text-[#1f2328]">{{ $item->user?->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->user?->email }} &middot; {{ $item->position }}</p>
                                </td>
                                <td class="py-3.5 px-4 text-xs font-medium text-slate-700">{{ $item->role->label() }}</td>
                                <td class="py-3.5 px-4">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                        'bg-emerald-50 text-emerald-800 border border-emerald-200' => $item->isApproved(),
                                        'bg-amber-50 text-amber-900 border border-amber-200' => $item->isPendingApproval(),
                                        'bg-red-50 text-red-700 border border-red-200' => $item->isRejected(),
                                        'bg-slate-100 text-slate-600 border border-slate-200' => $item->isSuspended(),
                                    ])>{{ $item->status->label() }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    @if($item->isApproved() && $item->id !== $coordinator->id)
                                        <form method="POST" action="{{ route('company.coordinators.suspend', $item) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Suspend</button>
                                        </form>
                                    @else
                                        <span class="text-xs font-medium text-slate-600">{{ $item->id === $coordinator->id ? 'You' : '—' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if(\App\Models\Registration::supportsCompanyApproval())
            <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900">
                <h2 class="text-base font-bold">Booking permissions</h2>
                <div class="mt-3 divide-y divide-slate-200 dark:divide-slate-700">
                    @foreach($coordinators->filter(fn ($member) => $member->isApproved()) as $item)
                        <form method="POST" action="{{ route('company.coordinators.booking-permissions', $item) }}" class="space-y-2 py-3">
                            @csrf
                            @method('PUT')
                            <fieldset>
                                <legend class="font-semibold">{{ $item->user?->name }}</legend>
                                @if(!$item->role->canManageCoordinators())
                                    <label class="flex min-h-11 items-center gap-2">
                                        <input type="checkbox" name="approve" value="1" @checked($item->canApproveBookings())> Approve company bookings
                                    </label>
                                    <label class="flex min-h-11 items-center gap-2">
                                        <input type="checkbox" name="billing" value="1" @checked($item->canManageBookingBilling())> Pay invoices and download receipts
                                    </label>
                                @endif
                                <label class="flex min-h-11 items-center gap-2">
                                    <input type="checkbox" name="self_approve" value="1" @checked($item->booking_permissions['self_approve'] ?? false)>
                                    Allow approving bookings they submit
                                </label>
                            </fieldset>
                            <button class="min-h-11 rounded-lg border border-current px-4 font-semibold">Save permissions</button>
                        </form>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="rounded-xl bg-white border border-slate-200 p-5 space-y-4">
            <h2 class="text-base font-bold text-[#1f2328]">Request Additional Coordinator</h2>
            <p class="text-xs text-slate-600">Submitted coordinators remain Pending Approval until verified by MIROS staff.</p>
            <form method="POST" action="{{ route('company.coordinators.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="coord_name" class="block text-xs font-semibold text-[#1f2328] mb-1">Full Name *</label>
                    <input id="coord_name" name="name" type="text" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm min-h-[42px]">
                </div>
                <div>
                    <label for="coord_email" class="block text-xs font-semibold text-[#1f2328] mb-1">Login Email *</label>
                    <input id="coord_email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm min-h-[42px]">
                </div>
                <div>
                    <label for="coord_position" class="block text-xs font-semibold text-[#1f2328] mb-1">Position *</label>
                    <input id="coord_position" name="position" type="text" value="{{ old('position') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm min-h-[42px]">
                </div>
                <div>
                    <label for="coord_role" class="block text-xs font-semibold text-[#1f2328] mb-1">Portal Role *</label>
                    <select id="coord_role" name="role" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm min-h-[42px]">
                        <option value="coordinator">Training Coordinator (Manage Employees &amp; Bookings)</option>
                        <option value="certificate_viewer">Certificate Viewer (Read-Only &amp; Downloads)</option>
                    </select>
                </div>
                <div>
                    <label for="coord_password" class="block text-xs font-semibold text-[#1f2328] mb-1">Initial Strong Password *</label>
                    <input id="coord_password" name="password" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm min-h-[42px]">
                </div>
                <div>
                    <label for="coord_password_confirmation" class="block text-xs font-semibold text-[#1f2328] mb-1">Confirm Password *</label>
                    <input id="coord_password_confirmation" name="password_confirmation" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm min-h-[42px]">
                </div>
                <button type="submit" class="w-full rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-4 py-2.5 text-sm font-bold text-[#101010] min-h-[44px]">Submit for MIROS Approval</button>
            </form>
        </div>
    </div>
</x-company-layout>
