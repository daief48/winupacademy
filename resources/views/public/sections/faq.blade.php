@if ($faqs->isNotEmpty())
    <section id="faq" class="relative scroll-mt-20 bg-white py-16 sm:py-24">
        <div class="container-page">
            <x-public.section-heading center eyebrow="FAQ" bn="সাধারণ জিজ্ঞাসা" title="Frequently asked questions" highlight="questions" />
            <div class="mx-auto mt-10 max-w-3xl space-y-3">
                @foreach ($faqs as $faq)
                    @include('public.partials.faq-item', ['faq' => $faq])
                @endforeach
            </div>
        </div>
    </section>
@endif
