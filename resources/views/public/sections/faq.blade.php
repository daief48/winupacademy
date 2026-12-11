@if ($faqs->isNotEmpty())
    <section id="faq" class="scroll-mt-20 bg-white py-14 sm:py-20">
        <div class="container-page">
            <x-public.section-heading center eyebrow="FAQ" bn="সাধারণ জিজ্ঞাসা" title="Frequently asked questions" />
            <div class="mx-auto mt-8 max-w-3xl space-y-3">
                @foreach ($faqs as $faq)
                    @include('public.partials.faq-item', ['faq' => $faq])
                @endforeach
            </div>
        </div>
    </section>
@endif
