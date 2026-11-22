<template>
    <div class="fs-prices">
        <section v-for="group in groups" :key="group.key" class="fs-pricegroup" :aria-labelledby="`pg-${group.key}`">
            <div class="fs-pricegroup__title">
                <h3 :id="`pg-${group.key}`">{{ group.title }}</h3>
                <p v-if="group.description">{{ group.description }}</p>
            </div>
            <div
                v-for="plan in group.plans"
                :key="plan.id"
                class="fs-price-row"
                :class="{ 'fs-price-row--featured': plan.featured }"
            >
                <div>
                    <span v-if="plan.featured" class="fs-price-row__flag">{{ $t('pricing.featured') }}</span>
                    <h4>
                        {{ plan.name }}
                        <span v-if="plan.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
                    </h4>
                    <p v-if="plan.description">{{ plan.description }}</p>
                </div>
                <div class="fs-price-row__amount">
                    <strong>{{ plan.priceFormatted }}</strong>
                    <span>{{ $t('rsd') }} / {{ $t(`pricing.per.${plan.unit}`) }}</span>
                </div>
                <p v-if="plan.conditions || plan.needsConfirmation" class="fs-price-row__note">
                    <template v-if="plan.conditions">{{ plan.conditions }}</template>
                    <template v-if="plan.conditions && plan.needsConfirmation"> · </template>
                    <template v-if="plan.needsConfirmation">{{ $t('pricing.needs_confirmation') }}</template>
                </p>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import type { PriceGroup } from '@/types/content';

export default defineComponent({
    name: 'PriceList',
    props: {
        groups: { type: Array as PropType<PriceGroup[]>, required: true },
    },
});
</script>
