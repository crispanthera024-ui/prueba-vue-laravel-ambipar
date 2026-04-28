<script setup lang="ts">
import { ref } from 'vue';

interface Props {
    title?: string;
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Embedded Vue Component',
});

const count = ref(0);
</script>

<template>
    <section class="mx-auto max-w-xl rounded-xl border border-slate-300 bg-white p-6 shadow-sm">
        <h2 class="text-xl font-semibold text-slate-900">{{ props.title }}</h2>
        <p class="mt-2 text-slate-600">
            This Vue component is rendered inside a Laravel Blade view.
        </p>

        <div class="mt-5 flex items-center gap-3">
            <button
                type="button"
                class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700"
                @click="count++"
            >
                Increment
            </button>
            <span class="text-sm text-slate-700">Count: {{ count }}</span>
        </div>
    </section>
</template>
