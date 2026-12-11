<template>
    <a v-if="href" :href="href" class="fs-maplink" target="_blank" rel="noopener" :tabindex="tabindex">
        <FaIcon v-if="icon" :icon="pin" class-name="fs-maplink__pin" />
        <span class="fs-maplink__text">{{ address }}</span>
        <span class="visually-hidden">, {{ $t('locations.maps_hint') }}</span>
    </a>
    <span v-else>{{ address }}</span>
</template>

<script lang="ts">
import { faLocationDot } from '@fortawesome/free-solid-svg-icons';
import { defineComponent, type PropType } from 'vue';
import FaIcon from '@/components/ui/FaIcon.vue';

/**
 * A club address that opens Google Maps in a new tab, or the Maps app on a phone
 * (the server builds the link from the address). Plain text without a link.
 */
export default defineComponent({
    name: 'MapLink',
    components: { FaIcon },
    props: {
        address: { type: String, required: true },
        href: { type: String as PropType<string | null>, default: null },
        icon: { type: Boolean, default: true },
        tabindex: { type: Number as PropType<number | undefined>, default: undefined },
    },
    data() {
        return { pin: faLocationDot };
    },
});
</script>
