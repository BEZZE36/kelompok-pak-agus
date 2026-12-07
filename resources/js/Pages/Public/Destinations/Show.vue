<script setup>
/**
 * Show.vue - Destination Detail Page
 * Fetches data from API for SPA mode
 */
import { ref, computed, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useSeo, destinationSchema } from '@/composables/useSeo.js';
import DetailHero from './Partials/DetailHero.vue';
import DetailFullInfo from './Partials/DetailFullInfo.vue';
import DetailPricing from './Partials/DetailPricing.vue';
import DetailGallery from './Partials/DetailGallery.vue';
import DetailDescription from './Partials/DetailDescription.vue';
import DetailFacilities from './Partials/DetailFacilities.vue';
import DetailRules from './Partials/DetailRules.vue';
import DetailComments from './Partials/DetailComments.vue';
import DetailRelated from './Partials/DetailRelated.vue';
import DetailWeather from './Partials/DetailWeather.vue';

const route = useRoute();
const { updateSeo } = useSeo();

// Reactive state
const destination = ref({});
const relatedDestinations = ref([]);
const loading = ref(true);
const error = ref(null);
const user = ref(null);

// Fetch destination data from API
const fetchDestinationData = async () => {
    loading.value = true;
    error.value = null;
    
    try {
        const slug = route.params.slug;
        const response = await fetch(`/api/destinations/${slug}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Gagal memuat data destinasi');
        
        const data = await response.json();
        destination.value = data.destination || data;
        relatedDestinations.value = data.relatedDestinations || [];
        
        // Update SEO with destination data
        const dest = destination.value;
        updateSeo({
            title: dest.name,
            description: dest.short_description || dest.description?.replace(/<[^>]*>/g, '').substring(0, 160),
            image: dest.primary_image_url,
            type: 'place',
            jsonLd: destinationSchema(dest),
        });

        // Fetch current user
        try {
            const authRes = await fetch('/api/auth/user', { credentials: 'include' });
            if (authRes.ok) {
                const userData = await authRes.json();
                user.value = userData;
            }
        } catch (e) {}
    } catch (err) {
        console.error('Error fetching destination:', err);
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

onMounted(fetchDestinationData);
watch(() => route.params.slug, fetchDestinationData);
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Loading State -->
        <div v-if="loading" class="min-h-screen flex items-center justify-center bg-gradient-to-br from-emerald-600 via-teal-700 to-cyan-900">
            <div class="animate-spin rounded-full h-12 w-12 border-4 border-white border-t-transparent"></div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="min-h-screen flex items-center justify-center bg-gray-50">
            <div class="text-center">
                <p class="text-red-500 text-lg mb-4">{{ error }}</p>
                <button @click="fetchDestinationData" class="px-6 py-2 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition">Coba Lagi</button>
            </div>
        </div>

        <!-- Content -->
        <template v-else-if="destination.id">
            <!-- Hero with Cover Image -->
            <div>
                <DetailHero :destination="destination" :user="user" />
            </div>

            <!-- Main Content -->
            <section class="py-8">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                    <!-- Description (About) at TOP -->
                    <div>
                        <DetailDescription :destination="destination" />
                    </div>

                    <!-- Gallery at TOP -->
                    <div>
                        <DetailGallery :destination="destination" />
                    </div>

                    <!-- Full Info (Address, Contact, Coordinates, Stats) -->
                    <div>
                        <DetailFullInfo :destination="destination" />
                    </div>

                    <!-- Weather Prediction Card -->
                    <div>
                        <DetailWeather :destination="destination" />
                    </div>

                    <!-- Pricing: Tickets & Parking -->
                    <div>
                        <DetailPricing :destination="destination" />
                    </div>

                    <!-- Facilities & Rules Side by Side -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <DetailFacilities :destination="destination" />
                        <DetailRules :destination="destination" />
                    </div>

                    <!-- Comments & Reviews -->
                    <div>
                        <DetailComments :destination="destination" :user="user" />
                    </div>
                </div>
            </section>

            <!-- Related Destinations (IndexCard Style) -->
            <div>
                <DetailRelated :destination="destination" :related-destinations="relatedDestinations" />
            </div>
        </template>
    </div>
</template>

