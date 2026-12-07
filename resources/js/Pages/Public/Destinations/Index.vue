<script setup>
/**
 * Index.vue - Destination Listing Page
 * Fetches data from API for SPA mode
 */
import { ref, onMounted, watch, computed } from 'vue';
import { useRoute } from 'vue-router';
import IndexHero from './Partials/IndexHero.vue';
import IndexFilters from './Partials/IndexFilters.vue';
import IndexGrid from './Partials/IndexGrid.vue';
import Skeleton from '@/components/Skeleton.vue';

const route = useRoute();

// Reactive state for API data
const destinations = ref({ data: [], links: [], current_page: 1, last_page: 1, total: 0 });
const categories = ref([]);
const minPrice = ref(0);
const maxPrice = ref(1000000);
const allFacilities = ref([]);
const filters = ref({});
const totalBookings = ref(0);
const loading = ref(true);
const error = ref(null);

const fetchDestinations = async () => {
    loading.value = true;
    error.value = null;
    
    try {
        // Build query string from route query params
        const params = new URLSearchParams();
        if (route.query.search) params.append('search', route.query.search);
        if (route.query.category) params.append('category', route.query.category);
        if (route.query.sort) params.append('sort', route.query.sort);
        if (route.query.page) params.append('page', route.query.page);
        if (route.query.min_price) params.append('min_price', route.query.min_price);
        if (route.query.max_price) params.append('max_price', route.query.max_price);
        
        const url = `/api/destinations${params.toString() ? '?' + params.toString() : ''}`;
        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Gagal memuat data destinasi');
        
        const data = await response.json();
        destinations.value = data.destinations;
        categories.value = data.categories || [];
        minPrice.value = data.minPrice || 0;
        maxPrice.value = data.maxPrice || 1000000;
        allFacilities.value = data.allFacilities || [];
        filters.value = data.filters || {};
        totalBookings.value = data.totalBookings || 0;
        averageRating.value = data.averageRating || 4.8;
    } catch (err) {
        console.error('Error fetching destinations:', err);
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

onMounted(fetchDestinations);

// Re-fetch when route query changes (filters, page)
watch(() => route.query, fetchDestinations, { deep: true });

// Calculate stats
const totalDestinations = computed(() => destinations.value.total || 0);
const averageRating = ref(4.8);
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Premium Hero -->
        <div>
            <IndexHero 
                :total-destinations="totalDestinations" 
                :average-rating="averageRating" 
                :total-bookings="totalBookings"
            />
        </div>

        <!-- Loading State using Skeleton Loader -->
        <div v-if="loading" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <!-- Skeleton Sidebar (Filters) -->
                <div class="hidden md:block col-span-1">
                    <Skeleton type="card" height="300px" />
                </div>
                <!-- Skeleton Main Grid -->
                <div class="col-span-1 md:col-span-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                        <Skeleton v-for="i in 6" :key="i" type="card" height="250px" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="text-center py-20">
            <p class="text-red-500 text-lg">{{ error }}</p>
            <button @click="fetchDestinations" class="mt-4 px-6 py-2 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition">
                Coba Lagi
            </button>
        </div>

        <template v-else>
            <!-- Sticky Filters -->
            <div>
                <IndexFilters 
                    :categories="categories" 
                    :filters="filters"
                    :min-price="minPrice"
                    :max-price="maxPrice"
                    :all-facilities="allFacilities"
                />
            </div>

            <!-- Destination Grid -->
            <div>
                <IndexGrid 
                    :destinations="destinations" 
                />
            </div>
        </template>
    </div>
</template>
