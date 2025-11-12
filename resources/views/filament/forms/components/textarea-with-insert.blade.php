<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div x-data="{ state: $wire.$entangle('{{ $getStatePath() }}') }" class="w-full">
        <div class="mb-3 w-full">
            <button
                type="button"
                @click="state = (state || '') + '{prompt}'"
                class="fi-btn relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 rounded-lg fi-color-custom fi-btn-color-primary fi-size-md fi-btn-size-md gap-1.5 px-3 py-2 text-sm inline-grid shadow-sm bg-custom-600 text-white hover:bg-custom-500 focus-visible:ring-custom-500/50 dark:bg-custom-500 dark:hover:bg-custom-400 dark:focus-visible:ring-custom-400/50 fi-ac-action fi-ac-btn-action w-full"
                style="--c-400:var(--primary-400);--c-500:var(--primary-500);--c-600:var(--primary-600);"
            >
                <svg class="fi-btn-icon transition duration-75 h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"></path>
                </svg>
                <span class="fi-btn-label">Insert {prompt}</span>
            </button>
        </div>
        
        <div class="w-full">
            <textarea
                x-model="state"
                {{ $attributes->merge($getExtraAttributes())->class([
                    'fi-input block w-full py-3 px-3 text-base text-gray-950 transition duration-75 placeholder:text-gray-400 disabled:text-gray-500 disabled:[-webkit-text-fill-color:theme(colors.gray.500)] disabled:placeholder:[-webkit-text-fill-color:theme(colors.gray.400)] dark:text-white dark:placeholder:text-gray-500 dark:disabled:text-gray-400 dark:disabled:[-webkit-text-fill-color:theme(colors.gray.400)] dark:disabled:placeholder:[-webkit-text-fill-color:theme(colors.gray.500)] sm:text-sm sm:leading-6 bg-white dark:bg-white/5 rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/20 focus:ring-2 focus:ring-primary-600 dark:focus:ring-primary-500 border-0',
                ]) }}
                rows="{{ $getRows() }}"
                placeholder="{{ $getPlaceholder() }}"
                {{ $isRequired() ? 'required' : '' }}
            ></textarea>
        </div>
    </div>
</x-dynamic-component>
