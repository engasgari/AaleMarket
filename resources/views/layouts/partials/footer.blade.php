<footer class="storefront-footer mt-auto border-t border-line bg-surface-secondary">
    <div class="container-store py-8 md:py-12">
        <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4 md:gap-10">
            <div>
                <div class="text-lg font-semibold text-primary mb-3">آله مارکت</div>
                <p class="text-sm leading-7 text-ink-muted">
                    فروشگاه آنلاین آله مارکت — تأمین‌کننده تجهیزات الکترونیکی، شبکه، دوربین مداربسته و اتوماسیون صنعتی.
                </p>
            </div>

            <div>
                <h3 class="mb-3 text-sm font-semibold text-ink">دسترسی سریع</h3>
                <ul class="space-y-2 text-sm text-ink-muted">
                    <li><a href="{{ url('/categories') }}" class="hover:text-ink">دسته‌بندی‌ها</a></li>
                    <li><a href="{{ url('/products') }}" class="hover:text-ink">محصولات</a></li>
                    <li><a href="{{ url('/cart') }}" class="hover:text-ink">سبد خرید</a></li>
                    <li><a href="{{ url('/account') }}" class="hover:text-ink">حساب کاربری</a></li>
                </ul>
            </div>

            <div>
                <h3 class="mb-3 text-sm font-semibold text-ink">راهنما</h3>
                <ul class="space-y-2 text-sm text-ink-muted">
                    <li><a href="{{ route('pages.shopping-guide') }}" class="hover:text-ink">راهنمای خرید</a></li>
                    <li><a href="{{ route('pages.privacy') }}" class="hover:text-ink">حریم خصوصی</a></li>
                    <li><a href="{{ route('pages.terms') }}" class="hover:text-ink">قوانین و مقررات</a></li>
                </ul>
            </div>

            <div>
                <h3 class="mb-3 text-sm font-semibold text-ink">تماس با ما</h3>
                <ul class="space-y-2 text-sm text-ink-muted">
                    <li>وب‌سایت: <a href="https://shop.aale.ir" class="hover:text-ink">shop.aale.ir</a></li>
                    <li>شرکت: بیکران پایش آله</li>
                </ul>
            </div>
        </div>

        <div class="storefront-footer-bar mt-10 border-t border-line pt-6">
            <p class="text-center text-xs text-ink-muted sm:text-start">
                © {{ \Hekmatinasser\Verta\Verta::now()->format('Y') }} بیکران پایش آله. تمامی حقوق محفوظ است.
            </p>
            <a
                referrerpolicy="origin"
                target="_blank"
                rel="noopener"
                href="https://trustseal.enamad.ir/?id=9378099&Code=Q35q5DSyP4Jo7f4kb8u88Vrm6P0iF3rq"
                class="enamad-seal"
                aria-label="نماد اعتماد الکترونیکی اینماد"
            >
                <img
                    referrerpolicy="origin"
                    src="https://trustseal.enamad.ir/logo.aspx?id=9378099&Code=Q35q5DSyP4Jo7f4kb8u88Vrm6P0iF3rq"
                    alt="نماد اعتماد الکترونیکی اینماد"
                    width="108"
                    height="108"
                    code="Q35q5DSyP4Jo7f4kb8u88Vrm6P0iF3rq"
                    data-fallback="{{ asset('images/brand/enamad-logo.png') }}"
                    onerror="if (this.dataset.fallback) { this.src = this.dataset.fallback; this.removeAttribute('data-fallback'); }"
                >
            </a>
        </div>
    </div>
</footer>
