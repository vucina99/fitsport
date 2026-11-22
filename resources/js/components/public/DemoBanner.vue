<template>
    <div class="fs-demo-banner" role="note">
        <div class="container-xxl">
            <strong>{{ $t('demo') }}</strong>{{ text || $t('demo_banner') }}
        </div>
    </div>
</template>

<script lang="ts">
import { defineComponent } from 'vue';

export default defineComponent({
    name: 'DemoBanner',
    props: {
        text: { type: String, default: '' },
    },
});
</script>
