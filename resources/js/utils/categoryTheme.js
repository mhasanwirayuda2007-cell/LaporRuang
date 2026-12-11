import {
    Construction,
    Lightbulb,
    Waves,
    Trash2,
    HelpCircle,
} from 'lucide-vue-next';

/**
 * Visual color and icon theme per report category slug.
 * Keeps category badges, chips, cards, and form selectors vibrant and consistent.
 */
const CATEGORY_THEMES = {
    'jalan-rusak': {
        icon: Construction,
        badge: 'bg-amber-50 text-amber-800 border-amber-200/90',
        dot: 'bg-amber-500',
        iconBg: 'bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-sm shadow-amber-500/25',
        softIconBg: 'bg-amber-100 text-amber-700',
        chipIdle: 'bg-white text-slate-700 border-amber-200/80 hover:border-amber-400 hover:bg-amber-50/70',
        chipActive: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white border-transparent shadow-md shadow-amber-500/25',
        cardSelected: 'border-amber-500 bg-gradient-to-br from-amber-50 via-orange-50/60 to-white ring-2 ring-amber-500/30 shadow-md shadow-amber-500/10',
        topBar: 'from-amber-400 via-orange-500 to-rose-500',
        hex: '#f59e0b',
    },
    'lampu-mati': {
        icon: Lightbulb,
        badge: 'bg-violet-50 text-violet-800 border-violet-200/90',
        dot: 'bg-violet-500',
        iconBg: 'bg-gradient-to-br from-violet-500 to-purple-600 text-white shadow-sm shadow-violet-500/25',
        softIconBg: 'bg-violet-100 text-violet-700',
        chipIdle: 'bg-white text-slate-700 border-violet-200/80 hover:border-violet-400 hover:bg-violet-50/70',
        chipActive: 'bg-gradient-to-r from-violet-600 to-purple-600 text-white border-transparent shadow-md shadow-violet-500/25',
        cardSelected: 'border-violet-500 bg-gradient-to-br from-violet-50 via-purple-50/60 to-white ring-2 ring-violet-500/30 shadow-md shadow-violet-500/10',
        topBar: 'from-violet-500 via-purple-500 to-fuchsia-500',
        hex: '#8b5cf6',
    },
    banjir: {
        icon: Waves,
        badge: 'bg-cyan-50 text-cyan-800 border-cyan-200/90',
        dot: 'bg-cyan-500',
        iconBg: 'bg-gradient-to-br from-cyan-500 to-blue-600 text-white shadow-sm shadow-cyan-500/25',
        softIconBg: 'bg-cyan-100 text-cyan-700',
        chipIdle: 'bg-white text-slate-700 border-cyan-200/80 hover:border-cyan-400 hover:bg-cyan-50/70',
        chipActive: 'bg-gradient-to-r from-cyan-500 to-blue-600 text-white border-transparent shadow-md shadow-cyan-500/25',
        cardSelected: 'border-cyan-500 bg-gradient-to-br from-cyan-50 via-sky-50/60 to-white ring-2 ring-cyan-500/30 shadow-md shadow-cyan-500/10',
        topBar: 'from-cyan-400 via-sky-500 to-blue-600',
        hex: '#06b6d4',
    },
    sampah: {
        icon: Trash2,
        badge: 'bg-emerald-50 text-emerald-800 border-emerald-200/90',
        dot: 'bg-emerald-500',
        iconBg: 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shadow-emerald-500/25',
        softIconBg: 'bg-emerald-100 text-emerald-700',
        chipIdle: 'bg-white text-slate-700 border-emerald-200/80 hover:border-emerald-400 hover:bg-emerald-50/70',
        chipActive: 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white border-transparent shadow-md shadow-emerald-500/25',
        cardSelected: 'border-emerald-500 bg-gradient-to-br from-emerald-50 via-teal-50/60 to-white ring-2 ring-emerald-500/30 shadow-md shadow-emerald-500/10',
        topBar: 'from-emerald-400 via-teal-500 to-cyan-500',
        hex: '#10b981',
    },
    lainnya: {
        icon: HelpCircle,
        badge: 'bg-fuchsia-50 text-fuchsia-800 border-fuchsia-200/90',
        dot: 'bg-fuchsia-500',
        iconBg: 'bg-gradient-to-br from-fuchsia-500 to-pink-600 text-white shadow-sm shadow-fuchsia-500/25',
        softIconBg: 'bg-fuchsia-100 text-fuchsia-700',
        chipIdle: 'bg-white text-slate-700 border-fuchsia-200/80 hover:border-fuchsia-400 hover:bg-fuchsia-50/70',
        chipActive: 'bg-gradient-to-r from-fuchsia-500 to-pink-600 text-white border-transparent shadow-md shadow-fuchsia-500/25',
        cardSelected: 'border-fuchsia-500 bg-gradient-to-br from-fuchsia-50 via-pink-50/60 to-white ring-2 ring-fuchsia-500/30 shadow-md shadow-fuchsia-500/10',
        topBar: 'from-fuchsia-500 via-pink-500 to-rose-500',
        hex: '#d946ef',
    },
};

const DEFAULT_THEME = {
    icon: HelpCircle,
    badge: 'bg-blue-50 text-blue-800 border-blue-200/90',
    dot: 'bg-blue-500',
    iconBg: 'bg-gradient-to-br from-blue-500 to-indigo-600 text-white shadow-sm shadow-blue-500/25',
    softIconBg: 'bg-blue-100 text-blue-700',
    chipIdle: 'bg-white text-slate-700 border-slate-200 hover:border-blue-300 hover:bg-blue-50/60',
    chipActive: 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white border-transparent shadow-md shadow-blue-500/25',
    cardSelected: 'border-blue-500 bg-gradient-to-br from-blue-50 via-indigo-50/60 to-white ring-2 ring-blue-500/30 shadow-md shadow-blue-500/10',
    topBar: 'from-blue-500 via-cyan-500 to-teal-500',
    hex: '#3b82f6',
};

export function getCategoryTheme(slug) {
    return CATEGORY_THEMES[slug] || DEFAULT_THEME;
}
