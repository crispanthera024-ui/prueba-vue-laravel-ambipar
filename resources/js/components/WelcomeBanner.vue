<script setup lang="ts">
interface Props {
    appName?: string;
}

const props = withDefaults(defineProps<Props>(), {
    appName: 'Laravel',
});
</script>

<template>
    <section class="mx-auto w-full max-w-4xl rounded-lg border border-emerald-200 bg-emerald-50 px-5 py-4 text-emerald-900 shadow-sm">
        <p class="text-sm font-medium uppercase tracking-wide text-emerald-700">Welcome</p>
        <h2 class="mt-1 text-xl font-semibold">Welcome to {{ props.appName }}</h2>
        <p class="mt-2 text-sm text-emerald-800">
            Your Vue component is now connected to a Laravel Blade view.
        </p>
    </section>
</template>
