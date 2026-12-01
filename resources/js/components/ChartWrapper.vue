<template>
    <div ref="chartRef" class="h-full w-full"></div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted, watch, nextTick } from 'vue';
import * as echarts from 'echarts';
import type { ECharts, EChartsOption } from 'echarts';

interface Props {
    option: EChartsOption;
    theme?: string | object;
    initOptions?: object;
    loading?: boolean;
    loadingOptions?: object;
    autoresize?: boolean;
    manualUpdate?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    theme: 'auto',
    initOptions: () => ({}),
    loading: false,
    loadingOptions: () => ({}),
    autoresize: true,
    manualUpdate: false,
});

const emit = defineEmits<{
    (event: 'mounted', chart: ECharts): void;
    (event: 'init', chart: ECharts): void;
    (event: 'updated', chart: ECharts): void;
    (event: 'mouseover', params: any): void;
    (event: 'mouseout', params: any): void;
    (event: 'click', params: any): void;
}>();

const chartRef = ref<HTMLDivElement>();
let chartInstance: ECharts | null = null;
let resizeObserver: ResizeObserver | null = null;

// Inicializar gráfico
const initChart = async () => {
    await nextTick();

    if (!chartRef.value) return;

    // Destruir instancia anterior si existe
    if (chartInstance) {
        chartInstance.dispose();
    }

    // Crear nueva instancia
    chartInstance = echarts.init(
        chartRef.value,
        props.theme === 'auto' ? undefined : props.theme,
        {
            renderer: 'canvas',
            ...props.initOptions,
        },
    );

    // Configurar eventos
    chartInstance.on('mouseover', (params) => emit('mouseover', params));
    chartInstance.on('mouseout', (params) => emit('mouseout', params));
    chartInstance.on('click', (params) => emit('click', params));

    // Aplicar opciones
    chartInstance.setOption(props.option, true);

    // Emitir eventos
    emit('init', chartInstance);
    emit('mounted', chartInstance);

    // Configurar resize observer
    if (props.autoresize) {
        setupResizeObserver();
    }
};

// Configurar observer para redimensionamiento
const setupResizeObserver = () => {
    if (!chartRef.value || !chartInstance) return;

    resizeObserver = new ResizeObserver(() => {
        if (chartInstance) {
            chartInstance.resize();
        }
    });

    resizeObserver.observe(chartRef.value);
};

// Manejar loading
watch(
    () => props.loading,
    (loading) => {
        if (!chartInstance) return;

        if (loading) {
            chartInstance.showLoading(props.loadingOptions);
        } else {
            chartInstance.hideLoading();
        }
    },
);

// Actualizar opciones cuando cambian
watch(
    () => props.option,
    (newOption) => {
        if (!chartInstance || props.manualUpdate) return;

        chartInstance.setOption(newOption, true);
        emit('updated', chartInstance);
    },
    { deep: true },
);

// Lifecycle
onMounted(() => {
    initChart();
});

onUnmounted(() => {
    if (resizeObserver) {
        resizeObserver.disconnect();
        resizeObserver = null;
    }

    if (chartInstance) {
        chartInstance.dispose();
        chartInstance = null;
    }
});

// Métodos públicos
defineExpose({
    getInstance: () => chartInstance,
    resize: () => chartInstance?.resize(),
    setOption: (
        option: EChartsOption,
        notMerge?: boolean,
        lazyUpdate?: boolean,
    ) => {
        chartInstance?.setOption(option, notMerge, lazyUpdate);
    },
    clear: () => chartInstance?.clear(),
    dispose: () => {
        if (chartInstance) {
            chartInstance.dispose();
            chartInstance = null;
        }
    },
});
</script>

<style scoped>
.w-full {
    width: 100%;
}
.h-full {
    height: 100%;
}
</style>
