export interface DailySalesData {
    date: string;
    amount: number;
    transactions: number;
}

export interface CategoryDistribution {
    category_id: number;
    category_name: string;
    product_count: number;
    percentage: number;
    total_sales: number;
}

export interface TopProduct {
    product_id: number;
    product_name: string;
    quantity_sold: number;
    total_amount: number;
    category: string;
}

export interface SalesTrend {
    period: string; // 'day', 'week', 'month'
    labels: string[];
    data: number[];
    previous_period_data?: number[];
}

export interface StockAnalysis {
    product_id: number;
    product_name: string;
    current_stock: number;
    min_stock: number;
    status: 'normal' | 'low' | 'critical';
    last_purchase_date: string;
}

export interface CustomerMetrics {
    customer_id: number;
    customer_name: string;
    total_spent: number;
    transaction_count: number;
    last_purchase_date: string;
    average_ticket: number;
}

export interface TimeRange {
    start_date: string;
    end_date: string;
    period_type: 'daily' | 'weekly' | 'monthly' | 'yearly';
}

export interface ChartColors {
    primary: string; // Color principal (teal-600)
    secondary: string; // Color secundario (cyan-600)
    accent: string; // Color acento (emerald-600)
    neutral: string; // Color neutral (slate-600)
    warning: string; // Color advertencia (amber-600)
    success: string; // Color éxito (teal-500)
    danger: string; // Color peligro (red-500)
    background: string; // Color fondo
    text: string; // Color texto
}

export const DEFAULT_CHART_COLORS: ChartColors = {
    primary: '#0f766e', // teal-600
    secondary: '#0891b2', // cyan-600
    accent: '#059669', // emerald-600
    neutral: '#475569', // slate-600
    warning: '#d97706', // amber-600
    success: '#14b8a6', // teal-500
    danger: '#dc2626', // red-500
    background: '#ffffff',
    text: '#1f2937',
};

export const DARK_CHART_COLORS: ChartColors = {
    primary: '#14b8a6', // teal-500
    secondary: '#06b6d4', // cyan-500
    accent: '#10b981', // emerald-500
    neutral: '#64748b', // slate-500
    warning: '#f59e0b', // amber-500
    success: '#0d9488', // teal-600
    danger: '#ef4444', // red-500
    background: '#0f172a',
    text: '#f1f5f9',
};

// Opciones base para todos los gráficos
export const BASE_CHART_OPTIONS = {
    backgroundColor: 'transparent',
    textStyle: {
        fontFamily:
            "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif",
        fontSize: 12,
    },
    animation: true,
    animationDuration: 500,
    animationEasing: 'cubicOut' as const,
    tooltip: {
        trigger: 'axis' as const,
        backgroundColor: 'rgba(255, 255, 255, 0.95)',
        borderColor: '#e5e7eb',
        borderWidth: 1,
        textStyle: {
            color: '#1f2937',
        },
        axisPointer: {
            type: 'shadow' as const,
            shadowStyle: {
                color: 'rgba(0, 0, 0, 0.1)',
            },
        },
    },
    grid: {
        left: '3%',
        right: '4%',
        bottom: '3%',
        top: '10%',
        containLabel: true,
    },
};

// Tema personalizado que usa tu paleta de colores
export const CHART_THEME = {
    color: [
        '#0f766e', // teal-600 (primary)
        '#0891b2', // cyan-600 (secondary)
        '#059669', // emerald-600 (accent)
        '#d97706', // amber-600 (warning)
        '#7c3aed', // violet-600 (para más series)
        '#db2777', // pink-600 (para más series)
        '#4f46e5', // indigo-600 (para más series)
        '#0d9488', // teal-500 (success)
        '#0284c7', // cyan-500
        '#10b981', // emerald-500
    ],
    backgroundColor: 'transparent',
    textStyle: {
        color: '#1f2937',
    },
};
