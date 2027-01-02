<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: { type: String, required: true },
    size: { type: [Number, String], default: 20 },
    strokeWidth: { type: [Number, String], default: 1.8 }
});

// Consistent Lucide-inspired outline icon set for Talent Match.
const icons = {
    'layout-dashboard': ['M3 3h8v8H3z', 'M13 3h8v5h-8z', 'M13 10h8v11h-8z', 'M3 13h8v8H3z'],
    'sparkles': ['m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3Z', 'm19 14 1.1 2.9L23 18l-2.9 1.1L19 22l-1.1-2.9L15 18l2.9-1.1L19 14Z', 'm5 2 .8 2.2L8 5l-2.2.8L5 8l-.8-2.2L2 5l2.2-.8L5 2Z'],
    'users': ['M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2', 'M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'M20 21v-2a4 4 0 0 0-3-3.87', 'M16 3.13a4 4 0 0 1 0 7.75'],
    'briefcase-business': ['M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16', 'M4 7h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2Z', 'M2 12h20', 'M10 12v2h4v-2'],
    'messages-square': ['M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z'],
    'settings': [
    'M12 2.5 14 2.5 15 5.1 17.1 6.3 19.8 5.7 21.2 8.1 19.5 10.3 19.5 13.7 21.2 15.9 19.8 18.3 17.1 17.7 15 18.9 14 21.5 10 21.5 9 18.9 6.9 17.7 4.2 18.3 2.8 15.9 4.5 13.7 4.5 10.3 2.8 8.1 4.2 5.7 6.9 6.3 9 5.1 10 2.5Z',
    'M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z'
    ],
    'user-round': ['M20 21a8 8 0 0 0-16 0', 'M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z'],
    'user-round-plus': ['M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2', 'M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'M19 8v6', 'M22 11h-6'],
    'clipboard-list': ['M9 5H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2', 'M9 5a3 3 0 0 1 6 0v2H9V5Z', 'M9 12h6', 'M9 16h6'],
    'palette': ['M12 22a10 10 0 1 1 10-10c0 1.1-.9 2-2 2h-1.8a1.7 1.7 0 0 0-1.4 2.7l.3.4a2 2 0 0 1-1.6 3.2H12Z', 'M7.5 10h.01', 'M11 6.5h.01', 'M16 8h.01', 'M17 12h.01'],
    'bell': ['M18 8a6 6  0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9', 'M13.73 21a2 2 0 0 1-3.46 0'],
    'chevron-right': ['m9 18 6-6-6-6'],
    'arrow-left': ['m12 19-7-7 7-7', 'M19 12H5'],
    'arrow-up-right': ['M7 17 17 7', 'M7 7h10v10'],
    'search': ['M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z', 'm21 21-4.3-4.3'],
    'filter': ['M4 7h16', 'M7 12h10', 'M10 17h4'],
    'map-pin': ['M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z', 'M12 10a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
    'graduation-cap': ['m2 10 10-5 10 5-10 5-10-5Z', 'M6 12v5c3.5 2.7 8.5 2.7 12 0v-5', 'M22 10v6'],
    'code': ['m8 17-5-5 5-5', 'm16 7 5 5-5 5', 'm14 4-4 16'],
    'camera': ['M14 5l1.5 2H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h4.5L10 5h4Z', 'M12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z'],
    'send': ['m22 2-7 20-4-9-9-4 20-7Z', 'M22 2 11 13'],
    'paperclip': ['m21.4 11.6-8.5 8.5a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7l-9.2 9.2a2 2 0 0 1-2.8-2.8l8.5-8.5'],
    'smile': ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'M8 14s1.5 2 4 2 4-2 4-2', 'M9 9h.01', 'M15 9h.01'],
    'image': ['M4 4h16v16H4z', 'm4 15 4-4 4 4 3-3 5 5', 'M9 9h.01'],
    'sun': ['M12 3v2', 'M12 19v2', 'M3 12h2', 'M19 12h2', 'm5.6 5.6 1.4 1.4', 'm17 17 1.4 1.4', 'm18.4 5.6-1.4 1.4', 'm7 17-1.4 1.4', 'M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z'],
    'moon': ['M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z'],
    'x': ['M18 6 6 18', 'm6 6 12 12'],
    'plus': ['M12 5v14', 'M5 12h14'],
    'check': ['m5 12 4 4L19 6'],
    'clock': ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'M12 6v6l4 2'],
    'heart': ['M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z'],
    'trending-up': ['m22 7-8.5 8.5-5-5L2 17', 'M16 7h6v6'],
    'building-2': ['M6 22V3h12v19', 'M6 8H3v14h18V8h-3', 'M10 7h4', 'M10 11h4', 'M10 15h4', 'M10 19h4'],
    'menu': ['M4 6h16', 'M4 12h16', 'M4 18h16'],
    'mail': ['M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z', 'm22 6-10 7L2 6'],
    'edit-3': ['M12 20h9', 'M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z'],
    'eye': ['M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z'],
    'briefcase': ['M3 7h18v13H3z', 'M8 7V4h8v3', 'M3 12h18', 'M10 12v2h4v-2'],
    'bookmark': ['M6 3h12v18l-6-4-6 4z'],
    'sliders-horizontal': ['M4 21v-7', 'M4 10V3', 'M12 21v-9', 'M12 8V3', 'M20 21v-5', 'M20 12V3', 'M2 14h4', 'M10 8h4', 'M18 16h4'],
    'help-circle': ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3', 'M12 17h.01'],
    'more-horizontal': ['M4 12h.01', 'M12 12h.01', 'M20 12h.01'],
    'bell-ring': ['M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9', 'M10 21h4', 'M2 8a10 10 0 0 1 2-5', 'M22 8a10 10 0 0 0-2-5'],
    'star': ['m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z'],
    'briefcase-business': ['M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16', 'M4 7h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2Z', 'M2 12h20']
};

const paths = computed(() => icons[props.name] || icons['sparkles']);
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        :width="size"
        :height="size"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        :stroke-width="strokeWidth"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
        focusable="false"
        class="app-icon"
    >
        <path v-for="(path, index) in paths" :key="index" :d="path" />
    </svg>
</template>

<style scoped>
.app-icon {
    display: inline-block;
    flex: 0 0 auto;
    vertical-align: middle;
}
</style>
