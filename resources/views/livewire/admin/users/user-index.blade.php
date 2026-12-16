<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-ink">کاربران پنل</h1>
            <p class="mt-1 text-sm text-ink-muted">کاربران پنل با نقش دسترسی — جدا از مشتریان فروشگاه</p>
        </div>
        @can('users.create')
            <a href="{{ route('admin.users.create') }}" class="btn-primary">کاربر جدید</a>
        @endcan
    </div>

    <div class="mb-4 max-w-sm">
        <input type="search" wire:model.live.debounce.400ms="search" class="input" placeholder="نام، موبایل یا ایمیل...">
    </div>

    <div class="card-surface overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="border-b border-line bg-surface-secondary text-ink-muted">
                <tr>
                    <th class="px-4 py-3 text-right font-medium">نام</th>
                    <th class="px-4 py-3 text-right font-medium">موبایل</th>
                    <th class="px-4 py-3 text-right font-medium">نقش‌ها</th>
                    <th class="px-4 py-3 text-right font-medium">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr class="border-b border-line" wire:key="user-{{ $user->id }}">
                        <td class="px-4 py-3">{{ $user->name }}</td>
                        <td class="px-4 py-3" dir="ltr">{{ $user->mobile }}</td>
                        <td class="px-4 py-3">
                            {{ $user->roles->pluck('label')->filter()->implode('، ') ?: '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $statusLabel = match ($user->status) {
                                    'active' => 'فعال',
                                    'inactive' => 'غیرفعال',
                                    'banned' => 'مسدود',
                                    default => $user->status,
                                };
                            @endphp
                            {{ $statusLabel }}
                        </td>
                        <td class="px-4 py-3">
                            @can('users.update')
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn-ghost">ویرایش</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-ink-muted">کاربری یافت نشد.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</div>
