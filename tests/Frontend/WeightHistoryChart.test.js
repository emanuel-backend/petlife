import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import WeightHistoryChart from '../../resources/js/Modules/Progress/WeightHistoryChart.vue';

describe('WeightHistoryChart', () => {
    it('shows an accessible empty state when no weight measurements exist', () => {
        const wrapper = mount(WeightHistoryChart, {
            props: {
                petName: 'Luna',
                measurements: [],
            },
        });

        expect(wrapper.text()).toContain('Ainda não há medições de peso para exibir.');
        expect(wrapper.find('svg').exists()).toBe(false);
    });

    it('orders measurements chronologically and plots one point per measurement', () => {
        const wrapper = mount(WeightHistoryChart, {
            props: {
                petName: 'Luna',
                measurements: [
                    { id: 2, weight: '9.00', measured_at: '2020-03-11' },
                    { id: 3, weight: '9.50', measured_at: '2020-03-11' },
                    { id: 1, weight: '8.50', measured_at: '2020-03-10' },
                ],
            },
        });

        const chart = wrapper.get('svg');
        const points = chart.findAll('circle');

        expect(chart.attributes('aria-label')).toBe('Gráfico de evolução do peso de Luna');
        expect(points.map((point) => point.attributes('cx'))).toEqual(['48', '320', '592']);
        expect(chart.get('polyline').attributes('points')).toBe('48,141 320,108 592,75');
        expect(points[0].get('title').text()).toBe('10/03/2020 · 8.50 kg');
        expect(wrapper.text()).toContain('3 medições');
    });

    it('renders a single measurement without a connecting line', () => {
        const wrapper = mount(WeightHistoryChart, {
            props: {
                petName: 'Rex',
                measurements: [
                    { id: 4, weight: '10.25', measured_at: '2020-03-12' },
                ],
            },
        });

        expect(wrapper.get('svg').attributes('aria-label')).toBe('Gráfico de evolução do peso de Rex');
        expect(wrapper.findAll('circle')).toHaveLength(1);
        expect(wrapper.find('polyline').exists()).toBe(false);
        expect(wrapper.text()).toContain('1 medição');
    });
});
