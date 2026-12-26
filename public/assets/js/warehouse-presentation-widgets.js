/**
 * Weekly Warehouse Presentation - Live Dashboard Widget Engine
 * Fetches live data from:
 *   /weekly-report/slideshow/data (WFG, Vehicle Stay, WPM, WRM, WLQ)
 * Renders WCO-themed KPI cards, ApexCharts, tables, and editable user presentation blocks.
 */
(function (window) {
    'use strict';

    const WCO_COLORS = {
        crimson: '#8B0D0D',
        crimsonBright: '#C81E1E',
        slateDark: '#0F172A',
        slateMid: '#475569',
        slateMuted: '#64748B',
        green: '#15803D',
        amber: '#D97706',
        blue: '#1D4ED8',
        teal: '#0F766E',
        cyan: '#0891B2',
        border: '#E2E8F0',
        surface: '#F8FAFC'
    };

    const CATALOG = [
        // 1. WFG (Warehouse Finished Goods)
        {
            type: 'wfg_kpi_ytd',
            source: 'wfg',
            title: 'KPI Target Outbound YTD (Box)',
            subtitle: 'Target YTD, Actual YTD, Gap vs Target, dan YoY',
            icon: 'mdi-gauge',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'wfg_chart_ytd_donut',
            source: 'wfg',
            title: 'Donut Pencapaian Target YTD (%)',
            subtitle: 'Persentase realisasi outbound vs sisa gap target',
            icon: 'mdi-chart-donut',
            defaultCols: 4,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wfg_table_monthly',
            source: 'wfg',
            title: 'Tabel Throughput Bulanan (Box & Pallet)',
            subtitle: 'Rekap outbound, inbound, dan total throughput bulanan',
            icon: 'mdi-table',
            defaultCols: 8,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wfg_kpi_throughput_stats',
            source: 'wfg',
            title: 'KPI Statistik Throughput & Last Week',
            subtitle: 'Total Outbound/Inbound Pallet, Gap, Max/Min/Avg, & Selisih Week',
            icon: 'mdi-counter',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'wfg_chart_daily_throughput',
            source: 'wfg',
            title: 'Tren Throughput Harian (Pallet)',
            subtitle: 'Perbandingan harian Outbound vs Inbound Pallet bulan aktif',
            icon: 'mdi-chart-bar',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wfg_chart_weekly_trend',
            source: 'wfg',
            title: 'Tren Throughput Mingguan (5 Minggu)',
            subtitle: 'Outbound/Inbound Pallet mingguan & linear trendline',
            icon: 'mdi-chart-line',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wfg_kpi_plan_actual',
            source: 'wfg',
            title: 'KPI Plan vs Actual & Rata-rata Outbound',
            subtitle: 'Fulfillment % minggu lalu vs minggu ini, Avg BAS & SMU',
            icon: 'mdi-clipboard-check-outline',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'wfg_chart_plan_actual',
            source: 'wfg',
            title: 'Tren Outbound Pallet, Truk & Jam Lembur',
            subtitle: 'Korelasi harian Qty Pallet, Qty Mobil, dan Jam Lembur',
            icon: 'mdi-chart-timeline-variant',
            defaultCols: 12,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wfg_table_plan_actual',
            source: 'wfg',
            title: 'Tabel Plan vs Actual Harian',
            subtitle: 'SCM Plan, Outbound BAS/SMU, Total Box, dan % Plan vs Actual',
            icon: 'mdi-table-clock',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wfg_chart_box_mp_all',
            source: 'wfg',
            title: 'Produktivitas Box / Manpower (All S.Loc)',
            subtitle: 'Tren harian Inbound/Outbound Box & rasio Box/MP',
            icon: 'mdi-account-group-outline',
            defaultCols: 8,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wfg_table_box_mp_all',
            source: 'wfg',
            title: 'Tabel Bulanan Box / MP (All S.Loc)',
            subtitle: 'Rekap bulanan rasio Box/MP untuk BAS + SMU',
            icon: 'mdi-table-account',
            defaultCols: 4,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wfg_chart_box_mp_bas',
            source: 'wfg',
            title: 'Produktivitas Box / Manpower (BAS Only)',
            subtitle: 'Tren bulanan Box/MP BAS dibandingkan target standar',
            icon: 'mdi-account-check-outline',
            defaultCols: 8,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wfg_table_box_mp_bas',
            source: 'wfg',
            title: 'Tabel Bulanan Box / MP (BAS Only)',
            subtitle: 'Rekap bulanan rasio Box/MP khusus BAS',
            icon: 'mdi-table-check',
            defaultCols: 4,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wfg_kpi_overtime',
            source: 'wfg',
            title: 'KPI % Overtime Warehouse',
            subtitle: 'Overtime MTD tahun ini vs tahun lalu, selisih, & kuota awal',
            icon: 'mdi-clock-check-outline',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'wfg_chart_overtime',
            source: 'wfg',
            title: 'Tren % Overtime Warehouse (YoY)',
            subtitle: 'Perbandingan persentase lembur bulanan tahun ini vs tahun lalu',
            icon: 'mdi-clock-alert-outline',
            defaultCols: 12,
            defaultHeight: 'normal',
            kind: 'chart'
        },

        // 2. Vehicle Stay Duration
        {
            type: 'veh_kpi_summary',
            source: 'vehicle',
            title: 'KPI Vehicle Stay & Bottleneck',
            subtitle: 'Total Truk, Avg Check-in/Hari, Avg TAT, Over SLA %, Bottleneck',
            icon: 'mdi-truck-fast-outline',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'veh_chart_stages',
            source: 'vehicle',
            title: 'Durasi Rata-rata per Tahapan (Menit)',
            subtitle: 'Breakdown durasi proses kendaraan & identifikasi bottleneck',
            icon: 'mdi-chart-bar-stacked',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'veh_chart_daily_checkin',
            source: 'vehicle',
            title: 'Kedatangan Truk Harian (Bongkar/Muat/Retur)',
            subtitle: 'Stacked bar jumlah kedatangan truk harian di pos timbangan',
            icon: 'mdi-truck-delivery-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'veh_chart_hourly_checkin',
            source: 'vehicle',
            title: 'Tren Kedatangan Truk per Jam',
            subtitle: 'Distribusi kedatangan truk per jam (Bongkar, Muat, Retur)',
            icon: 'mdi-clock-time-eight-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'veh_chart_weekly_duration',
            source: 'vehicle',
            title: 'Tren Durasi Pabrik Mingguan & Truk > 7.5 Jam',
            subtitle: 'Rata-rata jam tinggal vs total truk & pelanggaran SLA',
            icon: 'mdi-timer-sand',
            defaultCols: 12,
            defaultHeight: 'normal',
            kind: 'chart'
        },

        // 3. WPM (Warehouse Packaging Material)
        {
            type: 'wpm_kpi_capacity',
            source: 'wpm',
            title: 'KPI Okupansi Kapasitas WPM',
            subtitle: 'Total Kapasitas, Actual Terisi, Sisa Space, & % Okupansi',
            icon: 'mdi-warehouse',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'wpm_chart_capacity_bar',
            source: 'wpm',
            title: 'Chart Kapasitas vs Actual WPM',
            subtitle: 'Bar horizontal perbandingan kapasitas vs actual per zona',
            icon: 'mdi-chart-bar-stacked',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wpm_table_zones',
            source: 'wpm',
            title: 'Tabel Kapasitas per Zona WPM',
            subtitle: 'Zona Kardus, Zona Pouch, Zona Lain-lain, dan Total',
            icon: 'mdi-table-large',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wpm_chart_soh_history',
            source: 'wpm',
            title: 'Tren SOH WPM (4 Minggu Terakhir)',
            subtitle: 'Total actual pallet dan persentase kapasitas mingguan',
            icon: 'mdi-chart-areaspline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },

        // 4. WRM (Warehouse Raw Material)
        {
            type: 'wrm_kpi_capacity',
            source: 'wrm',
            title: 'KPI Okupansi Gudang WRM (3, 5, 6 & PPIC)',
            subtitle: 'Actual Stock, Max Capacity, dan % Okupansi per gedung',
            icon: 'mdi-factory',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'wrm_table_capacity',
            source: 'wrm',
            title: 'Tabel Detail Stock WRM per Material',
            subtitle: 'Distribusi aktual pallet pada WRM 3, WRM 5, WRM 6 vs Max PPIC',
            icon: 'mdi-format-list-bulleted',
            defaultCols: 12,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wrm_chart_incoming',
            source: 'wrm',
            title: 'Detail Bongkaran WRM per Item (Stacked)',
            subtitle: 'Stacked bar bongkaran material harian dalam minggu aktif (Kg)',
            icon: 'mdi-dolly',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wrm_chart_incoming_daily',
            source: 'wrm',
            title: 'Jumlah Harian Bongkaran WRM (Kg)',
            subtitle: 'Total berat bongkaran material per hari dalam minggu aktif',
            icon: 'mdi-chart-bar',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wrm_chart_incoming_by_item',
            source: 'wrm',
            title: 'Total Bongkaran WRM per Item (Kg)',
            subtitle: 'Rekap total bongkaran minggu aktif dikelompokkan per material',
            icon: 'mdi-chart-box-outline',
            defaultCols: 12,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wrm_chart_transfer',
            source: 'wrm',
            title: 'Detail Daily Transfer WRM ke Produksi (Pallet)',
            subtitle: 'Stacked bar pengeluaran pallet ke produksi harian',
            icon: 'mdi-forklift',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wrm_chart_transfer_daily',
            source: 'wrm',
            title: 'Jumlah Transfer ke Produksi Harian (Pallet)',
            subtitle: 'Total pallet transfer ke produksi per hari',
            icon: 'mdi-chart-bar',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wrm_chart_transfer_by_item',
            source: 'wrm',
            title: 'Detail Material Transfer ke Produksi (Pallet)',
            subtitle: 'Total pallet transfer per material beserta Grand Total',
            icon: 'mdi-chart-box',
            defaultCols: 12,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wrm_chart_gula_kelapa',
            source: 'wrm',
            title: 'Tren Transfer Gula Kelapa (26 Minggu)',
            subtitle: 'Gula Kelapa, Grade B, dan rata-rata pemakaian harian (Kg)',
            icon: 'mdi-chart-line-variant',
            defaultCols: 12,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wrm_chart_susut_monthly',
            source: 'wrm',
            title: 'Tren Bulanan Susut Gula (Kg & %)',
            subtitle: 'Realisasi qty susut dan persentase susut bulanan + YTD',
            icon: 'mdi-scale-unbalanced',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wrm_chart_susut_detail',
            source: 'wrm',
            title: 'Detail Susut Gula per Material (Kg & %)',
            subtitle: 'Perbandingan qty susut dan % susut tiap material + YTD',
            icon: 'mdi-chart-line',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wrm_table_susut',
            source: 'wrm',
            title: 'Tabel Rekap Susut Gula per Material',
            subtitle: 'Qty Susut, Qty Transfer, % Susut, Susut WCP, dan Inc Waste',
            icon: 'mdi-table-check',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },

        // 5. WLQ (Warehouse Liquid)
        {
            type: 'wlq_kpi_tanks',
            source: 'wlq',
            title: 'KPI Kapasitas Tanki Glukosa & Fruktosa',
            subtitle: 'Isi Tanki (Ton & %), Space Tersedia, dan Selisih SAP',
            icon: 'mdi-storage-tank-outline',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'wlq_chart_glukosa_pie',
            source: 'wlq',
            title: 'Space Tanki Glukosa (B008)',
            subtitle: 'Pie chart Tanki Isi vs Space tersedia (Ton & %)',
            icon: 'mdi-chart-pie',
            defaultCols: 4,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wlq_chart_fruktosa_pie',
            source: 'wlq',
            title: 'Space Tanki Fruktosa (B009)',
            subtitle: 'Pie chart Tanki Isi vs Space tersedia (Ton & %)',
            icon: 'mdi-chart-pie',
            defaultCols: 4,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wlq_table_tanks',
            source: 'wlq',
            title: 'Tabel Stock Tanki WLQ (Aktual vs SAP vs HMI)',
            subtitle: 'Perbandingan Aktual, SAP, HMI, Diff, & % Selisih Fisik vs SAP',
            icon: 'mdi-table',
            defaultCols: 4,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wlq_chart_daily',
            source: 'wlq',
            title: 'Tren Harian Transfer & Incoming Liquid (Kg)',
            subtitle: 'Pergerakan harian Glukosa dan Fruktosa/HFCS',
            icon: 'mdi-water-sync',
            defaultCols: 12,
            defaultHeight: 'normal',
            kind: 'chart'
        },

        // 6. WSP (Warehouse Sparepart & Batubara)
        {
            type: 'wsp_chart_batubara_monthly',
            source: 'wsp',
            title: 'Reservasi Batubara Bulanan (Ton)',
            subtitle: 'Tren total reservasi batubara per bulan (Jan - Des)',
            icon: 'mdi-chart-line',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wsp_chart_batubara_daily',
            source: 'wsp',
            title: 'Reservasi Batubara Harian (Ton)',
            subtitle: 'Tren total reservasi batubara harian pada minggu aktif',
            icon: 'mdi-chart-timeline-variant',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wsp_table_batubara_summary',
            source: 'wsp',
            title: 'Summary Stock Batubara & XDays',
            subtitle: 'Stock On Hand WSP (80000013), Avg Reservasi, XDays, & Estimasi Habis',
            icon: 'mdi-fire',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wsp_chart_solar_weekly',
            source: 'wsp',
            title: 'Pemakaian Solar by Week (Liter & Transaksi)',
            subtitle: 'Total liter per minggu dan banyaknya transaksi harian',
            icon: 'mdi-gas-station',
            defaultCols: 7,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wsp_chart_solar_usage',
            source: 'wsp',
            title: 'Usage MHE Solar (Pie Chart Unit)',
            subtitle: 'Distribusi pemakaian solar berdasarkan unit/MHE',
            icon: 'mdi-chart-pie',
            defaultCols: 5,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wsp_table_solar_highlight',
            source: 'wsp',
            title: 'Highlight Stock Solar',
            subtitle: 'SOH Solar, pemakaian minggu aktif, & estimasi cukup sampai',
            icon: 'mdi-format-list-numbered',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'table'
        },
        {
            type: 'wsp_po_import_master_detail',
            source: 'wsp',
            title: 'Outstanding PO Import (Master-Detail)',
            subtitle: 'Tabel PO Import Open + penjelasan & foto SAP per point (auto-split saat Export)',
            icon: 'mdi-ship-wheel',
            defaultCols: 12,
            defaultHeight: 'tall',
            kind: 'po_import_master_detail'
        },
        {
            type: 'wcp_before_after',
            source: 'wfg',
            title: '(WCP) Before-After Improvement',
            subtitle: 'Foto Before & After serta poin hasil trial WCP',
            icon: 'mdi-recycle',
            defaultCols: 12,
            defaultHeight: 'tall',
            kind: 'wcp_before_after'
        },
        {
            type: 'wh_cost_ratio_table',
            source: 'wfg',
            title: 'Cost Ratio Warehouse (Actual Cost)',
            subtitle: 'Tabel bulanan Total Cost, Pareto, EXC Pareto, PGI Value & % Cost Ratio',
            icon: 'mdi-cash-multiple',
            defaultCols: 12,
            defaultHeight: 'tall',
            kind: 'cost_ratio_table'
        },
        {
            type: 'wh_improvement_before_after',
            source: 'wfg',
            title: 'Improvement (Before vs After)',
            subtitle: 'Perbandingan kondisi sebelum & sesudah improvement operasional',
            icon: 'mdi-lightbulb-on-outline',
            defaultCols: 12,
            defaultHeight: 'tall',
            kind: 'improvement_before_after'
        },

        // 7. Elemen Manual & Kustom User
        {
            type: 'manual_insight',
            source: 'manual',
            title: 'Analisis & Catatan Temuan',
            subtitle: 'Poin analisis eksekutif yang dapat diedit langsung',
            icon: 'mdi-text-box-edit-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'manual'
        },
        {
            type: 'manual_action_plan',
            source: 'manual',
            title: 'Action Plan Improvement',
            subtitle: 'Daftar program perbaikan bernomor 01, 02, 03 gaya WCO',
            icon: 'mdi-clipboard-check-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'manual'
        },
        {
            type: 'manual_photo',
            source: 'manual',
            title: 'Foto & Dokumentasi Lapangan',
            subtitle: 'Upload foto before/after, temuan gudang, atau dokumentasi',
            icon: 'mdi-image-plus-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'manual'
        },
        {
            type: 'manual_kpi',
            source: 'manual',
            title: 'Kartu Highlight KPI Custom',
            subtitle: 'Blok sorotan angka atau target strategis dengan pilihan warna',
            icon: 'mdi-card-text-outline',
            defaultCols: 4,
            defaultHeight: 'compact',
            kind: 'manual'
        },
        {
            type: 'manual_table',
            source: 'manual',
            title: 'Tabel Custom (Edit Langsung)',
            subtitle: 'Buat tabel bebas: tambah/hapus baris & kolom, edit sel langsung',
            icon: 'mdi-table-edit',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'manual'
        }
    ];

    const chartInstances = {};
    const renderedPayloads = {};

    function esc(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fmtNum(val, dec) {
        if (val === null || val === undefined || isNaN(Number(val))) return '-';
        return Number(val).toLocaleString('id-ID', {
            minimumFractionDigits: dec || 0,
            maximumFractionDigits: dec !== undefined ? dec : 2
        });
    }

    function fmtInt(val) {
        if (val === null || val === undefined || isNaN(Number(val))) return '-';
        return Math.round(Number(val)).toLocaleString('id-ID');
    }

    const DataStore = {
        cache: {},
        pending: {},
        endpoints: {
            slideshowData: '/weekly-report/slideshow/data',
            uploadImage: '/weekly-report/studio/upload-image'
        },

        setEndpoints(eps) {
            Object.assign(this.endpoints, eps || {});
        },

        invalidate() {
            this.cache = {};
            this.pending = {};
        },

        buildUrl(filter) {
            const params = new URLSearchParams();
            if (filter && filter.year) params.set('year', String(filter.year));
            if (filter && filter.weekStart) params.set('week_start', String(filter.weekStart));
            if (filter && filter.updateDate) params.set('update_date', String(filter.updateDate));
            return this.endpoints.slideshowData + '?' + params.toString();
        },

        async fetchAll(filter) {
            const key = `${filter.year || ''}|${filter.weekStart || ''}|${filter.updateDate || ''}`;
            if (this.cache[key]) return this.cache[key];
            if (this.pending[key]) return this.pending[key];

            const url = this.buildUrl(filter);
            const promise = fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(async (res) => {
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    const json = await res.json();
                    this.cache[key] = json;
                    delete this.pending[key];
                    return json;
                })
                .catch((err) => {
                    delete this.pending[key];
                    throw err;
                });

            this.pending[key] = promise;
            return promise;
        }
    };

    function destroyChart(id) {
        if (chartInstances[id]) {
            try {
                chartInstances[id].destroy();
            } catch (e) {
                // ignore destroy errors
            }
            delete chartInstances[id];
        }
    }

    function getChartHeight(heightMode, isPresent) {
        if (isPresent) {
            if (heightMode === 'mini') return 165;
            if (heightMode === 'compact') return 215;
            if (heightMode === 'tall') return 400;
            return 300;
        }
        if (heightMode === 'mini') return 125;
        if (heightMode === 'compact') return 160;
        if (heightMode === 'tall') return 285;
        return 215;
    }

    function baseChartOptions(height) {
        return {
            chart: {
                height: height,
                fontFamily: 'Plus Jakarta Sans, Inter, sans-serif',
                toolbar: { show: false },
                animations: { enabled: false },
                background: 'transparent'
            },
            grid: {
                borderColor: '#E2E8F0',
                strokeDashArray: 3,
                padding: { left: 6, right: 8, top: 12, bottom: 0 }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '11px',
                fontWeight: 600,
                labels: { colors: '#334155' },
                markers: { width: 9, height: 9, radius: 2 }
            },
            tooltip: {
                theme: 'light',
                style: { fontSize: '11px' }
            },
            dataLabels: {
                enabled: true,
                offsetY: -4,
                style: {
                    fontSize: '9px',
                    fontWeight: 700,
                    colors: ['#1E293B']
                },
                background: {
                    enabled: true,
                    foreColor: '#FFFFFF',
                    padding: 2,
                    borderRadius: 2,
                    borderWidth: 0,
                    opacity: 0.85
                },
                formatter: (val) => {
                    if (val === null || val === undefined || val === '') return '';
                    const n = Number(val);
                    if (Number.isNaN(n) || n === 0) return '';
                    if (Math.abs(n) > 0 && Math.abs(n) < 1) {
                        return n.toFixed(3).replace(/\.?0+$/, '').replace('.', ',');
                    }
                    if (!Number.isInteger(n)) {
                        return n.toFixed(2).replace(/\.?0+$/, '').replace('.', ',');
                    }
                    return Math.round(n).toLocaleString('id-ID');
                }
            }
        };
    }

    function renderKpiStrip(container, items) {
        const cols = items.length >= 6 ? 3 : items.length >= 4 ? 4 : items.length || 1;
        let html = `<div class="wp-kpi-grid" style="grid-template-columns: repeat(${cols}, minmax(0, 1fr));">`;
        items.forEach((item) => {
            const tone = item.tone || 'neutral';
            html += `
                <div class="wp-kpi-box wp-tone-${esc(tone)}">
                    <div class="wp-kpi-label">${esc(item.label)}</div>
                    <div class="wp-kpi-value">${esc(item.value)}</div>
                    <div class="wp-kpi-sub">${esc(item.sub || '')}</div>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    }

    function renderTable(container, headers, rows, emptyMsg) {
        if (!rows || !rows.length) {
            renderEmpty(container, emptyMsg || 'Belum ada data tabel untuk periode ini.');
            return;
        }
        let html = '<div class="wp-table-wrap"><table class="wp-table"><thead><tr>';
        headers.forEach((h) => {
            html += `<th class="${h.align === 'right' ? 'text-end' : h.align === 'center' ? 'text-center' : ''}">${esc(h.label)}</th>`;
        });
        html += '</tr></thead><tbody>';
        rows.forEach((r) => {
            html += '<tr>';
            r.forEach((cell, idx) => {
                const align = headers[idx] && headers[idx].align;
                const cls = align === 'right' ? 'text-end' : align === 'center' ? 'text-center' : '';
                if (cell && typeof cell === 'object') {
                    html += `<td class="${cls}"><span class="wp-status-tag wp-tag-${esc(cell.tone || 'neutral')}">${esc(cell.text)}</span></td>`;
                } else {
                    html += `<td class="${cls}">${esc(cell)}</td>`;
                }
            });
            html += '</tr>';
        });
        html += '</tbody></table></div>';
        container.innerHTML = html;
    }

    function renderLoading(container, label) {
        container.innerHTML = `
            <div class="wp-state wp-state-loading" role="status" aria-live="polite">
                <span class="wp-spinner" aria-hidden="true"></span>
                <span>Memuat ${esc(label || 'data dashboard')}...</span>
            </div>
        `;
    }

    function renderEmpty(container, message) {
        container.innerHTML = `
            <div class="wp-state wp-state-empty">
                <i class="mdi mdi-database-off-outline" aria-hidden="true"></i>
                <div>
                    <div class="wp-state-title">Data tidak tersedia</div>
                    <div class="wp-state-desc">${esc(message || 'Tidak ada catatan pada periode yang dipilih.')}</div>
                </div>
            </div>
        `;
    }

    function renderError(container, errMsg, onRetry) {
        container.innerHTML = `
            <div class="wp-state wp-state-error" role="alert">
                <i class="mdi mdi-alert-circle-outline" aria-hidden="true"></i>
                <div>
                    <div class="wp-state-title">Gagal memuat data</div>
                    <div class="wp-state-desc">${esc(errMsg || 'Terjadi kendala saat mengambil API Weekly Report.')}</div>
                </div>
                <button type="button" class="wp-retry-btn">Coba Lagi</button>
            </div>
        `;
        const btn = container.querySelector('.wp-retry-btn');
        if (btn && typeof onRetry === 'function') {
            btn.addEventListener('click', onRetry);
        }
    }

    function mountApexChart(container, instanceId, options) {
        destroyChart(instanceId);
        container.innerHTML = `<div class="wp-chart-mount" id="chart-${esc(instanceId)}"></div>`;
        const el = container.querySelector('.wp-chart-mount');
        const chart = new ApexCharts(el, options);
        chart.render();
        chartInstances[instanceId] = chart;
        return chart;
    }

    async function renderWidget(container, widget, filter, options) {
        const opts = options || {};
        const instanceId = widget.id;
        const chartH = getChartHeight(widget.height || 'normal', !!opts.isPresent);

        // ================= MANUAL / USER-CUSTOM WIDGETS =================
        if (widget.type === 'manual_insight') {
            destroyChart(instanceId);
            const heading = widget.data && widget.data.heading ? widget.data.heading : 'Analisis & Catatan Utama';
            const bullets = widget.data && Array.isArray(widget.data.bullets) && widget.data.bullets.length
                ? widget.data.bullets
                : [
                    'Ringkasan performa gudang minggu ini dibandingkan dengan target.',
                    'Temuan utama di area WFG, Vehicle Stay, WPM, WRM, atau WLQ.',
                    'Tindak lanjut prioritas untuk minggu berikutnya.'
                ];

            renderedPayloads[instanceId] = { kind: 'insight', heading, bullets };

            if (opts.readOnly) {
                container.innerHTML = `
                    <div class="wp-insight-box">
                        <div class="wp-insight-title">${esc(heading)}</div>
                        <ul class="wp-insight-list">
                            ${bullets.map((b) => `<li>${esc(b)}</li>`).join('')}
                        </ul>
                    </div>
                `;
            } else {
                container.innerHTML = `
                    <div class="wp-insight-box">
                        <div class="wp-insight-title" contenteditable="true" data-manual-field="heading">${esc(heading)}</div>
                        <textarea class="wp-insight-editor" rows="5" aria-label="Poin analisis, satu baris per poin">${esc(bullets.join('\n'))}</textarea>
                        <div class="wp-editor-hint">Tulis satu poin per baris. Perubahan tersimpan otomatis.</div>
                    </div>
                `;
                const titleEl = container.querySelector('[data-manual-field="heading"]');
                const ta = container.querySelector('.wp-insight-editor');
                const sync = () => {
                    widget.data = {
                        heading: titleEl.textContent.trim() || 'Analisis & Catatan Utama',
                        bullets: ta.value.split('\n').map((s) => s.trim()).filter(Boolean)
                    };
                    renderedPayloads[instanceId] = { kind: 'insight', ...widget.data };
                    if (opts.onChange) opts.onChange();
                };
                titleEl.addEventListener('blur', sync);
                ta.addEventListener('input', sync);
            }
            return;
        }

        if (widget.type === 'manual_action_plan') {
            destroyChart(instanceId);
            const items = widget.data && Array.isArray(widget.data.items) && widget.data.items.length
                ? widget.data.items
                : [
                    { title: 'Optimalisasi Loading & Turnaround Time', desc: 'Jaga rata-rata durasi truk di bawah SLA 450 menit.', status: 'ON PROGRESS' },
                    { title: 'Kontrol Kapasitas WPM & WRM', desc: 'Monitoring utilisasi ruang simpan dan penataan pallet.', status: 'OPEN' },
                    { title: 'Pengendalian Susut & Selisih SAP', desc: 'Verifikasi stock opname harian gula dan liquid.', status: 'ON PROGRESS' }
                ];

            renderedPayloads[instanceId] = { kind: 'action_plan', items };

            const renderActionHtml = () => {
                let html = '<div class="wp-action-list">';
                items.forEach((it, idx) => {
                    const num = String(idx + 1).padStart(2, '0');
                    const statusTone = /done|selesai/i.test(it.status) ? 'ok' : /open/i.test(it.status) ? 'neutral' : 'warn';
                    html += `
                        <div class="wp-action-item" data-action-idx="${idx}">
                            <div class="wp-action-num">${num}</div>
                            <div class="wp-action-body">
                                <div class="wp-action-top">
                                    <div class="wp-action-title" ${opts.readOnly ? '' : 'contenteditable="true" data-af="title"'}>${esc(it.title)}</div>
                                    <span class="wp-status-tag wp-tag-${statusTone}" ${opts.readOnly ? '' : 'contenteditable="true" data-af="status"'}>${esc(it.status || 'OPEN')}</span>
                                </div>
                                <div class="wp-action-desc" ${opts.readOnly ? '' : 'contenteditable="true" data-af="desc"'}>${esc(it.desc)}</div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                if (!opts.readOnly) {
                    html += `
                        <div class="wp-action-controls">
                            <button type="button" class="wp-mini-btn" data-act="add">+ Tambah Poin</button>
                            ${items.length > 1 ? '<button type="button" class="wp-mini-btn" data-act="remove">- Hapus Terakhir</button>' : ''}
                        </div>
                    `;
                }
                container.innerHTML = html;

                if (!opts.readOnly) {
                    container.querySelectorAll('.wp-action-item').forEach((row) => {
                        const i = parseInt(row.dataset.actionIdx, 10);
                        row.querySelectorAll('[data-af]').forEach((el) => {
                            el.addEventListener('blur', () => {
                                items[i][el.dataset.af] = el.textContent.trim();
                                widget.data = { items };
                                renderedPayloads[instanceId] = { kind: 'action_plan', items };
                                if (opts.onChange) opts.onChange();
                            });
                        });
                    });
                    const addBtn = container.querySelector('[data-act="add"]');
                    if (addBtn) {
                        addBtn.addEventListener('click', () => {
                            items.push({ title: 'Program Perbaikan Baru', desc: 'Deskripsi singkat langkah kerja dan PIC.', status: 'OPEN' });
                            widget.data = { items };
                            if (opts.onChange) opts.onChange();
                            renderActionHtml();
                        });
                    }
                    const remBtn = container.querySelector('[data-act="remove"]');
                    if (remBtn) {
                        remBtn.addEventListener('click', () => {
                            items.pop();
                            widget.data = { items };
                            if (opts.onChange) opts.onChange();
                            renderActionHtml();
                        });
                    }
                }
            };

            renderActionHtml();
            return;
        }

        if (widget.type === 'manual_photo') {
            destroyChart(instanceId);
            const photos = (widget.data && Array.isArray(widget.data.photos)) ? widget.data.photos : [];
            widget.data = { photos };
            renderedPayloads[instanceId] = { kind: 'photo', photos };

            const renderPhotoUi = () => {
                const cols = photos.length <= 1 ? 1 : 2;
                let html = '';

                if (photos.length) {
                    html += `<div class="wp-photo-grid" style="grid-template-columns: repeat(${cols}, minmax(0, 1fr));">`;
                    photos.forEach((p, idx) => {
                        html += `
                            <figure class="wp-photo-card" data-photo-idx="${idx}">
                                <div class="wp-photo-img-wrap">
                                    <img src="${esc(p.url)}" alt="${esc(p.caption || 'Dokumentasi lapangan')}" width="400" height="240">
                                    ${opts.readOnly ? '' : `<button type="button" class="wp-photo-del" data-del-photo="${idx}" aria-label="Hapus foto"><i class="mdi mdi-close" aria-hidden="true"></i></button>`}
                                </div>
                                <figcaption class="wp-photo-caption" ${opts.readOnly ? '' : 'contenteditable="true" data-cap-idx="' + idx + '"'}>${esc(p.caption || 'Keterangan foto')}</figcaption>
                            </figure>
                        `;
                    });
                    html += '</div>';
                } else if (opts.readOnly) {
                    html += '<div class="wp-state"><div class="wp-state-desc">Belum ada foto yang diunggah.</div></div>';
                } else {
                    html += `
                        <div class="wp-photo-empty">
                            <i class="mdi mdi-camera-plus-outline" aria-hidden="true"></i>
                            <div class="wp-state-title">Unggah Foto Dokumentasi</div>
                            <div class="wp-state-desc">JPG, PNG, atau WEBP (maks 10MB, otomatis dikompresi hingga 4 foto per blok).</div>
                        </div>
                    `;
                }

                if (!opts.readOnly && photos.length < 4) {
                    html += `
                        <div class="wp-photo-bar">
                            <label class="wp-mini-btn wp-upload-label">
                                <i class="mdi mdi-upload" aria-hidden="true"></i>
                                <span>${photos.length ? 'Tambah Foto' : 'Pilih Foto'}</span>
                                <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="wp-file-input" style="display:none;">
                            </label>
                            <span class="wp-upload-status"></span>
                        </div>
                    `;
                }

                container.innerHTML = html;

                if (!opts.readOnly) {
                    container.querySelectorAll('[data-cap-idx]').forEach((el) => {
                        el.addEventListener('blur', () => {
                            const i = parseInt(el.dataset.capIdx, 10);
                            if (photos[i]) {
                                photos[i].caption = el.textContent.trim();
                                widget.data = { photos };
                                renderedPayloads[instanceId] = { kind: 'photo', photos };
                                if (opts.onChange) opts.onChange();
                            }
                        });
                    });

                    container.querySelectorAll('[data-del-photo]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const i = parseInt(btn.dataset.delPhoto, 10);
                            photos.splice(i, 1);
                            widget.data = { photos };
                            renderedPayloads[instanceId] = { kind: 'photo', photos };
                            if (opts.onChange) opts.onChange();
                            renderPhotoUi();
                        });
                    });

                    const fileInput = container.querySelector('.wp-file-input');
                    const statusEl = container.querySelector('.wp-upload-status');
                    if (fileInput) {
                        fileInput.addEventListener('change', async () => {
                            const files = Array.from(fileInput.files || []).slice(0, Math.max(0, 4 - photos.length));
                            if (!files.length) return;
                            const csrf = document.querySelector('meta[name="csrf-token"]');
                            const token = csrf ? csrf.getAttribute('content') : '';

                            if (statusEl) statusEl.textContent = 'Mengunggah foto...';
                            for (const file of files) {
                                const fd = new FormData();
                                fd.append('image', file);
                                try {
                                    const res = await fetch(DataStore.endpoints.uploadImage, {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': token,
                                            'Accept': 'application/json',
                                            'X-Requested-With': 'XMLHttpRequest'
                                        },
                                        body: fd
                                    });
                                    const json = await res.json();
                                    if (!res.ok || !json.url) {
                                        throw new Error(json.message || 'Gagal mengunggah foto');
                                    }
                                    const baseName = file.name.replace(/\.[^/.]+$/, '').replace(/[_-]+/g, ' ');
                                    photos.push({ url: json.url, caption: baseName || 'Dokumentasi' });
                                } catch (err) {
                                    if (statusEl) statusEl.textContent = err.message || 'Upload gagal';
                                }
                            }
                            widget.data = { photos };
                            renderedPayloads[instanceId] = { kind: 'photo', photos };
                            if (opts.onChange) opts.onChange();
                            renderPhotoUi();
                        });
                    }
                }
            };

            renderPhotoUi();
            return;
        }

        if (widget.type === 'manual_kpi') {
            destroyChart(instanceId);
            const d = Object.assign({
                label: 'TARGET PRIORITAS MINGGU INI',
                value: '100%',
                sub: 'Klik teks untuk mengubah angka & keterangan',
                tone: 'crimson'
            }, widget.data || {});

            const validTones = ['crimson', 'neutral', 'ok', 'warn', 'danger'];
            if (!validTones.includes(d.tone)) d.tone = 'crimson';

            renderedPayloads[instanceId] = {
                kind: 'kpi',
                items: [{ label: d.label, value: d.value, sub: d.sub, tone: d.tone }]
            };

            const toneLabels = {
                crimson: 'Merah BAS',
                neutral: 'Netral',
                ok: 'Hijau (OK)',
                warn: 'Kuning (Warn)',
                danger: 'Merah Soft'
            };

            let html = `
                <div class="wp-kpi-box wp-tone-${esc(d.tone)} wp-kpi-hero">
                    <div class="wp-kpi-label" ${opts.readOnly ? '' : 'contenteditable="true" data-mf="label"'}>${esc(d.label)}</div>
                    <div class="wp-kpi-value" ${opts.readOnly ? '' : 'contenteditable="true" data-mf="value"'}>${esc(d.value)}</div>
                    <div class="wp-kpi-sub" ${opts.readOnly ? '' : 'contenteditable="true" data-mf="sub"'}>${esc(d.sub)}</div>
                </div>
            `;
            if (!opts.readOnly) {
                html += `
                    <div class="wp-action-controls" style="justify-content:space-between;align-items:center;">
                        <span style="font-size:10.5px;color:#64748B;">Warna Kartu:</span>
                        <select class="wp-tone-select" aria-label="Pilih warna kartu KPI">
                            ${validTones.map((t) => `<option value="${t}" ${d.tone === t ? 'selected' : ''}>${toneLabels[t]}</option>`).join('')}
                        </select>
                    </div>
                `;
            }

            container.innerHTML = html;

            if (!opts.readOnly) {
                const syncKpi = () => {
                    widget.data = {
                        label: d.label,
                        value: d.value,
                        sub: d.sub,
                        tone: d.tone
                    };
                    renderedPayloads[instanceId] = {
                        kind: 'kpi',
                        items: [{ label: d.label, value: d.value, sub: d.sub, tone: d.tone }]
                    };
                    if (opts.onChange) opts.onChange();
                };

                container.querySelectorAll('[data-mf]').forEach((el) => {
                    el.addEventListener('blur', () => {
                        d[el.dataset.mf] = el.textContent.trim();
                        syncKpi();
                    });
                });

                const sel = container.querySelector('.wp-tone-select');
                if (sel) {
                    sel.addEventListener('change', () => {
                        d.tone = sel.value;
                        syncKpi();
                        renderWidget(container, widget, filter, options);
                    });
                }
            }
            return;
        }

        if (widget.type === 'manual_table') {
            destroyChart(instanceId);
            const tableData = Object.assign({
                headers: ['Item / Area', 'Target', 'Aktual', 'Keterangan'],
                rows: [
                    ['WFG Outbound', '10.000 Box', '9.850 Box', 'On Track'],
                    ['WRM Receiving', '120 Ton', '125 Ton', 'Selesai'],
                    ['WPM Space', '85%', '78%', 'Aman']
                ]
            }, widget.data || {});

            if (!Array.isArray(tableData.headers) || !tableData.headers.length) {
                tableData.headers = ['Kolom 1', 'Kolom 2'];
            }
            if (!Array.isArray(tableData.rows)) {
                tableData.rows = [];
            }

            const syncPayload = () => {
                widget.data = {
                    headers: tableData.headers,
                    rows: tableData.rows
                };
                renderedPayloads[instanceId] = {
                    kind: 'table',
                    headers: tableData.headers.map((h) => ({ label: String(h || '') })),
                    rows: tableData.rows.map((r) => r.map((c) => String(c ?? '')))
                };
            };
            syncPayload();

            const renderEditableTable = () => {
                let html = '<div class="wp-table-wrap"><table class="wp-table wp-table-editable"><thead><tr>';
                tableData.headers.forEach((h, cIdx) => {
                    html += `<th ${opts.readOnly ? '' : `contenteditable="true" data-th-idx="${cIdx}"`}>${esc(h)}</th>`;
                });
                html += '</tr></thead><tbody>';
                tableData.rows.forEach((r, rIdx) => {
                    html += '<tr>';
                    tableData.headers.forEach((_, cIdx) => {
                        const val = r[cIdx] !== undefined ? r[cIdx] : '';
                        html += `<td ${opts.readOnly ? '' : `contenteditable="true" data-cell-r="${rIdx}" data-cell-c="${cIdx}"`}>${esc(val)}</td>`;
                    });
                    html += '</tr>';
                });
                html += '</tbody></table></div>';

                if (!opts.readOnly) {
                    html += `
                        <div class="wp-action-controls">
                            <button type="button" class="wp-mini-btn" data-tbl="add-row">+ Baris</button>
                            ${tableData.rows.length > 1 ? '<button type="button" class="wp-mini-btn" data-tbl="del-row">- Baris</button>' : ''}
                            <button type="button" class="wp-mini-btn" data-tbl="add-col">+ Kolom</button>
                            ${tableData.headers.length > 2 ? '<button type="button" class="wp-mini-btn" data-tbl="del-col">- Kolom</button>' : ''}
                        </div>
                    `;
                }

                container.innerHTML = html;

                if (!opts.readOnly) {
                    container.querySelectorAll('[data-th-idx]').forEach((el) => {
                        el.addEventListener('blur', () => {
                            const ci = parseInt(el.dataset.thIdx, 10);
                            tableData.headers[ci] = el.textContent.trim() || `Kolom ${ci + 1}`;
                            syncPayload();
                            if (opts.onChange) opts.onChange();
                        });
                    });
                    container.querySelectorAll('[data-cell-r]').forEach((el) => {
                        el.addEventListener('blur', () => {
                            const ri = parseInt(el.dataset.cellR, 10);
                            const ci = parseInt(el.dataset.cellC, 10);
                            if (!tableData.rows[ri]) tableData.rows[ri] = [];
                            tableData.rows[ri][ci] = el.textContent.trim();
                            syncPayload();
                            if (opts.onChange) opts.onChange();
                        });
                    });

                    const bindBtn = (act, fn) => {
                        const b = container.querySelector(`[data-tbl="${act}"]`);
                        if (b) {
                            b.addEventListener('click', () => {
                                fn();
                                syncPayload();
                                if (opts.onChange) opts.onChange();
                                renderEditableTable();
                            });
                        }
                    };
                    bindBtn('add-row', () => {
                        tableData.rows.push(tableData.headers.map(() => '-'));
                    });
                    bindBtn('del-row', () => {
                        if (tableData.rows.length > 1) tableData.rows.pop();
                    });
                    bindBtn('add-col', () => {
                        tableData.headers.push(`Kolom ${tableData.headers.length + 1}`);
                        tableData.rows.forEach((r) => r.push('-'));
                    });
                    bindBtn('del-col', () => {
                        if (tableData.headers.length > 2) {
                            tableData.headers.pop();
                            tableData.rows.forEach((r) => r.pop());
                        }
                    });
                }
            };

            renderEditableTable();
            return;
        }

        // ================= LIVE WEEKLY REPORT WIDGETS =================
        renderLoading(container, widget.title);

        try {
            const res = await DataStore.fetchAll(filter || {});
            if (!res || !res.status) {
                return renderEmpty(container, 'Response API Weekly Report kosong.');
            }

            // -------- 1. WFG --------
            if (widget.type === 'wfg_kpi_ytd') {
                const s2 = res.slide2 || {};
                const pct = s2.donut ? s2.donut.actual_pct : 0;
                const yoyPct = Number(s2.versus_prev_pct || 0);
                const items = [
                    {
                        label: `TARGET OUTBOUND ${res.year || ''}`,
                        value: fmtInt(s2.target_ytd) + ' Box',
                        sub: s2.target_note || 'Target tahunan WFG',
                        tone: 'neutral'
                    },
                    {
                        label: 'ACTUAL YTD',
                        value: fmtInt(s2.actual_ytd) + ' Box',
                        sub: `Pencapaian ${fmtNum(pct, 1)}% dari target`,
                        tone: 'crimson'
                    },
                    {
                        label: 'GAP VS TARGET',
                        value: fmtInt(s2.gap_vs_target) + ' Box',
                        sub: Number(s2.gap_vs_target) >= 0 ? 'Melampaui target' : 'Sisa menuju target',
                        tone: Number(s2.gap_vs_target) >= 0 ? 'ok' : 'warn'
                    },
                    {
                        label: `VS YTD ${res.prev_year || ''}`,
                        value: (yoyPct >= 0 ? '+' : '') + fmtNum(yoyPct, 2) + '%',
                        sub: `Selisih ${fmtInt(s2.versus_prev)} Box`,
                        tone: yoyPct >= 0 ? 'ok' : 'danger'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'wfg_chart_ytd_donut') {
                const d = (res.slide2 && res.slide2.donut) || {};
                const act = Number(d.actual_pct || 0);
                const gap = Number(d.gap_pct || 0);
                if (act === 0 && gap === 0) return renderEmpty(container, 'Data Target YTD belum diisi.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'donut' }),
                    series: [act, gap],
                    labels: ['Actual (%)', 'Sisa Target (%)'],
                    colors: [WCO_COLORS.crimson, '#E2E8F0'],
                    legend: { position: 'bottom', fontSize: '11px' },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '64%',
                                labels: {
                                    show: true,
                                    total: {
                                        show: true,
                                        label: 'Actual YTD',
                                        formatter: () => `${fmtNum(act, 1)}%`
                                    }
                                }
                            }
                        }
                    }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wfg_table_monthly') {
                const list = (res.slide2 && res.slide2.monthly_table) || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data throughput bulanan.');

                const headers = [
                    { label: 'Bulan' },
                    { label: 'Outbound (Box)', align: 'right' },
                    { label: 'Outbound (Pal)', align: 'right' },
                    { label: 'Inbound (Box)', align: 'right' },
                    { label: 'Total (Box)', align: 'right' }
                ];
                const rows = list.slice(0, 8).map((r) => [
                    r.month_label || '-',
                    fmtInt(r.qty_outbound_box),
                    fmtInt(r.qty_outbound_pallet),
                    fmtInt(r.qty_inbound_box),
                    fmtInt(r.total_throughput_box)
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wfg_kpi_throughput_stats') {
                const st = (res.slide3 && res.slide3.stats) || {};
                const lw = (res.slide3 && res.slide3.last_week) || {};
                const diffOut = Number(lw.diff_outbound || 0);
                const diffIn = Number(lw.diff_inbound || 0);
                const items = [
                    {
                        label: 'TOTAL OUTBOUND',
                        value: fmtInt(st.total_outbound) + ' Pal',
                        sub: `Avg ${fmtInt(st.avg_outbound)} | Max ${fmtInt(st.max_outbound)}`,
                        tone: 'crimson'
                    },
                    {
                        label: 'TOTAL INBOUND',
                        value: fmtInt(st.total_inbound) + ' Pal',
                        sub: `Avg ${fmtInt(st.avg_inbound)} | Max ${fmtInt(st.max_inbound)}`,
                        tone: 'neutral'
                    },
                    {
                        label: 'GAP (OUT - IN)',
                        value: fmtInt(st.gap) + ' Pal',
                        sub: 'Selisih bulan berjalan',
                        tone: Number(st.gap) >= 0 ? 'ok' : 'warn'
                    },
                    {
                        label: 'VS LAST WEEK (OUT / IN)',
                        value: `${diffOut >= 0 ? '+' : ''}${fmtInt(diffOut)} / ${diffIn >= 0 ? '+' : ''}${fmtInt(diffIn)}`,
                        sub: `LW Out: ${fmtInt(lw.outbound)} | In: ${fmtInt(lw.inbound)}`,
                        tone: diffOut >= 0 ? 'ok' : 'warn'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'wfg_chart_daily_throughput') {
                const list = (res.slide3 && res.slide3.daily_chart) || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data throughput harian.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [
                        { name: 'Outbound (Pal)', data: list.map((d) => Number(d.outbound_pal || 0)) },
                        { name: 'Inbound (Pal)', data: list.map((d) => Number(d.inbound_pal || 0)) }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark],
                    plotOptions: { bar: { columnWidth: '62%', borderRadius: 2 } },
                    xaxis: { categories: list.map((d) => d.day_label), labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wfg_chart_weekly_trend') {
                const list = (res.slide3 && res.slide3.weekly_trend) || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data tren mingguan.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Outbound (Pal)', type: 'column', data: list.map((w) => Number(w.outbound_pallet || 0)) },
                        { name: 'Inbound (Pal)', type: 'column', data: list.map((w) => Number(w.inbound_pallet || 0)) },
                        { name: 'Trendline Out', type: 'line', data: list.map((w) => Math.round(Number(w.trend || 0))) }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateMuted, WCO_COLORS.amber],
                    stroke: { width: [0, 0, 2.5], dashArray: [0, 0, 4] },
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 3 } },
                    xaxis: { categories: list.map((w) => 'W' + w.week_number), labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wfg_kpi_plan_actual') {
                const sum = (res.slide4 && res.slide4.summary) || {};
                const pw = sum.prev_week || {};
                const cw = sum.current_week || {};
                const items = [
                    {
                        label: pw.label || 'MINGGU LALU',
                        value: fmtNum(pw.fulfillment_pct, 2) + '%',
                        sub: `Plan ${fmtInt(pw.plan)} | Act ${fmtInt(pw.actual)}`,
                        tone: Number(pw.fulfillment_pct) >= 95 ? 'ok' : 'warn'
                    },
                    {
                        label: cw.label || 'MINGGU INI',
                        value: fmtNum(cw.fulfillment_pct, 2) + '%',
                        sub: `Plan ${fmtInt(cw.plan)} | Act ${fmtInt(cw.actual)}`,
                        tone: Number(cw.fulfillment_pct) >= 95 ? 'ok' : 'crimson'
                    },
                    {
                        label: 'AVG OUTBOUND BAS',
                        value: fmtInt(sum.avg_outbound_bas) + ' Box',
                        sub: 'Rata-rata harian minggu ini',
                        tone: 'neutral'
                    },
                    {
                        label: 'AVG OUTBOUND SMU',
                        value: fmtInt(sum.avg_outbound_smu) + ' Box',
                        sub: 'Rata-rata harian minggu ini',
                        tone: 'neutral'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'wfg_chart_plan_actual') {
                const list = (res.slide4 && res.slide4.chart) || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data Plan vs Actual & Lembur.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Qty Outbound (Pal)', type: 'column', data: list.map((d) => Number(d.qty_pal || 0)) },
                        { name: 'Qty Truk (Mobil)', type: 'line', data: list.map((d) => Number(d.qty_mobil || 0)) },
                        { name: 'Jam Lembur', type: 'line', data: list.map((d) => Number(d.jam_lembur || 0)) }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.blue, WCO_COLORS.amber],
                    stroke: { width: [0, 2.5, 2.5], curve: 'smooth' },
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 2 } },
                    xaxis: { categories: list.map((d) => d.day_label), labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: [
                        { title: { text: 'Pallet', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, title: { text: 'Mobil / Jam', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, show: false }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wfg_table_plan_actual') {
                const list = (res.slide4 && res.slide4.table) || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data tabel Plan vs Actual.');

                const headers = [
                    { label: 'Tanggal' },
                    { label: 'SCM Plan', align: 'right' },
                    { label: 'BAS (Box)', align: 'right' },
                    { label: 'SMU (Box)', align: 'right' },
                    { label: 'Total (Box)', align: 'right' },
                    { label: '% Act/Plan', align: 'center' }
                ];
                const rows = list.map((r) => {
                    const pct = Number(r.pct_actual_vs_plan || 0);
                    return [
                        r.full_date || r.date_label || '-',
                        fmtInt(r.scm_plan_box),
                        fmtInt(r.outbound_bas_box),
                        fmtInt(r.outbound_smu_box),
                        fmtInt(r.outbound_total_box),
                        { text: fmtNum(pct, 1) + '%', tone: pct >= 100 ? 'ok' : pct >= 85 ? 'warn' : 'danger' }
                    ];
                });
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wfg_chart_box_mp_all') {
                const ch = (res.slide5 && res.slide5.chart) || {};
                const cats = ch.categories || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada data Box/MP (All S.Loc).');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Outbound (Box)', type: 'column', data: ch.qty_outbound || [] },
                        { name: 'Inbound (Box)', type: 'column', data: ch.qty_inbound || [] },
                        { name: 'Box / MP', type: 'line', data: ch.box_per_mp || [] }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark, WCO_COLORS.green],
                    stroke: { width: [0, 0, 3], curve: 'smooth' },
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 2 } },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: [
                        { title: { text: 'Box', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                        { show: false },
                        { opposite: true, title: { text: 'Box/MP', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '10.5px' } } }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wfg_table_box_mp_all') {
                const s5 = res.slide5 || {};
                const list = s5.monthly_table || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data tabel Box/MP (All S.Loc).');

                const k = s5.kpi || {};
                const mp = s5.mp_detail || {};
                const headers = [
                    { label: 'Bulan' },
                    { label: 'Box / MP', align: 'right' }
                ];
                const rows = list.map((r) => [
                    r.month_short || '-',
                    fmtInt(r.box_per_mp)
                ]);
                rows.push([
                    `YTD (MP: ${fmtInt(mp.total || 27)})`,
                    { text: fmtInt(k.ytd_current), tone: 'neutral' }
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wfg_chart_box_mp_bas') {
                const s6 = res.slide6 || {};
                const ch = s6.chart || {};
                const cats = ch.categories || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada data Box/MP (BAS Only).');

                const target = Number((s6.kpi && s6.kpi.target) || 0);
                const annotations = target > 0 ? {
                    yaxis: [{ y: target, borderColor: WCO_COLORS.green, strokeDashArray: 4, label: { text: `Target ${fmtInt(target)}`, style: { background: WCO_COLORS.green, color: '#fff', fontSize: '10px' } } }]
                } : {};

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [{ name: 'Box / MP (BAS)', data: ch.box_per_mp || [] }],
                    colors: [WCO_COLORS.crimson],
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 3 } },
                    annotations,
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wfg_table_box_mp_bas') {
                const s6 = res.slide6 || {};
                const list = s6.monthly_table || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data tabel Box/MP (BAS Only).');

                const k = s6.kpi || {};
                const mp = s6.mp_detail || {};
                const headers = [
                    { label: 'Bulan' },
                    { label: 'Box / MP', align: 'right' }
                ];
                const rows = list.map((r) => [
                    r.month_short || '-',
                    fmtInt(r.box_per_mp)
                ]);
                rows.push([
                    `YTD (Target ${fmtInt(k.target)} | MP ${fmtInt(mp.total || 19)})`,
                    { text: fmtInt(k.ytd_current), tone: Number(k.ytd_current) >= Number(k.target || 0) ? 'ok' : 'warn' }
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wfg_kpi_overtime') {
                const s7 = res.slide7 || {};
                const diff = Number(s7.mtd_diff || 0);
                const items = [
                    {
                        label: `% OVERTIME MTD ${res.year || ''}`,
                        value: fmtNum(s7.mtd_current, 2) + '%',
                        sub: 'Realisasi lembur berjalan',
                        tone: 'crimson'
                    },
                    {
                        label: `% OVERTIME MTD ${res.prev_year || ''}`,
                        value: fmtNum(s7.mtd_prev, 2) + '%',
                        sub: 'Pembanding tahun lalu',
                        tone: 'neutral'
                    },
                    {
                        label: 'SELISIH MTD (YoY)',
                        value: (diff >= 0 ? '+' : '') + fmtNum(diff, 2) + '%',
                        sub: diff <= 0 ? 'Lebih efisien vs tahun lalu' : 'Naik vs tahun lalu',
                        tone: diff <= 0 ? 'ok' : 'danger'
                    },
                    {
                        label: 'KUOTA AWAL',
                        value: fmtInt(s7.kuota_awal) + ' Jam',
                        sub: `Target kuota lembur ${res.year || ''}`,
                        tone: 'warn'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'wfg_chart_overtime') {
                const s7 = res.slide7 || {};
                const cats = s7.categories || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada data % Overtime.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: `Tahun ${res.year || ''}`, data: s7.pct_current || [] },
                        { name: `Tahun ${res.prev_year || ''}`, data: s7.pct_prev || [] }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateMuted],
                    stroke: { width: [3, 2], curve: 'smooth', dashArray: [0, 4] },
                    markers: { size: [4, 3] },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { formatter: (v) => fmtNum(v, 1) + '%', style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            // -------- 2. VEHICLE STAY --------
            if (widget.type === 'veh_kpi_summary') {
                const s8 = res.slide8 || {};
                const k = s8.kpi || {};
                const items = [
                    {
                        label: 'TOTAL TRUK',
                        value: fmtInt(k.total_vehicles),
                        sub: `Avg ${fmtNum(k.avg_daily_checkin, 1)} truk/hari`,
                        tone: 'crimson'
                    },
                    {
                        label: 'AVG TURNAROUND TIME',
                        value: k.avg_tat_formatted || `${fmtInt(k.avg_tat_min)} mnt`,
                        sub: s8.period_label || 'Periode aktif',
                        tone: 'neutral'
                    },
                    {
                        label: 'OVER SLA (> 7.5 JAM)',
                        value: fmtNum(k.over_sla_rate, 1) + '%',
                        sub: `${fmtInt(k.over_sla_count)} truk melebihi SLA`,
                        tone: Number(k.over_sla_rate) > 15 ? 'danger' : 'ok'
                    },
                    {
                        label: 'BOTTLENECK UTAMA',
                        value: s8.primary_bottleneck || '-',
                        sub: 'Tahapan dengan durasi terlama',
                        tone: 'warn'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'veh_chart_stages') {
                const s8 = res.slide8 || {};
                const stages = s8.stages || [];
                if (!stages.length) return renderEmpty(container, 'Belum ada data durasi tahapan kendaraan.');

                const bottleneck = s8.primary_bottleneck || '';
                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [{ name: 'Avg Durasi (Mnt)', data: stages.map((s) => Number(s.avg_min || 0)) }],
                    colors: stages.map((s) => s.name === bottleneck ? WCO_COLORS.crimsonBright : WCO_COLORS.blue),
                    plotOptions: { bar: { horizontal: true, distributed: true, barHeight: '62%', borderRadius: 3 } },
                    legend: { show: false },
                    xaxis: { categories: stages.map((s) => s.name), labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: { labels: { maxWidth: 160, style: { colors: '#0F172A', fontSize: '10.5px', fontWeight: 600 } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'veh_chart_daily_checkin') {
                const dc = (res.slide8 && res.slide8.daily_checkin) || {};
                const list = dc.series || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data kedatangan truk harian.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar', stacked: true }),
                    series: [
                        { name: 'Bongkaran', data: list.map((d) => Number(d.bongkaran || 0)) },
                        { name: 'Muatan', data: list.map((d) => Number(d.muatan || 0)) },
                        { name: 'Retur', data: list.map((d) => Number(d.retur || 0)) }
                    ],
                    colors: [WCO_COLORS.cyan, WCO_COLORS.green, WCO_COLORS.amber],
                    plotOptions: { bar: { columnWidth: '60%', borderRadius: 2 } },
                    xaxis: { categories: list.map((d) => d.label), labels: { rotate: -35, style: { colors: '#475569', fontSize: '10px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'veh_chart_hourly_checkin') {
                const hourly = (res.slide8 && res.slide8.hourly_checkin) || {};
                const seriesList = hourly.series || [];
                if (!seriesList.length) return renderEmpty(container, 'Belum ada data kedatangan truk per jam.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar', stacked: true }),
                    series: [
                        { name: 'Bongkaran', data: seriesList.map((h) => Number(h.bongkaran || 0)) },
                        { name: 'Muatan', data: seriesList.map((h) => Number(h.muatan || 0)) },
                        { name: 'Retur', data: seriesList.map((h) => Number(h.retur || 0)) }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.blue, WCO_COLORS.amber],
                    plotOptions: { bar: { columnWidth: '62%', borderRadius: 2 } },
                    xaxis: { categories: seriesList.map((h) => h.short_label || h.label), labels: { style: { colors: '#475569', fontSize: '9.5px' } } },
                    yaxis: { title: { text: 'Truk', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'veh_chart_weekly_duration') {
                const weekly = (res.slide8 && res.slide8.weekly_duration) || [];
                if (!weekly.length) return renderEmpty(container, 'Belum ada data tren durasi pabrik mingguan.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Rerata Durasi (Jam)', type: 'column', data: weekly.map((w) => Number(w.avg_duration_hours || 0)) },
                        { name: 'Total Truk', type: 'line', data: weekly.map((w) => Number(w.total_trucks || 0)) },
                        { name: 'Truk > 7.5 Jam', type: 'line', data: weekly.map((w) => Number(w.over_duration_count || 0)) }
                    ],
                    colors: [WCO_COLORS.cyan, WCO_COLORS.green, WCO_COLORS.crimsonBright],
                    stroke: { width: [0, 2.5, 2.5], curve: 'smooth' },
                    plotOptions: { bar: { columnWidth: '45%', borderRadius: 3 } },
                    xaxis: { categories: weekly.map((w) => w.short_label || w.label), labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: [
                        { title: { text: 'Jam', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, title: { text: 'Truk', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, show: false }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            // -------- 3. WPM --------
            if (widget.type === 'wpm_kpi_capacity') {
                const s9 = res.slide9 || {};
                const tot = s9.total || {};
                const items = [
                    {
                        label: 'KAPASITAS TOTAL WPM',
                        value: fmtInt(tot.kapasitas) + ' Pal',
                        sub: `Periode ${s9.week_label || '-'}`,
                        tone: 'neutral'
                    },
                    {
                        label: 'ACTUAL TERISI',
                        value: fmtInt(tot.actual) + ' Pal',
                        sub: `Okupansi ${fmtNum(tot.pct, 0)}%`,
                        tone: Number(tot.pct) >= 90 ? 'danger' : 'crimson'
                    },
                    {
                        label: 'SISA SPACE',
                        value: fmtInt(tot.diff) + ' Pal',
                        sub: 'Kapasitas tersedia',
                        tone: Number(tot.diff) > 0 ? 'ok' : 'danger'
                    },
                    {
                        label: 'CATATAN WPM',
                        value: fmtNum(tot.pct, 0) + '%',
                        sub: s9.note || '-',
                        tone: 'warn'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'wpm_chart_capacity_bar') {
                const s9 = res.slide9 || {};
                const zones = s9.zones || [];
                const tot = s9.total;
                const list = tot ? [...zones, tot] : zones;
                if (!list.length) return renderEmpty(container, 'Belum ada data kapasitas WPM.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [
                        { name: 'Kapasitas', data: list.map((z) => Number(z.kapasitas || 0)) },
                        { name: 'Actual', data: list.map((z) => Number(z.actual || 0)) }
                    ],
                    colors: [WCO_COLORS.blue, WCO_COLORS.amber],
                    plotOptions: { bar: { horizontal: true, barHeight: '62%', borderRadius: 2 } },
                    xaxis: { categories: list.map((z) => z.name || '-'), labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wpm_table_zones') {
                const s9 = res.slide9 || {};
                const zones = s9.zones || [];
                const tot = s9.total;
                const list = tot ? [...zones, tot] : zones;
                if (!list.length) return renderEmpty(container, 'Belum ada data kapasitas WPM.');

                const headers = [
                    { label: 'Zona' },
                    { label: 'Kapasitas', align: 'right' },
                    { label: 'Actual', align: 'right' },
                    { label: 'Sisa', align: 'right' },
                    { label: 'Okupansi', align: 'center' }
                ];
                const rows = list.map((z) => [
                    z.name || '-',
                    fmtInt(z.kapasitas),
                    fmtInt(z.actual),
                    fmtInt(z.diff),
                    { text: fmtNum(z.pct, 0) + '%', tone: Number(z.pct) >= 90 ? 'danger' : Number(z.pct) >= 75 ? 'warn' : 'ok' }
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wpm_chart_soh_history') {
                const hist = (res.slide9 && res.slide9.soh_history) || [];
                if (!hist.length) return renderEmpty(container, 'Belum ada riwayat SOH WPM.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Actual (Pal)', type: 'column', data: hist.map((h) => Number(h.total_actual || 0)) },
                        { name: '% Kapasitas', type: 'line', data: hist.map((h) => Number(h.pct_kapasitas || 0)) }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark],
                    stroke: { width: [0, 3], curve: 'smooth' },
                    plotOptions: { bar: { columnWidth: '48%', borderRadius: 3 } },
                    xaxis: { categories: hist.map((h) => h.week_label || '-'), labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: [
                        { title: { text: 'Pallet', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, max: 110, title: { text: '%', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            // -------- 4. WRM --------
            if (widget.type === 'wrm_kpi_capacity') {
                const sum = (res.slide10 && res.slide10.summary) || {};
                const act = sum.aktual_stock || {};
                const max = sum.max_capacity || {};
                const pct = sum.pct_whu || {};
                const items = [
                    {
                        label: 'WRM 3',
                        value: fmtInt(act.wrm3) + ' Pal',
                        sub: `Max ${fmtInt(max.wrm3)} (${fmtNum(pct.wrm3, 1)}%)`,
                        tone: Number(pct.wrm3) >= 90 ? 'danger' : 'neutral'
                    },
                    {
                        label: 'WRM 5',
                        value: fmtInt(act.wrm5) + ' Pal',
                        sub: `Max ${fmtInt(max.wrm5)} (${fmtNum(pct.wrm5, 1)}%)`,
                        tone: Number(pct.wrm5) >= 90 ? 'danger' : 'neutral'
                    },
                    {
                        label: 'WRM 6',
                        value: fmtInt(act.wrm6) + ' Pal',
                        sub: `Max ${fmtInt(max.wrm6)} (${fmtNum(pct.wrm6, 1)}%)`,
                        tone: Number(pct.wrm6) >= 90 ? 'danger' : 'neutral'
                    },
                    {
                        label: 'TOTAL OKUPANSI WHU',
                        value: fmtNum(pct.total, 1) + '%',
                        sub: `${fmtInt(act.total)} / ${fmtInt(max.total)} Pal (PPIC: ${fmtNum(pct.ppic, 1)}%)`,
                        tone: Number(pct.total) >= 90 ? 'danger' : 'crimson'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'wrm_table_capacity') {
                const rowsData = (res.slide10 && res.slide10.rows) || [];
                if (!rowsData.length) return renderEmpty(container, 'Belum ada data kapasitas detail WRM.');

                const headers = [
                    { label: 'Material' },
                    { label: 'WRM 3', align: 'right' },
                    { label: 'WRM 5', align: 'right' },
                    { label: 'WRM 6', align: 'right' },
                    { label: 'Aktual WHU', align: 'right' },
                    { label: 'Max PPIC', align: 'right' }
                ];
                const rows = rowsData.slice(0, 8).map((r) => [
                    r.description || r.mid || '-',
                    fmtInt(r.wrm3),
                    fmtInt(r.wrm5),
                    fmtInt(r.wrm6),
                    fmtInt(r.aktual_whu),
                    r.whu_max_ppic !== null && r.whu_max_ppic !== undefined ? fmtInt(r.whu_max_ppic) : '-'
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wrm_chart_incoming') {
                const s11 = res.slide11 || {};
                const cats = s11.date_labels || [];
                const series = s11.stacked_series || [];
                if (!cats.length || !series.length) return renderEmpty(container, 'Belum ada data incoming WRM minggu ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar', stacked: true }),
                    series: series,
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark, WCO_COLORS.teal, WCO_COLORS.amber, WCO_COLORS.blue, '#64748B'],
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 2 } },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: { title: { text: 'Ton', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wrm_chart_incoming_daily') {
                const s11 = res.slide11 || {};
                const cats = s11.date_labels || [];
                const vals = s11.daily_totals || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada data harian incoming WRM.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [{ name: 'Total Incoming (Kg)', data: vals }],
                    colors: [WCO_COLORS.blue],
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 3 } },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: { title: { text: 'Kg', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wrm_chart_incoming_by_item') {
                const s11 = res.slide11 || {};
                const cats = s11.item_labels || [];
                const vals = s11.item_totals || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada detail incoming per item WRM.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [{ name: 'Total Qty (Kg)', data: vals }],
                    colors: [WCO_COLORS.crimson],
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 3 } },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '10px' } } },
                    yaxis: { title: { text: 'Kg', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wrm_chart_transfer') {
                const s12 = res.slide12 || {};
                const cats = s12.date_labels || [];
                const series = s12.stacked_series || [];
                if (!cats.length || !series.length) return renderEmpty(container, 'Belum ada data transfer produksi WRM minggu ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar', stacked: true }),
                    series: series,
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark, WCO_COLORS.teal, WCO_COLORS.amber, WCO_COLORS.blue, '#64748B'],
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 2 } },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: { title: { text: 'Pallet', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wrm_chart_transfer_daily') {
                const s12 = res.slide12 || {};
                const cats = s12.date_labels || [];
                const vals = s12.daily_totals || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada data harian transfer WRM.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [{ name: 'Total Transfer (Pallet)', data: vals }],
                    colors: [WCO_COLORS.blue],
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 3 } },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: { title: { text: 'Pallet', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wrm_chart_transfer_by_item') {
                const s12 = res.slide12 || {};
                const cats = s12.detail_labels || [];
                const vals = s12.detail_totals || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada detail material transfer WRM.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [{ name: 'Qty (Pallet)', data: vals }],
                    colors: [WCO_COLORS.teal],
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 3 } },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '9.5px' } } },
                    yaxis: { title: { text: 'Pallet', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wrm_chart_gula_kelapa') {
                const s13 = res.slide13 || {};
                const weeks = s13.weeks || [];
                if (!weeks.length) return renderEmpty(container, 'Belum ada data transfer Gula Kelapa.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Gula Kelapa (Kg)', type: 'column', data: s13.gula_kelapa || [] },
                        { name: 'Grade B (Kg)', type: 'column', data: s13.gula_kelapa_b || [] },
                        { name: 'Avg / Hari (Kg)', type: 'line', data: s13.avg_per_day || [] }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.amber, WCO_COLORS.slateDark],
                    stroke: { width: [0, 0, 2.5], curve: 'smooth' },
                    plotOptions: { bar: { columnWidth: '58%', borderRadius: 2 } },
                    xaxis: { categories: weeks.map((w) => 'W' + w), labels: { style: { colors: '#475569', fontSize: '10px' } } },
                    yaxis: [
                        { title: { text: 'Total Kg', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                        { show: false },
                        { opposite: true, title: { text: 'Avg/Hari', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '10.5px' } } }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wrm_chart_susut_monthly') {
                const mc = (res.slide14 && res.slide14.monthly_chart) || {};
                const labels = mc.labels || [];
                if (!labels.length) return renderEmpty(container, 'Belum ada data bulanan susut gula.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Qty Susut (Kg)', type: 'column', data: mc.qty_susut || [] },
                        { name: '% Susut', type: 'line', data: mc.pct_susut || [] }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark],
                    stroke: { width: [0, 2.5], curve: 'smooth' },
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 2 } },
                    xaxis: { categories: labels, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: [
                        { title: { text: 'Kg', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, title: { text: '%', style: { fontSize: '10px', color: '#64748B' } }, labels: { formatter: (v) => v !== null ? fmtNum(v, 2) + '%' : '', style: { colors: '#475569', fontSize: '11px' } } }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wrm_chart_susut_detail') {
                const dc = (res.slide14 && res.slide14.detail_chart) || {};
                const labels = dc.labels || [];
                if (!labels.length) return renderEmpty(container, 'Belum ada data detail susut gula.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Qty Susut (Kg)', type: 'column', data: dc.qty_susut || [] },
                        { name: '% Susut', type: 'line', data: dc.pct_susut || [] }
                    ],
                    colors: [WCO_COLORS.blue, WCO_COLORS.crimson],
                    stroke: { width: [0, 2.5], curve: 'straight' },
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 2 } },
                    xaxis: { categories: labels, labels: { style: { colors: '#475569', fontSize: '9.5px' } } },
                    yaxis: [
                        { title: { text: 'Kg', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, title: { text: '%', style: { fontSize: '10px', color: '#64748B' } }, labels: { formatter: (v) => v !== null ? fmtNum(v, 3) + '%' : '', style: { colors: '#475569', fontSize: '11px' } } }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wrm_table_susut') {
                const s14 = res.slide14 || {};
                const list = s14.table_rows || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data tabel susut gula.');

                const headers = [
                    { label: 'Material' },
                    { label: 'Qty Susut (Kg)', align: 'right' },
                    { label: 'Qty Transfer (Kg)', align: 'right' },
                    { label: '% Susut', align: 'center' }
                ];
                const rows = list.map((r) => [
                    r.material || '-',
                    fmtInt(r.qty_susut),
                    fmtInt(r.qty_transfer),
                    { text: fmtNum(r.pct_susut, 3) + '%', tone: Number(r.pct_susut) > 0.5 ? 'danger' : 'ok' }
                ]);
                if (s14.ytd) {
                    rows.push([
                        'YTD ' + (s14.year || ''),
                        fmtInt(s14.ytd.qty_susut),
                        fmtInt(s14.ytd.qty_transfer),
                        { text: fmtNum(s14.ytd.pct_susut, 3) + '%', tone: 'neutral' }
                    ]);
                }
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            // -------- 5. WLQ --------
            if (widget.type === 'wlq_kpi_tanks') {
                const s15 = res.slide15 || {};
                const g = s15.glukosa || {};
                const f = s15.fruktosa || {};
                const items = [
                    {
                        label: 'TANKI GLUKOSA',
                        value: `${fmtNum(g.isi_ton, 1)} Ton (${fmtNum(g.isi_pct, 1)}%)`,
                        sub: `Max ${fmtInt(g.max_ton)}T | Space ${fmtNum(g.space_ton, 1)}T`,
                        tone: Number(g.isi_pct) >= 85 ? 'warn' : 'crimson'
                    },
                    {
                        label: 'DIFF SAP GLUKOSA',
                        value: `${fmtInt(g.diff_sap)} Kg`,
                        sub: `Selisih ${fmtNum(g.pct_diff_sap, 2)}% (SAP: ${fmtInt(g.sap_kg)} Kg)`,
                        tone: Math.abs(Number(g.pct_diff_sap)) > 2 ? 'danger' : 'ok'
                    },
                    {
                        label: 'TANKI FRUKTOSA',
                        value: `${fmtNum(f.isi_ton, 1)} Ton (${fmtNum(f.isi_pct, 1)}%)`,
                        sub: `Max ${fmtInt(f.max_ton)}T | Space ${fmtNum(f.space_ton, 1)}T`,
                        tone: Number(f.isi_pct) >= 85 ? 'warn' : 'crimson'
                    },
                    {
                        label: 'DIFF SAP FRUKTOSA',
                        value: `${fmtInt(f.diff_sap)} Kg`,
                        sub: `Selisih ${fmtNum(f.pct_diff_sap, 2)}% (SAP: ${fmtInt(f.sap_kg)} Kg)`,
                        tone: Math.abs(Number(f.pct_diff_sap)) > 2 ? 'danger' : 'ok'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'wlq_chart_glukosa_pie' || widget.type === 'wlq_chart_fruktosa_pie') {
                const s15 = res.slide15 || {};
                const tank = widget.type === 'wlq_chart_glukosa_pie' ? (s15.glukosa || {}) : (s15.fruktosa || {});
                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'pie' }),
                    series: [Number(tank.isi_ton || 0), Number(tank.space_ton || 0)],
                    labels: ['TANKI ISI', 'SPACE'],
                    colors: [WCO_COLORS.blue, WCO_COLORS.crimsonBright],
                    dataLabels: {
                        enabled: true,
                        formatter: (pct, opts) => {
                            const val = opts.w.config.series[opts.seriesIndex] || 0;
                            return `${Number(val).toFixed(1)} T (${pct.toFixed(1)}%)`;
                        },
                        style: { fontSize: '11px', fontWeight: 700, colors: ['#fff'] }
                    }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wlq_table_tanks') {
                const s15 = res.slide15 || {};
                const g = s15.glukosa || {};
                const f = s15.fruktosa || {};
                const headers = [
                    { label: 'Parameter' },
                    { label: 'B008 Glukosa', align: 'right' },
                    { label: 'B009 HFCS', align: 'right' }
                ];
                const rows = [
                    ['Aktual Stock (Kg)', fmtInt(g.aktual_kg), fmtInt(f.aktual_kg)],
                    ['Stock SAP (Kg)', fmtInt(g.sap_kg), fmtInt(f.sap_kg)],
                    ['Stock HMI (Kg)', fmtInt(g.hmi_kg), fmtInt(f.hmi_kg)],
                    ['Diff Aktual vs SAP', { text: fmtInt(g.diff_sap), tone: Math.abs(Number(g.pct_diff_sap)) > 2 ? 'danger' : 'ok' }, { text: fmtInt(f.diff_sap), tone: Math.abs(Number(f.pct_diff_sap)) > 2 ? 'danger' : 'ok' }],
                    ['Selisih Fisik vs SAP', { text: fmtNum(g.pct_diff_sap, 2) + '%', tone: 'warn' }, { text: fmtNum(f.pct_diff_sap, 2) + '%', tone: 'warn' }]
                ];
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wlq_chart_daily') {
                const s15 = res.slide15 || {};
                const cats = s15.date_labels || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada data pergerakan harian WLQ.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [
                        { name: 'Transfer Glukosa', data: s15.transfer_glukosa || [] },
                        { name: 'Transfer HFCS', data: s15.transfer_hfcs || [] },
                        { name: 'Incoming Glukosa', data: s15.incoming_glukosa || [] },
                        { name: 'Incoming HFCS', data: s15.incoming_hfcs || [] }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark, WCO_COLORS.teal, WCO_COLORS.amber],
                    plotOptions: { bar: { columnWidth: '62%', borderRadius: 2 } },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: { title: { text: 'Kg', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            // -------- 6. WSP BATUBARA --------
            if (widget.type === 'wsp_chart_batubara_monthly') {
                const s16 = res.slide16 || {};
                const cats = s16.monthly_labels || [];
                const vals = s16.monthly_values || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada data reservasi bulanan Batubara.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [{ name: 'Total Reservasi (Ton)', data: vals }],
                    colors: [WCO_COLORS.blue],
                    stroke: { width: 2.5, curve: 'straight' },
                    markers: { size: 4 },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: { min: 0, title: { text: 'Ton', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wsp_chart_batubara_daily') {
                const s16 = res.slide16 || {};
                const cats = s16.daily_labels || [];
                const vals = s16.daily_values || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada data reservasi harian Batubara.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [{ name: 'Reservasi Harian (Ton)', data: vals }],
                    colors: [WCO_COLORS.blue],
                    stroke: { width: 2.5, curve: 'straight' },
                    markers: { size: 4 },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '10.5px' } } },
                    yaxis: { min: 0, title: { text: 'Ton', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wsp_table_batubara_summary') {
                const s16 = res.slide16 || {};
                const headers = [
                    { label: 'Parameter' },
                    { label: 'Nilai', align: 'right' },
                    { label: 'Satuan', align: 'center' }
                ];
                const rows = [
                    [`Stock ${s16.stock_date_label || '-'}`, { text: fmtInt(s16.stock_on_hand), tone: 'warn' }, 'Ton'],
                    ['Rata-rata Reservasi', fmtInt(s16.avg_reservasi), 'Ton'],
                    ['XDays', fmtInt(s16.xdays), 'Hari'],
                    ['Stok Cukup Sampai', { text: s16.cukup_sampai || '-', tone: 'neutral' }, '-']
                ];
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wsp_chart_solar_weekly') {
                const s17 = res.slide17 || {};
                const cats = s17.weekly_labels || [];
                if (!cats.length) return renderEmpty(container, 'Belum ada data pemakaian Solar.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Liter', type: 'column', data: s17.weekly_liter || [] },
                        { name: 'Transaksi', type: 'line', data: s17.weekly_tx_count || [] }
                    ],
                    colors: [WCO_COLORS.blue, WCO_COLORS.crimsonBright],
                    stroke: { width: [0, 2.5], curve: 'straight' },
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 2 } },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '9.5px' } } },
                    yaxis: [
                        { min: 0, title: { text: 'Liter', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, min: 0, title: { text: 'Transaksi', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wsp_chart_solar_usage') {
                const s17 = res.slide17 || {};
                const labels = s17.usage_labels || [];
                const values = s17.usage_values || [];
                if (!values.length) return renderEmpty(container, 'Belum ada data unit pemakaian Solar.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'pie' }),
                    series: values,
                    labels: labels,
                    colors: [WCO_COLORS.blue, WCO_COLORS.crimsonBright, WCO_COLORS.amber, WCO_COLORS.teal, WCO_COLORS.slateDark]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wsp_table_solar_highlight') {
                const s17 = res.slide17 || {};
                const list = s17.highlights || [];
                if (!list.length) return renderEmpty(container, 'Belum ada highlight Solar.');

                const headers = [
                    { label: 'No', align: 'center' },
                    { label: 'Highlight Solar' }
                ];
                const rows = list.map((h, i) => [String(i + 1), h]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wsp_po_import_master_detail') {
                const s18 = res.slide18 || {};
                const items = Array.isArray(s18.items) ? s18.items : [];
                if (!items.length) return renderEmpty(container, 'Belum ada data Outstanding PO Import berstatus Open.');

                const esc = (v) => String(v ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');

                const renderPoMasterDetail = (activeIdx) => {
                    const idx = Math.max(0, Math.min(activeIdx, items.length - 1));
                    const activeItem = items[idx];
                    if (renderedPayloads[instanceId]) {
                        renderedPayloads[instanceId].activeIndex = idx;
                    }

                    const rowsHtml = items.map((it, rIdx) => {
                        const isAct = rIdx === idx;
                        const bg = isAct ? '#fff2cc' : '#ffffff';
                        const fw = isAct ? '600' : '400';
                        return `<tr data-po-idx="${rIdx}" style="background:${bg};font-weight:${fw};">
                            <td style="border:1px solid #1f2937;padding:4px 8px;text-align:center;">${it.no}</td>
                            <td style="border:1px solid #1f2937;padding:4px 8px;text-align:center;">${esc(it.no_po)}</td>
                            <td style="border:1px solid #1f2937;padding:4px 8px;text-align:center;">${esc(it.mid)}</td>
                            <td style="border:1px solid #1f2937;padding:4px 8px;">${esc(it.deskripsi)}</td>
                            <td style="border:1px solid #1f2937;padding:4px 8px;text-align:center;">${fmtId(it.qty)}</td>
                            <td style="border:1px solid #1f2937;padding:4px 8px;text-align:center;">${esc(it.uom)}</td>
                            <td style="border:1px solid #1f2937;padding:4px 8px;text-align:center;">${esc(it.no_pr)}</td>
                            <td style="border:1px solid #1f2937;padding:4px 8px;text-align:center;">${esc(it.pr_date_formatted)}</td>
                        </tr>`;
                    }).join('');

                    const imgHtml = activeItem.image_url
                        ? `<img src="${esc(activeItem.image_url)}" alt="Dokumentasi SAP Point ${activeItem.no}" style="max-width:100%;max-height:210px;object-fit:contain;border-radius:4px;">`
                        : `<span style="color:#64748b;font-size:12px;">Tidak ada gambar dokumentasi</span>`;

                    container.innerHTML = `
                        <div style="display:flex;flex-direction:column;gap:12px;height:100%;">
                            <div style="max-height:210px;overflow-y:auto;border:1px solid #1f2937;background:#fff;">
                                <table style="width:100%;border-collapse:collapse;font-size:12px;color:#111827;">
                                    <thead>
                                        <tr style="background:#5b9bd5;color:#111827;font-weight:700;">
                                            <th style="border:1px solid #1f2937;padding:5px 8px;text-align:center;width:40px;">No</th>
                                            <th style="border:1px solid #1f2937;padding:5px 8px;text-align:center;">No PO</th>
                                            <th style="border:1px solid #1f2937;padding:5px 8px;text-align:center;">MID</th>
                                            <th style="border:1px solid #1f2937;padding:5px 8px;text-align:center;">Deskripsi</th>
                                            <th style="border:1px solid #1f2937;padding:5px 8px;text-align:center;">Qty</th>
                                            <th style="border:1px solid #1f2937;padding:5px 8px;text-align:center;">UoM</th>
                                            <th style="border:1px solid #1f2937;padding:5px 8px;text-align:center;">No PR</th>
                                            <th style="border:1px solid #1f2937;padding:5px 8px;text-align:center;">PR Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>${rowsHtml}</tbody>
                                </table>
                            </div>
                            <div style="display:flex;align-items:center;gap:10px;flex:1;min-height:0;">
                                <button type="button" class="wp-po-prev" title="Point Sebelumnya" ${idx === 0 ? 'disabled' : ''}
                                    style="width:34px;height:34px;border-radius:50%;border:1px solid #cbd5e1;background:#fff;color:#1f2937;font-size:20px;font-weight:700;line-height:1;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;cursor:${idx === 0 ? 'not-allowed' : 'pointer'};opacity:${idx === 0 ? '0.35' : '1'};">&lsaquo;</button>
                                <div style="display:grid;grid-template-columns:1fr 1.15fr;gap:16px;align-items:start;flex:1;min-height:0;">
                                    <div style="display:flex;flex-direction:column;justify-content:flex-start;min-height:175px;color:#111827;">
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;">
                                            <div style="font-size:14px;font-weight:800;">Penjelasan point ${activeItem.no} :</div>
                                            <span style="padding:2px 8px;border-radius:999px;background:#e2e8f0;color:#1e293b;font-size:11px;font-weight:700;">Point ${idx + 1} / ${items.length}</span>
                                        </div>
                                        <div style="font-size:13px;line-height:1.45;white-space:pre-line;">${esc(activeItem.penjelasan || '-')}</div>
                                    </div>
                                    <div style="background:#fff;border:1px solid #cbd5e1;border-radius:6px;padding:6px;display:flex;align-items:center;justify-content:center;min-height:175px;max-height:220px;">
                                        ${imgHtml}
                                    </div>
                                </div>
                                <button type="button" class="wp-po-next" title="Point Berikutnya" ${idx === items.length - 1 ? 'disabled' : ''}
                                    style="width:34px;height:34px;border-radius:50%;border:1px solid #cbd5e1;background:#fff;color:#1f2937;font-size:20px;font-weight:700;line-height:1;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;cursor:${idx === items.length - 1 ? 'not-allowed' : 'pointer'};opacity:${idx === items.length - 1 ? '0.35' : '1'};">&rsaquo;</button>
                            </div>
                        </div>
                    `;

                    const prevBtn = container.querySelector('.wp-po-prev');
                    const nextBtn = container.querySelector('.wp-po-next');
                    if (prevBtn) prevBtn.addEventListener('click', () => renderPoMasterDetail(idx - 1));
                    if (nextBtn) nextBtn.addEventListener('click', () => renderPoMasterDetail(idx + 1));
                };

                renderedPayloads[instanceId] = {
                    kind: 'po_import_master_detail',
                    items,
                    activeIndex: 0,
                    renderPoint: renderPoMasterDetail
                };
                renderPoMasterDetail(0);
                return;
            }

            if (widget.type === 'wcp_before_after') {
                const s19 = res.slide19 || {};
                const items = Array.isArray(s19.items) ? s19.items : [];
                if (!items.length) return renderEmpty(container, 'Belum ada data (WCP) Before-After aktif.');

                const it = items[0];
                const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                const bImg = it.before_image_url
                    ? `<img src="${esc(it.before_image_url)}" style="max-width:100%;max-height:270px;object-fit:contain;">`
                    : `<span style="color:#64748b;font-size:12px;">Belum ada foto Before</span>`;
                const aImg = it.after_image_url
                    ? `<img src="${esc(it.after_image_url)}" style="max-width:100%;max-height:270px;object-fit:contain;">`
                    : `<span style="color:#64748b;font-size:12px;">Belum ada foto After</span>`;

                container.innerHTML = `
                    <div style="display:grid;grid-template-columns:1fr 1fr 1.15fr;gap:14px;height:100%;align-items:stretch;">
                        <div style="display:flex;flex-direction:column;align-items:center;">
                            <div style="width:100%;flex:1;border:1px solid #9ca3af;background:#fff;padding:6px;display:flex;align-items:center;justify-content:center;min-height:220px;">${bImg}</div>
                            <div style="margin-top:6px;font-weight:700;font-size:14px;color:#111827;">Before</div>
                        </div>
                        <div style="display:flex;flex-direction:column;align-items:center;">
                            <div style="width:100%;flex:1;border:1px solid #9ca3af;background:#fff;padding:6px;display:flex;align-items:center;justify-content:center;min-height:220px;">${aImg}</div>
                            <div style="margin-top:6px;font-weight:700;font-size:14px;color:#111827;">After</div>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:8px;color:#111827;">
                            <div style="background:#fff;padding:6px 10px;font-weight:800;font-size:14px;border-radius:3px;">${esc(it.title || '-')}</div>
                            <div style="font-size:13px;line-height:1.45;white-space:pre-line;padding:0 4px;">${esc(it.after_text || '-')}</div>
                        </div>
                    </div>
                `;
                renderedPayloads[instanceId] = { kind: 'wcp_before_after', item: it };
                return;
            }

            if (widget.type === 'wh_cost_ratio_table') {
                const s20 = res.slide20 || {};
                const rows = Array.isArray(s20.rows) ? s20.rows : [];
                const tot = s20.totals || {};
                const yr = s20.year || new Date().getFullYear();
                const fmtEn = (v) => Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });

                const bodyHtml = rows.map((r) => {
                    const hasVal = (r.total_cost > 0 || r.cost_pareto > 0 || r.pgi_value > 0);
                    return `<tr>
                        <td style="border:1px solid #1f2937;padding:3px 7px;text-align:right;">${r.period_code || ''}</td>
                        <td style="border:1px solid #1f2937;padding:3px 7px;text-align:right;">${r.total_cost > 0 ? fmtEn(r.total_cost) : ''}</td>
                        <td style="border:1px solid #1f2937;padding:3px 7px;text-align:right;">${r.cost_pareto > 0 ? fmtEn(r.cost_pareto) : ''}</td>
                        <td style="border:1px solid #1f2937;padding:3px 7px;text-align:right;">${r.exc_pareto > 0 ? fmtEn(r.exc_pareto) : ''}</td>
                        <td style="border:1px solid #1f2937;padding:3px 7px;text-align:right;">${r.pct_pareto !== null ? Number(r.pct_pareto).toFixed(2) + '%' : ''}</td>
                        <td style="border:1px solid #1f2937;padding:3px 7px;text-align:right;">${r.pgi_value > 0 ? fmtEn(r.pgi_value) : ''}</td>
                        <td style="border:1px solid #1f2937;padding:3px 7px;text-align:right;">${hasVal && r.pct_cost_ratio !== null ? Number(r.pct_cost_ratio).toFixed(2) + '%' : ''}</td>
                    </tr>`;
                }).join('');

                container.innerHTML = `
                    <div style="overflow-x:auto;">
                        <table style="width:100%;border-collapse:collapse;font-size:11.5px;color:#111827;background:#fff;">
                            <thead>
                                <tr><th colspan="7" style="border:1px solid #1f2937;padding:5px 8px;text-align:center;font-weight:800;">Actual cost ${yr}</th></tr>
                                <tr>
                                    <th style="border:1px solid #1f2937;padding:4px 7px;text-align:left;">Per</th>
                                    <th style="border:1px solid #1f2937;padding:4px 7px;text-align:center;">Total Cost</th>
                                    <th style="border:1px solid #1f2937;padding:4px 7px;text-align:center;">Cost Pareto</th>
                                    <th style="border:1px solid #1f2937;padding:4px 7px;text-align:center;">Value Cost <span style="color:#dc2626;font-weight:800;">EXC pareto</span></th>
                                    <th style="border:1px solid #1f2937;padding:4px 7px;text-align:center;">% Pareto Vs Total</th>
                                    <th style="border:1px solid #1f2937;padding:4px 7px;text-align:center;">PGI Value</th>
                                    <th style="border:1px solid #1f2937;padding:4px 7px;text-align:center;">% Cost ratio</th>
                                </tr>
                            </thead>
                            <tbody>${bodyHtml}</tbody>
                            <tfoot>
                                <tr>
                                    <td style="border:1px solid #1f2937;padding:4px 7px;font-weight:700;">Total</td>
                                    <td style="border:1px solid #1f2937;padding:4px 7px;text-align:right;font-weight:600;">${fmtEn(tot.total_cost || 0)}</td>
                                    <td style="border:1px solid #1f2937;padding:4px 7px;"></td>
                                    <td style="border:1px solid #1f2937;padding:4px 7px;"></td>
                                    <td style="border:1px solid #1f2937;padding:4px 7px;"></td>
                                    <td style="border:1px solid #1f2937;padding:4px 7px;text-align:right;font-weight:600;">${fmtEn(tot.pgi_value || 0)}</td>
                                    <td style="border:3px solid #dc2626;padding:4px 7px;text-align:right;font-weight:800;">${Number(tot.pct_cost_ratio || 0).toFixed(2)}%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                `;
                renderedPayloads[instanceId] = { kind: 'cost_ratio_table', year: yr, rows, totals: tot };
                return;
            }

            if (widget.type === 'wh_improvement_before_after') {
                const s21 = res.slide21 || {};
                const items = Array.isArray(s21.items) ? s21.items : [];
                if (!items.length) return renderEmpty(container, 'Belum ada data Improvement aktif.');

                const it = items[0];
                const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                const bImg = it.before_image_url
                    ? `<img src="${esc(it.before_image_url)}" style="width:100%;height:190px;object-fit:cover;">`
                    : `<span style="color:#94a3b8;font-size:12px;">Belum ada foto sebelum</span>`;
                const aImg = it.after_image_url
                    ? `<img src="${esc(it.after_image_url)}" style="width:100%;height:190px;object-fit:cover;">`
                    : `<span style="color:#94a3b8;font-size:12px;">Belum ada foto sesudah</span>`;

                container.innerHTML = `
                    <div style="display:flex;flex-direction:column;gap:10px;color:#111827;">
                        <div style="font-size:14px;font-weight:800;text-decoration:underline;">${esc(it.title || '-')}</div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
                            <div>
                                <div style="height:190px;background:#0f172a;border:1px solid #334155;display:flex;align-items:center;justify-content:center;overflow:hidden;margin-bottom:6px;">${bImg}</div>
                                <div style="font-size:12.5px;font-weight:800;margin-bottom:3px;">Kondisi sebelum:</div>
                                <div style="font-size:12px;line-height:1.4;white-space:pre-line;">${esc(it.before_text || '-')}</div>
                            </div>
                            <div>
                                <div style="height:190px;background:#0f172a;border:1px solid #334155;display:flex;align-items:center;justify-content:center;overflow:hidden;margin-bottom:6px;">${aImg}</div>
                                <div style="font-size:12.5px;font-weight:800;margin-bottom:3px;">Kondisi sesudah:</div>
                                <div style="font-size:12px;line-height:1.4;white-space:pre-line;">${esc(it.after_text || '-')}</div>
                            </div>
                        </div>
                    </div>
                `;
                renderedPayloads[instanceId] = { kind: 'improvement_before_after', item: it };
                return;
            }

            renderEmpty(container, 'Widget tidak dikenali: ' + widget.type);
        } catch (err) {
            renderError(container, 'Tidak dapat mengambil data (' + (err.message || 'Network error') + ').', () => {
                DataStore.invalidate();
                renderWidget(container, widget, filter, options);
            });
        }
    }

    async function captureChartPng(widgetId) {
        const chart = chartInstances[widgetId];
        if (!chart || typeof chart.dataURI !== 'function') return null;
        try {
            const res = await chart.dataURI();
            return res && res.imgURI ? res.imgURI : null;
        } catch (e) {
            return null;
        }
    }

    function setPoImportPoint(widgetId, pointIdx) {
        const p = renderedPayloads[widgetId];
        if (p && p.kind === 'po_import_master_detail' && typeof p.renderPoint === 'function') {
            p.renderPoint(pointIdx);
            return true;
        }
        return false;
    }

    function stepPoImportPoint(widgetId, delta) {
        const p = renderedPayloads[widgetId];
        if (!p || p.kind !== 'po_import_master_detail' || !Array.isArray(p.items) || p.items.length <= 1) {
            return false;
        }
        const nextIdx = p.activeIndex + delta;
        if (nextIdx >= 0 && nextIdx < p.items.length) {
            p.renderPoint(nextIdx);
            return true;
        }
        return false;
    }

    window.WHWidgets = {
        WCO_COLORS,
        CATALOG,
        DataStore,
        chartInstances,
        renderedPayloads,
        renderWidget,
        destroyChart,
        captureChartPng,
        setPoImportPoint,
        stepPoImportPoint
    };
})(window);
