<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: "" },
});
</script>

<template>
    <div class="flex min-h-screen items-center justify-center px-4 py-12">
        <div class="w-full max-w-md rounded-2xl border border-white/10 bg-slate-900 p-8 shadow-2xl">
            <h1 class="text-2xl font-bold text-white">{{ title }}</h1>
            <p v-if="description" class="mt-2 text-sm text-slate-400">{{ description }}</p>
            <div class="mt-6">
                <slot />
            </div>
        </div>
    </div>
</template>
