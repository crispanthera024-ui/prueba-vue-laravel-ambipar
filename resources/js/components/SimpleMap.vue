<script setup lang="ts">
import axios from 'axios';
import { computed, nextTick, onMounted, ref, shallowRef, watch } from 'vue';
import { LCircleMarker, LMap, LPolyline, LTileLayer } from '@vue-leaflet/vue-leaflet';
import { TYPE, useToast } from 'vue-toastification';
import { latLngBounds, type Map as LeafletMap } from 'leaflet';
import { CalculateRouteResponse, SavedRoute, SavedRoutesResponse } from '../Interfaces/saveRoutes';

interface Props {
    latitude?: number;
    longitude?: number;
    zoom?: number;
}

const props = withDefaults(defineProps<Props>(), {
    latitude: 4.711,
    longitude: -74.0721,
    zoom: 12,
});

const origin = ref('');
const destination = ref('');
const isSubmitting = ref(false);
const requestMessage = ref('');
const routeCoordinates = ref<Array<[number, number]>>([]);
const distanceKm = ref<number | null>(null);
const durationMinutes = ref<number | null>(null);
const mapCenter = ref<[number, number]>([props.latitude, props.longitude]);
const mapZoom = ref<number>(props.zoom);
const mapInstance = shallowRef<LeafletMap | null>(null);
const savedRoutes = ref<SavedRoute[]>([]);
const isLoadingRoutes = ref(false);
const toast = useToast();





const sampleNodes = [
    { id: 'Sogamoso', lat: 5.7183, lng: -72.9339, name: 'Sogamoso' },
    { id: 'Duitama', lat: 5.8245, lng: -73.0341, name: 'Duitama' },
    { id: 'Paipa', lat: 5.7801, lng: -73.1175, name: 'Paipa' },
    { id: 'Tunja', lat: 5.5353, lng: -73.3678, name: 'Tunja' },
];

const sampleEdges = [
    { from: 'Sogamoso', to: 'Duitama', weight: 1.1 },
    { from: 'Duitama', to: 'Paipa', weight: 0.9 },
    { from: 'Sogamoso', to: 'Tunja', weight: 2.2 },
    { from: 'Tunja', to: 'Paipa', weight: 1.0 },
    { from: 'Paipa', to: 'Duitama', weight: 0.8 },
];

const tileUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

const startPoint = computed<[number, number] | null>(() => {
    return routeCoordinates.value.length > 0 ? routeCoordinates.value[0] : null;
});

const endPoint = computed<[number, number] | null>(() => {
    return routeCoordinates.value.length > 1
        ? routeCoordinates.value[routeCoordinates.value.length - 1]
        : null;
});

const handleMapReady = (leafletMap: LeafletMap): void => {
    mapInstance.value = leafletMap;
};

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

watch(routeCoordinates, async (coordinates) => {
    if (!mapInstance.value || coordinates.length === 0) {
        return;
    }

    await nextTick();

    if (coordinates.length === 1) {
        mapCenter.value = coordinates[0];
        mapZoom.value = 13;
        mapInstance.value.flyTo(coordinates[0], 13, {
            animate: true,
            duration: 1.2,
        });
        return;
    }

    const bounds = latLngBounds(coordinates);
    const boundsCenter = bounds.getCenter();
    mapCenter.value = [boundsCenter.lat, boundsCenter.lng];
    mapZoom.value = mapInstance.value.getBoundsZoom(bounds);
    mapInstance.value.flyToBounds(bounds, {
        animate: true,
        duration: 1.4,
        padding: [30, 30],
    });
});

onMounted(() => {
    void loadSavedRoutes();
});

const handleCalculateRoute = async (): Promise<void> => {
    requestMessage.value = '';
    routeCoordinates.value = [];
    distanceKm.value = null;
    durationMinutes.value = null;
    mapCenter.value = [props.latitude, props.longitude];
    mapZoom.value = props.zoom;

    if (!origin.value.trim() || !destination.value.trim()) {
        requestMessage.value = 'Origin and destination are required. Example: Sogamoso, Duitama, Paipa, Tunja.';
        return;
    }

    isSubmitting.value = true;

    const loadingToastId = toast('Calculating route...', {
        timeout: false,
        closeOnClick: false,
        draggable: false,
    });

    try {
        const response = await axios.post<CalculateRouteResponse>('/routes/calculate', {
            origin: origin.value.trim(),
            destination: destination.value.trim(),
            nodes: sampleNodes,
            edges: sampleEdges,
        });

        routeCoordinates.value = response.data.coordinates.map((coordinate) => [coordinate.lat, coordinate.lng]);
        distanceKm.value = response.data.distance_km;
        durationMinutes.value = response.data.duration_minutes;
        requestMessage.value = `${response.data.message} Total weight: ${response.data.total_weight}.`;

        toast.update(loadingToastId, {
            content: 'Route calculated successfully.',
            options: {
                type: TYPE.SUCCESS,
                timeout: 2500,
                closeOnClick: true,
            },
        });

    } catch (error) {
        if (axios.isAxiosError(error)) {
            requestMessage.value = error.response?.data?.message ?? 'Could not calculate route.';
        } else {
            requestMessage.value = 'Could not calculate route.';
        }
        distanceKm.value = null;
        durationMinutes.value = null;

        toast.update(loadingToastId, {
            content: requestMessage.value,
            options: {
                type: TYPE.ERROR,
                timeout: 3500,
                closeOnClick: true,
            },
        });

    } finally {
        isSubmitting.value = false;
    }
};

const saveRoute = async (): Promise<void> => {
    const loadingToastId = toast('Saving route...', {
        timeout: false,
        closeOnClick: false,
        draggable: false,
    });

    if (routeCoordinates.value.length < 2 || distanceKm.value === null || durationMinutes.value === null) {
        const message = 'Calculate the route before saving.';

        toast.update(loadingToastId, {
            content: message,
            options: {
                type: TYPE.ERROR,
                timeout: 3000,
                closeOnClick: true,
            },
        });

        requestMessage.value = message;
        return;
    }

    try {
       const { data }  = await axios.post('/routes', {
            origin: origin.value.trim(),
            destination: destination.value.trim(),
            coordinates: routeCoordinates.value.map(([lat, lng]) => ({
                lat,
                lng,
            })),
            distance_km: distanceKm.value,
            duration_minutes: durationMinutes.value,
            edges: sampleEdges,
        });

        
        if (data.success) {
            origin.value = '';
            destination.value = '';
            routeCoordinates.value = [];
            mapCenter.value = [props.latitude, props.longitude];
            mapZoom.value = props.zoom;
            await loadSavedRoutes();
            toast.update(loadingToastId, {
                content: 'Route saved successfully.',
                options: {
                    type: TYPE.SUCCESS,
                    timeout: 2500,
                    closeOnClick: true,
                },
            });
        }

        requestMessage.value = 'Route saved successfully.';
    } catch (error) {
        let message = 'Could not save route.';

        if (axios.isAxiosError(error)) {
            message = error.response?.data?.message ?? message;
        }

        toast.update(loadingToastId, {
            content: message,
            options: {
                type: TYPE.ERROR,
                timeout: 3500,
                closeOnClick: true,
            },
        });

        requestMessage.value = message;
    }
}



</script>

<template>
    <section class="mx-auto grid w-full max-w-6xl gap-6 lg:grid-cols-[minmax(0,2fr)_360px]">
        <div class="rounded-lg border border-slate-300 bg-white p-4 shadow-sm">
            <div class="mb-4 grid gap-3 md:grid-cols-2 grid-cols-1">
            <div class="md:col-span-1 col-span-2">
                <label for="origin-input" class="mb-1 block text-sm font-medium text-slate-700">Origin</label>
                <input
                    v-model="origin"
                    id="origin-input"
                    type="text"
                    placeholder="Sogamoso"
                    class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-400 focus:outline-none"
                />
            </div>
            <div>
                <label for="destination-input" class="mb-1 block text-sm font-medium text-slate-700">Destination</label>
                <input
                    v-model="destination"
                    id="destination-input"
                    type="text"
                    placeholder="Duitama"
                    class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-400 focus:outline-none"
                />
            </div>

            <div class="col-span-2">
                <button
                    type="button"
                    class="mt-2 w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="isSubmitting"
                    @click="handleCalculateRoute"
                >
                    {{ isSubmitting ? 'Sending...' : 'Calculate Route' }}
                </button>
                <p v-if="requestMessage" class="mt-2 text-sm text-slate-600">
                    {{ requestMessage }}
                </p>
            </div>

                <div v-if="routeCoordinates.length > 0" class="col-span-2">
                    <div v-if="distanceKm !== null && durationMinutes !== null" class="mb-3 rounded-md border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
                        <p><strong>Total distance:</strong> {{ distanceKm }} km</p>
                        <p><strong>Estimated duration:</strong> {{ durationMinutes }} minutes</p>
                    </div>

                    <h4 class="mb-2 text-md font-semibold text-slate-900">Route Coordinates:</h4>
                    <ul class="list-disc list-inside text-sm text-slate-700">
                        <li v-for="(coord, index) in routeCoordinates" :key="index">
                            Latitude: {{ coord[0] }}, Longitude: {{ coord[1] }}
                        </li>
                    </ul>

                    <button 
                        class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded border-t-green-400 w-full"
                        @click="saveRoute"
                    >
                        Save Route
                    </button>

                </div>
            </div>

            <LMap
                :zoom="mapZoom"
                :center="mapCenter"
                style="height: 350px; width: 100%"
                @ready="handleMapReady"
            >
                <LTileLayer
                    :url="tileUrl"
                    attribution="&copy; OpenStreetMap contributors"
                />
                <LCircleMarker :lat-lng="mapCenter" :radius="6" color="#0f766e" />
                <LPolyline
                    v-if="routeCoordinates.length > 1"
                    :lat-lngs="routeCoordinates"
                    color="#2563eb"
                    :weight="5"
                />
                <LCircleMarker v-if="startPoint" :lat-lng="startPoint" :radius="8" color="#16a34a" />
                <LCircleMarker v-if="endPoint" :lat-lng="endPoint" :radius="8" color="#dc2626" />
            </LMap>
        </div>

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

            <p v-if="isLoadingRoutes" class="text-sm text-slate-500">Loading routes...</p>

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
                        {{ route.origin ?? 'Unknown origin' }} -> {{ route.destination ?? 'Unknown destination' }}
                    </p>
                    <p class="mt-1 text-xs text-slate-600">Distance: {{ route.distance_km }} km</p>
                    <p class="text-xs text-slate-600">Duration: {{ route.duration_minutes }} minutes</p>
                    <p class="text-xs text-slate-600">Status: {{ route.status }}</p>
                    <p v-if="route.created_at" class="mt-1 text-xs text-slate-500">Created: {{ route.created_at }}</p>
                </li>
            </ul>
        </aside>
    </section>
</template>
