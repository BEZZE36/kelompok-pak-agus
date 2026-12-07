<script setup>
/**
 * DetailWeather.vue - Weather Prediction Card
 * Uses Open-Meteo API (free, no API key required)
 */
import { ref, onMounted, computed, nextTick } from 'vue';
import { gsap } from 'gsap';
import { 
    Sun, Cloud, CloudRain, CloudSnow, CloudLightning, CloudFog, Wind, 
    Thermometer, Droplets, Eye, Clock, Calendar, CheckCircle
} from '@/components/Icons';

const props = defineProps({
    destination: { type: Object, required: true }
});

const weatherCardRef = ref(null);
const loading = ref(true);
const error = ref(null);
const weatherData = ref(null);
const forecast = ref([]);

// Weather code to icon and description mapping (Open-Meteo WMO codes)
const weatherCodes = {
    0: { icon: Sun, label: 'Cerah', color: 'text-amber-500', bgColor: 'from-amber-400 to-orange-500' },
    1: { icon: Sun, label: 'Cerah Berawan', color: 'text-amber-400', bgColor: 'from-amber-300 to-orange-400' },
    2: { icon: Cloud, label: 'Berawan Sebagian', color: 'text-gray-400', bgColor: 'from-gray-300 to-gray-400' },
    3: { icon: Cloud, label: 'Berawan', color: 'text-gray-500', bgColor: 'from-gray-400 to-gray-500' },
    45: { icon: CloudFog, label: 'Berkabut', color: 'text-gray-400', bgColor: 'from-gray-300 to-gray-400' },
    48: { icon: CloudFog, label: 'Kabut Tebal', color: 'text-gray-500', bgColor: 'from-gray-400 to-gray-500' },
    51: { icon: CloudRain, label: 'Gerimis Ringan', color: 'text-blue-400', bgColor: 'from-blue-300 to-blue-400' },
    53: { icon: CloudRain, label: 'Gerimis', color: 'text-blue-500', bgColor: 'from-blue-400 to-blue-500' },
    55: { icon: CloudRain, label: 'Gerimis Lebat', color: 'text-blue-600', bgColor: 'from-blue-500 to-blue-600' },
    61: { icon: CloudRain, label: 'Hujan Ringan', color: 'text-blue-400', bgColor: 'from-blue-300 to-cyan-400' },
    63: { icon: CloudRain, label: 'Hujan', color: 'text-blue-500', bgColor: 'from-blue-400 to-cyan-500' },
    65: { icon: CloudRain, label: 'Hujan Lebat', color: 'text-blue-600', bgColor: 'from-blue-500 to-cyan-600' },
    80: { icon: CloudRain, label: 'Hujan Sebentar', color: 'text-blue-400', bgColor: 'from-blue-300 to-blue-400' },
    81: { icon: CloudRain, label: 'Hujan Deras', color: 'text-blue-500', bgColor: 'from-blue-400 to-blue-500' },
    82: { icon: CloudRain, label: 'Hujan Ekstrem', color: 'text-blue-700', bgColor: 'from-blue-600 to-blue-700' },
    95: { icon: CloudLightning, label: 'Hujan Petir', color: 'text-purple-500', bgColor: 'from-purple-400 to-purple-600' },
    96: { icon: CloudLightning, label: 'Hujan Petir + Es', color: 'text-purple-600', bgColor: 'from-purple-500 to-purple-700' },
    99: { icon: CloudLightning, label: 'Badai Petir', color: 'text-purple-700', bgColor: 'from-purple-600 to-purple-800' },
};

const getWeatherInfo = (code) => weatherCodes[code] || weatherCodes[0];

// Parse operating hours to check if a day is open
const getOperatingHours = () => {
    const hours = props.destination.operating_hours;
    if (!hours) return null;
    if (typeof hours === 'string') {
        try { return JSON.parse(hours); } catch (e) { return null; }
    }
    return hours;
};

// Check if destination is open on a specific day
const isDayOpen = (date) => {
    const hours = getOperatingHours();
    if (!hours) return true; // Assume open if no data
    
    const dayNames = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
    const dayIndex = new Date(date).getDay();
    const dayData = hours[dayNames[dayIndex]];
    
    return dayData?.active ?? true;
};

// Determine best time to visit based on weather AND operating hours
const bestTimeToVisit = computed(() => {
    if (!forecast.value.length) return null;
    
    // Find the day with best weather (clear sky or partly cloudy, lowest precipitation probability)
    // AND destination is open on that day
    let bestDay = null;
    let bestScore = -Infinity;
    
    forecast.value.forEach(day => {
        // Check if destination is open on this day
        if (!isDayOpen(day.date)) {
            return; // Skip closed days
        }
        
        // Score calculation: prefer clear sky (code 0-2), lower precipitation, moderate temperature
        let score = 0;
        if (day.weathercode <= 2) score += 50; // Clear or mostly clear
        else if (day.weathercode <= 3) score += 30; // Cloudy
        else if (day.weathercode >= 51) score -= 30; // Rain
        
        score -= day.precipitation_probability_max * 0.5; // Lower precip is better
        
        // Optimal temperature for hiking/outdoor (20-28°C)
        const avgTemp = (day.temperature_2m_max + day.temperature_2m_min) / 2;
        if (avgTemp >= 20 && avgTemp <= 28) score += 20;
        
        if (score > bestScore) {
            bestScore = score;
            bestDay = day;
        }
    });
    
    return bestDay;
});

const fetchWeather = async () => {
    loading.value = true;
    error.value = null;
    
    try {
        const lat = props.destination.latitude || -1.32;
        const lng = props.destination.longitude || 120.08;
        
        const response = await fetch(
            `https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lng}&current=temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max,wind_speed_10m_max&timezone=Asia/Makassar&forecast_days=7`
        );
        
        if (!response.ok) throw new Error('Weather data not available');
        
        const data = await response.json();
        weatherData.value = data.current;
        
        // Process daily forecast
        forecast.value = data.daily.time.map((date, i) => ({
            date,
            day: new Date(date).toLocaleDateString('id-ID', { weekday: 'short' }),
            dateStr: new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }),
            weathercode: data.daily.weather_code[i],
            temperature_2m_max: data.daily.temperature_2m_max[i],
            temperature_2m_min: data.daily.temperature_2m_min[i],
            precipitation_probability_max: data.daily.precipitation_probability_max[i],
            wind_speed_10m_max: data.daily.wind_speed_10m_max[i],
        }));
        
    } catch (err) {
        console.error('Weather fetch error:', err);
        error.value = 'Gagal memuat data cuaca';
    } finally {
        loading.value = false;
    }
};

onMounted(() => {
    fetchWeather();
    
    nextTick(() => {
        if (weatherCardRef.value) {
            gsap.fromTo(weatherCardRef.value, 
                { opacity: 0, y: 30, scale: 0.95 },
                { opacity: 1, y: 0, scale: 1, duration: 0.6, ease: 'back.out(1.4)' }
            );
        }
    });
});
</script>

<template>
    <section ref="weatherCardRef" class="weather-card bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
        <!-- Header -->
        <div class="px-5 py-4 bg-gradient-to-r from-cyan-500 via-blue-500 to-indigo-500">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center shadow-lg">
                        <Cloud class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <h3 class="text-white font-bold text-sm">Prediksi Cuaca</h3>
                        <p class="text-white/70 text-[10px]">7 hari ke depan • {{ destination.city || 'Sulawesi Tengah' }}</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="p-5">
            <!-- Loading State -->
            <div v-if="loading" class="flex items-center justify-center py-8">
                <div class="w-8 h-8 border-3 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
            </div>
            
            <!-- Error State -->
            <div v-else-if="error" class="text-center py-8 text-gray-400 text-sm">
                <CloudFog class="w-10 h-10 mx-auto mb-2 text-gray-300" />
                {{ error }}
            </div>
            
            <!-- Weather Content -->
            <template v-else>
                <!-- Current Weather -->
                <div v-if="weatherData" class="mb-5 p-4 rounded-xl bg-gradient-to-br from-blue-50 to-cyan-50 border border-blue-100">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-xs font-bold text-gray-700">Cuaca Saat Ini</h4>
                        <span class="text-[10px] text-gray-400">{{ new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' }) }}</span>
                    </div>
                    <div class="flex items-center gap-4">
                        <div :class="['w-16 h-16 rounded-xl flex items-center justify-center bg-gradient-to-br', getWeatherInfo(weatherData.weather_code).bgColor]">
                            <component :is="getWeatherInfo(weatherData.weather_code).icon" class="w-8 h-8 text-white" />
                        </div>
                        <div class="flex-1">
                            <div class="flex items-baseline gap-2">
                                <span class="text-3xl font-black text-gray-900">{{ Math.round(weatherData.temperature_2m) }}°</span>
                                <span :class="['text-xs font-semibold', getWeatherInfo(weatherData.weather_code).color]">
                                    {{ getWeatherInfo(weatherData.weather_code).label }}
                                </span>
                            </div>
                            <div class="flex items-center gap-3 mt-1.5 text-[10px] text-gray-500">
                                <span class="flex items-center gap-1">
                                    <Droplets class="w-3 h-3" /> {{ weatherData.relative_humidity_2m }}%
                                </span>
                                <span class="flex items-center gap-1">
                                    <Wind class="w-3 h-3" /> {{ Math.round(weatherData.wind_speed_10m) }} km/h
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Best Time Badge -->
                <div v-if="bestTimeToVisit" class="mb-4 p-3 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 flex items-center justify-center">
                            <CheckCircle class="w-4.5 h-4.5 text-white" />
                        </div>
                        <div>
                            <p class="text-[10px] font-medium text-emerald-600">Waktu Terbaik Berkunjung</p>
                            <p class="text-xs font-bold text-gray-900">
                                {{ new Date(bestTimeToVisit.date).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' }) }}
                            </p>
                            <p class="text-[10px] text-gray-500">
                                {{ getWeatherInfo(bestTimeToVisit.weathercode).label }} • 
                                {{ Math.round(bestTimeToVisit.temperature_2m_min) }}° - {{ Math.round(bestTimeToVisit.temperature_2m_max) }}°C
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- 7-Day Forecast -->
                <div class="space-y-2">
                    <h4 class="text-xs font-bold text-gray-700 mb-3 flex items-center gap-2">
                        <Calendar class="w-4 h-4 text-blue-500" /> Prakiraan 7 Hari
                    </h4>
                    <div class="grid grid-cols-7 gap-1.5">
                        <div 
                            v-for="(day, i) in forecast" 
                            :key="day.date"
                            :class="[
                                'text-center p-2.5 rounded-xl border transition-all hover:scale-105',
                                bestTimeToVisit?.date === day.date 
                                    ? 'bg-emerald-50 border-emerald-300 ring-2 ring-emerald-300/50' 
                                    : 'bg-gray-50 border-gray-100 hover:border-blue-200'
                            ]"
                        >
                            <p class="text-[9px] font-semibold text-gray-500">{{ day.day }}</p>
                            <div :class="['w-7 h-7 rounded-lg mx-auto my-1.5 flex items-center justify-center bg-gradient-to-br', getWeatherInfo(day.weathercode).bgColor]">
                                <component :is="getWeatherInfo(day.weathercode).icon" class="w-3.5 h-3.5 text-white" />
                            </div>
                            <p class="text-[10px] font-bold text-gray-800">{{ Math.round(day.temperature_2m_max) }}°</p>
                            <p class="text-[9px] text-gray-400">{{ Math.round(day.temperature_2m_min) }}°</p>
                            <div class="flex items-center justify-center gap-0.5 mt-1">
                                <Droplets class="w-2.5 h-2.5 text-blue-400" />
                                <span class="text-[8px] text-blue-500 font-medium">{{ day.precipitation_probability_max }}%</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Weather Tips -->
                <div class="mt-4 p-3 rounded-xl bg-amber-50 border border-amber-100">
                    <p class="text-[10px] text-amber-700">
                        <span class="font-semibold"> Tips:</span> 
                        Bawa jaket tipis untuk antisipasi cuaca pegunungan. Suhu di TNLL bisa turun hingga 15°C pada malam hari.
                    </p>
                </div>
            </template>
        </div>
    </section>
</template>
