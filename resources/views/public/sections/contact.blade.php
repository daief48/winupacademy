<section id="contact" class="scroll-mt-20 py-12 sm:py-16">
    <div class="container-page grid grid-cols-1 gap-10 lg:grid-cols-12">
        <x-public.section-heading class="lg:col-span-5"
            :eyebrow="$S('contact.eyebrow') ?: 'Contact'"
            :title="$S('contact.title') ?: 'Questions? Talk to us'"
            :highlight="$S('contact.highlight') ?: 'Talk to us'"
            :subtitle="$S('contact.subtitle') ?: 'Ask about the course, payment or access and we will help.'" />
        <div class="lg:col-span-7" data-reveal>
            @include('public.partials.contact-details')
            <p class="mt-6"><x-button :href="route('contact')">{{ $S('contact.cta_text') ?: 'Send us a message' }}</x-button></p>
        </div>
    </div>
</section>
