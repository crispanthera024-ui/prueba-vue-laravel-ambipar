
<script setup lang="ts">
import axios from 'axios';
import { ref } from 'vue';
import { SavedRoute, SavedRoutesResponse } from '../Interfaces/saveRoutes';

const savedRoutes = ref<SavedRoute[]>([]);
const isLoadingRoutes = ref(false);


const loadSavedRoutes = async (): Promise<void> => {
    isLoadingRoutes.value = true;

    try {
        const response = await axios.get<SavedRoutesResponse>('/routes');
        savedRoutes.value = response.data.routes;
    } catch (error) {
        savedRoutes.value = [];
    } finally {
        isLoadingRoutes.value = false;
    }
};

</script>
<template>
    <aside class="rounded-lg border border-slate-300 bg-white p-4 shadow-sm">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h3 class="text-lg font-semibold text-slate-900">Current Routes</h3>
            <button
                type="button"
                class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50"
                @click="loadSavedRoutes"
            >
                Refresh
            </button>
        </div>

        <p v-if="isLoadingRoutes" class="text-sm text-slate-500">
            Loading routes...
        </p>

        <p v-else-if="savedRoutes.length === 0" class="text-sm text-slate-500">
            No routes have been saved yet.
        </p>

        <ul v-else class="space-y-3">
            <li
                v-for="route in savedRoutes"
                :key="route.id"
                class="rounded-lg border border-slate-200 bg-slate-50 p-3"
            >
                <p class="text-sm font-semibold text-slate-900">
                    {{ route.origin ?? "Unknown origin" }} ->
                    {{ route.destination ?? "Unknown destination" }}
                </p>
                <p class="mt-1 text-xs text-slate-600">
                    Distance: {{ route.distance_km }} km
                </p>
                <p class="text-xs text-slate-600">
                    Duration: {{ route.duration_minutes }} minutes
                </p>
                <p class="text-xs text-slate-600">Status: {{ route.status }}</p>
                <p v-if="route.created_at" class="mt-1 text-xs text-slate-500">
                    Created: {{ route.created_at }}
                </p>
            </li>
        </ul>
    </aside>
</template>
