import type { EChartsOption } from 'echarts';
import {
    DEFAULT_CHART_COLORS,
    BASE_CHART_OPTIONS,
    CHART_THEME,
} from '@/types/charts';

interface LineChartOptions {
    title?: string;
    xAxisData: string[];
    seriesData: number[];
    previousSeriesData?: number[];
    yAxisName?: string;
    showLegend?: boolean;
    colors?: string[];
    showDataZoom?: boolean;
    areaStyle?: boolean;
}

interface BarChartOptions {
    title?: string;
    xAxisData: string[];
    seriesData: number[];
    yAxisName?: string;
    horizontal?: boolean;
    stack?: boolean;
    stackSeries?: Array<{ name: string; data: number[] }>;
    colors?: string[];
    showDataLabel?: boolean;
}

interface PieChartOptions {
    title?: string;
    data: Array<{ name: string; value: number }>;
    showLegend?: boolean;
    showDataLabel?: boolean;
    colors?: string[];
    donut?: boolean;
    radius?: [string, string];
}

interface SparklineOptions {
    data: number[];
    color?: string;
    height?: number;
    showArea?: boolean;
}

/**
 * Genera opciones para gráfico de líneas
 */
export function generateLineChart(options: LineChartOptions): EChartsOption {
    const {
        title,
        xAxisData,
        seriesData,
        previousSeriesData,
        yAxisName = 'Monto (PEN)',
        showLegend = false,
        colors = [CHART_THEME.color[0], CHART_THEME.color[1]],
        showDataZoom = false,
        areaStyle = false,
    } = options;

    const series: any[] = [
        {
            name: 'Actual',
            type: 'line',
            data: seriesData,
            smooth: true,
            lineStyle: {
                width: 3,
                color: colors[0],
            },
            itemStyle: {
                color: colors[0],
                borderWidth: 0,
            },
            symbol: 'circle',
            symbolSize: 6,
            areaStyle: areaStyle
                ? {
                      color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                          { offset: 0, color: `${colors[0]}40` },
                          { offset: 1, color: `${colors[0]}10` },
                      ]),
                  }
                : undefined,
        },
    ];

    if (previousSeriesData) {
        series.push({
            name: 'Anterior',
            type: 'line',
            data: previousSeriesData,
            smooth: true,
            lineStyle: {
                width: 2,
                color: colors[1],
                type: 'dashed',
            },
            itemStyle: {
                color: colors[1],
                borderWidth: 0,
            },
            symbol: 'emptyCircle',
            symbolSize: 5,
        });
    }

    const chartOptions: EChartsOption = {
        ...BASE_CHART_OPTIONS,
        title: title
            ? {
                  text: title,
                  left: 'center',
                  textStyle: {
                      fontSize: 14,
                      fontWeight: 600,
                      color: DEFAULT_CHART_COLORS.text,
                  },
              }
            : undefined,
        legend: showLegend
            ? {
                  show: true,
                  bottom: 0,
                  textStyle: {
                      color: DEFAULT_CHART_COLORS.text,
                  },
              }
            : { show: false },
        grid: {
            ...BASE_CHART_OPTIONS.grid,
            top: title ? '20%' : '10%',
        },
        xAxis: {
            type: 'category',
            data: xAxisData,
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
            name: yAxisName,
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
        series,
        tooltip: {
            ...BASE_CHART_OPTIONS.tooltip,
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
    };

    if (showDataZoom) {
        (chartOptions as any).dataZoom = [
            {
                type: 'inside',
                start: 0,
                end: 100,
            },
            {
                show: true,
                type: 'slider',
                top: '90%',
                start: 0,
                end: 100,
            },
        ];
    }

    return chartOptions;
}

/**
 * Genera opciones para gráfico de barras
 */
export function generateBarChart(options: BarChartOptions): EChartsOption {
    const {
        title,
        xAxisData,
        seriesData,
        yAxisName = 'Cantidad',
        horizontal = false,
        stack = false,
        stackSeries = [],
        colors = [CHART_THEME.color[0]],
        showDataLabel = false,
    } = options;

    const series: any[] = [];

    if (stack && stackSeries.length > 0) {
        // Gráfico de barras apiladas
        stackSeries.forEach((s, index) => {
            series.push({
                name: s.name,
                type: 'bar',
                stack: 'total',
                data: s.data,
                itemStyle: {
                    color: colors[index % colors.length],
                    borderRadius: [2, 2, 0, 0],
                },
                label: showDataLabel
                    ? {
                          show: true,
                          position: 'inside',
                          formatter: '{c}',
                          color: '#ffffff',
                          fontSize: 10,
                      }
                    : undefined,
            });
        });
    } else {
        // Gráfico de barras simple
        series.push({
            type: 'bar',
            data: seriesData,
            itemStyle: {
                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                    { offset: 0, color: colors[0] },
                    { offset: 1, color: `${colors[0]}80` },
                ]),
                borderRadius: [2, 2, 0, 0],
            },
            barMaxWidth: '60%',
            label: showDataLabel
                ? {
                      show: true,
                      position: 'top',
                      formatter: '{c}',
                      color: DEFAULT_CHART_COLORS.text,
                      fontSize: 10,
                  }
                : undefined,
        });
    }

    const chartOptions: EChartsOption = {
        ...BASE_CHART_OPTIONS,
        title: title
            ? {
                  text: title,
                  left: 'center',
                  textStyle: {
                      fontSize: 14,
                      fontWeight: 600,
                      color: DEFAULT_CHART_COLORS.text,
                  },
              }
            : undefined,
        grid: {
            ...BASE_CHART_OPTIONS.grid,
            top: title ? '20%' : '10%',
        },
        xAxis: {
            type: horizontal ? 'value' : 'category',
            data: horizontal ? undefined : xAxisData,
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
                rotate: horizontal ? 0 : 45,
            },
        },
        yAxis: {
            type: horizontal ? 'category' : 'value',
            data: horizontal ? xAxisData : undefined,
            name: horizontal ? undefined : yAxisName,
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
                formatter: horizontal
                    ? undefined
                    : (value: number) => {
                          if (value >= 1000) {
                              return `${(value / 1000).toFixed(1)}k`;
                          }
                          return value.toString();
                      },
            },
        } as any,
        series,
        tooltip: {
            ...BASE_CHART_OPTIONS.tooltip,
            formatter: (params: any) => {
                if (stack) {
                    const total = params.reduce(
                        (sum: number, p: any) => sum + p.value,
                        0,
                    );
                    const items = params
                        .map(
                            (p: any) =>
                                `<div style="display: flex; align-items: center; margin: 2px 0;">
              <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: ${p.color}; margin-right: 8px;"></span>
              <span>${p.seriesName}: <strong>${p.value}</strong> (${((p.value / total) * 100).toFixed(1)}%)</span>
            </div>`,
                        )
                        .join('');

                    return `
            <div style="padding: 8px; min-width: 200px;">
              <div style="font-weight: 600; margin-bottom: 8px; color: #1f2937;">${params[0].axisValue}</div>
              ${items}
              <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #e5e7eb; font-weight: 600;">
                Total: <strong>${total}</strong>
              </div>
            </div>
          `;
                } else {
                    const param = params[0];
                    return `
            <div style="padding: 8px; min-width: 150px;">
              <div style="font-weight: 600; margin-bottom: 4px; color: #1f2937;">${param.axisValue}</div>
              <div><strong>${param.value}</strong></div>
            </div>
          `;
                }
            },
        },
    };

    return chartOptions;
}

/**
 * Genera opciones para gráfico de dona/pie
 */
export function generatePieChart(options: PieChartOptions): EChartsOption {
    const {
        title,
        data,
        showLegend = true,
        showDataLabel = true,
        colors = CHART_THEME.color,
        donut = true,
        radius = ['40%', '70%'],
    } = options;

    return {
        ...BASE_CHART_OPTIONS,
        title: title
            ? {
                  text: title,
                  left: 'center',
                  top: '10%',
                  textStyle: {
                      fontSize: 14,
                      fontWeight: 600,
                      color: DEFAULT_CHART_COLORS.text,
                  },
              }
            : undefined,
        legend: showLegend
            ? {
                  type: 'scroll',
                  orient: 'vertical',
                  right: 10,
                  top: 'center',
                  textStyle: {
                      color: DEFAULT_CHART_COLORS.text,
                  },
                  pageTextStyle: {
                      color: DEFAULT_CHART_COLORS.text,
                  },
              }
            : { show: false },
        tooltip: {
            ...BASE_CHART_OPTIONS.tooltip,
            trigger: 'item' as const,
            formatter: '{a} <br/>{b}: {c} ({d}%)',
        },
        series: [
            {
                name: title || 'Distribución',
                type: 'pie',
                radius,
                avoidLabelOverlap: false,
                itemStyle: {
                    borderRadius: 4,
                    borderColor: '#fff',
                    borderWidth: 2,
                },
                label: {
                    show: showDataLabel,
                    formatter: donut ? '{b}: {d}%' : '{b}: {c} ({d}%)',
                    color: DEFAULT_CHART_COLORS.text,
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
                data: data.map((item, index) => ({
                    ...item,
                    itemStyle: {
                        color: colors[index % colors.length],
                    },
                })),
            },
        ],
    };
}

/**
 * Genera opciones para sparkline (gráfico mini)
 */
export function generateSparkline(options: SparklineOptions): EChartsOption {
    const { data, color = CHART_THEME.color[0], showArea = false } = options;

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
            data: data.map((_, i) => i),
        },
        yAxis: {
            type: 'value',
            show: false,
        },
        series: [
            {
                type: 'line',
                data,
                smooth: true,
                symbol: 'none',
                lineStyle: {
                    width: 2,
                    color,
                },
                areaStyle: showArea
                    ? {
                          color: new echarts.graphic.LinearGradient(
                              0,
                              0,
                              0,
                              1,
                              [
                                  { offset: 0, color: `${color}40` },
                                  { offset: 1, color: `${color}10` },
                              ],
                          ),
                      }
                    : undefined,
            },
        ],
    };
}

// Importar echarts solo para el gradiente
import * as echarts from 'echarts';
