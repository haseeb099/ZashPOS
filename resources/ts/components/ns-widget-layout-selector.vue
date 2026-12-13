<template>
    <label
        v-if="canResize"
        class="relative inline-flex items-center rounded-full border border-box-edge text-fontcolor shadow-sm hover:bg-box-elevation-hover focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20"
        @pointerdown.stop
        @keydown.stop>
        <i class="las la-expand pointer-events-none px-2 text-sm text-fontcolor-soft" aria-hidden="true"></i>
        <select
            :value="widget.layout.name"
            :aria-label="__( 'Widget size' )"
            class="absolute inset-0 cursor-pointer opacity-0"
            @change="handleChange">
            <option
                class="bg-input-background text-fontcolor"
                v-for="layout in widget.supportedLayouts"
                :key="layout.name"
                :value="layout.name">
                {{ layout.columns }} × {{ layout.rows }}
            </option>
        </select>
    </label>
</template>

<script lang="ts">
import { __ } from '~/libraries/lang';

export default {
    name: 'ns-widget-layout-selector',
    props: {
        widget: {
            type: Object,
            required: true,
        },
    },
    computed: {
        canResize(): boolean {
            return this.widget.supportedLayouts?.length > 1
                && typeof this.widget.requestLayoutChange === 'function';
        },
    },
    methods: {
        __,
        handleChange( event: Event ) {
            this.widget.requestLayoutChange( ( event.target as HTMLSelectElement ).value );
        },
    },
};
</script>
