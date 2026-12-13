<div id="dashboard-popups">
    <div 
        :key="popup.hash" 
        v-for="(popup,key) of popups" 
        @click="closePopup( popup, $event )" 
        :id="popup.hash"
        :focused="key === popups.length - 1"
        :class="defaultClass"
        :style="layerStyle( popup, key )">
        <div class="zoom-in-entrance popup-body" @click="preventPropagation( $event )">
        <!-- @refresh="handleClose( popup, $event)"  -->
            <component @saved="handleSavedEvent( popup, $event )" :popup="popup" v-bind="popup.props || {}" :is="popup.component && popup.component.value ? popup.component.value : popup.component"></component>
        </div>    
    </div>
</div>
<!-- :data-index="key" -->
@vite([ 'resources/ts/popups.ts' ])