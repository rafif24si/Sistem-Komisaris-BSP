export function calculateKpiPercentage(targetValue, realizationValue) {
    const target = Number(targetValue);
    const realization = Number(realizationValue);
    if (!Number.isFinite(target) || target <= 0 || !Number.isFinite(realization) || realization <= 0) {
        return 0;
    }

    return Math.round(((realization / target) * 100) * 100) / 100;
}

export function formatKpiNumber(value) {
    const num = Number(value);
    if (!Number.isFinite(num)) return '0';
    return (Math.round(num * 100) / 100).toFixed(2).replace(/\.?0+$/, '');
}

export function resolveAutoPolarity(targetValue, realizationValue) {
    return calculateKpiPercentage(targetValue, realizationValue) >= 50 ? 'positive' : 'negative';
}

export function resolveAutoStatus(targetValue, realizationValue) {
    const target = Number(targetValue);
    const realization = Number(realizationValue);
    if (!Number.isFinite(target) || target <= 0 || !Number.isFinite(realization) || realization <= 0) {
        return 'Belum Tercapai';
    }

    const pct = calculateKpiPercentage(target, realization);
    if (pct <= 0) return 'Belum Tercapai';
    if (pct < 50) return 'Perlu Perhatian';
    if (pct < 100) return 'Dalam Proses';
    return 'Tercapai';
}

export function resolveKpiUnitLabel(kpi, kpiUnits = []) {
    if (!kpi) return '';
    if (kpi.kpi_unit?.name) return kpi.kpi_unit.name;
    if (kpi.kpi_unit_id && Array.isArray(kpiUnits)) {
        const found = kpiUnits.find((u) => String(u.id) === String(kpi.kpi_unit_id));
        if (found?.name) return found.name;
    }
    if (kpi.unit === '%') return 'Persen';
    return kpi.unit || '';
}
