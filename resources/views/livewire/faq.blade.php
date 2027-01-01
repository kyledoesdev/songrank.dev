@use('App\Seo\Organization')

<div class="mx-auto w-full max-w-3xl space-y-4 py-4" x-data="{ open: @js($this->faqs->first()?->id) }">
    <x-card class="p-6 text-center sm:p-8">
        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-purple-100 text-purple-600">
            <flux:icon.question-mark-circle variant="mini" class="icon-inline text-2xl" />
        </div>
        <h1 class="mt-3 text-2xl font-semibold text-zinc-800 sm:text-3xl">Frequently Asked Questions</h1>
        <p class="mt-1 text-sm text-zinc-500 sm:text-base">How ranking works, what's free and what Pro adds.</p>
    </x-card>

    @if ($this->faqs->isNotEmpty())
        <div class="space-y-3">
            @foreach ($this->faqs as $faq)
                <x-card
                    class="border-l-4 transition-colors"
                    x-bind:class="open === {{ $faq->id }} ? 'border-purple-400' : 'border-transparent'"
                    wire:key="faq-{{ $faq->id }}"
                >
                    <h2>
                        <button
                            type="button"
                            x-on:click="open = open === {{ $faq->id }} ? null : {{ $faq->id }}"
                            x-bind:aria-expanded="open === {{ $faq->id }}"
                            aria-controls="faq-{{ $faq->id }}-answer"
                            class="flex min-h-14 w-full cursor-pointer items-center justify-between gap-4 px-4 py-3 text-left font-semibold text-zinc-800 transition-colors hover:text-purple-600 sm:px-6"
                        >
                            <span>{{ $faq->question }}</span>
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-full transition"
                                x-bind:class="open === {{ $faq->id }} ? 'rotate-180 bg-purple-100 text-purple-600' : 'bg-zinc-100 text-zinc-500'"
                            >
                                <flux:icon.chevron-down variant="mini" class="size-5" />
                            </span>
                        </button>
                    </h2>

                    <div id="faq-{{ $faq->id }}-answer" x-show="open === {{ $faq->id }}" x-collapse x-cloak>
                        <article class="prose prose-zinc max-w-none px-4 pb-5 prose-a:text-purple-600 prose-p:first:mt-0 prose-p:last:mb-0 sm:px-6">
                            {!! $faq->text !!}
                        </article>
                    </div>
                </x-card>
            @endforeach
        </div>
    @else
        <x-card class="p-6 text-center text-zinc-500">No FAQs available at this time.</x-card>
    @endif

    <x-card class="flex flex-col items-center justify-between gap-4 p-6 text-center sm:flex-row sm:text-left">
        <div>
            <h2 class="font-semibold text-zinc-800">Still have a question?</h2>
            <p class="text-sm text-zinc-500">Come ask in the Discord.</p>
        </div>
        <a href="{{ Organization::DISCORD_URL }}" target="_blank" rel="noopener" class="btn-primary mx-0 my-0 inline-flex min-h-11 shrink-0 items-center gap-2 px-4 text-sm font-medium">
            <flux:icon.brand.discord variant="mini" class="icon-inline" />
            Join the Discord
        </a>
    </x-card>
</div>
