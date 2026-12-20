<aside class="mt-10 overflow-hidden rounded-2xl border border-line bg-surface">
    <div class="border-b border-line bg-surface-secondary px-5 py-3">
        <h2 class="text-sm font-semibold text-ink">سایر صفحات راهنما</h2>
    </div>
    <div class="grid gap-0 sm:grid-cols-3">
        <a href="{{ route('pages.shopping-guide') }}"
           @class([
               'flex items-center gap-3 px-5 py-4 transition hover:bg-primary/5',
               'bg-primary/5' => request()->routeIs('pages.shopping-guide'),
               'border-b border-line sm:border-b-0 sm:border-l' => true,
           ])>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
            </span>
            <span>
                <span class="block text-sm font-medium text-ink">راهنمای خرید</span>
                <span class="mt-0.5 block text-xs text-ink-muted">مراحل خرید در سایت</span>
            </span>
        </a>
        <a href="{{ route('pages.privacy') }}"
           @class([
               'flex items-center gap-3 px-5 py-4 transition hover:bg-primary/5',
               'bg-primary/5' => request()->routeIs('pages.privacy'),
               'border-b border-line sm:border-b-0 sm:border-l' => true,
           ])>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
            </span>
            <span>
                <span class="block text-sm font-medium text-ink">حریم خصوصی</span>
                <span class="mt-0.5 block text-xs text-ink-muted">محافظت از اطلاعات</span>
            </span>
        </a>
        <a href="{{ route('pages.terms') }}"
           @class([
               'flex items-center gap-3 px-5 py-4 transition hover:bg-primary/5',
               'bg-primary/5' => request()->routeIs('pages.terms'),
           ])>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <i class="fa-solid fa-scale-balanced" aria-hidden="true"></i>
            </span>
            <span>
                <span class="block text-sm font-medium text-ink">قوانین و مقررات</span>
                <span class="mt-0.5 block text-xs text-ink-muted">شرایط استفاده و خرید</span>
            </span>
        </a>
    </div>
</aside>
