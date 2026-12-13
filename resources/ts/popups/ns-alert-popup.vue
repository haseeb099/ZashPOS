<template>
    <div id="alert-popup" :class="size" class="rounded-lg overflow-hidden w-[85.71vw] md:w-[57.14vw] lg:w-[42.86vw] flex flex-col shadow-lg">
        <div class="flex items-center justify-center flex-col flex-auto p-4">
            <h2 class="text-xl md:text-2xl font-body text-center" v-if="title">{{ title }}</h2>
            <p class="py-4 text-sm md:text-base text-center">{{ message }}</p>
            <a v-if="link" class="underline text-info-secondary pb-2" :href="link">{{ linkLabel }}</a>
        </div>
        <div class="action-buttons flex border-t justify-end items-center p-2">
            <ns-button @click="emitAction( true )" type="info">{{ __( 'Ok' ) }}</ns-button>
        </div>
    </div>
</template>
<script>
import { __ } from '~/libraries/lang'
export default {
    data() {
        return {
            title: '',
            message: '',
            link: '',
            linkLabel: '',
        }
    },
    props: [ 'popup' ],
    computed: {
        size() {
            return this.popup.params.size || 'h-full w-full'
        }
    },
    mounted() {
        this.title          =   this.popup.params.title;
        this.message        =   this.popup.params.message;
        this.link           =   this.popup.params.link || '';
        this.linkLabel      =   this.popup.params.linkLabel || '';
    },
    methods: {
        __,
        emitAction( action ) {
            if ( this.popup.params.onAction !== undefined ) {
                this.popup.params.onAction( action );
            }
            this.popup.close();
        }
    }
}
</script>