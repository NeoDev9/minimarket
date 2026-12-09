<template>
    <div
        class="flex w-full flex-col"
        :class="frameless ? '' : 'rounded-lg border border-border bg-card p-4'"
        :style="{ height }"
    >
        <div v-if="title" class="mb-3 shrink-0">
            <h3 class="text-sm leading-none font-medium">{{ title }}</h3>
            <p v-if="subtitle" class="mt-1 text-xs text-muted-foreground">
                {{ subtitle }}
            </p>
        </div>

        <div v-if="loading" class="flex flex-1 items-center justify-center">
            <div class="text-center">
                <div
                    class="mx-auto mb-2 h-8 w-8 animate-spin rounded-full border-2 border-primary border-t-transparent"
                ></div>
                <div class="text-sm text-muted-foreground">
                    Cargando gráfico...
                </div>
            </div>
        </div>

        <div
            v-else-if="error"
            class="flex flex-1 items-center justify-center text-center text-destructive"
        >
            <div>
                <AlertCircle class="mx-auto mb-2 h-8 w-8" />
                <div class="text-sm">Error al cargar el gráfico</div>
                <div class="mt-1 text-xs text-muted-foreground">
                    {{ error }}
                </div>
            </div>
        </div>

        <div
            v-else-if="isEmpty"
            class="flex flex-1 items-center justify-center text-sm text-muted-foreground"
        >
            Sin datos disponibles
        </div>

        <div v-else class="min-h-0 flex-1">
            <ChartWrapper
                :option="chartOption"
                :theme="chartTheme"
                :loading="chartLoading"
                :autoresize="true"
                class="h-full w-full"
                @mounted="onChartMounted"
                @click="onChartClick"
            />
        </div>

        <div
            v-if="footerText"
            class="mt-3 shrink-0 text-center text-xs text-muted-foreground"
        >
            {{ footerText }}
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import * as echarts from 'echarts';
import ChartWrapper from '@/components/ChartWrapper.vue';
import { AlertCircle } from '@lucide/vue';
import type { EChartsOption } from 'echarts';
import { CHART_THEME } from '@/types/charts';

interface Props {
    title?: string;
    subtitle?: string;
    type: 'line' | 'bar' | 'pie' | 'treemap' | 'sparkline';
    data: any;
    options?: any;
    loading?: boolean;
    error?: string;
    footerText?: string;
    height?: string;
    frameless?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    loading: false,
    height: '300px',
    frameless: false,
});

const emit = defineEmits<{
    (event: 'mounted', chart: any): void;
    (event: 'click', params: any): void;
}>();

const chartLoading = ref(false);
const chartInstance = ref<any>(null);
const chartOption = ref<any>({});

const isEmpty = computed(() => {
    if (!props.data) {
        return true;
    }

    if (props.type === 'pie' || props.type === 'treemap') {
        return !props.data.categories || props.data.categories.length === 0;
    }

    if (props.type === 'sparkline') {
        return !props.data.values || props.data.values.length === 0;
    }

    return !props.data.seriesData || props.data.seriesData.length === 0;
});

// Usar tema de colores automático o forzar modo claro
const chartTheme = computed(() => {
    return {
        ...CHART_THEME,
        backgroundColor: 'transparent',
    };
});

// Generar opciones del gráfico basado en el tipo
const generateChartOptions = () => {
    if (!props.data) {
        chartOption.value = {};
        return;
    }

    try {
        chartLoading.value = true;

        switch (props.type) {
            case 'line':
                chartOption.value = generateLineOptions(
                    props.data,
                    props.options,
                );
                break;
            case 'bar':
                chartOption.value = generateBarOptions(
                    props.data,
                    props.options,
                );
                break;
            case 'pie':
                chartOption.value = generatePieOptions(
                    props.data,
                    props.options,
                );
                break;
            case 'treemap':
                chartOption.value = generateTreemapOptions(
                    props.data,
                    props.options,
                );
                break;
            case 'sparkline':
                chartOption.value = generateSparklineOptions(
                    props.data,
                    props.options,
                );
                break;
            default:
                console.warn(`Tipo de gráfico no soportado: ${props.type}`);
                chartOption.value = {};
        }
    } catch (err) {
        console.error('Error generando opciones del gráfico:', err);
        chartOption.value = {};
    } finally {
        chartLoading.value = false;
    }
};

// Generadores específicos por tipo
const generateLineOptions = (data: any, options: any = {}): EChartsOption => {
    const { xAxisData, seriesData, previousSeriesData, ...rest } = data;

    return {
        grid: {
            left: '3%',
            right: '4%',
            bottom: previousSeriesData ? '14%' : '3%',
            top: '8%',
            containLabel: true,
        },
        legend: {
            show: Boolean(previousSeriesData),
            bottom: 0,
            textStyle: {
                color: '#1f2937',
            },
        },
        xAxis: {
            type: 'category',
            data: xAxisData || [],
            axisLine: {
                lineStyle: {
                    color: '#e5e7eb',
                },
            },
            axisTick: {
                show: false,
            },
            axisLabel: {
                color: '#6b7280',
            },
        },
        yAxis: {
            type: 'value',
            name: options.yAxisName || 'Monto (PEN)',
            nameTextStyle: {
                color: '#6b7280',
                padding: [0, 0, 0, 10],
            },
            axisLine: {
                show: false,
            },
            axisTick: {
                show: false,
            },
            splitLine: {
                lineStyle: {
                    color: '#f3f4f6',
                    type: 'dashed',
                },
            },
            axisLabel: {
                color: '#6b7280',
                formatter: (value: number) => {
                    if (value >= 1000) {
                        return `S/ ${(value / 1000).toFixed(1)}k`;
                    }
                    return `S/ ${value}`;
                },
            },
        },
        series: [
            {
                name: 'Actual',
                type: 'line',
                data: seriesData || [],
                smooth: true,
                lineStyle: {
                    width: 3,
                    color: CHART_THEME.color[0],
                },
                itemStyle: {
                    color: CHART_THEME.color[0],
                    borderWidth: 0,
                },
                symbol: 'circle',
                symbolSize: 6,
                areaStyle: options.showArea
                    ? {
                          color: new echarts.graphic.LinearGradient(
                              0,
                              0,
                              0,
                              1,
                              [
                                  {
                                      offset: 0,
                                      color: `${CHART_THEME.color[0]}40`,
                                  },
                                  {
                                      offset: 1,
                                      color: `${CHART_THEME.color[0]}10`,
                                  },
                              ],
                          ),
                      }
                    : undefined,
            },
            ...(previousSeriesData
                ? [
                      {
                          name: 'Anterior',
                          type: 'line',
                          data: previousSeriesData,
                          smooth: true,
                          lineStyle: {
                              width: 2,
                              color: CHART_THEME.color[1],
                              type: 'dashed',
                          },
                          itemStyle: {
                              color: CHART_THEME.color[1],
                              borderWidth: 0,
                          },
                          symbol: 'emptyCircle',
                          symbolSize: 5,
                      },
                  ]
                : []),
        ],
        tooltip: {
            trigger: 'axis',
            backgroundColor: 'rgba(255, 255, 255, 0.95)',
            borderColor: '#e5e7eb',
            borderWidth: 1,
            textStyle: {
                color: '#1f2937',
            },
            axisPointer: {
                type: 'shadow',
                shadowStyle: {
                    color: 'rgba(0, 0, 0, 0.1)',
                },
            },
            formatter: (params: any) => {
                const date = params[0].axisValue;
                const values = params
                    .map(
                        (p: any) =>
                            `<div style="display: flex; align-items: center; margin: 2px 0;">
            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: ${p.color}; margin-right: 8px;"></span>
            <span>${p.seriesName}: <strong>S/ ${p.value.toLocaleString('es-PE')}</strong></span>
          </div>`,
                    )
                    .join('');

                return `
          <div style="padding: 8px; min-width: 180px;">
            <div style="font-weight: 600; margin-bottom: 8px; color: #1f2937;">${date}</div>
            ${values}
          </div>
        `;
            },
        },
        ...rest,
    };
};

const generateBarOptions = (data: any, options: any = {}): EChartsOption => {
    const { xAxisData, seriesData, ...rest } = data;

    return {
        grid: {
            left: '3%',
            right: '4%',
            bottom: '3%',
            top: '8%',
            containLabel: true,
        },
        xAxis: {
            type: options.horizontal ? 'value' : 'category',
            data: options.horizontal ? undefined : xAxisData || [],
            axisLine: {
                lineStyle: {
                    color: '#e5e7eb',
                },
            },
            axisTick: {
                show: false,
            },
            axisLabel: {
                color: '#6b7280',
                interval: 0,
                rotate: options.horizontal ? 0 : 45,
                formatter: options.horizontal
                    ? (value: number) =>
                          options.currency
                              ? value >= 1000
                                  ? `S/ ${(value / 1000).toFixed(1)}k`
                                  : `S/ ${value}`
                              : value >= 1000
                                ? `${(value / 1000).toFixed(1)}k`
                                : `${value}`
                    : undefined,
            },
        },
        yAxis: {
            type: options.horizontal ? 'category' : 'value',
            data: options.horizontal ? xAxisData || [] : undefined,
            name: options.horizontal
                ? undefined
                : options.yAxisName || 'Cantidad',
            nameTextStyle: {
                color: '#6b7280',
                padding: [0, 0, 0, 10],
            },
            axisLine: {
                show: false,
            },
            axisTick: {
                show: false,
            },
            splitLine: {
                show: !options.horizontal,
                lineStyle: {
                    color: '#f3f4f6',
                    type: 'dashed',
                },
            },
            axisLabel: {
                color: '#6b7280',
                formatter: options.horizontal
                    ? undefined
                    : (value: number) => {
                          const label =
                              value >= 1000
                                  ? `${(value / 1000).toFixed(1)}k`
                                  : value.toString();

                          return options.currency ? `S/ ${label}` : label;
                      },
            },
        },
        series: [
            {
                type: 'bar',
                data: seriesData || [],
                itemStyle: {
                    color: new echarts.graphic.LinearGradient(
                        options.horizontal ? 0 : 0,
                        options.horizontal ? 0 : 0,
                        options.horizontal ? 1 : 0,
                        options.horizontal ? 0 : 1,
                        [
                            { offset: 0, color: CHART_THEME.color[0] },
                            { offset: 1, color: `${CHART_THEME.color[0]}80` },
                        ],
                    ),
                    borderRadius: options.horizontal
                        ? [0, 2, 2, 0]
                        : [2, 2, 0, 0],
                },
                barMaxWidth: '60%',
                label: options.showDataLabel
                    ? {
                          show: true,
                          position: options.horizontal ? 'right' : 'top',
                          formatter: options.currency
                              ? (params: any) =>
                                    `S/ ${Number(params.value).toLocaleString(
                                        'es-PE',
                                        {
                                            maximumFractionDigits: 0,
                                        },
                                    )}`
                              : '{c}',
                          color: '#1f2937',
                          fontSize: 10,
                      }
                    : undefined,
            },
        ],
        tooltip: {
            trigger: 'axis',
            backgroundColor: 'rgba(255, 255, 255, 0.95)',
            borderColor: '#e5e7eb',
            borderWidth: 1,
            textStyle: {
                color: '#1f2937',
            },
            axisPointer: {
                type: 'shadow',
                shadowStyle: {
                    color: 'rgba(0, 0, 0, 0.1)',
                },
            },
            formatter: (params: any) => {
                const param = params[0];
                const value = options.currency
                    ? `S/ ${Number(param.value).toLocaleString('es-PE', {
                          minimumFractionDigits: 2,
                          maximumFractionDigits: 2,
                      })}`
                    : param.value;
                return `
          <div style="padding: 8px; min-width: 150px;">
            <div style="font-weight: 600; margin-bottom: 4px; color: #1f2937;">${param.name}</div>
            <div><strong>${value}</strong></div>
          </div>
        `;
            },
        },
        ...rest,
    };
};

const generatePieOptions = (data: any, options: any = {}): EChartsOption => {
    const { categories, ...rest } = data;

    return {
        legend: {
            type: 'scroll',
            orient: 'vertical',
            right: 10,
            top: 'center',
            textStyle: {
                color: '#1f2937',
            },
            pageTextStyle: {
                color: '#1f2937',
            },
        },
        tooltip: {
            trigger: 'item',
            backgroundColor: 'rgba(255, 255, 255, 0.95)',
            borderColor: '#e5e7eb',
            borderWidth: 1,
            textStyle: {
                color: '#1f2937',
            },
            formatter: options.currency
                ? (params: any) =>
                      `${params.marker} ${params.name}: S/ ${Number(
                          params.value,
                      ).toLocaleString('es-PE', {
                          minimumFractionDigits: 2,
                          maximumFractionDigits: 2,
                      })} (${params.percent}%)`
                : '{a} <br/>{b}: {c} ({d}%)',
        },
        series: [
            {
                name: props.title || 'Distribución',
                type: 'pie',
                radius: options.donut ? ['40%', '70%'] : '70%',
                avoidLabelOverlap: false,
                itemStyle: {
                    borderRadius: 4,
                    borderColor: '#fff',
                    borderWidth: 2,
                },
                label: {
                    show: true,
                    formatter: options.donut ? '{b}: {d}%' : '{b}: {c} ({d}%)',
                    color: '#1f2937',
                },
                emphasis: {
                    label: {
                        show: true,
                        fontSize: 14,
                        fontWeight: 'bold',
                    },
                    itemStyle: {
                        shadowBlur: 10,
                        shadowOffsetX: 0,
                        shadowColor: 'rgba(0, 0, 0, 0.5)',
                    },
                },
                labelLine: {
                    show: true,
                },
                data:
                    categories?.map((cat: any, index: number) => ({
                        name: cat.name,
                        value: cat.value,
                        itemStyle: {
                            color: CHART_THEME.color[
                                index % CHART_THEME.color.length
                            ],
                        },
                    })) || [],
            },
        ],
        ...rest,
    };
};

const generateTreemapOptions = (
    data: any,
    options: any = {},
): EChartsOption => {
    const { categories, ...rest } = data;

    return {
        tooltip: {
            trigger: 'item',
            backgroundColor: 'rgba(255, 255, 255, 0.95)',
            borderColor: '#e5e7eb',
            borderWidth: 1,
            textStyle: {
                color: '#1f2937',
            },
            formatter: (params: any) =>
                options.currency
                    ? `${params.name}: S/ ${Number(params.value).toLocaleString(
                          'es-PE',
                          {
                              minimumFractionDigits: 2,
                              maximumFractionDigits: 2,
                          },
                      )}`
                    : `${params.name}: ${params.value}`,
        },
        series: [
            {
                type: 'treemap',
                roam: false,
                nodeClick: false,
                breadcrumb: { show: false },
                left: 0,
                top: 0,
                right: 0,
                bottom: 0,
                label: {
                    show: true,
                    color: '#ffffff',
                    fontSize: 11,
                    formatter: (params: any) =>
                        options.currency
                            ? `${params.name}\nS/ ${Number(
                                  params.value,
                              ).toLocaleString('es-PE', {
                                  maximumFractionDigits: 0,
                              })}`
                            : params.name,
                },
                itemStyle: {
                    borderColor: '#ffffff',
                    borderWidth: 2,
                    gapWidth: 2,
                },
                data:
                    categories?.map((cat: any, index: number) => ({
                        name: cat.name,
                        value: cat.value,
                        itemStyle: {
                            color: CHART_THEME.color[
                                index % CHART_THEME.color.length
                            ],
                        },
                    })) || [],
            },
        ],
        ...rest,
    };
};

const generateSparklineOptions = (
    data: any,
    options: any = {},
): EChartsOption => {
    const { values, ...rest } = data;

    return {
        backgroundColor: 'transparent',
        grid: {
            top: 0,
            bottom: 0,
            left: 0,
            right: 0,
        },
        xAxis: {
            type: 'category',
            show: false,
            boundaryGap: false,
            data: values?.map((_: any, i: number) => i) || [],
        },
        yAxis: {
            type: 'value',
            show: false,
        },
        series: [
            {
                type: 'line',
                data: values || [],
                smooth: true,
                symbol: 'none',
                lineStyle: {
                    width: 2,
                    color: options.color || CHART_THEME.color[0],
                },
                areaStyle: options.showArea
                    ? {
                          color: new echarts.graphic.LinearGradient(
                              0,
                              0,
                              0,
                              1,
                              [
                                  {
                                      offset: 0,
                                      color: `${options.color || CHART_THEME.color[0]}40`,
                                  },
                                  {
                                      offset: 1,
                                      color: `${options.color || CHART_THEME.color[0]}10`,
                                  },
                              ],
                          ),
                      }
                    : undefined,
            },
        ],
        ...rest,
    };
};

// Watchers
watch(
    () => props.data,
    () => {
        generateChartOptions();
    },
    { deep: true },
);

watch(
    () => props.type,
    () => {
        generateChartOptions();
    },
);

watch(
    () => props.options,
    () => {
        generateChartOptions();
    },
    { deep: true },
);

// Event handlers
const onChartMounted = (chart: any) => {
    chartInstance.value = chart;
    emit('mounted', chart);
};

const onChartClick = (params: any) => {
    emit('click', params);
};

// Lifecycle
onMounted(() => {
    generateChartOptions();
});
</script>

<style scoped>
.chart-container {
    min-height: 200px;
}
</style>
